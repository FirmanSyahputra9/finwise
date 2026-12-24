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
@php($gallery = collect($attachments)->map(function ($image, $index) use ($chatMessage) { $uuid = App\Support\Chat\ChatConversationUuid::from('attachment', $chatMessage->id, $index); $url = route('chat.attachment', $uuid); return ['url' => $url, 'downloadUrl' => $url.'?download=1', 'downloadName' => 'put-'.$uuid.'.webp']; })->values()->all())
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
