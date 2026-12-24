                                            <div wire:key="quiz-import-category-{{ $categoryIndex }}-question-{{ $questionIndex }}" data-quiz-answer-key-state
                                                class="border-t border-dark/10 pt-3">
                                                <div class="flex items-center gap-2">
                                                    <button type="button"
                                                        x-on:click="openQuestion = openQuestion === '{{ $categoryIndex }}:{{ $questionIndex }}' ? null : '{{ $categoryIndex }}:{{ $questionIndex }}'"
                                                        x-bind:aria-expanded="openQuestion === '{{ $categoryIndex }}:{{ $questionIndex }}'"
                                                        class="flex min-w-0 flex-1 items-center gap-2 text-left font-semibold">
                                                        <x-icon name="chevron-down"
                                                            class="size-4 shrink-0 transition-transform"
                                                            x-bind:class="openQuestion === '{{ $categoryIndex }}:{{ $questionIndex }}'
                                                                ?
                                                                'rotate-180' : ''" />
                                                        <span
                                                            class="shrink-0">{{ __('ui.quiz_question_number', ['number' => $questionIndex + 1]) }}</span>
                                                        <span
                                                            class="truncate font-normal text-dark/60">{{ \Illuminate\Support\Str::limit($question['prompt'], 72) }}</span>
                                                    </button>
                                                    <div class="relative shrink-0">
                                                        <button type="button"
                                                            x-on:click.stop="openMenu = openMenu === 'question-{{ $categoryIndex }}-{{ $questionIndex }}' ? null : 'question-{{ $categoryIndex }}-{{ $questionIndex }}'"
                                                            x-bind:aria-expanded="openMenu === 'question-{{ $categoryIndex }}-{{ $questionIndex }}'"
                                                            aria-label="{{ __('ui.quiz_more_actions') }}"
                                                            title="{{ __('ui.quiz_more_actions') }}"
                                                            class="grid size-9 place-items-center rounded-lg bg-light text-lg font-bold text-dark">···</button>
                                                        <div x-cloak
                                                            x-show="openMenu === 'question-{{ $categoryIndex }}-{{ $questionIndex }}'"
                                                            x-on:click.outside="if (openMenu === 'question-{{ $categoryIndex }}-{{ $questionIndex }}') openMenu = null"
                                                            class="absolute right-0 top-full z-40 mt-1 min-w-36 rounded-xl border border-dark/10 bg-white p-1 shadow-lg">
                                                            <button type="button" x-on:click="openMenu = null"
                                                                wire:click="removeAdvancedQuestion({{ $categoryIndex }}, {{ $questionIndex }})"
                                                                class="w-full rounded-lg px-3 py-2 text-left text-sm text-red-700 hover:bg-red-50">{{ __('ui.quiz_remove_question') }}</button>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div x-cloak
                                                    x-show="openQuestion === '{{ $categoryIndex }}:{{ $questionIndex }}'"
                                                    x-transition.opacity.duration.150ms class="mt-3 space-y-3">
                                                    @if (count($advancedCategories) > 1)
                                                        <label
                                                            class="block text-sm font-medium">{{ __('ui.quiz_move_question') }}
                                                            <select
                                                                id="quiz-category-{{ $categoryIndex }}-question-{{ $questionIndex }}-destination"
                                                                name="categories[{{ $categoryIndex }}][questions][{{ $questionIndex }}][destination]"
                                                                wire:change="moveAdvancedQuestion({{ $categoryIndex }}, {{ $questionIndex }}, $event.target.value)"
                                                                class="mt-1 w-full rounded-xl border border-dark/15 bg-white px-3 py-2">
                                                                <option value="{{ $categoryIndex }}">
                                                                    {{ $category['name'] }}</option>
                                                                @foreach ($advancedCategories as $destinationIndex => $destination)
                                                                    @if ($destinationIndex !== $categoryIndex)
                                                                        <option value="{{ $destinationIndex }}">
                                                                            {{ $destination['name'] }}</option>
                                                                    @endif
                                                                @endforeach
                                                            </select>
                                                        </label>
                                                    @endif
                                                    @if (!($advancedSettings['same_choice_label'] ?? true))
                                                        <details class="rounded-lg bg-light/50 p-3">
                                                            <summary class="cursor-pointer text-sm font-medium">
                                                                {{ __('ui.quiz_choice_label_question') }}</summary>
                                                            <label
                                                                class="mt-2 block text-sm">{{ __('ui.quiz_choice_label') }}
                                                                <select
                                                                    id="quiz-category-{{ $categoryIndex }}-question-{{ $questionIndex }}-choice-label"
                                                                    name="categories[{{ $categoryIndex }}][questions][{{ $questionIndex }}][choice_label]"
                                                                    wire:model.live.debounce.500ms="advancedCategories.{{ $categoryIndex }}.questions.{{ $questionIndex }}.choice_label"
                                                                    class="mt-1 w-full rounded-xl border border-dark/15 bg-white px-3 py-2">
                                                                    <option value="inherit">
                                                                        {{ __('ui.quiz_label_inherit_category') }}
                                                                    </option>
                                                                    <option value="ABC">ABC</option>
                                                                    <option value="123">123</option>
                                                                    <option value="abc">abc</option>
                                                                </select>
                                                            </label>
                                                        </details>
                                                    @endif
                                                    <label
                                                        class="block text-sm font-medium">{{ __('ui.quiz_question') }}
                                                        <textarea id="quiz-category-{{ $categoryIndex }}-question-{{ $questionIndex }}-prompt"
                                                            name="categories[{{ $categoryIndex }}][questions][{{ $questionIndex }}][prompt]"
                                                            wire:model.live.debounce.500ms="advancedCategories.{{ $categoryIndex }}.questions.{{ $questionIndex }}.prompt"
                                                            rows="4" maxlength="15000"
                                                            data-quiz-token-input data-quiz-token-suggestion-label="{{ __('ui.quiz_token_suggestion_label') }}"
                                                            data-quiz-token-label="{{ __('ui.quiz_token_answer') }}" data-quiz-token-description="{{ __('ui.quiz_token_answer_description') }}"
                                                            data-quiz-token-image="{{ __('ui.quiz_token_image') }}" data-quiz-token-image-description="{{ __('ui.quiz_token_image_description') }}"
                                                            class="text-base mt-1 w-full whitespace-pre-wrap rounded-xl border border-dark/15 bg-white p-3"></textarea>
                                                        @error("advancedCategories.$categoryIndex.questions.$questionIndex.prompt")
                                                            <span
                                                                class="mt-1 block text-red-600">{{ $message }}</span>
                                                        @enderror
                                                    </label>
                                                    <div wire:ignore data-quiz-token-menu="quiz-category-{{ $categoryIndex }}-question-{{ $questionIndex }}-prompt"></div>
                                                    <div wire:ignore wire:key="quiz-image-category-{{ $categoryIndex }}-question-{{ $questionIndex }}-prompt-{{ md5(json_encode($question['_images']['prompt'] ?? [], JSON_THROW_ON_ERROR)) }}"
                                                        data-quiz-image-slots="quiz-category-{{ $categoryIndex }}-question-{{ $questionIndex }}-prompt"
                                                        data-quiz-image-property="quizImageUploads.advancedCategories.{{ $categoryIndex }}.questions.{{ $questionIndex }}.prompt"
                                                        data-quiz-image-refs="{{ base64_encode(json_encode($question['_images']['prompt'] ?? [], JSON_THROW_ON_ERROR)) }}"
                                                        data-quiz-image-url-template="{{ route('quiz.image.show', ['uuid' => '__IMAGE__']) }}"
                                                        data-quiz-image-label="{{ __('ui.quiz_image_slot', ['number' => '__NUMBER__']) }}"
                                                        data-quiz-image-pick="{{ __('ui.quiz_image_pick') }}" data-quiz-image-converting="{{ __('ui.quiz_image_uploading') }}"
                                                        data-quiz-image-error="{{ __('ui.quiz_image_convert_error') }}"></div>
                                                    @foreach ($question['choices'] as $choiceId => $choice)
                                                        <div class="mt-3 flex items-start gap-2">
                                                            <div class="min-w-0 flex-1">
                                                            <label
                                                                class="block w-full text-sm font-medium">{{ __('ui.quiz_option', ['letter' => $choiceId]) }}
                                                                <textarea id="quiz-category-{{ $categoryIndex }}-question-{{ $questionIndex }}-choice-{{ $choiceId }}"
                                                                    name="categories[{{ $categoryIndex }}][questions][{{ $questionIndex }}][choices][{{ $choiceId }}]"
                                                                    wire:model.live.debounce.500ms="advancedCategories.{{ $categoryIndex }}.questions.{{ $questionIndex }}.choices.{{ $choiceId }}"
                                                                    rows="2" maxlength="15000"
                                                                    data-quiz-token-input data-quiz-token-suggestion-label="{{ __('ui.quiz_token_suggestion_label') }}"
                                                                    data-quiz-token-label="{{ __('ui.quiz_token_answer') }}" data-quiz-token-description="{{ __('ui.quiz_token_answer_description') }}"
                                                                    data-quiz-token-image="{{ __('ui.quiz_token_image') }}" data-quiz-token-image-description="{{ __('ui.quiz_token_image_description') }}"
                                                                    class="mt-1 w-full whitespace-pre-wrap rounded-xl border border-dark/15 bg-white p-3"></textarea>
                                                            </label>
                                                            <div wire:ignore data-quiz-token-menu="quiz-category-{{ $categoryIndex }}-question-{{ $questionIndex }}-choice-{{ $choiceId }}"></div>
                                                            <div wire:ignore wire:key="quiz-image-category-{{ $categoryIndex }}-question-{{ $questionIndex }}-choice-{{ $choiceId }}-{{ md5(json_encode($question['_images']['choices'][$choiceId] ?? [], JSON_THROW_ON_ERROR)) }}"
                                                                data-quiz-image-slots="quiz-category-{{ $categoryIndex }}-question-{{ $questionIndex }}-choice-{{ $choiceId }}"
                                                                data-quiz-image-property="quizImageUploads.advancedCategories.{{ $categoryIndex }}.questions.{{ $questionIndex }}.choices.{{ $choiceId }}"
                                                                data-quiz-image-refs="{{ base64_encode(json_encode($question['_images']['choices'][$choiceId] ?? [], JSON_THROW_ON_ERROR)) }}"
                                                                data-quiz-image-url-template="{{ route('quiz.image.show', ['uuid' => '__IMAGE__']) }}"
                                                                data-quiz-image-label="{{ __('ui.quiz_image_slot', ['number' => '__NUMBER__']) }}"
                                                                data-quiz-image-pick="{{ __('ui.quiz_image_pick') }}" data-quiz-image-converting="{{ __('ui.quiz_image_uploading') }}"
                                                                data-quiz-image-error="{{ __('ui.quiz_image_convert_error') }}"></div>
                                                            </div>
                                                            @if (count($question['choices']) > 1)
                                                                <button type="button"
                                                                    wire:click="removeAdvancedChoice({{ $categoryIndex }}, {{ $questionIndex }}, '{{ $choiceId }}')"
                                                                    title="{{ __('ui.quiz_remove_option') }}"
                                                                    aria-label="{{ __('ui.quiz_remove_option') }}"
                                                                    class="mb-1 grid size-9 shrink-0 place-items-center rounded-lg bg-red-50 text-red-700"><x-icon
                                                                        name="close" class="size-4" /></button>
                                                            @endif
                                                        </div>
                                                    @endforeach
                                                    <button type="button"
                                                        wire:click="addAdvancedChoice({{ $categoryIndex }}, {{ $questionIndex }})"
                                                        class="inline-flex items-center gap-2 rounded-lg bg-light px-3 py-2 text-sm text-dark"><x-icon
                                                            name="plus"
                                                            class="size-4" />{{ __('ui.quiz_add_option_short') }}</button>
                                                    @error("advancedCategories.$categoryIndex.questions.$questionIndex.choices")
                                                        <span
                                                            class="block text-sm text-red-600">{{ $message }}</span>
                                                    @enderror
                                                    @if (! ($category['points_mode'] === 'set' && ($question['points_per_choice'] ?? false)))
                                                    <fieldset class="mt-3 space-y-2">
                                                        <legend class="text-sm font-medium">
                                                            {{ __('ui.quiz_correct_answer') }}</legend>
                                                        @foreach ($question['choices'] as $choiceId => $choice)
                                                            <label class="flex items-center gap-2 text-sm"><input
                                                                    id="quiz-category-{{ $categoryIndex }}-question-{{ $questionIndex }}-answer-{{ $choiceId }}"
                                                                    name="categories[{{ $categoryIndex }}][questions][{{ $questionIndex }}][answers][]"
                                                                    type="checkbox"
                                                                    wire:model.live.debounce.500ms="advancedCategories.{{ $categoryIndex }}.questions.{{ $questionIndex }}.answers"
                                                                    value="{{ $choiceId }}"
                                                                    class="accent-emerald-600">{{ __('ui.quiz_option', ['letter' => $choiceId]) }}</label>
                                                        @endforeach
                                                        @error("advancedCategories.$categoryIndex.questions.$questionIndex.answers")
                                                            <span
                                                                class="block text-sm text-red-600">{{ $message }}</span>
                                                        @enderror
                                                    </fieldset>
                                                    @endif
                                                    @if ($category['points_mode'] === 'set')
                                                        @if ($question['points_per_choice'] ?? false)
                                                            <fieldset class="mt-3 space-y-2">
                                                                <legend class="text-sm font-medium">{{ __('ui.quiz_answer_mode') }}</legend>
                                                                <label class="flex items-center gap-2 text-sm">
                                                                    <input id="quiz-category-{{ $categoryIndex }}-question-{{ $questionIndex }}-answer-mode-single"
                                                                        name="categories[{{ $categoryIndex }}][questions][{{ $questionIndex }}][choice_selection_mode]" type="radio"
                                                                        value="single"
                                                                        wire:model.live="advancedCategories.{{ $categoryIndex }}.questions.{{ $questionIndex }}.choice_selection_mode"
                                                                        class="accent-emerald-600">
                                                                    {{ __('ui.quiz_choice_select_one') }}
                                                                </label>
                                                                <label class="flex items-center gap-2 text-sm">
                                                                    <input id="quiz-category-{{ $categoryIndex }}-question-{{ $questionIndex }}-answer-mode-multiple"
                                                                        name="categories[{{ $categoryIndex }}][questions][{{ $questionIndex }}][choice_selection_mode]" type="radio"
                                                                        value="multiple"
                                                                        wire:model.live="advancedCategories.{{ $categoryIndex }}.questions.{{ $questionIndex }}.choice_selection_mode"
                                                                        class="accent-emerald-600">
                                                                    {{ __('ui.quiz_choice_select_multiple') }}
                                                                </label>
                                                            </fieldset>
                                                            <fieldset class="mt-3 space-y-2">
                                                                <legend class="text-sm font-medium">{{ __('ui.quiz_points_per_choice') }}</legend>
                                                                @foreach ($question['choices'] as $choiceId => $choice)
                                                                    <label class="flex items-center gap-2 text-sm">
                                                                        <span class="min-w-20">{{ __('ui.quiz_option', ['letter' => $choiceId]) }}</span>
                                                                        <input id="quiz-category-{{ $categoryIndex }}-question-{{ $questionIndex }}-choice-{{ $choiceId }}-points"
                                                                            name="categories[{{ $categoryIndex }}][questions][{{ $questionIndex }}][choice_points][{{ $choiceId }}]"
                                                                            type="number" min="0" step="0.01"
                                                                            wire:model.live.debounce.500ms="advancedCategories.{{ $categoryIndex }}.questions.{{ $questionIndex }}.choice_points.{{ $choiceId }}"
                                                                            class="w-full rounded-xl border border-dark/15 bg-white px-3 py-2">
                                                                    </label>
                                                                    @error("advancedCategories.$categoryIndex.questions.$questionIndex.choice_points.$choiceId")
                                                                        <span class="block text-red-600">{{ $message }}</span>
                                                                    @enderror
                                                                @endforeach
                                                            </fieldset>
                                                        @else
                                                        <label
                                                            class="mt-3 block text-sm font-medium">{{ __('ui.quiz_points') }}
                                                            <input
                                                                id="quiz-category-{{ $categoryIndex }}-question-{{ $questionIndex }}-points"
                                                                name="categories[{{ $categoryIndex }}][questions][{{ $questionIndex }}][points]"
                                                                type="number" min="0" step="0.01"
                                                                wire:model.live.debounce.500ms="advancedCategories.{{ $categoryIndex }}.questions.{{ $questionIndex }}.points"
                                                                class="mt-1 w-full rounded-xl border border-dark/15 bg-white px-3 py-2">
                                                            @error("advancedCategories.$categoryIndex.questions.$questionIndex.points")
                                                                <span
                                                                    class="mt-1 block text-red-600">{{ $message }}</span>
                                                            @enderror
                                                        </label>
                                                        @endif
                                                        <label class="mt-3 flex items-center gap-2 text-sm">
                                                            <input id="quiz-category-{{ $categoryIndex }}-question-{{ $questionIndex }}-points-per-choice"
                                                                name="categories[{{ $categoryIndex }}][questions][{{ $questionIndex }}][points_per_choice]" type="checkbox"
                                                                wire:model.live="advancedCategories.{{ $categoryIndex }}.questions.{{ $questionIndex }}.points_per_choice"
                                                                class="accent-emerald-600">
                                                            {{ __('ui.quiz_points_per_choice') }}
                                                        </label>
                                                    @endif
                                                    <label
                                                        class="mt-3 block text-sm font-medium">{{ __('ui.quiz_explanation') }}
                                                        <textarea id="quiz-category-{{ $categoryIndex }}-question-{{ $questionIndex }}-explanation"
                                                            name="categories[{{ $categoryIndex }}][questions][{{ $questionIndex }}][explanation]"
                                                            wire:model.live.debounce.500ms="advancedCategories.{{ $categoryIndex }}.questions.{{ $questionIndex }}.explanation"
                                                            rows="3" maxlength="15000"
                                                            data-quiz-token-input data-quiz-token-suggestion-label="{{ __('ui.quiz_token_suggestion_label') }}"
                                                            data-quiz-token-label="{{ __('ui.quiz_token_answer') }}"
                                                            data-quiz-token-description="{{ __('ui.quiz_token_answer_description') }}"
                                                            data-quiz-token-image="{{ __('ui.quiz_token_image') }}" data-quiz-token-image-description="{{ __('ui.quiz_token_image_description') }}"
                                                            class="mt-1 w-full whitespace-pre-wrap rounded-xl border border-dark/15 bg-white p-3"></textarea>
                                                    </label>
                                                    <div wire:ignore data-quiz-token-menu="quiz-category-{{ $categoryIndex }}-question-{{ $questionIndex }}-explanation"></div>
                                                    <div wire:ignore wire:key="quiz-image-category-{{ $categoryIndex }}-question-{{ $questionIndex }}-explanation-{{ md5(json_encode($question['_images']['explanation'] ?? [], JSON_THROW_ON_ERROR)) }}"
                                                        data-quiz-image-slots="quiz-category-{{ $categoryIndex }}-question-{{ $questionIndex }}-explanation"
                                                        data-quiz-image-property="quizImageUploads.advancedCategories.{{ $categoryIndex }}.questions.{{ $questionIndex }}.explanation"
                                                        data-quiz-image-refs="{{ base64_encode(json_encode($question['_images']['explanation'] ?? [], JSON_THROW_ON_ERROR)) }}"
                                                        data-quiz-image-url-template="{{ route('quiz.image.show', ['uuid' => '__IMAGE__']) }}"
                                                        data-quiz-image-label="{{ __('ui.quiz_image_slot', ['number' => '__NUMBER__']) }}"
                                                        data-quiz-image-pick="{{ __('ui.quiz_image_pick') }}" data-quiz-image-converting="{{ __('ui.quiz_image_uploading') }}"
                                                        data-quiz-image-error="{{ __('ui.quiz_image_convert_error') }}"></div>
                                                    <p class="mt-2 text-xs text-dark/60">
                                                        {{ __('ui.quiz_correct_answer') }}:
                                                        {{ implode(', ', $question['answers']) }} ·
                                                        {{ __('ui.quiz_points') }}: {{ $question['points'] }}</p>
                                                    @if ($question['explanation'] !== '')
                                                        <div class="mt-3 rounded-xl border border-dark/10 bg-light/60 p-3">
                                                            <p class="text-xs font-semibold text-dark/70">{{ __('ui.quiz_explanation_preview') }}</p>
                                                            <p class="mt-1 whitespace-pre-wrap break-words text-sm leading-relaxed">{{ \App\Support\Quiz\QuizExplanationPreview::categorizedHtml($question, $category, $advancedSettings) }}</p>
                                                        </div>
                                                    @endif
                                                </div>
                                            </div>
