import assert from 'node:assert/strict';
import test from 'node:test';

import {
    createDatePicker,
    formatDateOnly,
    formatDateTimeLocal,
    parseDateOnly,
    parseDateTimeLocal,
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

function createInteractiveDomHarness(config = {}, { dialogHost = null, nowDate = '2026-11-15' } = {}) {
    let options;
    let setDateCalls = 0;
    let jumpToDateCalls = [];
    const input = createInput();
    input.closest = (selector) => (selector === 'dialog' ? dialogHost : null);

    const start = createInput(config.startValue ?? '');
    const end = createInput(config.endValue ?? '');
    const appendedChildren = [];
    const calendarListeners = new Map();

    const makeElement = (tagName) => {
        const listeners = new Map();
        const attrs = {};
        const classes = new Set();
        const children = [];

        const element = {
            tagName: tagName.toUpperCase(),
            type: '',
            className: '',
            textContent: '',
            disabled: false,
            children,
            attributes: attrs,
            classList: {
                add: (...names) => names.forEach((n) => classes.add(n)),
                contains: (n) => classes.has(n) || element.className.split(/\s+/).includes(n),
            },
            setAttribute(name, value) { attrs[name] = value; },
            getAttribute(name) { return attrs[name]; },
            appendChild(child) { children.push(child); return child; },
            addEventListener(name, cb) { listeners.set(name, cb); },
            click() { listeners.get('click')?.({ preventDefault() {} }); },
        };

        return element;
    };

    const dayCells = ['2026-11-14', '2026-11-15', '2026-11-16', '2026-11-22'].map((ymd) => {
        let focusCalls = 0;
        let clickCalls = 0;
        const attrs = {};
        const classes = new Set(['flatpickr-day']);
        if (ymd === '2026-11-15') classes.add('today');
        if (ymd === config.startValue) classes.add('selected');

        return {
            dateObj: dateFromYmd(ymd),
            attributes: attrs,
            get focusCalls() { return focusCalls; },
            get clickCalls() { return clickCalls; },
            classList: {
                contains: (name) => classes.has(name),
                add: (name) => classes.add(name),
            },
            setAttribute(name, val) { attrs[name] = val; },
            getAttribute(name) { return attrs[name]; },
            focus() { focusCalls += 1; },
            click() { clickCalls += 1; },
            closest(selector) { return selector === '.flatpickr-day' ? this : null; },
        };
    });

    const prevArrow = makeElement('span');
    prevArrow.classList.add('flatpickr-prev-month');
    const nextArrow = makeElement('span');
    nextArrow.classList.add('flatpickr-next-month');

    const calendar = {
        attributes: {},
        currentYear: 2026,
        currentMonth: 10,
        ownerDocument: { createElement: makeElement },
        classList: {
            values: [],
            add(value) { this.values.push(value); },
        },
        setAttribute(name, value) { this.attributes[name] = value; },
        contains(target) { return target === calendar || dayCells.includes(target); },
        addEventListener(name, cb) { calendarListeners.set(name, cb); },
        removeEventListener(name, cb) {
            if (calendarListeners.get(name) === cb) calendarListeners.delete(name);
        },
        dispatchKeydown(event) { calendarListeners.get('keydown')?.(event); },
        appendChild(child) { appendedChildren.push(child); return child; },
        querySelector(selector) {
            if (selector === '.flatpickr-prev-month') return prevArrow;
            if (selector === '.flatpickr-next-month') return nextArrow;
            if (selector === '.sanmal-date-picker__footer') {
                return appendedChildren.find((c) => c.className === 'sanmal-date-picker__footer') ?? null;
            }
            if (selector === '.flatpickr-day[tabindex="0"]') {
                return dayCells.find((d) => d.attributes.tabindex === '0') ?? null;
            }
            if (selector.includes('.selected')) {
                return dayCells.find((d) => d.classList.contains('selected')) ?? null;
            }
            if (selector.includes('.startRange')) {
                return dayCells.find((d) => d.classList.contains('startRange')) ?? null;
            }
            if (selector.includes('.today')) {
                return dayCells.find((d) => d.classList.contains('today')) ?? null;
            }
            return dayCells[0] ?? null;
        },
        querySelectorAll(selector) {
            if (selector === '.flatpickr-day') return dayCells;
            if (selector.includes('.sanmal-date-picker__footer')) {
                const footer = appendedChildren.find((c) => c.className === 'sanmal-date-picker__footer');
                const footerBtns = (footer?.children ?? []).filter((btn) => !btn.disabled);
                const activeDay = dayCells.find((d) => d.attributes.tabindex === '0');
                return [prevArrow, nextArrow, ...(activeDay ? [activeDay] : []), ...footerBtns].map((el) => ({
                    ...el,
                    focus: el.focus ?? (() => {}),
                    offsetParent: {},
                }));
            }
            return [];
        },
    };

    const instance = {
        selectedDates: [],
        currentYear: 2026,
        currentMonth: 10,
        calendarContainer: calendar,
        input,
        setDate(values, triggerChange = false) {
            setDateCalls += 1;
            const dates = Array.isArray(values) ? values : [values];
            this.selectedDates = dates.filter(Boolean).map((date) => (
                typeof date === 'string' ? dateFromYmd(date) : date
            ));

            if (triggerChange) {
                options.onChange?.(this.selectedDates, '', this);
            }
        },
        jumpToDate(date) {
            const parsed = typeof date === 'string' ? dateFromYmd(date) : date;
            this.currentYear = parsed.getFullYear();
            this.currentMonth = parsed.getMonth();
            jumpToDateCalls.push(ymdFromDate(parsed));
        },
        formatDate: (date, format) => format === 'Y-m-d' ? ymdFromDate(date) : '',
        clear() {
            this.selectedDates = [];
            options.onChange?.([], '', this);
        },
        open() { options.onOpen?.([], '', this); },
        close() { options.onClose?.([], '', this); },
        destroy() {},
    };

    const flatpickrFactory = (_element, nextOptions) => {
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
        now: () => dateFromYmd(nowDate),
    });
    component.$refs = { input, start, end };

    return {
        component,
        input,
        start,
        end,
        calendar,
        dayCells,
        instance,
        get options() { return options; },
        get setDateCalls() { return setDateCalls; },
        get jumpToDateCalls() { return jumpToDateCalls; },
        get footer() {
            return appendedChildren.find((c) => c.className === 'sanmal-date-picker__footer') ?? null;
        },
    };
}

