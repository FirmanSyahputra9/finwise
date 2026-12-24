const test = require('node:test');
const assert = require('node:assert/strict');

class FakeElement {
    constructor(dataset = {}) {
        this.dataset = dataset;
        this.attributes = new Map();
        this.closestMap = new Map();
        this.children = [];
        this.listeners = new Map();
        this.classes = new Set();
        this.classList = { toggle: (name, force) => force ? this.classes.add(name) : this.classes.delete(name) };
        this.hidden = false;
        this.focusCount = 0;
        this.scrollCount = 0;
    }
    closest(selector) { return this.closestMap.get(selector) ?? null; }
    setAttribute(name, value) { this.attributes.set(name, value); }
    removeAttribute(name) { this.attributes.delete(name); if (name === 'src') this.src = ''; }
    append(...elements) { this.children.push(...elements); }
    replaceChildren(...elements) { this.children = elements; }
    querySelectorAll(selector) { return selector === '[data-chat-image-thumb]' ? this.children : []; }
    focus() { this.focusCount += 1; }
    scrollIntoView() { this.scrollCount += 1; }
}

test('opens a photo gallery, navigates it, and closes with focus restored', async () => {
    const { bindChatImageViewer } = await import('../../resources/js/features/chat/chat-image-viewer.js');
    const image = new FakeElement();
    const download = new FakeElement();
    const position = new FakeElement();
    const strip = new FakeElement();
    const close = new FakeElement();
    const viewer = new FakeElement({ photoPosition: ':current / :total' });
    viewer.hidden = true;
    viewer.querySelector = (selector) => ({
        '[data-chat-image-full]': image,
        '[data-chat-image-download]': download,
        '[data-chat-image-position]': position,
        '[data-chat-image-strip]': strip,
        '[data-chat-image-close]': close,
    })[selector] ?? null;
    viewer.querySelectorAll = (selector) => selector === '[data-chat-image-thumb]' ? strip.children : [];
    const opener = new FakeElement({
        imageGallery: JSON.stringify([
            { url: '/one.webp', downloadUrl: '/one.webp?download=1', downloadName: 'one.webp' },
            { url: '/two.webp', downloadUrl: '/two.webp?download=1', downloadName: 'two.webp' },
        ]),
        imageIndex: '0',
    });
    opener.closestMap.set('[data-chat-image-open]', opener);
    const listeners = new Map();
    global.document = {
        documentElement: { dataset: {} },
        querySelector: (selector) => selector === '[data-chat-image-viewer]' ? viewer : null,
        createElement: () => new FakeElement(),
        addEventListener: (name, callback) => listeners.set(name, [...(listeners.get(name) ?? []), callback]),
    };
    bindChatImageViewer();
    const dispatch = (name, event) => listeners.get(name)?.forEach((callback) => callback(event));

    dispatch('click', { target: opener });
    assert.equal(viewer.hidden, false);
    assert.equal(image.src, '/one.webp');
    assert.equal(download.href, '/one.webp?download=1');
    assert.equal(position.textContent, '1 / 2');
    assert.equal(close.focusCount, 1);
    assert.equal(strip.children.length, 2);

    dispatch('keydown', { key: 'ArrowRight' });
    assert.equal(image.src, '/two.webp');
    assert.equal(position.textContent, '2 / 2');

    dispatch('keydown', { key: 'Escape' });
    assert.equal(viewer.hidden, true);
    assert.equal(image.src, '');
    assert.equal(download.href, '#');
    assert.equal(position.textContent, '');
    assert.equal(opener.focusCount, 1);
});
