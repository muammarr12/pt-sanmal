import assert from 'node:assert/strict';
import { test } from 'node:test';

import { drawAttendanceWatermark } from '../../resources/js/components/attendance-photo.js';

test('uses the SanMal brand-yellow CSS token for the attendance watermark divider', () => {
    const previousDocument = globalThis.document;
    const previousGetComputedStyle = globalThis.getComputedStyle;
    const fillStyles = [];

    globalThis.document = { documentElement: {} };
    globalThis.getComputedStyle = (element) => {
        assert.equal(element, globalThis.document.documentElement);

        return {
            getPropertyValue(name) {
                assert.equal(name, '--color-sanmal-brand-yellow');

                return '#e7a007';
            },
        };
    };

    const context = {
        save() {},
        restore() {},
        measureText() {
            return { width: 48 };
        },
        fillText() {},
        fillRect() {},
        beginPath() {},
        arc() {},
        fill() {},
        set fillStyle(value) {
            fillStyles.push(value);
        },
    };

    try {
        drawAttendanceWatermark(context, 1280, 720, {
            timestamp: {
                time: '09:00',
                date: '11 Nov 2026',
                weekday: 'Rabu',
            },
            address: 'Makassar',
            name: 'Pegawai SanMal',
            eventLabel: 'Clock In',
        });
    } finally {
        if (previousDocument === undefined) {
            delete globalThis.document;
        } else {
            globalThis.document = previousDocument;
        }

        if (previousGetComputedStyle === undefined) {
            delete globalThis.getComputedStyle;
        } else {
            globalThis.getComputedStyle = previousGetComputedStyle;
        }
    }

    assert.ok(fillStyles.includes('#e7a007'));
    assert.ok(!fillStyles.includes('#f4c542'));
});
