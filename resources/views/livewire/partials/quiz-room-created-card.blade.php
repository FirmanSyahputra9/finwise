<article wire:key="{{ $roomKeyPrefix }}-{{ $room->id }}" class="space-y-2 rounded-xl border border-dark/10 p-3">
    <div class="grid grid-cols-[minmax(0,1fr)_auto] items-start gap-x-3 gap-y-1"><h3 class="truncate font-medium">{{ $room->name }}</h3><span class="rounded-full bg-light px-2 py-1 text-xs">{{ __('ui.quiz_room_status_'.$room->status()) }}</span><p class="col-span-2 text-xs text-dark/65">{{ $room->quiz->title }} · {{ __('ui.quiz_room_member_count', ['count' => $room->members_count]) }}</p><p class="col-span-2 text-xs text-dark/60">{{ $room->starts_at->timezone(config('app.display_timezone', 'Asia/Jakarta'))->format('d/m/Y H.i') }} – {{ $room->ends_at->timezone(config('app.display_timezone', 'Asia/Jakarta'))->format('d/m/Y H.i') }}</p></div>
    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('quiz.room.show', $room->uuid) }}" wire:navigate class="user-text-color-control button-secondary grid min-h-9 place-items-center rounded-lg px-3 text-xs">{{ __('ui.quiz_room_open') }}</a>
        <div x-data="{ async shareRoom() {
            const text = @js(__('ui.quiz_room_share_text', ['name' => $room->name, 'url' => route('quiz.room.show', $room->uuid), 'uuid' => $room->uuid]));
            try {
                if (navigator.share) {
                    await navigator.share({ title: @js(__('ui.quiz_room_share_title')), text });
                    return;
                }
                await navigator.clipboard.writeText(text);
                window.finwiseToast?.show(@js(__('ui.quiz_room_share_copied')), 'success');
            } catch (error) {
                if (error?.name === 'AbortError') return;
                window.finwiseToast?.show(@js(__('ui.quiz_room_share_error')), 'error');
            }
        } }">
            <button type="button" x-on:click="shareRoom()" aria-label="{{ __('ui.quiz_room_share') }}" title="{{ __('ui.quiz_room_share') }}" class="button-icon button-icon-primary text-on-main size-9 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md active:translate-y-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-nav"><x-icon name="share" class="size-4" /></button>
        </div>
        <div x-data="{ menuOpen: false }" x-on:click.outside="menuOpen = false" x-on:keydown.escape.window="menuOpen = false" class="relative ml-auto">
            <button type="button" x-on:click="menuOpen = ! menuOpen" x-bind:aria-expanded="menuOpen.toString()" aria-haspopup="menu" aria-label="{{ __('ui.more') }}" title="{{ __('ui.more') }}" class="grid size-9 place-items-center rounded-lg bg-light text-dark transition hover:bg-dark/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-nav"><x-icon name="more" class="size-5" /></button>
            <div x-show="menuOpen" x-cloak role="menu" class="absolute right-0 top-full z-20 mt-2 min-w-40 overflow-hidden rounded-xl bg-white p-1.5 shadow-xl ring-1 ring-dark/10">
                <a href="{{ route('quiz.room.manage', $room->uuid) }}" wire:navigate role="menuitem" x-on:click="menuOpen = false" class="user-text-color-control flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-sm text-dark hover:bg-light"><x-icon name="edit" class="size-4" />{{ __('ui.quiz_room_manage') }}</a>
                <button type="button" wire:click="deleteRoom({{ $room->id }})" wire:loading.attr="disabled" wire:target="deleteRoom({{ $room->id }})" data-confirm="{{ __('ui.quiz_room_delete_confirm') }}" role="menuitem" x-on:click="menuOpen = false" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-sm text-red-700 hover:bg-red-50 disabled:opacity-50"><x-icon name="trash" class="size-4" />{{ __('ui.quiz_room_delete') }}</button>
            </div>
        </div>
    </div>
</article>
