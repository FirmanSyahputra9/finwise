<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class MarioScoreService
{
    /** @return array{score: int, duplicate: bool} */
    public function record(User $user, int $score, ?string $sessionId = null): array
    {
        Validator::make(['score' => $score], ['score' => ['required', 'integer', 'min:0', 'max:1000000']])->validate();

        if ($sessionId !== null) {
            $existing = DB::table('mario_scores')->where('user_id', $user->id)->where('client_session_id', $sessionId)->first();
            if ($existing) {
                return ['score' => (int) $existing->score, 'duplicate' => true];
            }
        }

        $attributes = [
            'user_id' => $user->id,
            'score' => $score,
            'created_at' => now(),
            'updated_at' => now(),
        ];
        if ($sessionId !== null) {
            $attributes['client_session_id'] = $sessionId;
            $inserted = DB::table('mario_scores')->insertOrIgnore($attributes);
            if ($inserted === 0) {
                $existing = DB::table('mario_scores')->where('user_id', $user->id)->where('client_session_id', $sessionId)->first();

                return ['score' => (int) ($existing->score ?? $score), 'duplicate' => true];
            }
        } else {
            DB::table('mario_scores')->insert($attributes);
        }

        return ['score' => $score, 'duplicate' => false];
    }

    /** @return array{data: list<array{rank: int, user_id: int, name: string, score: int, total_score: int, games_played: int}>, meta: array{current_page: int, per_page: int, last_page: int, total: int}} */
    public function rankings(string $mode, int $perPage, int $page): array
    {
        $players = DB::table('mario_scores')
            ->join('users', 'users.id', '=', 'mario_scores.user_id')
            ->select('users.id as user_id', 'users.name')
            ->selectRaw('SUM(mario_scores.score) as total_score')
            ->selectRaw('COUNT(*) as games_played')
            ->selectRaw('MAX(mario_scores.score) as best_score')
            ->groupBy('users.id', 'users.name');
        $sortColumn = $mode === 'cumulative' ? 'total_score' : 'best_score';
        $total = (int) DB::query()->fromSub(clone $players, 'mario_ranking')->count();
        $rows = $players->orderByDesc($sortColumn)->orderByDesc($mode === 'cumulative' ? 'best_score' : 'total_score')->orderBy('users.name')
            ->forPage($page, $perPage)->get();
        $offset = ($page - 1) * $perPage;
        $data = array_values($rows->values()->map(fn (object $row, int $index): array => [
            'rank' => $offset + $index + 1,
            'user_id' => (int) $row->user_id,
            'name' => (string) $row->name,
            'score' => (int) ($mode === 'cumulative' ? $row->total_score : $row->best_score),
            'total_score' => (int) $row->total_score,
            'games_played' => (int) $row->games_played,
        ])->all());

        return ['data' => $data, 'meta' => [
            'current_page' => $page,
            'per_page' => $perPage,
            'last_page' => max(1, (int) ceil($total / $perPage)),
            'total' => $total,
        ]];
    }
}
