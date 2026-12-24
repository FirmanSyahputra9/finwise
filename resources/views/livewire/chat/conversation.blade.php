<div wire:poll.5s class="h-dvh overflow-hidden bg-white">
    @php($person = $connection?->otherUser(auth()->id()))
    @php($displayName = $person?->display_name ?? $person?->name)
    @php($isGroupAdmin = $group?->members->firstWhere('id', auth()->id())?->pivot->role === 'admin')
    <section class="mx-auto flex h-full min-h-0 w-full max-w-[430px] flex-col overflow-hidden bg-white" role="region" aria-label="{{ $group?->name ?? $displayName }}">
        <header class="flex shrink-0 items-center gap-3 border-b border-dark/10 bg-white px-4 py-3">
            <a href="{{ route('chat') }}" wire:navigate aria-label="{{ __('ui.close') }}" class="grid size-10 shrink-0 place-items-center rounded-full bg-light text-dark"><x-icon name="back" class="size-5" /></a>
            <button type="button" wire:click="openContactInfo" aria-label="{{ __('ui.chat_contact_info') }}" class="flex min-w-0 flex-1 items-center gap-3 rounded-xl text-left">
                @if ($group)
                    <span class="grid size-11 shrink-0 place-items-center rounded-full bg-dark font-semibold text-mint">{{ mb_strtoupper(mb_substr($group->name, 0, 1)) }}</span>
                @else
                    <span class="grid size-11 shrink-0 place-items-center overflow-hidden rounded-full bg-sky font-semibold text-on-sky">@if ($person?->profile_photo_path)<img src="{{ route('profile.photo.show', ['path' => $person->profile_photo_path]) }}" alt="" class="h-full w-full object-cover">@else{{ mb_strtoupper(mb_substr($displayName ?? '?', 0, 1)) }}@endif</span>
                @endif
                <span class="min-w-0 flex-1">@if ($group)<span class="block truncate font-semibold text-dark">{{ $group->name }}</span><span class="block text-[11px] text-dark/50">{{ $group->members->count().' '.__('ui.chat_group_members_short') }}</span>@else<span class="block truncate font-semibold text-dark">{{ $displayName }}</span>@if ($displayName !== $person?->name)<span class="block truncate text-[10px] leading-tight text-dark/50">{{ $person?->name }}</span>@endif<span class="block text-[11px] text-dark/50">{{ $person?->is_online ? __('ui.chat_online') : __('ui.chat_offline') }}</span>@endif</span>
            </button>
            @if ($connection)
                <button type="button" data-voice-call-start data-start-url="{{ route('chat.calls.start', $connection->id) }}" data-remote-name="{{ $displayName }}" data-remote-account-name="{{ $person?->name }}" aria-label="{{ __('ui.chat_call_start') }}" title="{{ __('ui.chat_call_start') }}" class="grid size-9 shrink-0 place-items-center rounded-full bg-light text-nav">☎</button>
            @endif
        </header>

        @include('livewire.chat.partials.contact-info')
        @include('livewire.chat.partials.messages')
        @include('livewire.chat.partials.composer')
    </section>
    @include('livewire.chat.partials.image-viewer')
</div>
