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

        @if ($contactInfoOpen)
            <div class="fixed inset-y-0 left-1/2 z-[70] flex w-full max-w-[430px] -translate-x-1/2 items-end bg-black/45" role="dialog" aria-modal="true" aria-label="{{ __('ui.chat_contact_info') }}" wire:click.self="closeContactInfo">
                <section class="max-h-[88dvh] w-full overflow-y-auto rounded-t-3xl bg-white pb-[env(safe-area-inset-bottom)] shadow-2xl">
                    <header class="flex items-center justify-between border-b border-dark/10 px-5 py-4"><h2 class="font-semibold text-dark">{{ __('ui.chat_contact_info') }}</h2><button type="button" wire:click="closeContactInfo" aria-label="{{ __('ui.close') }}" class="grid size-9 place-items-center rounded-full bg-light text-dark"><x-icon name="close" class="size-4" /></button></header>
                    <div class="flex flex-col items-center border-b border-dark/10 px-5 py-6 text-center">
                        @if ($group)
                            <span class="mb-3 grid size-20 place-items-center rounded-full bg-dark text-2xl font-semibold text-mint">{{ mb_strtoupper(mb_substr($group->name, 0, 1)) }}</span>
                        @else
                            <span class="mb-3 grid size-20 shrink-0 place-items-center overflow-hidden rounded-full bg-sky text-2xl font-semibold text-on-sky">@if ($person?->profile_photo_path)<img src="{{ route('profile.photo.show', ['path' => $person->profile_photo_path]) }}" alt="" class="h-full w-full object-cover">@else{{ mb_strtoupper(mb_substr($displayName ?? '?', 0, 1)) }}@endif</span>
                        @endif
                        <h3 class="text-lg font-semibold text-dark">{{ $group?->name ?? $displayName }}</h3>
                        @if ($person && $displayName !== $person->name)<p class="mt-1 text-sm text-dark/55">{{ $person->name }}</p>@endif
                        <p class="mt-1 text-sm text-dark/60">{{ $group ? $group->members->count().' '.__('ui.chat_group_members_short') : __('ui.chat_text_only') }}</p>
                    </div>
                    @if ($connection)
                        <section class="border-b border-dark/10 px-5 py-4">
                            <h3 class="font-semibold text-dark">{{ __('ui.chat_nickname_title') }}</h3>
                            <p class="mt-1 text-xs leading-relaxed text-dark/60">{{ __('ui.chat_nickname_hint') }}</p>
                            <form wire:submit="saveContactNickname" class="mt-3 space-y-2">
                                <label for="chat-contact-nickname" class="sr-only">{{ __('ui.chat_nickname_label') }}</label>
                                <input id="chat-contact-nickname" name="contact_nickname" wire:model="contactNickname" maxlength="50" class="field" placeholder="{{ __('ui.chat_nickname_placeholder') }}">
                                @error('contactNickname')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                                <div class="flex gap-2">
                                    <button class="btn flex-1">{{ __('ui.save') }}</button>
                                    @if ($contactNickname !== '')<button type="button" wire:click="clearContactNickname" class="btn-soft flex-1">{{ __('ui.chat_nickname_reset') }}</button>@endif
                                </div>
                            </form>
                        </section>
                    @endif
                    @if ($group)
                        <section class="border-b border-dark/10 px-5 py-4">
                            <h3 class="font-semibold text-dark">{{ $isGroupAdmin ? __('ui.chat_group_manage') : __('ui.chat_group_members') }}</h3>
                            @if ($isGroupAdmin)
                                @error('groupMembers')<p class="mt-2 text-xs text-red-600">{{ $message }}</p>@enderror
                                <form wire:submit="inviteToGroup({{ $group->id }})" class="mt-3 flex gap-2">
                                    <select id="chat-invite-user" name="invite_user_id" wire:model="inviteUserId" class="field min-w-0 flex-1"><option value="">{{ __('ui.chat_group_choose_invite') }}</option>@foreach ($inviteableUsers as $inviteablePerson)<option value="{{ $inviteablePerson->id }}">{{ $inviteablePerson->name }}</option>@endforeach</select>
                                    <button class="btn shrink-0 px-3">{{ __('ui.chat_group_invite') }}</button>
                                </form>
                                @error('inviteUserId')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                            @endif
                            <ul class="mt-3 space-y-1">
                                @foreach ($group->members as $member)
                                    <li wire:key="group-member-{{ $group->id }}-{{ $member->id }}" class="flex items-center justify-between gap-3 rounded-xl px-2 py-2 text-sm"><span class="min-w-0 text-dark"><span class="block truncate">{{ $member->display_name ?? $member->name }} @if ($member->pivot->role === 'admin') <span class="text-xs text-dark/50">· {{ __('ui.chat_group_admin') }}</span> @endif</span>@if (($member->display_name ?? $member->name) !== $member->name)<span class="block truncate text-[10px] text-dark/50">{{ $member->name }}</span>@endif</span>@if ($isGroupAdmin && ($member->id !== auth()->id() || $group->members->where('pivot.role', 'admin')->count() > 1))<button type="button" wire:click="removeGroupMember({{ $group->id }}, {{ $member->id }})" data-confirm="{{ __('ui.chat_group_remove_confirm') }}" class="shrink-0 text-xs font-medium text-red-600">{{ __('ui.chat_group_remove') }}</button>@endif</li>
                                @endforeach
                            </ul>
                        </section>
                    @endif
                    @if ($connection || ($group && $isGroupAdmin))
                        @php($currentRetentionDays = $connection?->retention_days ?? $group?->retention_days ?? 30)
                        <section class="border-b border-dark/10 px-5 py-4">
                            <h3 class="font-semibold text-dark">{{ __('ui.chat_retention') }}</h3><p class="mt-1 text-xs text-dark/60">{{ __('ui.chat_retention_label') }}</p>
                            <div x-data="{ open: false }" x-on:keydown.escape.window="open = false" x-on:click.outside="open = false" class="relative mt-2">
                                <button type="button" x-on:click="open = !open" aria-haspopup="listbox" x-bind:aria-expanded="open.toString()" class="chat-retention-control field flex h-10 min-h-0 w-full items-center justify-between px-3 py-2 text-left text-sm"><span>{{ __('ui.chat_retention_days', ['days' => $currentRetentionDays]) }}</span><x-icon name="chevron-down" class="size-4" /></button>
                                <div x-cloak x-show="open" role="listbox" class="chat-retention-options absolute inset-x-0 top-full z-30 mt-1 max-h-40 overflow-y-auto overscroll-contain rounded-xl border border-dark/10 bg-white p-1 shadow-lg">
                                    @foreach ([1, 3, 5, 7, 15, 30] as $days)
                                        <button type="button" role="option" aria-selected="{{ $currentRetentionDays === $days ? 'true' : 'false' }}" wire:click="updateRetentionDays({{ $days }})" x-on:click="open = false" class="chat-retention-option block w-full rounded-lg px-3 py-2 text-left text-sm hover:bg-light {{ $currentRetentionDays === $days ? 'bg-light font-semibold text-nav' : 'text-dark' }}">{{ __('ui.chat_retention_days', ['days' => $days]) }}</button>
                                    @endforeach
                                </div>
                            </div>
                        </section>
                    @endif
                    @if ($group && $isGroupAdmin)
                        <div class="px-5 py-4"><button type="button" wire:click="deleteGroup({{ $group->id }})" data-confirm="{{ __('ui.chat_group_delete_confirm') }}" class="w-full rounded-xl bg-red-50 px-4 py-3 text-left text-sm font-medium text-red-700">{{ __('ui.chat_group_delete') }}</button></div>
                    @elseif ($connection)
                        <div class="px-5 py-4"><button type="button" wire:click="disconnect({{ $connection->id }})" data-confirm="{{ __('ui.chat_disconnect_confirm') }}" class="w-full rounded-xl bg-red-50 px-4 py-3 text-left text-sm font-medium text-red-700">{{ __('ui.chat_disconnect') }}</button></div>
                    @endif
                </section>
            </div>
        @endif
        <div id="chat-messages" data-chat-user-id="{{ auth()->id() }}" x-data="{}" x-init="if (!$el.querySelector('[data-chat-first-unread]')) requestAnimationFrame(() => { $el.scrollTop = $el.scrollHeight })" class="min-h-0 flex-1 space-y-2 overflow-y-auto px-4 py-3">
            @if ($hasOlderMessages)
                <div class="py-1 text-center"><button type="button" wire:click="loadOlderMessages" class="rounded-full bg-light px-3 py-1.5 text-xs text-dark/70">{{ __('ui.chat_load_older') }}</button></div>
            @endif
            @forelse ($messages as $chatMessage)
                @if (isset($chatDateSeparators[$chatMessage->id]))
                    @php($dateSeparator = $chatDateSeparators[$chatMessage->id])
                    <div data-chat-date-separator="{{ $dateSeparator['date'] }}" class="{{ $dateSeparator['sticky'] ? 'sticky top-1 z-20 flex justify-center py-1' : 'flex justify-center py-1' }}">
                        <span class="rounded-full bg-light/95 px-3 py-1 text-[11px] font-medium text-dark/70 shadow-sm backdrop-blur">{{ $dateSeparator['label'] }}</span>
                    </div>
                @endif
                @if ($chatMessage->id === $unreadMessageId)
                    <div data-chat-first-unread class="py-2 text-center"><span class="rounded-full bg-sky/10 px-3 py-1 text-[10px] font-medium text-nav">{{ __('ui.chat_unread_messages') }}</span></div>
                @endif
                @php($attachments = $chatMessage->imageAttachments())
                <div id="chat-message-{{ $chatMessage->id }}" data-chat-message-id="{{ $chatMessage->id }}" data-chat-sender-id="{{ $chatMessage->sender_id }}" wire:key="chat-message-{{ $chatMessage->id }}" class="flex {{ $chatMessage->sender_id === auth()->id() ? 'justify-end' : 'justify-start' }}">
                    <div class="flex max-w-[90%] items-start gap-2 {{ $chatMessage->sender_id === auth()->id() ? 'flex-row-reverse' : '' }}">
                        @if ($group)
                            <span class="grid size-8 shrink-0 place-items-center overflow-hidden rounded-full bg-sky text-[10px] font-semibold text-on-sky">@if ($chatMessage->sender?->profile_photo_path)<img src="{{ route('profile.photo.show', ['path' => $chatMessage->sender->profile_photo_path]) }}" alt="" class="h-full w-full object-cover">@else{{ mb_strtoupper(mb_substr($chatMessage->sender?->name ?? '?', 0, 1)) }}@endif</span>
                        @endif
                        <div class="min-w-0">
                            @if ($group)<p class="mb-1 truncate text-[10px] font-medium text-dark/60 {{ $chatMessage->sender_id === auth()->id() ? 'text-right' : '' }}">{{ $chatMessage->sender?->display_name ?? $chatMessage->sender?->name }}</p>@if ($chatMessage->sender && ($chatMessage->sender->display_name ?? $chatMessage->sender->name) !== $chatMessage->sender->name)<p class="mb-1 truncate text-[9px] leading-tight text-dark/45 {{ $chatMessage->sender_id === auth()->id() ? 'text-right' : '' }}">{{ $chatMessage->sender->name }}</p>@endif @endif
                            <div class="rounded-2xl {{ $attachments !== [] ? 'px-1 py-1' : 'px-2 py-2' }} text-sm {{ $chatMessage->sender_id === auth()->id() ? ($group ? 'rounded-tr-md' : 'rounded-br-md').' bg-main text-on-main' : ($group ? 'rounded-tl-md' : 'rounded-bl-md').' bg-light text-dark' }}">
                                @if ($sticker = $chatMessage->sticker())
                                    <p role="img" aria-label="{{ __('ui.chat_sticker') }}" class="px-2 py-1 text-5xl leading-none">{{ $sticker }}</p>
                                @elseif ($attachments !== [])
                                    @php($gallery = collect($attachments)->map(function ($image, $index) use ($chatMessage) { $uuid = App\Support\ChatConversationUuid::from('attachment', $chatMessage->id, $index); $url = route('chat.attachment', $uuid); return ['url' => $url, 'downloadUrl' => $url.'?download=1', 'downloadName' => 'put-'.$uuid.'.webp']; })->values()->all())
                                    <div class="relative {{ count($attachments) > 1 ? 'grid w-56 max-w-full grid-cols-2 gap-1' : 'w-fit' }}">
                                        @foreach (range(0, min(count($attachments), 4) - 1) as $index)
                                            @if (count($attachments) > 4 && $index === 3)
                                                <button type="button" data-chat-image-open data-image-gallery="{{ json_encode($gallery, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG) }}" data-image-index="3" aria-label="{{ __('ui.chat_photo_open') }}" class="relative aspect-square w-full overflow-hidden rounded-xl bg-black/70 text-2xl font-semibold text-white">+{{ count($attachments) - 3 }}</button>
                                            @else
                                                <button type="button" data-chat-image-open data-image-gallery="{{ json_encode($gallery, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG) }}" data-image-index="{{ $index }}" aria-label="{{ __('ui.chat_photo_open') }}" @if (count($attachments) === 1) style="width: min(70vw, 280px); max-width: 100%" @endif class="{{ count($attachments) > 1 ? 'relative aspect-square w-full overflow-hidden rounded-xl' : 'relative flex h-40 w-full max-w-full items-center justify-center overflow-hidden rounded-xl' }}">
                                                    <img src="{{ $gallery[$index]['url'] }}" alt="{{ __('ui.chat_image') }}" loading="lazy" @if ($attachments[$index]['width'] && $attachments[$index]['height']) width="{{ $attachments[$index]['width'] }}" height="{{ $attachments[$index]['height'] }}" @endif class="size-full object-cover">
                                                </button>
                                            @endif
                                        @endforeach
                                        <time wire:ignore data-chat-local-time datetime="{{ $chatMessage->created_at->copy()->utc()->toIso8601String() }}" class="pointer-events-none absolute bottom-1 right-1 z-10 rounded-md bg-black/60 px-1.5 py-0.5 text-[10px] text-white">{{ $chatMessage->created_at->copy()->timezone('Asia/Jakarta')->format('H:i') }}</time>
                                    </div>
                                    @if ($attachments[0]['caption'] !== '')<p class="whitespace-pre-wrap break-words px-1 pt-2">{{ $attachments[0]['caption'] }}</p>@endif
                                @else
                                    <p class="whitespace-pre-wrap break-words px-1">{{ $chatMessage->body }}</p>
                                @endif
                                @if ($attachments === [])<time wire:ignore data-chat-local-time datetime="{{ $chatMessage->created_at->copy()->utc()->toIso8601String() }}" class="mt-1 block text-right text-[10px] opacity-60">{{ $chatMessage->created_at->copy()->timezone('Asia/Jakarta')->format('H:i') }}</time>@endif
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <p class="py-8 text-center text-sm text-dark/50">{{ __('ui.chat_first_message') }}</p>
            @endforelse
            @if ($hasNewerMessages)
                <div class="py-1 text-center"><button type="button" wire:click="loadNewerMessages" class="rounded-full bg-light px-3 py-1.5 text-xs text-dark/70">{{ __('ui.chat_load_newer') }}</button></div>
            @endif
        </div>

        <form wire:submit="send" data-chat-composer data-chat-mention-options="{{ json_encode($mentionOptions, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG) }}" class="chat-composer relative shrink-0 border-t p-2">
            @if ($showStickerPicker)
                <div role="group" aria-label="{{ __('ui.chat_stickers') }}" class="chat-sticker-picker mb-3 grid grid-cols-6 gap-2 rounded-2xl p-3">
                    @foreach (App\Models\ChatMessage::STICKERS as $sticker)
                        <button type="button" wire:key="chat-sticker-{{ md5($sticker) }}" wire:click="sendSticker('{{ $sticker }}')" aria-label="{{ __('ui.chat_send_sticker') }}" title="{{ __('ui.chat_send_sticker') }}" class="chat-sticker-option grid aspect-square place-items-center rounded-xl text-3xl">{{ $sticker }}</button>
                    @endforeach
                </div>
            @endif
            <div data-chat-mention-list hidden role="listbox" class="absolute inset-x-2 bottom-full z-20 mb-2 max-h-48 overflow-y-auto rounded-xl border border-dark/10 bg-white p-1 shadow-lg"></div>
            <div data-chat-photo-queue wire:ignore hidden aria-live="polite" class="mb-2">
                <div class="flex items-center gap-2 px-2 py-1.5 text-[10px]">
                    <span data-chat-photo-count class="shrink-0 font-semibold text-nav"></span>
                    <div class="min-w-0 flex-1">
                        <div data-chat-photo-state class="text-dark/60"></div>
                        <div data-chat-photo-progress role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" class="mt-1 h-1 overflow-hidden rounded-full bg-dark/10">
                            <div data-chat-photo-progress-bar class="h-full rounded-full bg-nav transition-[width]" style="width: 0%"></div>
                        </div>
                    </div>
                    <button type="button" data-chat-photo-cancel aria-label="{{ __('ui.cancel') }}" title="{{ __('ui.cancel') }}" class="grid size-7 shrink-0 place-items-center rounded-full text-dark/60 transition hover:bg-light hover:text-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-nav">&times;</button>
                </div>
            </div>
            @if ($errors->has('message') || $errors->has('photos') || $errors->has('photos.*'))
                <div role="alert" aria-live="assertive" class="chat-composer-error mb-2 px-2 text-xs" x-init="window.setTimeout(() => $wire.clearComposerValidation(@js($this->composerValidationVersion)), 5000)">
                    @error('message') <p>{{ $message }}</p> @enderror
                    @error('photos') <p>{{ $message }}</p> @enderror
                    @error('photos.*') <p>{{ $message }}</p> @enderror
                </div>
            @endif
            <div class="flex items-end gap-1.5">
                <button type="button" wire:click="toggleStickerPicker" aria-label="{{ __('ui.chat_stickers') }}" aria-expanded="{{ $showStickerPicker ? 'true' : 'false' }}" class="chat-composer-action grid size-10 shrink-0 place-items-center rounded-full transition"><span class="text-[25px] leading-none">☺</span></button>
                <textarea id="chat-message" name="message" data-chat-mention-input wire:model="message" rows="1" maxlength="2000" class="chat-composer-input min-h-11 max-h-28 min-w-0 flex-1 resize-none rounded-[22px] border-0 px-4 py-2.5 text-[15px] leading-5 outline-none" placeholder="{{ __('ui.chat_message_placeholder') }}"></textarea>
                <label class="chat-composer-action grid size-10 shrink-0 cursor-pointer place-items-center rounded-full transition" aria-label="{{ __('ui.chat_add_photo') }}" title="{{ __('ui.chat_add_photo') }}"><x-icon name="image" class="size-5" /><input id="chat-photo-upload" name="photos" type="file" accept="image/jpeg,image/png,image/webp" multiple data-chat-photo-input data-chat-photo-converting="{{ __('ui.chat_photo_converting') }}" data-chat-photo-uploading="{{ __('ui.chat_photo_uploading') }}" data-chat-photo-ready="{{ __('ui.chat_photo_ready') }}" data-chat-photo-error="{{ __('ui.chat_photo_conversion_error') }}" data-chat-photo-failed="{{ __('ui.chat_photo_failed') }}" data-chat-photo-limit-error="{{ __('ui.chat_photo_too_many') }}" data-chat-photo-busy="{{ __('ui.chat_photo_busy') }}" class="sr-only"></label>
                <button data-chat-send-button class="relative grid size-11 shrink-0 place-items-center rounded-full bg-[#00a884] text-white transition hover:bg-[#008f72] disabled:cursor-not-allowed disabled:opacity-60" aria-label="{{ __('ui.chat_send') }}"><x-icon name="send" wire:loading.remove wire:target="send" class="size-5" /><span wire:loading wire:target="send" class="app-spinner absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2"></span></button>
            </div>
        </form>
    </section>
    <div data-chat-image-viewer data-photo-position="{{ __('ui.chat_photo_position') }}" wire:ignore hidden role="dialog" aria-modal="true" aria-label="{{ __('ui.chat_image') }}" class="fixed inset-y-0 left-1/2 z-50 w-full max-w-[430px] -translate-x-1/2 bg-black">
        <button type="button" data-chat-image-close aria-label="{{ __('ui.close') }}" class="absolute left-4 top-4 z-10 grid size-11 place-items-center rounded-full bg-white/15 text-white"><x-icon name="back" class="size-5" /></button>
        <a data-chat-image-download href="#" aria-label="{{ __('ui.chat_photo_download') }}" title="{{ __('ui.chat_photo_download') }}" class="absolute right-4 top-4 z-10 grid size-11 place-items-center rounded-full bg-white/15 text-white"><x-icon name="download" class="size-5" /></a>
        <div data-chat-image-stage class="absolute inset-x-0 bottom-32 top-16 flex touch-pan-y items-center justify-center px-1">
            <img data-chat-image-full alt="{{ __('ui.chat_image') }}" class="max-h-full max-w-full object-contain">
        </div>
        <div class="absolute bottom-3 left-1/2 flex -translate-x-1/2 flex-col items-center">
            <p data-chat-image-position hidden class="mb-2 text-xs font-medium text-white/80"></p>
            <div data-chat-image-strip hidden class="flex max-w-[min(90vw,480px)] gap-2 overflow-x-auto rounded-xl bg-white/10 p-2"></div>
        </div>
    </div>
</div>
