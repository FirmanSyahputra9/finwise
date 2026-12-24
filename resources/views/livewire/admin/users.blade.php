<x-layout.screen :title="__('ui.admin_users')" :subtitle="__('ui.admin_users_subtitle')" :exit-to-more="true">
    <div wire:poll.15s class="space-y-4">
        @if (session('status'))
            <p class="flex items-center gap-2 rounded-xl bg-white px-4 py-3 text-sm text-dark"><x-icon name="check" class="size-4 shrink-0 text-nav" />{{ session('status') }}</p>
        @endif

        <section class="card-3d space-y-3 rounded-2xl bg-white p-4">
            <div class="flex items-center justify-between gap-2">
                <div><h2 class="font-semibold">{{ __('ui.admin_active_users') }}</h2><p class="text-xs text-dark/60">{{ __('ui.admin_active_user_count', ['count' => $onlineUsers->count()]) }}</p></div>
                @if ($sessionControlAvailable)
                    <x-ui.button type="button" variant="danger" wire:click="endOtherSessions" wire:loading.attr="disabled" wire:target="endOtherSessions" data-confirm="{{ __('ui.admin_end_sessions_confirm') }}" class="rounded-xl px-3 py-2 text-xs font-semibold disabled:opacity-50">{{ __('ui.admin_end_sessions') }}</x-ui.button>
                @endif
            </div>
            @if (! $sessionControlAvailable)
                <p class="text-xs text-dark/60">{{ __('ui.admin_sessions_database_required') }}</p>
            @else
                <div class="space-y-1">
                    @forelse ($onlineUsers as $onlineUser)
                        <p wire:key="online-user-{{ $onlineUser->id }}" class="flex items-center gap-2 text-sm"><span class="size-2 rounded-full bg-emerald-500"></span><span class="truncate">{{ $onlineUser->name }}</span>@if ($onlineUser->id === 1)<span class="rounded-full bg-light px-2 py-0.5 text-[10px]">{{ __('ui.admin_label') }}</span>@endif</p>
                    @empty
                        <p class="text-xs text-dark/60">{{ __('ui.admin_no_active_users') }}</p>
                    @endforelse
                </div>
            @endif
        </section>

        <div class="flex items-center gap-2">
            <label class="flex min-w-0 flex-1 items-center gap-2 rounded-2xl bg-white px-4"><x-icon name="search" class="size-5 shrink-0 text-nav" /><span class="sr-only">{{ __('ui.admin_user_search') }}</span><input id="admin-user-search" type="search" wire:model.live.debounce.250ms="search" class="field min-w-0 flex-1 border-0 bg-transparent" placeholder="{{ __('ui.admin_user_search') }}"></label>
            <button type="button" wire:click="create" class="primary-button inline-flex size-11 shrink-0 items-center justify-center" aria-label="{{ __('ui.admin_user_create') }}" title="{{ __('ui.admin_user_create') }}"><x-icon name="user-plus" class="size-5" /></button>
        </div>

        @if ($creating || $editingUserId)
            <form wire:submit="save" class="card-3d space-y-3 rounded-2xl bg-white p-4">
                <h2 class="flex items-center gap-2 font-semibold"><x-icon name="{{ $creating ? 'user-plus' : 'edit' }}" class="size-4 text-nav" />{{ $creating ? __('ui.admin_user_create') : __('ui.admin_user_edit') }}</h2>
                <label class="block text-sm">{{ __('ui.name') }}<input id="admin-edit-name" name="name" wire:model="name" class="field mt-1 w-full">@error('name')<span class="text-xs text-red-600">{{ $message }}</span>@enderror</label>
                <label class="block text-sm">{{ __('ui.email') }}<input id="admin-edit-email" name="email" type="email" wire:model="email" class="field mt-1 w-full">@error('email')<span class="text-xs text-red-600">{{ $message }}</span>@enderror</label>
                <div class="block text-sm"><label for="admin-user-password">{{ __('ui.admin_user_password') }}</label><x-forms.password-input id="admin-user-password" wire:model="password" autocomplete="new-password" class="field mt-1 w-full" />@error('password')<span class="text-xs text-red-600">{{ $message }}</span>@enderror</div>
                <div class="block text-sm"><label for="admin-user-password-confirmation">{{ __('ui.admin_user_password_confirmation') }}</label><x-forms.password-input id="admin-user-password-confirmation" wire:model="passwordConfirmation" autocomplete="new-password" class="field mt-1 w-full" />@error('passwordConfirmation')<span class="text-xs text-red-600">{{ $message }}</span>@enderror</div>
                @if ($editingUserId)<p class="text-xs text-dark/60">{{ __('ui.admin_user_password_hint') }}</p>@endif
                <div class="flex gap-2"><button class="primary-button inline-flex size-11 items-center justify-center" type="submit" aria-label="{{ __('ui.save') }}" title="{{ __('ui.save') }}"><x-icon name="check" class="size-5" /></button><button class="secondary-button inline-flex size-11 items-center justify-center" type="button" wire:click="cancelEdit" aria-label="{{ __('ui.cancel') }}" title="{{ __('ui.cancel') }}"><x-icon name="close" class="size-5" /></button></div>
            </form>
        @endif

        <p class="flex items-center gap-2 text-sm text-dark/70"><x-icon name="users" class="size-4" />{{ __('ui.admin_user_count', ['count' => $users->total()]) }}</p>
        <div class="space-y-2">
            @forelse ($users as $user)
                <article wire:key="admin-user-{{ $user->id }}" class="card-3d flex items-center justify-between gap-2 rounded-2xl bg-white p-2">
                    <div class="min-w-0"><p class="flex items-center gap-1 truncate font-semibold">@if ($user->is_online)<span class="size-2 shrink-0 rounded-full bg-emerald-500" title="{{ __('ui.chat_online') }}"></span>@endif{{ $user->name }}</p><p class="truncate text-sm text-dark/70">{{ $user->email }}</p><p class="flex items-center gap-2 text-xs text-dark/50"><span class="inline-flex items-center gap-1" title="{{ __('ui.admin_user_joined', ['date' => $user->created_at?->format('d M Y') ?? '—']) }}"><x-icon name="calendar" class="size-3" />{{ $user->created_at?->format('d M Y') ?? '—' }}</span><x-icon name="{{ $user->email_verified_at ? 'check' : 'close' }}" class="size-3" title="{{ $user->email_verified_at ? __('ui.admin_user_verified') : __('ui.admin_user_unverified') }}" /></p></div>
                    <div class="grid shrink-0 grid-cols-1 gap-0"><button type="button" wire:click="edit({{ $user->id }})" aria-label="{{ __('ui.edit_profile') }}" title="{{ __('ui.edit_profile') }}" class="inline-flex size-7 items-center justify-center text-nav"><x-icon name="edit" class="size-4" /></button><button type="button" wire:click="toggleEmailVerification({{ $user->id }})" aria-label="{{ $user->email_verified_at ? __('ui.admin_user_unverify_action') : __('ui.admin_user_verify_action') }}" title="{{ $user->email_verified_at ? __('ui.admin_user_unverify_action') : __('ui.admin_user_verify_action') }}" class="inline-flex size-7 items-center justify-center text-nav"><x-icon name="{{ $user->email_verified_at ? 'security' : 'check' }}" class="size-4" /></button><button type="button" wire:click="delete({{ $user->id }})" aria-label="{{ __('ui.delete') }}" title="{{ __('ui.delete') }}" data-confirm="{{ __('ui.admin_user_delete_confirm', ['name' => $user->name]) }}" class="inline-flex size-7 items-center justify-center text-red-600"><x-icon name="trash" class="size-4" /></button></div>
                </article>
            @empty
                <p class="rounded-2xl bg-white p-5 text-center text-sm text-dark/70">{{ __('ui.admin_user_empty') }}</p>
            @endforelse
        </div>
        <div>{{ $users->links() }}</div>
    </div>
</x-layout.screen>
