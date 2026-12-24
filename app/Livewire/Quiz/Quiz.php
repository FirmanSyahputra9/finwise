<?php

namespace App\Livewire\Quiz;

use App\Livewire\Concerns\Quiz\DisplaysQuizLibraryAndHistory;
use App\Livewire\Concerns\Quiz\ManagesQuizEditor;
use App\Livewire\Concerns\Quiz\PlaysSoloQuizAttempt;
use App\Models\Quiz as QuizModel;
use App\Models\QuizAttempt;
use App\Models\QuizRoom;
use App\Models\QuizTeam;
use App\Support\Chat\ChatContactNames;
use App\Support\Quiz\QuizRankingQuery;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

/**
 * @phpstan-import-type GlobalLeaderboardEntry from QuizRankingQuery
 * @phpstan-import-type QuizLeaderboardEntry from QuizRankingQuery
 */
#[Layout('layouts.app')]
class Quiz extends Component
{
    use DisplaysQuizLibraryAndHistory;
    use ManagesQuizEditor;
    use PlaysSoloQuizAttempt;
    use WithFileUploads;
    use WithPagination;

    public string $title = '';

    public string $description = '';

    public int $durationMinutes = 30;

    public bool $questionNumberNavigation = false;

    public string $quizSearch = '';

    public string $roomInput = '';

    #[Url(as: 'room')]
    public ?string $roomToken = null;

    #[Url(as: 'start')]
    public bool $startFromRoom = false;

    public bool $showingAllQuizzes = false;

    public string $quizCreatorFilter = 'all';

    public bool $showActiveTeamModal = false;

    #[Locked]
    public ?int $activeTeamId = null;

    public string $extractedText = '';

    public bool $pastingText = false;

    public string $activeImportPanel = '';

    /** @var array<int, array<string, mixed>> */
    public array $questions = [];

    /** @var array<string, mixed> */
    public array $quizImageUploads = [];

    public bool $advancedQuizImport = false;

    public bool $manualCategorizedQuiz = false;

    /** @var array<int, array<string, mixed>> */
    public array $advancedCategories = [];

    /** @var array<string, mixed> */
    public array $advancedSettings = [];

    /** @var array<int, string> */
    #[Locked]
    public array $advancedWarnings = [];

    #[Locked]
    public ?int $editingId = null;

    #[Locked]
    public ?int $openQuestionIndex = null;

    #[Locked]
    public ?int $activeQuizId = null;

    #[Locked]
    public ?int $pendingQuizId = null;

    #[Locked]
    public ?int $pendingRoomId = null;

    #[Locked]
    public ?int $activeRoomId = null;

    #[Locked]
    public int $activeQuestionIndex = 0;

    #[Locked]
    public int $score = 0;

    /** @var array<int, array{selected_answers:list<string>, answer_checked:bool, is_correct:bool}> */
    #[Locked]
    public array $questionNavigationState = [];

    /** @var array<int, bool> */
    #[Locked]
    public array $questionNavigationDoubts = [];

    #[Locked]
    public bool $showQuestionReviewPrompt = false;

    #[Locked]
    public ?int $questionReviewTargetIndex = null;

    #[Locked]
    public ?int $quizStartedAt = null;

    #[Locked]
    public ?int $quizDurationMinutes = null;

    #[Locked]
    public ?int $quizElapsedSeconds = null;

    #[Locked]
    public ?int $activeCategoryTimerStartedAt = null;

    /** @var array<int, int> */
    #[Locked]
    public array $categoryElapsedSecondsByIndex = [];

    #[Locked]
    public bool $answerChecked = false;

    #[Locked]
    public bool $quizFinished = false;

    #[Locked]
    public bool $showingRanking = false;

    #[Locked]
    public ?int $rankingQuizId = null;

    #[Locked]
    public bool $showingGlobalRanking = false;

    #[Locked]
    public bool $showingHistory = false;

    #[Locked]
    public ?int $historyQuizId = null;

    #[Locked]
    public ?int $historyAttemptId = null;

    public string $selectedAnswer = '';

    /** @var list<string>|string|null */
    public array|string|null $selectedAnswers = [];

