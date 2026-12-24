        <section class="space-y-3">
            <h2 class="font-semibold">{{ __('ui.quiz_team_invitations') }}</h2>
            @error('teamInvitation') <p class="rounded-xl bg-red-50 p-3 text-sm text-red-700">{{ $message }}</p> @enderror
            @forelse ($pendingInvitations as $invitation)
                <article wire:key="quiz-team-invite-{{ $invitation->id }}" class="card-3d space-y-3 rounded-2xl bg-white p-4">
                    <div>
                        <h3 class="font-semibold">{{ $invitation->team->name }}</h3>
                        <p class="mt-1 text-xs text-dark/60">{{ $invitation->team->quiz->title }} · {{ __('ui.quiz_team_invited_by', ['name' => $invitation->team->leader->display_name ?? $invitation->team->leader->name]) }}</p>
                    </div>
                    <div class="flex gap-2">
                        <button type="button" wire:click="acceptInvitation({{ $invitation->team_id }})" class="btn min-h-10 flex-1">{{ __('ui.quiz_team_accept') }}</button>
                        <button type="button" wire:click="declineInvitation({{ $invitation->team_id }})" class="min-h-10 rounded-xl bg-light px-4 text-sm font-semibold text-dark">{{ __('ui.quiz_team_decline') }}</button>
                    </div>
                </article>
            @empty
                <x-ui.empty-state>{{ __('ui.quiz_team_no_invitations') }}</x-ui.empty-state>
            @endforelse
        </section>