import assert from 'node:assert/strict';
import test from 'node:test';

import {
    createDatePicker,
    formatDateOnly,
    parseDateInput,
    formatDateValue,
    parseDateOnly,
} from '../../resources/js/components/date-picker.js';

function dateFromYmd(value) {
    const [year, month, day] = value.split('-').map(Number);

    return new Date(year, month - 1, day);
}

function ymdFromDate(date) {
    return [
        date.getFullYear(),
        String(date.getMonth() + 1).padStart(2, '0'),
        String(date.getDate()).padStart(2, '0'),
    ].join('-');
}

function createInput(value = '') {
    const attributes = {};
    const events = [];
    const listeners = new Map();
    let focusCalls = 0;

    return {
        value,
        disabled: false,
        attributes,
        events,
        get focusCalls() { return focusCalls; },
        addEventListener(name, callback) {
            listeners.set(name, callback);
        },
        removeEventListener(name, callback) {
            if (listeners.get(name) === callback) listeners.delete(name);
        },
        dispatch(name, event) {
            listeners.get(name)?.(event);
        },
        setAttribute(name, nextValue) {
            attributes[name] = nextValue;
        },
        removeAttribute(name) {
            delete attributes[name];
        },
        dispatchEvent(event) {
            events.push(event);

            return true;
        },
        focus() { focusCalls += 1; },
    };
}

function createHarness(config = {}) {
    let options;
    let factoryCalls = 0;
    let destroyCalls = 0;
    let clearCalls = 0;
    const input = createInput();
    const documentListeners = new Map();
    const ownerDocument = {
        addEventListener(name, callback, capture) {
            documentListeners.set(name + ':' + capture, callback);
        },
        removeEventListener(name, callback, capture) {
            const key = name + ':' + capture;

            if (documentListeners.get(key) === callback) documentListeners.delete(key);
        },
        dispatchKeydown(event) {
            documentListeners.get('keydown:true')?.(event);
        },
    };
    input.ownerDocument = ownerDocument;
    const start = createInput(config.startValue ?? '');
    const end = createInput(config.endValue ?? '');
    const calendar = {
        attributes: {},
        classList: {
            values: [],
            add(value) {
                this.values.push(value);
            },
        },
        setAttribute(name, value) {
            this.attributes[name] = value;
        },
    };
    const instance = {
        selectedDates: [],
        calendarContainer: calendar,
        input,
        setDate(values, triggerChange = false) {
            const dates = Array.isArray(values) ? values : [values];
            this.selectedDates = dates.filter(Boolean).map((date) => (
                typeof date === 'string' ? dateFromYmd(date) : date
            ));

            if (triggerChange) {
                options.onChange?.(this.selectedDates, '', this);
            }
        },
        formatDate: (date, format) => format === 'Y-m-d' ? ymdFromDate(date) : '',
        clear() {
            clearCalls += 1;
            this.selectedDates = [];
            options.onChange?.([], '', this);
        },
        open() {
            options.onOpen?.([], '', this);
        },
        close() {
            options.onClose?.([], '', this);
        },
        destroy() {
            destroyCalls += 1;
        },
    };
    const flatpickrFactory = (element, nextOptions) => {
        factoryCalls += 1;
        assert.equal(element, input);
        options = nextOptions;
        instance.selectedDates = (Array.isArray(nextOptions.defaultDate)
            ? nextOptions.defaultDate
            : nextOptions.defaultDate ? [nextOptions.defaultDate] : []);
        nextOptions.onReady?.(instance.selectedDates, '', instance);

        return instance;
    };
    const component = createDatePicker(config, {
        flatpickrFactory,
        createInputEvent: () => ({ type: 'input', bubbles: true }),
    });

    component.$refs = { input, start, end };

    return {
        component,
        input,
        start,
        end,
        instance,
        calendar,
        dispatchDocumentKeydown: (event) => ownerDocument.dispatchKeydown(event),
        dispatchInputKeydown: (event) => input.dispatch('keydown', event),
        get documentListenerCount() { return documentListeners.size; },
        get options() { return options; },
        get factoryCalls() { return factoryCalls; },
        get destroyCalls() { return destroyCalls; },
        get clearCalls() { return clearCalls; },
    };
}

