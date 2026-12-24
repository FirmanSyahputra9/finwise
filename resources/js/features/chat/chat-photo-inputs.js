async function compressChatPhoto(file) {
    const bitmap = await createImageBitmap(file);
    try {
        let best = null;
        for (const maxDimension of [1600, 1400, 1200, 1000, 800]) {
            const ratio = Math.min(1, maxDimension / Math.max(bitmap.width, bitmap.height));
            const canvas = document.createElement('canvas');
            canvas.width = Math.max(1, Math.round(bitmap.width * ratio));
            canvas.height = Math.max(1, Math.round(bitmap.height * ratio));
            const context = canvas.getContext('2d');
            if (!context) throw new Error('Canvas is unavailable.');
            context.drawImage(bitmap, 0, 0, canvas.width, canvas.height);

            for (const quality of [.84, .74, .64, .54]) {
                const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/webp', quality));
                if (!blob || blob.type !== 'image/webp') throw new Error('WebP encoding is unavailable.');
                if (!best || blob.size < best.size) best = blob;
                if (blob.size <= 1.5 * 1024 * 1024) return blob;
            }
        }

        if (!best || best.size > 5 * 1024 * 1024) throw new Error('The compressed photo is too large.');
        return best;
    } finally {
        bitmap.close();
    }
}

