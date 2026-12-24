<?php

namespace App\Livewire\Concerns\Quiz;

use App\Models\Quiz as QuizModel;
use App\Models\QuizAttempt;
use App\Models\QuizRoom;
use App\Models\QuizRoomMember;
use App\Support\Quiz\QuizScoring;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

trait PlaysSoloQuizAttempt
{
    public function startQuiz(int $id): void
    {
        QuizModel::query()->findOrFail($id);
        abort_if(Auth::id() === null || $this->activeQuizId !== null, 403);
        $this->pendingRoomId = null;
        if ($this->roomToken !== null) {
            $room = QuizRoom::query()->where('uuid', $this->roomToken)->firstOrFail();
            abort_unless((int) $room->quiz_id === $id && $room->members()->whereKey(Auth::id())->exists(), 403);
            abort_if(QuizAttempt::query()->where('quiz_room_id', $room->id)->where('user_id', Auth::id())->where('status', 'completed')->exists(), 409, __('ui.quiz_room_already_completed'));
            abort_if($room->status() === 'upcoming', 403);
            abort_if($room->status() === 'ended', 410, __('ui.quiz_room_ended'));
            $this->pendingRoomId = $room->id;
        }
        $this->pendingQuizId = $id;
        $this->showingRanking = false;
        $this->rankingQuizId = null;
        $this->showingGlobalRanking = false;
        $this->showingHistory = false;
        $this->historyQuizId = null;
        $this->historyAttemptId = null;
    }

    public function cancelQuizIntro(): void
    {
        if ($this->pendingRoomId !== null) {
            $room = QuizRoom::query()->whereKey($this->pendingRoomId)->firstOrFail();
            abort_unless($room->members()->whereKey(Auth::id())->exists(), 403);

            $this->redirectRoute('quiz.room.show', ['uuid' => $room->uuid], navigate: true);

            return;
        }

        $this->pendingQuizId = null;
    }

    public function beginQuiz(): void
    {
        abort_unless($this->pendingQuizId !== null && $this->activeQuizId === null, 403);
        $quiz = QuizModel::query()->findOrFail($this->pendingQuizId);
        $userId = Auth::id();
        abort_if($userId === null, 403);
        $room = null;
        if ($this->pendingRoomId !== null) {
            $room = QuizRoom::query()->whereKey($this->pendingRoomId)->where('quiz_id', $quiz->id)->firstOrFail();
            abort_unless($room->members()->whereKey($userId)->exists(), 403);
            abort_if(QuizAttempt::query()->where('quiz_room_id', $room->id)->where('user_id', $userId)->where('status', 'completed')->exists(), 409, __('ui.quiz_room_already_completed'));
            abort_unless($room->status() === 'active', 410, __('ui.quiz_room_ended'));
        }
        $this->activeQuizId = $quiz->id;
        $this->activeRoomId = $room?->id;
        $this->activeQuestionIndex = 0;
        $this->score = 0;
        $this->questionNavigationState = [];
        $this->questionNavigationDoubts = [];
        $this->showQuestionReviewPrompt = false;
        $this->questionReviewTargetIndex = null;
        $this->answerChecked = false;
        $this->quizFinished = false;
        $this->showingRanking = false;
        $this->rankingQuizId = null;
        $this->selectedAnswer = '';
        $this->selectedAnswers = [];
        $this->revealedCorrectAnswers = [];
        $this->revealedExplanation = '';
        $this->lastAnswerCorrect = false;
        $this->quizStartedAt = (int) now()->timestamp;
        $this->quizDurationMinutes = $quiz->duration_minutes;
        $this->quizElapsedSeconds = null;
        $this->activeCategoryTimerStartedAt = null;
        $this->categoryElapsedSecondsByIndex = [];
        $this->pendingQuizId = null;

        $this->categorizedAttempt = is_array($quiz->settings) && ($quiz->settings['categorized'] ?? false);
        $this->attemptQuestions = [];
        $this->attemptSettings = $quiz->settings ?? [];
        $this->activeAttemptId = null;
        $this->finalSnapshot = [];
        $this->categoryScores = [];
        $this->scorePointsHundredths = 0;
        $this->maxScorePointsHundredths = 0;
        $this->lastAnswerPointsHundredths = 0;
        $this->showingHistory = false;
        $this->historyQuizId = null;
        $this->historyAttemptId = null;

        DB::transaction(function () use ($quiz, $userId): void {
            DB::table('quiz_participants')->insertOrIgnore([
                'quiz_id' => $quiz->id,
                'user_id' => $userId,
                'created_at' => now(),
            ]);
            if ($this->categorizedAttempt) {
                $this->startCategorizedAttempt($quiz, (int) $userId);

                return;
            }
            $attempt = QuizAttempt::query()->create([
                'quiz_id' => $quiz->id,
                'quiz_room_id' => $this->activeRoomId,
                'user_id' => $userId,
                'score' => 0,
                'total_questions' => count($quiz->questions),
                'status' => 'in_progress',
                'result_snapshot' => [
                    'version' => 1,
                    'quiz_title' => $quiz->title,
                    'questions' => array_map(static function (array $question): array {
                        $answers = $question['answers'] ?? (isset($question['answer']) ? [$question['answer']] : []);

                        return [
                            'prompt' => (string) ($question['prompt'] ?? ''),
                            'choices' => array_map(static fn (string|int $id, mixed $text): array => ['id' => (string) $id, 'label' => (string) $id, 'text' => (string) $text], array_keys($question['choices'] ?? []), array_values($question['choices'] ?? [])),
                            'selected_answers' => [],
                            'correct_answers' => array_values(array_map('strval', $answers)),
                            'explanation' => (string) ($question['explanation'] ?? ''),
                            'images' => $question['_images'] ?? [],
                            'is_correct' => false,
                        ];
                    }, $quiz->questions ?? []),
                ],
            ]);
            $this->activeAttemptId = $attempt->id;
        });

        $this->dispatch('quiz-game-started');
    }

