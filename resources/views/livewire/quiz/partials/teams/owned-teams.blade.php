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
                <x-ui.empty-state>{{ __('ui.quiz_team_empty') }}</x-ui.empty-state>
            @endforelse
        </section>
