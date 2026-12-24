<div x-data="{ timer: null, key: null, visible: @js((bool) $type), startTimer(type, recordId) { clearTimeout(this.timer); this.key = String(type || '') + ':' + String(recordId || ''); this.visible = Boolean(type); if (!this.visible) return; const currentKey = this.key; this.timer = setTimeout(() => { if (currentKey === this.key) { this.visible = false; $wire.call('clear'); } }, 3000); } }" x-init="startTimer(@js($type), @js($recordId))" x-on:deletion-made.window="startTimer($event.detail.type, $event.detail.id)">
    @if ($type)
        <div x-show="visible" x-cloak class="undo-banner fixed bottom-[100px] left-1/2 z-50 flex w-[min(390px,calc(100vw-32px))] -translate-x-1/2 items-center justify-between gap-3 rounded-2xl px-4 py-3 shadow-xl" role="status">
            <span class="text-sm">{{ __('ui.deleted_temporarily') }}</span>
            <x-ui.button type="button" variant="primary" wire:click="undo" class="rounded-full px-4 py-2 text-xs font-semibold">{{ __('ui.undo') }}</x-ui.button>
        </div>
    @endif
</div>
