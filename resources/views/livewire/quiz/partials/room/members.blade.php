        @if (($isMember || $isCreator) && $members)
            <section class="card-3d space-y-3 rounded-2xl bg-white p-5">
                <h2 class="font-semibold">{{ __('ui.quiz_room_members') }}</h2>
                <div class="space-y-2">
                    @foreach ($members as $member)
                        <div wire:key="room-member-{{ $member->id }}"
                            class="flex items-center justify-between gap-3 rounded-xl border border-dark/10 px-3 py-2">
                            <span class="flex min-w-0 items-center gap-2 text-sm"><span
                                    class="grid size-8 shrink-0 place-items-center overflow-hidden rounded-full bg-sky text-xs font-semibold text-on-sky">
                                    @if ($member->profile_photo_path)
                                        <img src="{{ route('profile.photo.show', ['path' => $member->profile_photo_path]) }}"
                                            alt=""
                                            class="h-full w-full object-cover">@else{{ $member->initials() }}
                                    @endif
                                </span>
                                <span class="min-w-0"><span class="user-text-color-control block truncate">{{ $member->display_name ?? $member->name }}</span>@if (($member->display_name ?? $member->name) !== $member->name)<span class="block truncate text-[10px] text-dark/50">{{ $member->name }}</span>@endif</span></span>

                            <div class="ml-auto flex shrink-0 items-center gap-1">
                                @if ($member->completed_in_room && $isCreator)
                                    <div x-data="{ resetOptionsOpen: false }" x-on:click.outside="resetOptionsOpen = false"
                                        x-on:keydown.escape.window="resetOptionsOpen = false" class="relative">
                                        <button type="button" x-on:click="resetOptionsOpen = ! resetOptionsOpen"
                                            x-bind:aria-expanded="resetOptionsOpen.toString()" aria-haspopup="menu"
                                            data-room-member-completed="{{ $member->id }}"
                                            class="rounded-full bg-emerald-100 px-2 py-1 text-xs font-semibold text-emerald-800 transition hover:bg-emerald-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-nav">{{ __('ui.quiz_room_status_completed') }}</button>
                                        <div x-show="resetOptionsOpen" x-cloak role="menu"
                                            class="absolute right-0 top-full z-20 mt-2 min-w-36 overflow-hidden rounded-xl bg-white p-1.5 shadow-xl ring-1 ring-dark/10">
                                            <button type="button" wire:click="resetMemberProgress({{ $member->id }})"
                                                wire:loading.attr="disabled"
                                                wire:target="resetMemberProgress({{ $member->id }})"
                                                data-confirm="{{ __('ui.quiz_room_reset_member_confirm', ['name' => $member->name]) }}"
                                                role="menuitem" x-on:click="resetOptionsOpen = false"
                                                class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-sm text-red-700 hover:bg-red-50 disabled:opacity-50"><x-icon
                                                    name="refresh"
                                                    class="size-4" />{{ __('ui.quiz_room_reset_member') }}</button>
                                        </div>
                                    </div>
                                @elseif ($member->completed_in_room)
                                    <x-ui.badge variant="success" data-room-member-completed="{{ $member->id }}">{{ __('ui.quiz_room_status_completed') }}</x-ui.badge>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
                @if ($members->hasPages())
                    @include('livewire.partials.quiz-pagination', [
                        'paginator' => $members,
                        'pageName' => 'membersPage',
                        'itemsLabel' => __('ui.quiz_pagination_items_participants'),
                        'sticky' => true,
                    ])
                @endif
            </section>
        @endif