    /** @var array<int, array<string, mixed>> */
    #[Locked]
    /** @var list<array<string, mixed>> */
    public array $attemptQuestions = [];

    #[Locked]
    public ?int $activeAttemptId = null;

    /** @var array<string, mixed> */
    #[Locked]
    public array $finalSnapshot = [];

    #[Locked]
    public bool $categorizedAttempt = false;

    #[Locked]
    public int $lastAnswerPointsHundredths = 0;

    /** @var array<int, string> */
    #[Locked]
    public array $revealedCorrectAnswers = [];

    #[Locked]
    public string $revealedExplanation = '';

    #[Locked]
    public int $scorePointsHundredths = 0;

    #[Locked]
    public int $maxScorePointsHundredths = 0;

    /** @var array<int, array{category:string, score:int, max:int}> */
    #[Locked]
    public array $categoryScores = [];

    /** @var array<string, mixed> */
    #[Locked]
    public array $attemptSettings = [];

    #[Locked]
    public bool $lastAnswerCorrect = false;

    /** @param list<string>|string|null $value */
    public function updatedSelectedAnswers(array|string|null $value): void
    {
        $values = is_array($value) ? $value : ($value === null || $value === '' ? [] : [$value]);
        $this->selectedAnswers = array_values(array_filter(array_map('strval', $values), static fn (string $answer): bool => $answer !== ''));
    }

    public function mount(): void
    {
        if ($this->roomToken !== null && $this->startFromRoom) {
            $room = QuizRoom::query()->where('uuid', $this->roomToken)->firstOrFail();
            abort_unless($room->members()->whereKey(Auth::id())->exists(), 403);
            $this->startFromRoom = false;
            $this->startQuiz((int) $room->quiz_id);

            return;
        }

        $progress = session()->get($this->soloQuizProgressKey());
        if (! is_array($progress) || ! is_int($progress['activeQuizId'] ?? null)) {
            return;
        }

        $quiz = QuizModel::query()->find($progress['activeQuizId']);
        if (! $quiz) {
            session()->forget($this->soloQuizProgressKey());

            return;
        }

        $attemptId = $progress['activeAttemptId'] ?? null;
        if (is_int($attemptId)) {
            $attempt = QuizAttempt::query()
                ->whereKey($attemptId)
                ->where('quiz_id', $quiz->id)
                ->where('user_id', Auth::id())
                ->whereIn('status', ['in_progress', 'completed'])
                ->first();
            if (! $attempt) {
                session()->forget($this->soloQuizProgressKey());

                return;
            }
            $this->activeRoomId = $attempt->quiz_room_id;
            if ($this->activeRoomId !== null) {
                $room = QuizRoom::query()->whereKey($this->activeRoomId)->firstOrFail();
                if ($this->roomToken !== $room->uuid) {
                    session()->forget($this->soloQuizProgressKey());

                    return;
                }
                abort_unless($room->members()->whereKey(Auth::id())->exists(), 403);
            } elseif ($this->roomToken !== null) {
                session()->forget($this->soloQuizProgressKey());

                return;
            }
        }

        foreach ($this->soloQuizProgressProperties() as $property) {
            if (array_key_exists($property, $progress)) {
                $this->{$property} = $progress[$property];
            }
        }
    }

    public function dehydrate(): void
    {
        if ($this->activeQuizId === null) {
            session()->forget($this->soloQuizProgressKey());

            return;
        }

        $progress = [];
        foreach ($this->soloQuizProgressProperties() as $property) {
            $progress[$property] = $this->{$property};
        }
        session()->put($this->soloQuizProgressKey(), $progress);
    }