test('compact mode uses short month format and sets full readable range title', () => {
    const harness = createInteractiveDomHarness({
        mode: 'range',
        compact: true,
        startValue: '2026-11-10',
        endValue: '2026-11-15',
    });

    harness.component.init();

    assert.equal(harness.options.dateFormat, 'j M Y');
    assert.equal(harness.options.rangeSeparator, ' – ');
    assert.equal(harness.input.attributes.title, '10 November 2026 sampai 15 November 2026');
});

test('mounts Flatpickr inside an ancestor dialog element when used in a modal', () => {
    const dialogHost = { tagName: 'DIALOG' };
    const harness = createInteractiveDomHarness({ mode: 'single' }, { dialogHost });

    harness.component.init();

    assert.equal(harness.options.appendTo, dialogHost);
});

test('ArrowDown opens calendar from input and focuses initial day cell', () => {
    const harness = createInteractiveDomHarness({ mode: 'single' });
    harness.component.init();

    let prevented = false;
    harness.input.dispatch('keydown', {
        key: 'ArrowDown',
        preventDefault() { prevented = true; },
    });

    assert.equal(prevented, true);
    assert.equal(harness.component.isOpen, true);
    assert.equal(harness.dayCells[1].attributes.tabindex, '0');
    assert.equal(harness.dayCells[1].focusCalls, 1);
});

test('calendar footer Today button selects today in single mode and disables when out of bounds', () => {
    const inBounds = createInteractiveDomHarness({
        mode: 'single',
        minDate: '2026-11-01',
        maxDate: '2026-11-30',
    }, { nowDate: '2026-11-15' });
    inBounds.component.init();

    const todayBtn = inBounds.footer.children.find((btn) => btn.className.includes('is-today'));
    assert.equal(todayBtn.disabled, false);
    todayBtn.click();

    assert.equal(inBounds.start.value, '2026-11-15');
    assert.equal(inBounds.component.isOpen, false);

    const outOfBounds = createInteractiveDomHarness({
        mode: 'single',
        minDate: '2026-12-01',
    }, { nowDate: '2026-11-15' });
    outOfBounds.component.init();

    const disabledTodayBtn = outOfBounds.footer.children.find((btn) => btn.className.includes('is-today'));
    assert.equal(disabledTodayBtn.disabled, true);
    assert.equal(disabledTodayBtn.attributes['aria-disabled'], 'true');
});

