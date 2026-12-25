<?php

namespace App\Services;

use App\Models\ChatConnection;
use App\Models\ChatGroup;
use App\Models\ChatMessage;
use App\Models\ChatReadPosition;
use App\Models\User;
use App\Notifications\ChatMentionNotification;
use App\Support\Chat\ChatConversationUuid;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class ChatMessageService
{
    public function readPosition(User $user, string $type, int $id): ?int
    {
        $conversation = $this->conversation($user, $type, $id);
        $identity = ['user_id' => $user->id];
        $identity[$conversation instanceof ChatConnection ? 'connection_id' : 'group_id'] = $conversation->id;

        return ChatReadPosition::query()->where($identity)->value('last_read_message_id');
    }

    /** @param list<int> $messageIds */
    public function markRead(User $user, string $type, int $id, array $messageIds): ?int
    {
        $conversation = $this->conversation($user, $type, $id);
        $latestIncomingId = $conversation->messages()->whereIn('id', array_slice($messageIds, 0, 100))
            ->where('sender_id', '!=', $user->id)->max('id');
        if ($latestIncomingId === null) {
            return $this->readPosition($user, $type, $id);
        }

        $identity = ['user_id' => $user->id];
        $identity[$conversation instanceof ChatConnection ? 'connection_id' : 'group_id'] = $conversation->id;
        $position = ChatReadPosition::query()->firstOrNew($identity);
        if ((int) ($position->last_read_message_id ?? 0) < (int) $latestIncomingId) {
            $position->last_read_message_id = (int) $latestIncomingId;
            $position->save();
        }

        return (int) $position->last_read_message_id;
    }

    public function updateRetention(User $user, string $type, int $id, int $days): void
    {
        abort_unless(in_array($days, [1, 3, 5, 7, 15, 30], true), 422);
        $conversation = $this->conversation($user, $type, $id);
        if ($conversation instanceof ChatGroup) {
            $member = $conversation->members()->whereKey($user->id)->first();
            $pivot = $member?->getRelationValue('pivot');
            abort_unless($pivot instanceof Pivot && $pivot->getAttribute('role') === 'admin', 403);
        }
        $conversation->update(['retention_days' => $days]);
    }

    /** @return array{data: list<array{id: int, sender: array{id: int, name: string}, kind: string, body: string|null, attachments: list<array{url: string, caption: string, width: int|null, height: int|null}>, created_at: string|null}>, meta: array{per_page: int, next_cursor: int|null}} */
    public function list(User $user, string $type, int $id, int $perPage = 50, ?int $before = null): array
    {
        $conversation = $this->conversation($user, $type, $id);
        $this->purgeExpired($conversation);
        $query = $conversation->messages()->with('sender')->latest('id');
        if ($before !== null) {
            $query->where('id', '<', $before);
        }
        $rows = $query->limit($perPage + 1)->get();
        $hasMore = $rows->count() > $perPage;
        if ($hasMore) {
            $rows->pop();
        }
        $nextCursor = $hasMore ? (int) $rows->last()?->id : null;

        return [
            'data' => array_values($rows->reverse()->values()->map(fn (ChatMessage $message): array => $this->serializeMessage($message))->all()),
            'meta' => ['per_page' => $perPage, 'next_cursor' => $nextCursor],
        ];
    }

    public function sendText(User $user, string $type, int $id, string $body): ChatMessage
    {
        $body = trim($body);
        abort_unless($body !== '' && mb_strlen($body) <= 2000, 422);
        $conversation = $this->conversation($user, $type, $id);
        $this->purgeExpired($conversation);
        $message = ChatMessage::query()->create([
            'connection_id' => $conversation instanceof ChatConnection ? $conversation->id : null,
            'group_id' => $conversation instanceof ChatGroup ? $conversation->id : null,
            'sender_id' => $user->id,
            'body' => $body,
        ]);
        $this->notifyMentions($user, $conversation, $body);

        return $message->load('sender');
    }

    /** @param list<UploadedFile> $photos */
    public function sendImages(User $user, string $type, int $id, array $photos, string $caption = ''): ChatMessage
    {
        abort_unless($photos !== [] && count($photos) <= 20 && mb_strlen($caption) <= 2000, 422);
        $conversation = $this->conversation($user, $type, $id);
        $this->purgeExpired($conversation);
        $paths = [];
        $dimensions = [];

        try {
            foreach ($photos as $photo) {
                abort_unless(strtolower($photo->extension() ?: '') === 'webp', 422);
                $imageSize = @getimagesize($photo->getRealPath());
                abort_unless(is_array($imageSize) && $imageSize[0] > 0 && $imageSize[1] > 0, 422);
                $path = 'chat-attachments/'.Str::uuid().'.webp';
                $storedPath = $photo->storeAs('chat-attachments', basename($path), 'local');
                abort_unless($storedPath !== false, 500);
                $paths[] = $storedPath;
                $dimensions[] = ['width' => (int) $imageSize[0], 'height' => (int) $imageSize[1]];
            }

            $message = ChatMessage::query()->create([
                'connection_id' => $conversation instanceof ChatConnection ? $conversation->id : null,
                'group_id' => $conversation instanceof ChatGroup ? $conversation->id : null,
                'sender_id' => $user->id,
                'body' => json_encode([
                    '__finwise_attachment' => 'images',
                    'items' => $paths,
                    'dimensions' => $dimensions,
                    'caption' => $caption,
                ], JSON_THROW_ON_ERROR),
            ]);
        } catch (Throwable $exception) {
            foreach ($paths as $path) {
                Storage::disk('local')->delete($path);
            }

            throw $exception;
        }

        $this->notifyMentions($user, $conversation, $caption);

        return $message->load('sender');
    }

    private function conversation(User $user, string $type, int $id): ChatConnection|ChatGroup
    {
        if ($type === 'direct') {
            return ChatConnection::query()->whereKey($id)->where('status', 'accepted')
                ->where(fn ($query) => $query->where('user_one_id', $user->id)->orWhere('user_two_id', $user->id))
                ->firstOrFail();
        }
        abort_unless($type === 'group', 404);

        return ChatGroup::query()->whereKey($id)
            ->whereHas('members', fn ($query) => $query->where('users.id', $user->id))
            ->firstOrFail();
    }

    private function purgeExpired(ChatConnection|ChatGroup $conversation): void
    {
        $cutoff = now()->subDays((int) ($conversation->retention_days ?: 30));
        $conversation->messages()->where('created_at', '<=', $cutoff)->get()->each(function (ChatMessage $message): void {
            $message->deleteAttachmentFile();
            $message->delete();
        });
    }

    /** @return array{id: int, sender: array{id: int, name: string}, kind: string, body: string|null, attachments: list<array{url: string, caption: string, width: int|null, height: int|null}>, created_at: string|null} */
    public function serializeMessage(ChatMessage $message): array
    {
        $images = $message->imageAttachments();
        $attachments = array_map(fn (array $attachment, int $index): array => [
            'url' => route('api.v1.chat.attachments.show', ['uuid' => ChatConversationUuid::from('attachment', (int) $message->id, $index)]),
            'caption' => $attachment['caption'],
            'width' => $attachment['width'],
            'height' => $attachment['height'],
        ], $images, array_keys($images));
        $kind = $attachments !== [] ? 'image' : ($message->sticker() !== null ? 'sticker' : 'text');
        $payload = $kind === 'image' ? json_decode($message->body, true) : null;
        $body = is_array($payload) && is_string($payload['caption'] ?? null) ? $payload['caption'] : $message->body;

        return [
            'id' => (int) $message->id,
            'sender' => ['id' => (int) $message->sender->id, 'name' => $message->sender->name],
            'kind' => $kind,
            'body' => $kind === 'sticker' ? $message->sticker() : $body,
            'attachments' => $attachments,
            'created_at' => $message->created_at?->toISOString(),
        ];
    }

    private function notifyMentions(User $sender, ChatConnection|ChatGroup $conversation, string $body): void
    {
        if ($conversation instanceof ChatGroup) {
            $conversation->loadMissing('members');
            $recipients = preg_match('/(?<![\pL\pN_])@all(?![\pL\pN_])/u', $body) === 1
                ? $conversation->members
                : $conversation->members->filter(fn (User $member): bool => preg_match(
                    '/(?<![\pL\pN_])@'.preg_quote($member->name, '/').'(?![\pL\pN_])/u',
                    $body,
                ) === 1);
            $conversationName = $conversation->name;
        } else {
            $person = $conversation->otherUser($sender->id);
            $recipients = $person && preg_match(
                '/(?<![\pL\pN_])@'.preg_quote($person->name, '/').'(?![\pL\pN_])/u',
                $body,
            ) === 1 ? collect([$person]) : collect();
            $conversationName = __('ui.chat');
        }

        $recipients->reject(fn (User $recipient): bool => $recipient->is($sender))->unique('id')
            ->each(fn (User $recipient) => $recipient->notify(new ChatMentionNotification([
                'sender' => $sender->name,
                'conversation' => $conversationName,
            ])));
    }
}
