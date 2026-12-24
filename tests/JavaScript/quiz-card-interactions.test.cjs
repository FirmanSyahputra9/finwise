const test = require('node:test');
const assert = require('node:assert/strict');

class FakeElement {
    constructor(dataset = {}) {
        this.dataset = dataset;
        this.attributes = new Map();
        this.children = new Map();
        this.classes = new Set();
        this.classList = {
            toggle: (name, force) => {
                const enabled = force ?? !this.classes.has(name);
                if (enabled) this.classes.add(name);
                else this.classes.delete(name);
                return enabled;
            },
        };
        this.hidden = false;
    }

    setAttribute(name, value) { this.attributes.set(name, value); }
    getAttribute(name) { return this.attributes.get(name) ?? null; }
    querySelector(selector) { return this.children.get(selector) ?? null; }
    closest(selector) { return this.matches?.get(selector) ?? null; }
}

function setupDocument(menus = []) {
    const listeners = new Map();
    const doc = {
        documentElement: { dataset: {} },
        addEventListener: (name, listener) => listeners.set(name, [...(listeners.get(name) ?? []), listener]),
        querySelectorAll: (selector) => selector === '[data-quiz-card-menu]' ? menus : [],
    };
    global.document = doc;
    return {
        dispatch(name, event) { listeners.get(name)?.forEach((listener) => listener(event)); },
        count(name) { return listeners.get(name)?.length ?? 0; },
    };
}

test('expands quiz card and updates labels and presentation classes', async () => {
    const { bindQuizCardInteractions } = await import('../../resources/js/features/quiz/quiz-card-interactions.js');
    const title = new FakeElement();
    const description = new FakeElement();
    const expandIcon = new FakeElement();
    const collapseIcon = new FakeElement();
    const card = new FakeElement();
    card.children.set('[data-quiz-card-title]', title);
    card.children.set('[data-quiz-card-description]', description);
    card.children.set('[data-quiz-card-expand-icon]', expandIcon);
    card.children.set('[data-quiz-card-collapse-icon]', collapseIcon);
    const button = new FakeElement({ lessLabel: 'Tutup', moreLabel: 'Buka' });
    button.setAttribute('aria-expanded', 'false');
    button.matches = new Map([['[data-quiz-card]', card]]);
    const events = setupDocument();

    bindQuizCardInteractions();
    events.dispatch('click', { target: { closest: (selector) => selector === '[data-quiz-card-toggle]' ? button : null } });

    assert.equal(button.getAttribute('aria-expanded'), 'true');
    assert.equal(button.title, 'Tutup');
    assert.equal(button.getAttribute('aria-label'), 'Tutup');
    assert.equal(title.classes.has('line-clamp-none'), true);
    assert.equal(title.classes.has('line-clamp-2'), false);
    assert.equal(description.classes.has('line-clamp-1'), false);
    assert.equal(expandIcon.classes.has('hidden'), true);
    assert.equal(collapseIcon.classes.has('hidden'), false);
});

test('opens one quiz menu at a time and Escape closes all menus', async () => {
    const { bindQuizCardInteractions } = await import('../../resources/js/features/quiz/quiz-card-interactions.js');
    const makeMenu = () => {
        const menu = new FakeElement();
        const toggle = new FakeElement();
        toggle.setAttribute('aria-expanded', 'false');
        const panel = new FakeElement();
        panel.hidden = true;
        menu.children.set('[data-quiz-card-menu-toggle]', toggle);
        menu.children.set('[data-quiz-card-menu-panel]', panel);
        toggle.matches = new Map([['[data-quiz-card-menu]', menu]]);
        menu.toggle = toggle;
        menu.panel = panel;
        return menu;
    };
    const first = makeMenu();
    const second = makeMenu();
    const events = setupDocument([first, second]);

    bindQuizCardInteractions();
    events.dispatch('click', { target: { closest: (selector) => selector === '[data-quiz-card-menu-toggle]' ? first.toggle : null } });
    assert.equal(first.toggle.getAttribute('aria-expanded'), 'true');
    assert.equal(first.panel.hidden, false);
    assert.equal(second.toggle.getAttribute('aria-expanded'), 'false');
    assert.equal(second.panel.hidden, true);

    events.dispatch('keydown', { key: 'Escape' });
    assert.equal(first.toggle.getAttribute('aria-expanded'), 'false');
    assert.equal(first.panel.hidden, true);
});

test('does not bind duplicate global listeners', async () => {
    const { bindQuizCardInteractions } = await import('../../resources/js/features/quiz/quiz-card-interactions.js');
    const events = setupDocument();

    bindQuizCardInteractions();
    bindQuizCardInteractions();

    assert.equal(events.count('click'), 1);
    assert.equal(events.count('keydown'), 1);
});
