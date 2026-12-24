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
