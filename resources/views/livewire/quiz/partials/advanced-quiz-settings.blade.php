                        <section class="space-y-3 rounded-2xl bg-white p-4">
                            <h3 class="font-semibold">
                                {{ $manualCategorizedQuiz ? __('ui.quiz_create_categorized_manual') : __('ui.quiz_import_preview') }}
                            </h3>
                            <label class="block text-sm font-medium">{{ __('ui.quiz_name') }}
                                <input id="quiz-advanced-title" name="title" wire:model.live.debounce.500ms="title"
                                    maxlength="120"
                                    class="mt-1 w-full rounded-xl border border-dark/15 bg-white px-3 py-3 text-sm">
                                @error('title')
                                    <span class="mt-1 block text-red-600">{{ $message }}</span>
                                @enderror
                            </label>
                            <label class="block text-sm font-medium">{{ __('ui.quiz_description') }}
                                <textarea id="quiz-advanced-description" name="description" wire:model.live.debounce.500ms="description"
                                    rows="3" maxlength="1000" class="mt-1 w-full rounded-xl border border-dark/15 bg-white p-3 text-sm"></textarea>
                            </label>
                            <label class="block text-sm font-medium">{{ __('ui.quiz_duration') }}
                                <input id="quiz-advanced-duration" name="duration_minutes"
                                    wire:model.live.debounce.500ms="durationMinutes" type="number" min="1"
                                    max="180" required @disabled(($advancedSettings['custom_category_duration'] ?? false) && !($advancedSettings['same_category_duration'] ?? false))
                                    class="mt-1 w-full rounded-xl border border-dark/15 bg-white px-3 py-3 text-sm disabled:opacity-60">
                                @error('durationMinutes')
                                    <span class="mt-1 block text-red-600">{{ $message }}</span>
                                @enderror
                            </label>
                            <label class="flex items-center gap-2 text-sm"><input id="quiz-same-category-duration"
                                    name="same_category_duration" type="checkbox"
                                    wire:model.live="advancedSettings.same_category_duration"
                                    class="accent-emerald-600">{{ __('ui.quiz_same_category_duration') }}</label>
                            <div class="space-y-3 border-t border-dark/10 pt-3 text-sm">
                                <h4 class="font-semibold">{{ __('ui.quiz_import_settings') }}</h4>
                                <div class="grid gap-2 sm:grid-cols-2">
                                    <label class="flex items-center gap-2"><input id="quiz-randomize-questions"
                                            name="randomize_questions" type="checkbox"
                                            wire:model.live.debounce.500ms="advancedSettings.randomize_questions"
                                            class="accent-emerald-600">{{ __('ui.quiz_randomize_questions') }}</label>
                                    <label class="flex items-center gap-2"><input id="quiz-randomize-choices"
                                            name="randomize_choices" type="checkbox"
                                            wire:model.live.debounce.500ms="advancedSettings.randomize_choices"
                                            class="accent-emerald-600">{{ __('ui.quiz_randomize_choices') }}</label>
                                    <label class="flex items-center gap-2"><input id="quiz-immediate-correction"
                                            name="immediate_correction" type="checkbox"
                                            wire:model.live.debounce.500ms="advancedSettings.immediate_correction"
                                            class="accent-emerald-600">{{ __('ui.quiz_immediate_correction') }}</label>
                                    <label class="flex items-center gap-2"><input id="quiz-final-correction"
                                            name="final_correction" type="checkbox"
                                            wire:model.live.debounce.500ms="advancedSettings.final_correction"
                                            class="accent-emerald-600">{{ __('ui.quiz_final_correction') }}</label>
                                    <label class="flex items-center gap-2"><input id="quiz-number-navigation"
                                            name="question_number_navigation" type="checkbox"
                                            wire:model.live.debounce.500ms="advancedSettings.question_number_navigation"
                                            class="accent-emerald-600">{{ __('ui.quiz_question_number_navigation') }}</label>
                                </div>
                                <label for="quiz-choice-label"
                                    class="block font-medium">{{ __('ui.quiz_choice_label') }}</label>
                                <select id="quiz-choice-label" name="choice_label"
                                    wire:model.live.debounce.500ms="advancedSettings.choice_label"
                                    class="w-full rounded-xl border border-dark/15 bg-white px-3 py-2">
                                    <option value="ABC">ABC</option>
                                    <option value="123">123</option>
                                    <option value="abc">abc</option>
                                </select>
                                <label class="flex items-center gap-2"><input id="quiz-same-choice-label"
                                        name="same_choice_label" type="checkbox"
                                        wire:model.live.debounce.500ms="advancedSettings.same_choice_label"
                                        class="accent-emerald-600">{{ __('ui.quiz_same_label_all') }}</label>
                            </div>
                        </section>