test('parses and serializes date-only values without UTC conversion', () => {
    const date = parseDateOnly('2026-11-10');

    assert.equal(formatDateOnly(date), '2026-11-10');
    assert.throws(() => parseDateOnly('2026-02-30'), /valid calendar date/);
    assert.throws(() => parseDateOnly('2026-2-03'), /YYYY-MM-DD/);
});

test('parses and serializes datetime values without UTC conversion', () => {
    const date = parseDateInput('2026-11-19T18:30', true);

    assert.equal(formatDateValue(date, true), '2026-11-19T18:30');
    assert.equal(formatDateValue(date, false), '2026-11-19');
    assert.equal(formatDateValue(parseDateInput('2026-11-19', true), true), '2026-11-19T00:00');
    assert.equal(parseDateInput('2026-02-30T10:00', true), null);
});

test('time-aware picker keeps the backend datetime format', () => {
    const harness = createHarness({
        mode: 'single',
        withTime: true,
        startValue: '2026-11-19T18:30',
    });

    harness.component.init();

    assert.equal(harness.options.enableTime, true);
    assert.equal(harness.options.time_24hr, true);
    assert.equal(harness.options.dateFormat, 'Y-m-d\\TH:i');
    assert.equal(formatDateValue(harness.options.defaultDate, true), '2026-11-19T18:30');

    harness.options.onChange([new Date(2026, 10, 19, 7, 5)], '', harness.instance);

    assert.equal(harness.start.value, '2026-11-19T07:05');
    assert.deepEqual(harness.start.events, [{ type: 'input', bubbles: true }]);
});

test('date-only pickers keep the plain date format', () => {
    const harness = createHarness({
        mode: 'single',
        withTime: false,
        startValue: '2026-11-19',
    });

    harness.component.init();

    assert.equal(harness.options.enableTime, false);
    assert.equal(harness.options.dateFormat, 'j F Y');

    harness.options.onChange([new Date(2026, 10, 19)], '', harness.instance);

    assert.equal(harness.start.value, '2026-11-19');
});

test('single-date selection returns focus when Flatpickr closes', () => {
    const harness = createHarness({ mode: 'single' });

    harness.component.init();
    harness.options.onChange([dateFromYmd('2026-11-12')], '', harness.instance);
    harness.instance.close();

    assert.equal(harness.input.focusCalls, 1);
});

test('selecting a single date updates only its named backend value', () => {
    const harness = createHarness({
        mode: 'single',
        startValue: '',
    });

    harness.component.init();
    harness.options.onChange([dateFromYmd('2026-11-12')], '', harness.instance);

    assert.equal(harness.start.value, '2026-11-12');
    assert.equal(harness.end.value, '');
    assert.deepEqual(harness.start.events, [{ type: 'input', bubbles: true }]);
    assert.equal(harness.end.events.length, 0);
});

test('initializes a single date with Indonesian locale and date-only constraints', () => {
    const harness = createHarness({
        mode: 'single',
        startValue: '2026-11-10',
        minDate: '2026-11-01',
        maxDate: '2026-11-30',
    });

    harness.component.init();

    assert.equal(harness.factoryCalls, 1);
    assert.equal(harness.options.mode, 'single');
    assert.equal(harness.options.dateFormat, 'j F Y');
    assert.equal(harness.options.allowInput, false);
    assert.equal(harness.options.disableMobile, true);
    assert.equal(harness.options.locale.firstDayOfWeek, 1);
    assert.equal(harness.options.locale.months.longhand[0], 'Januari');
    assert.equal(harness.options.rangeSeparator, ' sampai ');
    assert.equal(formatDateOnly(harness.options.defaultDate), '2026-11-10');
    assert.equal(formatDateOnly(harness.options.minDate), '2026-11-01');
    assert.equal(formatDateOnly(harness.options.maxDate), '2026-11-30');
    assert.ok(harness.calendar.classList.values.includes('sanmal-date-picker__calendar'));
    assert.equal(harness.calendar.attributes.id, 'sanmal-date-picker-calendar');
    assert.equal(harness.calendar.attributes.role, 'dialog');
    assert.equal(harness.calendar.attributes['aria-label'], 'Pilih tanggal');
});

