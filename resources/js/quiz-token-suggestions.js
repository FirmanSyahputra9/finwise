const token = '@jawaban';

function bindQuizTokenSuggestions() {
    if (document.documentElement.dataset.quizTokenSuggestionsBound === 'true') return;
    document.documentElement.dataset.quizTokenSuggestionsBound = 'true';

    let active = null;

    const close = () => {
        active?.list.remove();
        active = null;
    };

    const update = (field) => {
        close();
        const cursor = field.selectionStart;
        const beforeCursor = field.value.slice(0, cursor);
        const atIndex = beforeCursor.lastIndexOf('@');
        if (atIndex < 0 || /\s/.test(beforeCursor.slice(atIndex + 1))) return;

        const query = beforeCursor.slice(atIndex).toLocaleLowerCase();
        if (!token.startsWith(query) || query === token) return;

        const host = [...document.querySelectorAll('[data-quiz-token-menu]')]
            .find((element) => element.dataset.quizTokenMenu === field.id);
        if (!host) return;

        const list = document.createElement('div');
        list.className = 'mt-1 rounded-xl border border-dark/15 bg-light p-1 text-sm text-ink shadow-lg';
        list.setAttribute('role', 'listbox');
        list.setAttribute('aria-label', field.dataset.quizTokenSuggestionLabel || field.dataset.quizTokenLabel || token);

        const option = document.createElement('button');
        option.type = 'button';
        option.className = 'flex w-full items-start gap-2 rounded-lg px-3 py-2 text-left hover:bg-mint/60 focus:bg-mint/60 focus:outline-none';
        option.setAttribute('role', 'option');
        option.setAttribute('aria-selected', 'true');
        const name = document.createElement('span');
        name.className = 'shrink-0 font-semibold';
        name.textContent = token;
        const description = document.createElement('span');
        description.className = 'text-dark/70';
        description.textContent = field.dataset.quizTokenDescription || '';
        option.append(name, description);
        list.append(option);
        host.replaceChildren(list);
        active = { field, host, list, option, atIndex, cursor };

        option.addEventListener('mousedown', (event) => event.preventDefault());
        option.addEventListener('click', () => insert());
    };

    const insert = () => {
        if (!active) return;
        const { field, atIndex, cursor } = active;
        field.setRangeText(token, atIndex, cursor, 'end');
        field.dispatchEvent(new Event('input', { bubbles: true }));
        field.focus();
        close();
    };

    document.addEventListener('input', (event) => {
        if (event.target.matches('[data-quiz-token-input]')) update(event.target);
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
            active.option.focus();
        } else if (active && event.target === active.field && event.key === 'Enter') {
            event.preventDefault();
            insert();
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

bindQuizTokenSuggestions();
