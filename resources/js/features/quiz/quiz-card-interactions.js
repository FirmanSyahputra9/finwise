export function bindQuizCardInteractions() {
    if (document.documentElement.dataset.quizCardInteractionsBound === 'true') return;
    document.documentElement.dataset.quizCardInteractionsBound = 'true';

    const closeMenu = (menu) => {
        menu.querySelector('[data-quiz-card-menu-toggle]')?.setAttribute('aria-expanded', 'false');
        const panel = menu.querySelector('[data-quiz-card-menu-panel]');
        if (panel) panel.hidden = true;
    };

    document.addEventListener('click', (event) => {
        const expandButton = event.target.closest('[data-quiz-card-toggle]');
        if (expandButton) {
            const card = expandButton.closest('[data-quiz-card]');
            const expanded = expandButton.getAttribute('aria-expanded') !== 'true';
            expandButton.setAttribute('aria-expanded', String(expanded));
            const label = expanded ? expandButton.dataset.lessLabel : expandButton.dataset.moreLabel;
            expandButton.title = label;
            expandButton.setAttribute('aria-label', label);
            card?.querySelector('[data-quiz-card-title]')?.classList.toggle('line-clamp-none', expanded);
            card?.querySelector('[data-quiz-card-title]')?.classList.toggle('line-clamp-2', !expanded);
            card?.querySelector('[data-quiz-card-description]')?.classList.toggle('line-clamp-1', !expanded);
            card?.querySelector('[data-quiz-card-expand-icon]')?.classList.toggle('hidden', expanded);
            card?.querySelector('[data-quiz-card-collapse-icon]')?.classList.toggle('hidden', !expanded);
        }

        const menuToggle = event.target.closest('[data-quiz-card-menu-toggle]');
        const activeMenu = menuToggle?.closest('[data-quiz-card-menu]');
        document.querySelectorAll('[data-quiz-card-menu]').forEach((menu) => {
            if (menu !== activeMenu) closeMenu(menu);
        });
        if (activeMenu) {
            const expanded = menuToggle.getAttribute('aria-expanded') !== 'true';
            menuToggle.setAttribute('aria-expanded', String(expanded));
            const panel = activeMenu.querySelector('[data-quiz-card-menu-panel]');
            if (panel) panel.hidden = !expanded;
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;
        document.querySelectorAll('[data-quiz-card-menu]').forEach(closeMenu);
    });
}
