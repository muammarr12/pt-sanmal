import test from 'node:test';
import assert from 'node:assert/strict';
import { existsSync, readFileSync } from 'node:fs';

const root = new URL('../../', import.meta.url);

test('does not boot a realtime client while realtime is disabled', () => {
    const source = readFileSync(new URL('resources/js/app.js', root), 'utf8');

    assert.doesNotMatch(source, /laravel-echo|pusher-js|new Echo|window\.Pusher|\.\/echo/);
    assert.equal(existsSync(new URL('resources/js/echo.js', root)), false);
});
