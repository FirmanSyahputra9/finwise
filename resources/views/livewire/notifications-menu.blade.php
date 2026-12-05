<div wire:poll.5s="pollNotifications" class="relative flex items-center gap-2" x-data="{
    open: @entangle('open'),
    toastVisible: false,
    toastTitle: '',
    toastMessage: '',
    toastType: 'success',
    toastTimer: null,
    toastQueue: [],
    showToast(detail) {
        this.toastQueue.push(detail);
        this.showNextToast();
    },
    showNextToast() {
        if (this.toastVisible || this.toastQueue.length === 0) return;
        const detail = this.toastQueue.shift();
        this.toastTitle = detail.title || '';
        this.toastType = detail.type || 'success';
        this.toastMessage = detail.message || '';
        this.toastVisible = Boolean(this.toastTitle || this.toastMessage);
        clearTimeout(this.toastTimer);
        if (detail.duration !== 0) {
            this.toastTimer = setTimeout(() => {
                this.toastVisible = false;
                this.toastTimer = setTimeout(() => this.showNextToast(), 250);
            }, detail.duration || 3500);
        }
    },
    closeToast() {
        this.toastVisible = false;
        clearTimeout(this.toastTimer);
        this.toastTimer = setTimeout(() => this.showNextToast(), 250);
    },
    playNotificationSound() {
        const sound = this.$refs.notificationSound;
        if (!sound) return;
        sound.currentTime = 0;
        sound.play().catch(() => {});
    },
    notificationArrived(detail) {
        this.playNotificationSound();
        (detail.notifications || []).forEach(notification => this.showToast({ ...notification, type: 'success', duration: 5000 }));
    }
}" x-on:keydown.escape.window="open = false" x-on:click.outside="open = false" x-on:app-toast.window="showToast($event.detail)" x-on:notification-arrived.window="notificationArrived($event.detail)">
    <audio x-ref="notificationSound" src="{{ asset('app/sound/notifications/notification.mp3') }}" preload="auto" class="hidden" aria-hidden="true"></audio>
    <div x-show="toastVisible" x-transition:enter="origin-top-right transition-all duration-300 ease-out" x-transition:enter-start="scale-[.08] opacity-0" x-transition:enter-end="scale-100 opacity-100" x-transition:leave="origin-top-right transition-all duration-250 ease-in pointer-events-none" x-transition:leave-start="scale-100 opacity-100" x-transition:leave-end="scale-[.08] opacity-0" x-cloak
         class="app-toast-position flex w-[min(260px,calc(100vw-32px))] items-center gap-2 rounded-2xl px-3 py-2 text-[11px] font-semibold leading-4 shadow-xl ring-1 ring-black/10"
         :data-toast-type="toastType" :class="toastType === 'error' ? 'bg-red-600 text-white' : 'bg-nav text-mint'" role="status" aria-live="polite">
        <span x-show="toastType === 'loading'" class="app-spinner size-4 shrink-0 border-mint/40 border-t-mint"></span>
        <span class="block min-w-0 flex-1 truncate" x-text="toastTitle || toastMessage"></span>
        <button type="button" x-on:click="closeToast()" class="shrink-0 text-base leading-none" aria-label="{{ __('ui.close') }}">&times;</button>
    </div>
    <button type="button" wire:click="toggleOpen" aria-label="{{ __('ui.notifications') }}" data-notification-trigger class="relative grid size-[34px] place-items-center rounded-full bg-light text-ink">
        <x-icon name="bell" class="size-4" />
        @if ($unreadCount > 0)
            <span class="absolute -right-1 -top-1 grid min-h-4 min-w-4 place-items-center rounded-full bg-red-500 px-1 text-[9px] font-bold text-white">{{ $unreadCount > 9 ? '9+' : $unreadCount }}</span>
        @endif
    </button>

    <div x-show="open" x-cloak class="absolute right-0 top-11 z-50 w-[min(340px,calc(100vw-48px))] rounded-2xl bg-white p-4 text-left shadow-xl ring-1 ring-dark/10">
        <div class="mb-3 flex items-center justify-between">
            <h2 class="font-semibold text-dark">{{ __('ui.notifications') }}</h2>
            <div class="flex gap-2">
                @if ($vapidPublicKey = app(\App\Support\WebPushSettings::class)->publicKey())
                    <button type="button" data-enable-notifications data-user-id="{{ auth()->id() }}" data-vapid-key="{{ $vapidPublicKey }}" data-subscription-url="{{ route('notifications.push-subscription.store') }}" data-granted-label="{{ __('ui.notifications_allowed') }}" data-denied-label="{{ __('ui.notifications_blocked') }}" data-enable-label="{{ __('ui.enable_notifications') }}" data-error-label="{{ __('ui.notifications_setup_failed') }}" class="rounded-full bg-light px-3 py-1 text-xs text-dark">{{ __('ui.enable_notifications') }}</button>
                @endif
                @if ($unreadCount > 0)
                    <button type="button" wire:click="markAllRead" aria-label="{{ __('ui.mark_read') }}" title="{{ __('ui.mark_read') }}" class="grid size-8 place-items-center rounded-full bg-light text-blue"><x-icon name="check-all" class="size-4" /></button>
                @endif
                @if ($notifications->isNotEmpty())
                    <button type="button" wire:click="deleteAll" data-confirm="{{ __('ui.delete_all_notifications_confirm') }}" aria-label="{{ __('ui.delete_all_notifications') }}" title="{{ __('ui.delete_all_notifications') }}" class="grid size-8 place-items-center rounded-full bg-red-100 text-red-700"><x-icon name="trash-stack" class="size-4" /></button>
                @endif
            </div>
        </div>
        <div class="max-h-[55vh] space-y-2 overflow-y-auto">
            @forelse ($notifications as $notification)
                <article wire:key="notification-{{ $notification->id }}" class="rounded-xl p-3 {{ $notification->read_at ? 'bg-slate-50' : 'bg-light/70' }}">
                    @php($messageParams = $notification->data['message_params'] ?? [])
                    @if (isset($messageParams['type'])) @php($messageParams['type'] = __('ui.'.$messageParams['type'])) @endif
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p class="text-sm font-semibold text-dark">{{ isset($notification->data['title_key']) ? __('ui.'.$notification->data['title_key']) : ($notification->data['title'] ?? __('ui.financial_activity')) }}</p>
                            <p class="mt-1 text-xs leading-relaxed text-dark/75">{{ isset($notification->data['message_key']) ? __('ui.'.$notification->data['message_key'], $messageParams) : ($notification->data['message'] ?? '') }}</p>
                            <p class="mt-1 text-[10px] text-dark/50"><time datetime="{{ $notification->created_at->toIso8601String() }}" title="{{ $notification->display_datetime }}">{{ $notification->display_time }}</time></p>
                        </div>
                        <div class="flex shrink-0 gap-2">
                            @if (($notification->data['type'] ?? null) === 'app_release')
                                <button type="button" wire:click="openAppRelease('{{ $notification->id }}')" wire:loading.attr="disabled" wire:target="openAppRelease" class="app-release-action rounded-lg px-2.5 py-1.5 text-xs font-semibold">{{ __('ui.app_release_open') }}</button>
                                <button type="button" wire:click="delete('{{ $notification->id }}')" wire:loading.attr="disabled" wire:target="delete" aria-label="{{ __('ui.delete_notification') }}" class="text-sm text-red-500 disabled:opacity-50">&times;</button>
                            @elseif (($notification->data['type'] ?? null) === 'quiz_team_invitation')
                                @if (! $notification->read_at)
                                    <button type="button" wire:click="acceptTeamInvitation('{{ $notification->id }}')" wire:loading.attr="disabled" class="rounded-lg bg-nav px-2.5 py-1.5 text-xs font-semibold text-white disabled:opacity-50">{{ __('ui.quiz_team_accept') }}</button>
                                    <button type="button" wire:click="declineTeamInvitation('{{ $notification->id }}')" wire:loading.attr="disabled" class="rounded-lg bg-light px-2.5 py-1.5 text-xs font-semibold text-dark disabled:opacity-50">{{ __('ui.quiz_team_decline') }}</button>
                                @endif
                            @elseif (($notification->data['type'] ?? null) === 'chat_connection_request')
                                @if (! $notification->read_at)
                                    <button type="button" wire:click="respondToChatConnection('{{ $notification->id }}', true)" wire:loading.attr="disabled" wire:target="respondToChatConnection" class="rounded-lg bg-nav px-2.5 py-1.5 text-xs font-semibold text-white disabled:opacity-50">{{ __('ui.quiz_team_accept') }}</button>
                                    <button type="button" wire:click="respondToChatConnection('{{ $notification->id }}', false)" wire:loading.attr="disabled" wire:target="respondToChatConnection" class="rounded-lg bg-light px-2.5 py-1.5 text-xs font-semibold text-dark disabled:opacity-50">{{ __('ui.quiz_team_decline') }}</button>
                                @else
                                    <button type="button" wire:click="delete('{{ $notification->id }}')" wire:loading.attr="disabled" wire:target="delete" aria-label="{{ __('ui.delete_notification') }}" class="text-sm text-red-500 disabled:opacity-50">&times;</button>
                                @endif
                            @elseif (! $notification->read_at)
                                <button type="button" wire:click="markRead('{{ $notification->id }}')" aria-label="{{ __('ui.mark_read') }}" title="{{ __('ui.mark_read') }}" class="grid size-8 place-items-center rounded-full bg-sky/10 text-blue"><x-icon name="check" class="size-4" /></button>
                                <button type="button" wire:click="delete('{{ $notification->id }}')" wire:loading.attr="disabled" wire:target="delete" aria-label="{{ __('ui.delete_notification') }}" class="text-sm text-red-500 disabled:opacity-50">&times;</button>
                            @else
                                <button type="button" wire:click="delete('{{ $notification->id }}')" wire:loading.attr="disabled" wire:target="delete" aria-label="{{ __('ui.delete_notification') }}" class="text-sm text-red-500 disabled:opacity-50">&times;</button>
                            @endif
                        </div>
                    </div>
                </article>
            @empty
                <p class="py-6 text-center text-sm text-dark/60">{{ __('ui.no_notifications') }}</p>
            @endforelse
        </div>
    </div>
</div>