    public function expireQuiz(): void
    {
        abort_unless($this->activeQuizId && ! $this->quizFinished && ! $this->showingRanking, 403);

        $quiz = QuizModel::query()->findOrFail($this->activeQuizId);
        abort_unless($this->quizStartedAt !== null, 403);
        abort_unless($this->quizHasExpired(), 403);

        if ($this->usesSeparateCategoryDurations() && $this->activeCategoryTimerHasExpired() && ! $this->activeRoomHasExpired()) {
            $this->expireActiveCategory();

            return;
        }

        if ($this->categorizedAttempt) {
            if ($this->usesSeparateCategoryDurations() || (! ($this->attemptSettings['immediate_correction'] ?? false) && ! $this->answerChecked)) {
                $this->storeCategorizedSelection($this->activeQuestionIndex, $this->currentSelectedIds(), false);
            }
            if ($this->usesSeparateCategoryDurations()) {
                $this->recordActiveCategoryTime();
                $this->captureQuizElapsedSeconds();
            }
            $this->completeCategorizedAttempt();
        } else {
            $this->saveAttempt($quiz);
        }
        $this->captureQuizElapsedSeconds();
        $this->quizFinished = true;
        $this->answerChecked = false;
        $this->showQuestionReviewPrompt = false;
        $this->questionReviewTargetIndex = null;
    }

    public function advanceToNextCategory(): void
    {
        abort_unless($this->activeQuizId !== null && $this->activeAttemptId !== null && ! $this->quizFinished, 403);
        abort_unless($this->usesSeparateCategoryDurations(), 403);
        abort_unless($this->currentQuestionIsLastInCategory(), 403);

        if ($this->quizHasExpired()) {
            $this->expireQuiz();

            return;
        }

        $this->storeCategorizedSelection($this->activeQuestionIndex, $this->currentSelectedIds(), $this->answerChecked);
        if (! $this->currentCategoryHasAllAnswers()) {
            $this->addError('categoryTransition', __('ui.quiz_category_answers_required'));

            return;
        }

        $nextQuestionIndex = $this->nextCategoryQuestionIndex($this->activeCategoryIndex());
        $this->recordActiveCategoryTime();
        if ($nextQuestionIndex === null) {
            $this->captureQuizElapsedSeconds();
            $this->completeCategorizedAttempt();
            $this->quizFinished = true;
            $this->answerChecked = false;
            $this->dispatch('category-transition-completed');

            return;
        }

        $this->activeQuestionIndex = $nextQuestionIndex;
        $this->startCategoryTimer();
        $this->loadCategorizedSelection($nextQuestionIndex);
        $this->resetValidation('categoryTransition');
        $this->dispatch('category-transition-completed');
    }

    public function submitAnswer(): void
    {
        abort_unless($this->activeQuizId && ! $this->answerChecked && ! $this->quizFinished, 403);

        $quiz = QuizModel::query()->findOrFail($this->activeQuizId);
        if ($this->quizHasExpired()) {
            $this->expireQuiz();

            return;
        }
        if ($this->categorizedAttempt) {
            $this->submitCategorizedAnswer();

            return;
        }
        $question = $quiz->questions[$this->activeQuestionIndex] ?? abort(404);
        $selected = $this->currentSelectedIds();
        if ($selected === []) {
            $this->addError('selectedAnswer', __('ui.quiz_answer_required'));

            return;
        }
        abort_unless(array_diff($selected, array_keys($question['choices'])) === [], 422);
        $this->resetValidation('selectedAnswer');

        $correctAnswers = array_values(array_map('strval', (array) ($question['answers'] ?? (isset($question['answer']) ? [$question['answer']] : []))));
        sort($selected);
        sort($correctAnswers);
        $this->lastAnswerCorrect = $selected === $correctAnswers;
        if ($this->lastAnswerCorrect) {
            $this->score++;
        }
        $this->storeLegacyAttemptSelection($this->activeQuestionIndex, $selected, $this->lastAnswerCorrect);

        $this->answerChecked = true;
        $this->storeLegacyQuestionNavigationState($this->activeQuestionIndex);
    }

    public function navigateToQuestion(int $index): void
    {
        abort_unless($this->activeQuizId !== null && ! $this->quizFinished, 403);
        $quiz = QuizModel::query()->findOrFail($this->activeQuizId);
        abort_unless(($quiz->settings['question_number_navigation'] ?? false) === true, 403);
        $questionCount = $this->categorizedAttempt ? count($this->attemptQuestions) : count($quiz->questions ?? []);
        abort_unless($index >= 0 && $index < $questionCount, 404);

        if ($this->quizHasExpired()) {
            $this->expireQuiz();

            return;
        }
        if ($index === $this->activeQuestionIndex) {
            return;
        }

        if ($this->categorizedAttempt) {
            $currentCategoryIndex = (int) ($this->attemptQuestions[$this->activeQuestionIndex]['category_index'] ?? 0);
            $targetCategoryIndex = (int) ($this->attemptQuestions[$index]['category_index'] ?? 0);
            if ($this->usesSeparateCategoryDurations()) {
                abort_unless($targetCategoryIndex === $currentCategoryIndex, 403);
            }
            $this->storeCategorizedSelection($this->activeQuestionIndex, $this->currentSelectedIds(), $this->answerChecked);
            $this->activeQuestionIndex = $index;
            $this->loadCategorizedSelection($index);

            return;
        }

        $this->storeLegacyQuestionNavigationState($this->activeQuestionIndex);
        $this->activeQuestionIndex = $index;
        $this->loadLegacyQuestionNavigationState($index, $quiz->questions[$index]);
    }

    public function toggleQuestionDoubt(int $index): void
    {
        abort_unless($this->activeQuizId !== null && ! $this->quizFinished, 403);
        $quiz = QuizModel::query()->findOrFail($this->activeQuizId);
        abort_unless(($quiz->settings['question_number_navigation'] ?? false) === true, 403);
        $questionCount = $this->categorizedAttempt ? count($this->attemptQuestions) : count($quiz->questions ?? []);
        abort_unless($index >= 0 && $index < $questionCount, 404);

        if ($this->quizHasExpired()) {
            $this->expireQuiz();

            return;
        }

        if ($this->categorizedAttempt) {
            $currentCategoryIndex = (int) ($this->attemptQuestions[$this->activeQuestionIndex]['category_index'] ?? 0);
            $targetCategoryIndex = (int) ($this->attemptQuestions[$index]['category_index'] ?? 0);
            if ($this->usesSeparateCategoryDurations()) {
                abort_unless($targetCategoryIndex === $currentCategoryIndex, 403);
            }
        }

        $this->questionNavigationDoubts[$index] = ! ($this->questionNavigationDoubts[$index] ?? false);
    }

