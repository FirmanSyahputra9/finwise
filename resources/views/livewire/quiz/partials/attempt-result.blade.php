
                @php($resultTotalQuestions = $attemptQuestionCount)
                @php($resultElapsedSeconds = $quizElapsedSeconds ?? 0)
                @php($resultAccuracy = $resultTotalQuestions > 0 ? (int) round(($score / $resultTotalQuestions) * 100) : 0)
                <section
                    class="card-3d flex min-h-0 w-full flex-1 flex-col space-y-4 overflow-y-auto overscroll-contain rounded-2xl bg-white p-5">
                    <div class="flex items-center gap-3">
                        <button type="button" wire:click="backToLibrary" title="{{ __('ui.quiz_back') }}"
                            aria-label="{{ __('ui.quiz_back') }}"
                            class="grid size-10 shrink-0 place-items-center rounded-xl bg-light text-dark transition hover:bg-dark/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-nav"><x-icon
                                name="back" class="size-5" /></button>
                        <h2 class="font-semibold">{{ __('ui.quiz_finished') }}</h2>
                    </div>
                    <p class="truncate text-sm font-medium text-dark/70">{{ $playingQuiz->title }}</p>
                    <div class="rounded-2xl bg-light/70 px-4 py-5 text-center">
                        <p class="text-xs font-medium text-dark/60">{{ __('ui.quiz_result_score_label') }}</p>
                        <p class="mt-1 text-4xl font-bold tabular-nums text-nav">
                            {{ $categorizedAttempt ? number_format($scorePointsHundredths / 100, 2) : $score }} / {{ $categorizedAttempt ? number_format($maxScorePointsHundredths / 100, 2) : $resultTotalQuestions }}
                        </p>
                    </div>
                    @if ($categorizedAttempt)
                        <section class="space-y-2 rounded-xl bg-light/50 p-3">
                            <h3 class="text-sm font-semibold">{{ __('ui.quiz_category_results') }}</h3>
                            @foreach ($categoryScores as $categoryScore)
                                <div class="flex justify-between gap-3 text-sm"><span class="truncate">{{ $categoryScore['category'] }}</span><span class="shrink-0 font-semibold tabular-nums">{{ number_format($categoryScore['score'] / 100, 2) }} / {{ number_format($categoryScore['max'] / 100, 2) }}</span></div>
                            @endforeach
                        </section>
                        @if (($attemptSettings['final_correction'] ?? false) && $finalSnapshot !== [])
                            <section class="space-y-3">
                                <h3 class="font-semibold">{{ __('ui.quiz_answer_review') }}</h3>
                                @foreach ($finalSnapshot['questions'] as $reviewIndex => $reviewQuestion)
                                    @php(
    $reviewSelectedLabels = collect($reviewQuestion['choices'])->whereIn('id', $reviewQuestion['selected_answers'] ?? [])->pluck('label')->all()
)
                                    @php($reviewCorrectLabels = collect($reviewQuestion['correct_answers_display'] ?? $reviewQuestion['correct_answers'])->map(fn ($id) => collect($reviewQuestion['choices'])->firstWhere('id', (string) $id)['label'] ?? null)->filter()->values()->all())
                                    <article class="space-y-2 rounded-xl border border-dark/10 p-3">
                                        <p class="text-xs font-semibold text-dark/60">{{ $reviewQuestion['category'] }}
                                            ·
                                            {{ __('ui.quiz_progress', ['current' => $reviewIndex + 1, 'total' => $resultTotalQuestions]) }}
                                        </p>
                                        <p class="whitespace-pre-wrap text-sm font-medium">{{ \App\Support\Quiz\QuizTextFormatter::render((string) $reviewQuestion['prompt'], null, $reviewQuestion['images']['prompt'] ?? []) }}</p>
                                        <ul class="space-y-1 text-sm">
                                            @foreach ($reviewQuestion['choices'] as $reviewChoice)
                                                <li class="whitespace-pre-wrap">{{ $reviewChoice['label'] }}. {{ \App\Support\Quiz\QuizTextFormatter::render((string) $reviewChoice['text'], null, $reviewQuestion['images']['choices'][$reviewChoice['id']] ?? []) }}</li>
                                            @endforeach
                                        </ul>
                                        <p class="text-sm">{{ __('ui.quiz_your_answer') }}:
                                            {{ $reviewSelectedLabels === [] ? '—' : implode(', ', $reviewSelectedLabels) }}
                                        </p>
                                        <p class="text-sm">{{ __('ui.quiz_correct_answer') }}:
                                            {{ implode(', ', $reviewCorrectLabels) }}</p>
                                        <p
                                            class="text-sm font-semibold {{ $reviewQuestion['is_correct'] ? 'user-text-color-control' : 'text-red-700' }}">
                                            {{ $reviewQuestion['is_correct'] ? __('ui.quiz_correct') : __('ui.quiz_wrong') }}
                                            · {{ __('ui.quiz_points_earned') }}:
                                            {{ $reviewQuestion['points_earned'] }} / {{ $reviewQuestion['points'] }}
                                        </p>
                                        @if ($reviewQuestion['explanation'] !== '')
                                            <p class="whitespace-pre-wrap rounded-lg bg-light/60 p-2 text-sm">{{ \App\Support\Quiz\QuizTextFormatter::render(str_ireplace('@jawaban', implode(', ', $reviewCorrectLabels), (string) $reviewQuestion['explanation']), null, $reviewQuestion['images']['explanation'] ?? []) }}</p>
                                        @endif
                                    </article>
                                @endforeach
                            </section>
                        @endif
                    @endif
                    <div class="grid grid-cols-2 gap-3">
                        <div class="rounded-xl bg-light/50 p-3">
                            <p class="text-xs text-dark/60">{{ __('ui.quiz_result_duration_label') }}</p>
                            <p class="mt-1 text-sm font-semibold text-dark">
                                {{ __('ui.quiz_result_time_format', ['minutes' => intdiv($resultElapsedSeconds, 60), 'seconds' => $resultElapsedSeconds % 60]) }}
                            </p>
                        </div>
                        <div class="rounded-xl bg-light/50 p-3">
                            <p class="text-xs text-dark/60">{{ __('ui.quiz_result_accuracy_label') }}</p>
                            <p class="mt-1 text-sm font-semibold text-dark">{{ $resultAccuracy }}%</p>
                        </div>
                    </div>
                    <div
                        class="flex items-center justify-between gap-3 rounded-xl border border-dark/10 px-3 py-2.5 text-sm">
                        <span class="text-dark/60">{{ __('ui.quiz_duration') }}</span>
                        <span
                            class="font-medium text-dark">{{ __('ui.quiz_intro_duration', ['minutes' => $quizDurationMinutes ?? $playingQuiz->duration_minutes]) }}</span>
                    </div>
                    <div class="flex justify-center pt-1">
                        <button type="button" wire:click="showQuizRanking({{ $playingQuiz->id }})"
                            title="{{ __('ui.quiz_ranking') }}" aria-label="{{ __('ui.quiz_ranking') }}"
                            class="grid size-11 place-items-center rounded-xl bg-light text-dark"><x-icon
                                name="trophy" class="size-5" /></button>
                    </div>
                </section>