test('calendar footer Today jumps to today in range mode and Clear resets selection', () => {
    const harness = createInteractiveDomHarness({
        mode: 'range',
        startValue: '2026-11-10',
        endValue: '2026-11-12',
    }, { nowDate: '2026-11-15' });
    harness.component.init();
    harness.instance.open();

    const todayBtn = harness.footer.children.find((btn) => btn.className.includes('is-today'));
    todayBtn.click();
    assert.deepEqual(harness.jumpToDateCalls, ['2026-11-15']);

    const clearBtn = harness.footer.children.find((btn) => btn.className.includes('is-clear'));
    assert.equal(clearBtn.disabled, false);
    clearBtn.click();

    assert.equal(harness.start.value, '');
    assert.equal(harness.end.value, '');
    assert.equal(clearBtn.disabled, true);
});

test('calendar keyboard navigation moves across days and activates focused day on Enter', () => {
    const harness = createInteractiveDomHarness({ mode: 'single' });
    harness.component.init();
    harness.instance.open();

    harness.calendar.dispatchKeydown({
        key: 'ArrowRight',
        target: harness.dayCells[1],
        preventDefault() {},
    });
    assert.equal(harness.dayCells[2].focusCalls, 1);

    harness.calendar.dispatchKeydown({
        key: 'ArrowDown',
        target: harness.dayCells[1],
        preventDefault() {},
    });
    assert.equal(harness.dayCells[3].focusCalls, 1);

    harness.calendar.dispatchKeydown({
        key: 'Enter',
        target: harness.dayCells[2],
        preventDefault() {},
    });
    assert.equal(harness.dayCells[2].clickCalls, 1);
});

test('skips redundant Livewire watcher sync when value already matches selected dates', () => {
    const watchers = {};
    const harness = createInteractiveDomHarness({
        mode: 'single',
        startValue: '2026-11-15',
        startModel: 'date',
    });

    harness.component.init();
    harness.component.bindLivewire({
        $watch(name, cb) {
            watchers[name] = cb;
            return () => {};
        },
    });

    const callsBefore = harness.setDateCalls;
    watchers.date('2026-11-15');
    assert.equal(harness.setDateCalls, callsBefore);

    watchers.date('2026-11-16');
    assert.equal(harness.setDateCalls, callsBefore + 1);
});

test('clears client aria-invalid once a complete valid selection replaces a server-invalid initial value', () => {
    const harness = createInteractiveDomHarness({
        mode: 'single',
        serverInvalid: true,
    });
    harness.input.setAttribute('aria-invalid', 'true');
    harness.input.setAttribute('data-invalid', '');

    harness.component.init();
    harness.options.onChange([dateFromYmd('2026-11-15')], '', harness.instance);

    assert.equal('aria-invalid' in harness.input.attributes, false);
    assert.equal('data-invalid' in harness.input.attributes, false);
});

test('datetime mode configures 24-hour Flatpickr and serializes YYYY-MM-DDTHH:MM values', () => {
    const parsed = parseDateTimeLocal('2026-12-05T19:45');
    assert.equal(formatDateTimeLocal(parsed), '2026-12-05T19:45');
    assert.throws(() => parseDateTimeLocal('2026-12-05T25:00'), RangeError);

    const harness = createInteractiveDomHarness({
        mode: 'datetime',
        startValue: '2026-12-05T17:30',
    });

    harness.component.init();

    assert.equal(harness.options.mode, 'single');
    assert.equal(harness.options.enableTime, true);
    assert.equal(harness.options.time_24hr, true);
    assert.equal(harness.options.dateFormat, 'j F Y, H:i');

    const nextDate = parseDateTimeLocal('2026-12-06T21:15');
    harness.options.onChange([nextDate], '', harness.instance);

    assert.equal(harness.start.value, '2026-12-06T21:15');
    assert.equal(harness.component.startValue, '2026-12-06T21:15');
});
