import test from 'node:test';
import assert from 'node:assert/strict';

import { parseCoordinateInput } from '../../resources/js/components/location-address-picker.js';

test('parses DMS coordinates copied from Google Maps', () => {
    const point = parseCoordinateInput(`5°12'47.4"S 119°33'28.5"E`);

    assert.equal(point.latitude, '-5.2131667');
    assert.equal(point.longitude, '119.5579167');
});

test('accepts decimal latitude and longitude separated by a comma', () => {
    const point = parseCoordinateInput('-5.2130806, 119.55769');

    assert.equal(point.latitude, '-5.2130806');
    assert.equal(point.longitude, '119.5576900');
});

test('rejects coordinates outside WGS84 latitude and longitude bounds', () => {
    assert.throws(() => parseCoordinateInput('95, 200'), /Latitude harus berada/);
    assert.throws(() => parseCoordinateInput('-5, 200'), /Longitude harus berada/);
});

test('rejects an empty coordinate value', () => {
    assert.throws(() => parseCoordinateInput(''), /Masukkan koordinat/);
});
