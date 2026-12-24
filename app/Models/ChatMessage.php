<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class ChatMessage extends Model
{
    public const STICKERS = ['😻', '😹', '😿', '😽', '🐱', '🐈‍⬛', '🐾', '❤️', '👍', '🎉', '😂', '🥰'];

    public const STICKER_PREFIX = '__finwise_sticker:';

    protected $fillable = ['connection_id', 'group_id', 'sender_id', 'body'];

    protected function casts(): array
    {
        return ['body' => 'encrypted'];
    }

    /** @return list<array{type: string, path: string, caption: string, width: int|null, height: int|null}> */
    public function imageAttachments(): array
    {
        $payload = json_decode($this->body, true);
        if (! is_array($payload)) {
            return [];
        }

        if (($payload['__finwise_attachment'] ?? null) === 'image') {
            $paths = [$payload['path'] ?? null];
            $dimensions = [['width' => $payload['width'] ?? null, 'height' => $payload['height'] ?? null]];
        } elseif (($payload['__finwise_attachment'] ?? null) === 'images' && is_array($payload['items'] ?? null)) {
            $paths = $payload['items'];
            $dimensions = is_array($payload['dimensions'] ?? null) ? $payload['dimensions'] : [];
        } else {
            return [];
        }

        $caption = is_string($payload['caption'] ?? null) ? $payload['caption'] : '';

        return array_values(collect($paths)
            ->filter(fn ($path) => is_string($path) && preg_match('#^chat-attachments/[a-f0-9-]+\.webp$#i', $path))
            ->map(function (string $path, int $index) use ($caption, $dimensions): array {
                $dimension = is_array($dimensions[$index] ?? null) ? $dimensions[$index] : [];
                $width = filter_var($dimension['width'] ?? null, FILTER_VALIDATE_INT);
                $height = filter_var($dimension['height'] ?? null, FILTER_VALIDATE_INT);
                if ($width === false || $height === false) {
                    [$width, $height] = Cache::rememberForever('chat-image-dimensions:'.$path, function () use ($path): array {
                        try {
                            $size = @getimagesize(Storage::disk('local')->path($path));
                        } catch (\Throwable) {
                            $size = false;
                        }

                        return is_array($size) && $size[0] > 0 && $size[1] > 0
                            ? [min((int) $size[0], 10000), min((int) $size[1], 10000)]
                            : [null, null];
                    });
                }

                return [
                    'type' => 'image',
                    'path' => $path,
                    'caption' => $caption,
                    'width' => is_int($width) ? min($width, 10000) : null,
                    'height' => is_int($height) ? min($height, 10000) : null,
                ];
            })
            ->values()
            ->all());
    }

    /** @return array{type: string, path: string, caption: string, width: int|null, height: int|null}|null */
    public function imageAttachment(): ?array
    {
        return $this->imageAttachments()[0] ?? null;
    }

    public function sticker(): ?string
    {
        if (! str_starts_with($this->body, self::STICKER_PREFIX)) {
            return null;
        }

        $sticker = substr($this->body, strlen(self::STICKER_PREFIX));

        return in_array($sticker, self::STICKERS, true) ? $sticker : null;
    }

    public function deleteAttachmentFile(): void
    {
        collect($this->imageAttachments())->each(fn (array $attachment) => Storage::disk('local')->delete($attachment['path']));
    }

    /** @return BelongsTo<User, $this> */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    /** @return BelongsTo<ChatConnection, $this> */
    public function connection(): BelongsTo
    {
        return $this->belongsTo(ChatConnection::class, 'connection_id');
    }

    /** @return BelongsTo<ChatGroup, $this> */
    public function group(): BelongsTo
    {
        return $this->belongsTo(ChatGroup::class, 'group_id');
    }
}