    public function render(): View
    {
        $userId = (int) Auth::id();
        $unfinishedActiveRoomCount = 0;
        if (! $this->activeQuizId && ! $this->showingGlobalRanking && ! $this->showingHistory && ! $this->showingAllQuizzes && ! $this->editingId && ! $this->advancedQuizImport && ! $this->pastingText) {
            $unfinishedActiveRoomCount = QuizRoom::query()
                ->whereHas('members', fn ($query) => $query->where('users.id', $userId))
                ->where('starts_at', '<=', now())
                ->where('ends_at', '>', now())
                ->whereDoesntHave('attempts', fn ($query) => $query->where('user_id', $userId)->where('status', 'completed'))
                ->count();
        }
        $activeTeam = ! $this->activeQuizId && ! $this->showingGlobalRanking ? $this->activeTeamFor($userId) : null;
        $pendingTeamInvitationCount = QuizTeam::query()->whereNotNull('invitee_ids')->get(['invitee_ids'])
            ->filter(fn (QuizTeam $team): bool => in_array($userId, array_map('intval', $team->invitee_ids ?? []), true))
            ->count();
        $ownQuizzes = collect();
        $searchResults = collect();
        $popularQuizzes = collect();
        $allQuizzes = collect();
        if (! $this->activeQuizId && ! $this->showingGlobalRanking) {
            $search = trim($this->quizSearch);
            if ($search !== '') {
                $contains = '%'.addcslashes($search, '%_\\').'%';
                $searchResults = $this->paginateClamped(
                    QuizModel::query()
                        ->with('user')
                        ->where(function ($query) use ($contains): void {
                            $query->where('title', 'like', $contains)
                                ->orWhere('description', 'like', $contains)
                                ->orWhereHas('user', fn ($userQuery) => $userQuery->where('name', 'like', $contains));
                        })
                        ->when($this->showingAllQuizzes, fn ($query) => $this->applyCreatorFilter($query))
                        ->latest(),
                    10,
                    'searchPage',
                );
            } elseif ($this->showingAllQuizzes) {
                $allQuizzes = $this->paginateClamped(
                    QuizModel::query()->with('user')->tap(fn ($query) => $this->applyCreatorFilter($query))->latest(),
                    10,
                    'allPage',
                );
            } else {
                $ownQuizzes = $this->paginateClamped(
                    QuizModel::query()->with('user')->where('user_id', Auth::id())->latest(),
                    1,
                    'ownPage',
                );
                $popularQuizzes = $this->paginateClamped($this->popularQuizzesQuery(), 3, 'popularPage');
            }
        }
        $playingQuiz = $this->activeQuizId ? QuizModel::query()->findOrFail($this->activeQuizId) : null;
        $rankingQuiz = $this->showingRanking && $this->rankingQuizId ? QuizModel::query()->findOrFail($this->rankingQuizId) : null;
        $playingQuestion = $this->categorizedAttempt
            ? ($this->attemptQuestions[$this->activeQuestionIndex] ?? null)
            : ($playingQuiz === null ? null : ($playingQuiz->questions[$this->activeQuestionIndex] ?? null));
        $attemptQuestionCount = $this->categorizedAttempt ? count($this->attemptQuestions) : ($playingQuiz === null ? 0 : count($playingQuiz->questions));
        $questionNavigationEnabled = (bool) ($playingQuiz?->settings['question_number_navigation'] ?? false);
        [$questionNavigationAnswered, $questionNavigationAnswers] = $this->buildNavigationSummary(
            $questionNavigationEnabled,
            $attemptQuestionCount,
        );
        $questionNavigationDoubtful = $this->questionNavigationDoubts;
        $categoryDurationMode = $this->usesSeparateCategoryDurations();
        $categoryTimeRemaining = $categoryDurationMode ? $this->currentCategoryRemainingSeconds() : null;
        $categoryLastQuestion = $categoryDurationMode && $this->currentQuestionIsLastInCategory();
        $categoryHasNext = $categoryDurationMode && $this->nextCategoryQuestionIndex($this->activeCategoryIndex()) !== null;
        $activeTimerEndAt = $categoryDurationMode
            ? $this->activeCategoryTimerEndAt()
            : (int) ((int) ($this->quizStartedAt ?? now()->timestamp) + ((int) ($this->quizDurationMinutes ?? $playingQuiz->duration_minutes ?? 1) * 60));

        $pendingQuiz = $this->pendingQuizId ? QuizModel::query()->findOrFail($this->pendingQuizId) : null;
        $pendingQuestionCount = $pendingQuiz ? $this->selectedQuestionCount($pendingQuiz) : 0;
        $historyQuiz = $this->showingHistory && $this->historyQuizId ? QuizModel::query()->findOrFail($this->historyQuizId) : null;
        $historyAttempts = $this->showingHistory && $historyQuiz
            ? QuizAttempt::query()->where('quiz_id', $historyQuiz->id)->where('user_id', Auth::id())->whereNull('quiz_room_id')->where('status', 'completed')->latest()->get()
            : collect();
        $historyAttempt = $this->historyAttemptId !== null
            ? QuizAttempt::query()->whereKey($this->historyAttemptId)->where('quiz_id', $this->historyQuizId)->where('user_id', Auth::id())->whereNull('quiz_room_id')->where('status', 'completed')->firstOrFail()
            : null;

        $quizLeaderboard = $this->showingRanking && $rankingQuiz ? QuizRankingQuery::forQuiz((int) $rankingQuiz->id) : collect();
        $playerRank = $this->showingRanking && $rankingQuiz
            ? $quizLeaderboard->search(fn ($player) => (int) $player->user_id === (int) Auth::id())
            : null;
        $globalLeaderboard = $this->showingGlobalRanking ? QuizRankingQuery::globalLeaderboard() : collect();
        $globalPlayerRank = $this->showingGlobalRanking
            ? $globalLeaderboard->search(fn ($player): bool => (int) $player->user_id === (int) Auth::id())
            : null;
        $contactNames = ChatContactNames::forOwner($userId);
        foreach ([$quizLeaderboard, $globalLeaderboard] as $ranking) {
            $ranking->each(function ($player) use ($contactNames): void {
                $player->display_name = $contactNames->get((int) $player->user_id) ?: $player->name;
            });
        }

        return view('livewire.quiz.index', compact('ownQuizzes', 'searchResults', 'popularQuizzes', 'allQuizzes', 'playingQuiz', 'playingQuestion', 'attemptQuestionCount', 'questionNavigationEnabled', 'questionNavigationAnswered', 'questionNavigationAnswers', 'questionNavigationDoubtful', 'categoryDurationMode', 'categoryTimeRemaining', 'categoryLastQuestion', 'categoryHasNext', 'activeTimerEndAt', 'pendingQuiz', 'pendingQuestionCount', 'historyQuiz', 'historyAttempts', 'historyAttempt', 'rankingQuiz', 'quizLeaderboard', 'playerRank', 'globalLeaderboard', 'globalPlayerRank', 'pendingTeamInvitationCount', 'activeTeam', 'unfinishedActiveRoomCount'));
    }

