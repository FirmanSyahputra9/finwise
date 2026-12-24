                    @if ($categorizedAttempt)
                        <p class="-mt-2 text-xs font-medium text-dark/60">{{ $playingQuestion['category'] }}</p>
                    @endif
                    @php($playingImages = $categorizedAttempt ? ($playingQuestion['images'] ?? []) : ($playingQuestion['_images'] ?? []))
                    <h2 class="whitespace-pre-wrap break-words text-lg font-semibold">{{ \App\Support\Quiz\QuizTextFormatter::render((string) $playingQuestion['prompt'], null, $playingImages['prompt'] ?? []) }}</h2>
                    @php($correctAnswers = $categorizedAttempt ? $revealedCorrectAnswers : $playingQuestion['answers'] ?? (isset($playingQuestion['answer']) ? [$playingQuestion['answer']] : []))
                    @php($revealedLabels = $categorizedAttempt ? collect($revealedCorrectAnswers)->map(fn ($id) => collect($playingQuestion['choices'])->firstWhere('id', (string) $id)['label'] ?? null)->filter()->values()->all() : array_values(array_map('strval', $correctAnswers)))
                    @php($displayExplanation = (string) ($categorizedAttempt ? $revealedExplanation : $playingQuestion['explanation'] ?? ''))
                    <div class="space-y-2">
                        @if ($categorizedAttempt)
                            @foreach ($playingQuestion['choices'] as $choice)
                                @php($isCorrectOption = in_array($choice['id'], $revealedCorrectAnswers, true))
                                @php($isSelectedOption = $playingQuestion['multiple'] ? in_array($choice['id'], $selectedAnswers, true) : $selectedAnswer === $choice['id'])
                                <label wire:key="quiz-attempt-{{ $activeAttemptId }}-question-{{ $activeQuestionIndex }}-choice-{{ $choice['id'] }}"
                                    class="flex cursor-pointer items-start gap-3 rounded-xl border border-dark/10 p-3 {{ $answerChecked && $isCorrectOption ? 'quiz-choice-correct' : '' }} {{ $answerChecked && $isSelectedOption && !$isCorrectOption ? 'quiz-choice-incorrect' : '' }}">
                                    @if ($playingQuestion['multiple'])
                                        <input name="categorized_answers[]" type="checkbox"
                                            wire:model="selectedAnswers" value="{{ $choice['id'] }}"
                                            @disabled($answerChecked) class="mt-1 accent-emerald-600">
                                    @else
                                        <input name="categorized_answer" type="radio"
                                            wire:model.live="selectedAnswer" value="{{ $choice['id'] }}"
                                            @disabled($answerChecked) class="mt-1 accent-emerald-600">
                                    @endif
                                    <span><strong>{{ $choice['label'] }}.</strong> <span
                                            class="whitespace-pre-wrap">{{ \App\Support\Quiz\QuizTextFormatter::render((string) $choice['text'], null, $playingImages['choices'][$choice['id']] ?? []) }}</span></span>
                                    @if ($answerChecked && $isCorrectOption)
                                        <span data-answer-feedback="correct"
                                            class="ml-auto grid size-6 shrink-0 place-items-center rounded-full bg-emerald-100 text-emerald-700"
                                            aria-label="{{ __('ui.quiz_correct') }}"><x-icon name="check"
                                                class="size-4" /></span>
                                    @elseif ($answerChecked && $isSelectedOption)
                                        <span data-answer-feedback="incorrect"
                                            class="ml-auto grid size-6 shrink-0 place-items-center rounded-full bg-red-100 text-red-700"
                                            aria-label="{{ __('ui.quiz_wrong') }}"><x-icon name="close"
                                                class="size-4" /></span>
                                    @endif
                                </label>
                            @endforeach
                        @else
                            @foreach ($playingQuestion['choices'] as $letter => $choice)
                                @php($isCorrectOption = in_array($letter, $correctAnswers, true))
                                @php($isSelectedOption = count($correctAnswers) > 1 ? in_array($letter, $selectedAnswers, true) : $selectedAnswer === $letter)
                                <label wire:key="quiz-attempt-{{ $activeAttemptId }}-question-{{ $activeQuestionIndex }}-choice-{{ $letter }}"
                                    class="flex cursor-pointer items-start gap-3 rounded-xl border border-dark/10 p-3 {{ $answerChecked && $isCorrectOption ? 'quiz-choice-correct' : '' }} {{ $answerChecked && $isSelectedOption && !$isCorrectOption ? 'quiz-choice-incorrect' : '' }}">
                                    @if (count($correctAnswers) > 1)
                                        <input name="selected_answers[]" type="checkbox"
                                            wire:model="selectedAnswers" value="{{ $letter }}"
                                            @disabled($answerChecked) class="mt-1 accent-emerald-600">
                                    @else
                                        <input name="selected_answer" type="radio" wire:model.live="selectedAnswer"
                                            value="{{ $letter }}" @disabled($answerChecked)
                                            class="mt-1 accent-emerald-600">
                                    @endif
                                    <span><strong>{{ $letter }}.</strong> {{ $choice }}</span>
                                    @if ($answerChecked && $isCorrectOption)
                                        <span data-answer-feedback="correct"
                                            class="ml-auto grid size-6 shrink-0 place-items-center rounded-full bg-emerald-100 text-emerald-700"
                                            aria-label="{{ __('ui.quiz_correct') }}"><x-icon name="check"
                                                class="size-4" /></span>
                                    @elseif ($answerChecked && $isSelectedOption)
                                        <span data-answer-feedback="incorrect"
                                            class="ml-auto grid size-6 shrink-0 place-items-center rounded-full bg-red-100 text-red-700"
                                            aria-label="{{ __('ui.quiz_wrong') }}"><x-icon name="close"
                                                class="size-4" /></span>
                                    @endif
                                </label>
                            @endforeach
                        @endif
                    </div>
                    @if ($answerChecked)
                        @php($timedCategoryActionLabel = $categoryHasNext ? __('ui.quiz_next_category') : __('ui.quiz_finish_timed_quiz'))
                        @php($nextActionLabel = $activeQuestionIndex + 1 === $attemptQuestionCount ? __('ui.quiz_show_result') : __('ui.quiz_next'))
                        <div class="flex items-center gap-2">
                            @if ($questionNavigationEnabled)
                                @php($currentQuestionDoubtful = $questionNavigationDoubtful[$activeQuestionIndex] ?? false)
                                <button type="button" wire:click="toggleQuestionDoubt({{ $activeQuestionIndex }})"
                                    aria-label="{{ $currentQuestionDoubtful ? __('ui.quiz_unmark_question_doubtful', ['number' => $activeQuestionIndex + 1]) : __('ui.quiz_mark_question_doubtful', ['number' => $activeQuestionIndex + 1]) }}"
                                    title="{{ $currentQuestionDoubtful ? __('ui.quiz_unmark_question_doubtful', ['number' => $activeQuestionIndex + 1]) : __('ui.quiz_mark_question_doubtful', ['number' => $activeQuestionIndex + 1]) }}"
                                    aria-pressed="{{ $currentQuestionDoubtful ? 'true' : 'false' }}"
                                    class="grid size-12 shrink-0 place-items-center rounded-xl transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-nav {{ $currentQuestionDoubtful ? 'bg-amber-100 text-amber-900' : 'bg-light text-dark hover:bg-dark/10' }}"><x-icon
                                        name="help" class="size-5" /></button>
                            @endif
                            @if ($categoryDurationMode && $categoryLastQuestion)
                                <button type="button" x-on:click="categoryTransitionOpen = true"
                                    class="btn h-12 {{ $questionNavigationEnabled ? 'flex-1' : 'w-full' }} px-5 py-3 text-base">{{ $timedCategoryActionLabel }}</button>
                            @elseif ($activeQuestionIndex + 1 === $attemptQuestionCount)
                                <button type="button" wire:click="nextQuestion"
                                    class="btn h-12 {{ $questionNavigationEnabled ? 'flex-1' : 'w-full' }} px-8 py-3 text-base">{{ $nextActionLabel }}</button>
                            @else
                                <button type="button" wire:click="nextQuestion"
                                    aria-label="{{ $nextActionLabel }}" title="{{ $nextActionLabel }}"
                                    class="btn ml-auto grid size-12 shrink-0 place-items-center"><x-icon
                                        name="arrow-right" class="size-5" /></button>
                            @endif
                        </div>
                    @elseif ($categorizedAttempt && !($attemptSettings['immediate_correction'] ?? false))
                        <div class="grid grid-cols-[1fr_auto_1fr] items-center gap-2">
                            @if ($activeQuestionIndex > 0 && (!$categoryDurationMode || (int) ($attemptQuestions[$activeQuestionIndex - 1]['category_index'] ?? -1) === $this->activeCategoryIndex()))
                                <button type="button" wire:click="previousQuestion"
                                    aria-label="{{ __('ui.quiz_previous') }}" title="{{ __('ui.quiz_previous') }}"
                                    class="user-text-color-control btn-soft grid size-12 shrink-0 place-items-center"><x-icon
                                        name="back" class="size-5" /></button>
                            @endif
                            @if ($questionNavigationEnabled)
                                @php($currentQuestionDoubtful = $questionNavigationDoubtful[$activeQuestionIndex] ?? false)
                                <button type="button" wire:click="toggleQuestionDoubt({{ $activeQuestionIndex }})"
                                    aria-label="{{ $currentQuestionDoubtful ? __('ui.quiz_unmark_question_doubtful', ['number' => $activeQuestionIndex + 1]) : __('ui.quiz_mark_question_doubtful', ['number' => $activeQuestionIndex + 1]) }}"
                                    title="{{ $currentQuestionDoubtful ? __('ui.quiz_unmark_question_doubtful', ['number' => $activeQuestionIndex + 1]) : __('ui.quiz_mark_question_doubtful', ['number' => $activeQuestionIndex + 1]) }}"
                                    aria-pressed="{{ $currentQuestionDoubtful ? 'true' : 'false' }}"
                                    class="col-start-2 row-start-1 grid size-12 shrink-0 place-items-center justify-self-center rounded-xl transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-nav {{ $currentQuestionDoubtful ? 'bg-amber-100 text-amber-900' : 'bg-light text-dark hover:bg-dark/10' }}"><x-icon
                                        name="help" class="size-5" /></button>
                            @endif
                            @if ($categoryDurationMode && $categoryLastQuestion)
                                @php($timedCategoryActionLabel = $categoryHasNext ? __('ui.quiz_next_category') : __('ui.quiz_finish_timed_quiz'))
                                <button type="button" x-on:click="categoryTransitionOpen = true"
                                    class="btn col-start-3 min-h-12 justify-self-end px-4 text-sm">{{ $timedCategoryActionLabel }}</button>
                            @elseif ($activeQuestionIndex + 1 === $attemptQuestionCount)
                                <button type="button" wire:click="nextQuestion"
                                    class="btn col-start-3 min-h-12 justify-self-end px-4 text-sm">{{ __('ui.quiz_submit_answers') }}</button>
                            @else
                                <button type="button" wire:click="nextQuestion"
                                    aria-label="{{ __('ui.quiz_next') }}" title="{{ __('ui.quiz_next') }}"
                                    class="btn col-start-3 grid size-12 shrink-0 place-items-center justify-self-end"><x-icon
                                        name="arrow-right" class="size-5" /></button>
                            @endif
                        </div>
                    @else
                        @error('selectedAnswer')
                            <p class="text-sm text-red-600">{{ $message }}</p>
                        @enderror
                        <div class="flex items-center gap-2">
                            @if ($questionNavigationEnabled)
                                @php($currentQuestionDoubtful = $questionNavigationDoubtful[$activeQuestionIndex] ?? false)
                                <button type="button" wire:click="toggleQuestionDoubt({{ $activeQuestionIndex }})"
                                    aria-label="{{ $currentQuestionDoubtful ? __('ui.quiz_unmark_question_doubtful', ['number' => $activeQuestionIndex + 1]) : __('ui.quiz_mark_question_doubtful', ['number' => $activeQuestionIndex + 1]) }}"
                                    title="{{ $currentQuestionDoubtful ? __('ui.quiz_unmark_question_doubtful', ['number' => $activeQuestionIndex + 1]) : __('ui.quiz_mark_question_doubtful', ['number' => $activeQuestionIndex + 1]) }}"
                                    aria-pressed="{{ $currentQuestionDoubtful ? 'true' : 'false' }}"
                                    class="grid size-12 shrink-0 place-items-center rounded-xl transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-nav {{ $currentQuestionDoubtful ? 'bg-amber-100 text-amber-900' : 'bg-light text-dark hover:bg-dark/10' }}"><x-icon
                                        name="help" class="size-5" /></button>
                            @endif
                            <button type="button" wire:click="submitAnswer"
                                class="btn h-12 {{ $questionNavigationEnabled ? 'flex-1' : 'w-full' }} px-8 py-3 text-base">{{ __('ui.quiz_check') }}</button>
                        </div>
                    @endif
                    @if ($answerChecked && (!$categorizedAttempt || ($attemptSettings['immediate_correction'] ?? false)))
                        <p role="status"
                            class="text-sm font-medium {{ $lastAnswerCorrect ? 'text-emerald-700' : 'text-red-600' }}">
                            {{ $lastAnswerCorrect ? __('ui.quiz_correct') : __('ui.quiz_wrong') }}
                        </p>
                        @if ($categorizedAttempt)
                            <p class="rounded-xl bg-light/70 p-3 text-sm">
                                <strong>{{ __('ui.quiz_correct_answer') }}:</strong>
                                {{ implode(', ', $revealedLabels) }}
                            </p>
                            <p class="text-sm font-semibold">{{ __('ui.quiz_points_earned') }}:
                                {{ number_format($lastAnswerPointsHundredths / 100, 2) }} /
                                {{ $playingQuestion['points'] }}</p>
                        @else
                            <p class="rounded-xl bg-light/70 p-3 text-sm">
                                <strong>{{ __('ui.quiz_answer_key') }}:</strong>
                                {{ implode(', ', $correctAnswers) }}
                            </p>
                        @endif
                        @if (trim($displayExplanation) !== '')
                            <div class="rounded-xl bg-blue-50 p-3 text-sm text-blue-950">
                                <h3 class="font-semibold">{{ __('ui.quiz_explanation') }}</h3>
                                <p class="mt-1 whitespace-pre-wrap">{{ \App\Support\Quiz\QuizTextFormatter::render(str_ireplace('@jawaban', implode(', ', $revealedLabels), $displayExplanation), null, $playingImages['explanation'] ?? []) }}</p>
                            </div>
                        @endif
                    @endif