test('initializes one visible range picker while preserving two backend values', () => {
    const harness = createHarness({
        mode: 'range',
        startValue: '2026-11-10',
        endValue: '2026-11-15',
    });

    harness.component.init();

    assert.equal(harness.factoryCalls, 1);
    assert.equal(harness.options.mode, 'range');
    assert.deepEqual(harness.options.defaultDate.map(formatDateOnly), [
        '2026-11-10',
        '2026-11-15',
    ]);
    assert.equal(harness.start.value, '2026-11-10');
    assert.equal(harness.end.value, '2026-11-15');
});

test('a partial range preserves its first endpoint until the second is selected', () => {
    const harness = createHarness({
        mode: 'range',
        startValue: '2026-11-10',
        endValue: '',
    });

    harness.component.init();

    assert.deepEqual(harness.options.defaultDate.map(formatDateOnly), ['2026-11-10']);
    assert.equal(harness.start.value, '2026-11-10');
    assert.equal(harness.end.value, '');
});

test('range selection applies both endpoints atomically on every completed range', () => {
    const calls = [];
    const harness = createHarness({
        mode: 'range',
        startValue: '2026-11-01',
        endValue: '2026-11-05',
        startModel: 'dateFrom',
        endModel: 'dateTo',
        rangeAction: 'applyDateRange',
    });
    const wire = {
        $watch() {
            return () => {};
        },
        $call(...args) {
            calls.push(args);
        },
        $set() {
            assert.fail('Range endpoints must not be synchronized as separate property updates.');
        },
        $refresh() {
            assert.fail('Range selection must use one atomic server action, not a separate refresh.');
        },
    };

    harness.component.init();
    harness.component.bindLivewire(wire);

    for (const [start, end] of [
        ['2026-11-10', '2026-11-15'],
        ['2026-11-12', '2026-11-18'],
    ]) {
        harness.instance.open();
        harness.options.onChange([dateFromYmd(start)], '', harness.instance);

        assert.equal(calls.length, start === '2026-11-10' ? 0 : 1);

        harness.options.onChange([
            dateFromYmd(start),
            dateFromYmd(end),
        ], '', harness.instance);

        assert.equal(harness.start.value, start);
        assert.equal(harness.end.value, end);
        assert.equal(calls.length, start === '2026-11-10' ? 1 : 2);
    }

    harness.component.clear();

    assert.deepEqual(calls, [
        ['applyDateRange', '2026-11-10', '2026-11-15'],
        ['applyDateRange', '2026-11-12', '2026-11-18'],
        ['applyDateRange', '', ''],
    ]);
    assert.equal(harness.start.events.length, 0);
    assert.equal(harness.end.events.length, 0);
});

test('new range selection clears the old end and updates deferred models without a request', () => {
    const harness = createHarness({
        mode: 'range',
        startValue: '2026-11-01',
        endValue: '2026-11-05',
        startModel: 'filterDateFrom',
        endModel: 'filterDateTo',
    });
    const calls = [];
    const wire = {
        $watch() {
            return () => {};
        },
        $call(...args) {
            calls.push(args);
        },
        $refresh() {
            assert.fail('Deferred date range selection must not trigger a Livewire request.');
        },
    };

    harness.component.init();
    harness.component.bindLivewire(wire);

    harness.options.onChange([dateFromYmd('2026-11-12')], '', harness.instance);

    assert.equal(harness.start.value, '2026-11-12');
    assert.equal(harness.end.value, '');
    assert.deepEqual(harness.start.events, [{ type: 'input', bubbles: true }]);
    assert.deepEqual(harness.end.events, [{ type: 'input', bubbles: true }]);
    assert.deepEqual(calls, []);

    harness.options.onChange([
        dateFromYmd('2026-11-12'),
        dateFromYmd('2026-11-18'),
    ], '', harness.instance);

    assert.equal(harness.start.value, '2026-11-12');
    assert.equal(harness.end.value, '2026-11-18');
    assert.equal(harness.start.events.length, 1);
    assert.equal(harness.end.events.length, 2);
    assert.deepEqual(calls, []);
});

