const test = require('node:test');
const assert = require('node:assert/strict');

class FakeControl {
    constructor(dataset) {
        this.dataset = dataset;
        this.attributes = new Map();
        this.listeners = new Map();
    }

    setAttribute(name, value) { this.attributes.set(name, value); }
    addEventListener(name, listener) { this.listeners.set(name, listener); }
    click() { this.listeners.get('click')?.(); }
}

test('loads saved pet and sparkle preferences and updates preview and storage', async () => {
    const { bindPetInteractions } = await import('../../resources/js/features/pets/pet-interactions.js');
    const preview = { dataset: {} };
    const swatches = [
        new FakeControl({ petKind: 'coat', petColor: 'gray' }),
        new FakeControl({ petKind: 'coat', petColor: 'black' }),
        new FakeControl({ petKind: 'ball', petColor: 'purple' }),
    ];
    const sparkleControls = [
        new FakeControl({ sparkleSetting: 'type', sparkleValue: 'heart' }),
        new FakeControl({ sparkleSetting: 'count', sparkleValue: '12' }),
        new FakeControl({ sparkleSetting: 'color', sparkleValue: 'blue' }),
        new FakeControl({ sparkleSetting: 'color', sparkleValue: 'green' }),
    ];
    const values = new Map([
        ['finwise-cat-coat', 'gray'],
        ['finwise-cat-ball', 'purple'],
        ['finwise-cat-sparkle-type', 'heart'],
        ['finwise-cat-sparkle-count', '12'],
        ['finwise-cat-sparkle-color', 'blue'],
    ]);
    global.localStorage = {
        getItem: (key) => values.get(key) ?? null,
        setItem: (key, value) => values.set(key, value),
    };
    global.document = {
        getElementById: (id) => id === 'profile-cat-preview' ? preview : null,
        querySelectorAll: (selector) => selector.includes('data-pet-kind')
            ? swatches
            : sparkleControls,
    };

    bindPetInteractions();

    assert.equal(preview.dataset.coat, 'gray');
    assert.equal(preview.dataset.ball, 'purple');
    assert.equal(swatches[0].attributes.get('aria-pressed'), 'true');
    assert.equal(swatches[1].attributes.get('aria-pressed'), 'false');
    assert.equal(sparkleControls[0].attributes.get('aria-pressed'), 'true');
    assert.equal(sparkleControls[1].attributes.get('aria-pressed'), 'true');

    swatches[1].click();
    sparkleControls[3].click();

    assert.equal(preview.dataset.coat, 'black');
    assert.equal(swatches[1].attributes.get('aria-pressed'), 'true');
    assert.equal(values.get('finwise-cat-coat'), 'black');
    assert.equal(sparkleControls[3].attributes.get('aria-pressed'), 'true');
    assert.equal(values.get('finwise-cat-sparkle-color'), 'green');
});
