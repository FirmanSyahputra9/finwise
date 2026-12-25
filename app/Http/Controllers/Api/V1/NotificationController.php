<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ApiNotificationResource;
use App\Models\DatabaseNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'unread' => ['sometimes', 'boolean'],
        ]);
        $query = $request->user()->notifications();
        if (filter_var($validated['unread'] ?? false, FILTER_VALIDATE_BOOL)) {
            $query->whereNull('read_at');
        }
        $notifications = $query->latest()->paginate((int) ($validated['per_page'] ?? 20));

        return response()->json([
            'data' => ApiNotificationResource::collection($notifications->getCollection())->resolve($request),
            'meta' => [
                'current_page' => $notifications->currentPage(),
                'per_page' => $notifications->perPage(),
                'last_page' => $notifications->lastPage(),
                'total' => $notifications->total(),
                'unread_count' => $request->user()->unreadNotifications()->count(),
                'links' => ['next' => $notifications->nextPageUrl(), 'previous' => $notifications->previousPageUrl()],
            ],
        ]);
    }

    public function markRead(Request $request, string $notification): JsonResponse
    {
        $item = $this->ownedNotification($request, $notification);
        abort_if(in_array($item->data['type'] ?? null, ['quiz_team_invitation', 'chat_connection_request'], true), 422);
        $item->markAsRead();

        return response()->json(['data' => null]);
    }

    public function markAllRead(Request $request): JsonResponse
    {
        $request->user()->unreadNotifications()
            ->where(function ($query): void {
                $query->whereNull('data->type')
                    ->orWhereNotIn('data->type', ['quiz_team_invitation', 'chat_connection_request']);
            })
            ->update(['read_at' => now()]);

        return response()->json(['data' => null]);
    }

    public function destroy(Request $request, string $notification): JsonResponse
    {
        $this->ownedNotification($request, $notification)->delete();

        return response()->json(['data' => null]);
    }

    private function ownedNotification(Request $request, string $id): DatabaseNotification
    {
        return $request->user()->notifications()->whereKey($id)->firstOrFail();
    }
}