    public function nextQuestion(): void
    {
        abort_unless(! $this->showQuestionReviewPrompt, 403);
        if ($this->categorizedAttempt) {
            $this->advanceCategorizedQuestion();

            return;
        }
        abort_unless($this->activeQuizId && $this->answerChecked && ! $this->quizFinished, 403);

        $quiz = QuizModel::query()->findOrFail($this->activeQuizId);
        if ($this->quizHasExpired()) {
            $this->expireQuiz();

            return;
        }
        if ($this->activeQuestionIndex + 1 >= count($quiz->questions)) {
            if ($this->redirectToFirstQuestionNeedingReview()) {
                return;
            }
            $this->saveAttempt($quiz);
            $this->captureQuizElapsedSeconds();
            $this->quizFinished = true;

            return;
        }

        $this->activeQuestionIndex++;
        if (($this->attemptSettings['question_number_navigation'] ?? false) === true) {
            $this->loadLegacyQuestionNavigationState($this->activeQuestionIndex, $quiz->questions[$this->activeQuestionIndex]);
        } else {
            $this->answerChecked = false;
            $this->selectedAnswer = '';
            $this->selectedAnswers = [];
        }
    }

    public function previousQuestion(): void
    {
        abort_unless($this->categorizedAttempt && ! ($this->attemptSettings['immediate_correction'] ?? false) && $this->activeQuestionIndex > 0 && ! $this->quizFinished, 403);
        if ($this->quizHasExpired()) {
            $this->expireQuiz();

            return;
        }
        if ($this->usesSeparateCategoryDurations()) {
            abort_unless(
                (int) ($this->attemptQuestions[$this->activeQuestionIndex - 1]['category_index'] ?? 0) === $this->activeCategoryIndex(),
                403,
            );
        }
        $this->storeCategorizedSelection($this->activeQuestionIndex, $this->currentSelectedIds(), false);
        $this->activeQuestionIndex--;
        $this->loadCategorizedSelection($this->activeQuestionIndex);
    }

    public function continueQuestionReview(): void
    {
        abort_unless($this->activeQuizId && $this->showQuestionReviewPrompt && $this->questionReviewTargetIndex !== null, 403);
        if ($this->quizHasExpired()) {
            $this->showQuestionReviewPrompt = false;
            $this->questionReviewTargetIndex = null;
            $this->expireQuiz();

            return;
        }

        $questionToReview = $this->firstQuestionNeedingReview();
        $this->showQuestionReviewPrompt = false;
        $this->questionReviewTargetIndex = null;
        if ($questionToReview === null) {
            return;
        }

        $this->loadQuestionForReview($questionToReview);
        if (($this->attemptSettings['question_number_navigation'] ?? false) === true) {
            $this->dispatch('open-question-navigation');
        }
    }

    public function closeQuestionReviewPrompt(): void
    {
        abort_unless($this->showQuestionReviewPrompt, 403);
        $this->showQuestionReviewPrompt = false;
        $this->questionReviewTargetIndex = null;
    }

    public function backToLibrary(): void
    {
        if ($this->activeAttemptId !== null) {
            QuizAttempt::query()->whereKey($this->activeAttemptId)->where('user_id', Auth::id())->where('status', 'in_progress')->update(['status' => 'abandoned']);
        }
        if ($this->activeRoomId !== null) {
            $room = QuizRoom::query()->find($this->activeRoomId);
            if ($room) {
                $this->redirectRoute('quiz.room.show', ['uuid' => $room->uuid], navigate: true);

                return;
            }
        }
        $this->pendingQuizId = null;
        $this->pendingRoomId = null;
        $this->activeRoomId = null;
        $this->showingGlobalRanking = false;
        $this->activeQuizId = null;
        $this->quizStartedAt = null;
        $this->quizDurationMinutes = null;
        $this->quizElapsedSeconds = null;
        $this->activeCategoryTimerStartedAt = null;
        $this->categoryElapsedSecondsByIndex = [];
        $this->activeQuestionIndex = 0;
        $this->score = 0;
        $this->questionNavigationState = [];
        $this->questionNavigationDoubts = [];
        $this->answerChecked = false;
        $this->quizFinished = false;
        $this->showingRanking = false;
        $this->rankingQuizId = null;
        $this->selectedAnswer = '';
        $this->selectedAnswers = [];
        $this->attemptQuestions = [];
        $this->attemptSettings = [];
        $this->activeAttemptId = null;
        $this->finalSnapshot = [];
        $this->categorizedAttempt = false;
        $this->categoryScores = [];
        $this->scorePointsHundredths = 0;
        $this->maxScorePointsHundredths = 0;
        $this->lastAnswerPointsHundredths = 0;
        $this->revealedCorrectAnswers = [];
        $this->revealedExplanation = '';
        $this->showingHistory = false;
        $this->historyQuizId = null;
        $this->historyAttemptId = null;
    }

    /** @return list<string> */
    private function soloQuizProgressProperties(): array
    {
        return [
            'activeQuizId', 'activeQuestionIndex', 'score', 'quizStartedAt', 'quizDurationMinutes', 'quizElapsedSeconds',
            'activeCategoryTimerStartedAt', 'categoryElapsedSecondsByIndex',
            'answerChecked', 'quizFinished', 'selectedAnswer', 'selectedAnswers', 'attemptQuestions', 'activeAttemptId',
            'finalSnapshot', 'categorizedAttempt', 'lastAnswerPointsHundredths', 'revealedCorrectAnswers',
            'revealedExplanation', 'scorePointsHundredths', 'maxScorePointsHundredths', 'categoryScores',
            'attemptSettings', 'lastAnswerCorrect',
            'questionNavigationState',
            'questionNavigationDoubts',
            'activeRoomId',
        ];
    }

    private function soloQuizProgressKey(): string
    {
        return 'quiz.solo-progress.'.Auth::id();
    }

