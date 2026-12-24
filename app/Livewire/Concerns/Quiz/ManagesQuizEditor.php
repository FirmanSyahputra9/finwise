<?php

namespace App\Livewire\Concerns\Quiz;

use App\Models\Quiz as QuizModel;
use App\Support\Quiz\CategorizedQuizSerializer;
use App\Support\Quiz\QuizImageStorage;
use App\Support\Quiz\QuizTextImporter;
use App\Support\Quiz\QuizTextParser;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Throwable;

trait ManagesQuizEditor
{
    public function toggleImportPanel(string $panel): void
    {
        abort_unless(in_array($panel, ['text', 'manual', 'room'], true), 404);

        $this->activeImportPanel = $this->activeImportPanel === $panel ? '' : $panel;
    }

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
            'questions' => [CategorizedQuizSerializer::blankQuestion(1)],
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
        $this->advancedCategories[$categoryIndex]['questions'][] = CategorizedQuizSerializer::blankQuestion($number);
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

    public function syncExtractedTextFromAdvancedQuiz(): void
    {
        abort_unless($this->advancedQuizImport, 403);

        if ($this->advancedCategories === []) {
            return;
        }
        $this->dispatchQuizTextToast(__('ui.quiz_updating_source_text'), 'loading', 0);

        $this->extractedText = CategorizedQuizSerializer::toText(
            $this->title,
            $this->description,
            $this->durationMinutes,
            $this->advancedSettings,
            $this->advancedCategories,
        );
        $this->dispatchQuizTextToast(__('ui.quiz_source_text_updated'), 'success');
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
                $question['choice_points'] ??= [];
                $question['points_per_choice'] ??= $question['choice_points'] !== [];
                $question['choice_selection_mode'] ??= count($question['answers'] ?? []) > 1 ? 'multiple' : 'single';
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

        $converted = CategorizedQuizSerializer::fromLegacy($this->questions, $this->durationMinutes, $this->questionNumberNavigation);
        $this->advancedQuizImport = true;
        $this->manualCategorizedQuiz = true;
        $this->advancedSettings = $converted['settings'];
        $this->advancedCategories = $converted['categories'];
    }

    public function saveQuiz(QuizImageStorage $imageStorage): void
    {
        try {
            if ($this->advancedQuizImport) {
                $this->saveAdvancedQuiz($imageStorage);
            } else {
                $this->saveStandardQuiz($imageStorage);
            }
        } catch (ValidationException $exception) {
            $message = collect($exception->errors())->flatten()->first() ?? __('ui.quiz_save_failed');
            $this->resetValidation();
            $this->dispatch('app-toast', message: $message, type: 'error');
        }
    }

