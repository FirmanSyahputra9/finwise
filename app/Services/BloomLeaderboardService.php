<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class BloomLeaderboardService
{
    /** @return list<array{nickname: string, avatarUrl: string|null, emoji: string, coins: int, isMe: bool}> */
    public function get(User $user, string $period): array
    {
        abort_unless(in_array($period, ['season', 'global'], true), 403);

        $metric = $period === 'season' ? 'season_coins_earned' : 'total_coins_earned';
        $players = DB::table('bloom_garden_saves')
            ->join('users', 'users.id', '=', 'bloom_garden_saves.user_id')
            ->select('bloom_garden_saves.user_id', 'users.name', 'users.profile_photo_path')
            ->addSelect("bloom_garden_saves.{$metric} as coins")
            ->orderByDesc("bloom_garden_saves.{$metric}")
            ->orderBy('users.name')
            ->limit(50)
            ->get();

        $currentUserId = $user->id;
        $rankedUserIds = array_map('intval', $players->pluck('user_id')->all());
        if (! in_array($currentUserId, $rankedUserIds, true)) {
            $ownSave = DB::table('bloom_garden_saves')
                ->join('users', 'users.id', '=', 'bloom_garden_saves.user_id')
                ->select('bloom_garden_saves.user_id', 'users.name', 'users.profile_photo_path')
                ->addSelect("bloom_garden_saves.{$metric} as coins")
                ->where('bloom_garden_saves.user_id', $currentUserId)
                ->first();
            if ($ownSave) {
                $players->push($ownSave);
            }
        }

        return array_values($players->sortByDesc('coins')->values()->map(fn ($player): array => [
            'nickname' => (string) $player->name,
            'avatarUrl' => $player->profile_photo_path
                ? route('profile.photo.show', ['path' => $player->profile_photo_path])
                : null,
            'emoji' => '🌸',
            'coins' => (int) $player->coins,
            'isMe' => (int) $player->user_id === $currentUserId,
        ])->all());
    }
}