    /**
     * @param  Builder<QuizModel>  $query
     * @return LengthAwarePaginator<int, QuizModel>
     */
    private function paginateClamped(Builder $query, int $perPage, string $pageName): LengthAwarePaginator
    {
        $paginator = (clone $query)->paginate($perPage, pageName: $pageName);
        if ($paginator->currentPage() > $paginator->lastPage()) {
            $this->setPage($paginator->lastPage(), $pageName);
            $paginator = $query->paginate($perPage, pageName: $pageName);
        }

        return $paginator;
    }

    /** @return array{0: array<int, bool>, 1: array<int, string>} */
    private function buildNavigationSummary(bool $enabled, int $attemptQuestionCount): array
    {
        $answered = [];
        $answers = [];
        if (! $enabled) {
            return [$answered, $answers];
        }

        $savedQuestions = $this->categorizedAttempt && $this->activeAttemptId !== null
            ? (QuizAttempt::query()->whereKey($this->activeAttemptId)->value('result_snapshot')['questions'] ?? [])
            : $this->questionNavigationState;

        for ($index = 0; $index < $attemptQuestionCount; $index++) {
            $selectedAnswers = $index === $this->activeQuestionIndex
                ? $this->currentSelectedIds()
                : ($savedQuestions[$index]['selected_answers'] ?? []);
            $answered[$index] = $selectedAnswers !== [];
            if ($this->categorizedAttempt) {
                $availableChoices = $this->attemptQuestions[$index]['choices'] ?? [];
                $availableChoices = is_array($availableChoices) ? $availableChoices : [];
                $answers[$index] = collect($availableChoices)
                    ->filter(fn (array $choice): bool => in_array((string) $choice['id'], $selectedAnswers, true))
                    ->pluck('label')
                    ->implode(', ');
            } else {
                $answers[$index] = implode(', ', $selectedAnswers);
            }
        }

        return [$answered, $answers];
    }
}
