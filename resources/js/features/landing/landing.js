export function bindLandingAppearance() {
    const controls = [...document.querySelectorAll('[data-landing-appearance][data-value]')];
    if (controls.length === 0 || document.documentElement.dataset.landingAppearanceBound === 'true') return;
    document.documentElement.dataset.landingAppearanceBound = 'true';

    const allowed = {
        theme: ['light', 'dark'],
        accent: ['green', 'blue', 'pink', 'purple', 'orange', 'red'],
        pattern: ['none', 'fuzzy-duck-40', 'rare-snake-68'],
    };
    const read = () => {
        try { return JSON.parse(localStorage.getItem('finwise-appearance') || '{}'); }
        catch (_) { return {}; }
    };
    const apply = (appearance) => {
        const settings = { ...appearance };
        Object.entries(allowed).forEach(([key, values]) => {
            const fallback = key === 'theme' ? 'light' : key === 'accent' ? 'green' : 'none';
            settings[key] = values.includes(settings[key]) ? settings[key] : fallback;
            if (key === 'pattern' && settings[key] === 'none') delete document.documentElement.dataset.pattern;
            else document.documentElement.dataset[key] = settings[key];
        });
        controls.forEach((control) => {
            control.setAttribute('aria-pressed', String(settings[control.dataset.landingAppearance] === control.dataset.value));
        });
        return settings;
    };

    apply(read());
    controls.forEach((control) => control.addEventListener('click', () => {
        const settings = apply({ ...read(), [control.dataset.landingAppearance]: control.dataset.value });
        try { localStorage.setItem('finwise-appearance', JSON.stringify(settings)); } catch (_) {}
    }));
}

export function bindLandingDrawer() {
    const opener = document.querySelector('[data-landing-drawer-open]');
    const drawer = document.querySelector('[data-landing-drawer]');
    if (!opener || !drawer || drawer.dataset.bound === 'true') return;
    drawer.dataset.bound = 'true';

    const panel = drawer.querySelector('[role="dialog"]');
    const menuIcon = opener.querySelector('[data-landing-menu-icon]');
    const closeIcon = opener.querySelector('[data-landing-close-icon]');
    let previousOverflow = '';
    let closeTimer = null;
    let idleTimer = null;
    const wake = () => {
        window.clearTimeout(idleTimer);
        opener.classList.remove('is-idle');
    };
    const scheduleIdle = () => {
        window.clearTimeout(idleTimer);
        idleTimer = window.setTimeout(() => {
            if (drawer.hidden && !opener.matches(':hover, :focus-visible')) opener.classList.add('is-idle');
        }, 250);
    };
    const close = () => {
        drawer.classList.remove('is-open');
        opener.setAttribute('aria-expanded', 'false');
        opener.setAttribute('aria-label', opener.dataset.openLabel);
        opener.title = opener.dataset.openLabel;
        menuIcon?.classList.remove('hidden');
        closeIcon?.classList.add('hidden');
        document.body.style.overflow = previousOverflow;
        window.clearTimeout(closeTimer);
        closeTimer = window.setTimeout(() => { drawer.hidden = true; }, 220);
        opener.focus({ preventScroll: true });
        scheduleIdle();
    };
    opener.addEventListener('pointerenter', wake);
    opener.addEventListener('pointerleave', scheduleIdle);
    opener.addEventListener('focus', wake);
    opener.addEventListener('blur', scheduleIdle);
    opener.addEventListener('touchstart', wake, { passive: true });
    opener.addEventListener('touchend', scheduleIdle, { passive: true });
    opener.addEventListener('click', () => {
        wake();
        if (!drawer.hidden && drawer.classList.contains('is-open')) {
            close();
            return;
        }
        window.clearTimeout(closeTimer);
        previousOverflow = document.body.style.overflow;
        drawer.hidden = false;
        document.body.style.overflow = 'hidden';
        opener.setAttribute('aria-expanded', 'true');
        opener.setAttribute('aria-label', opener.dataset.closeLabel);
        opener.title = opener.dataset.closeLabel;
        menuIcon?.classList.add('hidden');
        closeIcon?.classList.remove('hidden');
        requestAnimationFrame(() => {
            drawer.classList.add('is-open');
            (panel.querySelector('select, button, a[href]') || panel).focus({ preventScroll: true });
        });
    });
    drawer.querySelectorAll('[data-landing-drawer-close]').forEach((button) => button.addEventListener('click', close));
    document.addEventListener('keydown', (event) => {
        if (drawer.hidden) return;
        if (event.key === 'Escape') {
            event.preventDefault();
            close();
            return;
        }
        if (event.key !== 'Tab') return;
        const focusable = [...panel.querySelectorAll('a[href], button:not(:disabled), select:not(:disabled), [tabindex="0"]')];
        if (focusable.length === 0) return;
        const first = focusable[0];
        const last = focusable.at(-1);
        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    });
    scheduleIdle();
}

export function bindLandingMotion() {
    const elements = [...document.querySelectorAll('[data-landing-reveal]:not([data-landing-reveal-bound])')];
    if (elements.length === 0) return;

    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches || !('IntersectionObserver' in window)) {
        elements.forEach((element) => {
            element.classList.add('is-visible');
            element.dataset.landingRevealBound = 'true';
        });
        return;
    }

    document.documentElement.classList.add('landing-motion-ready');
    const observer = new IntersectionObserver((entries, currentObserver) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) return;
            entry.target.classList.add('is-visible');
            currentObserver.unobserve(entry.target);
        });
    }, { threshold: 0.16, rootMargin: '0px 0px -36px 0px' });

    elements.forEach((element, index) => {
        element.dataset.landingRevealBound = 'true';
        element.style.setProperty('--reveal-delay', `${Math.min(index % 3, 2) * 90}ms`);
        observer.observe(element);
    });

    document.querySelectorAll('[data-landing-tilt]:not([data-landing-tilt-bound])').forEach((card) => {
        card.dataset.landingTiltBound = 'true';
        if (!window.matchMedia('(hover: hover) and (pointer: fine)').matches) return;
        card.addEventListener('pointermove', (event) => {
            const bounds = card.getBoundingClientRect();
            const x = (event.clientX - bounds.left) / bounds.width - 0.5;
            const y = (event.clientY - bounds.top) / bounds.height - 0.5;
            card.style.setProperty('--tilt-x', `${-y * 3}deg`);
            card.style.setProperty('--tilt-y', `${x * 4}deg`);
        });
        card.addEventListener('pointerleave', () => {
            card.style.setProperty('--tilt-x', '0deg');
            card.style.setProperty('--tilt-y', '0deg');
        });
    });
}