    /** @param array<string, mixed> $question */
    private function loadLegacyQuestionNavigationState(int $index, array $question): void
    {
        $state = $this->questionNavigationState[$index] ?? [
            'selected_answers' => [],
            'answer_checked' => false,
            'is_correct' => false,
        ];
        $selected = $state['selected_answers'];
        $correctAnswers = $question['answers'] ?? (isset($question['answer']) ? [$question['answer']] : []);
        $this->selectedAnswers = count($correctAnswers) > 1 ? $selected : [];
        $this->selectedAnswer = count($correctAnswers) === 1 && count($selected) === 1 ? $selected[0] : '';
        $this->answerChecked = $state['answer_checked'];
        $this->lastAnswerCorrect = $state['is_correct'];
        $this->resetValidation('selectedAnswer');
    }

    private function storeLegacyQuestionNavigationState(int $index): void
    {
        if (($this->attemptSettings['question_number_navigation'] ?? false) !== true) {
            return;
        }

        $this->questionNavigationState[$index] = [
            'selected_answers' => $this->currentSelectedIds(),
            'answer_checked' => $this->answerChecked,
            'is_correct' => $this->lastAnswerCorrect,
        ];
    }

    private function redirectToFirstQuestionNeedingReview(): bool
    {
        $questionToReview = $this->firstQuestionNeedingReview();
        if ($questionToReview === null) {
            return false;
        }

        $this->questionReviewTargetIndex = $questionToReview;
        $this->showQuestionReviewPrompt = true;

        return true;
    }

    private function firstQuestionNeedingReview(): ?int
    {
        if ($this->categorizedAttempt) {
            $this->storeCategorizedSelection($this->activeQuestionIndex, $this->currentSelectedIds(), $this->answerChecked);
            $attempt = QuizAttempt::query()->whereKey($this->activeAttemptId)->where('user_id', Auth::id())->firstOrFail();
            $savedQuestions = $attempt->result_snapshot['questions'] ?? [];
            $questionCount = count($this->attemptQuestions);
        } else {
            $this->storeLegacyQuestionNavigationState($this->activeQuestionIndex);
            $attempt = $this->activeAttemptId === null
                ? null
                : QuizAttempt::query()->whereKey($this->activeAttemptId)->where('user_id', Auth::id())->first();
            $savedQuestions = $attempt?->result_snapshot['questions'] ?? [];
            foreach ($this->questionNavigationState as $index => $state) {
                $savedQuestions[$index]['selected_answers'] = $state['selected_answers'];
            }
            $questionCount = count(QuizModel::query()->findOrFail($this->activeQuizId)->questions ?? []);
        }

        for ($index = 0; $index < $questionCount; $index++) {
            $selectedAnswers = $index === $this->activeQuestionIndex
                ? $this->currentSelectedIds()
                : ($savedQuestions[$index]['selected_answers'] ?? []);
            $isDoubtful = (bool) ($this->questionNavigationDoubts[$index] ?? false);
            if ($isDoubtful || $selectedAnswers === []) {
                return $index;
            }
        }

        return null;
    }

    private function loadQuestionForReview(int $index): void
    {
        if ($index === $this->activeQuestionIndex) {
            return;
        }

        if ($this->categorizedAttempt) {
            $this->activeQuestionIndex = $index;
            $this->loadCategorizedSelection($index);

            return;
        }

        $quiz = QuizModel::query()->findOrFail($this->activeQuizId);
        $this->activeQuestionIndex = $index;
        $this->loadLegacyQuestionNavigationState($index, $quiz->questions[$index]);
    }

    private function quizHasExpired(): bool
    {
        $quizExpired = $this->usesSeparateCategoryDurations()
            ? $this->activeCategoryTimerHasExpired()
            : ($this->quizStartedAt !== null
                && $this->quizDurationMinutes !== null
                && now()->timestamp >= $this->quizStartedAt + ($this->quizDurationMinutes * 60));

        return $quizExpired || $this->activeRoomHasExpired();
    }

    private function activeRoomHasExpired(): bool
    {
        if ($this->activeRoomId === null) {
            return false;
        }

        $room = QuizRoom::query()->whereKey($this->activeRoomId)->firstOrFail();

        return now()->greaterThanOrEqualTo($room->ends_at);
    }

    private function expireActiveCategory(): void
    {
        $this->storeCategorizedSelection($this->activeQuestionIndex, $this->currentSelectedIds(), $this->answerChecked);
        $nextQuestionIndex = $this->nextCategoryQuestionIndex($this->activeCategoryIndex());
        $this->recordActiveCategoryTime(timedOut: true);
        if ($nextQuestionIndex === null) {
            $this->captureQuizElapsedSeconds();
            $this->completeCategorizedAttempt();
            $this->quizFinished = true;
            $this->answerChecked = false;
            $this->showQuestionReviewPrompt = false;
            $this->questionReviewTargetIndex = null;
            $this->dispatch('category-transition-completed');

            return;
        }

        $this->activeQuestionIndex = $nextQuestionIndex;
        $this->answerChecked = false;
        $this->startCategoryTimer();
        $this->loadCategorizedSelection($nextQuestionIndex);
        $this->dispatch('category-transition-completed');
    }

    private function usesSeparateCategoryDurations(): bool
    {
        if (! $this->categorizedAttempt || ($this->attemptSettings['same_category_duration'] ?? false)) {
            return false;
        }

        $durationsByCategory = [];
        foreach ($this->attemptQuestions as $question) {
            $categoryIndex = (int) ($question['category_index'] ?? 0);
            $durationsByCategory[$categoryIndex] ??= $question['category_duration_minutes'] ?? null;
        }

        return count($durationsByCategory) > 1
            && collect($durationsByCategory)->every(fn (mixed $minutes): bool => is_numeric($minutes) && (int) $minutes > 0);
    }

    private function activeCategoryIndex(): int
    {
        return (int) ($this->attemptQuestions[$this->activeQuestionIndex]['category_index'] ?? 0);
    }

    private function categoryDurationSeconds(int $categoryIndex): int
    {
        foreach ($this->attemptQuestions as $question) {
            if ((int) ($question['category_index'] ?? 0) === $categoryIndex) {
                $minutes = (int) ($question['category_duration_minutes'] ?? $this->quizDurationMinutes ?? 1);

                return max(1, $minutes) * 60;
            }
        }

        return max(1, (int) ($this->quizDurationMinutes ?? 1)) * 60;
    }