export function bindChatPhotoInputs() {
    if (document.documentElement.dataset.chatPhotoBound === 'true') return;
    document.documentElement.dataset.chatPhotoBound = 'true';
    let queueActive = false;

    document.addEventListener('change', async (event) => {
        const input = event.target.closest?.('[data-chat-photo-input]');
        if (!input) return;
        event.preventDefault();
        event.stopImmediatePropagation();

        const files = Array.from(input.files || []);
        input.value = '';
        if (files.length === 0) return;

        const form = input.closest('form');
        const queue = form.querySelector('[data-chat-photo-queue]');
        const sendButton = form.querySelector('[data-chat-send-button]');
        if (form.dataset.photoQueueActive === 'true') {
            window.finwiseToast.show(input.dataset.chatPhotoBusy || 'Wait for the current photo queue to finish.', 'info', 4000);
            return;
        }
        const queuedCount = Number(form.dataset.photoCount || 0);
        if (files.length + queuedCount > 20) {
            window.finwiseToast.show(input.dataset.chatPhotoLimitError || 'You can send up to 20 photos in one message.', 'error', 5000);
            return;
        }

        const component = window.Livewire?.all().find((item) => item.el.contains(input));
        const wire = component?.$wire;
        if (!wire?.uploadMultiple) {
            window.finwiseToast.show(input.dataset.chatPhotoError || 'Could not process this photo.', 'error', 5000);
            return;
        }

        form.dataset.photoQueueActive = 'true';
        queueActive = true;
        input.disabled = true;
        sendButton.disabled = true;
        queue.hidden = false;

        const total = queuedCount + files.length;
        let completed = queuedCount;
        let failed = 0;
        let cancelled = false;
        const counter = queue.querySelector('[data-chat-photo-count]');
        const state = queue.querySelector('[data-chat-photo-state]');
        const track = queue.querySelector('[data-chat-photo-progress]');
        const bar = queue.querySelector('[data-chat-photo-progress-bar]');
        const cancelButton = queue.querySelector('[data-chat-photo-cancel]');
        const temporaryNames = form._chatTemporaryPhotoNames ??= [];
        state.textContent = input.dataset.chatPhotoConverting || 'Compressing photos to WebP…';
        bar.style.width = `${total > 0 ? (completed / total) * 100 : 0}%`;

        const cancelQueue = () => {
            if (cancelled) return;
            cancelled = true;
            wire.cancelUpload('photos');
            temporaryNames.splice(0).forEach((filename) => wire.removeUpload('photos', filename));
            form.dataset.photoCount = '0';
            cancelButton.onclick = null;
            queue.hidden = true;
        };
        cancelButton.onclick = cancelQueue;

        const updateProgress = (currentProgress = 0) => {
            counter.textContent = `${Math.min(total, completed + (completed < total ? 1 : 0))}/${total}`;
            const percentage = ((completed + currentProgress / 100) / total) * 100;
            bar.style.width = `${Math.min(100, percentage)}%`;
            track.setAttribute('aria-valuenow', String(Math.round(Math.min(100, percentage))));
        };
        updateProgress();

        for (let index = 0; index < files.length; index++) {
            if (cancelled) break;
            const file = files[index];
            updateProgress();

            try {
                if (!file.type.startsWith('image/')) throw new Error('Unsupported photo.');
                const blob = await compressChatPhoto(file);
                const converted = new File([blob], `chat-photo-${Date.now()}-${index}.webp`, { type: 'image/webp' });
                if (cancelled) break;
                state.textContent = input.dataset.chatPhotoUploading || 'Uploading photo…';
                await new Promise((resolve, reject) => {
                    wire.uploadMultiple(
                        'photos',
                        [converted],
                        (filenames) => {
                            const uploadedNames = Array.isArray(filenames) ? filenames : [filenames];
                            if (cancelled) uploadedNames.forEach((filename) => wire.removeUpload('photos', filename));
                            else temporaryNames.push(...uploadedNames);
                            resolve();
                        },
                        () => reject(new Error('Upload failed.')),
                        (progressEvent) => updateProgress(progressEvent.detail?.progress ?? 0),
                        () => reject(new Error('Upload cancelled.')),
                    );
                });
                if (cancelled) break;
                form.dataset.photoCount = String(Number(form.dataset.photoCount || 0) + 1);
            } catch (_) {
                if (cancelled) break;
                failed++;
                bar.classList.add('bg-red-500');
            }
            completed++;
            updateProgress();
            state.textContent = index < files.length - 1
                ? (input.dataset.chatPhotoConverting || 'Compressing photos to WebP…')
                : (failed > 0 ? (input.dataset.chatPhotoFailed || 'Some photos could not be processed.') : (input.dataset.chatPhotoReady || 'Photos ready to send'));
        }

        input.disabled = false;
        sendButton.disabled = false;
        delete form.dataset.photoQueueActive;
        queueActive = false;
    }, true);

    document.addEventListener('paste', (event) => {
        const form = event.target?.closest?.('[data-chat-composer]');
        if (!form) return;

        const clipboard = event.clipboardData;
        const itemFiles = Array.from(clipboard?.items || [])
            .filter((item) => item.kind === 'file' && item.type.startsWith('image/'))
            .map((item) => item.getAsFile())
            .filter(Boolean);
        // Some mobile keyboards expose pasted stickers through files instead of items.
        const files = itemFiles.length > 0 ? itemFiles : Array.from(clipboard?.files || [])
            .filter((file) => file.type.startsWith('image/'));
        const input = form.querySelector('[data-chat-photo-input]');
        if (files.length === 0 || !input || typeof DataTransfer === 'undefined') return;

        event.preventDefault();
        const transfer = new DataTransfer();
        files.forEach((file) => transfer.items.add(file));
        const textarea = form.querySelector('textarea');
        const pastedText = clipboard?.getData('text/plain');
        if (textarea && pastedText) {
            textarea.setRangeText(pastedText, textarea.selectionStart, textarea.selectionEnd, 'end');
            textarea.dispatchEvent(new Event('input', { bubbles: true }));
        }

        input.files = transfer.files;
        input.dispatchEvent(new Event('change', { bubbles: true }));
    });

    document.addEventListener('submit', (event) => {
        const form = event.target.closest?.('[data-chat-composer]');
        if (queueActive || form?.dataset.photoQueueActive === 'true') {
            event.preventDefault();
            event.stopImmediatePropagation();
        }
    }, true);

    document.addEventListener('chat-photos-sent', () => {
        const queue = document.querySelector('[data-chat-photo-queue]');
        if (queue) {
            queue.hidden = true;
            const progress = queue.querySelector('[data-chat-photo-progress-bar]');
            if (progress) progress.style.width = '0%';
            const cancelButton = queue.querySelector('[data-chat-photo-cancel]');
            if (cancelButton) cancelButton.onclick = null;
        }
        const form = document.querySelector('[data-chat-composer]');
        if (form) {
            delete form.dataset.photoCount;
            form._chatTemporaryPhotoNames = [];
        }
    });
}
