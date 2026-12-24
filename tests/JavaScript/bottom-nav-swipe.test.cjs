const test = require('node:test');
const assert = require('node:assert/strict');

class NavItem {
    constructor(route, index) {
        this.dataset = { bottomNavRoute: route, bottomNavItem: String(index) };
        this.href = `/${route}`;
        this.attributes = new Map();
        this.classes = new Set();
        this.clicks = 0;
        this.classList = { toggle: (name, force) => force ? this.classes.add(name) : this.classes.delete(name) };
    }
    setAttribute(name, value) { this.attributes.set(name, value); }
    click() { this.clicks += 1; }
}

async function setup(path = '/transactions') {
    const { bindBottomNavSwipe } = await import('../../resources/js/shared/navigation/bottom-nav-swipe.js');
    const items = ['dashboard', 'analysis', 'transactions', 'savings-goals', 'profile'].map((route, index) => new NavItem(route, index));
    const listeners = new Map();
    const doc = {
        documentElement: { dataset: {} },
        getElementById: (id) => id === 'bottom-navigation' ? { querySelectorAll: () => items } : null,
        addEventListener: (name, listener) => listeners.set(name, [...(listeners.get(name) ?? []), listener]),
    };
    global.document = doc;
    global.window = { location: { pathname: path, origin: 'http://localhost' } };
    bindBottomNavSwipe();
    return {
        items,
        dispatch(name, event = {}) { listeners.get(name)?.forEach((listener) => listener(event)); },
    };
}

function touch(target, x, y = 100) {
    return { target, changedTouches: [{ clientX: x, clientY: y }] };
}

function mainTarget(ignored = false) {
    return { closest: (selector) => selector === 'main' ? {} : ignored ? {} : null };
}

test('swipes horizontally to the adjacent bottom navigation item', async () => {
    const app = await setup();
    app.dispatch('touchstart', touch(mainTarget(), 220));
    app.dispatch('touchend', touch(mainTarget(), 110));

    assert.equal(app.items[1].clicks, 1);
    assert.equal(app.items[0].clicks, 0);
});

test('ignores short and mostly vertical gestures', async () => {
    const app = await setup();
    app.dispatch('touchstart', touch(mainTarget(), 220));
    app.dispatch('touchend', touch(mainTarget(), 160));
    app.dispatch('touchstart', touch(mainTarget(), 220));
    app.dispatch('touchend', touch(mainTarget(), 110, 210));

    assert.equal(app.items.reduce((count, item) => count + item.clicks, 0), 0);
});

test('does not begin a swipe from an interactive element', async () => {
    const app = await setup();
    app.dispatch('touchstart', touch(mainTarget(true), 220));
    app.dispatch('touchend', touch(mainTarget(), 110));

    assert.equal(app.items.reduce((count, item) => count + item.clicks, 0), 0);
});
