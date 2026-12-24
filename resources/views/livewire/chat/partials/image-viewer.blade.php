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
