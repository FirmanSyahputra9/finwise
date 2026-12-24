export function bindZoomLock() {
    if (document.documentElement.dataset.zoomLockBound === 'true') return;
    document.documentElement.dataset.zoomLockBound = 'true';

    const isLocked = () => document.documentElement.dataset.disableZoom === 'true';
    const preventZoom = (event) => {
        if (isLocked() && event.cancelable) event.preventDefault();
    };

    document.addEventListener('touchmove', (event) => {
        if (isLocked() && event.touches?.length > 1 && event.cancelable) event.preventDefault();
    }, { capture: true, passive: false });
    ['gesturestart', 'gesturechange', 'gestureend'].forEach((name) => {
        document.addEventListener(name, preventZoom, { capture: true, passive: false });
    });
    document.addEventListener('wheel', (event) => {
        if (isLocked() && (event.ctrlKey || event.metaKey) && event.cancelable) event.preventDefault();
    }, { capture: true, passive: false });
    document.addEventListener('keydown', (event) => {
        if (!isLocked() || !(event.ctrlKey || event.metaKey)) return;
        if (['+', '-', '=', '0'].includes(event.key) || ['NumpadAdd', 'NumpadSubtract', 'Numpad0'].includes(event.code)) {
            event.preventDefault();
        }
    }, true);
}