    private function activeCategoryTimerEndAt(): int
    {
        $categoryEnd = (int) ($this->activeCategoryTimerStartedAt ?? now()->timestamp)
            + $this->categoryDurationSeconds($this->activeCategoryIndex());
        if ($this->activeRoomId === null) {
            return $categoryEnd;
        }

        $room = QuizRoom::query()->whereKey($this->activeRoomId)->firstOrFail();

        return min($categoryEnd, $room->ends_at->getTimestamp());
    }

    private function activeCategoryTimerHasExpired(): bool
    {
        return $this->activeCategoryTimerStartedAt !== null
            && now()->timestamp >= $this->activeCategoryTimerEndAt();
    }

    /** @return array{active_category_index: int, active_started_at: int|null, elapsed_seconds_by_category: array<int, int>} */
    private function categoryTimerState(): array
    {
        return [
            'active_category_index' => $this->activeCategoryIndex(),
            'active_started_at' => $this->activeCategoryTimerStartedAt,
            'elapsed_seconds_by_category' => $this->categoryElapsedSecondsByIndex,
        ];
    }

    private function persistCategoryTimerState(): void
    {
        if ($this->activeAttemptId === null) {
            return;
        }

        $attempt = QuizAttempt::query()->whereKey($this->activeAttemptId)->where('user_id', Auth::id())->where('status', 'in_progress')->firstOrFail();
        $snapshot = $attempt->result_snapshot ?? [];
        $snapshot['category_timing'] = $this->categoryTimerState();
        $attempt->result_snapshot = $snapshot;
        $attempt->save();
    }

    private function recordActiveCategoryTime(bool $timedOut = false): void
    {
        if (! $this->usesSeparateCategoryDurations() || $this->activeCategoryTimerStartedAt === null) {
            return;
        }

        $categoryIndex = $this->activeCategoryIndex();
        $elapsed = max(0, (int) now()->timestamp - $this->activeCategoryTimerStartedAt);
        $this->categoryElapsedSecondsByIndex[$categoryIndex] = min(
            $this->categoryDurationSeconds($categoryIndex),
            $timedOut ? $this->categoryDurationSeconds($categoryIndex) : $elapsed,
        );
        $this->activeCategoryTimerStartedAt = null;
        $this->persistCategoryTimerState();
    }

    private function startCategoryTimer(): void
    {
        $this->activeCategoryTimerStartedAt = (int) now()->timestamp;
        $this->persistCategoryTimerState();
        $this->dispatch('quiz-category-timer-updated', endsAt: $this->activeCategoryTimerEndAt());
    }

    /** @return list<int> */
    private function categoryQuestionIndexes(int $categoryIndex): array
    {
        $indexes = [];
        foreach ($this->attemptQuestions as $index => $question) {
            if ((int) ($question['category_index'] ?? 0) === $categoryIndex) {
                $indexes[] = $index;
            }
        }

        return $indexes;
    }

    private function nextCategoryQuestionIndex(int $categoryIndex): ?int
    {
        foreach ($this->attemptQuestions as $index => $question) {
            if ((int) ($question['category_index'] ?? 0) > $categoryIndex) {
                return $index;
            }
        }

        return null;
    }

    private function currentCategoryHasAllAnswers(): bool
    {
        if ($this->activeAttemptId === null) {
            return false;
        }

        $savedQuestions = QuizAttempt::query()->whereKey($this->activeAttemptId)->where('user_id', Auth::id())->value('result_snapshot')['questions'] ?? [];
        foreach ($this->categoryQuestionIndexes($this->activeCategoryIndex()) as $index) {
            $selected = $index === $this->activeQuestionIndex
                ? $this->currentSelectedIds()
                : ($savedQuestions[$index]['selected_answers'] ?? []);
            if ($selected === []) {
                return false;
            }
        }

        return true;
    }

    private function currentQuestionIsLastInCategory(): bool
    {
        $indexes = $this->categoryQuestionIndexes($this->activeCategoryIndex());

        return $indexes !== [] && $this->activeQuestionIndex === $indexes[array_key_last($indexes)];
    }

    private function currentCategoryRemainingSeconds(): int
    {
        if ($this->activeCategoryTimerStartedAt === null) {
            return $this->categoryDurationSeconds($this->activeCategoryIndex());
        }

        return max(0, $this->activeCategoryTimerEndAt() - (int) now()->timestamp);
    }

    private function totalCategoryElapsedSeconds(): int
    {
        $elapsed = array_sum($this->categoryElapsedSecondsByIndex);
        if ($this->activeCategoryTimerStartedAt !== null) {
            $elapsed += min(
                $this->categoryDurationSeconds($this->activeCategoryIndex()),
                max(0, (int) now()->timestamp - $this->activeCategoryTimerStartedAt),
            );
        }

        return $this->quizDurationMinutes === null
            ? max(0, $elapsed)
            : min(max(0, $elapsed), $this->quizDurationMinutes * 60);
    }

