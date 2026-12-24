                        @foreach ($questions as $questionIndex => $question)
                            <article wire:key="quiz-question-{{ $questionIndex }}" data-quiz-copy-question data-quiz-answer-key-state
                                data-quiz-copy-snapshot="{{ base64_encode(json_encode(['prompt' => $question['prompt'], 'choices' => $question['choices'], 'answers' => $question['answers'] ?? (isset($question['answer']) ? [$question['answer']] : []), 'explanation' => $question['explanation'] ?? ''], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)) }}"
                                class="space-y-3 rounded-2xl bg-white p-4 shadow-sm">
                                <div class="flex items-center justify-between gap-2">
                                    <button type="button" wire:click="toggleQuestion({{ $questionIndex }})"
                                        aria-expanded="{{ $openQuestionIndex === $questionIndex ? 'true' : 'false' }}"
                                        class="flex min-w-0 flex-1 items-center gap-3 text-left">
                                        <span
                                            class="shrink-0 text-sm font-semibold">{{ __('ui.quiz_question_number', ['number' => $questionIndex + 1]) }}</span>
                                        <span
                                            class="min-w-0 flex-1 truncate text-sm text-dark/65">{{ filled($question['prompt']) ? $question['prompt'] : __('ui.quiz_question_placeholder') }}</span>
                                        <x-icon
                                            name="{{ $openQuestionIndex === $questionIndex ? 'chevron-up' : 'chevron-down' }}"
                                            class="size-4 shrink-0" />
                                    </button>
                                    <button type="button" wire:click="removeQuestion({{ $questionIndex }})"
                                        title="{{ __('ui.quiz_remove_question') }}"
                                        aria-label="{{ __('ui.quiz_remove_question') }}"
                                        class="grid size-9 place-items-center rounded-lg bg-red-50 text-red-700"><x-icon
                                            name="trash" class="size-4" /></button>
                                </div>
                                @if ($openQuestionIndex === $questionIndex)
                                    <textarea id="quiz-question-{{ $questionIndex }}-prompt" name="questions[{{ $questionIndex }}][prompt]"
                                        wire:model="questions.{{ $questionIndex }}.prompt" data-quiz-copy-live-prompt rows="3" maxlength="3000"
                                        placeholder="{{ __('ui.quiz_question_placeholder') }}"
                                        data-quiz-token-input data-quiz-token-suggestion-label="{{ __('ui.quiz_token_suggestion_label') }}"
                                        data-quiz-token-label="{{ __('ui.quiz_token_answer') }}" data-quiz-token-description="{{ __('ui.quiz_token_answer_description') }}"
                                        data-quiz-token-image="{{ __('ui.quiz_token_image') }}" data-quiz-token-image-description="{{ __('ui.quiz_token_image_description') }}"
                                        class="w-full rounded-xl border border-dark/15 bg-white p-3 text-sm"></textarea>
                        <div wire:ignore data-quiz-token-menu="quiz-pasted-text"></div>
                                    <div wire:ignore data-quiz-token-menu="quiz-question-{{ $questionIndex }}-prompt"></div>
                                    <div wire:ignore wire:key="quiz-image-question-{{ $questionIndex }}-prompt-{{ md5(json_encode($question['_images']['prompt'] ?? [], JSON_THROW_ON_ERROR)) }}"
                                        data-quiz-image-slots="quiz-question-{{ $questionIndex }}-prompt"
                                        data-quiz-image-property="quizImageUploads.questions.{{ $questionIndex }}.prompt"
                                        data-quiz-image-refs="{{ base64_encode(json_encode($question['_images']['prompt'] ?? [], JSON_THROW_ON_ERROR)) }}"
                                        data-quiz-image-url-template="{{ route('quiz.image.show', ['uuid' => '__IMAGE__']) }}"
                                        data-quiz-image-label="{{ __('ui.quiz_image_slot', ['number' => '__NUMBER__']) }}"
                                        data-quiz-image-pick="{{ __('ui.quiz_image_pick') }}" data-quiz-image-converting="{{ __('ui.quiz_image_uploading') }}"
                                        data-quiz-image-error="{{ __('ui.quiz_image_convert_error') }}"></div>
                                    @error("questions.$questionIndex.prompt")
                                        <p class="text-xs text-red-600">{{ $message }}</p>
                                    @enderror
                                    @foreach ($question['choices'] as $letter => $choice)
                                        <div class="flex items-start gap-2">
                                            <div class="min-w-0 flex-1">
                                            <label
                                                class="block w-full text-xs font-medium text-nav/70">{{ __('ui.quiz_option', ['letter' => $letter]) }}
                                                <input
                                                    id="quiz-question-{{ $questionIndex }}-choice-{{ $letter }}"
                                                    name="questions[{{ $questionIndex }}][choices][{{ $letter }}]"
                                                    wire:model="questions.{{ $questionIndex }}.choices.{{ $letter }}"
                                                    data-quiz-copy-live-choice="{{ $letter }}" maxlength="500"
                                                    data-quiz-token-input data-quiz-token-suggestion-label="{{ __('ui.quiz_token_suggestion_label') }}"
                                                    data-quiz-token-label="{{ __('ui.quiz_token_answer') }}" data-quiz-token-description="{{ __('ui.quiz_token_answer_description') }}"
                                                    data-quiz-token-image="{{ __('ui.quiz_token_image') }}" data-quiz-token-image-description="{{ __('ui.quiz_token_image_description') }}"
                                                    class="mt-1 w-full rounded-xl border border-dark/15 bg-white px-3 py-2 text-sm text-dark">
                                                @error("questions.$questionIndex.choices.$letter")
                                                    <span class="mt-1 block text-red-600">{{ $message }}</span>
                                                @enderror
                                            </label>
                                            <div wire:ignore data-quiz-token-menu="quiz-question-{{ $questionIndex }}-choice-{{ $letter }}"></div>
                                            <div wire:ignore wire:key="quiz-image-question-{{ $questionIndex }}-choice-{{ $letter }}-{{ md5(json_encode($question['_images']['choices'][$letter] ?? [], JSON_THROW_ON_ERROR)) }}"
                                                data-quiz-image-slots="quiz-question-{{ $questionIndex }}-choice-{{ $letter }}"
                                                data-quiz-image-property="quizImageUploads.questions.{{ $questionIndex }}.choices.{{ $letter }}"
                                                data-quiz-image-refs="{{ base64_encode(json_encode($question['_images']['choices'][$letter] ?? [], JSON_THROW_ON_ERROR)) }}"
                                                data-quiz-image-url-template="{{ route('quiz.image.show', ['uuid' => '__IMAGE__']) }}"
                                                data-quiz-image-label="{{ __('ui.quiz_image_slot', ['number' => '__NUMBER__']) }}"
                                                data-quiz-image-pick="{{ __('ui.quiz_image_pick') }}" data-quiz-image-converting="{{ __('ui.quiz_image_uploading') }}"
                                                data-quiz-image-error="{{ __('ui.quiz_image_convert_error') }}"></div>
                                            </div>
                                            @if (count($question['choices']) > 1)
                                                <button type="button"
                                                    wire:click="removeChoice({{ $questionIndex }}, '{{ $letter }}')"
                                                    title="{{ __('ui.quiz_remove_option') }} {{ $letter }}"
                                                    aria-label="{{ __('ui.quiz_remove_option') }} {{ $letter }}"
                                                    class="mb-1 grid size-9 place-items-center rounded-lg bg-red-50 text-red-700"><x-icon
                                                        name="close" class="size-4" /></button>
                                            @endif
                                        </div>
                                    @endforeach
                                    @if (count($question['choices']) < 5)
                                        <button type="button" wire:click="addChoice({{ $questionIndex }})"
                                            title="{{ __('ui.quiz_add_option') }}"
                                            aria-label="{{ __('ui.quiz_add_option') }}"
                                            class="grid size-9 place-items-center rounded-lg bg-light text-dark"><x-icon
                                                name="plus" class="size-4" /></button>
                                    @endif
                                    <fieldset class="space-y-2">
                                        <legend class="text-sm font-medium">{{ __('ui.quiz_correct_answer') }}
                                        </legend>
                                        <p class="text-xs text-dark/60">{{ __('ui.quiz_multiple_answer_hint') }}</p>
                                        @foreach (array_keys($question['choices']) as $letter)
                                            <label class="flex items-center gap-2 text-sm"><input
                                                    id="quiz-question-{{ $questionIndex }}-answer-{{ $letter }}"
                                                    name="questions[{{ $questionIndex }}][answers][]"
                                                    type="checkbox"
                                                    wire:model="questions.{{ $questionIndex }}.answers"
                                                    data-quiz-copy-live-answer value="{{ $letter }}"
                                                    class="accent-emerald-600">{{ __('ui.quiz_option', ['letter' => $letter]) }}</label>
                                        @endforeach
                                        @error("questions.$questionIndex.answers")
                                            <span class="block text-sm text-red-600">{{ $message }}</span>
                                        @enderror
                                        @error("questions.$questionIndex.answers.*")
                                            <span class="block text-sm text-red-600">{{ $message }}</span>
                                        @enderror
                                    </fieldset>
                                    <label class="block text-sm font-medium">{{ __('ui.quiz_explanation') }}
                                        <textarea id="quiz-question-{{ $questionIndex }}-explanation" name="questions[{{ $questionIndex }}][explanation]"
                                            wire:model="questions.{{ $questionIndex }}.explanation" data-quiz-copy-live-explanation rows="3"
                                            maxlength="2000" placeholder="{{ __('ui.quiz_explanation_placeholder') }}"
                                            data-quiz-token-input data-quiz-token-suggestion-label="{{ __('ui.quiz_token_suggestion_label') }}"
                                            data-quiz-token-label="{{ __('ui.quiz_token_answer') }}"
                                            data-quiz-token-description="{{ __('ui.quiz_token_answer_description') }}"
                                            data-quiz-token-image="{{ __('ui.quiz_token_image') }}" data-quiz-token-image-description="{{ __('ui.quiz_token_image_description') }}"
                                            class="mt-1 w-full rounded-xl border border-dark/15 bg-white p-3 text-sm"></textarea>
                                        @error("questions.$questionIndex.explanation")
                                            <span class="mt-1 block text-red-600">{{ $message }}</span>
                                        @enderror
                                    </label>
                                    <div wire:ignore data-quiz-token-menu="quiz-question-{{ $questionIndex }}-explanation"></div>
                                    <div wire:ignore wire:key="quiz-image-question-{{ $questionIndex }}-explanation-{{ md5(json_encode($question['_images']['explanation'] ?? [], JSON_THROW_ON_ERROR)) }}"
                                        data-quiz-image-slots="quiz-question-{{ $questionIndex }}-explanation"
                                        data-quiz-image-property="quizImageUploads.questions.{{ $questionIndex }}.explanation"
                                        data-quiz-image-refs="{{ base64_encode(json_encode($question['_images']['explanation'] ?? [], JSON_THROW_ON_ERROR)) }}"
                                        data-quiz-image-url-template="{{ route('quiz.image.show', ['uuid' => '__IMAGE__']) }}"
                                        data-quiz-image-label="{{ __('ui.quiz_image_slot', ['number' => '__NUMBER__']) }}"
                                        data-quiz-image-pick="{{ __('ui.quiz_image_pick') }}" data-quiz-image-converting="{{ __('ui.quiz_image_uploading') }}"
                                        data-quiz-image-error="{{ __('ui.quiz_image_convert_error') }}"></div>
                                    @if ($question['explanation'] !== '')
                                        <div class="mt-3 rounded-xl border border-dark/10 bg-light/60 p-3">
                                            <p class="text-xs font-semibold text-dark/70">{{ __('ui.quiz_explanation_preview') }}</p>
                                            <p class="mt-1 whitespace-pre-wrap break-words text-sm leading-relaxed">{{ \App\Support\Quiz\QuizExplanationPreview::legacyHtml($question) }}</p>
                                        </div>
                                    @endif
                                @endif
                            </article>
                        @endforeach
