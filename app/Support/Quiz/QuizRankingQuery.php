<?php

namespace App\Support\Quiz;

use App\Models\Quiz as QuizModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * @phpstan-type GlobalLeaderboardEntry (object{
 *     user_id: int,
 *     name: mixed,
 *     average_percentile: float,
 *     average_rank: int|float,
 *     quiz_count: int<3, max>,
 *     display_name: string
 * }&\stdClass)
 * @phpstan-type QuizLeaderboardEntry (object{user_id: int, name: string, display_name: string, best_score: int, total_questions: int, attempts: int}&\stdClass)
 */
class QuizRankingQuery
{
    /** @return Collection<int, QuizLeaderboardEntry> */
    public static function forQuiz(int $quizId): Collection
    {
        return DB::table('quiz_attempts')
            ->join('users', 'users.id', '=', 'quiz_attempts.user_id')
            ->where('quiz_attempts.quiz_id', $quizId)
            ->whereNull('quiz_attempts.quiz_room_id')
            ->where('quiz_attempts.status', 'completed')
            ->select('users.id as user_id', 'users.name')
            ->selectRaw('MAX(quiz_attempts.score) as best_score')
            ->selectRaw('MAX(quiz_attempts.total_questions) as total_questions')
            ->selectRaw('COUNT(*) as attempts')
            ->groupBy('users.id', 'users.name')
            ->orderByDesc('best_score')
            ->orderBy('users.name')
            ->get()
            ->map(static fn (object $player): object => (object) [
                'user_id' => (int) $player->user_id,
                'name' => (string) $player->name,
                'display_name' => (string) $player->name,
                'best_score' => (int) $player->best_score,
                'total_questions' => (int) $player->total_questions,
                'attempts' => (int) $player->attempts,
            ]);
    }

    /** @return Collection<int, GlobalLeaderboardEntry> */
    public static function globalLeaderboard(): Collection
    {
        $attempts = DB::table('quiz_attempts')
            ->join('quizzes', 'quizzes.id', '=', 'quiz_attempts.quiz_id')
            ->join('users', 'users.id', '=', 'quiz_attempts.user_id')
            ->whereNull('quiz_attempts.quiz_room_id')
            ->where('quiz_attempts.status', 'completed')
            ->select('quiz_attempts.user_id', 'quiz_attempts.quiz_id', 'quiz_attempts.score', 'quiz_attempts.total_questions', 'users.name')
            ->get();

        $bestByQuiz = [];
        foreach ($attempts as $attempt) {
            $userId = (int) $attempt->user_id;
            $quizId = (int) $attempt->quiz_id;
            $candidate = [
                'user_id' => $userId,
                'name' => $attempt->name,
                'score' => (int) $attempt->score,
                'total' => (int) $attempt->total_questions,
            ];
            $current = $bestByQuiz[$quizId][$userId] ?? null;
            if ($current === null || $candidate['score'] * $current['total'] > $current['score'] * $candidate['total']) {
                $bestByQuiz[$quizId][$userId] = $candidate;
            }
        }

        $globalStats = [];
        foreach ($bestByQuiz as $participants) {
            $participants = array_values($participants);
            usort(
                $participants,
                static fn (array $left, array $right): int => ($right['score'] * $left['total']) <=> ($left['score'] * $right['total']) ?: ($left['user_id'] <=> $right['user_id']),
            );
            $participantCount = count($participants);
            $previousParticipant = null;
            $rank = 0;
            foreach ($participants as $index => $participant) {
                if ($previousParticipant === null || $participant['score'] * $previousParticipant['total'] < $previousParticipant['score'] * $participant['total']) {
                    $rank = $index + 1;
                }
                $previousParticipant = $participant;
                $percentile = $participantCount > 1 ? (($participantCount - $rank) / ($participantCount - 1)) * 100 : 100;
                $userId = $participant['user_id'];
                $globalStats[$userId] ??= [
                    'user_id' => $userId,
                    'name' => $participant['name'],
                    'percentile_total' => 0.0,
                    'rank_total' => 0,
                    'quiz_count' => 0,
                ];
                $globalStats[$userId]['percentile_total'] += $percentile;
                $globalStats[$userId]['rank_total'] += $rank;
                $globalStats[$userId]['quiz_count']++;
            }
        }

        return collect($globalStats)
            ->filter(fn (array $player): bool => $player['quiz_count'] >= 3)
            ->map(fn (array $player): object => (object) [
                'user_id' => $player['user_id'],
                'name' => $player['name'],
                'display_name' => (string) $player['name'],
                'average_percentile' => $player['percentile_total'] / $player['quiz_count'],
                'average_rank' => $player['rank_total'] / $player['quiz_count'],
                'quiz_count' => $player['quiz_count'],
            ])
            ->sort(fn (object $left, object $right): int => ($right->average_percentile <=> $left->average_percentile)
                ?: ($right->quiz_count <=> $left->quiz_count)
                ?: ($left->average_rank <=> $right->average_rank)
                ?: strcasecmp($left->name, $right->name))
            ->values();
    }

    /** @return Builder<QuizModel> */
    public static function popularQuizzes(): Builder
    {
        $playerCounts = DB::table('quiz_participants')
            ->select('quiz_id')
            ->selectRaw('COUNT(DISTINCT user_id) as player_count')
            ->groupBy('quiz_id');

        return QuizModel::query()
            ->joinSub($playerCounts, 'quiz_player_counts', fn ($join) => $join->on('quizzes.id', '=', 'quiz_player_counts.quiz_id'))
            ->with('user')
            ->select('quizzes.*', 'quiz_player_counts.player_count')
            ->orderByDesc('quiz_player_counts.player_count')
            ->orderByDesc('quizzes.created_at');
    }
}
