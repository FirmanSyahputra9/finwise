<x-layout.screen :title="__('ui.quiz_rooms_title')" :subtitle="__('ui.quiz_rooms_subtitle')">
    <div class="space-y-5">
        @if (session('status'))
            <p role="status" class="rounded-xl bg-emerald-100 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}
            </p>
        @endif
        @include('livewire.quiz.partials.room-form')
        <section class="card-3d space-y-3 rounded-2xl bg-white p-5">
            <div class="flex items-center justify-between gap-3">
                <h2 class="font-semibold">{{ __('ui.quiz_room_created') }}</h2><button type="button"
                    wire:click="openAllCreatedRooms"
                    class="shrink-0 text-xs font-semibold text-nav underline underline-offset-2">{{ __('ui.quiz_room_view_all') }}</button>
            </div>
            @forelse ($createdRooms as $room)
                @include('livewire.quiz.partials.room-created-card', [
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

    @include('livewire.quiz.partials.room-layers')
</x-layout.screen>
