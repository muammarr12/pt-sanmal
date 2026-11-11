import assert from 'node:assert/strict';
import test from 'node:test';

import submitGuard from '../../resources/js/components/submit-guard.js';

test('resets the submitting state when the page is restored from the back-forward cache', () => {
    const listeners = new Map();
    const originalWindow = globalThis.window;

    globalThis.window = {
        addEventListener(name, handler) {
            listeners.set(name, handler);
        },
        removeEventListener(name, handler) {
            if (listeners.get(name) === handler) {
                listeners.delete(name);
            }
        },
    };

    try {
        const component = submitGuard();
        component.submitting = true;
        component.init();

        assert.equal(listeners.has('pageshow'), true);

        listeners.get('pageshow')();

        assert.equal(component.submitting, false);
    } finally {
        if (originalWindow === undefined) {
            delete globalThis.window;
        } else {
            globalThis.window = originalWindow;
        }
    }
});

test('removes its global pageshow listener when the Alpine component is destroyed', () => {
    const listeners = new Map();
    const originalWindow = globalThis.window;

    globalThis.window = {
        addEventListener(name, handler) {
            listeners.set(name, handler);
        },
        removeEventListener(name, handler) {
            if (listeners.get(name) === handler) {
                listeners.delete(name);
            }
        },
    };

    try {
        const component = submitGuard();
        component.init();

        const handler = listeners.get('pageshow');

        assert.equal(typeof handler, 'function');

        component.destroy();

        assert.equal(listeners.has('pageshow'), false);
        assert.equal(component.pageshowHandler, null);
    } finally {
        if (originalWindow === undefined) {
            delete globalThis.window;
        } else {
            globalThis.window = originalWindow;
        }
    }
});

test('does not remove another component listener or register duplicate pageshow handlers', () => {
    const listeners = new Map();
    const originalWindow = globalThis.window;
    let addCount = 0;

    globalThis.window = {
        addEventListener(name, handler) {
            addCount += 1;
            listeners.set(name, handler);
        },
        removeEventListener(name, handler) {
            if (listeners.get(name) === handler) {
                listeners.delete(name);
            }
        },
    };

    try {
        const component = submitGuard();
        component.init();
        const handler = listeners.get('pageshow');

        component.destroy();
        component.destroy();

        assert.equal(addCount, 1);
        assert.equal(listeners.has('pageshow'), false);
        assert.notEqual(handler, null);
    } finally {
        if (originalWindow === undefined) {
            delete globalThis.window;
        } else {
            globalThis.window = originalWindow;
        }
    }
});
