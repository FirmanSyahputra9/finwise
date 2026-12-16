<?php

namespace App\Livewire\Concerns\Quiz;

use App\Models\Quiz as QuizModel;
use App\Models\QuizAttempt;
use App\Models\QuizRoom;
use App\Models\QuizTeam;
use App\Support\Quiz\QuizRankingQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

trait DisplaysQuizLibraryAndHistory
{
    public function updatedQuizSearch(): void
    {
        $this->resetPage('searchPage');
        $this->resetPage('allPage');
    }

    public function updatedQuizCreatorFilter(): void
    {
        $this->resetPage('allPage');
        $this->resetPage('searchPage');
    }

    public function showAllQuizzes(): void
    {
        $this->quizSearch = '';
        $this->quizCreatorFilter = 'all';
        $this->showingAllQuizzes = true;
        $this->resetPage('allPage');
        $this->resetPage('searchPage');
    }

    public function showMyQuizzes(): void
    {
        $this->quizSearch = '';
        $this->quizCreatorFilter = 'mine';
        $this->showingAllQuizzes = true;
        $this->resetPage('allPage');
        $this->resetPage('searchPage');
    }

    public function showQuizLibrary(): void
    {
        $this->showingAllQuizzes = false;
        $this->quizSearch = '';
    }

    public function nextPopularPage(): void
    {
        $lastPage = max(1, (int) ceil($this->popularQuizzesQuery()->count('quizzes.id') / 3));
        $this->setPage(min($this->getPage('popularPage') + 1, $lastPage), 'popularPage');
    }

    public function openQuizTeams(int $quizId): mixed
    {
        QuizModel::query()->findOrFail($quizId);
        $activeTeam = $this->activeTeamFor((int) Auth::id());
        if (! $activeTeam) {
            return redirect()->route('quiz.teams.for', $quizId);
        }

        $this->activeTeamId = (int) $activeTeam->id;
        $this->showActiveTeamModal = true;

        return null;
    }

    public function joinRoom(): mixed
    {
        $value = trim($this->roomInput);
        if (filter_var($value, FILTER_VALIDATE_URL)) {
            $value = basename((string) parse_url($value, PHP_URL_PATH));
        }
        $this->validate(['roomInput' => ['required', 'string', 'max:255']]);
        abort_unless(Str::isUuid($value), 422);
        $room = QuizRoom::query()->where('uuid', $value)->firstOrFail();

        return redirect()->route('quiz.room.show', $room->uuid);
    }

    public function closeActiveTeamModal(): void
    {
        $this->showActiveTeamModal = false;
        $this->activeTeamId = null;
    }

    public function showQuizRanking(int $id): void
    {
        QuizModel::query()->findOrFail($id);
        $this->rankingQuizId = $id;
        $this->showingRanking = true;
    }

    public function closeQuizRanking(): void
    {
        $this->showingRanking = false;
        $this->rankingQuizId = null;
    }

    public function showGlobalRanking(): void
    {
        $this->pendingQuizId = null;
        $this->showingGlobalRanking = true;
        $this->showingRanking = false;
        $this->rankingQuizId = null;
        $this->activeQuizId = null;
        $this->showingHistory = false;
        $this->historyQuizId = null;
        $this->historyAttemptId = null;
    }

    public function showQuizHistory(int $id): void
    {
        QuizModel::query()->findOrFail($id);
        $this->historyQuizId = $id;
        $this->historyAttemptId = null;
        $this->showingHistory = true;
        $this->showingGlobalRanking = false;
        $this->showingRanking = false;
        $this->rankingQuizId = null;
        $this->activeQuizId = null;
    }

    public function showAttemptHistory(int $id): void
    {
        abort_unless($this->showingHistory && $this->historyQuizId !== null, 403);
        QuizAttempt::query()
            ->whereKey($id)
            ->where('quiz_id', $this->historyQuizId)
            ->where('user_id', Auth::id())
            ->whereNull('quiz_room_id')
            ->where('status', 'completed')
            ->firstOrFail();
        $this->historyAttemptId = $id;
    }

    public function closeAttemptHistory(): void
    {
        $this->historyAttemptId = null;
    }

    public function closeQuizHistory(): void
    {
        $this->showingHistory = false;
        $this->historyQuizId = null;
        $this->historyAttemptId = null;
    }

    private function activeTeamFor(int $userId): ?QuizTeam
    {
        return QuizTeam::query()->whereJsonContains('member_ids', $userId)
            ->whereDoesntHave('sessions', fn ($query) => $query->where('status', 'completed'))
            ->latest()->first(['id', 'quiz_id', 'name']);
    }

    private function selectedQuestionCount(QuizModel $quiz): int
    {
        return $quiz->selectedQuestionCount();
    }

    /** @param Builder<QuizModel> $query */
    private function applyCreatorFilter(Builder $query): void
    {
        if ($this->quizCreatorFilter === 'mine') {
            $query->where('user_id', Auth::id());
        } elseif ($this->quizCreatorFilter === 'others') {
            $query->where('user_id', '!=', Auth::id());
        }
    }

    /** @return Builder<QuizModel> */
    private function popularQuizzesQuery(): Builder
    {
        return QuizRankingQuery::popularQuizzes();
    }
}
