<div wire:poll.5s="pollNotifications" class="relative flex items-center gap-2" x-on:keydown.escape.window="$wire.open = false" x-on:click.outside="$wire.open = false">
    <div wire:ignore data-notification-toast>
        <audio data-notification-sound src="{{ asset('app/sound/notifications/notification.mp3') }}" preload="auto" class="hidden" aria-hidden="true"></audio>
        <div data-notification-toast-card data-toast-type="success" class="app-toast-position hidden flex w-[min(260px,calc(100vw-32px))] items-center gap-2 rounded-2xl px-3 py-2 text-[11px] font-semibold leading-4 shadow-xl ring-1 ring-black/10 bg-contrast-surface text-on-contrast-surface" role="status" aria-live="polite">
            <span data-notification-toast-spinner class="app-spinner hidden size-4 shrink-0 border-mint/40 border-t-mint"></span>
            <span data-notification-toast-check class="hidden size-4 shrink-0"><x-icon name="check" class="size-4" /></span>
            <span data-notification-toast-title class="block min-w-0 flex-1 truncate"></span>
            <button type="button" data-notification-toast-close class="shrink-0 text-base leading-none" aria-label="{{ __('ui.close') }}">&times;</button>
        </div>
    </div>
    <button type="button" wire:click="toggleOpen" aria-label="{{ __('ui.notifications') }}" data-notification-trigger class="relative grid size-[34px] place-items-center rounded-full bg-light text-ink">
        <x-icon name="bell" class="size-4" />
        @if ($unreadCount > 0)
            <span class="absolute -right-1 -top-1 grid min-h-4 min-w-4 place-items-center rounded-full bg-red-500 px-1 text-[9px] font-bold text-white">{{ $unreadCount > 9 ? '9+' : $unreadCount }}</span>
        @endif
    </button>

    <div x-show="$wire.open" x-cloak class="absolute right-0 top-11 z-50 w-[min(340px,calc(100vw-48px))] rounded-2xl bg-white p-4 text-left shadow-xl ring-1 ring-dark/10">
        <div class="mb-3 flex items-center justify-between">
            <h2 class="font-semibold text-dark">{{ __('ui.notifications') }}</h2>
            <div class="flex gap-2">
                @if ($vapidPublicKey = app(\App\Support\WebPush\WebPushSettings::class)->publicKey())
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
                    @if (($notification->data['type'] ?? null) === 'app_release')
                        <div class="grid grid-cols-[minmax(0,1fr)_auto] items-start gap-x-2 gap-y-1">
                            <p class="text-sm font-semibold text-dark">{{ isset($notification->data['title_key']) ? __('ui.'.$notification->data['title_key']) : ($notification->data['title'] ?? __('ui.financial_activity')) }}</p>
                            <div class="flex shrink-0 gap-2">
                                <button type="button" wire:click="openAppRelease('{{ $notification->id }}')" wire:loading.attr="disabled" wire:target="openAppRelease" class="app-release-action rounded-lg px-2.5 py-1.5 text-xs font-semibold">{{ __('ui.app_release_open') }}</button>
                                <button type="button" wire:click="delete('{{ $notification->id }}')" wire:loading.attr="disabled" wire:target="delete" aria-label="{{ __('ui.delete_notification') }}" class="text-sm text-red-500 disabled:opacity-50">&times;</button>
                            </div>
                            <p class="col-span-2 mt-0 text-xs leading-relaxed text-dark/75">{{ isset($notification->data['message_key']) ? __('ui.'.$notification->data['message_key'], $messageParams) : ($notification->data['message'] ?? '') }}</p>
                            <p class="col-span-2 mt-0 text-[10px] text-dark/50"><time datetime="{{ $notification->created_at->toIso8601String() }}" title="{{ $notification->display_datetime }}">{{ $notification->display_time }}</time></p>
                        </div>
                    @else
                        <div class="flex items-start justify-between gap-2">
                            <div>
                            <p class="text-sm font-semibold text-dark">{{ isset($notification->data['title_key']) ? __('ui.'.$notification->data['title_key']) : ($notification->data['title'] ?? __('ui.financial_activity')) }}</p>
                            <p class="mt-1 text-xs leading-relaxed text-dark/75">{{ isset($notification->data['message_key']) ? __('ui.'.$notification->data['message_key'], $messageParams) : ($notification->data['message'] ?? '') }}</p>
                            <p class="mt-1 text-[10px] text-dark/50"><time datetime="{{ $notification->created_at->toIso8601String() }}" title="{{ $notification->display_datetime }}">{{ $notification->display_time }}</time></p>
                            </div>
                            <div class="flex shrink-0 gap-2">
                            @if (($notification->data['type'] ?? null) === 'quiz_team_invitation')
                                @if (! $notification->read_at)
                                    <button type="button" wire:click="acceptTeamInvitation('{{ $notification->id }}')" wire:loading.attr="disabled" class="rounded-lg bg-nav px-2.5 py-1.5 text-xs font-semibold text-on-nav disabled:opacity-50">{{ __('ui.quiz_team_accept') }}</button>
                                    <button type="button" wire:click="declineTeamInvitation('{{ $notification->id }}')" wire:loading.attr="disabled" class="rounded-lg bg-light px-2.5 py-1.5 text-xs font-semibold text-dark disabled:opacity-50">{{ __('ui.quiz_team_decline') }}</button>
                                @endif
                            @elseif (($notification->data['type'] ?? null) === 'chat_connection_request')
                                @if (! $notification->read_at)
                                    <button type="button" wire:click="respondToChatConnection('{{ $notification->id }}', true)" wire:loading.attr="disabled" wire:target="respondToChatConnection" class="rounded-lg bg-nav px-2.5 py-1.5 text-xs font-semibold text-on-nav disabled:opacity-50">{{ __('ui.quiz_team_accept') }}</button>
                                    <button type="button" wire:click="respondToChatConnection('{{ $notification->id }}', false)" wire:loading.attr="disabled" wire:target="respondToChatConnection" class="rounded-lg bg-light px-2.5 py-1.5 text-xs font-semibold text-dark disabled:opacity-50">{{ __('ui.quiz_team_decline') }}</button>
                                @else
                                    <button type="button" wire:click="delete('{{ $notification->id }}')" wire:loading.attr="disabled" wire:target="delete" aria-label="{{ __('ui.delete_notification') }}" class="text-sm text-red-500 disabled:opacity-50">&times;</button>
                                @endif
                            @elseif (! $notification->read_at)
                                <button type="button" wire:click="markRead('{{ $notification->id }}')" aria-label="{{ __('ui.mark_read') }}" title="{{ __('ui.mark_read') }}" class="grid size-8 place-items-center rounded-full bg-contrast-surface text-on-contrast-surface"><x-icon name="check" class="size-4" /></button>
                                <button type="button" wire:click="delete('{{ $notification->id }}')" wire:loading.attr="disabled" wire:target="delete" aria-label="{{ __('ui.delete_notification') }}" class="text-sm text-red-500 disabled:opacity-50">&times;</button>
                            @else
                                <button type="button" wire:click="delete('{{ $notification->id }}')" wire:loading.attr="disabled" wire:target="delete" aria-label="{{ __('ui.delete_notification') }}" class="text-sm text-red-500 disabled:opacity-50">&times;</button>
                            @endif
                            </div>
                        </div>
                    @endif
                </article>
            @empty
                <p class="py-6 text-center text-sm text-dark/60">{{ __('ui.no_notifications') }}</p>
            @endforelse
        </div>
    </div>
</div>
