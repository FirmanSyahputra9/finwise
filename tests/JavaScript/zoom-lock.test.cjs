const test = require('node:test');
const assert = require('node:assert/strict');

test('prevents configured touch, gesture, wheel, and keyboard zoom inputs only while locked', async () => {
    const { bindZoomLock } = await import('../../resources/js/shared/ui/zoom-lock.js');
    const listeners = new Map();
    const root = { dataset: { disableZoom: 'false' } };
    global.document = {
        documentElement: root,
        addEventListener: (name, callback) => listeners.set(name, [...(listeners.get(name) ?? []), callback]),
    };
    bindZoomLock();
    bindZoomLock();
    const dispatch = (name, event) => listeners.get(name)?.forEach((callback) => callback(event));
    const event = (extra = {}) => ({ cancelable: true, prevented: false, preventDefault() { this.prevented = true; }, ...extra });

    const unlockedGesture = event();
    dispatch('gesturestart', unlockedGesture);
    assert.equal(unlockedGesture.prevented, false);

    root.dataset.disableZoom = 'true';
    const gesture = event();
    dispatch('gesturechange', gesture);
    const pinch = event({ touches: [{}, {}] });
    dispatch('touchmove', pinch);
    const singleTouch = event({ touches: [{}] });
    dispatch('touchmove', singleTouch);
    const wheelZoom = event({ ctrlKey: true });
    dispatch('wheel', wheelZoom);
    const keyboardZoom = event({ ctrlKey: true, key: '+' });
    dispatch('keydown', keyboardZoom);
    const ordinaryKey = event({ ctrlKey: true, key: 'a', code: 'KeyA' });
    dispatch('keydown', ordinaryKey);

    assert.equal(gesture.prevented, true);
    assert.equal(pinch.prevented, true);
    assert.equal(singleTouch.prevented, false);
    assert.equal(wheelZoom.prevented, true);
    assert.equal(keyboardZoom.prevented, true);
    assert.equal(ordinaryKey.prevented, false);
    assert.equal(listeners.get('wheel').length, 1);
});
