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
