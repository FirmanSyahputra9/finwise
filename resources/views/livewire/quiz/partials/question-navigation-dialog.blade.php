                    @if ($questionNavigationEnabled)
                        <div x-cloak x-show="navigationOpen" x-on:click.self="navigationOpen = false; scheduleNavigationIdle()"
                            x-on:keydown.escape.window="navigationOpen = false; scheduleNavigationIdle()"
                            x-bind:class="{ 'is-open': navigationOpen }"
                            class="quiz-question-navigation-overlay fixed inset-0 z-[70] bg-black/50">
                            <section role="dialog" aria-modal="true"
                                aria-labelledby="quiz-question-navigation-title"
                                class="quiz-question-navigation-drawer space-y-4 overflow-y-auto bg-mint p-5 shadow-2xl"
                                x-on:click.stop>
                                <div class="flex items-center justify-between gap-3">
                                    <h2 id="quiz-question-navigation-title" class="font-semibold">
                                        {{ __('ui.quiz_question_navigation') }}</h2>
                                    <button type="button" x-on:click="navigationOpen = false; scheduleNavigationIdle()"
                                        aria-label="{{ __('ui.quiz_close_question_navigation') }}"
                                        title="{{ __('ui.quiz_close_question_navigation') }}"
                                        class="grid size-9 place-items-center rounded-lg bg-light text-dark"><x-icon
                                            name="close" class="size-4" /></button>
                                </div>
                                <div class="flex flex-wrap gap-x-3 gap-y-1 text-[11px] text-dark/70">
                                    <span>{{ __('ui.quiz_unanswered_label') }}</span>
                                    <span class="font-medium text-blue-800">{{ __('ui.quiz_answered_label') }}</span>
                                    <span
                                        class="font-medium text-amber-900">{{ __('ui.quiz_doubtful_label') }}</span>
                                </div>
                                @php($currentNavigationCategoryIndex = (int) ($attemptQuestions[$activeQuestionIndex]['category_index'] ?? 0))
                                @php($navigationQuestionGroups = collect(range(0, $attemptQuestionCount - 1))->groupBy(fn (int $index): int => $categorizedAttempt ? (int) ($attemptQuestions[$index]['category_index'] ?? 0) : -1))
                                <nav aria-label="{{ __('ui.quiz_question_navigation') }}" class="space-y-4">
                                    @foreach ($navigationQuestionGroups as $navigationCategoryIndex => $navigationIndexes)
                                        @php($navigationCategory = $categorizedAttempt ? (string) ($attemptQuestions[$navigationIndexes->first()]['category'] ?? __('ui.quiz_category')) : '')
                                        @php($navigationCategoryLocked = $categoryDurationMode && $navigationCategoryIndex !== $currentNavigationCategoryIndex)
                                        @php($navigationCategoryDuration = $categorizedAttempt ? ($attemptQuestions[$navigationIndexes->first()]['category_duration_minutes'] ?? null) : null)
                                        <div @if ($categorizedAttempt) x-data="{ expanded: false }" @endif class="space-y-2">
                                            @if ($categorizedAttempt)
                                                <div class="flex items-center justify-between gap-3">
                                                    @if ($navigationCategoryLocked)
                                                        <div class="flex min-w-0 items-center gap-2" data-question-navigation-locked>
                                                            <h3 class="truncate text-sm font-semibold text-dark">{{ $navigationCategory }}</h3>
                                                            <span aria-label="{{ __('ui.quiz_category_locked', ['category' => $navigationCategory]) }}">
                                                                <x-icon name="lock" class="size-4 shrink-0 text-dark/60" />
                                                            </span>
                                                        </div>
                                                    @else
                                                        <button type="button"
                                                            x-on:click="expanded = !expanded"
                                                            aria-expanded="false"
                                                            x-bind:aria-expanded="expanded.toString()"
                                                            aria-controls="quiz-navigation-category-{{ $navigationCategoryIndex }}"
                                                            class="flex min-w-0 flex-1 items-center gap-2 text-left">
                                                            <h3 class="truncate text-sm font-semibold text-dark">{{ $navigationCategory }}</h3>
                                                            <x-icon name="chevron-down" class="size-4 shrink-0 text-dark/60 transition-transform"
                                                                x-bind:class="expanded ? 'rotate-180' : ''" />
                                                        </button>
                                                    @endif
                                                    @if ($categoryDurationMode && !$navigationCategoryLocked && $navigationCategoryIndex === $currentNavigationCategoryIndex && is_numeric($navigationCategoryDuration))
                                                        <span class="shrink-0 text-xs font-medium tabular-nums text-dark/70"
                                                            aria-label="{{ __('ui.quiz_category_time_remaining') }}"
                                                            x-text="Math.floor(remaining / 60) + ':' + String(remaining % 60).padStart(2, '0')">
                                                            {{ intdiv($categoryTimeRemaining, 60) }}:{{ str_pad((string) ($categoryTimeRemaining % 60), 2, '0', STR_PAD_LEFT) }}
                                                        </span>
                                                    @endif
                                                </div>
                                            @endif
                                            @if (!$categorizedAttempt || !$navigationCategoryLocked)
                                            <div @if ($categorizedAttempt) id="quiz-navigation-category-{{ $navigationCategoryIndex }}" x-cloak x-show="expanded" @endif
                                                class="grid grid-cols-5 gap-2 sm:grid-cols-6">
                                                @foreach ($navigationIndexes as $navigationIndex)
                                        @php($navigationIsDoubtful = $questionNavigationDoubtful[$navigationIndex] ?? false)
                                        @php($navigationIsAnswered = $questionNavigationAnswered[$navigationIndex] ?? false)
                                        @php($navigationAnswerLabel = $questionNavigationAnswers[$navigationIndex] ?? '')
                                        <div wire:key="quiz-question-nav-{{ $navigationIndex }}"
                                            class="relative w-fit">
                                            <button type="button"
                                                wire:click="navigateToQuestion({{ $navigationIndex }})"
                                                x-on:click="navigationOpen = false; scheduleNavigationIdle()"
                                                aria-label="{{ __('ui.quiz_navigate_question', ['number' => $navigationIndex + 1]) }}"
                                                @if ($navigationIndex === $activeQuestionIndex) aria-current="step" @endif
                                                class="grid size-10 place-items-center rounded-xl text-sm font-semibold tabular-nums transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-nav {{ $navigationIsDoubtful ? 'bg-amber-100 text-amber-900 hover:bg-amber-200' : ($navigationIsAnswered ? 'bg-blue-100 text-blue-800 hover:bg-blue-200' : 'bg-transparent text-dark hover:bg-light') }} {{ $navigationIndex === $activeQuestionIndex ? 'ring-2 ring-main ring-offset-1' : '' }}">
                                                {{ $navigationIndex + 1 }}
                                            </button>
                                            @if ($navigationAnswerLabel !== '')
                                                <span data-question-answer="{{ $navigationAnswerLabel }}"
                                                    aria-hidden="true"
                                                    class="absolute -right-2 -top-2 z-10 grid min-h-5 min-w-5 max-w-10 place-items-center truncate rounded-full border border-white bg-white px-1 text-[9px] font-bold leading-none text-dark shadow-sm">{{ $navigationAnswerLabel }}</span>
                                            @endif
                                        </div>
                                                @endforeach
                                            </div>
                                            @endif
                                        </div>
                                    @endforeach
                                </nav>
                            </section>
                        </div>
                    @endif
