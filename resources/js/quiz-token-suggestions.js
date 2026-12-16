const tokens = ['@jawaban', '@gambar'];
const maxImageBytes = 1.5 * 1024 * 1024;

function tokenHost(field) {
    return [...document.querySelectorAll('[data-quiz-token-menu]')]
        .find((element) => element.dataset.quizTokenMenu === field.id);
}

function imageHost(field) {
    return [...document.querySelectorAll('[data-quiz-image-slots]')]
        .find((element) => element.dataset.quizImageSlots === field.id);
}

function readImageRefs(host) {
    try {
        return JSON.parse(atob(host.dataset.quizImageRefs || 'W10='));
    } catch (_) {
        return [];
    }
}

function clearLegacyTokenHighlight(field) {
    const parent = field.parentElement;
    parent?.querySelector('[data-quiz-token-highlight]')?.remove();

    if (parent?.dataset.quizTokenHighlightPositionManaged === 'true') {
        parent.style.position = parent.dataset.quizTokenOriginalParentPosition || '';
        delete parent.dataset.quizTokenHighlightPositionManaged;
        delete parent.dataset.quizTokenOriginalParentPosition;
    }

    if (field.dataset.quizTokenHighlighting !== 'true') return;

    field.style.color = field.dataset.quizTokenOriginalColor || '';
    field.style.backgroundColor = field.dataset.quizTokenOriginalBackground || '';
    field.style.position = field.dataset.quizTokenOriginalPosition || '';
    field.style.zIndex = field.dataset.quizTokenOriginalZIndex || '';
    field.style.webkitTextFillColor = field.dataset.quizTokenOriginalTextFill || '';
    delete field.dataset.quizTokenHighlighting;
    delete field.dataset.quizTokenOriginalColor;
    delete field.dataset.quizTokenOriginalBackground;
    delete field.dataset.quizTokenOriginalPosition;
    delete field.dataset.quizTokenOriginalZIndex;
    delete field.dataset.quizTokenOriginalTextFill;
}

function renderImageSlots(field) {
    const host = imageHost(field);
    if (!host) return;

    const matches = field.value.match(/@gambar/gi) || [];
    if (host.dataset.renderedCount === String(matches.length)) {
        return;
    }

    host.replaceChildren();
    host.dataset.renderedCount = String(matches.length);
    if (matches.length === 0) {
        return;
    }

    const refs = readImageRefs(host);
    for (let index = 0; index < matches.length; index++) {
        const slot = document.createElement('div');
        slot.className = 'mt-2 flex min-w-0 items-center gap-3 rounded-xl border border-dark/10 bg-light/50 p-2';
        slot.dataset.quizImageSlot = String(index);

        const imageId = refs[index];
        slot.dataset.imageReady = typeof imageId === 'string' ? 'true' : 'false';
        if (typeof imageId === 'string') {
            const image = document.createElement('img');
            image.src = host.dataset.quizImageUrlTemplate.replace('__IMAGE__', encodeURIComponent(imageId));
            image.alt = '';
            image.loading = 'lazy';
            image.className = 'size-12 shrink-0 rounded-lg object-cover';
            slot.append(image);
        }

        const content = document.createElement('div');
        content.className = 'min-w-0 flex-1';
        const label = document.createElement('label');
        const inputId = `${field.id}-quiz-image-${index}`;
        label.htmlFor = inputId;
        label.className = 'inline-flex min-h-9 cursor-pointer items-center rounded-lg bg-white px-3 text-sm font-medium text-ink';
        label.textContent = (host.dataset.quizImageLabel || 'Image __NUMBER__').replace('__NUMBER__', String(index + 1));

        const input = document.createElement('input');
        input.type = 'file';
        input.id = inputId;
        input.name = `quiz-image-${field.id}-${index}`;
        input.accept = 'image/jpeg,image/png,image/webp,image/gif';
        input.className = 'sr-only';
        input.dataset.quizImageTokenInput = 'true';
        input.dataset.imageSlotIndex = String(index);

        const pick = document.createElement('span');
        pick.className = 'ml-2 text-xs text-dark/65';
        pick.textContent = host.dataset.quizImagePick || '';
        const status = document.createElement('span');
        status.className = 'mt-1 block truncate text-xs text-dark/65';
        status.dataset.quizImageStatus = 'true';

        content.append(label, input, pick, status);
        slot.append(content);
        host.append(slot);
    }
}

async function compressToWebp(file) {
    if (!file.type.startsWith('image/')) throw new Error('image');
    const bitmap = await createImageBitmap(file);
    try {
        const scale = Math.min(1, 1024 / bitmap.width, 1024 / bitmap.height);
        const canvas = document.createElement('canvas');
        canvas.width = Math.max(1, Math.round(bitmap.width * scale));
        canvas.height = Math.max(1, Math.round(bitmap.height * scale));
        const context = canvas.getContext('2d');
        if (!context) throw new Error('canvas');
        context.drawImage(bitmap, 0, 0, canvas.width, canvas.height);

        for (const quality of [0.86, 0.76, 0.66, 0.56]) {
            const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/webp', quality));
            if (blob?.type === 'image/webp' && blob.size <= maxImageBytes) {
                return new File([blob], `quiz-image-${Date.now()}.webp`, { type: 'image/webp' });
            }
        }
        throw new Error('size');
    } finally {
        bitmap.close();
    }
}

