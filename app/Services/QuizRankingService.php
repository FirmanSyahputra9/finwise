<?php

namespace App\Services;

use App\Models\User;
use App\Support\Chat\ChatContactNames;
use App\Support\Quiz\QuizRankingQuery;

class QuizRankingService
{
    /** @return array{data: list<array<string, mixed>>, meta: array{total: int, limit: 50}, viewer_rank: int|null} */
    public function forQuiz(User $viewer, int $quizId): array
    {
        $players = array_values(QuizRankingQuery::forQuiz($quizId)->map(static fn (object $player): array => [
            'user_id' => $player->user_id,
            'name' => $player->name,
            'stats' => [
                'best_score' => $player->best_score,
                'total_questions' => $player->total_questions,
                'attempts' => $player->attempts,
            ],
        ])->all());

        return $this->response($players, $viewer);
    }

    /** @return array{data: list<array<string, mixed>>, meta: array{total: int, limit: 50}, viewer_rank: int|null} */
    public function global(User $viewer): array
    {
        $players = array_values(QuizRankingQuery::globalLeaderboard()->map(static fn (object $player): array => [
            'user_id' => $player->user_id,
            'name' => (string) $player->name,
            'stats' => [
                'average_percentile' => $player->average_percentile,
                'average_rank' => $player->average_rank,
                'quiz_count' => $player->quiz_count,
            ],
        ])->all());

        return $this->response($players, $viewer);
    }

    /**
     * @param  list<array{user_id: int, name: string, stats: array<string, int|float>}>  $players
     * @return array{data: list<array<string, mixed>>, meta: array{total: int, limit: 50}, viewer_rank: int|null}
     */
    private function response(array $players, User $viewer): array
    {
        $viewerIndex = null;
        foreach ($players as $index => $player) {
            if ($player['user_id'] === (int) $viewer->id) {
                $viewerIndex = $index;
                break;
            }
        }

        $indices = $players === [] ? [] : range(0, min(count($players), 50) - 1);
        if (is_int($viewerIndex) && $viewerIndex >= 50) {
            $indices[] = $viewerIndex;
        }

        $contactNames = ChatContactNames::forOwner((int) $viewer->id);
        $data = [];
        foreach ($indices as $index) {
            $player = $players[$index];
            $data[] = array_merge([
                'rank' => $index + 1,
                'user_id' => $player['user_id'],
                'name' => $player['name'],
                'display_name' => $contactNames->get($player['user_id']) ?: $player['name'],
            ], $player['stats']);
        }

        return [
            'data' => $data,
            'meta' => ['total' => count($players), 'limit' => 50],
            'viewer_rank' => is_int($viewerIndex) ? $viewerIndex + 1 : null,
        ];
    }
}
