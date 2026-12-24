<?php

namespace App\Http\Controllers\Chat;

use App\Models\ChatMessage;
use App\Support\Chat\ChatConversationUuid;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ChatAttachmentController
{
    public function __invoke(Request $request, string $uuid): Response|StreamedResponse
    {
        $userId = (int) $request->user()->id;
        $attachmentIndex = null;
        $message = ChatMessage::query()
            ->where(function ($query) use ($userId) {
                $query->whereHas('connection', fn ($connection) => $connection->where('status', 'accepted')
                    ->where(fn ($members) => $members->where('user_one_id', $userId)->orWhere('user_two_id', $userId)))
                    ->orWhereHas('group.members', fn ($members) => $members->where('users.id', $userId));
            })
            ->orderBy('id')
            ->cursor()
            ->first(function (ChatMessage $candidate) use ($uuid, &$attachmentIndex) {
                foreach ($candidate->imageAttachments() as $index => $attachment) {
                    if (hash_equals(ChatConversationUuid::from('attachment', (int) $candidate->id, $index), strtolower($uuid))) {
                        $attachmentIndex = $index;

                        return true;
                    }
                }

                return false;
            });

        abort_unless($message && $attachmentIndex !== null, 404);
        $attachment = $message->imageAttachments()[$attachmentIndex];

        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('local');
        if (! $disk->exists($attachment['path'])) {
            $label = htmlspecialchars(__('ui.photo_unavailable'), ENT_QUOTES | ENT_XML1, 'UTF-8');
            $placeholder = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 320 200"><defs><filter id="b"><feGaussianBlur stdDeviation="18"/></filter><linearGradient id="g"><stop stop-color="#274650"/><stop offset="1" stop-color="#8ab9a9"/></linearGradient></defs><rect width="320" height="200" fill="url(#g)"/><g filter="url(#b)" opacity=".7" fill="#d9f2e8"><circle cx="95" cy="76" r="50"/><circle cx="235" cy="145" r="62"/></g><text x="160" y="105" text-anchor="middle" font-family="sans-serif" font-size="16" font-weight="700" fill="#fff" stroke="#273e43" stroke-width="3" paint-order="stroke">'.$label.'</text></svg>';

            return response($placeholder, 200, [
                'Content-Type' => 'image/svg+xml; charset=UTF-8',
                'Cache-Control' => 'private, no-store',
                'Pragma' => 'no-cache',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        $path = $attachment['path'];

        $headers = [
            'Content-Type' => $disk->mimeType($path) ?: 'application/octet-stream',
            'Cache-Control' => 'private, no-store',
            'Pragma' => 'no-cache',
            'X-Content-Type-Options' => 'nosniff',
        ];
        if ($request->boolean('download')) {
            $headers['Content-Disposition'] = 'attachment; filename="put-'.$uuid.'.webp"';
        }

        return response()->stream(function () use ($disk, $path): void {
            $stream = $disk->readStream($path);
            if (! is_resource($stream)) {
                return;
            }

            fpassthru($stream);
            fclose($stream);
        }, 200, $headers);
    }
}
