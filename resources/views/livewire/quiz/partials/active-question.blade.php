                <section
                    class="card-3d flex min-h-0 flex-1 flex-col space-y-4 overflow-y-auto overscroll-contain rounded-2xl bg-white p-5"
                    x-data="{
                        remaining: 0,
                        expired: false,
                        timerEnd: {{ $activeTimerEndAt }},
                        navigationOpen: false,
                        categoryTransitionOpen: false,
                        navigationIdle: false,
                        navigationIdleTimer: null,
                        wakeNavigationToggle() {
                            window.clearTimeout(this.navigationIdleTimer);
                            this.navigationIdle = false;
                        },
                        scheduleNavigationIdle() {
                            window.clearTimeout(this.navigationIdleTimer);
                            this.navigationIdleTimer = window.setTimeout(() => {
                                if (!this.navigationOpen && !this.$refs.questionNavigationToggle?.matches(':hover, :focus-visible')) {
                                    this.navigationIdle = true;
                                }
                            }, 250);
                        },
                        updateTimer() {
                            this.remaining = Math.max(0, this.timerEnd - Math.floor(Date.now() / 1000));
                            if (this.remaining === 0 && !this.expired) {
                                this.expired = true;
                                this.$wire.expireQuiz();
                            }
                        },
                        resetTimer(endsAt) {
                            this.timerEnd = Number(endsAt);
                            this.expired = false;
                            this.updateTimer();
                        }
                    }" x-on:open-question-navigation.window="wakeNavigationToggle(); navigationOpen = true"
                    x-on:quiz-category-timer-updated.window="resetTimer($event.detail.endsAt)"
                    x-on:category-transition-completed.window="categoryTransitionOpen = false; navigationOpen = false; scheduleNavigationIdle()"
                    x-init="scheduleNavigationIdle();
                    updateTimer();
                    setInterval(() => updateTimer(), 1000)">
                    <div class="flex items-center justify-between gap-3 text-sm text-nav/70">
                        <button type="button" wire:click="backToLibrary" title="{{ __('ui.quiz_back') }}"
                            aria-label="{{ __('ui.quiz_back') }}"
                            class="grid size-10 shrink-0 place-items-center rounded-xl bg-light text-dark transition hover:bg-dark/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-nav"><x-icon
                                name="back" class="size-5" /></button>
                        <div class="flex items-center gap-2 text-right">
                            <span><span>{{ __('ui.quiz_progress', ['current' => $activeQuestionIndex + 1, 'total' => $attemptQuestionCount]) }}</span><span
                                    class="ml-2 tabular-nums"
                                    x-text="Math.floor(remaining / 60) + ':' + String(remaining % 60).padStart(2, '0')"></span></span>
                        </div>
                    </div>
                    @if ($questionNavigationEnabled)
                        @php($currentQuestionIsDoubtful = $questionNavigationDoubtful[$activeQuestionIndex] ?? false)
                        @php($currentQuestionIsAnswered = $questionNavigationAnswered[$activeQuestionIndex] ?? false)
                        <button type="button" x-ref="questionNavigationToggle"
                            x-on:click="wakeNavigationToggle(); navigationOpen = !navigationOpen; if (!navigationOpen) scheduleNavigationIdle()"
                            x-on:pointerenter="wakeNavigationToggle()"
                            x-on:pointerleave="scheduleNavigationIdle()"
                            x-on:focus="wakeNavigationToggle()"
                            x-on:blur="scheduleNavigationIdle()"
                            aria-haspopup="dialog" aria-expanded="false"
                            x-bind:aria-expanded="navigationOpen.toString()"
                            aria-label="{{ __('ui.quiz_question_navigation') }}"
                            title="{{ __('ui.quiz_question_navigation') }}"
                            x-bind:class="{ 'is-idle': navigationIdle && !navigationOpen, 'is-open': navigationOpen }"
                            data-question-status="{{ $currentQuestionIsDoubtful ? 'doubtful' : ($currentQuestionIsAnswered ? 'answered' : 'unanswered') }}"
                            class="quiz-question-navigation-float grid size-10 shrink-0 place-items-center rounded-xl text-base font-bold tabular-nums shadow-lg transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-nav {{ $currentQuestionIsDoubtful ? 'bg-amber-100 text-amber-900 hover:bg-amber-200' : ($currentQuestionIsAnswered ? 'bg-blue-100 text-blue-800 hover:bg-blue-200' : 'bg-light text-dark hover:bg-dark/10') }} ring-2 ring-main ring-offset-1"><span
                                data-current-question-number>{{ $activeQuestionIndex + 1 }}</span></button>
                    @endif
                        @include('livewire.quiz.partials.question-navigation-dialog')
                    @if ($categoryDurationMode && $categoryLastQuestion)
                        <div x-cloak x-show="categoryTransitionOpen"
                            x-on:click.self="categoryTransitionOpen = false"
                            x-on:keydown.escape.window="categoryTransitionOpen = false"
                            x-on:category-transition-completed.window="categoryTransitionOpen = false"
                            class="fixed inset-0 z-[90] flex items-center justify-center bg-black/50 p-4">
                            <section role="alertdialog" aria-modal="true"
                                aria-labelledby="quiz-category-transition-title"
                                class="w-full max-w-sm space-y-4 rounded-2xl bg-mint p-5 text-dark shadow-2xl"
                                x-on:click.stop>
                                <div class="space-y-2">
                                    <h2 id="quiz-category-transition-title" class="font-semibold">
                                        {{ $categoryHasNext ? __('ui.quiz_category_transition_title') : __('ui.quiz_finish_timed_quiz_title') }}
                                    </h2>
                                    <p class="text-sm text-dark/75">
                                        {{ $categoryHasNext ? __('ui.quiz_category_transition_message') : __('ui.quiz_finish_timed_quiz_message') }}
                                    </p>
                                </div>
                                @error('categoryTransition')
                                    <p class="text-sm text-red-700">{{ $message }}</p>
                                @enderror
                                <div class="flex justify-end gap-2">
                                    <button type="button" x-on:click="categoryTransitionOpen = false"
                                        class="btn-soft px-4 py-2 text-sm">{{ __('ui.cancel') }}</button>
                                    <button type="button" wire:click="advanceToNextCategory"
                                        class="btn px-4 py-2 text-sm">{{ $categoryHasNext ? __('ui.quiz_next_category') : __('ui.quiz_finish_timed_quiz') }}</button>
                                </div>
                            </section>
                        </div>
                    @endif
                    @include('livewire.quiz.partials.question-content')
                </section>
