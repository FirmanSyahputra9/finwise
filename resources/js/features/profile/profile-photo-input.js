export function bindProfilePhotoInput() {
    const input = document.querySelector('[data-profile-photo-input]');
    if (!input || input.dataset.bound === 'true') return;
    input.dataset.bound = 'true';

    input.addEventListener('change', async () => {
        const file = input.files?.[0];
        if (!file) return;

        const status = input.closest('div')?.querySelector('[data-profile-photo-status]');
        const toastKey = 'profile-photo';
        const setStatus = (message, type = 'success', duration = 3000) => {
            if (status) status.textContent = message;
            if (message) window.finwiseToast.show(message, type, duration, toastKey);
            else window.finwiseToast.dismiss(toastKey);
        };
        const conversionError = input.dataset.photoError || 'Could not convert this image to WebP.';
        const uploadError = input.dataset.photoUploadError || 'Could not upload this photo. Please try again.';
        const saveError = input.dataset.photoSaveError || 'Could not save this photo. Please try again.';

        let bitmap;
        try {
            if (!file.type.startsWith('image/')) throw new Error(conversionError);
            setStatus(input.dataset.photoCrop || 'Adjust the crop, then save.', 'info');

            bitmap = await createImageBitmap(file);
            const modal = input.parentElement.querySelector('[data-photo-crop-modal]');
            const canvas = modal.querySelector('[data-photo-crop-canvas]');
            const context = canvas.getContext('2d');
            if (!context) throw new Error(conversionError);
            const zoom = modal.querySelector('[data-photo-crop-zoom]');
            zoom.value = '1';
            const cropSize = canvas.width;
            let scale = Math.max(cropSize / bitmap.width, cropSize / bitmap.height);
            let offsetX = (cropSize - bitmap.width * scale) / 2;
            let offsetY = (cropSize - bitmap.height * scale) / 2;
            const draw = () => {
                context.clearRect(0, 0, cropSize, cropSize);
                context.fillStyle = '#f1f5f9';
                context.fillRect(0, 0, cropSize, cropSize);
                context.drawImage(bitmap, offsetX, offsetY, bitmap.width * scale, bitmap.height * scale);
            };
            const clamp = () => {
                const width = bitmap.width * scale;
                const height = bitmap.height * scale;
                offsetX = Math.min(0, Math.max(cropSize - width, offsetX));
                offsetY = Math.min(0, Math.max(cropSize - height, offsetY));
            };
            let dragging = false;
            let pointer = null;
            const canvasPoint = (event) => {
                const bounds = canvas.getBoundingClientRect();
                return {
                    x: (event.clientX - bounds.left) * cropSize / bounds.width,
                    y: (event.clientY - bounds.top) * cropSize / bounds.height,
                };
            };
            const move = (event) => {
                if (!dragging || !pointer) return;
                const point = canvasPoint(event);
                offsetX += point.x - pointer.x;
                offsetY += point.y - pointer.y;
                pointer = point;
                clamp(); draw();
            };
            const endDrag = () => { dragging = false; pointer = null; };
            canvas.onpointerdown = (event) => {
                dragging = true;
                pointer = canvasPoint(event);
                canvas.setPointerCapture(event.pointerId);
            };
            canvas.onpointermove = move;
            canvas.onpointerup = endDrag;
            canvas.onpointercancel = endDrag;
            zoom.oninput = () => {
                const oldScale = scale;
                const centerX = (cropSize / 2 - offsetX) / oldScale;
                const centerY = (cropSize / 2 - offsetY) / oldScale;
                scale = Math.max(cropSize / bitmap.width, cropSize / bitmap.height) * Number(zoom.value);
                offsetX = cropSize / 2 - centerX * scale;
                offsetY = cropSize / 2 - centerY * scale;
                clamp(); draw();
            };
            const cleanup = () => {
                modal.hidden = true;
                zoom.oninput = null;
                canvas.onpointerdown = canvas.onpointermove = canvas.onpointerup = canvas.onpointercancel = null;
                bitmap.close();
            };
            modal.hidden = false;
            draw();

            const result = await new Promise((resolve) => {
                modal.querySelector('[data-photo-crop-cancel]').onclick = () => resolve(null);
                modal.querySelector('[data-photo-crop-save]').onclick = async () => {
                    setStatus(input.dataset.photoConverting || 'Converting photo to WebP…', 'loading', 0);
                    const output = document.createElement('canvas');
                    output.width = output.height = 1024;
                    const out = output.getContext('2d');
                    const sourceX = -offsetX / scale;
                    const sourceY = -offsetY / scale;
                    const sourceSize = cropSize / scale;
                    out.drawImage(bitmap, sourceX, sourceY, sourceSize, sourceSize, 0, 0, output.width, output.height);
                    try {
                        let blob = null;
                        for (const quality of [.86, .76, .66, .56]) {
                            blob = await new Promise((done) => output.toBlob(done, 'image/webp', quality));
                            if (blob && blob.size <= 1.5 * 1024 * 1024) break;
                        }
                        resolve(blob);
                    }
                    catch (_) { resolve(null); }
                };
            });
            cleanup();
            if (!result) { setStatus(''); return; }
            if (result.type !== 'image/webp' || result.size > 1.5 * 1024 * 1024) throw new Error(conversionError);

            setStatus(input.dataset.photoUploading || 'Uploading photo…', 'loading', 0);
            const form = new FormData();
            form.append('photo', result, `profile-${Date.now()}.webp`);
            const response = await fetch(input.dataset.photoUrl, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                    'Accept': 'application/json',
                },
                body: form,
                credentials: 'same-origin',
            });
            const payload = await response.json().catch(() => ({}));
            if (!response.ok) throw new Error(payload.message || payload.errors?.photo?.[0] || uploadError);

            const avatar = document.querySelector('[data-profile-avatar]');
            if (avatar && payload.url) {
                avatar.innerHTML = '';
                const image = document.createElement('img');
                image.src = payload.url;
                image.alt = input.dataset.photoAlt || 'Profile photo';
                image.className = 'h-full w-full object-cover';
                avatar.append(image);
            }
            setStatus(payload.message || input.dataset.photoSaved || 'Profile photo saved.');
        } catch (error) {
            setStatus(error.message || saveError, 'error');
            if (bitmap && !bitmap.closed) bitmap.close();
        } finally {
            input.value = '';
        }
    });
}
