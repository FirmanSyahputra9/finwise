export function bindPasswordVisibility() {
    if (document.documentElement.dataset.passwordVisibilityBound === 'true') return;
    document.documentElement.dataset.passwordVisibilityBound = 'true';

    document.addEventListener('click', (event) => {
        const button = event.target.closest?.('[data-password-toggle]');
        if (!button) return;

        const wrapper = button.parentElement;
        const input = wrapper?.querySelector('[data-password-input]');
        if (!input) return;

        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        button.setAttribute('aria-pressed', String(show));
        button.setAttribute('aria-label', show ? button.dataset.hideLabel : button.dataset.showLabel);
        button.title = show ? button.dataset.hideLabel : button.dataset.showLabel;
        wrapper.querySelector('[data-password-eye-show]')?.classList.toggle('hidden', show);
        wrapper.querySelector('[data-password-eye-hide]')?.classList.toggle('hidden', !show);
        input.focus({ preventScroll: true });
    });
}
