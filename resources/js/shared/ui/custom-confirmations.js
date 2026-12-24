export function bindCustomConfirmations() {
    const modal = document.querySelector('[data-confirm-modal]');
    if (!modal) return;

    const state = document.finwiseConfirmationState || (document.finwiseConfirmationState = {
        bound: false,
        pendingButton: null,
        previousFocus: null,
    });
    const close = (confirmed, restoreFocus = true) => {
        const activeModal = document.querySelector('[data-confirm-modal]');
        activeModal?.classList.add('hidden');
        activeModal?.classList.remove('flex');
        activeModal?.setAttribute('aria-hidden', 'true');
        if (activeModal) activeModal.inert = true;

        const button = state.pendingButton;
        const previousFocus = state.previousFocus;
        state.pendingButton = null;
        state.previousFocus = null;
        if (confirmed && button?.isConnected && !button.disabled) {
            button.dataset.confirmApproved = 'true';
            button.click();
        }
        if (restoreFocus && previousFocus?.isConnected) previousFocus.focus();
    };

    if (modal.dataset.bound !== 'true') {
        modal.dataset.bound = 'true';
        modal.querySelector('[data-confirm-cancel]')?.addEventListener('click', () => close(false));
        modal.querySelector('[data-confirm-accept]')?.addEventListener('click', () => close(true));
        modal.addEventListener('click', (event) => { if (event.target === modal) close(false); });
    }

    if (state.bound) return;
    state.bound = true;
    document.addEventListener('click', (event) => {
        const activeModal = document.querySelector('[data-confirm-modal]');
        const target = event.target;
        if (!activeModal || !target || typeof target.closest !== 'function') return;
        const button = target.closest('[data-confirm]');
        if (!button) return;
        if (button.dataset.confirmApproved === 'true') {
            delete button.dataset.confirmApproved;
            return;
        }

        event.preventDefault();
        event.stopImmediatePropagation();
        if (state.pendingButton) {
            if (state.pendingButton.isConnected && !activeModal.classList.contains('hidden')) return;
            close(false, false);
        }

        const message = activeModal.querySelector('#app-confirm-message');
        const cancel = activeModal.querySelector('[data-confirm-cancel]');
        if (!message || !cancel) return;
        state.pendingButton = button;
        state.previousFocus = button;
        message.textContent = button.dataset.confirm;
        activeModal.classList.remove('hidden');
        activeModal.classList.add('flex');
        activeModal.setAttribute('aria-hidden', 'false');
        activeModal.inert = false;
        cancel.focus();
    }, true);

    document.addEventListener('livewire:navigating', () => close(false, false));
    window.addEventListener('pageshow', () => close(false, false));
    document.addEventListener('keydown', (event) => {
        if (!state.pendingButton) return;
        if (event.key === 'Escape') { event.preventDefault(); close(false); }
        if (event.key === 'Enter') { event.preventDefault(); close(true); }
    });
}
