export function bindScreenScroll() {
    if (document.documentElement.dataset.screenScrollBound === 'true') return;
    document.documentElement.dataset.screenScrollBound = 'true';

    let frame = 0;
    let collapsed = false;
    const observedHeaders = new Set();
    const updateHeaderHeight = (header) => {
        const screen = header.closest('[data-screen-scroll]');
        if (!screen) return;
        const height = `${Math.ceil(header.getBoundingClientRect().height)}px`;
        if (screen.style.getPropertyValue('--screen-header-height') !== height) {
            screen.style.setProperty('--screen-header-height', height);
        }
    };
    const headerObserver = 'ResizeObserver' in window
        ? new ResizeObserver(entries => entries.forEach(entry => updateHeaderHeight(entry.target)))
        : null;
    const update = () => {
        frame = 0;
        if (!collapsed && window.scrollY > 64) collapsed = true;
        else if (collapsed && window.scrollY < 12) collapsed = false;
        document.querySelectorAll('[data-screen-scroll]').forEach((screen) => {
            const state = String(collapsed);
            if (screen.dataset.scrolled !== state) screen.dataset.scrolled = state;
            const header = screen.querySelector('[data-screen-header]');
            if (!header) return;
            updateHeaderHeight(header);
            if (headerObserver && !observedHeaders.has(header)) {
                observedHeaders.add(header);
                headerObserver.observe(header);
            }
        });
    };
    const requestUpdate = () => {
        if (!frame) frame = requestAnimationFrame(update);
    };

    window.addEventListener('scroll', requestUpdate, { passive: true });
    window.addEventListener('resize', requestUpdate, { passive: true });
    document.addEventListener('livewire:navigated', () => {
        headerObserver?.disconnect();
        observedHeaders.clear();
        requestUpdate();
    }, { passive: true });
    requestUpdate();
}
