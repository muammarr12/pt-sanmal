import assert from 'node:assert/strict';
import test from 'node:test';

import adminMobileHeader from '../../resources/js/components/admin-mobile-header.js';

function setup(initialScrollY = 0) {
    const listeners = new Map();
    const timers = new Map();
    const elementListeners = new Map();
    let timerId = 0;
    const originalWindow = globalThis.window;
    const originalDocument = globalThis.document;

    const mediaQuery = {
        matches: false,
        addEventListener() {},
        removeEventListener() {},
    };

    globalThis.document = { activeElement: null };
    globalThis.window = {
        scrollY: initialScrollY,
        addEventListener(name, handler, options) {
            listeners.set(name, { handler, options });
        },
        removeEventListener(name, handler) {
            if (listeners.get(name)?.handler === handler) listeners.delete(name);
        },
        matchMedia() {
            return mediaQuery;
        },
        setTimeout(handler, delay) {
            const id = ++timerId;
            timers.set(id, { handler, delay });
            return id;
        },
        clearTimeout(id) {
            timers.delete(id);
        },
    };

    const element = {
        addEventListener(name, handler) {
            elementListeners.set(name, handler);
        },
        removeEventListener(name, handler) {
            if (elementListeners.get(name) === handler) elementListeners.delete(name);
        },
        contains() {
            return false;
        },
    };

    const component = adminMobileHeader();
    component.$el = element;
    component.init();

    const scrollTo = (y) => {
        window.scrollY = y;
        listeners.get('scroll').handler();
    };

    const runTimers = () => {
        const pending = [...timers.values()];
        timers.clear();
        pending.forEach(({ handler }) => handler());
    };

    const restore = () => {
        component.destroy();
        if (originalWindow === undefined) delete globalThis.window;
        else globalThis.window = originalWindow;
        if (originalDocument === undefined) delete globalThis.document;
        else globalThis.document = originalDocument;
    };

    return { component, listeners, timers, mediaQuery, scrollTo, runTimers, restore };
}

test('admin mobile header hides after a meaningful downward scroll', () => {
    const state = setup();

    try {
        state.scrollTo(40);

        assert.equal(state.component.hidden, true);
    } finally {
        state.restore();
    }
});


test('accumulates small downward scroll deltas before hiding the header', () => {
    const state = setup(25);

    try {
        state.scrollTo(29);
        state.scrollTo(32);

        assert.equal(state.component.hidden, false);

        state.scrollTo(35);
        state.scrollTo(38);

        assert.equal(state.component.hidden, true);
    } finally {
        state.restore();
    }
});

test('admin mobile header reveals after upward movement remains stable for the delay', () => {
    const state = setup();

    try {
        state.scrollTo(60);
        assert.equal(state.component.hidden, true);

        state.scrollTo(50);
        state.scrollTo(40);

        assert.equal(state.component.hidden, true);
        assert.equal(state.timers.size, 1);
        assert.equal([...state.timers.values()][0].delay, 220);

        state.runTimers();

        assert.equal(state.component.hidden, false);
    } finally {
        state.restore();
    }
});

test('small upward movement does not reveal the header or schedule a timer', () => {
    const state = setup();

    try {
        state.scrollTo(40);
        state.scrollTo(36);

        assert.equal(state.component.hidden, true);
        assert.equal(state.timers.size, 0);
    } finally {
        state.restore();
    }
});

test('returning to the top immediately reveals the header and cancels pending reveal', () => {
    const state = setup();

    try {
        state.scrollTo(60);
        state.scrollTo(40);

        assert.equal(state.timers.size, 1);

        state.scrollTo(0);

        assert.equal(state.component.hidden, false);
        assert.equal(state.timers.size, 0);
    } finally {
        state.restore();
    }
});

test('desktop breakpoint always keeps the mobile header visible', () => {
    const state = setup();

    try {
        state.scrollTo(40);
        assert.equal(state.component.hidden, true);

        state.mediaQuery.matches = true;
        state.scrollTo(80);

        assert.equal(state.component.hidden, false);
    } finally {
        state.restore();
    }
});

test('cleans up scroll, resize, focus, and pending timer resources', () => {
    const state = setup();

    try {
        state.scrollTo(60);
        state.scrollTo(50);
        state.scrollTo(40);

        state.component.destroy();

        assert.equal(state.listeners.has('scroll'), false);
        assert.equal(state.listeners.has('resize'), false);
        assert.equal(state.timers.size, 0);
    } finally {
        state.restore();
    }
});

test('a downward direction change cancels a pending reveal', () => {
    const state = setup();

    try {
        state.scrollTo(60);
        state.scrollTo(50);
        state.scrollTo(40);

        assert.equal(state.timers.size, 1);

        state.scrollTo(60);

        assert.equal(state.component.hidden, true);
        assert.equal(state.timers.size, 0);
    } finally {
        state.restore();
    }
});
