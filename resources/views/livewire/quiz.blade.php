<x-screen :title="$activeQuizId && $playingQuiz ? null : __('ui.quiz_title')" :subtitle="$activeQuizId && $playingQuiz ? null : __('ui.quiz_subtitle')" :variant="$activeQuizId && $playingQuiz ? 'quiz-game' : 'default'" :exit-to-more="true">
    <div x-on:quiz-game-started.window="requestAnimationFrame(() => { window.scrollTo(0, 0); document.querySelector('[data-screen-variant=quiz-game]')?.scrollTo(0, 0); })"
        @if (!$activeQuizId && !$showingHistory && !$editingId && !$advancedQuizImport && !$pastingText)
        wire:poll.5s
        @endif
        class="{{ $activeQuizId && $playingQuiz ? 'flex min-h-0 flex-1 flex-col' : 'space-y-5' }}">
        @if (session('status'))
            <p role="status" class="rounded-xl bg-emerald-100 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}
            </p>
        @endif

        @if (!$activeQuizId && $pendingTeamInvitationCount > 0)
            <a href="{{ route('quiz.teams') }}" wire:navigate
                class="flex items-center justify-between gap-3 rounded-2xl border border-nav/15 bg-white px-4 py-3 text-sm font-semibold text-nav shadow-sm">
                <span>{{ __('ui.quiz_team_invitation_notice', ['count' => $pendingTeamInvitationCount]) }}</span>
                <span
                    class="grid size-7 shrink-0 place-items-center rounded-full bg-red-600 text-xs text-white">{{ $pendingTeamInvitationCount }}</span>
            </a>
        @endif

        @if ($showingHistory)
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
        @elseif ($showingGlobalRanking)
            <section class="card-3d space-y-4 rounded-2xl bg-white p-5">
                <div class="flex items-center justify-between gap-3">
                    <div class="flex min-w-0 items-center gap-3">
                        <button type="button" wire:click="backToLibrary" title="{{ __('ui.quiz_back') }}"
                            aria-label="{{ __('ui.quiz_back') }}"
                            class="grid size-10 shrink-0 place-items-center rounded-xl bg-light text-dark transition hover:bg-dark/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-nav"><x-icon
                                name="back" class="size-5" /></button>
                        <div class="min-w-0">
                            <h2 class="font-semibold">{{ __('ui.quiz_global_ranking') }}</h2>
                            <p class="mt-1 text-xs text-dark/60">{{ __('ui.quiz_global_ranking_hint') }}</p>
                        </div>
                    </div>
                    @if ($globalPlayerRank !== false && $globalPlayerRank !== null)
                        <span
                            class="rounded-full bg-light px-3 py-1 text-xs font-semibold">#{{ $globalPlayerRank + 1 }}</span>
                    @endif
                </div>
                @if ($globalLeaderboard->isEmpty())
                    <p class="rounded-xl bg-light/60 p-3 text-sm text-dark/60">{{ __('ui.quiz_global_ranking_empty') }}
                    </p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[360px] border-collapse text-left text-xs">
                            <thead>
                                <tr class="border-b border-dark/10 text-dark/50">
                                    <th class="py-2 pr-2">{{ __('ui.quiz_rank') }}</th>
                                    <th class="py-2 pr-2">{{ __('ui.quiz_player') }}</th>
                                    <th class="py-2 text-right">{{ __('ui.quiz_global_score') }}</th>
                                    <th class="py-2 text-right">{{ __('ui.quiz_average_rank') }}</th>
                                    <th class="py-2 text-right">{{ __('ui.quiz_completed_quizzes') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($globalLeaderboard as $index => $player)
                                    <tr wire:key="quiz-global-rank-{{ $player->user_id }}"
                                        class="border-b border-dark/5 {{ (int) $player->user_id === (int) auth()->id() ? 'bg-light/70 font-semibold' : '' }}">
                                        <td class="py-2.5 pr-2">{{ $index + 1 }}</td>
                                        <td class="max-w-32 py-2.5 pr-2"><span class="block truncate">{{ $player->display_name ?? $player->name }} @if ((int) $player->user_id === (int) auth()->id())
                                                <span class="text-[10px] text-dark/50">({{ __('ui.quiz_you') }})</span>
                                            @endif</span>@if (($player->display_name ?? $player->name) !== $player->name)<span class="block truncate text-[10px] text-dark/50">{{ $player->name }}</span>@endif
                                        </td>
                                        <td class="py-2.5 text-right tabular-nums">
                                            {{ number_format($player->average_percentile, 1) }}%</td>
                                        <td class="py-2.5 text-right tabular-nums">
                                            {{ number_format($player->average_rank, 2) }}</td>
                                        <td class="py-2.5 text-right tabular-nums">{{ $player->quiz_count }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        @elseif ($activeQuizId && $playingQuiz)
            @if ($quizFinished)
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
            @elseif ($playingQuestion)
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
                </section>
            @endif
            @if ($showQuestionReviewPrompt)
                <div class="fixed user-text-color-control inset-0 z-[80] flex items-center justify-center bg-black/50 py-4"
                    wire:keydown.escape.window="closeQuestionReviewPrompt">
                    <section role="alertdialog" aria-modal="true" aria-labelledby="quiz-review-prompt-title"
                        aria-describedby="quiz-review-prompt-description"
                        class="mx-4 w-[calc(100%-2rem)] max-w-[390px] space-y-4 rounded-3xl bg-white p-5 shadow-2xl"
                        wire:click.stop>
                        <div class="space-y-2">
                            <h2 id="quiz-review-prompt-title" class="text-lg font-semibold">
                                {{ __('ui.quiz_review_prompt_title') }}</h2>
                            <p id="quiz-review-prompt-description" class="text-sm text-dark/75">
                                {{ __('ui.quiz_review_prompt_message') }}</p>
                        </div>
                        <div class="flex gap-2">
                            <button type="button" wire:click="closeQuestionReviewPrompt"
                                class="user-text-color-control button-secondary min-h-11 flex-1 px-4 text-sm font-semibold">{{ __('ui.quiz_review_prompt_back') }}</button>
                            <button type="button" wire:click="continueQuestionReview"
                                class="btn min-h-11 flex-1 px-4 text-sm font-semibold">{{ __('ui.quiz_review_prompt_continue') }}</button>
                        </div>
                    </section>
                </div>
            @endif
        @elseif ($editingId || count($questions) > 0 || $extractedText !== '' || $pastingText || $advancedQuizImport)
            <section class="space-y-4">
                <div class="flex items-center gap-3">
                    <button type="button" wire:click="resetEditor" title="{{ __('ui.quiz_back') }}"
                        aria-label="{{ __('ui.quiz_back') }}"
                        class="grid size-10 shrink-0 place-items-center rounded-xl bg-light text-dark"><x-icon
                            name="back" class="size-5" /></button>
                    <h2 class="font-semibold">{{ $editingId ? __('ui.quiz_edit') : __('ui.quiz_create') }}</h2>
                </div>

                @if ($extractedText !== '' && !($pastingText && $questions === []))
                    <details class="rounded-xl bg-white/70 p-3">
                        <summary class="cursor-pointer text-sm font-medium">{{ __('ui.quiz_extracted_text') }}
                        </summary>
                        <textarea id="quiz-extracted-text" name="extracted_text" wire:model="extractedText" rows="8"
                            data-quiz-token-input data-quiz-token-suggestion-label="{{ __('ui.quiz_token_suggestion_label') }}"
                            data-quiz-token-label="{{ __('ui.quiz_token_answer') }}" data-quiz-token-description="{{ __('ui.quiz_token_answer_description') }}"
                            data-quiz-token-image="{{ __('ui.quiz_token_image') }}" data-quiz-token-image-description="{{ __('ui.quiz_token_image_description') }}"
                            data-quiz-token-input data-quiz-token-suggestion-label="{{ __('ui.quiz_token_suggestion_label') }}"
                            data-quiz-token-label="{{ __('ui.quiz_token_answer') }}"
                            data-quiz-token-description="{{ __('ui.quiz_token_answer_description') }}"
                            class="user-text-color-control mt-3 w-full rounded-xl border border-dark/15 bg-white p-3 text-sm"
                            aria-label="{{ __('ui.quiz_extracted_text') }}"></textarea>
                        <div wire:ignore data-quiz-token-menu="quiz-extracted-text"></div>
                        <div wire:ignore data-quiz-token-menu="quiz-extracted-text"></div>
                        <button type="button" wire:click="parseExtractedText" wire:loading.attr="disabled"
                            wire:target="parseExtractedText"
                            class="mt-2 rounded-xl bg-light px-3 py-2 text-sm font-medium text-dark disabled:opacity-50">{{ __('ui.quiz_reextract_text') }}</button>
                        @error('extractedText')
                            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </details>
                @endif

                @if ($advancedQuizImport)
                    <form wire:submit="saveQuiz" class="space-y-4">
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
                        @if ($advancedWarnings !== [])
                            <section role="status"
                                class="space-y-1 rounded-xl bg-amber-50 p-3 text-sm text-amber-900">
                                <h3 class="font-semibold">{{ __('ui.quiz_import_warnings') }}</h3>
                                @foreach ($advancedWarnings as $warning)
                                    <p>{{ $warning }}</p>
                                @endforeach
                            </section>
                        @endif
                        <div x-data="{ openCategory: null, openQuestion: null, openMenu: null }" class="space-y-4">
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
                                        @endforeach
                                        <button type="button"
                                            wire:click="addAdvancedQuestion({{ $categoryIndex }})"
                                            class="inline-flex items-center gap-2 rounded-xl bg-light px-3 py-2 text-sm font-medium text-dark"><x-icon
                                                name="plus"
                                                class="size-4" />{{ __('ui.quiz_add_question_short') }}</button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        <button type="button" wire:click="addAdvancedCategory"
                            class="card-3d w-full rounded-xl bg-white px-4 py-3 text-sm font-semibold text-dark">{{ __('ui.quiz_add_category') }}</button>
                        <div
                            class="sticky bottom-[88px] z-30 flex items-center gap-2 rounded-2xl bg-mint/95 p-3 shadow-[0_-8px_24px_rgba(5,34,36,.1)] backdrop-blur">
                            <button type="button" wire:click="syncExtractedTextFromAdvancedQuiz"
                                wire:loading.attr="disabled" wire:target="syncExtractedTextFromAdvancedQuiz"
                                aria-label="{{ __('ui.quiz_sync_extracted_text') }}"
                                title="{{ __('ui.quiz_sync_extracted_text') }}"
                                class="grid size-11 shrink-0 place-items-center rounded-xl bg-light text-dark disabled:opacity-50"><x-icon
                                    name="refresh" class="size-5" wire:loading.class="animate-spin"
                                    wire:target="syncExtractedTextFromAdvancedQuiz" /></button>
                            <button type="submit" wire:loading.attr="disabled" wire:target="saveQuiz"
                                class="btn min-h-11 flex-1 disabled:opacity-50">{{ __('ui.quiz_save') }}</button>
                        </div>
                    </form>
                @elseif ($pastingText && $questions === [])
                    <div class="space-y-3 rounded-2xl bg-white p-4">
                        <h3 class="font-semibold">{{ __('ui.quiz_paste_text_title') }}</h3>
                        <p class="text-sm text-dark user-text-color-control/80">{{ __('ui.quiz_paste_text_hint') }}
                        </p>
                        <div x-data="{
                            copied: false,
                            copyLabel: @js(__('ui.quiz_copy_ai_template')),
                            copiedLabel: @js(__('ui.quiz_copied')),
                            async copyTemplate() {
                                const text = this.$refs.template.textContent.trim();
                                try {
                                    if (navigator.clipboard?.writeText) { await navigator.clipboard.writeText(text); } else {
                                        const temporary = document.createElement('textarea');
                                        temporary.id = 'quiz-ai-template-copy-buffer';
                                        temporary.name = 'quiz_ai_template_copy_buffer';
                                        temporary.value = text;
                                        temporary.style.position = 'fixed';
                                        temporary.style.opacity = '0';
                                        document.body.appendChild(temporary);
                                        temporary.select();
                                        const copied = document.execCommand('copy');
                                        temporary.remove();
                                        if (!copied) throw new Error('copy_failed');
                                    }
                                    this.copied = true;
                                    window.setTimeout(() => this.copied = false, 1800);
                                } catch (_) { this.copied = false; }
                            }
                        }" class="space-y-2">
                            <div class="flex justify-end">
                                <button type="button" x-on:click="copyTemplate()"
                                    x-bind:aria-label="copied ? copiedLabel : copyLabel"
                                    class="inline-flex items-center gap-2 rounded-xl bg-light px-3 py-2 text-xs font-medium text-dark"
                                    aria-live="polite"><x-icon name="copy" class="size-4" /><span
                                        x-text="copied ? copiedLabel : copyLabel">{{ __('ui.quiz_copy_ai_template') }}</span></button>
                            </div>
                            <pre x-ref="template" class="max-h-24 overflow-auto whitespace-pre-wrap rounded-xl bg-light/70 p-3 text-xs text-dark">{{ __('ui.quiz_paste_text_example')."\n\n".__('ui.quiz_ai_image_placeholder_rule') }}</pre>
                        </div>
                        <textarea id="quiz-pasted-text" name="extracted_text" wire:model="extractedText" rows="14" maxlength="150000"
                            data-quiz-token-input data-quiz-token-suggestion-label="{{ __('ui.quiz_token_suggestion_label') }}"
                            data-quiz-token-label="{{ __('ui.quiz_token_answer') }}" data-quiz-token-description="{{ __('ui.quiz_token_answer_description') }}"
                            data-quiz-token-image="{{ __('ui.quiz_token_image') }}" data-quiz-token-image-description="{{ __('ui.quiz_token_image_description') }}"
                            placeholder="{{ __('ui.quiz_paste_text_placeholder') }}"
                            data-quiz-token-input data-quiz-token-suggestion-label="{{ __('ui.quiz_token_suggestion_label') }}"
                            data-quiz-token-label="{{ __('ui.quiz_token_answer') }}"
                            data-quiz-token-description="{{ __('ui.quiz_token_answer_description') }}"
                            class="w-full rounded-xl border border-dark/15 bg-white p-3 text-sm"></textarea>
                        <div wire:ignore data-quiz-token-menu="quiz-pasted-text"></div>
                        @error('extractedText')
                            <p class="text-sm text-red-600">{{ $message }}</p>
                        @enderror
                        <button type="button" wire:click="parseExtractedText" wire:loading.attr="disabled"
                            wire:target="parseExtractedText"
                            class="btn w-full disabled:opacity-50">{{ __('ui.quiz_parse_text_button') }}</button>
                    </div>
                @else
                    <form wire:submit="saveQuiz" class="space-y-4" x-data="{
                        copied: false,
                        copyLabel: @js(__('ui.quiz_copy_text')),
                        copiedLabel: @js(__('ui.quiz_copied')),
                        titlePrefix: @js(__('ui.quiz_name')),
                        descriptionPrefix: @js(__('ui.quiz_description')),
                        durationPrefix: @js(__('ui.quiz_duration')),
                        answerPrefix: @js(__('ui.quiz_copy_answer_prefix')),
                        explanationPrefix: @js(__('ui.quiz_copy_explanation_prefix')),
                        async copyAsText(form) {
                            const questions = [...form.querySelectorAll('[data-quiz-copy-question]')];
                            const questionText = questions.map((question, index) => {
                                const encodedSnapshot = atob(question.dataset.quizCopySnapshot);
                                const snapshot = JSON.parse(new TextDecoder().decode(Uint8Array.from(encodedSnapshot, character => character.charCodeAt(0))));
                                const promptInput = question.querySelector('[data-quiz-copy-live-prompt]');
                                const prompt = (promptInput ? promptInput.value : snapshot.prompt).trim();
                                const lines = [`${index + 1}. ${prompt}`];
                                const liveChoices = [...question.querySelectorAll('[data-quiz-copy-live-choice]')];
                                const choices = liveChoices.length ?
                                    liveChoices.map(choice => [choice.dataset.quizCopyLiveChoice, choice.value]) :
                                    Object.entries(snapshot.choices);
                                choices.forEach(([letter, choice]) => {
                                    const value = choice.trim();
                                    if (value) lines.push(`${letter}. ${value}`);
                                });
                                const liveAnswers = [...question.querySelectorAll('[data-quiz-copy-live-answer]')];
                                const answers = liveAnswers.length ?
                                    liveAnswers.filter(answer => answer.checked).map(answer => answer.value) :
                                    snapshot.answers;
                                if (answers.length) lines.push(`${this.answerPrefix}: ${answers.join(', ')}`);
                                const explanationInput = question.querySelector('[data-quiz-copy-live-explanation]');
                                const explanation = (explanationInput ? explanationInput.value : snapshot.explanation).trim();
                                if (explanation) lines.push(`${this.explanationPrefix}: ${explanation}`);
                                return lines.join('\n');
                            }).join('\n\n');
                            const metadata = [];
                            const title = form.querySelector('[data-quiz-copy-title]')?.value.trim() || '';
                            const description = form.querySelector('[data-quiz-copy-description]')?.value.trim().replace(/\s+/g, ' ') || '';
                            const duration = form.querySelector('[data-quiz-copy-duration]')?.value.trim() || '';
                            const questionNavigation = form.querySelector('[data-quiz-copy-question-navigation]')?.checked || false;
                            if (title) metadata.push(`${this.titlePrefix}: ${title}`);
                            if (description) metadata.push(`${this.descriptionPrefix}: ${description}`);
                            if (duration) metadata.push(`${this.durationPrefix}: ${duration}`);
                            if (questionNavigation) metadata.push('Navigasi nomor soal: Ya');
                            const text = metadata.length ? `${metadata.join('\n')}\n\n${questionText}` : questionText;
                            try {
                                if (navigator.clipboard?.writeText) {
                                    await navigator.clipboard.writeText(text);
                                } else {
                                    const temporary = document.createElement('textarea');
                                    temporary.id = 'quiz-copy-buffer';
                                    temporary.value = text;
                                    temporary.style.position = 'fixed';
                                    temporary.style.opacity = '0';
                                    document.body.appendChild(temporary);
                                    temporary.select();
                                    const successful = document.execCommand('copy');
                                    temporary.remove();
                                    if (!successful) throw new Error('copy_failed');
                                }
                                this.copied = true;
                                setTimeout(() => this.copied = false, 1800);
                            } catch (_) {
                                this.copied = false;
                            }
                        }
                    }">
                        @if ($editingId)
                            <div class="flex justify-between gap-2">
                                <button type="button" wire:click="convertLegacyQuizToCategorized"
                                    class="rounded-xl bg-light px-3 py-2 text-xs font-medium text-dark">{{ __('ui.quiz_convert_to_categories') }}</button>
                                <button type="button" x-on:click="copyAsText($el.closest('form'))"
                                    x-bind:title="copied ? copiedLabel : copyLabel"
                                    x-bind:aria-label="copied ? copiedLabel : copyLabel"
                                    class="grid size-10 place-items-center rounded-xl bg-light text-dark"><x-icon
                                        name="copy" class="size-4" /></button>
                                <span class="sr-only" role="status" x-cloak x-show="copied"
                                    x-text="copiedLabel"></span>
                            </div>
                        @endif
                        <label class="block text-sm font-medium">{{ __('ui.quiz_name') }}
                            <input id="quiz-editor-title" name="title" wire:model="title" data-quiz-copy-title
                                maxlength="120"
                                class="mt-1 w-full rounded-xl border border-dark/15 bg-white px-3 py-3 text-sm">
                            @error('title')
                                <span class="mt-1 block text-red-600">{{ $message }}</span>
                            @enderror
                        </label>
                        <label class="block text-sm font-medium">{{ __('ui.quiz_description') }}
                            <textarea id="quiz-editor-description" name="description" wire:model="description" data-quiz-copy-description
                                rows="3" maxlength="1000" placeholder="{{ __('ui.quiz_description_placeholder') }}"
                                class="mt-1 w-full rounded-xl border border-dark/15 bg-white p-3 text-sm"></textarea>
                            @error('description')
                                <span class="mt-1 block text-red-600">{{ $message }}</span>
                            @enderror
                        </label>
                        <label class="block text-sm font-medium">{{ __('ui.quiz_duration') }}
                            <input id="quiz-editor-duration" name="duration_minutes" wire:model="durationMinutes"
                                data-quiz-copy-duration type="number" min="1" max="180" required
                                class="mt-1 w-full rounded-xl border border-dark/15 bg-white px-3 py-3 text-sm">
                            <span class="mt-1 block text-xs text-dark/60">{{ __('ui.quiz_duration_hint') }}</span>
                            @error('durationMinutes')
                                <span class="mt-1 block text-red-600">{{ $message }}</span>
                            @enderror
                        </label>
                        <label class="flex items-center gap-2 rounded-xl bg-white p-3 text-sm"><input
                                id="quiz-editor-number-navigation" name="question_number_navigation" type="checkbox"
                                wire:model="questionNumberNavigation" data-quiz-copy-question-navigation
                                class="accent-emerald-600">{{ __('ui.quiz_question_number_navigation') }}</label>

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

                        @error('questions')
                            <p class="text-sm text-red-600">{{ $message }}</p>
                        @enderror
                        <div
                            class="sticky bottom-[88px] z-30 -mx-2 mt-4 flex items-center gap-3 rounded-2xl bg-mint/95 p-3 shadow-[0_-8px_24px_rgba(5,34,36,.1)] backdrop-blur">
                            <button type="button" wire:click="addQuestion"
                                title="{{ __('ui.quiz_add_question') }}"
                                aria-label="{{ __('ui.quiz_add_question') }}"
                                class="grid size-11 shrink-0 place-items-center rounded-xl border border-dark/15 bg-white text-dark"><x-icon
                                    name="plus" class="size-5" /></button>
                            <button type="submit" wire:loading.attr="disabled" wire:target="saveQuiz"
                                class="btn min-h-11 flex-1 disabled:opacity-50">{{ __('ui.quiz_save') }}</button>
                        </div>
                    </form>
                @endif
            </section>
        @else
            <section class="card-3d space-y-4 rounded-2xl bg-white p-4">
                <nav class="flex items-center gap-2" aria-label="{{ __('ui.quiz_import_title') }}">
                    <button type="button" wire:click="toggleImportPanel('text')"
                        title="{{ __('ui.quiz_create_from_text') }}"
                        aria-label="{{ __('ui.quiz_create_from_text') }}"
                        aria-expanded="{{ $activeImportPanel === 'text' ? 'true' : 'false' }}"
                        class="grid size-12 place-items-center rounded-2xl {{ $activeImportPanel === 'text' ? 'bg-dark text-white' : 'card-3d bg-white text-dark' }}"><x-icon
                            name="language" class="size-5" /></button>
                    <button type="button" wire:click="toggleImportPanel('manual')"
                        title="{{ __('ui.quiz_create_manual') }}" aria-label="{{ __('ui.quiz_create_manual') }}"
                        aria-expanded="{{ $activeImportPanel === 'manual' ? 'true' : 'false' }}"
                        class="grid size-12 place-items-center rounded-2xl {{ $activeImportPanel === 'manual' ? 'bg-dark text-white' : 'card-3d bg-white text-dark' }}"><x-icon
                            name="edit" class="size-5" /></button>
                </nav>
                @if ($activeImportPanel === 'text')
                    <section class="card-3d rounded-2xl bg-white p-4">
                        <h2 class="text-sm font-semibold text-dark">{{ __('ui.quiz_create_from_text') }}</h2>
                        <p class="user-text-color-control mt-1 text-sm leading-relaxed text-dark/65">
                            {{ __('ui.quiz_create_from_text_hint') }}</p>
                        <button type="button" wire:click="startTextImport"
                            class="btn mt-3 w-full">{{ __('ui.quiz_paste_text_title') }}</button>
                    </section>
                @elseif ($activeImportPanel === 'manual')
                    <section class="card-3d rounded-2xl bg-white p-4">
                        <h2 class="text-sm font-semibold text-dark">{{ __('ui.quiz_create_manual') }}</h2>
                        <p class="user-text-color-control mt-1 text-sm leading-relaxed text-dark/65">
                            {{ __('ui.quiz_create_manual_hint') }}
                        </p>
                        <div class="mt-3 grid gap-2">
                            <button type="button" wire:click="newQuiz"
                                class="btn w-full">{{ __('ui.quiz_create_legacy_manual') }}</button>
                            <button type="button" wire:click="newCategorizedQuiz"
                                class="card-3d w-full rounded-xl bg-white px-4 py-3 text-sm font-semibold text-dark">{{ __('ui.quiz_create_categorized_manual') }}</button>
                        </div>
                    </section>
                @endif
            </section>

            <section class="space-y-3">
                <div class="flex items-center justify-between gap-3">
                    @if ($showingAllQuizzes)
                        <div class="flex min-w-0 items-center gap-3">
                            <button type="button" wire:click="showQuizLibrary" title="{{ __('ui.quiz_back') }}"
                                aria-label="{{ __('ui.quiz_back') }}"
                                class="grid size-10 shrink-0 place-items-center rounded-xl bg-light text-dark"><x-icon
                                    name="back" class="size-5" /></button>
                            <h2 class="font-semibold">{{ __('ui.quiz_all') }}</h2>
                        </div>
                    @else
                        <h2 class="font-semibold">{{ __('ui.quiz_my_quizzes') }}</h2>
                        <div class="flex gap-2">
                            <a href="{{ route('quiz.teams') }}" wire:navigate title="{{ __('ui.quiz_teams') }}"
                                aria-label="{{ __('ui.quiz_teams') }}"
                                class="grid size-10 shrink-0 place-items-center rounded-2xl card-3d bg-white text-dark"><x-icon
                                    name="team" data-quiz-action-icon="team" class="size-5" /></a>
                            <button type="button" wire:click="toggleImportPanel('room')"
                                title="{{ $unfinishedActiveRoomCount > 0 ? __('ui.quiz_room_unfinished_count', ['count' => $unfinishedActiveRoomCount]) : __('ui.quiz_room_join') }}"
                                aria-label="{{ $unfinishedActiveRoomCount > 0 ? __('ui.quiz_room_unfinished_count', ['count' => $unfinishedActiveRoomCount]) : __('ui.quiz_room_join') }}"
                                aria-expanded="{{ $activeImportPanel === 'room' ? 'true' : 'false' }}"
                                class="relative grid size-10 shrink-0 place-items-center rounded-2xl {{ $activeImportPanel === 'room' ? 'bg-dark text-white' : 'card-3d bg-white text-dark' }}"><x-icon
                                    name="link" data-quiz-action-icon="room" class="size-5" />
                                @if ($unfinishedActiveRoomCount > 0)
                                    <span data-room-unfinished-count="{{ $unfinishedActiveRoomCount }}"
                                        class="absolute -right-1 -top-1 grid min-h-4 min-w-4 place-items-center rounded-full bg-red-600 px-1 text-[9px] font-bold text-white">{{ $unfinishedActiveRoomCount > 99 ? '99+' : $unfinishedActiveRoomCount }}</span>
                                @endif
                            </button>
                            <button type="button" wire:click="showGlobalRanking"
                                title="{{ __('ui.quiz_global_ranking') }}"
                                aria-label="{{ __('ui.quiz_global_ranking') }}"
                                class="grid size-10 shrink-0 place-items-center rounded-2xl card-3d bg-white text-dark"><x-icon
                                    name="trophy" class="size-5" /></button>
                        </div>
                    @endif
                </div>
                @if (!$showingAllQuizzes && $activeImportPanel === 'room')
                    <section class="card-3d space-y-3 rounded-2xl bg-white p-4">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <h2 class="font-semibold">{{ __('ui.quiz_room_join') }}</h2>
                                <p class="text-xs text-dark/60">{{ __('ui.quiz_room_join_hint') }}</p>
                            </div><a href="{{ route('quiz.rooms') }}" wire:navigate
                                class="user-text-color-control button-secondary relative grid min-h-9 place-items-center rounded-lg px-3 text-xs">{{ __('ui.quiz_rooms_title') }}
                                @if ($unfinishedActiveRoomCount > 0)
                                    <span data-room-unfinished-count="{{ $unfinishedActiveRoomCount }}"
                                        aria-hidden="true"
                                        class="absolute -right-1 -top-1 grid min-h-4 min-w-4 place-items-center rounded-full bg-red-600 px-1 text-[9px] font-bold text-white">{{ $unfinishedActiveRoomCount > 99 ? '99+' : $unfinishedActiveRoomCount }}</span>
                                @endif
                            </a>
                        </div>
                        <form wire:submit="joinRoom" class="flex gap-2"><input id="quiz-room-token" name="roomInput"
                                wire:model="roomInput" autocomplete="off"
                                placeholder="{{ __('ui.quiz_room_token_placeholder') }}"
                                class="user-text-color-control min-w-0 flex-1 rounded-xl border border-dark/15 bg-white px-3 py-2 text-sm"><button
                                type="submit"
                                class="button-primary min-h-10 rounded-xl px-4 text-sm">{{ __('ui.quiz_room_join') }}</button>
                        </form>
                        @error('roomInput')
                            <p class="text-sm text-red-700">{{ $message }}</p>
                        @enderror
                    </section>
                @endif
                <label class="sr-only" for="quiz-search">{{ __('ui.quiz_search') }}</label>
                <input id="quiz-search" type="search" wire:model.live.debounce.300ms="quizSearch"
                    placeholder="{{ __('ui.quiz_search') }}"
                    class="user-text-color-control w-full rounded-xl border border-dark/15 bg-white px-4 py-3 text-sm">
                @if ($showingAllQuizzes)
                    <label class="sr-only" for="quiz-creator-filter">{{ __('ui.quiz_creator_filter') }}</label>
                    <select id="quiz-creator-filter" wire:model.live="quizCreatorFilter"
                        class="w-full rounded-xl border border-dark/15 bg-white px-4 py-3 text-sm">
                        <option value="all">{{ __('ui.quiz_creator_all') }}</option>
                        <option value="mine">{{ __('ui.quiz_creator_mine') }}</option>
                        <option value="others">{{ __('ui.quiz_creator_others') }}</option>
                    </select>
                @endif
            </section>
            @if (trim($quizSearch) !== '')
                <section class="space-y-3">
                    <h2 class="font-semibold">{{ __('ui.quiz_search_results') }}</h2>
                    @forelse ($searchResults as $quiz)
                        @include('livewire.partials.quiz-card', ['quiz' => $quiz, 'playerCount' => null])
                    @empty
                        <x-empty-state>{{ __('ui.quiz_search_empty') }}</x-empty-state>
                    @endforelse
                    @if ($searchResults->hasPages())
                        @include('livewire.partials.quiz-pagination', [
                            'paginator' => $searchResults,
                            'pageName' => 'searchPage',
                            'itemsLabel' => __('ui.quiz_pagination_items_quizzes'),
                        ])
                    @endif
                </section>
            @elseif ($showingAllQuizzes)
                <section class="space-y-3">
                    @forelse ($allQuizzes as $quiz)
                        @include('livewire.partials.quiz-card', ['quiz' => $quiz, 'playerCount' => null])
                    @empty
                        <x-empty-state>{{ __('ui.quiz_empty') }}</x-empty-state>
                    @endforelse
                    @if ($allQuizzes->hasPages())
                        @include('livewire.partials.quiz-pagination', [
                            'paginator' => $allQuizzes,
                            'pageName' => 'allPage',
                            'itemsLabel' => __('ui.quiz_pagination_items_quizzes'),
                        ])
                    @endif
                </section>
            @else
                <section class="space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="font-semibold">{{ __('ui.quiz_your_quizzes') }}</h2>
                        <button type="button" wire:click="showMyQuizzes"
                            class="text-sm font-semibold text-nav underline underline-offset-2">{{ __('ui.quiz_view_all') }}</button>
                    </div>
                    @forelse ($ownQuizzes as $quiz)
                        @include('livewire.partials.quiz-card', ['quiz' => $quiz, 'playerCount' => null])
                    @empty
                        <x-empty-state>{{ __('ui.quiz_empty') }}</x-empty-state>
                    @endforelse
                    @if ($ownQuizzes->hasPages())
                        @include('livewire.partials.quiz-pagination', [
                            'paginator' => $ownQuizzes,
                            'pageName' => 'ownPage',
                            'itemsLabel' => __('ui.quiz_pagination_items_quizzes'),
                            'sticky' => true,
                        ])
                    @endif
                </section>
                <section class="space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="font-semibold">{{ __('ui.quiz_popular') }}</h2>
                        <button type="button" wire:click="showAllQuizzes"
                            class="text-sm font-semibold text-nav underline underline-offset-2">{{ __('ui.quiz_view_all') }}</button>
                    </div>
                    @forelse ($popularQuizzes as $quiz)
                        @include('livewire.partials.quiz-card', [
                            'quiz' => $quiz,
                            'playerCount' => (int) $quiz->player_count,
                        ])
                    @empty
                        <x-empty-state>{{ __('ui.quiz_popular_empty') }}</x-empty-state>
                    @endforelse
                    @if ($popularQuizzes->hasPages())
                        @include('livewire.partials.quiz-pagination', [
                            'paginator' => $popularQuizzes,
                            'pageName' => 'popularPage',
                            'itemsLabel' => __('ui.quiz_pagination_items_quizzes'),
                            'sticky' => true,
                            'nextPageAction' => 'nextPopularPage',
                        ])
                    @endif
                </section>
            @endif
        @endif

        @if ($activeTeam && !$activeQuizId && !$showingGlobalRanking)
            <div class="h-24 shrink-0" aria-hidden="true"></div>
        @endif
    </div>

    @if ($activeTeam && !$activeQuizId && !$showingGlobalRanking)
        <div
            class="fixed bottom-[100px] left-1/2 z-40 flex w-[min(390px,calc(100vw-32px))] -translate-x-1/2 items-center justify-between gap-3 rounded-2xl bg-white px-4 py-3 shadow-xl ring-1 ring-dark/10">
            <div class="min-w-0">
                <p class="text-[11px] font-medium text-dark/55">{{ __('ui.quiz_team_active_banner') }}</p>
                <p class="truncate text-sm font-semibold text-dark">{{ $activeTeam->name }}</p>
            </div>
            <a href="{{ route('quiz.teams.for', $activeTeam->quiz_id) }}" wire:navigate
                class="grid min-h-10 shrink-0 place-items-center rounded-xl bg-main px-3 text-center text-xs font-semibold text-on-main">{{ __('ui.quiz_team_enter') }}</a>
        </div>
    @endif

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

    @if ($showActiveTeamModal && $activeTeam)
        <div class="fixed inset-0 z-[60] flex items-center justify-center bg-black/50 py-4"
            wire:keydown.escape.window="closeActiveTeamModal">
            <section role="dialog" aria-modal="true" aria-labelledby="quiz-active-team-title"
                class="mx-4 max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] max-w-[430px] space-y-4 overflow-y-auto rounded-3xl bg-white p-5 shadow-2xl"
                wire:click.stop>
                <div>
                    <h2 id="quiz-active-team-title" class="text-lg font-semibold">
                        {{ __('ui.quiz_team_active_title') }}</h2>
                    <p class="mt-2 text-sm text-dark/75">
                        {{ __('ui.quiz_team_active_message', ['name' => $activeTeam->name]) }}</p>
                </div>
                <div class="flex gap-2">
                    <button type="button" wire:click="closeActiveTeamModal"
                        class="grid min-h-11 min-w-0 flex-1 place-items-center rounded-xl bg-light px-4 text-center text-sm font-semibold text-dark">{{ __('ui.cancel') }}</button>
                    <a href="{{ route('quiz.teams.for', $activeTeam->quiz_id) }}" wire:navigate
                        class="grid min-h-11 min-w-0 flex-1 place-items-center rounded-xl bg-main px-4 text-center text-sm font-semibold text-on-main">{{ __('ui.quiz_team_see_active') }}</a>
                </div>
            </section>
        </div>
    @endif

    @if ($showingRanking && $rankingQuiz)
        <div class="fixed inset-0 z-[60] flex items-center justify-center bg-black/50 py-4"
            wire:click="closeQuizRanking" wire:keydown.escape.window="closeQuizRanking">
            <section role="dialog" aria-modal="true" aria-labelledby="quiz-ranking-title"
                class="mx-4 max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] max-w-[430px] space-y-4 overflow-y-auto rounded-3xl bg-white p-5 shadow-2xl"
                wire:click.stop>
                <div class="flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <h2 id="quiz-ranking-title" class="font-semibold">{{ __('ui.quiz_ranking') }}</h2>
                        <p class="mt-1 truncate text-xs text-dark/60">{{ $rankingQuiz->title }}</p>
                    </div>
                    <div class="flex shrink-0 items-center gap-2">
                        @if ($playerRank !== false && $playerRank !== null)
                            <span
                                class="rounded-full bg-light px-3 py-1 text-xs font-semibold">#{{ $playerRank + 1 }}</span>
                        @endif
                        <button type="button" wire:click="closeQuizRanking" aria-label="{{ __('ui.cancel') }}"
                            title="{{ __('ui.cancel') }}"
                            class="grid size-9 place-items-center rounded-lg bg-light text-dark"><x-icon
                                name="close" class="size-4" /></button>
                    </div>
                </div>
                @if ($quizLeaderboard->isEmpty())
                    <p class="rounded-xl bg-light/60 p-3 text-sm text-dark/60">{{ __('ui.quiz_ranking_empty') }}</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[300px] border-collapse text-left text-xs">
                            <thead>
                                <tr class="border-b border-dark/10 text-dark/50">
                                    <th class="py-2 pr-2">{{ __('ui.quiz_rank') }}</th>
                                    <th class="py-2 pr-2">{{ __('ui.quiz_player') }}</th>
                                    <th class="py-2 text-right">{{ __('ui.quiz_score') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($quizLeaderboard as $index => $player)
                                    <tr wire:key="quiz-rank-{{ $player->user_id }}"
                                        class="border-b border-dark/5 {{ (int) $player->user_id === (int) auth()->id() ? 'bg-light/70 font-semibold' : '' }}">
                                        <td class="py-2.5 pr-2">{{ $index + 1 }}</td>
                                        <td class="max-w-40 py-2.5 pr-2"><span class="block truncate">{{ $player->display_name ?? $player->name }} @if ((int) $player->user_id === (int) auth()->id())
                                                <span
                                                    class="text-[10px] text-dark/50">({{ __('ui.quiz_you') }})</span>
                                            @endif</span>@if (($player->display_name ?? $player->name) !== $player->name)<span class="block truncate text-[10px] text-dark/50">{{ $player->name }}</span>@endif
                                        </td>
                                        <td class="py-2.5 text-right tabular-nums">{{ $player->best_score }} /
                                            {{ $player->total_questions }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        </div>
    @endif
</x-screen>
