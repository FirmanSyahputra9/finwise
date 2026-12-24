<?php

namespace App\Support\Chat;

use App\Models\ChatConnection;
use App\Models\ChatContactNickname;
use Illuminate\Support\Collection;

class ChatContactNames
{
    /** @return Collection<int, string> User ID to the current user's private nickname. */
    public static function forOwner(int $ownerId): Collection
    {
        $contactIds = ChatConnection::query()
            ->where('status', 'accepted')
            ->where(fn ($query) => $query->where('user_one_id', $ownerId)->orWhere('user_two_id', $ownerId))
            ->get(['user_one_id', 'user_two_id'])
            ->map(fn (ChatConnection $connection): int => (int) ($connection->user_one_id === $ownerId ? $connection->user_two_id : $connection->user_one_id));

        return ChatContactNickname::query()
            ->where('owner_id', $ownerId)
            ->whereIn('contact_id', $contactIds)
            ->pluck('nickname', 'contact_id');
    }
}
