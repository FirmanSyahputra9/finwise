const test = require('node:test');
const assert = require('node:assert/strict');

class FakeElement {
    constructor() {
        this.dataset = {};
        this.style = {};
        this.classes = new Set(['hidden']);
        this.classList = {
            add: (...names) => names.forEach((name) => this.classes.add(name)),
            remove: (...names) => names.forEach((name) => this.classes.delete(name)),
        };
        this.listeners = new Map();
        this.textContent = '';
        this.playCount = 0;
    }
    querySelector(selector) { return this.children?.get(selector) ?? null; }
    addEventListener(name, callback) { this.listeners.set(name, callback); }
    play() { this.playCount += 1; return Promise.resolve(); }
}

async function setup() {
    const { bindNotificationToast } = await import('../../resources/js/shared/ui/notification-toasts.js');
    const title = new FakeElement();
    const spinner = new FakeElement();
    const check = new FakeElement();
    const card = new FakeElement();
    card.children = new Map([
        ['[data-notification-toast-title]', title],
        ['[data-notification-toast-spinner]', spinner],
        ['[data-notification-toast-check]', check],
    ]);
    const host = new FakeElement();
    host.querySelector = (selector) => selector === '[data-notification-toast-card]' ? card
        : selector === '[data-notification-toast-title]' ? title : null;
    const sound = new FakeElement();
    const documentListeners = new Map();
    const windowListeners = new Map();
    let timerId = 0;
    let now = 0;
    const timers = new Map();
    global.performance = { now: () => now };
    global.requestAnimationFrame = (callback) => { callback(); return 1; };
    global.document = {
        documentElement: { dataset: {} },
        querySelector: (selector) => selector === '[data-notification-toast]' ? host
            : selector === '[data-notification-toast-card]' ? card
                : selector === '[data-notification-sound]' ? sound : null,
        addEventListener: (name, callback) => documentListeners.set(name, [...(documentListeners.get(name) ?? []), callback]),
    };
    global.window = {
        addEventListener: (name, callback) => windowListeners.set(name, callback),
        setTimeout: (callback, delay) => { const id = ++timerId; timers.set(id, { callback, delay }); return id; },
        clearTimeout: (id) => timers.delete(id),
    };
    bindNotificationToast();
    return {
        card, title, spinner, check, sound, timers,
        emit(name, detail) { windowListeners.get(name)({ detail }); },
        clickClose() {
            documentListeners.get('click').forEach((callback) => callback({ target: { closest: (selector) => selector === '[data-notification-toast-close]' ? {} : null } }));
        },
        setNow(value) { now = value; },
        runTimer(delay) {
            const match = [...timers.entries()].find(([, timer]) => timer.delay === delay);
            assert.ok(match, `expected timer with delay ${delay}`);
            timers.delete(match[0]);
            match[1].callback();
        },
    };
}

test('queues toasts and displays the next toast after the active one closes', async () => {
    const app = await setup();
    app.emit('app-toast', { message: 'Sedang menyimpan', type: 'loading', duration: 0 });
    app.emit('app-toast', { message: 'Tersimpan', type: 'success' });
    assert.equal(app.title.textContent, 'Sedang menyimpan');
    assert.equal(app.spinner.style.display, 'inline-block');

    app.clickClose();
    app.runTimer(250);
    assert.equal(app.title.textContent, 'Tersimpan');
    assert.equal(app.check.style.display, 'inline-flex');
    assert.equal(app.card.classes.has('is-visible'), true);
});

test('replaces a keyed loading toast after its minimum visible time', async () => {
    const app = await setup();
    app.emit('app-toast', { message: 'Menyimpan', type: 'loading', duration: 0, key: 'save', minDuration: 100 });
    app.setNow(20);
    app.emit('app-toast', { message: 'Selesai', type: 'success', key: 'save' });

    assert.equal(app.title.textContent, 'Menyimpan');
    app.runTimer(80);
    assert.equal(app.title.textContent, 'Selesai');
    assert.equal(app.check.style.display, 'inline-flex');
});

test('plays notification audio and queues received notifications', async () => {
    const app = await setup();
    app.emit('notification-arrived', { notifications: [{ title: 'Notifikasi baru', key: 'notice-1' }] });

    assert.equal(app.sound.playCount, 1);
    assert.equal(app.title.textContent, 'Notifikasi baru');
});