    private function startCategorizedAttempt(QuizModel $quiz, int $userId): void
    {
        $settings = $quiz->settings ?? [];
        $bank = $quiz->question_bank ?? [];
        $attemptQuestions = [];
        foreach ($bank as $categoryIndex => $category) {
            $categoryQuestions = array_values($category['questions'] ?? []);
            $showCount = isset($category['show_count']) ? (int) $category['show_count'] : null;
            if ($showCount === 0) {
                continue;
            }
            if (($settings['randomize_questions'] ?? false) === true) {
                shuffle($categoryQuestions);
            }
            if (is_int($showCount)) {
                $categoryQuestions = array_slice($categoryQuestions, 0, $showCount);
            }
            foreach ($categoryQuestions as $question) {
                $labelStyle = (string) ($settings['choice_label'] ?? 'ABC');
                if (! ($settings['same_choice_label'] ?? true)) {
                    $categoryLabel = (string) ($category['choice_label'] ?? 'inherit');
                    $questionLabel = (string) ($question['choice_label'] ?? 'inherit');
                    $labelStyle = in_array($questionLabel, ['ABC', '123', 'abc'], true)
                        ? $questionLabel
                        : (in_array($categoryLabel, ['ABC', '123', 'abc'], true) ? $categoryLabel : $labelStyle);
                }
                $choices = [];
                foreach (($question['choices'] ?? []) as $choiceId => $text) {
                    $choices[] = ['id' => (string) $choiceId, 'text' => (string) $text];
                }
                if (($settings['randomize_choices'] ?? false) === true) {
                    shuffle($choices);
                }
                foreach ($choices as $choiceIndex => &$choice) {
                    $choice['label'] = QuizScoring::choiceDisplayLabel($choiceIndex, $labelStyle);
                }
                unset($choice);

                $correctAnswers = array_values(array_map('strval', $question['answers'] ?? []));
                if (($question['choice_points'] ?? []) !== []) {
                    $originalAnswerOrder = array_flip($correctAnswers);
                    usort($correctAnswers, static function (string $left, string $right) use ($question, $originalAnswerOrder): int {
                        $scoreOrder = QuizScoring::pointsToHundredths((string) ($question['choice_points'][$right] ?? '0'))
                            <=> QuizScoring::pointsToHundredths((string) ($question['choice_points'][$left] ?? '0'));

                        return $scoreOrder !== 0 ? $scoreOrder : ($originalAnswerOrder[$left] <=> $originalAnswerOrder[$right]);
                    });
                }
                $attemptQuestions[] = [
                    'category' => (string) $category['name'],
                    'category_index' => (int) $categoryIndex,
                    'category_duration_minutes' => isset($category['duration_minutes']) ? (int) $category['duration_minutes'] : null,
                    'number' => (int) $question['number'],
                    'prompt' => (string) $question['prompt'],
                    'choices' => $choices,
                    'multiple' => ($question['choice_points'] ?? []) !== []
                        ? ($question['choice_selection_mode'] ?? 'single') === 'multiple'
                        : count($correctAnswers) > 1,
                    'correct_answers' => $correctAnswers,
                    'choice_selection_mode' => $question['choice_selection_mode'] ?? 'single',
                    'explanation' => (string) ($question['explanation'] ?? ''),
                    'images' => $question['_images'] ?? [],
                    'points' => (string) ($question['points'] ?? '1'),
                    'selected_answers' => [],
                    'answer_checked' => false,
                ];
                if (($question['choice_points'] ?? []) !== []) {
                    $attemptQuestions[array_key_last($attemptQuestions)]['choice_points'] = array_map('strval', $question['choice_points']);
                }
            }
        }

        abort_if($attemptQuestions === [], 422, 'Kuis ini tidak memiliki soal yang dipilih untuk attempt.');
        $snapshot = [
            'version' => 1,
            'quiz_title' => $quiz->title,
            'duration_minutes' => $quiz->duration_minutes,
            'settings' => $settings,
            'categories' => array_map(static fn (array $category): string => (string) $category['name'], $bank),
            'questions' => $attemptQuestions,
        ];
        $attempt = QuizAttempt::query()->create([
            'quiz_id' => $quiz->id,
            'quiz_room_id' => $this->activeRoomId,
            'user_id' => $userId,
            'score' => 0,
            'total_questions' => count($attemptQuestions),
            'status' => 'in_progress',
            'duration_seconds' => null,
            'score_points' => 0,
            'max_score_points' => 0,
            'result_snapshot' => $snapshot,
        ]);

        $this->activeAttemptId = $attempt->id;
        $this->attemptSettings = $settings;
        $this->maxScorePointsHundredths = array_sum(array_map(static function (array $question): int {
            if (! isset($question['choice_points'])) {
                return QuizScoring::pointsToHundredths($question['points']);
            }
            $correctAnswers = $question['correct_answers'] ?? [];
            $correctPoints = array_map(static fn (string $choiceId): int => QuizScoring::pointsToHundredths((string) ($question['choice_points'][$choiceId] ?? '0')), $correctAnswers);

            return ($question['choice_selection_mode'] ?? 'single') === 'single' && $correctPoints !== [] ? max($correctPoints) : array_sum($correctPoints);
        }, $attemptQuestions));
        $this->attemptQuestions = array_map(static function (array $question): array {
            unset($question['correct_answers'], $question['choice_points'], $question['explanation'], $question['selected_answers'], $question['answer_checked']);

            return $question;
        }, $attemptQuestions);
        if ($this->usesSeparateCategoryDurations()) {
            $this->activeCategoryTimerStartedAt = (int) now()->timestamp;
            $this->categoryElapsedSecondsByIndex = [];
            $this->persistCategoryTimerState();
        }
        $this->answerChecked = false;
    }

    /** @return list<string> */
    private function currentSelectedIds(): array
    {
        $values = is_array($this->selectedAnswers)
            ? $this->selectedAnswers
            : ($this->selectedAnswers === null || $this->selectedAnswers === '' ? [] : [$this->selectedAnswers]);
        $selected = array_values(array_unique(array_map('strval', $values)));
        if ($selected === [] && $this->selectedAnswer !== '') {
            $selected = [(string) $this->selectedAnswer];
        }

        return $selected;
    }

    private function submitCategorizedAnswer(): void
    {
        $selected = $this->currentSelectedIds();
        if ($selected === []) {
            $this->addError('selectedAnswer', __('ui.quiz_answer_required'));

            return;
        }

        $question = $this->storeCategorizedSelection($this->activeQuestionIndex, $selected, true);
        $this->lastAnswerCorrect = (bool) $question['is_correct'];
        $this->lastAnswerPointsHundredths = QuizScoring::pointsToHundredths((string) $question['points_earned']);
        $this->revealedCorrectAnswers = array_values(array_map('strval', $question['correct_answers']));
        $this->revealedExplanation = (string) ($question['explanation'] ?? '');
        $this->answerChecked = true;
        $this->resetValidation('selectedAnswer');
    }

