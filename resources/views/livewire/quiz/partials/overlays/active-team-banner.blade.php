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
