            <section class="card-3d space-y-4 rounded-2xl bg-white p-5">
                <div class="flex items-center gap-3">
                    <button type="button"
                        wire:click="{{ $historyAttempt ? 'closeAttemptHistory' : 'closeQuizHistory' }}"
                        title="{{ __('ui.quiz_back') }}" aria-label="{{ __('ui.quiz_back') }}"
                        class="grid size-10 shrink-0 place-items-center rounded-xl bg-light text-dark"><x-icon
                            name="back" class="size-5" /></button>
                    <div class="min-w-0">
                        <h2 class="font-semibold">{{ __('ui.quiz_history') }}</h2>
                        <p class="truncate text-xs text-dark/60">{{ $historyQuiz?->title }}</p>
                    </div>
                </div>
                @if ($historyAttempt)
                    <div class="rounded-xl bg-light/60 p-3">
                        <p class="text-xs text-dark/60">
                            {{ __('ui.quiz_attempt_number', ['number' => $historyAttempt->id]) }}</p>
                        <p class="mt-1 text-2xl font-bold tabular-nums">
                            {{ $historyAttempt->score_points !== null ? number_format((float) $historyAttempt->score_points, 2) . ' / ' . number_format((float) $historyAttempt->max_score_points, 2) : $historyAttempt->score . ' / ' . $historyAttempt->total_questions }}
                        </p>
                    </div>
                    @if (is_array($historyAttempt->result_snapshot) && isset($historyAttempt->result_snapshot['category_scores']))
                        <section class="space-y-2 rounded-xl bg-light/50 p-3">
                            <h3 class="text-sm font-semibold">{{ __('ui.quiz_category_results') }}</h3>
                            @foreach ($historyAttempt->result_snapshot['category_scores'] as $historyCategoryScore)
                                <div class="flex justify-between gap-3 text-sm">
                                    <span>{{ $historyCategoryScore['category'] }}</span><span
                                        class="font-semibold tabular-nums">{{ $historyCategoryScore['score'] }} /
                                        {{ $historyCategoryScore['max'] }}</span>
                                </div>
                            @endforeach
                        </section>
                    @endif
                    @if (is_array($historyAttempt->result_snapshot) && isset($historyAttempt->result_snapshot['questions']))
                        @foreach ($historyAttempt->result_snapshot['questions'] as $historyQuestionIndex => $historyQuestion)
                            @php(
    $historySelectedLabels = collect($historyQuestion['choices'])->whereIn('id', $historyQuestion['selected_answers'] ?? [])->pluck('label')->all()
)
                            @php(
    $historyCorrectLabels = collect($historyQuestion['correct_answers_display'] ?? $historyQuestion['correct_answers'] ?? [])->map(fn ($id) => collect($historyQuestion['choices'])->firstWhere('id', (string) $id)['label'] ?? null)->filter()->values()->all()
)
                            <article class="space-y-2 rounded-xl border border-dark/10 p-3">
                                <p class="text-xs font-semibold text-dark/60">{{ $historyQuestion['category'] }} ·
                                    {{ __('ui.quiz_progress', ['current' => $historyQuestionIndex + 1, 'total' => count($historyAttempt->result_snapshot['questions'])]) }}
                                </p>
                                <p class="whitespace-pre-wrap text-sm font-medium">{{ \App\Support\Quiz\QuizTextFormatter::render((string) $historyQuestion['prompt'], null, $historyQuestion['images']['prompt'] ?? []) }}</p>
                                <ul class="space-y-1 text-sm">
                                    @foreach ($historyQuestion['choices'] as $historyChoice)
                                        <li class="whitespace-pre-wrap">{{ $historyChoice['label'] }}. {{ \App\Support\Quiz\QuizTextFormatter::render((string) $historyChoice['text'], null, $historyQuestion['images']['choices'][$historyChoice['id']] ?? []) }}</li>
                                    @endforeach
                                </ul>
                                <p class="text-sm">{{ __('ui.quiz_your_answer') }}:
                                    {{ $historySelectedLabels === [] ? '—' : implode(', ', $historySelectedLabels) }}
                                </p>
                                <p class="text-sm">{{ __('ui.quiz_correct_answer') }}:
                                    {{ implode(', ', $historyCorrectLabels) }}</p>
                                <p class="text-sm font-semibold {{ $historyQuestion['is_correct'] ? 'user-text-color-control' : 'text-red-700' }}">
                                    {{ $historyQuestion['is_correct'] ? __('ui.quiz_correct') : __('ui.quiz_wrong') }}
                                    · {{ __('ui.quiz_points_earned') }}: {{ $historyQuestion['points_earned'] }} /
                                    {{ $historyQuestion['points'] }}</p>
                                @if ($historyQuestion['explanation'] !== '')
                                    <p class="whitespace-pre-wrap rounded-lg bg-light/60 p-2 text-sm">{{ \App\Support\Quiz\QuizTextFormatter::render(str_ireplace('@jawaban', implode(', ', $historyCorrectLabels), (string) $historyQuestion['explanation']), null, $historyQuestion['images']['explanation'] ?? []) }}</p>
                                @endif
                            </article>
                        @endforeach
                    @endif
                @elseif ($historyAttempts->isEmpty())
                    <p class="rounded-xl bg-light/60 p-3 text-sm text-dark/60">{{ __('ui.quiz_no_history') }}</p>
                @else
                    <div class="space-y-2">
                        @foreach ($historyAttempts as $historyIndex => $attempt)
                            <button type="button" wire:click="showAttemptHistory({{ $attempt->id }})"
                                class="flex w-full items-center justify-between gap-3 rounded-xl border border-dark/10 p-3 text-left hover:bg-light/50">
                                <span
                                    class="text-sm font-medium">{{ __('ui.quiz_attempt_number', ['number' => $historyAttempts->count() - $historyIndex]) }}</span>
                                <span
                                    class="shrink-0 text-sm tabular-nums">{{ $attempt->score_points !== null ? number_format((float) $attempt->score_points, 2) . ' / ' . number_format((float) $attempt->max_score_points, 2) : $attempt->score . ' / ' . $attempt->total_questions }}</span>
                            </button>
                        @endforeach
                    </div>
                @endif
            </section>
