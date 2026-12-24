const test = require('node:test');
const assert = require('node:assert/strict');

class FakeElement {
    constructor(dataset = {}, html = '') {
        this.dataset = dataset;
        this.attributes = new Map();
        this.listeners = new Map();
        this._html = html;
        this._text = html.replace(/<[^>]*>/g, '');
        this.clientWidth = 80;
        this.isConnected = true;
        this.fontSize = '16px';
        this.style = {};
        Object.defineProperty(this.style, 'fontSize', { get: () => this.fontSize, set: (value) => { this.fontSize = value; } });
        this.classList = { toggle: () => {} };
    }
    get innerHTML() { return this._html; }
    set innerHTML(value) { this._html = value; this._text = value.replace(/<[^>]*>/g, ''); }
    get textContent() { return this._text; }
    set textContent(value) { this._text = value; this._html = value; }
    get scrollWidth() { return Number.parseFloat(this.fontSize) * 10; }
    setAttribute(name, value) { this.attributes.set(name, value); }
    addEventListener(name, listener) { this.listeners.set(name, listener); }
    querySelector() { return null; }
    closest(selector) { return selector === '[data-fit-amount]' ? this : null; }
}

test('starts hidden balances masked, keeps them synced through morph, and restores them on reveal', async () => {
    const { bindDashboardBalanceVisibility, bindAmountFit } = await import('../../resources/js/features/finance/financial-display.js');
    const balance = new FakeElement({}, 'IDR 25.000');
    balance.nodeType = 1;
    const amount = new FakeElement({ fitMinSize: '8' }, 'IDR 999.999');
    const toggle = new FakeElement({ showLabel: 'Tampilkan saldo', hideLabel: 'Sembunyikan saldo' });
    const values = new Map([['finwise-balance-hidden', 'true']]);
    let mutationObserver;
    global.localStorage = { getItem: (key) => values.get(key) ?? null, setItem: (key, value) => values.set(key, value) };
    global.getComputedStyle = () => ({ fontSize: '16px' });
    global.ResizeObserver = class { observe() {} };
    global.MutationObserver = class {
        constructor(callback) { this.callback = callback; mutationObserver = this; }
        observe() {}
    };
    global.Node = { ELEMENT_NODE: 1 };
    const body = {};
    const documentListeners = new Map();
    global.document = {
        body,
        documentElement: { dataset: { balanceHidden: 'true' } },
        addEventListener: (name, listener) => documentListeners.set(name, listener),
        querySelectorAll: (selector) => selector.includes('data-balance-value')
            ? [balance]
            : selector === '[data-balance-toggle]' ? [toggle]
                : selector === '[data-fit-amount]' ? [amount] : [],
    };
    global.window = { requestAnimationFrame: (callback) => callback() };

    bindDashboardBalanceVisibility();
    bindAmountFit();
    assert.equal(amount.fontSize, '8px');
    assert.equal(balance.textContent, '••••••');
    assert.equal(toggle.attributes.get('aria-pressed'), 'true');

    balance.innerHTML = 'IDR 30.000';
    mutationObserver.callback([{
        target: balance,
        addedNodes: [],
    }]);
    assert.equal(balance.textContent, '••••••');

    documentListeners.get('click')({ target: { closest: (selector) => selector === '[data-balance-toggle]' ? toggle : null } });
    assert.equal(balance.textContent, 'IDR 30.000');
    assert.equal(toggle.attributes.get('aria-pressed'), 'false');
});