    /**
     * @param  array<int, string>  $selected
     * @return array<string, mixed>
     */
    private function storeCategorizedSelection(int $index, array $selected, bool $check): array
    {
        $attempt = QuizAttempt::query()->whereKey($this->activeAttemptId)->where('user_id', Auth::id())->where('quiz_id', $this->activeQuizId)->where('status', 'in_progress')->firstOrFail();
        $snapshot = $attempt->result_snapshot ?? [];
        $question = $snapshot['questions'][$index] ?? abort(404);
        $availableIds = array_column($question['choices'], 'id');
        $selected = array_values(array_unique(array_map('strval', $selected)));
        abort_unless(array_diff($selected, $availableIds) === [], 422);
        if ($check && $selected === []) {
            $this->addError('selectedAnswer', __('ui.quiz_answer_required'));

            return $question;
        }

        $question['selected_answers'] = $selected;
        $question['answer_checked'] = $check;
        if ($check) {
            $question['is_correct'] = isset($question['choice_points']) && ($question['choice_selection_mode'] ?? 'single') === 'single'
                ? count($selected) === 1 && in_array($selected[0], $question['correct_answers'], true)
                : QuizScoring::answersMatch($selected, $question['correct_answers']);
            if (isset($question['choice_points'])) {
                $earned = array_sum(array_map(fn (string $choiceId): int => in_array($choiceId, $question['correct_answers'], true)
                    ? QuizScoring::pointsToHundredths((string) ($question['choice_points'][$choiceId] ?? '0')) : 0, $selected));
                $question['points_earned'] = QuizScoring::hundredthsToPoints($earned);
            } else {
                $question['points_earned'] = $question['is_correct'] ? $question['points'] : '0';
            }
        }
        $snapshot['questions'][$index] = $question;
        $attempt->result_snapshot = $snapshot;
        $attempt->save();

        return $question;
    }

    private function advanceCategorizedQuestion(): void
    {
        abort_unless($this->activeQuizId && $this->activeAttemptId && ! $this->quizFinished, 403);
        if ($this->quizHasExpired()) {
            $this->expireQuiz();

            return;
        }
        if ($this->usesSeparateCategoryDurations()) {
            abort_unless(! $this->currentQuestionIsLastInCategory(), 403);
        }

        $instant = (bool) ($this->attemptSettings['immediate_correction'] ?? false);
        if ($instant) {
            abort_unless($this->answerChecked, 403);
        } else {
            $this->storeCategorizedSelection($this->activeQuestionIndex, $this->currentSelectedIds(), false);
        }

        if ($this->activeQuestionIndex + 1 >= count($this->attemptQuestions)) {
            if ($this->redirectToFirstQuestionNeedingReview()) {
                return;
            }
            $this->completeCategorizedAttempt();
            $this->captureQuizElapsedSeconds();
            $this->quizFinished = true;

            return;
        }

        $this->activeQuestionIndex++;
        $this->loadCategorizedSelection($this->activeQuestionIndex);
    }

    private function loadCategorizedSelection(int $index): void
    {
        $attempt = QuizAttempt::query()->whereKey($this->activeAttemptId)->where('user_id', Auth::id())->firstOrFail();
        $selected = $attempt->result_snapshot['questions'][$index]['selected_answers'] ?? [];
        $this->selectedAnswers = count($selected) > 1 || ($this->attemptQuestions[$index]['multiple'] ?? false) ? $selected : [];
        $this->selectedAnswer = count($selected) === 1 && ! ($this->attemptQuestions[$index]['multiple'] ?? false) ? (string) $selected[0] : '';
        $this->answerChecked = (bool) ($attempt->result_snapshot['questions'][$index]['answer_checked'] ?? false);
        if ($this->answerChecked) {
            $this->lastAnswerCorrect = (bool) ($attempt->result_snapshot['questions'][$index]['is_correct'] ?? false);
            $this->lastAnswerPointsHundredths = QuizScoring::pointsToHundredths((string) ($attempt->result_snapshot['questions'][$index]['points_earned'] ?? '0'));
            $this->revealedCorrectAnswers = array_values(array_map('strval', $attempt->result_snapshot['questions'][$index]['correct_answers'] ?? []));
            $this->revealedExplanation = (string) ($attempt->result_snapshot['questions'][$index]['explanation'] ?? '');
        } else {
            $this->lastAnswerPointsHundredths = 0;
            $this->revealedCorrectAnswers = [];
            $this->revealedExplanation = '';
        }
        $this->resetValidation('selectedAnswer');
    }

    private function completeCategorizedAttempt(): void
    {
        DB::transaction(function (): void {
            $this->lockRoomAttemptCompletion();
            $this->persistCategorizedAttempt();
        });
    }

