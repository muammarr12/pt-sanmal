import test from 'node:test';
import assert from 'node:assert/strict';

import temporaryPasswordCopy from '../../resources/js/components/temporary-password-copy.js';

function replaceGlobal(name, value) {
    const descriptor = Object.getOwnPropertyDescriptor(globalThis, name);

    Object.defineProperty(globalThis, name, {
        configurable: true,
        enumerable: descriptor?.enumerable ?? true,
        writable: true,
        value,
    });

    return () => {
        if (descriptor) {
            Object.defineProperty(globalThis, name, descriptor);
        } else {
            delete globalThis[name];
        }
    };
}

test('keeps the temporary password empty until it is loaded from the server', () => {
    const state = temporaryPasswordCopy({ url: '/admin/pegawai/1/password-sementara', csrf: 'csrf-token' });

    assert.equal(state.manualPassword, '');
    assert.equal(state.revealed, false);
    assert.equal(state.passwordVisible, true);
});

test('retrieves the password on demand with the protected POST request contract', async () => {
    const originalFetch = globalThis.fetch;
    let request;

    globalThis.fetch = async (url, options) => {
        request = { url, options };

        return {
            ok: true,
            json: async () => ({ password: 'temporary-password-value' }),
        };
    };

    try {
        const state = temporaryPasswordCopy({ url: '/admin/pegawai/1/password-sementara', csrf: 'csrf-token' });

        await state.revealTemporaryPassword();

        assert.equal(request.url, '/admin/pegawai/1/password-sementara');
        assert.equal(request.options.method, 'POST');
        assert.equal(request.options.credentials, 'same-origin');
        assert.equal(request.options.cache, 'no-store');
        assert.equal(request.options.headers['X-CSRF-TOKEN'], 'csrf-token');
        assert.equal(request.options.headers.Accept, 'application/json');
        assert.equal(state.manualPassword, 'temporary-password-value');
        assert.equal(state.revealed, true);
        assert.equal(state.passwordVisible, true);
    } finally {
        globalThis.fetch = originalFetch;
    }
});

test('hides the password again when the visibility toggle is used', () => {
    const state = temporaryPasswordCopy({ url: '/admin/pegawai/1/password-sementara', csrf: 'csrf-token' });
    state.manualPassword = 'temporary-password-value';

    state.togglePasswordVisibility();
    assert.equal(state.passwordVisible, false);

    state.togglePasswordVisibility();
    assert.equal(state.passwordVisible, true);
});

test('copies the revealed password without clearing the manual fallback field', async () => {
    let copiedValue;
    const restoreNavigator = replaceGlobal('navigator', {
        clipboard: {
            writeText: async value => {
                copiedValue = value;
            },
        },
    });
    const restoreWindow = replaceGlobal('window', { isSecureContext: true });

    try {
        const state = temporaryPasswordCopy({ url: '/unused', csrf: 'csrf-token' });
        state.manualPassword = 'temporary-password-value';

        await state.copyManualPassword();

        assert.equal(copiedValue, 'temporary-password-value');
        assert.equal(state.manualPassword, 'temporary-password-value');
        assert.match(state.message, /berhasil disalin/);
    } finally {
        restoreWindow();
        restoreNavigator();
    }
});

test('keeps a visible manual-copy fallback when clipboard writing is unavailable', async () => {
    const restoreNavigator = replaceGlobal('navigator', {});
    const restoreWindow = replaceGlobal('window', { isSecureContext: true });
    const restoreDocument = replaceGlobal('document', {
        createElement: () => ({
            value: '',
            style: {},
            setAttribute() {},
            select() {},
            setSelectionRange() {},
            remove() {},
        }),
        body: {
            appendChild() {},
        },
        execCommand: () => false,
    });

    try {
        const state = temporaryPasswordCopy({ url: '/unused', csrf: 'csrf-token' });
        state.manualPassword = 'temporary-password-value';
        state.$refs = {
            manualPasswordInput: {
                focus() {},
                select() {},
            },
        };
        state.$nextTick = callback => callback();

        await state.copyManualPassword();

        assert.equal(state.passwordVisible, true);
        assert.equal(state.manualPassword, 'temporary-password-value');
        assert.match(state.message, /Clipboard tidak tersedia/);
    } finally {
        restoreDocument();
        restoreWindow();
        restoreNavigator();
    }
});

test('fetches and copies temporary password in a single streamlined action', async () => {
    let copiedValue;
    const originalFetch = globalThis.fetch;
    const restoreNavigator = replaceGlobal('navigator', {
        clipboard: {
            writeText: async value => {
                copiedValue = value;
            },
        },
    });
    const restoreWindow = replaceGlobal('window', { isSecureContext: true });

    globalThis.fetch = async (url, options) => {
        return {
            ok: true,
            json: async () => ({ password: 'streamlined-pass-123' }),
        };
    };

    try {
        const state = temporaryPasswordCopy({ url: '/admin/pegawai/1/password-sementara', csrf: 'csrf-token' });
        await state.copyTemporaryPassword();

        assert.equal(copiedValue, 'streamlined-pass-123');
        assert.equal(state.copied, true);
        assert.match(state.message, /berhasil disalin/);
    } finally {
        globalThis.fetch = originalFetch;
        restoreWindow();
        restoreNavigator();
    }
});

