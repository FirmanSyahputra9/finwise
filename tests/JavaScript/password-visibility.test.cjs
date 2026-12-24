const test = require('node:test');
const assert = require('node:assert/strict');

class Control {
    constructor(dataset = {}) {
        this.dataset = dataset;
        this.attributes = new Map();
        this.classes = new Set();
        this.classList = { toggle: (name, force) => force ? this.classes.add(name) : this.classes.delete(name) };
        this.focusCount = 0;
    }
    setAttribute(name, value) { this.attributes.set(name, value); }
    focus(options) { this.focusCount += 1; this.focusOptions = options; }
}

test('toggles password visibility, accessible labels, icon state, and input focus', async () => {
    const { bindPasswordVisibility } = await import('../../resources/js/shared/ui/password-visibility.js');
    const input = new Control();
    input.type = 'password';
    const showEye = new Control();
    const hideEye = new Control();
    const wrapper = {
        querySelector: (selector) => selector === '[data-password-input]' ? input
            : selector === '[data-password-eye-show]' ? showEye
                : selector === '[data-password-eye-hide]' ? hideEye : null,
    };
    const button = new Control({ showLabel: 'Tampilkan kata sandi', hideLabel: 'Sembunyikan kata sandi' });
    button.parentElement = wrapper;
    const listeners = new Map();
    global.document = {
        documentElement: { dataset: {} },
        addEventListener: (name, callback) => listeners.set(name, callback),
    };
    bindPasswordVisibility();
    const click = () => listeners.get('click')({ target: { closest: (selector) => selector === '[data-password-toggle]' ? button : null } });

    click();
    assert.equal(input.type, 'text');
    assert.equal(button.attributes.get('aria-pressed'), 'true');
    assert.equal(button.attributes.get('aria-label'), 'Sembunyikan kata sandi');
    assert.equal(button.title, 'Sembunyikan kata sandi');
    assert.equal(showEye.classes.has('hidden'), true);
    assert.equal(hideEye.classes.has('hidden'), false);
    assert.deepEqual(input.focusOptions, { preventScroll: true });

    click();
    assert.equal(input.type, 'password');
    assert.equal(button.attributes.get('aria-pressed'), 'false');
    assert.equal(input.focusCount, 2);
});
