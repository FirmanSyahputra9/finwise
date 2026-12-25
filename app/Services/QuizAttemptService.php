<?php

namespace App\Services;

use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use App\Support\Quiz\QuizScoring;
use Illuminate\Support\Facades\DB;

class QuizAttemptService
{
    /** @return array{attempt: QuizAttempt, snapshot: array<string, mixed>, max_score_points_hundredths: int} */
    public function startSolo(User $user, Quiz $quiz, ?int $roomId = null): array
    {
        $built = app(QuizAttemptSnapshotService::class)->build($quiz);
        $snapshot = $built['snapshot'];
        $questions = $snapshot['questions'] ?? [];
        abort_if($questions === [], 422, 'Kuis ini tidak memiliki soal untuk attempt.');

        $attempt = DB::transaction(function () use ($quiz, $user, $roomId, $snapshot, $questions): QuizAttempt {
            DB::table('quiz_participants')->insertOrIgnore([
                'quiz_id' => $quiz->id,
                'user_id' => $user->id,
                'created_at' => now(),
            ]);

            return QuizAttempt::query()->create([
                'quiz_id' => $quiz->id,
                'quiz_room_id' => $roomId,
                'user_id' => $user->id,
                'score' => 0,
                'total_questions' => count($questions),
                'status' => 'in_progress',
                'duration_seconds' => null,
                'score_points' => 0,
                'max_score_points' => 0,
                'result_snapshot' => $snapshot,
            ]);
        });

        if ($this->usesSeparateCategoryDurations($snapshot, $questions)) {
            $firstCategory = (int) ($questions[0]['category_index'] ?? 0);
            $snapshot['category_timing'] = [
                'active_category_index' => $firstCategory,
                'active_started_at' => now()->timestamp,
                'elapsed_seconds_by_category' => [],
            ];
            $attempt->result_snapshot = $snapshot;
            $attempt->save();
        }

        return [
            'attempt' => $attempt,
            'snapshot' => $snapshot,
            'max_score_points_hundredths' => $built['max_score_points_hundredths'],
        ];
    }

    /** @return array{data: list<array{attempt_id: int, quiz_id: int, score: int, total_questions: int, score_points: float|null, max_score_points: float|null, duration_seconds: int|null, completed_at: string|null}>, meta: array{page: int, per_page: 20, total: int, last_page: int}} */
    public function history(User $user, int $quizId, int $page): array
    {
        Quiz::query()->findOrFail($quizId);
        $query = QuizAttempt::query()->where('quiz_id', $quizId)->where('user_id', $user->id)
            ->whereNull('quiz_room_id')->where('status', 'completed')->latest('id');
        $total = (clone $query)->count();
        $lastPage = max(1, (int) ceil($total / 20));
        $page = min($page, $lastPage);
        $results = $query->paginate(20, ['id', 'quiz_id', 'score', 'total_questions', 'score_points', 'max_score_points', 'duration_seconds', 'updated_at'], 'page', $page);

        return [
            'data' => array_values($results->getCollection()->map(static fn (QuizAttempt $attempt): array => [
                'attempt_id' => (int) $attempt->id,
                'quiz_id' => (int) $attempt->quiz_id,
                'score' => (int) $attempt->score,
                'total_questions' => (int) $attempt->total_questions,
                'score_points' => $attempt->score_points === null ? null : (float) $attempt->score_points,
                'max_score_points' => $attempt->max_score_points === null ? null : (float) $attempt->max_score_points,
                'duration_seconds' => $attempt->duration_seconds,
                'completed_at' => $attempt->updated_at?->toISOString(),
            ])->all()),
            'meta' => ['page' => $page, 'per_page' => 20, 'total' => $total, 'last_page' => $lastPage],
        ];
    }

