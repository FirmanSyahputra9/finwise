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

function hasConnectedAnswer(field) {
    const question = field.closest('[data-quiz-answer-key-state]');
    if (!question) return false;
    if (question.querySelector('input[name$="[answers][]"]:checked')) return true;
    return [...question.querySelectorAll('input[name*="[choice_points]"]')]
        .some((input) => Number(input.value) > 0);
}

function refreshQuestionTokenHighlights(target) {
    const question = target.closest?.('[data-quiz-answer-key-state]');
    question?.querySelectorAll('[data-quiz-token-input]').forEach(renderTokenHighlights);
}

function positionTokenHighlight(field) {
    const id = CSS.escape(field.id);
    const host = field.parentElement?.querySelector(`[data-quiz-token-highlight="${id}"]`);
    if (!host) return;
    const rect = field.getBoundingClientRect();
    const parentRect = field.parentElement.getBoundingClientRect();
    host.style.left = `${rect.left - parentRect.left - field.parentElement.clientLeft + field.parentElement.scrollLeft}px`;
    host.style.top = `${rect.top - parentRect.top - field.parentElement.clientTop + field.parentElement.scrollTop}px`;
    host.style.width = `${field.clientWidth}px`;
    host.style.height = `${field.clientHeight}px`;
    host.firstElementChild.style.transform = `translate(${-field.scrollLeft}px, ${-field.scrollTop}px)`;
}

function renderTokenHighlights(field) {
    if (!field.id || !field.parentElement) return;
    const matches = [...field.value.matchAll(/@jawaban|@gambar/gi)];
    const parent = field.parentElement;
    let host = parent.querySelector(`[data-quiz-token-highlight="${CSS.escape(field.id)}"]`);

    if (matches.length === 0) {
        host?.remove();
        if (parent.dataset.quizTokenHighlightPositionManaged === 'true'
            && !parent.querySelector('[data-quiz-token-highlight]')) {
            parent.style.position = parent.dataset.quizTokenOriginalParentPosition || '';
            delete parent.dataset.quizTokenHighlightPositionManaged;
            delete parent.dataset.quizTokenOriginalParentPosition;
        }
        if (field.dataset.quizTokenHighlighting === 'true') {
            field.style.color = field.dataset.quizTokenOriginalColor || '';
            field.style.backgroundColor = field.dataset.quizTokenOriginalBackground || '';
            field.style.position = field.dataset.quizTokenOriginalPosition || '';
            field.style.zIndex = field.dataset.quizTokenOriginalZIndex || '';
            field.style.webkitTextFillColor = field.dataset.quizTokenOriginalTextFill || '';
            delete field.dataset.quizTokenHighlighting;
        }
        return;
    }

    if (!host) {
        if (getComputedStyle(parent).position === 'static') {
            parent.dataset.quizTokenOriginalParentPosition = parent.style.position;
            parent.dataset.quizTokenHighlightPositionManaged = 'true';
            parent.style.position = 'relative';
        }
        host = document.createElement('div');
        host.dataset.quizTokenHighlight = field.id;
        host.setAttribute('aria-hidden', 'true');
        host.style.cssText = 'position:absolute;overflow:hidden;pointer-events:none;z-index:0;';
        const content = document.createElement('div');
        content.style.cssText = 'position:absolute;left:0;top:0;min-width:100%;min-height:100%;';
        host.append(content);
        parent.append(host);

        const style = getComputedStyle(field);
        field.dataset.quizTokenOriginalColor = field.style.color;
        field.dataset.quizTokenOriginalBackground = field.style.backgroundColor;
        field.dataset.quizTokenOriginalPosition = field.style.position;
        field.dataset.quizTokenOriginalZIndex = field.style.zIndex;
        field.dataset.quizTokenOriginalTextFill = field.style.webkitTextFillColor;
        field.dataset.quizTokenHighlighting = 'true';
        field.style.color = 'transparent';
        field.style.webkitTextFillColor = 'transparent';
        field.style.backgroundColor = 'transparent';
        field.style.position = 'relative';
        field.style.zIndex = '1';
        Object.assign(content.style, {
            boxSizing: style.boxSizing,
            font: style.font,
            lineHeight: style.lineHeight,
            letterSpacing: style.letterSpacing,
            textAlign: style.textAlign,
            textTransform: style.textTransform,
            direction: style.direction,
            whiteSpace: field.tagName === 'TEXTAREA' ? 'pre-wrap' : 'pre',
            overflowWrap: field.tagName === 'TEXTAREA' ? 'break-word' : 'normal',
            padding: style.padding,
            color: style.color,
        });
    }

    const content = host.firstElementChild;
    content.replaceChildren();
    const imageHostElement = imageHost(field);
    const slots = [...(imageHostElement?.querySelectorAll('[data-quiz-image-slot]') || [])];
    const refs = imageHostElement ? readImageRefs(imageHostElement) : [];
    let imageIndex = 0;
    let lastIndex = 0;
    for (const match of matches) {
        content.append(document.createTextNode(field.value.slice(lastIndex, match.index)));
        const token = document.createElement('span');
        token.className = match[0].toLowerCase() === '@jawaban'
            ? (hasConnectedAnswer(field) ? 'quiz-token-highlight-answer' : 'quiz-token-highlight-pending')
            : (slots[imageIndex]?.dataset.imageReady === 'true' || typeof refs[imageIndex] === 'string'
                ? 'quiz-token-highlight-image-ready'
                : 'quiz-token-highlight-image-pending');
        token.textContent = match[0];
        content.append(token);
        if (match[0].toLowerCase() === '@gambar') imageIndex++;
        lastIndex = match.index + match[0].length;
    }
    content.append(document.createTextNode(field.value.slice(lastIndex) + (field.value.endsWith('\n') ? '\u200b' : '')));
    positionTokenHighlight(field);
}

function renderImageSlots(field) {
    const host = imageHost(field);
    if (!host) return;

    const matches = field.value.match(/@gambar/gi) || [];
    if (host.dataset.renderedCount === String(matches.length)) {
        renderTokenHighlights(field);
        return;
    }

    host.replaceChildren();
    host.dataset.renderedCount = String(matches.length);
    if (matches.length === 0) {
        renderTokenHighlights(field);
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
    renderTokenHighlights(field);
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
            const field = document.getElementById(host.dataset.quizImageSlots);
            if (field) renderTokenHighlights(field);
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
            renderImageSlots(field);
            renderTokenHighlights(field);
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
            renderTokenHighlights(event.target);
            update(event.target);
        }
        if (event.target.matches('input[name*="[choice_points]"]')) refreshQuestionTokenHighlights(event.target);
    });

    document.addEventListener('change', (event) => {
        if (event.target.matches('input[name$="[answers][]"]')) refreshQuestionTokenHighlights(event.target);
    });

    document.addEventListener('scroll', (event) => {
        if (event.target.matches?.('[data-quiz-token-input]')) positionTokenHighlight(event.target);
    }, true);
    window.addEventListener('resize', () => {
        document.querySelectorAll('[data-quiz-token-input]').forEach(positionTokenHighlight);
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