function bindQuizImageUploads() {
    document.addEventListener('change', async (event) => {
        const input = event.target.closest?.('[data-quiz-image-token-input]');
        if (!input?.files?.[0]) return;

        const host = input.closest('[data-quiz-image-slots]');
        const slot = input.closest('[data-quiz-image-slot]');
        const status = slot?.querySelector('[data-quiz-image-status]');
        const image = slot?.querySelector('img');
        const uploadRoot = input.closest('[wire\\:id]');
        const componentId = uploadRoot?.getAttribute('wire:id');
        const wire = componentId ? window.Livewire?.find(componentId) : null;
        if (!host || !wire) return;

        input.disabled = true;
        if (status) status.textContent = host.dataset.quizImageConverting || '';
        try {
            const file = await compressToWebp(input.files[0]);
            const property = `${host.dataset.quizImageProperty}.${input.dataset.imageSlotIndex}`;
            if (status) status.textContent = host.dataset.quizImageConverting || '';
            await new Promise((resolve, reject) => {
                wire.upload(
                    property,
                    file,
                    resolve,
                    reject,
                    () => {},
                    reject,
                );
            });
            if (image) {
                image.src = URL.createObjectURL(file);
                image.dataset.temporaryQuizImage = 'true';
            } else {
                const thumbnail = document.createElement('img');
                thumbnail.src = URL.createObjectURL(file);
                thumbnail.alt = '';
                thumbnail.className = 'size-12 shrink-0 rounded-lg object-cover';
                thumbnail.dataset.temporaryQuizImage = 'true';
                slot.prepend(thumbnail);
            }
            slot.dataset.imageReady = 'true';
            if (status) status.textContent = '';
        } catch (_) {
            if (status) status.textContent = host.dataset.quizImageError || '';
        } finally {
            input.disabled = false;
            input.value = '';
        }
    });
}

function bindQuizTokenSuggestions() {
    if (document.documentElement.dataset.quizTokenSuggestionsBound === 'true') return;
    document.documentElement.dataset.quizTokenSuggestionsBound = 'true';

    let active = null;

    const syncImageSlots = (root = document) => {
        if (root.matches?.('[data-quiz-image-slots]')) {
            const field = document.getElementById(root.dataset.quizImageSlots);
            if (field) renderImageSlots(field);
            return;
        }
        const fields = root.matches?.('[data-quiz-token-input]')
            ? [root]
            : [...root.querySelectorAll('[data-quiz-token-input]')];
        fields.forEach((field) => {
            clearLegacyTokenHighlight(field);
            renderImageSlots(field);
        });
    };

    const observer = new MutationObserver((records) => {
        for (const record of records) {
            for (const node of record.addedNodes) {
                if (node instanceof Element) syncImageSlots(node);
            }
        }
    });
    observer.observe(document.body, { childList: true, subtree: true });
    syncImageSlots();

    const close = () => {
        active?.list.remove();
        active = null;
    };

    const update = (field) => {
        close();
        renderImageSlots(field);
        const cursor = field.selectionStart;
        if (cursor === null) return;
        const beforeCursor = field.value.slice(0, cursor);
        const atIndex = beforeCursor.lastIndexOf('@');
        if (atIndex < 0 || /\s/.test(beforeCursor.slice(atIndex + 1))) return;

        const query = beforeCursor.slice(atIndex).toLocaleLowerCase();
        const available = tokens.filter((token) => token.startsWith(query) && token !== query);
        if (available.length === 0) return;

        const host = tokenHost(field);
        if (!host) return;

        const list = document.createElement('div');
        list.className = 'mt-1 rounded-xl border border-dark/15 bg-light p-1 text-sm text-ink shadow-lg';
        list.setAttribute('role', 'listbox');
        list.setAttribute('aria-label', field.dataset.quizTokenSuggestionLabel || 'Token suggestions');

        const options = available.map((token) => {
            const option = document.createElement('button');
            option.type = 'button';
            option.className = 'flex w-full items-start gap-2 rounded-lg px-3 py-2 text-left hover:bg-mint/60 focus:bg-mint/60 focus:outline-none';
            option.setAttribute('role', 'option');
            option.setAttribute('aria-selected', 'false');
            const name = document.createElement('span');
            name.className = 'shrink-0 font-semibold';
            name.textContent = token;
            const description = document.createElement('span');
            description.className = 'text-dark/70';
            description.textContent = token === '@jawaban'
                ? field.dataset.quizTokenDescription || ''
                : field.dataset.quizTokenImageDescription || '';
            option.append(name, description);
            option.addEventListener('mousedown', (clickEvent) => clickEvent.preventDefault());
            option.addEventListener('click', () => insert(token));
            list.append(option);
            return option;
        });

        host.replaceChildren(list);
        active = { field, list, options, atIndex, cursor };
    };

    const insert = (token) => {
        if (!active) return;
        const { field, atIndex, cursor } = active;
        field.setRangeText(token, atIndex, cursor, 'end');
        field.dispatchEvent(new Event('input', { bubbles: true }));
        field.focus();
        close();
    };

    document.addEventListener('input', (event) => {
        if (event.target.matches('[data-quiz-token-input]')) {
            update(event.target);
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            if (active) {
                event.preventDefault();
                active.field.focus();
            }
            close();
        } else if (active && event.target === active.field && event.key === 'ArrowDown') {
            event.preventDefault();
            active.options[0]?.focus();
        } else if (active && event.target === active.field && event.key === 'Enter') {
            event.preventDefault();
            if (active.options.length === 1) active.options[0].click();
            else active.options[0]?.focus();
        }
    });

    document.addEventListener('focusout', (event) => {
        if (event.target.matches('[data-quiz-token-input]')) window.setTimeout(() => {
            if (!active || active.field !== event.target) return;
            if (!active.list.contains(document.activeElement)) close();
        }, 0);
    });

    document.addEventListener('click', (event) => {
        if (active && event.target !== active.field && !active.list.contains(event.target)) close();
    });
}

bindQuizImageUploads();
bindQuizTokenSuggestions();
