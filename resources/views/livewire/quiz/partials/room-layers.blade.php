    @if ($showCreatedRoomsLayer && $allCreatedRooms)
        <x-ui.modal-backdrop wire:click.self="closeAllCreatedRooms"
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
                    @include('livewire.quiz.partials.room-created-card', [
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
        </x-ui.modal-backdrop>
    @endif

    @if ($showJoinedRoomsLayer && $allJoinedRooms)
        <x-ui.modal-backdrop wire:click.self="closeAllJoinedRooms"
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
        </x-ui.modal-backdrop>
    @endif