test('selecting a range synchronizes both hidden fields and notifies Livewire inputs', () => {
    const harness = createHarness({ mode: 'range' });

    harness.component.init();
    harness.options.onChange([
        dateFromYmd('2026-11-10'),
        dateFromYmd('2026-11-15'),
    ], '', harness.instance);

    assert.equal(harness.start.value, '2026-11-10');
    assert.equal(harness.end.value, '2026-11-15');
    assert.deepEqual(harness.start.events, [{ type: 'input', bubbles: true }]);
    assert.deepEqual(harness.end.events, [{ type: 'input', bubbles: true }]);
});

test('selecting a start before an existing end completes an end-only range', () => {
    const harness = createHarness({
        mode: 'range',
        startValue: '',
        endValue: '2026-11-15',
    });

    harness.component.init();
    harness.options.onChange([dateFromYmd('2026-11-10')], '', harness.instance);

    assert.equal(harness.start.value, '2026-11-10');
    assert.equal(harness.end.value, '2026-11-15');
    assert.deepEqual(harness.instance.selectedDates.map(formatDateOnly), [
        '2026-11-10',
        '2026-11-15',
    ]);
    assert.equal(harness.input.focusCalls, 1);
});

test('selecting a start after an end-only value begins a new draft range', () => {
    const harness = createHarness({
        mode: 'range',
        startValue: '',
        endValue: '2026-11-15',
    });

    harness.component.init();
    harness.options.onChange([dateFromYmd('2026-11-20')], '', harness.instance);

    assert.equal(harness.start.value, '2026-11-20');
    assert.equal(harness.end.value, '');
    assert.equal(harness.component.hasEndOnlyInitialValue, false);
    assert.equal(harness.start.events.length, 1);
    assert.equal(harness.end.events.length, 1);
});

test('selecting only the first range endpoint updates draft start and clears the end', () => {
    const harness = createHarness({ mode: 'range' });

    harness.component.init();
    harness.options.onChange([dateFromYmd('2026-11-10')], '', harness.instance);

    assert.equal(harness.start.value, '2026-11-10');
    assert.equal(harness.end.value, '');
    assert.equal(harness.start.events.length, 1);
    assert.equal(harness.end.events.length, 0);
});

test('Enter and Space can open the date calendar from the focused input', () => {
    const harness = createHarness({ mode: 'single' });
    let prevented = 0;

    harness.component.init();
    for (const key of ['Enter', ' ']) {
        harness.dispatchInputKeydown({
            key,
            preventDefault() {
                prevented += 1;
            },
        });

        assert.equal(harness.component.isOpen, true);
        harness.instance.close();
    }

    assert.equal(prevented, 2);

    harness.component.destroy();
});

test('Escape closes the popup and restores focus to the date input', () => {
    const harness = createHarness({ mode: 'single' });

    harness.component.init();
    harness.instance.open();
    let prevented = 0;
    harness.dispatchDocumentKeydown({
        key: 'Escape',
        target: harness.input,
        preventDefault() {
            prevented += 1;
        },
    });

    assert.equal(harness.component.isOpen, false);
    assert.equal(prevented, 1);
    assert.equal(harness.input.focusCalls, 1);

    harness.component.destroy();
    assert.equal(harness.documentListenerCount, 0);
});

test('closing from an outside interaction does not steal focus', () => {
    const harness = createHarness({ mode: 'single' });

    harness.component.init();
    harness.instance.open();
    harness.instance.close();

    assert.equal(harness.input.focusCalls, 0);
});

test('clear resets both range endpoints and emits model updates', () => {
    const harness = createHarness({
        mode: 'range',
        startValue: '2026-11-10',
        endValue: '2026-11-15',
    });

    harness.component.init();
    harness.component.clear();

    assert.equal(harness.clearCalls, 1);
    assert.equal(harness.start.value, '');
    assert.equal(harness.end.value, '');
});

test('preserves an initial date outside configured bounds without preselecting it', () => {
    const harness = createHarness({
        mode: 'single',
        startValue: '2026-10-31',
        minDate: '2026-11-01',
    });

    harness.component.init();

    assert.equal(harness.options.defaultDate, null);
    assert.equal(harness.start.value, '2026-10-31');
    assert.equal(harness.component.hasInvalidInitialValue, true);
});

