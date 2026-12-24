let dashboardBalanceHidden = false;
let dashboardBalanceInitialized = false;
let dashboardBalanceRender = null;
let dashboardBalanceSyncScheduled = false;
let amountFitObserver;
let amountFitMutationObserver;

function fitAmount(element, force = false) {
    if (!element.isConnected || !element.clientWidth) return;
    const width = String(element.clientWidth);
    if (!force && element.dataset.fitLastWidth === width) return;
    element.dataset.fitLastWidth = width;
    if (!element.dataset.fitBaseSize) {
        element.dataset.fitBaseSize = getComputedStyle(element).fontSize;
    }

    const baseSize = Number.parseFloat(element.dataset.fitBaseSize);
    const configuredMinSize = Number.parseFloat(element.dataset.fitMinSize);
    const minSize = Number.isFinite(configuredMinSize) && configuredMinSize > 0
        ? configuredMinSize
        : Math.max(10, baseSize * 0.62);
    let size = baseSize;
    element.style.fontSize = `${baseSize}px`;
    while (element.scrollWidth > element.clientWidth + 1 && size > minSize) {
        size = Math.max(minSize, size - 0.5);
        element.style.fontSize = `${size}px`;
    }
}

export function bindAmountFit(root = document) {
    if (!amountFitObserver) {
        amountFitObserver = new ResizeObserver((entries) => entries.forEach(({ target }) => fitAmount(target)));
    }

    const observe = (element) => {
        if (element.dataset.fitObserved === 'true') return;
        element.dataset.fitObserved = 'true';
        amountFitObserver.observe(element);
        fitAmount(element, true);
    };

    if (root.matches?.('[data-fit-amount]')) observe(root);
    root.querySelectorAll?.('[data-fit-amount]').forEach(observe);

    if (amountFitMutationObserver || !document.body) return;
    amountFitMutationObserver = new MutationObserver((mutations) => {
        const changed = new Set();
        mutations.forEach((mutation) => {
            const parent = mutation.target.nodeType === Node.ELEMENT_NODE ? mutation.target : mutation.target.parentElement;
            const amount = parent?.closest('[data-fit-amount]');
            if (amount) changed.add(amount);
            mutation.addedNodes?.forEach((node) => {
                if (node.nodeType !== Node.ELEMENT_NODE) return;
                if (node.matches('[data-fit-amount]')) changed.add(node);
                node.querySelectorAll('[data-fit-amount]').forEach((element) => changed.add(element));
            });
        });
        changed.forEach((element) => {
            observe(element);
            fitAmount(element, true);
        });
        if (dashboardBalanceInitialized && dashboardBalanceHidden) {
            if (!dashboardBalanceSyncScheduled) {
                dashboardBalanceSyncScheduled = true;
                window.requestAnimationFrame(() => {
                    dashboardBalanceSyncScheduled = false;
                    dashboardBalanceRender?.();
                });
            }
        }
    });
    amountFitMutationObserver.observe(document.body, { childList: true, characterData: true, subtree: true });
}

export function bindDashboardBalanceVisibility() {
    const root = document.documentElement;
    if (!dashboardBalanceInitialized) {
        dashboardBalanceHidden = root.dataset.balanceHidden === 'true';
        try {
            const saved = localStorage.getItem('finwise-balance-hidden');
            if (saved !== null) dashboardBalanceHidden = saved === 'true';
        } catch (_) {}
        dashboardBalanceInitialized = true;
    }

    const render = () => {
        root.dataset.balanceHidden = String(dashboardBalanceHidden);
        document.querySelectorAll('[data-balance-value]:not([data-game-title])').forEach((value) => {
            if (dashboardBalanceHidden) {
                if (value.dataset.moneyHidden !== 'true') {
                    value.dataset.moneyVisibleHtml = value.innerHTML;
                    value.dataset.moneyHidden = 'true';
                } else if (!/^•+$/.test(value.textContent.trim())) {
                    value.dataset.moneyVisibleHtml = value.innerHTML;
                }
                if (value.textContent !== '••••••') value.textContent = '••••••';
            } else if (value.dataset.moneyHidden === 'true') {
                value.innerHTML = value.dataset.moneyVisibleHtml ?? '';
                delete value.dataset.moneyVisibleHtml;
                delete value.dataset.moneyHidden;
            }
        });
        document.querySelectorAll('[data-balance-toggle]').forEach((button) => {
            button.setAttribute('aria-pressed', String(dashboardBalanceHidden));
            button.setAttribute('aria-label', dashboardBalanceHidden ? button.dataset.showLabel : button.dataset.hideLabel);
            const openEye = button.querySelector('[data-balance-eye-open]');
            const closedEye = button.querySelector('[data-balance-eye-closed]');
            if (openEye) openEye.classList.toggle('hidden', dashboardBalanceHidden);
            if (closedEye) closedEye.classList.toggle('hidden', !dashboardBalanceHidden);
        });
    };

    dashboardBalanceRender = render;
    render();
    if (document.documentElement.dataset.balanceToggleBound === 'true') return;
    document.documentElement.dataset.balanceToggleBound = 'true';
    document.addEventListener('click', (event) => {
        if (!event.target.closest('[data-balance-toggle]')) return;
        dashboardBalanceHidden = !dashboardBalanceHidden;
        try { localStorage.setItem('finwise-balance-hidden', String(dashboardBalanceHidden)); } catch (_) {}
        render();
    });
}
