        @if ($contactInfoOpen)
            <div class="fixed inset-y-0 left-1/2 z-[70] flex w-full max-w-[430px] -translate-x-1/2 items-end bg-black/45" role="dialog" aria-modal="true" aria-label="{{ __('ui.chat_contact_info') }}" wire:click.self="closeContactInfo">
                <section class="max-h-[88dvh] w-full overflow-y-auto rounded-t-3xl bg-white pb-[env(safe-area-inset-bottom)] shadow-2xl">
                    <header class="flex items-center justify-between border-b border-dark/10 px-5 py-4"><h2 class="font-semibold text-dark">{{ __('ui.chat_contact_info') }}</h2><button type="button" wire:click="closeContactInfo" aria-label="{{ __('ui.close') }}" class="grid size-9 place-items-center rounded-full bg-light text-dark"><x-icon name="close" class="size-4" /></button></header>
                    <div class="flex flex-col items-center border-b border-dark/10 px-5 py-6 text-center">
                        @if ($group)
                            <span class="mb-3 grid size-20 place-items-center rounded-full bg-dark text-2xl font-semibold text-mint">{{ mb_strtoupper(mb_substr($group->name, 0, 1)) }}</span>
                        @else
                            <span class="mb-3 grid size-20 shrink-0 place-items-center overflow-hidden rounded-full bg-sky text-2xl font-semibold text-on-sky">@if ($person?->profile_photo_path)<img src="{{ route('profile.photo.show', ['path' => $person->profile_photo_path]) }}" alt="" class="h-full w-full object-cover">@else{{ mb_strtoupper(mb_substr($displayName ?? '?', 0, 1)) }}@endif</span>
                        @endif
                        <h3 class="text-lg font-semibold text-dark">{{ $group?->name ?? $displayName }}</h3>
                        @if ($person && $displayName !== $person->name)<p class="mt-1 text-sm text-dark/55">{{ $person->name }}</p>@endif
                        <p class="mt-1 text-sm text-dark/60">{{ $group ? $group->members->count().' '.__('ui.chat_group_members_short') : __('ui.chat_text_only') }}</p>
                    </div>
                    @if ($connection)
                        <section class="border-b border-dark/10 px-5 py-4">
                            <h3 class="font-semibold text-dark">{{ __('ui.chat_nickname_title') }}</h3>
                            <p class="mt-1 text-xs leading-relaxed text-dark/60">{{ __('ui.chat_nickname_hint') }}</p>
                            <form wire:submit="saveContactNickname" class="mt-3 space-y-2">
                                <label for="chat-contact-nickname" class="sr-only">{{ __('ui.chat_nickname_label') }}</label>
                                <input id="chat-contact-nickname" name="contact_nickname" wire:model="contactNickname" maxlength="50" class="field" placeholder="{{ __('ui.chat_nickname_placeholder') }}">
                                @error('contactNickname')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                                <div class="flex gap-2">
                                    <button class="btn flex-1">{{ __('ui.save') }}</button>
                                    @if ($contactNickname !== '')<button type="button" wire:click="clearContactNickname" class="btn-soft flex-1">{{ __('ui.chat_nickname_reset') }}</button>@endif
                                </div>
                            </form>
                        </section>
                    @endif
                    @if ($group)
                        <section class="border-b border-dark/10 px-5 py-4">
                            <h3 class="font-semibold text-dark">{{ $isGroupAdmin ? __('ui.chat_group_manage') : __('ui.chat_group_members') }}</h3>
                            @if ($isGroupAdmin)
                                @error('groupMembers')<p class="mt-2 text-xs text-red-600">{{ $message }}</p>@enderror
                                <form wire:submit="inviteToGroup({{ $group->id }})" class="mt-3 flex gap-2">
                                    <select id="chat-invite-user" name="invite_user_id" wire:model="inviteUserId" class="field min-w-0 flex-1"><option value="">{{ __('ui.chat_group_choose_invite') }}</option>@foreach ($inviteableUsers as $inviteablePerson)<option value="{{ $inviteablePerson->id }}">{{ $inviteablePerson->name }}</option>@endforeach</select>
                                    <button class="btn shrink-0 px-3">{{ __('ui.chat_group_invite') }}</button>
                                </form>
                                @error('inviteUserId')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                            @endif
                            <ul class="mt-3 space-y-1">
                                @foreach ($group->members as $member)
                                    <li wire:key="group-member-{{ $group->id }}-{{ $member->id }}" class="flex items-center justify-between gap-3 rounded-xl px-2 py-2 text-sm"><span class="min-w-0 text-dark"><span class="block truncate">{{ $member->display_name ?? $member->name }} @if ($member->pivot->role === 'admin') <span class="text-xs text-dark/50">· {{ __('ui.chat_group_admin') }}</span> @endif</span>@if (($member->display_name ?? $member->name) !== $member->name)<span class="block truncate text-[10px] text-dark/50">{{ $member->name }}</span>@endif</span>@if ($isGroupAdmin && ($member->id !== auth()->id() || $group->members->where('pivot.role', 'admin')->count() > 1))<button type="button" wire:click="removeGroupMember({{ $group->id }}, {{ $member->id }})" data-confirm="{{ __('ui.chat_group_remove_confirm') }}" class="shrink-0 text-xs font-medium text-red-600">{{ __('ui.chat_group_remove') }}</button>@endif</li>
                                @endforeach
                            </ul>
                        </section>
                    @endif
                    @if ($connection || ($group && $isGroupAdmin))
                        @php($currentRetentionDays = $connection?->retention_days ?? $group?->retention_days ?? 30)
                        <section class="border-b border-dark/10 px-5 py-4">
                            <h3 class="font-semibold text-dark">{{ __('ui.chat_retention') }}</h3><p class="mt-1 text-xs text-dark/60">{{ __('ui.chat_retention_label') }}</p>
                            <div x-data="{ open: false }" x-on:keydown.escape.window="open = false" x-on:click.outside="open = false" class="relative mt-2">
                                <button type="button" x-on:click="open = !open" aria-haspopup="listbox" x-bind:aria-expanded="open.toString()" class="chat-retention-control field flex h-10 min-h-0 w-full items-center justify-between px-3 py-2 text-left text-sm"><span>{{ __('ui.chat_retention_days', ['days' => $currentRetentionDays]) }}</span><x-icon name="chevron-down" class="size-4" /></button>
                                <div x-cloak x-show="open" role="listbox" class="chat-retention-options absolute inset-x-0 top-full z-30 mt-1 max-h-40 overflow-y-auto overscroll-contain rounded-xl border border-dark/10 bg-white p-1 shadow-lg">
                                    @foreach ([1, 3, 5, 7, 15, 30] as $days)
                                        <button type="button" role="option" aria-selected="{{ $currentRetentionDays === $days ? 'true' : 'false' }}" wire:click="updateRetentionDays({{ $days }})" x-on:click="open = false" class="chat-retention-option block w-full rounded-lg px-3 py-2 text-left text-sm hover:bg-light {{ $currentRetentionDays === $days ? 'bg-light font-semibold text-nav' : 'text-dark' }}">{{ __('ui.chat_retention_days', ['days' => $days]) }}</button>
                                    @endforeach
                                </div>
                            </div>
                        </section>
                    @endif
                    @if ($group && $isGroupAdmin)
                        <div class="px-5 py-4"><button type="button" wire:click="deleteGroup({{ $group->id }})" data-confirm="{{ __('ui.chat_group_delete_confirm') }}" class="w-full rounded-xl bg-red-50 px-4 py-3 text-left text-sm font-medium text-red-700">{{ __('ui.chat_group_delete') }}</button></div>
                    @elseif ($connection)
                        <div class="px-5 py-4"><button type="button" wire:click="disconnect({{ $connection->id }})" data-confirm="{{ __('ui.chat_disconnect_confirm') }}" class="w-full rounded-xl bg-red-50 px-4 py-3 text-left text-sm font-medium text-red-700">{{ __('ui.chat_disconnect') }}</button></div>
                    @endif
                </section>
            </div>
        @endif
