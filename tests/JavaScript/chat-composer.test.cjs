const test = require('node:test');
const assert = require('node:assert/strict');

class FakeElement {
    constructor(dataset = {}) {
        this.dataset = dataset;
        this.attributes = new Map();
        this.listeners = new Map();
        this.children = [];
        this.hidden = false;
        this.classList = { toggle: () => {} };
        this.value = '';
        this.selectionStart = 0;
        this.inputEvents = 0;
        this.submitCount = 0;
        this.focusCount = 0;
    }
    addEventListener(name, listener) { this.listeners.set(name, listener); }
    setAttribute(name, value) { this.attributes.set(name, value); }
    append(child) { this.children.push(child); }
    replaceChildren() { this.children = []; }
    dispatchEvent() { this.inputEvents += 1; }
    focus() { this.focusCount += 1; }
    setRangeText(text, start, end) { this.value = this.value.slice(0, start) + text + this.value.slice(end); this.selectionStart = start + text.length; }
    closest(selector) { return this.closestMap?.get(selector) ?? null; }
    requestSubmit() { this.submitCount += 1; }
}

function setup() {
    const listeners = new Map();
    const list = new FakeElement();
    const textarea = new FakeElement();
    const form = new FakeElement({ chatMentionOptions: JSON.stringify([
        { token: '@rina', label: 'Rina', search: 'Rina' },
        { token: '@rudi', label: 'Rudi', search: 'Rudi' },
    ]) });
    textarea.closestMap = new Map([
        ['[data-chat-composer]', form],
        ['[data-chat-composer] textarea', textarea],
        ['[data-chat-mention-input]', textarea],
        ['form', form],
    ]);
    form.querySelector = (selector) => selector === '[data-chat-mention-list]' ? list
        : selector === '[data-chat-mention-input]' ? textarea : null;
    form.querySelectorAll = () => list.children;
    form.requestSubmit = () => { form.submitCount += 1; };
    global.document = {
        documentElement: { dataset: {} },
        addEventListener: (name, listener) => listeners.set(name, [...(listeners.get(name) ?? []), listener]),
        createElement: () => new FakeElement(),
    };
    global.Event = class {};
    return {
        textarea, form, list,
        dispatch(name, event) { listeners.get(name)?.forEach((listener) => listener(event)); },
    };
}

test('filters and selects a chat mention with arrow and Enter keys', async () => {
    const { bindChatMentions, bindChatComposerKeyboard } = await import('../../resources/js/features/chat/chat-composer.js');
    const app = setup();
    bindChatMentions();
    bindChatComposerKeyboard();
    app.textarea.value = 'Hi @r';
    app.textarea.selectionStart = app.textarea.value.length;
    app.dispatch('input', { target: app.textarea });
    assert.equal(app.list.hidden, false);
    assert.equal(app.list.children.length, 2);

    const arrow = { target: app.textarea, key: 'ArrowDown', preventDefault() { this.defaultPrevented = true; } };
    app.dispatch('keydown', arrow);
    const enter = { target: app.textarea, key: 'Enter', preventDefault() { this.defaultPrevented = true; } };
    app.dispatch('keydown', enter);

    assert.equal(app.textarea.value, 'Hi @rudi ');
    assert.equal(app.list.hidden, true);
    assert.equal(app.textarea.focusCount, 1);
    assert.equal(app.textarea.inputEvents, 1);
    assert.equal(app.form.submitCount, 0);
});

test('submits on Enter but preserves Shift+Enter and IME composition', async () => {
    const { bindChatMentions, bindChatComposerKeyboard } = await import('../../resources/js/features/chat/chat-composer.js');
    const app = setup();
    bindChatMentions();
    bindChatComposerKeyboard();
    const send = { target: app.textarea, key: 'Enter', shiftKey: false, isComposing: false, preventDefault() { this.defaultPrevented = true; } };
    app.dispatch('keydown', send);
    const newline = { target: app.textarea, key: 'Enter', shiftKey: true, isComposing: false, preventDefault() {} };
    app.dispatch('keydown', newline);
    const composing = { target: app.textarea, key: 'Enter', shiftKey: false, isComposing: true, preventDefault() {} };
    app.dispatch('keydown', composing);

    assert.equal(send.defaultPrevented, true);
    assert.equal(app.form.submitCount, 1);
});