    private function saveStandardQuiz(QuizImageStorage $imageStorage): void
    {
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
                'questions.*._images' => ['nullable', 'array'],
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
                '_images' => $this->questions[$index]['_images'] ?? [],
            ];
        }

        $userId = Auth::id();
        abort_if($userId === null, 403);
        $createdPaths = [];
        try {
            DB::transaction(function () use ($validated, $userId, &$normalizedQuestions, $imageStorage, &$createdPaths): void {
                $quiz = $this->editingId
                    ? QuizModel::query()->whereKey($this->editingId)->where('user_id', $userId)->firstOrFail()
                    : new QuizModel;
                $quiz->title = trim($validated['title']);
                $quiz->description = trim((string) ($validated['description'] ?? '')) ?: null;
                $quiz->duration_minutes = $validated['durationMinutes'];
                $quiz->settings = $validated['questionNumberNavigation'] ? ['question_number_navigation' => true] : null;
                $quiz->categories = null;
                $quiz->question_bank = null;
                $quiz->questions = [];
                $quiz->user_id = (int) $userId;
                $quiz->save();

                foreach ($normalizedQuestions as $index => &$question) {
                    $question['_images'] = $this->persistQuestionImages(
                        $quiz,
                        $question,
                        'questions.'.$index,
                        $imageStorage,
                        $createdPaths,
                    );
                }
                unset($question);

                $quiz->questions = $normalizedQuestions;
                $quiz->save();
            });
        } catch (Throwable $exception) {
            $imageStorage->deleteFiles($createdPaths);
            throw $exception;
        }

        $this->resetEditor();
        $this->dispatch('app-toast', message: __('ui.quiz_saved'), type: 'success');
    }

    public function deleteQuiz(int $id): void
    {
        $quiz = QuizModel::query()->whereKey($id)->where('user_id', Auth::id())->firstOrFail();
        $imagePaths = $quiz->images()->pluck('path')->all();
        $quiz->delete();
        app(QuizImageStorage::class)->deleteFiles($imagePaths);
        session()->flash('status', __('ui.quiz_deleted'));
    }

    public function resetEditor(): void
    {
        $this->reset(['title', 'description', 'durationMinutes', 'questionNumberNavigation', 'extractedText', 'questions', 'quizImageUploads', 'editingId', 'openQuestionIndex', 'pastingText', 'advancedQuizImport', 'manualCategorizedQuiz', 'advancedCategories', 'advancedSettings', 'advancedWarnings']);
        $this->resetValidation();
    }

    private function syncCategoryDurationTotal(): void
    {
        $this->durationMinutes = array_sum(array_map(
            static fn (array $category): int => is_numeric($category['duration_minutes'] ?? null) ? (int) $category['duration_minutes'] : 0,
            $this->advancedCategories,
        ));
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

    private function saveAdvancedQuiz(QuizImageStorage $imageStorage): void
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
            'advancedCategories.*.duration_minutes' => [$this->advancedSettings['custom_category_duration'] ? 'required' : 'nullable', 'integer', 'min:1', 'max:180'],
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
            'advancedCategories.*.questions.*.points_per_choice' => ['required', 'boolean'],
            'advancedCategories.*.questions.*.choice_selection_mode' => ['required', 'in:single,multiple'],
            'advancedCategories.*.questions.*.choice_points' => ['nullable', 'array'],
            'advancedCategories.*.questions.*.choice_points.*' => ['required', 'numeric', 'min:0', 'decimal:0,2'],
            'advancedCategories.*.questions.*.choice_label' => ['nullable', 'in:inherit,ABC,123,abc'],
            'advancedCategories.*.questions.*.explanation' => ['nullable', 'string', 'max:15000'],
            'advancedCategories.*.questions.*._images' => ['nullable', 'array'],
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
                $question['choice_points'] ??= [];
                if ($category['points_mode'] === 'set' && ! $question['points_per_choice'] && ($question['points'] ?? null) === null) {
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
                if (! ($category['points_mode'] === 'set' && $question['points_per_choice'])
                    && array_diff($question['answers'], array_map('strval', array_keys($question['choices']))) !== []) {
                    throw ValidationException::withMessages([
                        "advancedCategories.{$categoryIndex}.questions.{$questionIndex}.answers" => __('ui.quiz_import_answer_choice_invalid'),
                    ]);
                }
                $question['answers'] = array_values(array_unique($question['answers']));
                $question['choice_points'] ??= [];
                if ($category['points_mode'] === 'set' && $question['points_per_choice']) {
                    foreach (array_keys($question['choices']) as $choiceId) {
                        if (! isset($question['choice_points'][$choiceId])) {
                            throw ValidationException::withMessages([
                                "advancedCategories.{$categoryIndex}.questions.{$questionIndex}.choice_points.{$choiceId}" => __('ui.quiz_import_choice_points_required'),
                            ]);
                        }
                    }
                    $question['choice_points'] = array_intersect_key($question['choice_points'], $question['choices']);
                    $question['answers'] = array_values(array_filter(array_map('strval', array_keys($question['choices'])), fn (string $choiceId): bool => (float) $question['choice_points'][$choiceId] > 0));
                    if ($question['answers'] === []) {
                        throw ValidationException::withMessages([
                            "advancedCategories.{$categoryIndex}.questions.{$questionIndex}.choice_points" => __('ui.quiz_import_choice_points_correct_required'),
                        ]);
                    }
                }
                $question['explanation'] = (string) ($question['explanation'] ?? '');
                if ($category['points_mode'] === 'fixed') {
                    $question['points'] = (string) $category['points_value'];
                    $question['points_per_choice'] = false;
                    $question['choice_points'] = [];
                } else {
                    if ($question['points_per_choice']) {
                        $correctPoints = array_values(array_intersect_key($question['choice_points'], array_flip($question['answers'])));
                        if ($correctPoints === []) {
                            throw ValidationException::withMessages([
                                "advancedCategories.{$categoryIndex}.questions.{$questionIndex}.choice_points" => __('ui.quiz_import_choice_points_correct_required'),
                            ]);
                        }
                        $question['points'] = (string) ($question['choice_selection_mode'] === 'single'
                            ? max($correctPoints)
                            : array_sum($correctPoints));
                    } else {
                        $question['points'] = (string) $question['points'];
                    }
                }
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

        $createdPaths = [];
        try {
            DB::transaction(function () use ($validated, $userId, &$bank, &$flatQuestions, $categoryMetadata, $imageStorage, &$createdPaths): void {
                $quiz = $this->editingId
                    ? QuizModel::query()->whereKey($this->editingId)->where('user_id', $userId)->firstOrFail()
                    : new QuizModel;
                $quiz->title = trim($validated['title']);
                $quiz->description = trim((string) ($validated['description'] ?? '')) ?: null;
                $quiz->duration_minutes = $validated['durationMinutes'];
                $validated['advancedSettings']['categorized'] = true;
                $quiz->settings = $validated['advancedSettings'];
                $quiz->categories = $categoryMetadata;
                $quiz->questions = [];
                $quiz->user_id = (int) $userId;
                $quiz->save();

                foreach ($bank as $categoryIndex => &$category) {
                    foreach ($category['questions'] as $questionIndex => &$question) {
                        $question['_images'] = $this->persistQuestionImages(
                            $quiz,
                            $question,
                            'advancedCategories.'.$categoryIndex.'.questions.'.$questionIndex,
                            $imageStorage,
                            $createdPaths,
                        );
                    }
                    unset($question);
                }
                unset($category);

                $flatQuestions = [];
                foreach ($bank as $categoryIndex => $category) {
                    foreach ($category['questions'] as $question) {
                        $flatQuestions[] = $question + ['category' => $category['name'], 'category_index' => $categoryIndex];
                    }
                }
                $quiz->questions = $flatQuestions;
                $quiz->question_bank = $bank;
                $quiz->save();
            });
        } catch (Throwable $exception) {
            $imageStorage->deleteFiles($createdPaths);
            throw $exception;
        }

        $this->resetEditor();
        $this->dispatch('app-toast', message: __('ui.quiz_saved'), type: 'success');
    }

    /**
     * @param  array<string, mixed>  $question
     * @param  array<int, string>  $createdPaths
     * @return array<string, mixed>
     */
    private function persistQuestionImages(
        QuizModel $quiz,
        array $question,
        string $basePath,
        QuizImageStorage $imageStorage,
        array &$createdPaths,
    ): array {
        $existing = is_array($question['_images'] ?? null) ? $question['_images'] : [];
        $references = [];
        $totalTokens = 0;

        foreach (['prompt', 'explanation'] as $field) {
            $text = (string) ($question[$field] ?? '');
            $references[$field] = $this->persistImageField(
                $quiz,
                $text,
                $existing[$field] ?? [],
                $basePath.'.'.$field,
                $imageStorage,
                $createdPaths,
            );
            $totalTokens += count($references[$field]);
        }

        foreach (($question['choices'] ?? []) as $choiceId => $text) {
            $references['choices'][$choiceId] = $this->persistImageField(
                $quiz,
                (string) $text,
                $existing['choices'][$choiceId] ?? [],
                $basePath.'.choices.'.$choiceId,
                $imageStorage,
                $createdPaths,
            );
            $totalTokens += count($references['choices'][$choiceId]);
        }

        if ($totalTokens > 20) {
            throw ValidationException::withMessages([$basePath.'.prompt' => __('ui.quiz_image_limit')]);
        }

        return array_filter($references, static fn (mixed $fieldReferences): bool => $fieldReferences !== []);
    }

    /**
     * @param  array<int, string>  $existing
     * @param  array<int, string>  $createdPaths
     * @return array<int, string>
     */
    private function persistImageField(
        QuizModel $quiz,
        string $text,
        array $existing,
        string $propertyPath,
        QuizImageStorage $imageStorage,
        array &$createdPaths,
    ): array {
        preg_match_all('/@gambar/i', $text, $matches);
        $tokenCount = count($matches[0]);
        if ($tokenCount === 0) {
            return [];
        }

        $references = [];
        for ($index = 0; $index < $tokenCount; $index++) {
            $upload = data_get($this->quizImageUploads, $propertyPath.'.'.$index);
            if ($upload instanceof TemporaryUploadedFile) {
                try {
                    $references[] = $imageStorage->store($quiz, $upload, $createdPaths);
                } catch (\InvalidArgumentException) {
                    throw ValidationException::withMessages([$propertyPath => __('ui.quiz_image_invalid')]);
                }

                continue;
            }

            $existingId = $existing[$index] ?? null;
            if (is_string($existingId) && $imageStorage->belongsToQuiz($existingId, (int) $quiz->id)) {
                $references[] = $existingId;

                continue;
            }

            throw ValidationException::withMessages([$propertyPath => __('ui.quiz_image_missing')]);
        }

        return $references;
    }
}
