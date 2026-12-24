<x-layout.screen :title="__('ui.quiz_teams')" :subtitle="$quiz?->title ?? __('ui.quiz_team_hub_hint')">
    <div wire:poll.5s="pollTeams">
    <div class="space-y-5">
        <a href="{{ route('quiz') }}" wire:navigate class="inline-flex items-center gap-2 rounded-xl bg-white px-3 py-2 text-sm font-medium text-dark"><x-icon name="back" class="size-4" />{{ __('ui.quiz_back') }}</a>

        @if (session('status'))
            <p role="status" class="rounded-xl bg-emerald-100 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</p>
        @endif

        @if ($quiz)
            <section class="card-3d space-y-4 rounded-2xl bg-white p-5">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2 class="font-semibold">{{ __('ui.quiz_team_create') }}</h2>
                        <p class="mt-1 text-sm text-dark/65">{{ __('ui.quiz_team_invite_hint') }}</p>
                    </div>
                    <button type="button" wire:click="toggleCreateTeamForm" aria-controls="quiz-team-create-form" aria-expanded="{{ $showCreateTeamForm ? 'true' : 'false' }}" title="{{ __('ui.quiz_team_create') }}" aria-label="{{ __('ui.quiz_team_create') }}" class="grid size-11 shrink-0 place-items-center rounded-xl bg-light text-nav transition hover:bg-dark/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-nav">
                        <x-icon name="plus" class="size-5 transition-transform {{ $showCreateTeamForm ? 'rotate-45' : '' }}" />
                    </button>
                </div>
                @if ($showCreateTeamForm)
                    @error('team') <p class="rounded-xl bg-red-50 p-3 text-sm text-red-700">{{ $message }}</p> @enderror
                    <form id="quiz-team-create-form" wire:submit="createTeam" class="space-y-4">
                        <label class="block text-sm font-medium">{{ __('ui.quiz_team_name') }}
                            <input id="quiz-team-name" name="team_name" wire:model="teamName" maxlength="80" required class="mt-1 w-full rounded-xl border border-dark/15 bg-white px-3 py-3 text-sm">
                        </label>
                        @error('teamName') <p class="text-sm text-red-600">{{ $message }}</p> @enderror

                        <fieldset class="space-y-2">
                            <legend class="text-sm font-medium">{{ __('ui.quiz_team_invite_members') }}</legend>
                            <div class="max-h-52 space-y-2 overflow-y-auto overscroll-contain">
                                @forelse ($inviteableContacts as $contact)
                                    <label class="flex items-center gap-2 rounded-xl bg-light/60 px-3 py-2 text-sm">
                                        <input id="quiz-team-invitee-{{ $contact->id }}" name="invitees[]" type="checkbox" wire:model="selectedInvitees" value="{{ $contact->id }}" class="accent-nav">
                                        <span class="min-w-0"><span class="block truncate">{{ $contact->display_name ?? $contact->name }}</span>@if (($contact->display_name ?? $contact->name) !== $contact->name)<span class="block truncate text-[10px] text-dark/50">{{ $contact->name }}</span>@endif</span>
                                    </label>
                                @empty
                                    <p class="rounded-xl bg-light/60 p-3 text-sm text-dark/60">{{ __('ui.quiz_team_no_contacts') }}</p>
                                @endforelse
                            </div>
                            @error('selectedInvitees') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                            @error('selectedInvitees.*') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                        </fieldset>
                        <button type="submit" class="btn w-full">{{ __('ui.quiz_team_create') }}</button>
                    </form>
                @endif
            </section>
        @endif

@include('livewire.quiz.partials.teams.invitations')

@include('livewire.quiz.partials.teams.owned-teams')

@if ($quiz)
            @include('livewire.quiz.partials.teams.ranking')
        @endif
    </div>

    @if ($pendingDeleteTeamId !== null)
        <div class="fixed inset-0 z-[60] flex items-center justify-center bg-black/50 p-4" wire:keydown.escape.window="cancelDeleteTeam">
            <div role="dialog" aria-modal="true" aria-labelledby="quiz-team-delete-title" class="max-h-[calc(100dvh-2rem)] w-full max-w-[430px] space-y-4 overflow-y-auto rounded-3xl bg-white p-5 shadow-2xl" wire:click.stop>
                <div>
                    <h2 id="quiz-team-delete-title" class="text-lg font-semibold">{{ __('ui.quiz_team_delete_confirm') }}</h2>
                    <p class="mt-2 text-sm text-dark/65">{{ __('ui.quiz_team_delete_message', ['name' => $pendingDeleteTeamName]) }}</p>
                </div>
                @error('deleteTeam') <p role="alert" class="rounded-xl bg-red-50 p-3 text-sm text-red-700">{{ $message }}</p> @enderror
                <div class="flex gap-2">
                    <button type="button" wire:click="cancelDeleteTeam" class="min-h-11 flex-1 rounded-xl bg-light px-4 text-sm font-semibold text-dark">{{ __('ui.cancel') }}</button>
                    <button type="button" wire:click="deleteTeam" wire:loading.attr="disabled" wire:target="deleteTeam" class="min-h-11 flex-1 rounded-xl bg-red-600 px-4 text-sm font-semibold text-white disabled:opacity-50">{{ __('ui.quiz_team_delete') }}</button>
                </div>
            </div>
        </div>
    @endif
    </div>
</x-layout.screen>
