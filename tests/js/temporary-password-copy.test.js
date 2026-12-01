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

test('starts with empty copy state', () => {
    const state = temporaryPasswordCopy({ url: '/admin/pegawai/1/password-sementara', csrf: 'csrf-token' });

    assert.equal(state.copying, false);
    assert.equal(state.copied, false);
    assert.equal(state.fallbackPassword, '');
    assert.equal(state.message, '');
});

test('fetches the temporary password on demand with the protected POST contract', async () => {
    const originalFetch = globalThis.fetch;
    const restoreNavigator = replaceGlobal('navigator', {
        clipboard: {
            writeText: async () => {},
        },
    });
    const restoreWindow = replaceGlobal('window', { isSecureContext: true });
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

        await state.copyTemporaryPassword();

        assert.equal(request.url, '/admin/pegawai/1/password-sementara');
        assert.equal(request.options.method, 'POST');
        assert.equal(request.options.credentials, 'same-origin');
        assert.equal(request.options.cache, 'no-store');
        assert.equal(request.options.headers['X-CSRF-TOKEN'], 'csrf-token');
        assert.equal(request.options.headers.Accept, 'application/json');
        assert.equal(state.fallbackPassword, '');
        assert.equal(state.copied, true);
        assert.match(state.message, /berhasil disalin/);
    } finally {
        globalThis.fetch = originalFetch;
        restoreWindow();
        restoreNavigator();
    }
});

test('reports expired temporary password (410) as a message instead of copying', async () => {
    const originalFetch = globalThis.fetch;

    globalThis.fetch = async () => {
        return {
            status: 410,
            ok: false,
        };
    };

    try {
        const state = temporaryPasswordCopy({ url: '/admin/pegawai/1/password-sementara', csrf: 'csrf-token' });

        await state.copyTemporaryPassword();

        assert.equal(state.copied, false);
        assert.match(state.message, /sudah kedaluwarsa/);
    } finally {
        globalThis.fetch = originalFetch;
    }
});

test('reports server errors as a message instead of copying', async () => {
    const originalFetch = globalThis.fetch;

    globalThis.fetch = async () => {
        return {
            status: 500,
            ok: false,
        };
    };

    try {
        const state = temporaryPasswordCopy({ url: '/admin/pegawai/1/password-sementara', csrf: 'csrf-token' });

        await state.copyTemporaryPassword();

        assert.equal(state.copied, false);
        assert.match(state.message, /belum dapat dimuat/);
    } finally {
        globalThis.fetch = originalFetch;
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
        state.$refs = {};
        state.$nextTick = callback => callback();

        globalThis.fetch = async () => ({
            ok: true,
            json: async () => ({ password: 'fallback-password-value' }),
        });

        await state.copyTemporaryPassword();

        assert.equal(state.fallbackPassword, 'fallback-password-value');
        assert.equal(state.copied, false);
        assert.match(state.message, /Clipboard tidak tersedia/);
    } finally {
        globalThis.fetch = undefined;
        restoreDocument();
        restoreWindow();
        restoreNavigator();
    }
});
