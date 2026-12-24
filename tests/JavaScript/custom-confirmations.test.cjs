const test = require('node:test');
const assert = require('node:assert/strict');

class FakeElement {
    constructor(dataset = {}) {
        this.dataset = dataset;
        this.attributes = new Map();
        this.listeners = new Map();
        this.classes = new Set(['hidden']);
        this.classList = {
            add: (name) => this.classes.add(name),
            remove: (name) => this.classes.delete(name),
            contains: (name) => this.classes.has(name),
        };
        this.isConnected = true;
        this.disabled = false;
        this.inert = true;
        this.focusCount = 0;
        this.clickCount = 0;
    }
    addEventListener(name, listener) { this.listeners.set(name, listener); }
    setAttribute(name, value) { this.attributes.set(name, value); }
    focus() { this.focusCount += 1; }
    click() { this.clickCount += 1; }
    fire(name, event = {}) { this.listeners.get(name)?.(event); }
}

async function setup() {
    const { bindCustomConfirmations } = await import('../../resources/js/shared/ui/custom-confirmations.js');
    const makeElements = () => {
        const modal = new FakeElement({ bound: 'false' });
        const message = new FakeElement();
        const cancel = new FakeElement();
        const accept = new FakeElement();
        modal.querySelector = (selector) => ({
            '#app-confirm-message': message,
            '[data-confirm-cancel]': cancel,
            '[data-confirm-accept]': accept,
        })[selector] ?? null;

        return { modal, message, cancel, accept };
    };
    let elements = makeElements();
    const documentListeners = new Map();
    const windowListeners = new Map();
    global.document = {
        querySelector: () => elements.modal,
        addEventListener: (name, listener) => documentListeners.set(name, [...(documentListeners.get(name) ?? []), listener]),
    };
    global.window = {
        addEventListener: (name, listener) => windowListeners.set(name, [...(windowListeners.get(name) ?? []), listener]),
    };
    bindCustomConfirmations();
    return {
        get modal() { return elements.modal; },
        get message() { return elements.message; },
        get cancel() { return elements.cancel; },
        get accept() { return elements.accept; },
        replaceModal() {
            elements = makeElements();
            bindCustomConfirmations();
            return elements;
        },
        documentEvent(name, event) {
            for (const listener of documentListeners.get(name) ?? []) {
                listener(event);
                if (event?.wasStopped?.()) break;
            }
        },
        windowEvent(name, event) { windowListeners.get(name)?.forEach((listener) => listener(event)); },
    };
}

function clickEvent(button) {
    let prevented = false;
    let stopped = false;
    return {
        target: { closest: (selector) => selector === '[data-confirm]' ? button : null },
        preventDefault: () => { prevented = true; },
        stopImmediatePropagation: () => { stopped = true; },
        wasPrevented: () => prevented,
        wasStopped: () => stopped,
    };
}

test('requires confirmation and invokes the original action after acceptance', async () => {
    const app = await setup();
    const button = new FakeElement({ confirm: 'Hapus item?' });
    const event = clickEvent(button);

    app.documentEvent('click', event);
    assert.equal(event.wasPrevented(), true);
    assert.equal(event.wasStopped(), true);
    assert.equal(app.message.textContent, 'Hapus item?');
    assert.equal(app.modal.classes.has('hidden'), false);
    assert.equal(app.cancel.focusCount, 1);

    app.accept.fire('click');
    assert.equal(button.dataset.confirmApproved, 'true');
    assert.equal(button.clickCount, 1);
    assert.equal(button.focusCount, 1);
    assert.equal(app.modal.classes.has('hidden'), true);
});

test('cancel and Livewire navigation close the modal without invoking the action', async () => {
    const app = await setup();
    const button = new FakeElement({ confirm: 'Lanjutkan?' });
    app.documentEvent('click', clickEvent(button));
    app.cancel.fire('click');
    assert.equal(button.clickCount, 0);
    assert.equal(button.focusCount, 1);

    app.documentEvent('click', clickEvent(button));
    app.documentEvent('livewire:navigating');
    assert.equal(button.clickCount, 0);
    assert.equal(app.modal.classes.has('hidden'), true);
});

test('Escape cancels and Enter confirms the pending action', async () => {
    const app = await setup();
    const button = new FakeElement({ confirm: 'Yakin?' });
    app.documentEvent('click', clickEvent(button));
    app.documentEvent('keydown', { key: 'Escape', preventDefault() {} });
    assert.equal(button.clickCount, 0);

    app.documentEvent('click', clickEvent(button));
    app.documentEvent('keydown', { key: 'Enter', preventDefault() {} });
    assert.equal(button.clickCount, 1);
});

test('uses the replacement modal after a Livewire navigation', async () => {
    const app = await setup();
    const firstButton = new FakeElement({ confirm: 'Konfirmasi lama?' });
    app.documentEvent('click', clickEvent(firstButton));
    app.documentEvent('livewire:navigating');

    const replacement = app.replaceModal();
    const nextButton = new FakeElement({ confirm: 'Hapus grup?' });
    const event = clickEvent(nextButton);
    app.documentEvent('click', event);

    assert.equal(event.wasPrevented(), true);
    assert.equal(replacement.message.textContent, 'Hapus grup?');
    assert.equal(replacement.modal.classes.has('hidden'), false);

    replacement.cancel.fire('click');
    assert.equal(nextButton.clickCount, 0);
});

test('releases a stale pending action when the modal has already been hidden', async () => {
    const app = await setup();
    app.documentEvent('click', clickEvent(new FakeElement({ confirm: 'Konfirmasi lama?' })));
    app.modal.classList.add('hidden');
    app.modal.inert = true;

    const nextButton = new FakeElement({ confirm: 'Hapus grup?' });
    app.documentEvent('click', clickEvent(nextButton));

    assert.equal(app.message.textContent, 'Hapus grup?');
    assert.equal(app.modal.classes.has('hidden'), false);
    app.cancel.fire('click');
    assert.equal(nextButton.clickCount, 0);
});
