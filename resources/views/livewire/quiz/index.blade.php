<x-layout.screen :title="$activeQuizId && $playingQuiz ? null : __('ui.quiz_title')" :subtitle="$activeQuizId && $playingQuiz ? null : __('ui.quiz_subtitle')" :variant="$activeQuizId && $playingQuiz ? 'quiz-game' : 'default'" :exit-to-more="true">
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
            @include('livewire.quiz.partials.history')
        @elseif ($showingGlobalRanking)
            @include('livewire.quiz.partials.global-ranking')
        @elseif ($activeQuizId && $playingQuiz)
            @include('livewire.quiz.partials.attempt')
        @elseif ($editingId || count($questions) > 0 || $extractedText !== '' || $pastingText || $advancedQuizImport)
            @include('livewire.quiz.partials.editor')
        @else
            @include('livewire.quiz.partials.library')
        @endif

        @if ($activeTeam && !$activeQuizId && !$showingGlobalRanking)
            <div class="h-24 shrink-0" aria-hidden="true"></div>
        @endif
    </div>

    @include('livewire.quiz.partials.overlays.active-team-banner')

    @include('livewire.quiz.partials.overlays.pending-quiz-intro')

    @include('livewire.quiz.partials.overlays.active-team-modal')

    @include('livewire.quiz.partials.overlays.ranking-modal')

</x-layout.screen>
