export function bindBottomNavSwipe() {
    if (document.documentElement.dataset.bottomNavSwipeBound === 'true') return;
    document.documentElement.dataset.bottomNavSwipeBound = 'true';

    let start = null;
    let navigating = false;
    let lastNavigation = 0;
    const ignored = 'input, textarea, select, button, a, [contenteditable="true"], [data-no-swipe]';
    const routes = ['dashboard', 'analysis', 'transactions', 'savings-goals', 'profile'];
    const syncActiveItem = () => {
        const nav = document.getElementById('bottom-navigation');
        if (!nav) return;
        const currentPath = window.location.pathname.replace(/\/$/, '') || '/';
        nav.querySelectorAll('[data-bottom-nav-item]').forEach((item) => {
            const itemPath = new URL(item.href, window.location.origin).pathname.replace(/\/$/, '') || '/';
            const active = itemPath === currentPath;
            item.setAttribute('aria-current', active ? 'page' : 'false');
            item.classList.toggle('bg-main', active);
            item.classList.toggle('text-on-main', active);
            item.classList.toggle('text-nav', !active);
        });
    };

    syncActiveItem();

    document.addEventListener('touchstart', (event) => {
        const touch = event.changedTouches[0];
        if (!touch || navigating || Date.now() - lastNavigation < 450 || !event.target.closest('main') || event.target.closest(ignored)) {
            start = null;
            return;
        }
        start = { x: touch.clientX, y: touch.clientY };
    }, { passive: true });

    document.addEventListener('touchend', (event) => {
        const touch = event.changedTouches[0];
        if (!start || !touch) return;
        const dx = touch.clientX - start.x;
        const dy = touch.clientY - start.y;
        start = null;
        if (Math.abs(dx) < 75 || Math.abs(dx) < Math.abs(dy) * 1.25) return;

        const nav = document.getElementById('bottom-navigation');
        if (!nav) return;
        const items = [...nav.querySelectorAll('[data-bottom-nav-item]')]
            .filter((item) => routes.includes(item.dataset.bottomNavRoute))
            .sort((a, b) => Number(a.dataset.bottomNavItem) - Number(b.dataset.bottomNavItem));
        const currentPath = window.location.pathname.replace(/\/$/, '') || '/';
        const current = items.findIndex((item) => {
            const itemPath = new URL(item.href, window.location.origin).pathname.replace(/\/$/, '') || '/';
            return itemPath === currentPath;
        });
        if (current < 0) return;
        const next = items[current + (dx > 0 ? 1 : -1)];
        if (!next) return;
        navigating = true;
        lastNavigation = Date.now();
        next.click();
    }, { passive: true });

    document.addEventListener('touchcancel', () => { start = null; }, { passive: true });
    document.addEventListener('livewire:navigated', () => {
        navigating = false;
        syncActiveItem();
    }, { passive: true });
}