    /** @return array<string, mixed> */
    public function question(User $user, int $attemptId, int $index, ?int $roomId = null): array
    {
        $attempt = QuizAttempt::query()->whereKey($attemptId)->where('user_id', $user->id)
            ->where('quiz_room_id', $roomId)->where('status', 'in_progress')->with('quiz')->firstOrFail();
        $snapshot = $attempt->result_snapshot ?? [];
        $questions = $snapshot['questions'] ?? [];
        abort_unless(isset($questions[$index]) && is_array($questions[$index]), 404);
        $separateCategoryTimer = $this->usesSeparateCategoryDurations($snapshot, $questions);
        $categoryTiming = $snapshot['category_timing'] ?? [];
        abort_if($separateCategoryTimer && (int) ($questions[$index]['category_index'] ?? 0) !== (int) ($categoryTiming['active_category_index'] ?? $questions[0]['category_index'] ?? 0), 403);
        $durationMinutes = (int) ($snapshot['duration_minutes'] ?? $attempt->quiz->duration_minutes);
        $deadline = $attempt->created_at?->copy()->addMinutes($durationMinutes);
        $remainingSeconds = $deadline === null ? 0 : max(0, (int) now()->diffInSeconds($deadline, false));
        $categoryDeadline = null;
        $categoryRemainingSeconds = null;
        if ($separateCategoryTimer) {
            $categoryIndex = (int) ($categoryTiming['active_category_index'] ?? $questions[0]['category_index'] ?? 0);
            $categoryStartedAt = (int) ($categoryTiming['active_started_at'] ?? $attempt->created_at->getTimestamp());
            $categoryDeadline = now()->setTimestamp($categoryStartedAt + $this->categoryDurationSeconds($questions, $categoryIndex));
            $categoryRemainingSeconds = max(0, $categoryDeadline->getTimestamp() - now()->getTimestamp());
        }

        return [
            'attempt_id' => (int) $attempt->id,
            'status' => $attempt->status,
            'question_index' => $index,
            'doubtful' => (bool) ($questions[$index]['doubtful'] ?? false),
            'immediate_correction' => (bool) ($snapshot['settings']['immediate_correction'] ?? false),
            'correction' => (($questions[$index]['answer_checked'] ?? false) && ($snapshot['settings']['immediate_correction'] ?? false)) ? [
                'correct_answers' => $questions[$index]['correct_answers'] ?? [],
                'explanation' => $questions[$index]['explanation'] ?? '',
                'explanation_images' => app(QuizAttemptSnapshotService::class)->imageLinks($questions[$index]['images']['explanation'] ?? []),
            ] : null,
            'total_questions' => (int) $attempt->total_questions,
            'selected_answers' => array_values(array_map('strval', $questions[$index]['selected_answers'] ?? [])),
            'question' => app(QuizAttemptSnapshotService::class)->publicQuestion($questions[$index], $index),
            'timer' => [
                'mode' => $separateCategoryTimer ? 'separate_categories' : 'overall',
                'active_category_index' => $separateCategoryTimer ? (int) $categoryTiming['active_category_index'] : null,
                'deadline_at' => $separateCategoryTimer ? $categoryDeadline->toISOString() : $deadline?->toISOString(),
                'remaining_seconds' => $separateCategoryTimer ? $categoryRemainingSeconds : $remainingSeconds,
            ],
        ];
    }

    /** @return array<string, mixed> */
    public function result(User $user, int $attemptId, ?int $roomId = null): array
    {
        $attempt = QuizAttempt::query()->whereKey($attemptId)->where('user_id', $user->id)
            ->where('quiz_room_id', $roomId)->where('status', 'completed')->firstOrFail();
        $snapshot = $attempt->result_snapshot ?? [];
        $questions = $snapshot['questions'] ?? [];
        $showCorrection = (bool) ($snapshot['settings']['final_correction'] ?? false);

        $data = [
            'attempt_id' => (int) $attempt->id,
            'quiz_id' => (int) $attempt->quiz_id,
            'status' => 'completed',
            'score' => (int) $attempt->score,
            'total_questions' => (int) $attempt->total_questions,
            'score_points' => $attempt->score_points === null ? null : (string) $attempt->score_points,
            'max_score_points' => $attempt->max_score_points === null ? null : (string) $attempt->max_score_points,
            'duration_seconds' => $attempt->duration_seconds,
            'category_scores' => array_values($snapshot['category_scores'] ?? []),
            'final_correction' => $showCorrection,
        ];

        if ($showCorrection) {
            $snapshots = app(QuizAttemptSnapshotService::class);
            $data['questions'] = [];
            foreach ($questions as $index => $question) {
                $data['questions'][] = $snapshots->publicQuestion($question, (int) $index) + [
                    'selected_answers' => array_values(array_map('strval', $question['selected_answers'] ?? [])),
                    'correct_answers' => array_values(array_map('strval', $question['correct_answers'] ?? [])),
                    'is_correct' => (bool) ($question['is_correct'] ?? false),
                    'points_earned' => isset($question['points_earned']) ? (string) $question['points_earned'] : null,
                    'explanation' => (string) ($question['explanation'] ?? ''),
                    'explanation_images' => $snapshots->imageLinks($question['images']['explanation'] ?? []),
                ];
            }
        }

        return $data;
    }