test('preserves end-only and reversed range values instead of silently reordering them', () => {
    const endOnly = createHarness({
        mode: 'range',
        startValue: '',
        endValue: '2026-11-15',
    });
    endOnly.component.init();

    assert.deepEqual(endOnly.options.defaultDate, []);
    assert.equal(endOnly.start.value, '');
    assert.equal(endOnly.end.value, '2026-11-15');
    assert.equal(endOnly.component.hasInvalidInitialValue, false);
    assert.equal(endOnly.component.hasEndOnlyInitialValue, true);
    assert.equal(endOnly.input.value, 'Sampai 15 November 2026');

    const reversed = createHarness({
        mode: 'range',
        startValue: '2026-11-20',
        endValue: '2026-11-10',
    });
    reversed.component.init();

    assert.deepEqual(reversed.options.defaultDate, []);
    assert.equal(reversed.component.hasInvalidInitialValue, true);
    assert.equal(reversed.component.hasEndOnlyInitialValue, false);
    assert.equal(reversed.start.value, '2026-11-20');
    assert.equal(reversed.end.value, '2026-11-10');
});

test('keeps malformed validation values without passing invalid dates to Flatpickr', () => {
    const harness = createHarness({
        mode: 'single',
        startValue: '2026-02-30',
    });

    harness.component.init();

    assert.equal(harness.options.defaultDate, null);
    assert.equal(harness.start.value, '2026-02-30');
    assert.equal(harness.component.hasInvalidInitialValue, true);
});

test('syncs external Livewire model changes without emitting another input event', () => {
    const watchers = {};
    let cleanupCount = 0;
    const harness = createHarness({
        mode: 'range',
        startValue: '2026-11-10',
        endValue: '2026-11-15',
        startModel: 'dateFrom',
        endModel: 'dateTo',
    });

    const wire = {
        $watch(name, callback) {
            watchers[name] = callback;

            return () => {
                cleanupCount += 1;
            };
        },
    };
    harness.component.init();
    harness.component.bindLivewire(wire);
    watchers.dateFrom('2026-11-12');
    watchers.dateTo('2026-11-18');

    assert.equal(formatDateOnly(harness.instance.selectedDates[0]), '2026-11-12');
    assert.equal(formatDateOnly(harness.instance.selectedDates[1]), '2026-11-18');
    assert.equal(harness.start.value, '2026-11-12');
    assert.equal(harness.end.value, '2026-11-18');
    assert.equal(harness.start.events.length, 0);
    assert.equal(harness.end.events.length, 0);

    harness.component.destroy();
    assert.equal(cleanupCount, 2);
});

test('clearing an end-only range removes its boundary state and hidden value', () => {
    const harness = createHarness({
        mode: 'range',
        startValue: '',
        endValue: '2026-11-15',
    });

    harness.component.init();
    harness.component.clear();

    assert.equal(harness.start.value, '');
    assert.equal(harness.end.value, '');
    assert.equal(harness.component.hasEndOnlyInitialValue, false);
});

test('clearing a selected date returns focus to the visible input', () => {
    const harness = createHarness({ mode: 'single' });

    harness.component.init();
    harness.options.onChange([dateFromYmd('2026-11-12')], '', harness.instance);
    harness.component.clear();

    assert.equal(harness.start.value, '');
    assert.equal(harness.input.focusCalls, 1);
});

test('cleans up safely when Livewire watchers do not return callbacks', () => {
    const harness = createHarness({
        mode: 'range',
        startModel: 'dateFrom',
        endModel: 'dateTo',
    });

    harness.component.init();
    harness.component.bindLivewire({
        $watch() {},
    });

    assert.doesNotThrow(() => harness.component.destroy());
});

test('does not duplicate instances and destroys the Flatpickr instance on cleanup', () => {
    const harness = createHarness({ mode: 'single', startValue: '2026-11-10' });

    harness.component.init();
    harness.component.init();

    assert.equal(harness.factoryCalls, 1);

    harness.component.destroy();
    assert.equal(harness.destroyCalls, 1);
});
