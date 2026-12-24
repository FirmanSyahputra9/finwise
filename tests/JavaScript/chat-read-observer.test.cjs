const test = require('node:test');
const assert = require('node:assert/strict');

async function setup(messages, { failFirst = false, unread = true } = {}) {
    const { bindChatReadObserver } = await import('../../resources/js/features/chat/chat-read-observer.js');
    const timers = new Map();
    const calls = [];
    let nextTimer = 0;
    let observerCallback;
    const componentRoot = {
        hasAttribute: (name) => name === 'wire:id',
        getAttribute: () => 'chat-component',
    };
    const unreadNode = {
        getBoundingClientRect: () => ({ top: 100 }),
    };
    const feed = {
        dataset: { chatUserId: 'user-1' },
        isConnected: true,
        parentElement: componentRoot,
        scrollTop: 10,
        scrollHeight: 400,
        hasAttribute: () => false,
        querySelectorAll: () => messages,
        querySelector: (selector) => selector === '[data-chat-first-unread]' && unread ? unreadNode : null,
        getBoundingClientRect: () => ({ top: 20 }),
    };
    global.Element = class {};
    global.IntersectionObserver = class {
        constructor(callback) { observerCallback = callback; }
        observe() {}
        unobserve() {}
    };
    global.MutationObserver = class { constructor() {} observe() {} };
    global.setTimeout = (callback, delay) => { const id = ++nextTimer; timers.set(id, { callback, delay }); return id; };
    global.clearTimeout = (id) => timers.delete(id);
    global.document = { getElementById: (id) => id === 'chat-messages' ? feed : null };
    global.window = {
        Livewire: { find: (id) => id === 'chat-component' ? { $wire: {
            markMessagesRead: async (ids) => {
                calls.push([...ids]);
                if (failFirst) { failFirst = false; throw new Error('temporary'); }
            },
        } } : null },
    };
    bindChatReadObserver();
    return {
        feed, calls,
        observeVisible(entries) {
            observerCallback(entries.map((target) => ({
                target,
                isIntersecting: true,
                intersectionRect: { height: 12 },
                boundingClientRect: { height: 80 },
            })));
        },
        async runTimer(delay) {
            const match = [...timers.entries()].find(([, timer]) => timer.delay === delay);
            assert.ok(match, `expected timer with delay ${delay}`);
            timers.delete(match[0]);
            await match[1].callback();
            await Promise.resolve();
        },
        timerCount: () => timers.size,
    };
}

test('marks only visible incoming messages and starts at the first unread message', async () => {
    const own = { dataset: { chatMessageId: 'own', chatSenderId: 'user-1' } };
    const incoming = { dataset: { chatMessageId: 'incoming', chatSenderId: 'user-2' } };
    const app = await setup([own, incoming]);
    assert.equal(app.feed.scrollTop, 90);

    app.observeVisible([own, incoming]);
    await app.runTimer(250);
    app.observeVisible([incoming]);

    assert.deepEqual(app.calls, [['incoming']]);
    assert.equal(app.timerCount(), 0);
});

test('batches visible message IDs in groups of at most one hundred', async () => {
    const messages = Array.from({ length: 101 }, (_, index) => ({
        dataset: { chatMessageId: `message-${index}`, chatSenderId: 'other-user' },
    }));
    const app = await setup(messages, { unread: false });
    app.observeVisible(messages);
    await app.runTimer(250);
    await app.runTimer(250);

    assert.equal(app.calls.length, 2);
    assert.equal(app.calls[0].length, 100);
    assert.equal(app.calls[1].length, 1);
    assert.equal(app.feed.scrollTop, app.feed.scrollHeight);
});

test('retries messages when Livewire marking fails', async () => {
    const incoming = { dataset: { chatMessageId: 'retry-me', chatSenderId: 'user-2' } };
    const app = await setup([incoming], { failFirst: true });
    app.observeVisible([incoming]);
    await app.runTimer(250);
    await app.runTimer(250);

    assert.deepEqual(app.calls, [['retry-me'], ['retry-me']]);
});