    /** @param list<string> $answerIds
     * @return array{attempt_id: int, question_index: int, selected_answers: list<string>}
     */
    public function saveAnswer(User $user, int $attemptId, int $index, array $answerIds, ?int $roomId = null, bool $check = false, bool $doubtful = false): array
    {
        return DB::transaction(function () use ($user, $attemptId, $index, $answerIds, $roomId, $check, $doubtful): array {
            $attempt = QuizAttempt::query()->whereKey($attemptId)->where('user_id', $user->id)
                ->where('quiz_room_id', $roomId)->where('status', 'in_progress')->lockForUpdate()->firstOrFail();
            $snapshot = $attempt->result_snapshot ?? [];
            $questions = $snapshot['questions'] ?? [];
            abort_unless(isset($questions[$index]) && is_array($questions[$index]), 404);
            $question = $questions[$index];
            abort_if(($question['answer_checked'] ?? false) === true, 409);

            $separateCategoryTimer = $this->usesSeparateCategoryDurations($snapshot, $questions);
            if ($separateCategoryTimer) {
                $timing = $snapshot['category_timing'] ?? [];
                $activeCategory = (int) ($timing['active_category_index'] ?? $questions[0]['category_index'] ?? 0);
                abort_unless((int) ($question['category_index'] ?? 0) === $activeCategory, 403);
                $startedAt = (int) ($timing['active_started_at'] ?? $attempt->created_at->getTimestamp());
                abort_if(now()->timestamp >= $startedAt + $this->categoryDurationSeconds($questions, $activeCategory), 410);
            } else {
                $durationMinutes = (int) ($snapshot['duration_minutes'] ?? $attempt->quiz()->value('duration_minutes'));
                abort_if($attempt->created_at?->copy()->addMinutes($durationMinutes)->isPast(), 410);
            }

            $availableIds = array_map(static fn (array $choice): string => (string) ($choice['id'] ?? ''), $question['choices'] ?? []);
            $selected = array_values(array_unique(array_map('strval', $answerIds)));
            abort_unless(array_diff($selected, $availableIds) === [], 422);
            $multiple = (bool) ($question['multiple'] ?? count($question['correct_answers'] ?? []) > 1);
            abort_if(! $multiple && count($selected) > 1, 422);

            $snapshot['questions'][$index]['selected_answers'] = $selected;
            if ($check) {
                abort_unless($snapshot['settings']['immediate_correction'] ?? false, 403);
                abort_if($selected === [], 422);
                $snapshot['questions'][$index]['answer_checked'] = true;
            }
            $snapshot['questions'][$index]['doubtful'] = ! $check && $doubtful;
            $attempt->result_snapshot = $snapshot;
            $attempt->save();

            return ['attempt_id' => (int) $attempt->id, 'question_index' => $index, 'selected_answers' => $selected];
        });
    }

    /** @return array<string, mixed> */
    public function advanceCategory(User $user, int $attemptId, ?int $roomId = null): array
    {
        return DB::transaction(function () use ($user, $attemptId, $roomId): array {
            $attempt = QuizAttempt::query()->whereKey($attemptId)->where('user_id', $user->id)
                ->where('quiz_room_id', $roomId)->where('status', 'in_progress')->lockForUpdate()->firstOrFail();
            $snapshot = $attempt->result_snapshot ?? [];
            $questions = $snapshot['questions'] ?? [];
            abort_unless($this->usesSeparateCategoryDurations($snapshot, $questions), 409);
            $timing = $snapshot['category_timing'] ?? [];
            $activeCategory = (int) ($timing['active_category_index'] ?? $questions[0]['category_index'] ?? 0);
            $startedAt = (int) ($timing['active_started_at'] ?? $attempt->created_at->getTimestamp());
            $duration = $this->categoryDurationSeconds($questions, $activeCategory);
            $timedOut = now()->timestamp >= $startedAt + $duration;
            $categoryIndexes = [];
            foreach ($questions as $index => $question) {
                if ((int) ($question['category_index'] ?? 0) === $activeCategory) {
                    $categoryIndexes[] = $index;
                    if (! $timedOut) {
                        abort_if(($question['selected_answers'] ?? []) === [] || ($question['doubtful'] ?? false), 422);
                    }
                }
            }
            $nextCategory = null;
            foreach ($questions as $question) {
                $index = (int) ($question['category_index'] ?? 0);
                if ($index > $activeCategory && ($nextCategory === null || $index < $nextCategory)) {
                    $nextCategory = $index;
                }
            }
            abort_if($nextCategory === null, 409, 'Tidak ada kategori berikutnya; selesaikan attempt.');

            $elapsed = $timedOut ? $duration : max(0, now()->getTimestamp() - $startedAt);
            $timing['elapsed_seconds_by_category'][$activeCategory] = $elapsed;
            $timing['active_category_index'] = $nextCategory;
            $timing['active_started_at'] = now()->timestamp;
            $snapshot['category_timing'] = $timing;
            $attempt->result_snapshot = $snapshot;
            $attempt->save();

            $firstQuestionIndex = array_key_first(array_filter($questions, static fn (array $question): bool => (int) ($question['category_index'] ?? 0) === $nextCategory));
            abort_if($firstQuestionIndex === null, 409);
            $deadline = now()->copy()->addSeconds($this->categoryDurationSeconds($questions, $nextCategory));

            return [
                'attempt_id' => (int) $attempt->id,
                'active_category_index' => $nextCategory,
                'timed_out' => $timedOut,
                'elapsed_seconds_by_category' => $timing['elapsed_seconds_by_category'],
                'question' => app(QuizAttemptSnapshotService::class)->publicQuestion($questions[$firstQuestionIndex], (int) $firstQuestionIndex),
                'timer' => ['mode' => 'separate_categories', 'deadline_at' => $deadline->toISOString(), 'remaining_seconds' => $this->categoryDurationSeconds($questions, $nextCategory)],
            ];
        });
    }

