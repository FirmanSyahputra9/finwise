<x-screen :title="__('ui.quiz_teams')" :subtitle="$quiz?->title ?? __('ui.quiz_team_hub_hint')">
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
                <x-empty-state>{{ __('ui.quiz_team_no_invitations') }}</x-empty-state>
            @endforelse
        </section>

        <section class="space-y-3">
            <h2 class="font-semibold">{{ __('ui.quiz_team_mine') }}</h2>
            @forelse ($teams as $team)
                @php($activeSession = $team->sessions->firstWhere('status', 'active'))
                @php($completedSession = $team->sessions->firstWhere('status', 'completed'))
                @php($hasPlayed = $team->sessions->isNotEmpty())
                @php($isLeader = (int) $team->leader_id === (int) auth()->id())
                @php($teamContacts = $availableContactsByTeam->get($team->id, collect()))
                <article wire:key="quiz-team-{{ $team->id }}" class="card-3d space-y-3 rounded-2xl bg-white p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h3 class="truncate font-semibold">{{ $team->name }}</h3>
                            <p class="mt-1 text-xs text-dark/60">{{ $team->quiz->title }}</p>
                            @if ($activeSession)
                                <span class="mt-2 inline-flex items-center gap-1.5 rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-800"><span class="size-1.5 rounded-full bg-emerald-600"></span>{{ __('ui.quiz_team_active_badge') }}</span>
                            @endif
                            @unless ($isLeader)<p class="mt-1 text-xs text-dark/60">{{ __('ui.quiz_team_leader', ['name' => $team->leader->display_name ?? $team->leader->name]) }}</p>@endunless
                        </div>
                        <div class="flex shrink-0 items-center gap-2">
                            <span class="rounded-full bg-light px-3 py-1 text-xs font-semibold">{{ count($team->member_ids ?? []) }} {{ __('ui.quiz_team_members') }}</span>
                            @if ($isLeader && ! $hasPlayed)
                                <div x-data="{ open: false }" x-on:click.outside="open = false" x-on:keydown.escape.window="open = false" class="relative">
                                    <button type="button" x-on:click="open = !open" aria-haspopup="menu" x-bind:aria-expanded="open.toString()" aria-label="{{ __('ui.more') }}" title="{{ __('ui.more') }}" class="grid size-9 place-items-center rounded-xl bg-light text-dark transition hover:bg-dark/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-nav"><x-icon name="more" class="size-5" /></button>
                                    <div x-show="open" x-cloak role="menu" class="absolute right-0 top-full z-20 mt-2 min-w-36 overflow-hidden rounded-xl bg-white p-1.5 shadow-xl ring-1 ring-dark/10">
                                        <button type="button" x-on:click="open = false" wire:click="requestDeleteTeam({{ $team->id }})" wire:loading.attr="disabled" wire:target="requestDeleteTeam({{ $team->id }})" role="menuitem" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-sm font-semibold text-red-700 hover:bg-red-50 disabled:opacity-50"><x-icon name="trash" class="size-4" />{{ __('ui.quiz_team_delete') }}</button>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>

                    @error('team') <p class="rounded-xl bg-red-50 p-3 text-sm text-red-700">{{ $message }}</p> @enderror

                    <div class="space-y-1 text-sm">
                        @foreach ($team->members ?? [] as $member)
                            <div class="flex items-center justify-between gap-2">
                                <span class="min-w-0"><span class="block truncate">{{ $member['display_name'] ?? $member['name'] }} @if ((int) $member['id'] === (int) $team->leader_id)<span class="text-xs text-dark/50">({{ __('ui.quiz_team_leader_label') }})</span>@endif</span>@if (($member['display_name'] ?? $member['name']) !== $member['name'])<span class="block truncate text-[10px] text-dark/50">{{ $member['name'] }}</span>@endif</span>
                                @if ($isLeader && (int) $member['id'] !== (int) $team->leader_id)
                                    <button type="button" wire:click="removeMember({{ $team->id }}, {{ $member['id'] }})" wire:loading.attr="disabled" wire:target="removeMember({{ $team->id }}, {{ $member['id'] }})" title="{{ $hasPlayed ? __('ui.quiz_team_roster_locked') : __('ui.quiz_team_remove') }}" @disabled($hasPlayed) class="text-xs text-red-700 disabled:cursor-not-allowed disabled:opacity-40">{{ __('ui.quiz_team_remove') }}</button>
                                @endif
                            </div>
                        @endforeach
                        @foreach ($team->invitee_ids ?? [] as $inviteeId)
                            <div class="flex items-center justify-between gap-2 text-xs">
                                <span class="min-w-0 truncate font-medium text-dark/75">{{ \App\Models\User::query()->find($inviteeId)?->name ?? '' }}</span>
                                <span class="shrink-0 text-dark/50">{{ __('ui.quiz_team_invite_pending') }}</span>
                                @if ($isLeader && ! $hasPlayed)
                                    <button type="button" wire:click="cancelInvitation({{ $team->id }}, {{ $inviteeId }})" wire:loading.attr="disabled" wire:target="cancelInvitation({{ $team->id }}, {{ $inviteeId }})" class="shrink-0 font-semibold text-red-700 disabled:opacity-50">{{ __('ui.quiz_team_cancel_invite') }}</button>
                                @endif
                            </div>
                        @endforeach
                    </div>

                    @if (! $isLeader && ! $hasPlayed)
                        @php($leaveRemainingSeconds = $leaveRemainingSecondsByTeam->get($team->id, 0))
                        <div class="space-y-2 border-t border-dark/5 pt-3">
                            <button type="button" wire:click="leaveTeam({{ $team->id }})" wire:loading.attr="disabled" wire:target="leaveTeam({{ $team->id }})" @disabled($leaveRemainingSeconds > 0) class="w-full rounded-xl bg-light px-4 py-2.5 text-sm font-semibold text-dark disabled:cursor-not-allowed disabled:opacity-50">{{ __('ui.quiz_team_leave') }}</button>
                            @if ($leaveRemainingSeconds > 0)
                                <p class="text-center text-xs text-dark/55">{{ __('ui.quiz_team_leave_wait', ['seconds' => $leaveRemainingSeconds]) }}</p>
                            @endif
                            @error('teamLeave') <p role="alert" class="rounded-xl bg-red-50 p-3 text-sm text-red-700">{{ $message }}</p> @enderror
                        </div>
                    @endif

                    @if ($isLeader && ! $hasPlayed && $teamContacts->isNotEmpty())
                        <div class="flex gap-2 border-t border-dark/5 pt-3">
                            <label class="sr-only" for="quiz-team-invite-{{ $team->id }}">{{ __('ui.quiz_team_invite_members') }}</label>
                            <select id="quiz-team-invite-{{ $team->id }}" wire:model="inviteUserIds.{{ $team->id }}" class="min-w-0 flex-1 rounded-xl border border-dark/15 bg-white px-3 py-2 text-sm">
                                <option value="">{{ __('ui.quiz_team_choose_member') }}</option>
                                @foreach ($teamContacts as $contact)
                                    <option value="{{ $contact->id }}">{{ $contact->display_name ?? $contact->name }}{{ ($contact->display_name ?? $contact->name) !== $contact->name ? ' · '.$contact->name : '' }}</option>
                                @endforeach
                            </select>
                            <button type="button" wire:click="inviteMember({{ $team->id }})" class="rounded-xl bg-light px-3 text-sm font-semibold text-dark">{{ __('ui.quiz_team_invite') }}</button>
                        </div>
                        @error('inviteUserIds.'.$team->id) <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                    @elseif ($isLeader && $hasPlayed)
                        <p class="border-t border-dark/5 pt-3 text-xs text-dark/55">{{ __('ui.quiz_team_roster_locked') }}</p>
                    @endif

                    <div class="border-t border-dark/5 pt-3">
                        @if ($activeSession)
                            <button type="button" wire:click="joinSession({{ $team->id }})" class="btn w-full">{{ __('ui.quiz_team_join_game') }}</button>
                        @elseif ($completedSession)
                            <button type="button" wire:click="joinSession({{ $team->id }})" class="btn w-full">{{ __('ui.quiz_team_view_result') }}</button>
                            <p class="mt-2 text-center text-xs text-dark/55">{{ __('ui.quiz_team_already_played') }}</p>
                        @elseif ($isLeader)
                            <button type="button" wire:click="startSession({{ $team->id }})" wire:loading.attr="disabled" wire:target="startSession({{ $team->id }})" @disabled(count($team->member_ids ?? []) < 2) class="btn w-full disabled:opacity-50">{{ __('ui.quiz_team_start') }}</button>
                            @if (count($team->member_ids ?? []) < 2)
                                <p class="mt-2 text-center text-xs text-dark/55">{{ __('ui.quiz_team_need_members') }}</p>
                            @endif
                        @else
                            <p class="text-center text-sm text-dark/55">{{ __('ui.quiz_team_waiting_leader') }}</p>
                        @endif
                    </div>
                </article>
            @empty
                <x-empty-state>{{ __('ui.quiz_team_empty') }}</x-empty-state>
            @endforelse
        </section>

        @if ($quiz)
            <section class="space-y-3">
                <h2 class="font-semibold">{{ __('ui.quiz_team_ranking') }} · {{ $quiz->title }}</h2>
                @forelse ($topTeamScores as $index => $teamScore)
                    <article wire:key="quiz-team-score-{{ $teamScore->id }}" class="card-3d rounded-2xl bg-white p-4">
                        <div class="flex items-center gap-3">
                            <span class="grid size-8 shrink-0 place-items-center rounded-full bg-light text-xs font-bold">{{ $index + 1 }}</span>
                            <button type="button" wire:click="toggleTeamRoster({{ $teamScore->id }})" class="min-w-0 flex-1 truncate text-left font-semibold text-nav underline underline-offset-2">{{ $teamScore->team->name }}</button>
                            <span class="shrink-0 text-sm font-semibold tabular-nums">{{ $teamScore->score }} / {{ count($teamScore->questions_snapshot) }}</span>
                        </div>
                        @if ($expandedTeamSessionId === $teamScore->id)
                            <div class="mt-3 space-y-1 border-t border-dark/5 pt-3 text-sm">
                                @foreach ($teamScore->roster_snapshot as $member)
                                    <p>{{ $member['display_name'] ?? $member['name'] }}@if (($member['display_name'] ?? $member['name']) !== $member['name']) <span class="text-[10px] text-dark/50">({{ $member['name'] }})</span>@endif</p>
                                @endforeach
                            </div>
                        @endif
                    </article>
                @empty
                    <x-empty-state>{{ __('ui.quiz_team_ranking_empty') }}</x-empty-state>
                @endforelse
            </section>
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
</x-screen>
