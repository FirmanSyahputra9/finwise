                            @foreach ($advancedCategories as $categoryIndex => $category)
                                <div wire:key="quiz-import-category-{{ $categoryIndex }}"
                                    class="relative rounded-2xl bg-white p-4">
                                    <div
                                        class="quiz-category-sticky-header sticky z-20 -mx-4 -mt-4 flex items-center gap-2 rounded-t-2xl bg-white px-4 py-3 shadow-sm">
                                        <button type="button"
                                            x-on:click="openCategory = openCategory === {{ $categoryIndex }} ? null : {{ $categoryIndex }}"
                                            x-bind:aria-expanded="openCategory === {{ $categoryIndex }}"
                                            class="flex min-w-0 flex-1 items-center gap-2 text-left font-semibold">
                                            <x-icon name="chevron-down" class="size-4 shrink-0 transition-transform"
                                                x-bind:class="openCategory === {{ $categoryIndex }} ? 'rotate-180' : ''" />
                                            <span class="truncate">{{ $category['name'] }}</span>
                                            <span
                                                class="shrink-0 text-xs font-normal text-dark/60">{{ __('ui.quiz_question_count', ['count' => count($category['questions'])]) }}</span>
                                        </button>
                                        @if (count($advancedCategories) > 1)
                                            <div class="relative shrink-0">
                                                <button type="button"
                                                    x-on:click.stop="openMenu = openMenu === 'category-{{ $categoryIndex }}' ? null : 'category-{{ $categoryIndex }}'"
                                                    x-bind:aria-expanded="openMenu === 'category-{{ $categoryIndex }}'"
                                                    aria-label="{{ __('ui.quiz_more_actions') }}"
                                                    title="{{ __('ui.quiz_more_actions') }}"
                                                    class="grid size-9 place-items-center rounded-lg bg-light text-lg font-bold text-dark">···</button>
                                                <div x-cloak x-show="openMenu === 'category-{{ $categoryIndex }}'"
                                                    x-on:click.outside="if (openMenu === 'category-{{ $categoryIndex }}') openMenu = null"
                                                    class="absolute right-0 top-full z-40 mt-1 min-w-36 rounded-xl border border-dark/10 bg-white p-1 shadow-lg">
                                                    <button type="button" x-on:click="openMenu = null"
                                                        wire:click="removeAdvancedCategory({{ $categoryIndex }})"
                                                        class="w-full rounded-lg px-3 py-2 text-left text-sm text-red-700 hover:bg-red-50">{{ __('ui.quiz_remove_category') }}</button>
                                                </div>
                                            </div>
                                        @endif
                                    </div>
                                    <div x-cloak x-show="openCategory === {{ $categoryIndex }}"
                                        x-transition.opacity.duration.150ms class="mt-3 space-y-3">
                                        <label class="block text-sm font-medium">{{ __('ui.quiz_category') }}
                                            <input id="quiz-category-{{ $categoryIndex }}-name"
                                                name="categories[{{ $categoryIndex }}][name]"
                                                wire:model.live.debounce.500ms="advancedCategories.{{ $categoryIndex }}.name"
                                                maxlength="120"
                                                class="mt-1 w-full rounded-xl border border-dark/15 bg-white px-3 py-2">
                                            @error("advancedCategories.$categoryIndex.name")
                                                <span class="mt-1 block text-red-600">{{ $message }}</span>
                                            @enderror
                                        </label>
                                        @if (!($advancedSettings['same_choice_label'] ?? true))
                                            <label
                                                class="block text-sm font-medium">{{ __('ui.quiz_choice_label_category') }}
                                                <select id="quiz-category-{{ $categoryIndex }}-choice-label"
                                                    name="categories[{{ $categoryIndex }}][choice_label]"
                                                    wire:model.live.debounce.500ms="advancedCategories.{{ $categoryIndex }}.choice_label"
                                                    class="mt-1 w-full rounded-xl border border-dark/15 bg-white px-3 py-2">
                                                    <option value="inherit">{{ __('ui.quiz_label_inherit_global') }}
                                                    </option>
                                                    <option value="ABC">ABC</option>
                                                    <option value="123">123</option>
                                                    <option value="abc">abc</option>
                                                </select>
                                            </label>
                                        @endif
                                        <label
                                            class="block text-sm font-medium">{{ __('ui.quiz_show_per_category') }}
                                            <span
                                                class="font-normal text-dark/60">({{ __('ui.quiz_show_all_hint') }})</span>
                                            <input id="quiz-category-{{ $categoryIndex }}-show-count"
                                                name="categories[{{ $categoryIndex }}][show_count]" type="number"
                                                min="0" max="{{ count($category['questions']) }}"
                                                wire:model.live.debounce.500ms="advancedCategories.{{ $categoryIndex }}.show_count"
                                                class="mt-1 w-full rounded-xl border border-dark/15 bg-white px-3 py-2">
                                            @error("advancedCategories.$categoryIndex.show_count")
                                                <span class="mt-1 block text-red-600">{{ $message }}</span>
                                            @enderror
                                        </label>
                                        @if (($advancedSettings['custom_category_duration'] ?? false) && !($advancedSettings['same_category_duration'] ?? false))
                                            <label
                                                class="block text-sm font-medium">{{ __('ui.quiz_category_duration') }}
                                                <input id="quiz-category-{{ $categoryIndex }}-duration"
                                                    name="categories[{{ $categoryIndex }}][duration_minutes]"
                                                    type="number" min="1" max="180" required
                                                    wire:model.live.debounce.500ms="advancedCategories.{{ $categoryIndex }}.duration_minutes"
                                                    class="mt-1 w-full rounded-xl border border-dark/15 bg-white px-3 py-2">
                                                @error("advancedCategories.$categoryIndex.duration_minutes")
                                                    <span class="mt-1 block text-red-600">{{ $message }}</span>
                                                @enderror
                                            </label>
                                        @endif
                                        <label class="block text-sm font-medium">{{ __('ui.quiz_point_rule') }}
                                            <select id="quiz-category-{{ $categoryIndex }}-point-mode"
                                                name="categories[{{ $categoryIndex }}][points_mode]"
                                                wire:model.live.debounce.500ms="advancedCategories.{{ $categoryIndex }}.points_mode"
                                                class="mt-1 w-full rounded-xl border border-dark/15 bg-white px-3 py-2">
                                                <option value="fixed">{{ __('ui.quiz_point_rule_fixed') }}</option>
                                                <option value="set">{{ __('ui.quiz_point_rule_set') }}</option>
                                            </select>
                                        </label>
                                        @if ($category['points_mode'] === 'fixed')
                                            <label
                                                class="block text-sm font-medium">{{ __('ui.quiz_points_per_question') }}
                                                <input id="quiz-category-{{ $categoryIndex }}-points"
                                                    name="categories[{{ $categoryIndex }}][points_value]"
                                                    type="number" min="0" step="0.01"
                                                    wire:model.live.debounce.500ms="advancedCategories.{{ $categoryIndex }}.points_value"
                                                    class="mt-1 w-full rounded-xl border border-dark/15 bg-white px-3 py-2">
                                                @error("advancedCategories.$categoryIndex.points_value")
                                                    <span class="mt-1 block text-red-600">{{ $message }}</span>
                                                @enderror
                                            </label>
                                        @endif
                                        @error("advancedCategories.$categoryIndex.questions")
                                            <span class="block text-sm text-red-600">{{ $message }}</span>
                                        @enderror
                                        @foreach ($category['questions'] as $questionIndex => $question)
                            @include('livewire.quiz.partials.advanced-question')
                                        @endforeach
                                        <button type="button"
                                            wire:click="addAdvancedQuestion({{ $categoryIndex }})"
                                            class="inline-flex items-center gap-2 rounded-xl bg-light px-3 py-2 text-sm font-medium text-dark"><x-icon
                                                name="plus"
                                                class="size-4" />{{ __('ui.quiz_add_question_short') }}</button>
                                    </div>
                                </div>
                            @endforeach
