const test = require('node:test');
const assert = require('node:assert/strict');

test('binds the profile photo input once and ignores an empty selection', async () => {
    const { bindProfilePhotoInput } = await import('../../resources/js/features/profile/profile-photo-input.js');
    const listeners = [];
    const input = {
        dataset: {},
        files: [],
        value: '',
        addEventListener: (name, listener) => listeners.push({ name, listener }),
    };
    global.document = { querySelector: (selector) => selector === '[data-profile-photo-input]' ? input : null };

    bindProfilePhotoInput();
    bindProfilePhotoInput();

    assert.equal(input.dataset.bound, 'true');
    assert.equal(listeners.length, 1);
    assert.equal(listeners[0].name, 'change');
    await listeners[0].listener();
});
