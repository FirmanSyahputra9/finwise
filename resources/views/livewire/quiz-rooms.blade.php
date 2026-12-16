<x-screen :title="__('ui.quiz_rooms_title')" :subtitle="__('ui.quiz_rooms_subtitle')">
    <div class="space-y-5">
        @if (session('status'))
            <p role="status" class="rounded-xl bg-emerald-100 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}
            </p>
        @endif
        @if ($selectedQuiz)
            <form wire:submit="saveRoom" class="card-3d space-y-4 rounded-2xl bg-white p-5">
                <div>
                    <h2 class="font-semibold">{{ $roomId ? __('ui.quiz_room_edit') : __('ui.quiz_room_create') }}</h2>
                    <p class="mt-1 text-sm text-dark/65">{{ $selectedQuiz->title }}</p>
                </div>
                <label class="block space-y-1 text-sm"><span>{{ __('ui.quiz_room_name') }}</span><input
                        id="quiz-room-name" name="name" wire:model="name" maxlength="120" required
                        class="user-text-color-control w-full rounded-xl border border-dark/15 bg-white px-3 py-2"></label>
                @error('name')
                    <p class="text-sm text-red-700">{{ $message }}</p>
                @enderror
                <label class="block space-y-1 text-sm"><span>{{ __('ui.quiz_room_welcome') }}</span>
                    <textarea id="quiz-room-welcome" name="welcomeMessage" wire:model="welcomeMessage" maxlength="2000" rows="3"
                        class="user-text-color-control w-full rounded-xl border border-dark/15 bg-white px-3 py-2"></textarea>
                </label>
                @error('welcomeMessage')
                    <p class="text-sm text-red-700">{{ $message }}</p>
                @enderror
                <div class="grid gap-3 sm:grid-cols-2">
                    <label class="block space-y-1 text-sm"><span>{{ __('ui.quiz_room_start') }}</span><input
                            id="quiz-room-starts-at" name="startsAt" type="datetime-local" wire:model="startsAt"
                            required class="user-text-color-control w-full rounded-xl border border-dark/15 bg-white px-3 py-2"></label>
                    <label class="block space-y-1 text-sm"><span>{{ __('ui.quiz_room_end') }}</span><input
                            id="quiz-room-ends-at" name="endsAt" type="datetime-local" wire:model="endsAt" required
                            class="user-text-color-control w-full rounded-xl border border-dark/15 bg-white px-3 py-2"></label>
                </div>
                @error('startsAt')
                    <p class="text-sm text-red-700">{{ $message }}</p>
                    @enderror @error('endsAt')
                    <p class="text-sm text-red-700">{{ $message }}</p>
                @enderror
                <label class="block space-y-1 text-sm"><span>{{ __('ui.quiz_room_leaderboard_access') }}</span><select
                        id="quiz-room-leaderboard" name="leaderboardVisibility" wire:model="leaderboardVisibility"
                        class="user-text-color-control w-full rounded-xl border border-dark/15 bg-white px-3 py-2">
                        <option value="all_joined">{{ __('ui.quiz_room_all_members') }}</option>
                        <option value="completed_only">{{ __('ui.quiz_room_completed') }}</option>
                        <option value="none">{{ __('ui.quiz_room_no_access') }}</option>
                    </select></label>
                @error('leaderboardVisibility')
                    <p class="text-sm text-red-700">{{ $message }}</p>
                @enderror
                <label class="block space-y-1 text-sm"><span>{{ __('ui.quiz_room_results_access') }}</span><select
                        id="quiz-room-results" name="resultVisibility" wire:model="resultVisibility"
                        class="user-text-color-control w-full rounded-xl border border-dark/15 bg-white px-3 py-2">
                        <option value="all_members">{{ __('ui.quiz_room_all_members') }}</option>
                        <option value="completed_only">{{ __('ui.quiz_room_completed') }}</option>
                        <option value="none">{{ __('ui.quiz_room_no_access') }}</option>
                    </select></label>
                @error('resultVisibility')
                    <p class="text-sm text-red-700">{{ $message }}</p>
                @enderror
                <div class="flex gap-2"><button class="button-primary min-h-11 rounded-xl px-4 disabled:opacity-60"
                        type="submit" wire:loading.attr="disabled"
                        wire:target="saveRoom">{{ __('ui.quiz_room_save') }}</button><a
                        href="{{ route('quiz.rooms') }}" wire:navigate
                        class="user-text-color-control button-secondary grid min-h-11 place-items-center rounded-xl px-4">{{ __('ui.quiz_back') }}</a>
                </div>
                @if ($inviteToken !== '')
                    <div class="rounded-xl bg-light/60 p-3 text-sm">
                        <p class="font-medium">{{ __('ui.quiz_room_invite_link') }}</p>
                        <div class="mt-2 flex items-center gap-2"><input id="quiz-room-invite-url" name="inviteUrl"
                                readonly value="{{ route('quiz.room.show', $inviteToken) }}"
                                class="user-text-color-control min-w-0 flex-1 rounded-lg border border-dark/10 bg-white px-2 py-2 text-xs"><button
                                type="button"
                                x-on:click="navigator.clipboard.writeText(@js(route('quiz.room.show', $inviteToken))); window.finwiseToast?.show(@js(__('ui.quiz_room_link_copied')), 'success')"
                                class="user-text-color-control button-secondary rounded-lg px-3 py-2">{{ __('ui.quiz_room_copy_link') }}</button>
                        </div>
                    </div>
                @endif
            </form>
        @endif

        <section class="card-3d space-y-3 rounded-2xl bg-white p-5">
            <div class="flex items-center justify-between gap-3">
                <h2 class="font-semibold">{{ __('ui.quiz_room_created') }}</h2><button type="button"
                    wire:click="openAllCreatedRooms"
                    class="shrink-0 text-xs font-semibold text-nav underline underline-offset-2">{{ __('ui.quiz_room_view_all') }}</button>
            </div>
            @forelse ($createdRooms as $room)
                @include('livewire.partials.quiz-room-created-card', [
                    'room' => $room,
                    'roomKeyPrefix' => 'created-room',
                ])
            @empty
                <p class="rounded-xl bg-light/60 p-3 text-sm text-dark/60">
                    {{ __('ui.quiz_room_created_empty_active') }}</p>
            @endforelse
            @if ($createdRooms->hasPages())
                @include('livewire.partials.quiz-pagination', [
                    'paginator' => $createdRooms,
                    'pageName' => 'createdPage',
                    'itemsLabel' => __('ui.quiz_pagination_items_rooms'),
                ])
            @endif
        </section>

        <section class="card-3d space-y-3 rounded-2xl bg-white p-5">
            <div class="flex items-center justify-between gap-3">
                <h2 class="font-semibold">{{ __('ui.quiz_room_joined') }}</h2><button type="button"
                    wire:click="openAllJoinedRooms"
                    class="shrink-0 text-xs font-semibold text-nav underline underline-offset-2">{{ __('ui.quiz_room_view_all') }}</button>
            </div>
            @forelse ($joinedRooms as $room)
                <a wire:key="joined-room-{{ $room->id }}" href="{{ route('quiz.room.show', $room->uuid) }}"
                    wire:navigate
                    class="flex items-center justify-between gap-3 rounded-xl border border-dark/10 p-3"><span
                        class="min-w-0"><span
                            class="block truncate text-sm font-medium">{{ $room->name }}</span><span
                            class="block truncate text-xs text-dark/60">{{ $room->quiz->title }} ·
                            {{ $room->creator->name }}</span></span><span
                        class="shrink-0 text-xs">{{ __('ui.quiz_room_status_' . $room->status()) }}</span></a>
            @empty
                <p class="rounded-xl bg-light/60 p-3 text-sm text-dark/60">{{ __('ui.quiz_room_joined_empty_active') }}
                </p>
            @endforelse
            @if ($joinedRooms->hasPages())
                @include('livewire.partials.quiz-pagination', [
                    'paginator' => $joinedRooms,
                    'pageName' => 'joinedPage',
                    'itemsLabel' => __('ui.quiz_pagination_items_rooms'),
                ])
            @endif
        </section>
        <a href="{{ route('quiz') }}" wire:navigate
            class="user-text-color-control button-secondary grid min-h-11 place-items-center rounded-xl">{{ __('ui.quiz_back') }}</a>
    </div>

    @if ($showCreatedRoomsLayer && $allCreatedRooms)
        <x-modal-backdrop wire:click.self="closeAllCreatedRooms"
            x-on:keydown.escape.window="$wire.closeAllCreatedRooms()" class="z-[90] px-4 py-4">
            <section role="dialog" aria-modal="true" aria-labelledby="created-rooms-layer-title" wire:click.stop
                class="max-h-[85dvh] w-full max-w-[430px] space-y-4 overflow-y-auto rounded-2xl bg-mint p-4">
                <header class="flex items-center justify-between gap-3">
                    <h2 id="created-rooms-layer-title" class="font-semibold">{{ __('ui.quiz_room_created') }}</h2>
                    <button type="button" wire:click="closeAllCreatedRooms" aria-label="{{ __('ui.close') }}"
                        class="grid size-9 shrink-0 place-items-center rounded-xl bg-white text-dark"><x-icon
                            name="close" class="size-4" /></button>
                </header>
                @forelse ($allCreatedRooms as $room)
                    @include('livewire.partials.quiz-room-created-card', [
                        'room' => $room,
                        'roomKeyPrefix' => 'archived-created-room',
                    ])
                @empty
                    <p class="rounded-xl bg-white p-3 text-sm text-dark/60">{{ __('ui.quiz_room_empty') }}</p>
                @endforelse
                @if ($allCreatedRooms->hasPages())
                    @include('livewire.partials.quiz-pagination', [
                        'paginator' => $allCreatedRooms,
                        'pageName' => 'allCreatedPage',
                        'itemsLabel' => __('ui.quiz_pagination_items_rooms'),
                    ])
                @endif
            </section>
        </x-modal-backdrop>
    @endif

    @if ($showJoinedRoomsLayer && $allJoinedRooms)
        <x-modal-backdrop wire:click.self="closeAllJoinedRooms"
            x-on:keydown.escape.window="$wire.closeAllJoinedRooms()" class="z-[90] px-4 py-4">
            <section role="dialog" aria-modal="true" aria-labelledby="joined-rooms-layer-title" wire:click.stop
                class="max-h-[85dvh] w-full max-w-[430px] space-y-3 overflow-y-auto rounded-2xl bg-mint p-4">
                <header class="flex items-center justify-between gap-3">
                    <h2 id="joined-rooms-layer-title" class="font-semibold">{{ __('ui.quiz_room_joined') }}</h2>
                    <button type="button" wire:click="closeAllJoinedRooms" aria-label="{{ __('ui.close') }}"
                        class="grid size-9 shrink-0 place-items-center rounded-xl bg-white text-dark"><x-icon
                            name="close" class="size-4" /></button>
                </header>
                @forelse ($allJoinedRooms as $room)
                    <a wire:key="all-joined-room-{{ $room->id }}"
                        href="{{ route('quiz.room.show', $room->uuid) }}" wire:navigate
                        class="flex items-center justify-between gap-3 rounded-xl border border-dark/10 bg-white p-3"><span
                            class="min-w-0"><span
                                class="block truncate text-sm font-medium">{{ $room->name }}</span><span
                                class="block truncate text-xs text-dark/60">{{ $room->quiz->title }} ·
                                {{ $room->creator->name }}</span></span><span
                            class="shrink-0 text-xs">{{ __('ui.quiz_room_status_' . $room->status()) }}</span></a>
                @empty
                    <p class="rounded-xl bg-white p-3 text-sm text-dark/60">{{ __('ui.quiz_room_joined_empty') }}</p>
                @endforelse
                @if ($allJoinedRooms->hasPages())
                    @include('livewire.partials.quiz-pagination', [
                        'paginator' => $allJoinedRooms,
                        'pageName' => 'allJoinedPage',
                        'itemsLabel' => __('ui.quiz_pagination_items_rooms'),
                    ])
                @endif
            </section>
        </x-modal-backdrop>
    @endif
</x-screen>
