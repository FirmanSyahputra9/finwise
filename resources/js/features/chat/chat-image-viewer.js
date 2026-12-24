export function bindChatImageViewer() {
    if (document.documentElement.dataset.chatImageViewerBound === 'true') return;
    document.documentElement.dataset.chatImageViewerBound = 'true';

    let lastImageButton = null;
    let imageGallery = [];
    let imageIndex = 0;
    let swipeStart = null;
    const renderImageStrip = (viewer) => {
        const strip = viewer.querySelector('[data-chat-image-strip]');
        const position = viewer.querySelector('[data-chat-image-position]');
        strip.replaceChildren();
        strip.hidden = imageGallery.length < 2;
        position.hidden = imageGallery.length < 2;

        imageGallery.forEach((image, index) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.dataset.chatImageThumb = 'true';
            button.dataset.imageIndex = String(index);
            button.className = 'relative size-14 shrink-0 overflow-hidden rounded-lg border-2 border-transparent';
            button.setAttribute('aria-label', `${index + 1} / ${imageGallery.length}`);
            const thumbnail = document.createElement('img');
            thumbnail.src = image.url;
            thumbnail.alt = '';
            thumbnail.loading = 'lazy';
            thumbnail.className = 'size-full object-cover';
            const number = document.createElement('span');
            number.className = 'absolute bottom-0 right-0 rounded-tl bg-black/70 px-1 text-[9px] text-white';
            number.textContent = String(index + 1);
            button.append(thumbnail, number);
            strip.append(button);
        });
    };
    const showImage = (viewer, index) => {
        imageIndex = (index + imageGallery.length) % imageGallery.length;
        const image = imageGallery[imageIndex];
        viewer.querySelector('[data-chat-image-full]').src = image.url;
        const download = viewer.querySelector('[data-chat-image-download]');
        download.href = image.downloadUrl;
        download.download = image.downloadName;
        const position = viewer.querySelector('[data-chat-image-position]');
        position.textContent = viewer.dataset.photoPosition
            .replace(':current', String(imageIndex + 1))
            .replace(':total', String(imageGallery.length));
        viewer.querySelectorAll('[data-chat-image-thumb]').forEach((button, index) => {
            button.classList.toggle('border-white', index === imageIndex);
            button.classList.toggle('border-transparent', index !== imageIndex);
            button.setAttribute('aria-current', index === imageIndex ? 'true' : 'false');
            if (index === imageIndex) button.scrollIntoView({ block: 'nearest', inline: 'center', behavior: 'smooth' });
        });
    };
    const closeViewer = (viewer) => {
        const image = viewer.querySelector('[data-chat-image-full]');
        const download = viewer.querySelector('[data-chat-image-download]');
        viewer.hidden = true;
        image.removeAttribute('src');
        download.href = '#';
        download.removeAttribute('download');
        imageGallery = [];
        imageIndex = 0;
        viewer.querySelector('[data-chat-image-strip]').replaceChildren();
        viewer.querySelector('[data-chat-image-position]').textContent = '';
        lastImageButton?.focus();
        lastImageButton = null;
    };

    document.addEventListener('click', (event) => {
        const openButton = event.target.closest?.('[data-chat-image-open]');
        if (openButton) {
            const viewer = document.querySelector('[data-chat-image-viewer]');
            if (!viewer) return;
            lastImageButton = openButton;
            try {
                imageGallery = JSON.parse(openButton.dataset.imageGallery || '[]');
            } catch (_) { imageGallery = []; }
            if (imageGallery.length === 0) return;
            viewer.hidden = false;
            renderImageStrip(viewer);
            showImage(viewer, Number(openButton.dataset.imageIndex || 0));
            viewer.querySelector('[data-chat-image-close]').focus();
            return;
        }

        const viewer = document.querySelector('[data-chat-image-viewer]');
        const thumbnail = event.target.closest?.('[data-chat-image-thumb]');
        if (viewer && !viewer.hidden && thumbnail) {
            showImage(viewer, Number(thumbnail.dataset.imageIndex));
            return;
        }
        if (viewer && !viewer.hidden && (event.target === viewer || event.target.closest?.('[data-chat-image-close]'))) {
            closeViewer(viewer);
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;
        const viewer = document.querySelector('[data-chat-image-viewer]');
        if (viewer && !viewer.hidden) closeViewer(viewer);
    });

    document.addEventListener('keydown', (event) => {
        const viewer = document.querySelector('[data-chat-image-viewer]');
        if (!viewer || viewer.hidden || imageGallery.length < 2) return;
        if (event.key === 'ArrowLeft') showImage(viewer, imageIndex - 1);
        if (event.key === 'ArrowRight') showImage(viewer, imageIndex + 1);
    });

    document.addEventListener('pointerdown', (event) => {
        const stage = event.target.closest?.('[data-chat-image-stage]');
        const viewer = document.querySelector('[data-chat-image-viewer]');
        if (!stage || !viewer || viewer.hidden || imageGallery.length < 2) return;
        swipeStart = { x: event.clientX, y: event.clientY, pointerId: event.pointerId };
    });

    document.addEventListener('pointerup', (event) => {
        if (!swipeStart || swipeStart.pointerId !== event.pointerId) return;
        const deltaX = event.clientX - swipeStart.x;
        const deltaY = event.clientY - swipeStart.y;
        swipeStart = null;
        if (Math.abs(deltaX) < 45 || Math.abs(deltaX) <= Math.abs(deltaY) * 1.2) return;
        const viewer = document.querySelector('[data-chat-image-viewer]');
        if (viewer && !viewer.hidden) showImage(viewer, imageIndex + (deltaX < 0 ? 1 : -1));
    });

    document.addEventListener('pointercancel', () => { swipeStart = null; });
}
