const test = require('node:test');
const assert = require('node:assert/strict');

test('binds one global photo change listener and intercepts Chat photo input', async () => {
    const { bindChatPhotoInputs } = await import('../../resources/js/features/chat/chat-photo-inputs.js');
    const listeners = new Map();
    global.document = {
        documentElement: { dataset: {} },
        addEventListener: (name, listener, capture) => listeners.set(name, [...(listeners.get(name) ?? []), { listener, capture }]),
    };

    bindChatPhotoInputs();
    bindChatPhotoInputs();

    const input = { files: [], value: 'selected.webp' };
    const calls = { prevented: 0, stopped: 0 };
    listeners.get('change')[0].listener({
        target: { closest: (selector) => selector === '[data-chat-photo-input]' ? input : null },
        preventDefault: () => calls.prevented++,
        stopImmediatePropagation: () => calls.stopped++,
    });

    assert.equal(listeners.get('change').length, 1);
    assert.equal(listeners.get('change')[0].capture, true);
    assert.equal(calls.prevented, 1);
    assert.equal(calls.stopped, 1);
    assert.equal(input.value, '');
});
