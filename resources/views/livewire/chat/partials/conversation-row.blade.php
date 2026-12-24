                            @php
                                $item = $row['conversation'];
                                $person = $row['person'];
                                $latestMessage = $item->latestMessage;
                                $preview = !$latestMessage
                                    ? __('ui.chat_preview_empty')
                                    : ($latestMessage->imageAttachments() !== []
                                        ? __('ui.chat_preview_photo')
                                        : ($latestMessage->sticker() ?? $latestMessage->body));
                                $title = $row['type'] === 'group' ? $item->name : ($person->display_name ?? $person->name);
                                $unreadCount = (int) ($item->unread_count ?? 0);
                            @endphp
                            <button type="button" wire:key="chat-{{ $row['type'] }}-{{ $item->id }}" wire:click="{{ $row['type'] === 'group' ? 'openGroup('.$item->id.')' : 'open('.$item->id.')' }}" class="flex w-full items-center gap-3 rounded-2xl bg-light p-3 text-left">
                                @if ($row['type'] === 'group')
                                    <span class="grid size-10 shrink-0 place-items-center rounded-full bg-dark font-semibold text-mint">{{ mb_strtoupper(mb_substr($title, 0, 1)) }}</span>
                                @else
                                    <span class="grid size-10 shrink-0 place-items-center overflow-hidden rounded-full bg-sky font-semibold text-on-sky">@if ($person->profile_photo_path)<img src="{{ route('profile.photo.show', ['path' => $person->profile_photo_path]) }}" alt="" class="h-full w-full object-cover">@else{{ mb_strtoupper(mb_substr($title ?? '?', 0, 1)) }}@endif</span>
                                @endif
                                    <span class="min-w-0 flex-1">
                                    <span class="flex items-center gap-1 truncate text-sm {{ $unreadCount > 0 ? 'font-semibold' : 'font-medium' }} text-dark">@if ($row['type'] === 'direct')<span class="size-2 shrink-0 rounded-full {{ $person->is_online ? 'bg-emerald-500' : 'bg-dark/20' }}" title="{{ $person->is_online ? __('ui.chat_online') : __('ui.chat_offline') }}"></span>@endif<span class="truncate">{{ $title }}</span>@if ($row['type'] === 'group')<span class="ml-2 text-[10px] font-normal text-dark/50">{{ __('ui.chat_groups') }}</span>@endif</span>
                                    @if ($row['type'] === 'direct' && $person->display_name !== $person->name)<span class="block truncate text-[10px] leading-tight text-dark/50">{{ $person->name }}</span>@endif
                                    <span class="block truncate text-xs text-dark/60">@if ($row['type'] === 'group' && $latestMessage?->sender){{ $latestMessage->sender->display_name ?? $latestMessage->sender->name }}: @endif{{ $preview }}</span>
                                </span>
                                @if ($unreadCount > 0)<span title="{{ __('ui.chat_unread_messages') }}" class="grid size-6 shrink-0 place-items-center rounded-full bg-red-600 px-1 text-[10px] font-semibold text-white">{{ min($unreadCount, 99) }}{{ $unreadCount > 99 ? '+' : '' }}</span>@endif
                                <x-icon name="chat" class="size-4 shrink-0 text-nav" />
                            </button>