    /** @return array{attempt_id: int, status: string, score: int, total_questions: int, score_points: string, max_score_points: string, duration_seconds: int, category_scores: list<array{category: string, score: string, max: string}>} */
    public function completeSolo(User $user, int $attemptId, ?int $roomId = null): array
    {
        return DB::transaction(function () use ($user, $attemptId, $roomId): array {
            $attempt = QuizAttempt::query()->whereKey($attemptId)->where('user_id', $user->id)
                ->where('quiz_room_id', $roomId)->where('status', 'in_progress')->with('quiz')->lockForUpdate()->firstOrFail();
            $snapshot = $attempt->result_snapshot ?? [];
            $questions = $snapshot['questions'] ?? [];
            abort_if($questions === [], 422);
            $separateCategoryTimer = $this->usesSeparateCategoryDurations($snapshot, $questions);
            $categoryTiming = $snapshot['category_timing'] ?? [];
            $activeCategory = (int) ($categoryTiming['active_category_index'] ?? $questions[0]['category_index'] ?? 0);
            $categoryIndexes = array_map(static fn (array $question): int => (int) ($question['category_index'] ?? 0), $questions);
            $lastCategory = 0;
            foreach ($categoryIndexes as $categoryIndex) {
                $lastCategory = max($lastCategory, $categoryIndex);
            }
            abort_if($separateCategoryTimer && $activeCategory !== $lastCategory, 409);
            $activeCategoryStartedAt = (int) ($categoryTiming['active_started_at'] ?? $attempt->created_at->getTimestamp());
            $activeCategoryDuration = $separateCategoryTimer ? $this->categoryDurationSeconds($questions, $activeCategory) : 0;
            $activeCategoryTimedOut = $separateCategoryTimer && now()->timestamp >= $activeCategoryStartedAt + $activeCategoryDuration;
            $durationMinutes = (int) ($snapshot['duration_minutes'] ?? $attempt->quiz->duration_minutes);
            $deadline = $attempt->created_at?->copy()->addMinutes($durationMinutes);
            $timedOut = ! $separateCategoryTimer && $deadline !== null && now()->greaterThanOrEqualTo($deadline);

            $score = 0;
            $scorePointsHundredths = 0;
            $maxPointsHundredths = 0;
            $categoryTotals = [];
            foreach ($questions as $index => &$question) {
                $selected = array_values(array_unique(array_map('strval', $question['selected_answers'] ?? [])));
                $questionTimedOut = $timedOut || ($activeCategoryTimedOut && (int) ($question['category_index'] ?? 0) === $activeCategory);
                $pastCategory = $separateCategoryTimer && (int) ($question['category_index'] ?? 0) < $activeCategory;
                abort_if(($selected === [] || ($question['doubtful'] ?? false)) && ! $questionTimedOut && ! $pastCategory, 422);
                $correctAnswers = array_values(array_map('strval', $question['correct_answers'] ?? []));
                $isCorrect = isset($question['choice_points']) && ($question['choice_selection_mode'] ?? 'single') === 'single'
                    ? count($selected) === 1 && in_array($selected[0], $correctAnswers, true)
                    : QuizScoring::answersMatch($selected, $correctAnswers);
                if (isset($question['choice_points'])) {
                    $earned = array_sum(array_map(
                        static fn (string $choiceId): int => in_array($choiceId, $correctAnswers, true)
                            ? QuizScoring::pointsToHundredths((string) ($question['choice_points'][$choiceId] ?? '0'))
                            : 0,
                        $selected,
                    ));
                    $correctPoints = array_map(
                        static fn (string $choiceId): int => QuizScoring::pointsToHundredths((string) ($question['choice_points'][$choiceId] ?? '0')),
                        $correctAnswers,
                    );
                    $max = ($question['choice_selection_mode'] ?? 'single') === 'single' && $correctPoints !== []
                        ? max($correctPoints)
                        : array_sum($correctPoints);
                    $question['points_earned'] = QuizScoring::hundredthsToPoints($earned);
                } else {
                    $max = QuizScoring::pointsToHundredths((string) ($question['points'] ?? '1'));
                    $earned = $isCorrect ? $max : 0;
                    $question['points_earned'] = QuizScoring::hundredthsToPoints($earned);
                }
                $question['is_correct'] = $isCorrect;
                $score += $isCorrect ? 1 : 0;
                $scorePointsHundredths += $earned;
                $maxPointsHundredths += $max;
                if (isset($question['category'])) {
                    $categoryIndex = (string) ($question['category_index'] ?? $index);
                    $categoryTotals[$categoryIndex] ??= ['category' => (string) $question['category'], 'score' => 0, 'max' => 0];
                    $categoryTotals[$categoryIndex]['score'] += $earned;
                    $categoryTotals[$categoryIndex]['max'] += $max;
                }
            }
            unset($question);

            if ($separateCategoryTimer) {
                $elapsed = array_sum($categoryTiming['elapsed_seconds_by_category'] ?? [])
                    + min($activeCategoryDuration, max(0, now()->getTimestamp() - $activeCategoryStartedAt));
                $categoryTiming['elapsed_seconds_by_category'][$activeCategory] = min($activeCategoryDuration, max(0, now()->getTimestamp() - $activeCategoryStartedAt));
                $snapshot['category_timing'] = $categoryTiming;
            } else {
                $elapsed = $attempt->created_at === null ? 0 : max(0, (int) $attempt->created_at->diffInSeconds(now()));
            }
            if ($timedOut) {
                $elapsed = min($elapsed, $durationMinutes * 60);
            }
            $categoryScores = array_values(array_map(static fn (array $category): array => [
                'category' => $category['category'],
                'score' => QuizScoring::hundredthsToPoints($category['score']),
                'max' => QuizScoring::hundredthsToPoints($category['max']),
            ], $categoryTotals));
            $snapshot['questions'] = $questions;
            $scorePoints = QuizScoring::hundredthsToPoints($scorePointsHundredths);
            $maxScorePoints = QuizScoring::hundredthsToPoints($maxPointsHundredths);
            $snapshot['score_points'] = $scorePoints;
            $snapshot['max_score_points'] = $maxScorePoints;
            $snapshot['category_scores'] = $categoryScores;
            $snapshot['completed_at'] = now()->toIso8601String();
            $attempt->forceFill([
                'score' => $score,
                'total_questions' => count($questions),
                'status' => 'completed',
                'duration_seconds' => $elapsed,
                'score_points' => (float) $scorePoints,
                'max_score_points' => (float) $maxScorePoints,
                'result_snapshot' => $snapshot,
            ])->save();

            return [
                'attempt_id' => (int) $attempt->id,
                'status' => 'completed',
                'score' => $score,
                'total_questions' => count($questions),
                'score_points' => $scorePoints,
                'max_score_points' => $maxScorePoints,
                'duration_seconds' => $elapsed,
                'category_scores' => $categoryScores,
            ];
        });
    }

    /** @param array<string, mixed> $snapshot
     * @param  list<array<string, mixed>>  $questions
     */
    private function usesSeparateCategoryDurations(array $snapshot, array $questions): bool
    {
        if (! ($snapshot['settings']['categorized'] ?? false) || ($snapshot['settings']['same_category_duration'] ?? false)) {
            return false;
        }
        $durations = [];
        foreach ($questions as $question) {
            $categoryIndex = (int) ($question['category_index'] ?? 0);
            $durations[$categoryIndex] ??= $question['category_duration_minutes'] ?? null;
        }

        return count($durations) > 1
            && collect($durations)->every(fn (mixed $minutes): bool => is_numeric($minutes) && (int) $minutes > 0);
    }

    /** @param list<array<string, mixed>> $questions */
    private function categoryDurationSeconds(array $questions, int $categoryIndex): int
    {
        foreach ($questions as $question) {
            if ((int) ($question['category_index'] ?? 0) === $categoryIndex) {
                return max(1, (int) ($question['category_duration_minutes'] ?? 1)) * 60;
            }
        }

        return 60;
    }
}
