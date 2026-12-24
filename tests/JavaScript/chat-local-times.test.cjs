const test = require('node:test');
const assert = require('node:assert/strict');

test('localizes chat timestamps and observes newly rendered messages once', async () => {
    const { bindChatLocalTimes } = await import('../../resources/js/features/chat/chat-local-times.js');
    const valid = { dateTime: '2026-12-22T10:05:00Z', textContent: '10:05' };
    const invalid = { dateTime: 'invalid', textContent: 'keep' };
    const times = [valid, invalid];
    const feed = {
        dataset: {},
        querySelectorAll: () => times,
    };
    const observers = [];
    global.document = {
        documentElement: { lang: 'en-US' },
        getElementById: (id) => id === 'chat-messages' ? feed : null,
    };
    global.MutationObserver = class {
        constructor(callback) { this.callback = callback; observers.push(this); }
        observe(target, options) { this.target = target; this.options = options; }
    };

    bindChatLocalTimes();
    const expected = new Intl.DateTimeFormat('en-US', {
        hour: '2-digit', minute: '2-digit', hourCycle: 'h23',
    }).format(new Date(valid.dateTime));
    assert.equal(valid.textContent, expected);
    assert.equal(invalid.textContent, 'keep');
    assert.equal(feed.dataset.localTimeBound, 'true');
    assert.equal(observers.length, 1);
    assert.equal(observers[0].target, feed);

    const added = { dateTime: '2026-12-22T13:45:00Z', textContent: 'old value' };
    times.push(added);
    observers[0].callback([]);
    assert.equal(added.textContent, new Intl.DateTimeFormat('en-US', {
        hour: '2-digit', minute: '2-digit', hourCycle: 'h23',
    }).format(new Date(added.dateTime)));

    bindChatLocalTimes();
    assert.equal(observers.length, 1);
});
