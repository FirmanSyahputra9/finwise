export function bindNotificationToast() {
    if (document.documentElement.dataset.notificationToastBound === 'true') return;
    document.documentElement.dataset.notificationToastBound = 'true';

    const queue = [];
    let active = false;
    let activeDetail = null;
    let activeStartedAt = 0;
    let timer = null;
    let hideTimer = null;
    let replacementTimer = null;

    const finish = () => {
        const card = document.querySelector('[data-notification-toast-card]');
        if (card) {
            card.classList.remove('is-visible');
            card.classList.add('is-hiding');
        }
        window.clearTimeout(timer);
        window.clearTimeout(hideTimer);
        window.clearTimeout(replacementTimer);
        replacementTimer = null;
        hideTimer = window.setTimeout(() => {
            if (card) {
                card.classList.add('hidden');
                card.classList.remove('is-hiding');
            }
            active = false;
            activeDetail = null;
            showNext();
        }, 250);
    };

    const updateActiveToast = (detail, card, title) => {
        const type = detail.type || 'success';
        activeDetail = detail;
        title.textContent = detail.title || detail.message || '';
        card.dataset.toastType = type;
        const spinner = card.querySelector('[data-notification-toast-spinner]');
        if (spinner) spinner.style.display = type === 'loading' ? 'inline-block' : 'none';
        const check = card.querySelector('[data-notification-toast-check]');
        if (check) check.style.display = type === 'success' ? 'inline-flex' : 'none';

        window.clearTimeout(timer);
        if (detail.duration !== 0) timer = window.setTimeout(finish, detail.duration || 3500);
    };

    const showNext = () => {
        if (active || queue.length === 0) return;
        const host = document.querySelector('[data-notification-toast]');
        const card = host?.querySelector('[data-notification-toast-card]');
        const title = host?.querySelector('[data-notification-toast-title]');
        if (!host || !card || !title) return;

        const detail = queue.shift();
        activeStartedAt = performance.now();
        updateActiveToast(detail, card, title);
        card.classList.remove('hidden', 'is-hiding');
        active = true;
        requestAnimationFrame(() => card.classList.add('is-visible'));
    };

    const enqueue = (detail) => {
        if (!detail) return;
        if (detail.key) {
            for (let index = queue.length - 1; index >= 0; index -= 1) {
                if (queue[index].key === detail.key) queue.splice(index, 1);
            }
        }
        if (detail.key && active && activeDetail?.key === detail.key) {
            const minimumVisibleTime = activeDetail.minDuration || 0;
            const elapsed = performance.now() - activeStartedAt;
            const remaining = Math.max(0, minimumVisibleTime - elapsed);
            const card = document.querySelector('[data-notification-toast-card]');
            const title = card?.querySelector('[data-notification-toast-title]');
            if (!card || !title) return;
            const replace = () => {
                replacementTimer = null;
                if (active && activeDetail?.key === detail.key) updateActiveToast(detail, card, title);
            };
            window.clearTimeout(replacementTimer);
            if (remaining > 0) replacementTimer = window.setTimeout(replace, remaining);
            else replace();
            return;
        }
        queue.push(detail);
        showNext();
    };

    const dismiss = (key = null) => {
        for (let index = queue.length - 1; index >= 0; index -= 1) {
            if (!key || queue[index].key === key) queue.splice(index, 1);
        }
        if (active && (!key || activeDetail?.key === key)) finish();
    };

    window.addEventListener('app-toast', (event) => enqueue(event.detail));
    window.addEventListener('app-toast-dismiss', (event) => dismiss(event.detail?.key || null));
    window.addEventListener('notification-arrived', (event) => {
        const sound = document.querySelector('[data-notification-sound]');
        if (sound) {
            sound.currentTime = 0;
            sound.play().catch(() => {});
        }
        (event.detail?.notifications || []).forEach((notification) => enqueue({ ...notification, type: 'success', duration: 5000 }));
    });
    document.addEventListener('click', (event) => {
        if (!event.target.closest?.('[data-notification-toast-close]') || !active) return;
        finish();
    });
}
