<?php

namespace App\Livewire;

use App\Models\Quiz as QuizModel;
use App\Models\QuizAttempt;
use App\Models\QuizRoom;
use App\Models\QuizRoomMember;
use App\Models\QuizTeam;
use App\Support\QuizTextImporter;
use App\Support\QuizTextParser;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Quiz extends Component
{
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

    private function activeTeamFor(int $userId): ?QuizTeam
    {
        return QuizTeam::query()->whereJsonContains('member_ids', $userId)
            ->whereDoesntHave('sessions', fn ($query) => $query->where('status', 'completed'))
            ->latest()->first(['id', 'quiz_id', 'name']);
    }

    public string $extractedText = '';

    public bool $pastingText = false;

    public string $activeImportPanel = '';

    public function toggleImportPanel(string $panel): void
    {
        abort_unless(in_array($panel, ['text', 'manual', 'room'], true), 404);

        $this->activeImportPanel = $this->activeImportPanel === $panel ? '' : $panel;
    }

    /** @var array<int, array<string, mixed>> */
    public array $questions = [];

    public bool $advancedQuizImport = false;

    public bool $manualCategorizedQuiz = false;

    /** @var array<int, array<string, mixed>> */
    public array $advancedCategories = [];

    /** @var array<string, mixed> */
    public array $advancedSettings = [];

    public function updatedAdvancedSettingsCustomCategoryDuration(mixed $enabled): void
    {
        if ($enabled) {
            $this->syncCategoryDurationTotal();
        }
    }

    public function updatedAdvancedSettingsSameCategoryDuration(mixed $enabled): void
    {
        $this->advancedSettings['custom_category_duration'] = true;
        if ($enabled) {
            foreach ($this->advancedCategories as &$category) {
                $category['duration_minutes'] = $this->durationMinutes;
            }
            unset($category);
        } else {
            $categoryCount = max(1, count($this->advancedCategories));
            $baseMinutes = intdiv($this->durationMinutes, $categoryCount);
            $remainder = $this->durationMinutes % $categoryCount;
            foreach ($this->advancedCategories as $index => &$category) {
                $category['duration_minutes'] = max(1, $baseMinutes + ($index < $remainder ? 1 : 0));
            }
            unset($category);
            $this->syncCategoryDurationTotal();
        }
    }

    public function updatedDurationMinutes(mixed $minutes): void
    {
        if (! ($this->advancedSettings['same_category_duration'] ?? false)) {
            return;
        }
        foreach ($this->advancedCategories as &$category) {
            $category['duration_minutes'] = is_numeric($minutes) ? (int) $minutes : 0;
        }
        unset($category);
        $this->advancedSettings['custom_category_duration'] = true;
    }

    public function updatedAdvancedCategories(mixed $value, string $key): void
    {
        if (($this->advancedSettings['custom_category_duration'] ?? false) && str_ends_with($key, '.duration_minutes')) {
            $this->syncCategoryDurationTotal();
        }
    }

    private function syncCategoryDurationTotal(): void
    {
        $this->durationMinutes = array_sum(array_map(
            static fn (array $category): int => is_numeric($category['duration_minutes'] ?? null) ? (int) $category['duration_minutes'] : 0,
            $this->advancedCategories,
        ));
    }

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

    /** @param list<string>|string|null $value */
    public function updatedSelectedAnswers(array|string|null $value): void
    {
        $values = is_array($value) ? $value : ($value === null || $value === '' ? [] : [$value]);
        $this->selectedAnswers = array_values(array_filter(array_map('strval', $values), static fn (string $answer): bool => $answer !== ''));
    }

    /** @var array<int, array<string, mixed>> */
    #[Locked]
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

    /** @return list<string> */
    private function soloQuizProgressProperties(): array
    {
        return [
            'activeQuizId', 'activeQuestionIndex', 'score', 'quizStartedAt', 'quizDurationMinutes', 'quizElapsedSeconds',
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

    public function parseExtractedText(QuizTextImporter $importer, QuizTextParser $categorizedParser): void
    {
        $this->validate([
            'extractedText' => ['required', 'string', 'max:150000'],
        ], [
            'extractedText.required' => __('ui.quiz_text_required'),
            'extractedText.max' => __('ui.quiz_text_limit'),
        ]);
        $this->dispatchQuizTextToast(__('ui.quiz_reextracting'), 'loading', 0);

        $this->advancedQuizImport = false;
        $this->manualCategorizedQuiz = false;
        $this->questionNumberNavigation = false;
        $this->advancedCategories = [];
        $this->advancedSettings = [];
        $this->advancedWarnings = [];

        $hasCategories = preg_match('/^\s*kategori\s*:/imu', $this->extractedText) === 1;
        $hasNumberedChoices = preg_match('/^\s*pilihan\s+\d+\s*\./imu', $this->extractedText) === 1;
        if ($hasCategories || $hasNumberedChoices) {
            try {
                $categorizedText = $this->extractedText;
                if (! $hasCategories) {
                    $categorizedText = preg_replace('/^(?=\s*\d+\.\s)/m', "Kategori: Umum\n", $categorizedText, 1) ?? $categorizedText;
                }
                $parsedQuiz = $categorizedParser->parseCategorized($categorizedText);
            } catch (\InvalidArgumentException $exception) {
                $this->addError('extractedText', $exception->getMessage());
                $this->dispatchQuizTextToast($exception->getMessage(), 'error');

                return;
            }
            $this->title = $parsedQuiz['title'];
            $this->description = $parsedQuiz['description'];
            $this->durationMinutes = $parsedQuiz['duration_minutes'];
            $this->advancedCategories = $parsedQuiz['categories'];
            $this->advancedSettings = $parsedQuiz['settings'];
            $this->advancedWarnings = $parsedQuiz['warnings'];
            $this->advancedQuizImport = true;
            $this->questions = [];
            $this->pastingText = false;
            $this->resetValidation('extractedText');
            $this->dispatchQuizTextToast(__('ui.quiz_preview_reextracted'), 'success');

            return;
        }

        $parsedQuiz = $importer->parseQuizText($this->extractedText);
        $this->questions = $parsedQuiz['questions'];
        if ($parsedQuiz['title'] !== '') {
            $this->title = $parsedQuiz['title'];
        }
        if ($parsedQuiz['description'] !== '') {
            $this->description = $parsedQuiz['description'];
        }
        if ($parsedQuiz['duration_minutes'] !== null) {
            $this->durationMinutes = $parsedQuiz['duration_minutes'];
        }
        $this->questionNumberNavigation = $parsedQuiz['question_number_navigation'];
        $this->openQuestionIndex = $this->questions === [] ? null : 0;

        if ($this->questions === []) {
            $this->addError('extractedText', __('ui.quiz_no_questions_found'));
            $this->dispatchQuizTextToast(__('ui.quiz_no_questions_found'), 'error');

            return;
        }

        $this->pastingText = false;
        $this->resetValidation('extractedText');
        $this->dispatchQuizTextToast(__('ui.quiz_preview_reextracted'), 'success');
    }

    public function startTextImport(): void
    {
        $this->resetEditor();
        $this->pastingText = true;
    }

    public function addQuestion(): void
    {
        abort_if(count($this->questions) >= 100, 403);
        $this->openQuestionIndex = count($this->questions);
        $this->questions[] = ['prompt' => '', 'choices' => ['A' => '', 'B' => '', 'C' => '', 'D' => ''], 'answers' => [], 'explanation' => ''];
    }

    public function addAdvancedCategory(): void
    {
        abort_if(count($this->advancedCategories) >= 20, 403);
        $categoryIndex = count($this->advancedCategories);
        $this->advancedCategories[] = [
            'name' => __('ui.quiz_category_number', ['number' => $categoryIndex + 1]),
            'duration_minutes' => ($this->advancedSettings['same_category_duration'] ?? false)
                ? $this->durationMinutes
                : 30,
            'show_count' => null,
            'points_mode' => 'fixed',
            'points_value' => '1',
            'choice_label' => 'inherit',
            'questions' => [$this->blankAdvancedQuestion(1)],
        ];
        if (($this->advancedSettings['custom_category_duration'] ?? false) && ! ($this->advancedSettings['same_category_duration'] ?? false)) {
            $this->syncCategoryDurationTotal();
        }
    }

    public function removeAdvancedCategory(int $categoryIndex): void
    {
        abort_unless(isset($this->advancedCategories[$categoryIndex]), 404);
        abort_if(count($this->advancedCategories) <= 1, 403);

        array_splice($this->advancedCategories, $categoryIndex, 1);
        if (($this->advancedSettings['custom_category_duration'] ?? false) && ! ($this->advancedSettings['same_category_duration'] ?? false)) {
            $this->syncCategoryDurationTotal();
        }
    }

    public function addAdvancedQuestion(int $categoryIndex): void
    {
        abort_unless(isset($this->advancedCategories[$categoryIndex]), 404);
        $totalQuestions = array_sum(array_map(static fn (array $category): int => count($category['questions'] ?? []), $this->advancedCategories));
        abort_if($totalQuestions >= 500, 403);

        $number = count($this->advancedCategories[$categoryIndex]['questions']) + 1;
        $this->advancedCategories[$categoryIndex]['questions'][] = $this->blankAdvancedQuestion($number);
    }

    public function removeAdvancedQuestion(int $categoryIndex, int $questionIndex): void
    {
        abort_unless(isset($this->advancedCategories[$categoryIndex]['questions'][$questionIndex]), 404);

        array_splice($this->advancedCategories[$categoryIndex]['questions'], $questionIndex, 1);
        foreach ($this->advancedCategories[$categoryIndex]['questions'] as $number => &$question) {
            $question['number'] = $number + 1;
        }
        unset($question);
        $this->advancedCategories[$categoryIndex]['questions'] = array_values($this->advancedCategories[$categoryIndex]['questions']);
        if (is_int($this->advancedCategories[$categoryIndex]['show_count'])) {
            $this->advancedCategories[$categoryIndex]['show_count'] = min(
                $this->advancedCategories[$categoryIndex]['show_count'],
                count($this->advancedCategories[$categoryIndex]['questions']),
            );
        }
    }

    public function moveAdvancedQuestion(int $categoryIndex, int $questionIndex, int $targetCategoryIndex): void
    {
        abort_unless(isset($this->advancedCategories[$categoryIndex]['questions'][$questionIndex]), 404);
        abort_unless(isset($this->advancedCategories[$targetCategoryIndex]), 404);
        abort_if($categoryIndex === $targetCategoryIndex, 403);

        $sourceCount = count($this->advancedCategories[$categoryIndex]['questions']);
        $destinationCount = count($this->advancedCategories[$targetCategoryIndex]['questions']);
        $question = $this->advancedCategories[$categoryIndex]['questions'][$questionIndex];
        array_splice($this->advancedCategories[$categoryIndex]['questions'], $questionIndex, 1);
        if ($destinationCount === 1) {
            $placeholder = $this->advancedCategories[$targetCategoryIndex]['questions'][0];
            if (trim((string) ($placeholder['prompt'] ?? '')) === ''
                && ($placeholder['answers'] ?? []) === []
                && count(array_filter($placeholder['choices'] ?? [], static fn (mixed $choice): bool => trim((string) $choice) !== '')) === 0) {
                $this->advancedCategories[$targetCategoryIndex]['questions'] = [];
                $destinationCount = 0;
            }
        }
        $this->advancedCategories[$targetCategoryIndex]['questions'][] = $question;

        foreach ([$categoryIndex, $targetCategoryIndex] as $index) {
            foreach ($this->advancedCategories[$index]['questions'] as $number => &$item) {
                $item['number'] = $number + 1;
            }
            unset($item);
        }

        if (is_int($this->advancedCategories[$categoryIndex]['show_count'])) {
            $this->advancedCategories[$categoryIndex]['show_count'] = min($this->advancedCategories[$categoryIndex]['show_count'], $sourceCount - 1);
        }
        if (is_int($this->advancedCategories[$targetCategoryIndex]['show_count'])
            && $this->advancedCategories[$targetCategoryIndex]['show_count'] === $destinationCount) {
            $this->advancedCategories[$targetCategoryIndex]['show_count']++;
        }
    }

    public function addAdvancedChoice(int $categoryIndex, int $questionIndex): void
    {
        abort_unless(isset($this->advancedCategories[$categoryIndex]['questions'][$questionIndex]), 404);
        $choices = $this->advancedCategories[$categoryIndex]['questions'][$questionIndex]['choices'];
        abort_if(count($choices) >= 20, 403);

        $ids = array_map('intval', array_keys($choices));
        $choiceId = (string) (max($ids ?: [0]) + 1);
        $this->advancedCategories[$categoryIndex]['questions'][$questionIndex]['choices'][$choiceId] = '';
    }

    public function removeAdvancedChoice(int $categoryIndex, int $questionIndex, string $choiceId): void
    {
        abort_unless(isset($this->advancedCategories[$categoryIndex]['questions'][$questionIndex]['choices'][$choiceId]), 404);
        abort_if(count($this->advancedCategories[$categoryIndex]['questions'][$questionIndex]['choices']) <= 1, 403);

        unset($this->advancedCategories[$categoryIndex]['questions'][$questionIndex]['choices'][$choiceId]);
        $this->advancedCategories[$categoryIndex]['questions'][$questionIndex]['answers'] = array_values(array_filter(
            $this->advancedCategories[$categoryIndex]['questions'][$questionIndex]['answers'],
            static fn (string $answer): bool => $answer !== $choiceId,
        ));
    }

    /** @return array<string, mixed> */
    private function blankAdvancedQuestion(int $number): array
    {
        return [
            'number' => $number,
            'prompt' => '',
            'choices' => ['1' => '', '2' => '', '3' => '', '4' => ''],
            'answers' => [],
            'points' => '1',
            'choice_label' => 'inherit',
            'explanation' => '',
        ];
    }

    public function syncExtractedTextFromAdvancedQuiz(): void
    {
        abort_unless($this->advancedQuizImport, 403);

        if ($this->advancedCategories === []) {
            return;
        }
        $this->dispatchQuizTextToast(__('ui.quiz_updating_source_text'), 'loading', 0);

        $lines = [
            'Nama kuis: '.$this->title,
            'Deskripsi kuis: '.$this->description,
            'Waktu pengerjaan (menit): '.$this->durationMinutes,
            'Acak soal: '.(($this->advancedSettings['randomize_questions'] ?? false) ? 'Ya' : 'Tidak'),
            'Acak pilihan: '.(($this->advancedSettings['randomize_choices'] ?? false) ? 'Ya' : 'Tidak'),
            'Label pilihan: '.($this->advancedSettings['choice_label'] ?? 'ABC'),
            'Samakan label pilihan: '.(($this->advancedSettings['same_choice_label'] ?? true) ? 'Ya' : 'Tidak'),
            'Koreksi langsung: '.(($this->advancedSettings['immediate_correction'] ?? false) ? 'Ya' : 'Tidak'),
            'Koreksi akhir: '.(($this->advancedSettings['final_correction'] ?? false) ? 'Ya' : 'Tidak'),
            'Navigasi nomor soal: '.(($this->advancedSettings['question_number_navigation'] ?? false) ? 'Ya' : 'Tidak'),
            'Tampil: '.implode(';', array_map(static function (array $category): string {
                $showCount = $category['show_count'] ?? null;

                return (string) ($showCount === null || $showCount === '' ? count($category['questions']) : $showCount);
            }, $this->advancedCategories)),
            'Nilai: '.implode(';', array_map(static fn (array $category): string => $category['points_mode'] === 'set' ? 'set' : (string) $category['points_value'], $this->advancedCategories)),
            '',
        ];
        if ($this->advancedSettings['custom_category_duration'] ?? false) {
            array_splice($lines, -1, 0, ['Waktu kategori: '.implode(';', array_map(static fn (array $category): string => (string) $category['duration_minutes'], $this->advancedCategories))]);
            array_splice($lines, -1, 0, ['Samakan durasi: '.(($this->advancedSettings['same_category_duration'] ?? false) ? 'Ya' : 'Tidak')]);
        }

        foreach ($this->advancedCategories as $category) {
            $lines[] = 'Kategori: '.$category['name'];
            if (($category['choice_label'] ?? 'inherit') !== 'inherit') {
                $lines[] = 'Label pilihan kategori: '.$category['choice_label'];
            }
            foreach ($category['questions'] as $questionIndex => $question) {
                $promptLines = explode("\n", (string) ($question['prompt'] ?? ''));
                if (count($promptLines) === 1) {
                    $lines[] = ($questionIndex + 1).'.';
                    $questionPrompt = $promptLines[0];
                } else {
                    $questionPrompt = array_pop($promptLines);
                    $lines[] = ($questionIndex + 1).'. '.array_shift($promptLines);
                    foreach ($promptLines as $promptLine) {
                        $lines[] = $promptLine;
                    }
                }
                $lines[] = 'Pertanyaan: '.$questionPrompt;
                if ($category['points_mode'] === 'set') {
                    $lines[] = 'Nilai: '.($question['points'] ?? '1');
                }
                if (($question['choice_label'] ?? 'inherit') !== 'inherit') {
                    $lines[] = 'Label pilihan soal: '.$question['choice_label'];
                }
                foreach ($question['choices'] as $choiceId => $choice) {
                    $choiceLines = explode("\n", (string) $choice);
                    $lines[] = 'Pilihan '.$choiceId.'. '.array_shift($choiceLines);
                    array_push($lines, ...$choiceLines);
                }
                $lines[] = 'Jawaban: '.implode(',', $question['answers'] ?? []);
                $explanation = (string) ($question['explanation'] ?? '');
                if ($explanation !== '') {
                    $explanationLines = explode("\n", $explanation);
                    $lines[] = 'Pembahasan: '.array_shift($explanationLines);
                    array_push($lines, ...$explanationLines);
                }
                $lines[] = '';
            }
        }

        $this->extractedText = implode("\n", $lines);
        $this->dispatchQuizTextToast(__('ui.quiz_source_text_updated'), 'success');
    }

    private function dispatchQuizTextToast(string $message, string $type, int $duration = 3500): void
    {
        $this->dispatch(
            'app-toast',
            message: $message,
            type: $type,
            duration: $duration,
            key: 'quiz-text-operation',
            minDuration: $type === 'loading' ? 600 : 0,
        );
    }

    public function toggleQuestion(int $questionIndex): void
    {
        abort_unless(isset($this->questions[$questionIndex]), 404);
        $this->openQuestionIndex = $this->openQuestionIndex === $questionIndex ? null : $questionIndex;
    }

    public function newQuiz(): void
    {
        $this->resetEditor();
        $this->addQuestion();
    }

    public function newCategorizedQuiz(): void
    {
        $this->resetEditor();
        $this->advancedQuizImport = true;
        $this->manualCategorizedQuiz = true;
        $this->advancedSettings = [
            'categorized' => true,
            'question_number_navigation' => false,
            'randomize_questions' => false,
            'randomize_choices' => false,
            'choice_label' => 'ABC',
            'same_choice_label' => true,
            'custom_category_duration' => true,
            'same_category_duration' => true,
            'immediate_correction' => false,
            'final_correction' => false,
        ];
        $this->addAdvancedCategory();
    }

    public function addChoice(int $questionIndex): void
    {
        abort_unless(isset($this->questions[$questionIndex]), 404);
        abort_if(count($this->questions[$questionIndex]['choices']) >= 5, 403);

        $letter = array_values(array_diff(range('A', 'E'), array_keys($this->questions[$questionIndex]['choices'])))[0];
        $this->questions[$questionIndex]['choices'][$letter] = '';
    }

    public function removeChoice(int $questionIndex, string $letter): void
    {
        abort_unless(isset($this->questions[$questionIndex]['choices'][$letter]), 404);
        abort_if(count($this->questions[$questionIndex]['choices']) <= 1, 403);

        unset($this->questions[$questionIndex]['choices'][$letter]);
        $this->questions[$questionIndex]['answers'] = array_values(array_diff($this->questions[$questionIndex]['answers'] ?? [], [$letter]));
    }

    public function removeQuestion(int $questionIndex): void
    {
        abort_unless(isset($this->questions[$questionIndex]), 404);
        array_splice($this->questions, $questionIndex, 1);
        if ($this->questions === []) {
            $this->openQuestionIndex = null;
        } elseif ($this->openQuestionIndex === $questionIndex || ($this->openQuestionIndex !== null && $this->openQuestionIndex > $questionIndex)) {
            $this->openQuestionIndex = min($questionIndex, count($this->questions) - 1);
        }
    }

    public function editQuiz(int $id): void
    {
        $quiz = QuizModel::query()->whereKey($id)->where('user_id', Auth::id())->firstOrFail();
        $this->editingId = $quiz->id;
        $this->title = $quiz->title;
        $this->description = $quiz->description ?? '';
        $this->durationMinutes = $quiz->duration_minutes;
        $this->advancedQuizImport = is_array($quiz->settings) && ($quiz->settings['categorized'] ?? false);
        $this->questionNumberNavigation = (bool) ($quiz->settings['question_number_navigation'] ?? false);
        $this->manualCategorizedQuiz = false;
        $this->advancedCategories = $this->advancedQuizImport ? ($quiz->question_bank ?? []) : [];
        $this->advancedSettings = $this->advancedQuizImport ? ($quiz->settings ?? []) : [];
        $hadCustomCategoryDuration = (bool) ($this->advancedSettings['custom_category_duration'] ?? false);
        $this->advancedSettings['same_choice_label'] ??= true;
        $this->advancedSettings['custom_category_duration'] ??= false;
        $this->advancedSettings['same_category_duration'] ??= false;
        $categoryCount = max(1, count($this->advancedCategories));
        $baseDuration = intdiv($quiz->duration_minutes, $categoryCount);
        $remainder = $quiz->duration_minutes % $categoryCount;
        foreach ($this->advancedCategories as $index => &$category) {
            if (! $hadCustomCategoryDuration) {
                $category['duration_minutes'] = max(1, $baseDuration + ($index < $remainder ? 1 : 0));
            } else {
                $category['duration_minutes'] ??= max(1, $baseDuration + ($index < $remainder ? 1 : 0));
            }
            if ($hadCustomCategoryDuration && $this->advancedSettings['same_category_duration']) {
                $category['duration_minutes'] = $quiz->duration_minutes;
            }
        }
        unset($category);
        if ($this->advancedQuizImport) {
            $this->advancedSettings['custom_category_duration'] = true;
            if (! $this->advancedSettings['same_category_duration'] && $this->advancedCategories !== []) {
                $this->syncCategoryDurationTotal();
            }
        }
        $this->advancedSettings['question_number_navigation'] ??= $this->questionNumberNavigation;
        foreach ($this->advancedCategories as &$category) {
            $category['choice_label'] ??= 'inherit';
            foreach ($category['questions'] as &$question) {
                $question['choice_label'] ??= 'inherit';
            }
            unset($question);
        }
        unset($category);
        $this->advancedWarnings = [];
        $this->questions = array_map(static function (array $question): array {
            $question['answers'] = $question['answers'] ?? (isset($question['answer']) ? [$question['answer']] : []);
            $question['explanation'] = $question['explanation'] ?? '';
            unset($question['answer']);

            return $question;
        }, $quiz->questions);
        $this->openQuestionIndex = $this->questions === [] ? null : 0;
        $this->extractedText = '';
        $this->resetValidation();
    }

    public function convertLegacyQuizToCategorized(): void
    {
        abort_unless($this->editingId !== null, 403);
        abort_if($this->advancedQuizImport, 403);

        $questions = [];
        foreach ($this->questions as $index => $question) {
            $choices = [];
            $choiceMap = [];
            foreach ($question['choices'] as $letter => $choice) {
                $id = (string) (count($choices) + 1);
                $choices[$id] = $choice;
                $choiceMap[$letter] = $id;
            }
            $questions[] = [
                'number' => $index + 1,
                'prompt' => $question['prompt'],
                'choices' => $choices,
                'answers' => array_values(array_map(static fn (string $answer): string => $choiceMap[$answer], $question['answers'])),
                'explanation' => $question['explanation'] ?? '',
                'points' => '1',
                'choice_label' => 'inherit',
            ];
        }

        $this->advancedQuizImport = true;
        $this->manualCategorizedQuiz = true;
        $this->advancedSettings = [
            'categorized' => true,
            'question_number_navigation' => $this->questionNumberNavigation,
            'randomize_questions' => false,
            'randomize_choices' => false,
            'choice_label' => 'ABC',
            'same_choice_label' => true,
            'custom_category_duration' => true,
            'same_category_duration' => true,
            'immediate_correction' => false,
            'final_correction' => false,
        ];
        $this->advancedCategories = [[
            'name' => 'Umum', 'duration_minutes' => $this->durationMinutes, 'show_count' => count($questions), 'points_mode' => 'fixed',
            'points_value' => '1', 'choice_label' => 'inherit', 'questions' => $questions,
        ]];
    }

    public function saveQuiz(): void
    {
        if ($this->advancedQuizImport) {
            $this->saveAdvancedQuiz();

            return;
        }

        try {
            $validated = $this->validate([
                'title' => ['required', 'string', 'max:120'],
                'description' => ['nullable', 'string', 'max:1000'],
                'durationMinutes' => ['required', 'integer', 'min:1', 'max:180'],
                'questionNumberNavigation' => ['required', 'boolean'],
                'questions' => ['required', 'array', 'min:1', 'max:100'],
                'questions.*.prompt' => ['required', 'string', 'max:3000'],
                'questions.*.choices' => ['required', 'array', 'min:1', 'max:5'],
                'questions.*.choices.*' => ['required', 'string', 'max:500'],
                'questions.*.answers' => ['required', 'array', 'min:1'],
                'questions.*.answers.*' => ['required', 'in:A,B,C,D,E'],
                'questions.*.explanation' => ['nullable', 'string', 'max:2000'],
            ], [
                'title.required' => __('ui.quiz_name_required'),
                'title.max' => __('ui.quiz_name_limit'),
                'questions.required' => __('ui.quiz_questions_required'),
                'questions.min' => __('ui.quiz_questions_required'),
                'questions.max' => __('ui.quiz_questions_limit'),
                'questions.*.prompt.required' => __('ui.quiz_prompt_required'),
                'questions.*.prompt.max' => __('ui.quiz_prompt_limit'),
                'questions.*.choices.min' => __('ui.quiz_options_required'),
                'questions.*.choices.max' => __('ui.quiz_options_limit'),
                'questions.*.choices.*.required' => __('ui.quiz_option_required'),
                'questions.*.choices.*.max' => __('ui.quiz_option_limit'),
                'questions.*.answers.required' => __('ui.quiz_answer_required'),
                'questions.*.answers.min' => __('ui.quiz_answer_required'),
                'questions.*.answers.*.in' => __('ui.quiz_answer_required'),
            ]);
        } catch (ValidationException $exception) {
            foreach (array_keys($exception->errors()) as $attribute) {
                if (preg_match('/^questions\.(\d+)/', $attribute, $matches) === 1) {
                    $this->openQuestionIndex = (int) $matches[1];

                    break;
                }
            }

            throw $exception;
        }

        $normalizedQuestions = [];
        foreach ($validated['questions'] as $index => $question) {
            $choices = [];
            foreach (range('A', 'E') as $letter) {
                $choice = trim((string) ($question['choices'][$letter] ?? ''));
                if ($choice !== '') {
                    $choices[$letter] = $choice;
                }
            }

            $answers = array_values(array_unique($question['answers']));
            if (count($choices) < 1 || $answers === [] || array_diff($answers, array_keys($choices)) !== []) {
                throw ValidationException::withMessages([
                    "questions.{$index}.answers" => __('ui.quiz_answer_required'),
                ]);
            }

            $normalizedQuestions[] = [
                'prompt' => trim($question['prompt']),
                'choices' => $choices,
                'answers' => $answers,
                'explanation' => trim((string) ($question['explanation'] ?? '')),
            ];
        }

        $userId = Auth::id();
        abort_if($userId === null, 403);
        $quiz = $this->editingId
            ? QuizModel::query()->whereKey($this->editingId)->where('user_id', $userId)->firstOrFail()
            : new QuizModel;
        $quiz->title = trim($validated['title']);
        $quiz->description = trim((string) ($validated['description'] ?? '')) ?: null;
        $quiz->duration_minutes = $validated['durationMinutes'];
        $quiz->questions = $normalizedQuestions;
        $quiz->settings = $validated['questionNumberNavigation'] ? ['question_number_navigation' => true] : null;
        $quiz->categories = null;
        $quiz->question_bank = null;
        $quiz->user_id = (int) $userId;
        $quiz->save();

        $this->resetEditor();
        session()->flash('status', __('ui.quiz_saved'));
    }

    private function saveAdvancedQuiz(): void
    {
        $this->advancedSettings['question_number_navigation'] ??= false;
        $this->advancedSettings['custom_category_duration'] ??= false;
        $this->advancedSettings['same_category_duration'] ??= false;
        if ($this->advancedSettings['same_category_duration']) {
            foreach ($this->advancedCategories as &$category) {
                $category['duration_minutes'] = $this->durationMinutes;
            }
            unset($category);
        }
        foreach ($this->advancedCategories as &$category) {
            if (($category['show_count'] ?? null) === '') {
                $category['show_count'] = null;
            }
        }
        unset($category);

        $validated = $this->validate([
            'title' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'durationMinutes' => ['required', 'integer', 'min:1', 'max:180'],
            'advancedCategories' => ['required', 'array', 'min:1'],
            'advancedCategories.*.name' => ['required', 'string', 'max:120'],
            'advancedCategories.*.show_count' => ['nullable', 'integer', 'min:0'],
            'advancedCategories.*.duration_minutes' => [($this->advancedSettings['custom_category_duration'] ?? false) ? 'required' : 'nullable', 'integer', 'min:1', 'max:180'],
            'advancedCategories.*.points_mode' => ['required', 'in:fixed,set'],
            'advancedCategories.*.points_value' => ['nullable', 'numeric', 'min:0', 'decimal:0,2'],
            'advancedCategories.*.choice_label' => ['nullable', 'in:inherit,ABC,123,abc'],
            'advancedCategories.*.questions' => ['array'],
            'advancedCategories.*.questions.*.prompt' => ['required', 'string', 'max:15000'],
            'advancedCategories.*.questions.*.choices' => ['required', 'array', 'min:1'],
            'advancedCategories.*.questions.*.choices.*' => ['nullable', 'string', 'max:15000'],
            'advancedCategories.*.questions.*.answers' => ['required', 'array', 'min:1'],
            'advancedCategories.*.questions.*.answers.*' => ['required', 'string'],
            'advancedCategories.*.questions.*.points' => ['nullable', 'numeric', 'min:0', 'decimal:0,2'],
            'advancedCategories.*.questions.*.choice_label' => ['nullable', 'in:inherit,ABC,123,abc'],
            'advancedCategories.*.questions.*.explanation' => ['nullable', 'string', 'max:15000'],
            'advancedSettings' => ['required', 'array'],
            'advancedSettings.randomize_questions' => ['required', 'boolean'],
            'advancedSettings.randomize_choices' => ['required', 'boolean'],
            'advancedSettings.choice_label' => ['required', 'in:ABC,123,abc'],
            'advancedSettings.same_choice_label' => ['required', 'boolean'],
            'advancedSettings.custom_category_duration' => ['required', 'boolean'],
            'advancedSettings.same_category_duration' => ['required', 'boolean'],
            'advancedSettings.immediate_correction' => ['required', 'boolean'],
            'advancedSettings.final_correction' => ['required', 'boolean'],
            'advancedSettings.question_number_navigation' => ['required', 'boolean'],
        ], [
            'title.required' => __('ui.quiz_name_required'),
        ]);

        $bank = $validated['advancedCategories'];
        if ($validated['advancedSettings']['custom_category_duration'] && ! $validated['advancedSettings']['same_category_duration']) {
            $durationTotal = array_sum(array_column($bank, 'duration_minutes'));
            if ($durationTotal > 180) {
                throw ValidationException::withMessages(['durationMinutes' => __('ui.quiz_category_duration_total_invalid')]);
            }
            $validated['durationMinutes'] = $durationTotal;
        } elseif ($validated['advancedSettings']['same_category_duration']) {
            $durationTotal = (int) $validated['durationMinutes'];
        }
        $categoryNames = [];
        $selectedQuestionCount = 0;
        foreach ($bank as $categoryIndex => &$category) {
            $category['show_count'] = $category['show_count'] === null ? null : (int) $category['show_count'];
            $category['name'] = trim($category['name']);
            $category['choice_label'] ??= 'inherit';
            if ($category['name'] === '') {
                throw ValidationException::withMessages([
                    "advancedCategories.{$categoryIndex}.name" => __('ui.quiz_import_category_name_required'),
                ]);
            }
            $normalizedName = mb_strtolower($category['name']);
            if (in_array($normalizedName, $categoryNames, true)) {
                throw ValidationException::withMessages([
                    "advancedCategories.{$categoryIndex}.name" => __('ui.quiz_import_duplicate_category'),
                ]);
            }
            $categoryNames[] = $normalizedName;

            $questionCount = count($category['questions']);
            $showCount = $category['show_count'];
            if ($showCount !== null && $showCount > $questionCount) {
                throw ValidationException::withMessages([
                    "advancedCategories.{$categoryIndex}.show_count" => __('ui.quiz_import_show_count_invalid'),
                ]);
            }
            if ($showCount === null || $showCount > 0) {
                if ($questionCount === 0) {
                    throw ValidationException::withMessages([
                        "advancedCategories.{$categoryIndex}.questions" => __('ui.quiz_import_empty_category'),
                    ]);
                }
                $selectedQuestionCount += $showCount ?? $questionCount;
            }

            if ($category['points_mode'] === 'fixed' && $category['points_value'] === null) {
                throw ValidationException::withMessages([
                    "advancedCategories.{$categoryIndex}.points_value" => __('ui.quiz_import_point_value_required'),
                ]);
            }

            foreach ($category['questions'] as $questionIndex => &$question) {
                $question['number'] = $questionIndex + 1;
                $question['choice_label'] ??= 'inherit';
                if ($category['points_mode'] === 'set' && ($question['points'] ?? null) === null) {
                    throw ValidationException::withMessages([
                        "advancedCategories.{$categoryIndex}.questions.{$questionIndex}.points" => __('ui.quiz_import_question_points_required'),
                    ]);
                }
                $choices = array_filter($question['choices'], static fn (mixed $choice): bool => trim((string) $choice) !== '');
                if ($choices === []) {
                    throw ValidationException::withMessages([
                        "advancedCategories.{$categoryIndex}.questions.{$questionIndex}.choices" => __('ui.quiz_options_required'),
                    ]);
                }
                $question['choices'] = $choices;
                if (array_diff($question['answers'], array_map('strval', array_keys($question['choices']))) !== []) {
                    throw ValidationException::withMessages([
                        "advancedCategories.{$categoryIndex}.questions.{$questionIndex}.answers" => __('ui.quiz_import_answer_choice_invalid'),
                    ]);
                }
                $question['answers'] = array_values(array_unique($question['answers']));
                $question['explanation'] = (string) ($question['explanation'] ?? '');
                $question['points'] = $category['points_mode'] === 'fixed'
                    ? (string) $category['points_value']
                    : (string) $question['points'];
            }
            unset($question);
        }
        unset($category);

        if ($selectedQuestionCount === 0) {
            throw ValidationException::withMessages([
                'advancedCategories' => __('ui.quiz_import_no_questions_selected'),
            ]);
        }

        $userId = Auth::id();
        abort_if($userId === null, 403);
        $quiz = $this->editingId
            ? QuizModel::query()->whereKey($this->editingId)->where('user_id', $userId)->firstOrFail()
            : new QuizModel;
        $flatQuestions = [];
        $categoryMetadata = [];
        foreach ($bank as $categoryIndex => $category) {
            $categoryMetadata[] = [
                'name' => $category['name'],
                'index' => $categoryIndex,
                'show_count' => $category['show_count'],
                'duration_minutes' => $category['duration_minutes'] ?? null,
                'points_mode' => $category['points_mode'],
                'points_value' => $category['points_value'],
                'choice_label' => $category['choice_label'] ?? 'inherit',
            ];
            foreach ($category['questions'] as $question) {
                $flatQuestions[] = $question + ['category' => $category['name'], 'category_index' => $categoryIndex];
            }
        }

        $quiz->title = trim($validated['title']);
        $quiz->description = trim((string) ($validated['description'] ?? '')) ?: null;
        $quiz->duration_minutes = $validated['durationMinutes'];
        $quiz->questions = $flatQuestions;
        $validated['advancedSettings']['categorized'] = true;
        $quiz->settings = $validated['advancedSettings'];
        $quiz->categories = $categoryMetadata;
        $quiz->question_bank = $bank;
        $quiz->user_id = (int) $userId;
        $quiz->save();

        $this->resetEditor();
        session()->flash('status', __('ui.quiz_saved'));
    }

    public function deleteQuiz(int $id): void
    {
        QuizModel::query()->whereKey($id)->where('user_id', Auth::id())->firstOrFail()->delete();
        session()->flash('status', __('ui.quiz_deleted'));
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

    public function startQuiz(int $id): void
    {
        $quiz = QuizModel::query()->findOrFail($id);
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
        $this->revealedCorrectAnswers = [];
        $this->revealedExplanation = '';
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

        if ($this->categorizedAttempt) {
            if (! ($this->attemptSettings['immediate_correction'] ?? false) && ! $this->answerChecked) {
                $this->storeCategorizedSelection($this->activeQuestionIndex, $this->currentSelectedIds(), false);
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

        $this->questionNavigationDoubts[$index] = ! ($this->questionNavigationDoubts[$index] ?? false);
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

        $questionToReview = null;
        for ($index = 0; $index < $questionCount; $index++) {
            $selectedAnswers = $index === $this->activeQuestionIndex
                ? $this->currentSelectedIds()
                : ($savedQuestions[$index]['selected_answers'] ?? []);
            $isDoubtful = (bool) ($this->questionNavigationDoubts[$index] ?? false);
            if ($isDoubtful || $selectedAnswers === []) {
                $questionToReview = $index;
                break;
            }
        }

        if ($questionToReview === null) {
            return null;
        }

        return $questionToReview;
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

    public function resetEditor(): void
    {
        $this->reset(['title', 'description', 'durationMinutes', 'questionNumberNavigation', 'extractedText', 'questions', 'editingId', 'openQuestionIndex', 'pastingText', 'advancedQuizImport', 'manualCategorizedQuiz', 'advancedCategories', 'advancedSettings', 'advancedWarnings']);
        $this->resetValidation();
    }

    private function quizHasExpired(): bool
    {
        $quizExpired = $this->quizStartedAt !== null
            && $this->quizDurationMinutes !== null
            && now()->timestamp >= $this->quizStartedAt + ($this->quizDurationMinutes * 60);
        if ($this->activeRoomId === null) {
            return $quizExpired;
        }
        $room = QuizRoom::query()->whereKey($this->activeRoomId)->firstOrFail();

        return $quizExpired || now()->greaterThanOrEqualTo($room->ends_at);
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
                    $choice['label'] = $this->choiceDisplayLabel($choiceIndex, $labelStyle);
                }
                unset($choice);

                $correctAnswers = array_values(array_map('strval', $question['answers'] ?? []));
                $attemptQuestions[] = [
                    'category' => (string) $category['name'],
                    'category_index' => (int) $categoryIndex,
                    'number' => (int) $question['number'],
                    'prompt' => (string) $question['prompt'],
                    'choices' => $choices,
                    'multiple' => count($correctAnswers) > 1,
                    'correct_answers' => $correctAnswers,
                    'explanation' => (string) ($question['explanation'] ?? ''),
                    'points' => (string) ($question['points'] ?? '1'),
                    'selected_answers' => [],
                    'answer_checked' => false,
                ];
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
        $this->attemptQuestions = array_map(static function (array $question): array {
            unset($question['correct_answers'], $question['explanation'], $question['selected_answers'], $question['answer_checked']);

            return $question;
        }, $attemptQuestions);
        $this->maxScorePointsHundredths = array_sum(array_map(fn (array $question): int => $this->pointsToHundredths($question['points']), $attemptQuestions));
        $this->answerChecked = false;
    }

    private function choiceDisplayLabel(int $index, string $style): string
    {
        if ($style === '123') {
            return (string) ($index + 1);
        }

        $label = '';
        $value = $index + 1;
        while ($value > 0) {
            $value--;
            $label = chr(($style === 'abc' ? 97 : 65) + ($value % 26)).$label;
            $value = intdiv($value, 26);
        }

        return $label;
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
        $this->lastAnswerPointsHundredths = $this->pointsToHundredths((string) $question['points_earned']);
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
            $question['is_correct'] = $this->answersMatch($selected, $question['correct_answers']);
            $question['points_earned'] = $question['is_correct'] ? $question['points'] : '0';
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

    public function previousQuestion(): void
    {
        abort_unless($this->categorizedAttempt && ! ($this->attemptSettings['immediate_correction'] ?? false) && $this->activeQuestionIndex > 0 && ! $this->quizFinished, 403);
        if ($this->quizHasExpired()) {
            $this->expireQuiz();

            return;
        }
        $this->storeCategorizedSelection($this->activeQuestionIndex, $this->currentSelectedIds(), false);
        $this->activeQuestionIndex--;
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
            $this->lastAnswerPointsHundredths = $this->pointsToHundredths((string) ($attempt->result_snapshot['questions'][$index]['points_earned'] ?? '0'));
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
            $correct = $this->answersMatch($question['selected_answers'] ?? [], $question['correct_answers'] ?? []);
            $earned = $correct ? $this->pointsToHundredths((string) $question['points']) : 0;
            $max = $this->pointsToHundredths((string) $question['points']);
            $question['is_correct'] = $correct;
            $question['points_earned'] = $correct ? (string) $question['points'] : '0';
            $score += $correct ? 1 : 0;
            $scorePoints += $earned;
            $maxPoints += $max;
            $key = (string) $question['category_index'];
            $categoryTotals[$key] ??= ['category' => $question['category'], 'score' => 0, 'max' => 0];
            $categoryTotals[$key]['score'] += $earned;
            $categoryTotals[$key]['max'] += $max;
        }
        unset($question);

        $snapshot['score_points'] = $this->hundredthsToPoints($scorePoints);
        $snapshot['max_score_points'] = $this->hundredthsToPoints($maxPoints);
        $snapshot['category_scores'] = array_values(array_map(fn (array $category): array => [
            'category' => $category['category'],
            'score' => $this->hundredthsToPoints($category['score']),
            'max' => $this->hundredthsToPoints($category['max']),
        ], $categoryTotals));
        $snapshot['completed_at'] = now()->toIso8601String();
        $attempt->score = $score;
        $attempt->total_questions = count($snapshot['questions']);
        $attempt->status = 'completed';
        $attempt->duration_seconds = $this->elapsedForAttempt();
        $attempt->score_points = (float) $this->hundredthsToPoints($scorePoints);
        $attempt->max_score_points = (float) $this->hundredthsToPoints($maxPoints);
        $attempt->result_snapshot = $snapshot;
        $attempt->save();

        $this->score = $score;
        $this->scorePointsHundredths = $scorePoints;
        $this->maxScorePointsHundredths = $maxPoints;
        $this->categoryScores = array_map(fn (array $category): array => [
            'category' => $category['category'],
            'score' => $this->pointsToHundredths($category['score']),
            'max' => $this->pointsToHundredths($category['max']),
        ], $snapshot['category_scores']);
        $this->finalSnapshot = $snapshot;
    }

    /** @param array<int, string> $selected
     * @param  array<int, string>  $correct
     */
    private function answersMatch(array $selected, array $correct): bool
    {
        $selected = array_values(array_unique(array_map('strval', $selected)));
        $correct = array_values(array_unique(array_map('strval', $correct)));
        sort($selected, SORT_NATURAL);
        sort($correct, SORT_NATURAL);

        return $selected !== [] && $selected === $correct;
    }

    private function pointsToHundredths(string|int|float $points): int
    {
        return (int) round((float) $points * 100);
    }

    private function hundredthsToPoints(int $points): string
    {
        return intdiv($points, 100).'.'.str_pad((string) ($points % 100), 2, '0', STR_PAD_LEFT);
    }

    private function captureQuizElapsedSeconds(): void
    {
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

    /** @return int<0, max> */
    private function elapsedForAttempt(): int
    {
        if ($this->quizStartedAt === null) {
            return 0;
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
                $searchResults = QuizModel::query()
                    ->with('user')
                    ->where(function ($query) use ($contains): void {
                        $query->where('title', 'like', $contains)
                            ->orWhere('description', 'like', $contains)
                            ->orWhereHas('user', fn ($userQuery) => $userQuery->where('name', 'like', $contains));
                    })
                    ->when($this->showingAllQuizzes, fn ($query) => $this->applyCreatorFilter($query))
                    ->latest()
                    ->paginate(10, pageName: 'searchPage');
                if ($searchResults->currentPage() > $searchResults->lastPage()) {
                    $this->setPage($searchResults->lastPage(), 'searchPage');
                    $searchResults = QuizModel::query()
                        ->with('user')
                        ->where(function ($query) use ($contains): void {
                            $query->where('title', 'like', $contains)
                                ->orWhere('description', 'like', $contains)
                                ->orWhereHas('user', fn ($userQuery) => $userQuery->where('name', 'like', $contains));
                        })
                        ->when($this->showingAllQuizzes, fn ($query) => $this->applyCreatorFilter($query))
                        ->latest()
                        ->paginate(10, pageName: 'searchPage');
                }
            } elseif ($this->showingAllQuizzes) {
                $allQuizzes = QuizModel::query()
                    ->with('user')
                    ->tap(fn ($query) => $this->applyCreatorFilter($query))
                    ->latest()
                    ->paginate(10, pageName: 'allPage');
                if ($allQuizzes->currentPage() > $allQuizzes->lastPage()) {
                    $this->setPage($allQuizzes->lastPage(), 'allPage');
                    $allQuizzes = QuizModel::query()
                        ->with('user')
                        ->tap(fn ($query) => $this->applyCreatorFilter($query))
                        ->latest()
                        ->paginate(10, pageName: 'allPage');
                }
            } else {
                $ownQuizzes = QuizModel::query()
                    ->with('user')
                    ->where('user_id', Auth::id())
                    ->latest()
                    ->paginate(1, pageName: 'ownPage');
                if ($ownQuizzes->currentPage() > $ownQuizzes->lastPage()) {
                    $this->setPage($ownQuizzes->lastPage(), 'ownPage');
                    $ownQuizzes = QuizModel::query()
                        ->with('user')
                        ->where('user_id', Auth::id())
                        ->latest()
                        ->paginate(1, pageName: 'ownPage');
                }

                $popularQuizzes = $this->popularQuizzesQuery()->paginate(3, pageName: 'popularPage');
                if ($popularQuizzes->currentPage() > $popularQuizzes->lastPage()) {
                    $this->setPage($popularQuizzes->lastPage(), 'popularPage');
                    $popularQuizzes = $this->popularQuizzesQuery()->paginate(3, pageName: 'popularPage');
                }
            }
        }
        $playingQuiz = $this->activeQuizId ? QuizModel::query()->findOrFail($this->activeQuizId) : null;
        $rankingQuiz = $this->showingRanking && $this->rankingQuizId ? QuizModel::query()->findOrFail($this->rankingQuizId) : null;
        $playingQuestion = $this->categorizedAttempt
            ? ($this->attemptQuestions[$this->activeQuestionIndex] ?? null)
            : ($playingQuiz === null ? null : ($playingQuiz->questions[$this->activeQuestionIndex] ?? null));
        $attemptQuestionCount = $this->categorizedAttempt ? count($this->attemptQuestions) : ($playingQuiz === null ? 0 : count($playingQuiz->questions));
        $questionNavigationEnabled = (bool) ($playingQuiz?->settings['question_number_navigation'] ?? false);
        $questionNavigationAnswered = [];
        $questionNavigationAnswers = [];
        $questionNavigationDoubtful = $this->questionNavigationDoubts;
        if ($questionNavigationEnabled) {
            $savedQuestions = [];
            if ($this->categorizedAttempt && $this->activeAttemptId !== null) {
                $savedQuestions = QuizAttempt::query()->whereKey($this->activeAttemptId)->value('result_snapshot')['questions'] ?? [];
            } else {
                $savedQuestions = $this->questionNavigationState;
            }
            for ($index = 0; $index < $attemptQuestionCount; $index++) {
                $selectedAnswers = $index === $this->activeQuestionIndex
                    ? $this->currentSelectedIds()
                    : ($savedQuestions[$index]['selected_answers'] ?? []);
                $questionNavigationAnswered[$index] = $selectedAnswers !== [];
                if ($this->categorizedAttempt) {
                    $availableChoices = $this->attemptQuestions[$index]['choices'] ?? [];
                    $questionNavigationAnswers[$index] = collect($availableChoices)
                        ->filter(fn (array $choice): bool => in_array((string) $choice['id'], $selectedAnswers, true))
                        ->pluck('label')
                        ->implode(', ');
                } else {
                    $questionNavigationAnswers[$index] = implode(', ', $selectedAnswers);
                }
            }
        }
        $pendingQuiz = $this->pendingQuizId ? QuizModel::query()->findOrFail($this->pendingQuizId) : null;
        $pendingQuestionCount = $pendingQuiz ? $this->selectedQuestionCount($pendingQuiz) : 0;
        $historyQuiz = $this->showingHistory && $this->historyQuizId ? QuizModel::query()->findOrFail($this->historyQuizId) : null;
        $historyAttempts = $this->showingHistory && $historyQuiz
            ? QuizAttempt::query()->where('quiz_id', $historyQuiz->id)->where('user_id', Auth::id())->whereNull('quiz_room_id')->where('status', 'completed')->latest()->get()
            : collect();
        $historyAttempt = $this->historyAttemptId !== null
            ? QuizAttempt::query()->whereKey($this->historyAttemptId)->where('quiz_id', $this->historyQuizId)->where('user_id', Auth::id())->whereNull('quiz_room_id')->where('status', 'completed')->firstOrFail()
            : null;
        $quizLeaderboard = collect();
        $playerRank = null;
        $globalLeaderboard = collect();
        $globalPlayerRank = null;
        if ($this->showingRanking && $rankingQuiz) {
            $quizLeaderboard = DB::table('quiz_attempts')
                ->join('users', 'users.id', '=', 'quiz_attempts.user_id')
                ->where('quiz_attempts.quiz_id', $rankingQuiz->id)
                ->whereNull('quiz_attempts.quiz_room_id')
                ->where('quiz_attempts.status', 'completed')
                ->select('users.id as user_id', 'users.name')
                ->selectRaw('MAX(quiz_attempts.score) as best_score')
                ->selectRaw('MAX(quiz_attempts.total_questions) as total_questions')
                ->selectRaw('COUNT(*) as attempts')
                ->groupBy('users.id', 'users.name')
                ->orderByDesc('best_score')
                ->orderBy('users.name')
                ->get();
            $playerRank = $quizLeaderboard->search(fn ($player) => (int) $player->user_id === (int) Auth::id());
        }

        if ($this->showingGlobalRanking) {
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
                $candidate = ['user_id' => $userId, 'name' => $attempt->name, 'score' => (int) $attempt->score, 'total' => (int) $attempt->total_questions];
                $current = $bestByQuiz[$quizId][$userId] ?? null;
                if ($current === null || $candidate['score'] * $current['total'] > $current['score'] * $candidate['total']) {
                    $bestByQuiz[$quizId][$userId] = $candidate;
                }
            }

            $globalStats = [];
            foreach ($bestByQuiz as $participants) {
                $participants = array_values($participants);
                usort($participants, static fn (array $left, array $right): int => ($right['score'] * $left['total']) <=> ($left['score'] * $right['total']) ?: ($left['user_id'] <=> $right['user_id']));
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
                    $globalStats[$userId] ??= ['user_id' => $userId, 'name' => $participant['name'], 'percentile_total' => 0.0, 'rank_total' => 0, 'quiz_count' => 0];
                    $globalStats[$userId]['percentile_total'] += $percentile;
                    $globalStats[$userId]['rank_total'] += $rank;
                    $globalStats[$userId]['quiz_count']++;
                }
            }

            $globalLeaderboard = collect($globalStats)
                ->filter(fn (array $player): bool => $player['quiz_count'] >= 3)
                ->map(function (array $player): object {
                    return (object) [
                        'user_id' => $player['user_id'],
                        'name' => $player['name'],
                        'average_percentile' => $player['percentile_total'] / $player['quiz_count'],
                        'average_rank' => $player['rank_total'] / $player['quiz_count'],
                        'quiz_count' => $player['quiz_count'],
                    ];
                })
                ->sort(fn (object $left, object $right): int => ($right->average_percentile <=> $left->average_percentile)
                    ?: ($right->quiz_count <=> $left->quiz_count)
                    ?: ($left->average_rank <=> $right->average_rank)
                    ?: strcasecmp($left->name, $right->name))
                ->values();
            $globalPlayerRank = $globalLeaderboard->search(fn (object $player): bool => (int) $player->user_id === (int) Auth::id());
        }

        return view('livewire.quiz', compact('ownQuizzes', 'searchResults', 'popularQuizzes', 'allQuizzes', 'playingQuiz', 'playingQuestion', 'attemptQuestionCount', 'questionNavigationEnabled', 'questionNavigationAnswered', 'questionNavigationAnswers', 'questionNavigationDoubtful', 'pendingQuiz', 'pendingQuestionCount', 'historyQuiz', 'historyAttempts', 'historyAttempt', 'rankingQuiz', 'quizLeaderboard', 'playerRank', 'globalLeaderboard', 'globalPlayerRank', 'pendingTeamInvitationCount', 'activeTeam', 'unfinishedActiveRoomCount'));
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
