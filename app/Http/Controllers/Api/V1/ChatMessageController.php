<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\MarkChatMessagesReadApiRequest;
use App\Http\Requests\Api\V1\StoreChatMessageApiRequest;
use App\Http\Requests\Api\V1\StoreChatPhotoMessageApiRequest;
use App\Http\Requests\Api\V1\UpdateChatRetentionApiRequest;
use App\Services\ChatMessageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChatMessageController extends Controller
{
    public function readPosition(Request $request, string $type, int $id, ChatMessageService $messages): JsonResponse
    {
        return response()->json(['data' => [
            'last_read_message_id' => $messages->readPosition($request->user(), $type, $id),
        ]]);
    }

    public function markRead(MarkChatMessagesReadApiRequest $request, string $type, int $id, ChatMessageService $messages): JsonResponse
    {
        $lastReadMessageId = $messages->markRead(
            $request->user(), $type, $id, array_values(array_map('intval', $request->validated('message_ids'))),
        );

        return response()->json(['data' => ['last_read_message_id' => $lastReadMessageId]]);
    }

    public function updateRetention(UpdateChatRetentionApiRequest $request, string $type, int $id, ChatMessageService $messages): JsonResponse
    {
        $messages->updateRetention($request->user(), $type, $id, (int) $request->validated('days'));

        return response()->json(['data' => ['retention_days' => (int) $request->validated('days')]]);
    }

    public function index(Request $request, string $type, int $id, ChatMessageService $messages): JsonResponse
    {
        $filters = $request->validate([
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'before' => ['sometimes', 'integer', 'min:1'],
        ]);

        return response()->json($messages->list(
            $request->user(),
            $type,
            $id,
            (int) ($filters['per_page'] ?? 50),
            isset($filters['before']) ? (int) $filters['before'] : null,
        ));
    }

    public function store(StoreChatMessageApiRequest $request, string $type, int $id, ChatMessageService $messages): JsonResponse
    {
        $message = $messages->sendText($request->user(), $type, $id, $request->validated('message'));

        return response()->json(['data' => [
            'id' => $message->id,
            'sender' => ['id' => $message->sender->id, 'name' => $message->sender->name],
            'kind' => 'text',
            'body' => $message->body,
            'created_at' => $message->created_at?->toISOString(),
        ]], 201);
    }

    public function storePhotos(StoreChatPhotoMessageApiRequest $request, string $type, int $id, ChatMessageService $messages): JsonResponse
    {
        $message = $messages->sendImages($request->user(), $type, $id, $request->photos(), $request->validated('message') ?? '');

        return response()->json(['data' => $messages->serializeMessage($message)], 201);
    }
}
