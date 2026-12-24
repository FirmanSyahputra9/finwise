export function bindChatComposerKeyboard() {
    if (document.documentElement.dataset.chatComposerKeyboardBound === 'true') return;
    document.documentElement.dataset.chatComposerKeyboardBound = 'true';

    document.addEventListener('keydown', (event) => {
        const textarea = event.target.closest?.('[data-chat-composer] textarea');
        if (!textarea || event.defaultPrevented || event.key !== 'Enter' || event.shiftKey || event.isComposing || event.keyCode === 229) return;

        event.preventDefault();
        textarea.closest('form')?.requestSubmit();
    });
}

export function bindChatMentions() {
    if (document.documentElement.dataset.chatMentionsBound === 'true') return;
    document.documentElement.dataset.chatMentionsBound = 'true';

    const close = (form) => {
        const list = form?.querySelector('[data-chat-mention-list]');
        if (!list) return;
        list.hidden = true;
        list.replaceChildren();
        if (form._chatMentionState) form._chatMentionState.open = false;
    };

    const choose = (form, index) => {
        const state = form?._chatMentionState;
        const textarea = form?.querySelector('[data-chat-mention-input]');
        const item = state?.matches?.[index];
        if (!state || !textarea || !item) return;
        textarea.setRangeText(`${item.token} `, state.start, state.end, 'end');
        textarea.dispatchEvent(new Event('input', { bubbles: true }));
        close(form);
        textarea.focus();
    };

    document.addEventListener('input', (event) => {
        const textarea = event.target.closest?.('[data-chat-mention-input]');
        const form = textarea?.closest('[data-chat-composer]');
        if (!textarea || !form) return;

        let state = form._chatMentionState;
        if (!state) {
            try {
                state = { options: JSON.parse(form.dataset.chatMentionOptions || '[]'), matches: [], active: 0, start: 0, end: 0, open: false };
            } catch (_) {
                state = { options: [], matches: [], active: 0, start: 0, end: 0, open: false };
            }
            form._chatMentionState = state;
        }

        const before = textarea.value.slice(0, textarea.selectionStart);
        const match = before.match(/(^|\s)@([^\s@]*)$/u);
        const list = form.querySelector('[data-chat-mention-list]');
        if (!match || !list) { close(form); return; }

        state.start = textarea.selectionStart - match[0].length + match[1].length;
        state.end = textarea.selectionStart;
        state.matches = state.options.filter((item) => item.search.toLocaleLowerCase().includes(match[2].toLocaleLowerCase()));
        state.active = 0;
        state.open = state.matches.length > 0;
        list.replaceChildren();
        state.matches.forEach((item, index) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.role = 'option';
            button.dataset.chatMentionIndex = String(index);
            button.className = 'block w-full rounded-lg px-3 py-2 text-left text-sm text-dark hover:bg-light';
            button.textContent = item.label;
            list.append(button);
        });
        list.hidden = !state.open;
    });

    document.addEventListener('keydown', (event) => {
        const textarea = event.target.closest?.('[data-chat-mention-input]');
        const form = textarea?.closest('[data-chat-composer]');
        const state = form?._chatMentionState;
        if (!state?.open) {
            if (event.key === 'Escape' && form) close(form);
            return;
        }

        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            const step = event.key === 'ArrowDown' ? 1 : -1;
            state.active = (state.active + step + state.matches.length) % state.matches.length;
            form.querySelectorAll('[data-chat-mention-index]').forEach((button, index) => {
                button.classList.toggle('bg-light', index === state.active);
                button.setAttribute('aria-selected', String(index === state.active));
            });
        } else if (event.key === 'Enter') {
            event.preventDefault();
            choose(form, state.active);
        } else if (event.key === 'Escape') {
            event.preventDefault();
            close(form);
        }
    });

    document.addEventListener('mousedown', (event) => {
        if (event.target.closest?.('[data-chat-mention-index]')) event.preventDefault();
    });
    document.addEventListener('click', (event) => {
        const button = event.target.closest?.('[data-chat-mention-index]');
        if (!button) return;
        const form = button.closest('[data-chat-composer]');
        choose(form, Number(button.dataset.chatMentionIndex));
    });
}
