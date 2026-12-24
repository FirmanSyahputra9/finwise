const test = require('node:test');
const assert = require('node:assert/strict');

test('collapses and expands the screen header at its existing scroll thresholds', async () => {
    const { bindScreenScroll } = await import('../../resources/js/shared/ui/screen-scroll.js');
    const documentListeners = new Map();
    const windowListeners = new Map();
    const observed = [];
    const frames = [];
    let disconnects = 0;
    let scrollY = 0;
    const screen = {
        dataset: {},
        properties: new Map(),
        style: {
            getPropertyValue: (key) => screen.properties.get(key) ?? '',
            setProperty: (key, value) => screen.properties.set(key, value),
        },
    };
    const header = {
        closest: (selector) => selector === '[data-screen-scroll]' ? screen : null,
        getBoundingClientRect: () => ({ height: 73.2 }),
    };
    screen.querySelector = (selector) => selector === '[data-screen-header]' ? header : null;
    global.document = {
        documentElement: { dataset: {} },
        querySelectorAll: () => [screen],
        addEventListener: (name, callback) => documentListeners.set(name, callback),
    };
    global.ResizeObserver = class {
        constructor(callback) { this.callback = callback; }
        observe(target) { observed.push(target); }
        disconnect() { disconnects += 1; }
    };
    global.window = {
        get scrollY() { return scrollY; },
        ResizeObserver: global.ResizeObserver,
        addEventListener: (name, callback) => windowListeners.set(name, callback),
    };
    global.requestAnimationFrame = (callback) => { frames.push(callback); return frames.length; };

    bindScreenScroll();
    const flushFrames = () => { while (frames.length > 0) frames.shift()(); };
    flushFrames();
    assert.equal(screen.dataset.scrolled, 'false');
    assert.equal(screen.properties.get('--screen-header-height'), '74px');
    assert.equal(observed.length, 1);

    scrollY = 100;
    windowListeners.get('scroll')();
    flushFrames();
    assert.equal(screen.dataset.scrolled, 'true');
    scrollY = 20;
    windowListeners.get('scroll')();
    flushFrames();
    assert.equal(screen.dataset.scrolled, 'true');
    scrollY = 0;
    windowListeners.get('scroll')();
    flushFrames();
    assert.equal(screen.dataset.scrolled, 'false');

    documentListeners.get('livewire:navigated')();
    flushFrames();
    assert.equal(disconnects, 1);
    assert.equal(observed.length, 2);
});
