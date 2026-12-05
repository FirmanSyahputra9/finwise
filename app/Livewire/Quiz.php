<?php

namespace App\Livewire;

use App\Models\Quiz as QuizModel;
use App\Models\QuizAttempt;
use App\Models\QuizTeam;
use App\Support\QuizPdfImporter;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Quiz extends Component
{
    use WithPagination;

    public string $title = '';

    public string $description = '';

    public int $durationMinutes = 30;

    public string $quizSearch = '';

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

    #[Locked]
    public ?string $pdfUploadId = null;

    #[Locked]
    public int $pdfPageCount = 0;

    /** @var array<int, int|string> */
    public array $selectedPdfPages = [];

    public string $pdfPageRange = '';

    /** @var array<int, array{prompt: string, choices: array<string, string>, answers: array<int, string>, explanation?: string}> */
    public array $questions = [];

    #[Locked]
    public ?int $editingId = null;

    #[Locked]
    public ?int $openQuestionIndex = null;

    #[Locked]
    public ?int $activeQuizId = null;

    #[Locked]
    public ?int $pendingQuizId = null;

    #[Locked]
    public int $activeQuestionIndex = 0;

    #[Locked]
    public int $score = 0;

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
    public bool $showingGlobalRanking = false;

    public string $selectedAnswer = '';

    /** @var array<int, string> */
    public array $selectedAnswers = [];

    #[Locked]
    public bool $lastAnswerCorrect = false;

    public function mount(): void
    {
        $draft = session()->get('quizPdfDraft');
        if (! is_array($draft)) {
            $draft = $this->findRecoverablePdfDraft();
        }

        if (! is_array($draft)) {
            return;
        }

        $this->title = is_string($draft['title'] ?? null) ? $draft['title'] : '';
        $this->pdfUploadId = is_string($draft['upload_id'] ?? null) ? $draft['upload_id'] : null;
        $this->pdfPageCount = is_int($draft['page_count'] ?? null) ? $draft['page_count'] : 0;

        $previewState = $this->pdfUploadId ? session()->get('quiz-pdf-preview:'.$this->pdfUploadId) : null;
        $directory = $this->pdfUploadId ? 'quiz-imports/'.Auth::id().'/'.$this->pdfUploadId : '';
        if (! is_array($previewState) || ($previewState['page_count'] ?? null) !== $this->pdfPageCount || ! Storage::disk('local')->exists($directory.'/upload.pdf')) {
            session()->forget('quizPdfDraft');
            $this->pdfUploadId = null;
            $this->pdfPageCount = 0;

            return;
        }

        if ($this->pdfPageCount > 0) {
            $this->selectedPdfPages = range(1, min($this->pdfPageCount, QuizPdfImporter::MAX_SELECTED_PAGES));
        }
    }

    public function processSelectedPages(QuizPdfImporter $importer): void
    {
        abort_unless($this->pdfUploadId && $this->pdfPageCount > 0, 403);

        $validated = $this->validate([
            'selectedPdfPages' => ['required', 'array', 'min:1', 'max:'.QuizPdfImporter::MAX_SELECTED_PAGES],
            'selectedPdfPages.*' => ['required', 'integer', 'distinct', 'min:1', 'max:'.$this->pdfPageCount],
        ], [
            'selectedPdfPages.required' => __('ui.quiz_page_selection_required'),
            'selectedPdfPages.min' => __('ui.quiz_page_selection_required'),
            'selectedPdfPages.max' => __('ui.quiz_page_selection_limit'),
            'selectedPdfPages.*.max' => __('ui.quiz_page_selection_invalid'),
        ]);

        $uploadId = $this->pdfUploadId;
        $userId = Auth::id();
        abort_if($userId === null, 403);
        $directory = 'quiz-imports/'.$userId.'/'.$uploadId;
        $path = Storage::disk('local')->path($directory.'/upload.pdf');

        try {
            $previewState = session()->get('quiz-pdf-preview:'.$uploadId);
            if (! is_array($previewState) || ($previewState['page_count'] ?? null) !== $this->pdfPageCount || ! is_file($path)) {
                throw new \RuntimeException('expired');
            }

            $pages = array_map('intval', $validated['selectedPdfPages']);
            sort($pages, SORT_NUMERIC);
            $this->extractedText = $importer->extractPages($path, $pages);
            $this->questions = $importer->parseQuestions($this->extractedText);
            $this->openQuestionIndex = $this->questions === [] ? null : 0;
            $this->pastingText = false;
            $this->resetValidation();

            if ($this->questions === []) {
                $this->addError('extractedText', __('ui.quiz_no_questions_found'));
            }
        } catch (\RuntimeException $exception) {
            $message = match ($exception->getMessage()) {
                'no_text' => __('ui.quiz_pdf_no_text'),
                'expired' => __('ui.quiz_pdf_upload_expired'),
                'page_limit', 'selection_limit' => __('ui.quiz_page_selection_limit'),
                'invalid_page' => __('ui.quiz_page_selection_invalid'),
                default => __('ui.quiz_pdf_failed'),
            };
            $this->addError('selectedPdfPages', $message);
            $this->questions = [['prompt' => '', 'choices' => ['A' => '', 'B' => '', 'C' => '', 'D' => ''], 'answers' => [], 'explanation' => '']];
        } finally {
            Storage::disk('local')->deleteDirectory($directory);
            session()->forget('quiz-pdf-preview:'.$uploadId);
            session()->forget('quizPdfDraft');
            $this->pdfUploadId = null;
            $this->pdfPageCount = 0;
            $this->selectedPdfPages = [];
        }
    }

    public function toggleImportPanel(string $panel): void
    {
        abort_unless(in_array($panel, ['pdf', 'text', 'manual'], true), 404);
        $this->activeImportPanel = $this->activeImportPanel === $panel ? '' : $panel;
    }

    public function applyPdfPageRange(): void
    {
        abort_unless($this->pdfUploadId && $this->pdfPageCount > 0, 403);

        $this->syncPdfPageRange(true);
    }

    public function updatedPdfPageRange(): void
    {
        if (trim($this->pdfPageRange) === '') {
            $this->selectedPdfPages = [];

            return;
        }

        $this->syncPdfPageRange();
    }

    private function syncPdfPageRange(bool $showErrors = false): void
    {
        $range = trim($this->pdfPageRange);
        $invalid = function () use ($showErrors): void {
            if ($showErrors) {
                $this->addError('pdfPageRange', __('ui.quiz_page_range_invalid'));
            }
        };

        if ($range === '') {
            $invalid();

            return;
        }

        $pages = [];
        foreach (explode(',', $range) as $part) {
            $part = trim($part);
            if (preg_match('/^(\d+)(?:\s*-\s*(\d+))?$/', $part, $matches) !== 1) {
                $invalid();

                return;
            }

            $start = (int) $matches[1];
            $end = isset($matches[2]) ? (int) $matches[2] : $start;
            if ($start < 1 || $end < $start || $end > $this->pdfPageCount || $end - $start + 1 > QuizPdfImporter::MAX_SELECTED_PAGES) {
                $invalid();

                return;
            }

            for ($page = $start; $page <= $end; $page++) {
                $pages[$page] = $page;
                if (count($pages) > QuizPdfImporter::MAX_SELECTED_PAGES) {
                    if ($showErrors) {
                        $this->addError('pdfPageRange', __('ui.quiz_page_selection_limit'));
                    }

                    return;
                }
            }
        }

        $this->selectedPdfPages = array_values($pages);
        sort($this->selectedPdfPages, SORT_NUMERIC);
        $this->resetValidation('pdfPageRange');
        $this->resetValidation('selectedPdfPages');
    }

    /** @return array{upload_id: string, page_count: int, title: string}|null */
    private function findRecoverablePdfDraft(): ?array
    {
        $userId = Auth::id();
        if ($userId === null) {
            return null;
        }

        $disk = Storage::disk('local');
        $expiredBefore = now()->subHours(2)->timestamp;
        $latestDraft = null;
        $latestModified = 0;

        foreach (session()->all() as $key => $previewState) {
            if (! is_string($key) || preg_match('/^quiz-pdf-preview:([0-9a-f-]{36})$/i', $key, $matches) !== 1 || ! is_array($previewState) || ! is_int($previewState['page_count'] ?? null)) {
                continue;
            }

            $path = $disk->path('quiz-imports/'.$userId.'/'.$matches[1].'/upload.pdf');
            if (! is_file($path) || ! is_readable($path)) {
                continue;
            }

            $modified = filemtime($path);
            if (! is_int($modified) || $modified < $expiredBefore || $modified <= $latestModified) {
                continue;
            }

            $latestModified = $modified;
            $latestDraft = [
                'upload_id' => $matches[1],
                'page_count' => $previewState['page_count'],
                'title' => '',
            ];
        }

        if ($latestDraft !== null) {
            session()->put('quizPdfDraft', $latestDraft);
        }

        return $latestDraft;
    }

    public function parseExtractedText(QuizPdfImporter $importer): void
    {
        $this->validate([
            'extractedText' => ['required', 'string', 'max:150000'],
        ], [
            'extractedText.required' => __('ui.quiz_text_required'),
            'extractedText.max' => __('ui.quiz_text_limit'),
        ]);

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
        $this->openQuestionIndex = $this->questions === [] ? null : 0;

        if ($this->questions === []) {
            $this->addError('extractedText', __('ui.quiz_no_questions_found'));

            return;
        }

        $this->pastingText = false;
        $this->resetValidation('extractedText');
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

    public function saveQuiz(): void
    {
        try {
            $validated = $this->validate([
                'title' => ['required', 'string', 'max:120'],
                'description' => ['nullable', 'string', 'max:1000'],
                'durationMinutes' => ['required', 'integer', 'min:1', 'max:180'],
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
        $this->pendingQuizId = null;
        $this->activeQuizId = $id;
        $this->showingRanking = true;
        $this->quizFinished = false;
    }

    public function showGlobalRanking(): void
    {
        $this->pendingQuizId = null;
        $this->showingGlobalRanking = true;
        $this->activeQuizId = null;
    }

    public function startQuiz(int $id): void
    {
        QuizModel::query()->findOrFail($id);
        abort_if(Auth::id() === null || $this->activeQuizId !== null, 403);
        $this->pendingQuizId = $id;
        $this->showingRanking = false;
        $this->showingGlobalRanking = false;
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
        DB::table('quiz_participants')->insertOrIgnore([
            'quiz_id' => $quiz->id,
            'user_id' => $userId,
            'created_at' => now(),
        ]);
        $this->activeQuizId = $quiz->id;
        $this->activeQuestionIndex = 0;
        $this->score = 0;
        $this->answerChecked = false;
        $this->quizFinished = false;
        $this->showingRanking = false;
        $this->selectedAnswer = '';
        $this->selectedAnswers = [];
        $this->lastAnswerCorrect = false;
        $this->quizStartedAt = now()->timestamp;
        $this->quizDurationMinutes = $quiz->duration_minutes;
        $this->quizElapsedSeconds = null;
        $this->pendingQuizId = null;
    }

    public function expireQuiz(): void
    {
        abort_unless($this->activeQuizId && ! $this->quizFinished && ! $this->showingRanking, 403);

        $quiz = QuizModel::query()->findOrFail($this->activeQuizId);
        abort_unless($this->quizStartedAt !== null, 403);
        abort_unless($this->quizDurationMinutes !== null && now()->timestamp >= $this->quizStartedAt + ($this->quizDurationMinutes * 60), 403);

        $this->saveAttempt($quiz);
        $this->captureQuizElapsedSeconds();
        $this->quizFinished = true;
        $this->answerChecked = false;
    }

    public function submitAnswer(): void
    {
        abort_unless($this->activeQuizId && ! $this->answerChecked && ! $this->quizFinished, 403);

        $quiz = QuizModel::query()->findOrFail($this->activeQuizId);
        if ($this->quizHasExpired()) {
            $this->expireQuiz();

            return;
        }
        $question = $quiz->questions[$this->activeQuestionIndex] ?? abort(404);
        $selected = array_values(array_unique($this->selectedAnswers));
        if ($selected === [] && $this->selectedAnswer !== '') {
            $selected = [$this->selectedAnswer];
        }
        if ($selected === []) {
            $this->addError('selectedAnswer', __('ui.quiz_answer_required'));

            return;
        }
        abort_unless(array_diff($selected, array_keys($question['choices'])) === [], 422);
        $this->resetValidation('selectedAnswer');

        $correctAnswers = $question['answers'] ?? (isset($question['answer']) ? [$question['answer']] : []);
        sort($selected);
        sort($correctAnswers);
        $this->lastAnswerCorrect = $selected === $correctAnswers;
        if ($this->lastAnswerCorrect) {
            $this->score++;
        }

        $this->answerChecked = true;
    }

    public function nextQuestion(): void
    {
        abort_unless($this->activeQuizId && $this->answerChecked && ! $this->quizFinished, 403);

        $quiz = QuizModel::query()->findOrFail($this->activeQuizId);
        if ($this->quizHasExpired()) {
            $this->expireQuiz();

            return;
        }
        if ($this->activeQuestionIndex + 1 >= count($quiz->questions)) {
            $this->saveAttempt($quiz);
            $this->captureQuizElapsedSeconds();
            $this->quizFinished = true;

            return;
        }

        $this->activeQuestionIndex++;
        $this->answerChecked = false;
        $this->selectedAnswer = '';
        $this->selectedAnswers = [];
    }

    public function backToLibrary(): void
    {
        $this->pendingQuizId = null;
        $this->showingGlobalRanking = false;
        $this->activeQuizId = null;
        $this->quizStartedAt = null;
        $this->quizDurationMinutes = null;
        $this->quizElapsedSeconds = null;
        $this->activeQuestionIndex = 0;
        $this->score = 0;
        $this->answerChecked = false;
        $this->quizFinished = false;
        $this->showingRanking = false;
        $this->selectedAnswer = '';
        $this->selectedAnswers = [];
    }

    public function resetEditor(): void
    {
        $this->discardPdfDraft();
        $this->reset(['title', 'description', 'durationMinutes', 'extractedText', 'questions', 'editingId', 'openQuestionIndex', 'pastingText']);
        $this->resetValidation();
    }

    private function discardPdfDraft(): void
    {
        session()->forget('quizPdfDraft');

        if ($this->pdfUploadId) {
            $directory = 'quiz-imports/'.Auth::id().'/'.$this->pdfUploadId;
            Storage::disk('local')->deleteDirectory($directory);
            session()->forget('quiz-pdf-preview:'.$this->pdfUploadId);
        }

        $this->pdfUploadId = null;
        $this->pdfPageCount = 0;
        $this->selectedPdfPages = [];
    }

    private function quizHasExpired(): bool
    {
        return $this->quizStartedAt !== null
            && $this->quizDurationMinutes !== null
            && now()->timestamp >= $this->quizStartedAt + ($this->quizDurationMinutes * 60);
    }

    private function captureQuizElapsedSeconds(): void
    {
        if ($this->quizStartedAt === null) {
            $this->quizElapsedSeconds = 0;

            return;
        }

        $elapsedSeconds = max(0, now()->timestamp - $this->quizStartedAt);
        if ($this->quizDurationMinutes !== null) {
            $elapsedSeconds = min($elapsedSeconds, $this->quizDurationMinutes * 60);
        }

        $this->quizElapsedSeconds = $elapsedSeconds;
    }

    private function saveAttempt(QuizModel $quiz): void
    {
        $userId = Auth::id();
        abort_if($userId === null, 403);
        QuizAttempt::query()->create([
            'quiz_id' => $quiz->id,
            'user_id' => $userId,
            'score' => $this->score,
            'total_questions' => count($quiz->questions),
        ]);
    }

    public function render(): View
    {
        $userId = (int) Auth::id();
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
        $playingQuestion = $playingQuiz?->questions[$this->activeQuestionIndex] ?? null;
        $pendingQuiz = $this->pendingQuizId ? QuizModel::query()->findOrFail($this->pendingQuizId) : null;
        $quizLeaderboard = collect();
        $playerRank = null;
        $globalLeaderboard = collect();
        $globalPlayerRank = null;
        if ($this->showingRanking && $playingQuiz) {
            $quizLeaderboard = DB::table('quiz_attempts')
                ->join('users', 'users.id', '=', 'quiz_attempts.user_id')
                ->where('quiz_attempts.quiz_id', $playingQuiz->id)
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

        return view('livewire.quiz', compact('ownQuizzes', 'searchResults', 'popularQuizzes', 'allQuizzes', 'playingQuiz', 'playingQuestion', 'pendingQuiz', 'quizLeaderboard', 'playerRank', 'globalLeaderboard', 'globalPlayerRank', 'pendingTeamInvitationCount', 'activeTeam'));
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