    private function persistCategorizedAttempt(): void
    {
        $attempt = QuizAttempt::query()->whereKey($this->activeAttemptId)->where('user_id', Auth::id())->where('status', 'in_progress')->firstOrFail();
        $snapshot = $attempt->result_snapshot ?? [];
        $categoryTotals = [];
        $score = 0;
        $scorePoints = 0;
        $maxPoints = 0;
        foreach ($snapshot['questions'] as &$question) {
            $correct = isset($question['choice_points']) && ($question['choice_selection_mode'] ?? 'single') === 'single'
                ? count($question['selected_answers'] ?? []) === 1 && in_array($question['selected_answers'][0], $question['correct_answers'] ?? [], true)
                : QuizScoring::answersMatch($question['selected_answers'] ?? [], $question['correct_answers'] ?? []);
            $earned = isset($question['choice_points'])
                ? array_sum(array_map(fn (string $choiceId): int => in_array($choiceId, $question['correct_answers'] ?? [], true) ? QuizScoring::pointsToHundredths((string) ($question['choice_points'][$choiceId] ?? '0')) : 0, $question['selected_answers'] ?? []))
                : ($correct ? QuizScoring::pointsToHundredths((string) $question['points']) : 0);
            if (isset($question['choice_points'])) {
                $correctPoints = array_map(static fn (string $choiceId): int => QuizScoring::pointsToHundredths((string) ($question['choice_points'][$choiceId] ?? '0')), $question['correct_answers'] ?? []);
                $max = ($question['choice_selection_mode'] ?? 'single') === 'single' && $correctPoints !== [] ? max($correctPoints) : array_sum($correctPoints);
            } else {
                $max = QuizScoring::pointsToHundredths((string) $question['points']);
            }
            $question['is_correct'] = $correct;
            $question['points_earned'] = isset($question['choice_points'])
                ? QuizScoring::hundredthsToPoints($earned)
                : ($correct ? (string) $question['points'] : '0');
            $score += $correct ? 1 : 0;
            $scorePoints += $earned;
            $maxPoints += $max;
            $key = (string) $question['category_index'];
            $categoryTotals[$key] ??= ['category' => $question['category'], 'score' => 0, 'max' => 0];
            $categoryTotals[$key]['score'] += $earned;
            $categoryTotals[$key]['max'] += $max;
        }
        unset($question);

        $snapshot['score_points'] = QuizScoring::hundredthsToPoints($scorePoints);
        $snapshot['max_score_points'] = QuizScoring::hundredthsToPoints($maxPoints);
        $snapshot['category_scores'] = array_values(array_map(static fn (array $category): array => [
            'category' => $category['category'],
            'score' => QuizScoring::hundredthsToPoints($category['score']),
            'max' => QuizScoring::hundredthsToPoints($category['max']),
        ], $categoryTotals));
        $snapshot['completed_at'] = now()->toIso8601String();
        $attempt->score = $score;
        $attempt->total_questions = count($snapshot['questions']);
        $attempt->status = 'completed';
        $attempt->duration_seconds = $this->elapsedForAttempt();
        $attempt->score_points = (float) QuizScoring::hundredthsToPoints($scorePoints);
        $attempt->max_score_points = (float) QuizScoring::hundredthsToPoints($maxPoints);
        $attempt->result_snapshot = $snapshot;
        $attempt->save();

        $this->score = $score;
        $this->scorePointsHundredths = $scorePoints;
        $this->maxScorePointsHundredths = $maxPoints;
        $this->categoryScores = array_map(static fn (array $category): array => [
            'category' => $category['category'],
            'score' => QuizScoring::pointsToHundredths($category['score']),
            'max' => QuizScoring::pointsToHundredths($category['max']),
        ], $snapshot['category_scores']);
        $this->finalSnapshot = $snapshot;
    }

    private function captureQuizElapsedSeconds(): void
    {
        if ($this->usesSeparateCategoryDurations()) {
            $this->quizElapsedSeconds = $this->totalCategoryElapsedSeconds();

            return;
        }

        if ($this->quizStartedAt === null) {
            $this->quizElapsedSeconds = 0;

            return;
        }

        $elapsedSeconds = max(0, (int) now()->timestamp - $this->quizStartedAt);
        if ($this->quizDurationMinutes !== null) {
            $elapsedSeconds = min($elapsedSeconds, $this->quizDurationMinutes * 60);
        }

        $this->quizElapsedSeconds = $elapsedSeconds;
    }

    private function saveAttempt(QuizModel $quiz): void
    {
        $userId = Auth::id();
        abort_if($userId === null, 403);
        DB::transaction(function () use ($quiz, $userId): void {
            $attempt = $this->activeAttemptId === null ? null : QuizAttempt::query()->whereKey($this->activeAttemptId)
                ->where('user_id', $userId)->where('quiz_id', $quiz->id)->where('status', 'in_progress')->first();
            abort_unless($this->activeRoomId === null || $this->activeAttemptId === null || $attempt !== null, 409);
            $this->lockRoomAttemptCompletion();
            $values = [
                'quiz_id' => $quiz->id,
                'quiz_room_id' => $this->activeRoomId,
                'user_id' => $userId,
                'score' => $this->score,
                'total_questions' => count($quiz->questions),
                'status' => 'completed',
                'duration_seconds' => $this->elapsedForAttempt(),
            ];
            if ($attempt) {
                $attempt->update($values);
            } else {
                QuizAttempt::query()->create($values);
            }
        });
    }

    private function lockRoomAttemptCompletion(): void
    {
        if ($this->activeRoomId === null) {
            return;
        }
        QuizRoomMember::query()->where('quiz_room_id', $this->activeRoomId)->where('user_id', Auth::id())->lockForUpdate()->firstOrFail();
        $completed = QuizAttempt::query()->where('quiz_room_id', $this->activeRoomId)->where('user_id', Auth::id())
            ->where('status', 'completed')
            ->when($this->activeAttemptId !== null, fn ($query) => $query->where('id', '!=', $this->activeAttemptId))
            ->exists();
        abort_unless(! $completed, 409, __('ui.quiz_room_already_completed'));
    }

    /** @param list<string> $selected */
    private function storeLegacyAttemptSelection(int $questionIndex, array $selected, bool $isCorrect): void
    {
        if ($this->activeAttemptId === null) {
            return;
        }
        $attempt = QuizAttempt::query()->whereKey($this->activeAttemptId)->where('user_id', Auth::id())->where('status', 'in_progress')->firstOrFail();
        $snapshot = $attempt->result_snapshot ?? [];
        abort_unless(isset($snapshot['questions'][$questionIndex]), 404);
        $snapshot['questions'][$questionIndex]['selected_answers'] = $selected;
        $snapshot['questions'][$questionIndex]['is_correct'] = $isCorrect;
        $attempt->result_snapshot = $snapshot;
        $attempt->save();
    }

    /** @return non-negative-int */
    private function elapsedForAttempt(): int
    {
        if ($this->quizStartedAt === null) {
            return 0;
        }
        if ($this->usesSeparateCategoryDurations()) {
            $elapsed = $this->totalCategoryElapsedSeconds();
            if ($this->activeRoomId !== null) {
                $room = QuizRoom::query()->whereKey($this->activeRoomId)->firstOrFail();
                $elapsed = min($elapsed, max(0, $room->ends_at->getTimestamp() - $this->quizStartedAt));
            }

            return max(0, $elapsed);
        }

        $elapsed = max(0, (int) now()->timestamp - $this->quizStartedAt);
        if ($this->quizDurationMinutes !== null) {
            $elapsed = min($elapsed, $this->quizDurationMinutes * 60);
        }
        if ($this->activeRoomId !== null) {
            $room = QuizRoom::query()->whereKey($this->activeRoomId)->firstOrFail();
            $elapsed = min($elapsed, max(0, $room->ends_at->getTimestamp() - $this->quizStartedAt));
        }

        return max(0, $elapsed);
    }
}
