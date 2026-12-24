    @if ($pendingQuiz)
        <div class="fixed inset-0 z-[60] flex items-center justify-center bg-black/50 py-4"
            wire:keydown.escape.window="cancelQuizIntro">
            <section role="dialog" aria-modal="true" aria-labelledby="quiz-intro-title"
                class="mx-4 max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] max-w-[430px] space-y-4 overflow-y-auto rounded-3xl bg-white p-5 shadow-2xl"
                wire:click.stop>
                @php($pendingQuizSettings = $pendingQuiz->settings ?? [])
                <div>
                    <h2 id="quiz-intro-title" class="text-lg font-semibold">{{ __('ui.quiz_intro_title') }}</h2>
                    <p class="mt-1 text-sm text-dark/75">{{ $pendingQuiz->title }}</p>
                </div>
                @if (filled($pendingQuiz->description))
                    <p class="whitespace-pre-line text-sm leading-relaxed text-dark/75">
                        {{ $pendingQuiz->description }}</p>
                @endif
                <div class="grid grid-cols-2 gap-3">
                    <div class="rounded-2xl border border-dark/10 bg-white p-3">
                        <p class="text-xs text-dark/75">{{ __('ui.quiz_question_count_label') }}</p>
                        <p class="mt-1 font-semibold">
                            {{ __('ui.quiz_question_count', ['count' => $pendingQuestionCount]) }}</p>
                    </div>
                    <div class="rounded-2xl border border-dark/10 bg-white p-3">
                        <p class="text-xs text-dark/75">{{ __('ui.quiz_intro_duration_label') }}</p>
                        <p class="mt-1 font-semibold">
                            {{ __('ui.quiz_intro_duration', ['minutes' => $pendingQuiz->duration_minutes]) }}</p>
                    </div>
                </div>
                <section class="space-y-2 rounded-xl bg-light/50 p-3">
                    <h3 class="text-sm font-semibold">{{ __('ui.quiz_import_settings') }}</h3>
                    <dl class="space-y-2 text-sm">
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-dark/70">{{ __('ui.quiz_randomize_questions') }}</dt>
                            <dd class="font-medium">
                                {{ $pendingQuizSettings['randomize_questions'] ?? false ? __('ui.quiz_yes') : __('ui.quiz_no') }}
                            </dd>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-dark/70">{{ __('ui.quiz_randomize_choices') }}</dt>
                            <dd class="font-medium">
                                {{ $pendingQuizSettings['randomize_choices'] ?? false ? __('ui.quiz_yes') : __('ui.quiz_no') }}
                            </dd>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-dark/70">{{ __('ui.quiz_immediate_correction') }}</dt>
                            <dd class="font-medium">
                                {{ $pendingQuizSettings['immediate_correction'] ?? false ? __('ui.quiz_yes') : __('ui.quiz_no') }}
                            </dd>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-dark/70">{{ __('ui.quiz_final_correction') }}</dt>
                            <dd class="font-medium">
                                {{ $pendingQuizSettings['final_correction'] ?? false ? __('ui.quiz_yes') : __('ui.quiz_no') }}
                            </dd>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-dark/70">{{ __('ui.quiz_question_number_navigation') }}</dt>
                            <dd class="font-medium">
                                {{ $pendingQuizSettings['question_number_navigation'] ?? false ? __('ui.quiz_yes') : __('ui.quiz_no') }}
                            </dd>
                        </div>
                    </dl>
                    @if (($pendingQuizSettings['categorized'] ?? false) && $pendingQuiz->categories)
                        <div class="space-y-2 border-t border-dark/10 pt-2">
                            @foreach ($pendingQuiz->categories as $pendingCategory)
                                <div class="rounded-lg bg-white/70 p-2 text-xs">
                                    <p class="font-semibold">{{ $pendingCategory['name'] }}</p>
                                    <p class="mt-1 text-dark/70">{{ __('ui.quiz_show_per_category') }}:
                                        {{ $pendingCategory['show_count'] ?? count($pendingQuiz->question_bank[$loop->index]['questions'] ?? []) }}
                                    </p>
                                    @if (isset($pendingCategory['duration_minutes']))
                                        <p class="text-dark/70">{{ __('ui.quiz_category_duration') }}:
                                            {{ __('ui.quiz_intro_duration', ['minutes' => $pendingCategory['duration_minutes']]) }}
                                        </p>
                                    @endif
                                    <p class="text-dark/70">{{ __('ui.quiz_point_rule') }}:
                                        {{ ($pendingCategory['points_mode'] ?? 'fixed') === 'set' ? __('ui.quiz_point_rule_set') : __('ui.quiz_intro_fixed_points', ['points' => $pendingCategory['points_value'] ?? 1]) }}
                                    </p>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </section>
                <p class="text-xs text-dark/75">{{ __('ui.quiz_intro_timer_note') }}</p>
                <div class="flex gap-2">
                    <button type="button" wire:click="cancelQuizIntro"
                        class="min-h-11 flex-1 rounded-xl bg-light px-4 text-sm font-semibold text-dark">{{ __('ui.cancel') }}</button>
                    <button type="button" wire:click="beginQuiz"
                        class="btn min-h-11 flex-1">{{ __('ui.quiz_intro_start') }}</button>
                </div>
            </section>
        </div>
    @endif
