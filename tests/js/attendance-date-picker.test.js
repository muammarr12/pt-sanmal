import assert from 'node:assert/strict';
import test from 'node:test';
import { Indonesian } from 'flatpickr/dist/l10n/id.js';

import {
    createAttendanceDatePicker,
    getWeekDates,
} from '../../resources/js/components/attendance-date-picker.js';

function dateFromYmd(value) {
    const [year, month, day] = value.split('-').map(Number);

    return new Date(Date.UTC(year, month - 1, day));
}

function ymdFromDate(date) {
    return [
        date.getUTCFullYear(),
        String(date.getUTCMonth() + 1).padStart(2, '0'),
        String(date.getUTCDate()).padStart(2, '0'),
    ].join('-');
}

function createHarness(config = {}) {
    let options;
    let factoryCalls = 0;
    let destroyCalls = 0;
    let openCalls = 0;
    let closeCalls = 0;
    let redrawCalls = 0;
    let triggerFocusCalls = 0;
    const triggerAttributes = {};
    const triggerListeners = {};
    const monthLabelElement = { textContent: '' };
    const trigger = {
        focus() { triggerFocusCalls += 1; },
        querySelector(selector) {
            assert.equal(selector, '[data-month-label]');

            return monthLabelElement;
        },
        setAttribute(name, value) { triggerAttributes[name] = value; },
        removeAttribute(name) { delete triggerAttributes[name]; },
        addEventListener(name, callback) { triggerListeners[name] = callback; },
        removeEventListener(name, callback) {
            if (triggerListeners[name] === callback) delete triggerListeners[name];
        },
    };

    const instance = {
        selectedDates: [],
        currentYear: 2026,
        currentMonth: 10,
        setDate(value, triggerChange) {
            const date = typeof value === 'string' ? dateFromYmd(value) : value;
            this.selectedDates = [date];

            if (triggerChange) {
                options.onChange([date], ymdFromDate(date), this);
            }
        },
        formatDate: ymdFromDate,
        set(option, value) {
            options[option] = value;
        },
        jumpToDate(value, triggerChange) {
            const date = dateFromYmd(value);
            const monthChanged = this.currentYear !== date.getUTCFullYear()
                || this.currentMonth !== date.getUTCMonth();

            this.currentYear = date.getUTCFullYear();
            this.currentMonth = date.getUTCMonth();

            if (triggerChange && monthChanged) {
                options.onMonthChange?.([date], ymdFromDate(date), this);
            }
        },
        open() {
            openCalls += 1;
            options.onOpen?.([], '', this);
        },
        close() {
            closeCalls += 1;
            options.onClose?.([], '', this);
        },
        redraw() {
            redrawCalls += 1;
        },
        destroy() {
            destroyCalls += 1;
        },
    };

    const flatpickrFactory = (_element, nextOptions) => {
        factoryCalls += 1;
        options = nextOptions;
        instance.selectedDates = [dateFromYmd(nextOptions.defaultDate)];
        instance.currentYear = instance.selectedDates[0].getUTCFullYear();
        instance.currentMonth = instance.selectedDates[0].getUTCMonth();

        return instance;
    };

    const component = createAttendanceDatePicker(config, {
        flatpickrFactory,
        locale: Indonesian,
    });

    component.$refs = {
        input: {
            parentElement: {
                querySelector(selector) {
                    assert.equal(selector, '.attendance-date-picker__trigger');

                    return trigger;
                },
            },
        },
    };

    return {
        component,
        instance,
        trigger,
        triggerAttributes,
        triggerListeners,
        get monthLabelText() {
            return monthLabelElement.textContent;
        },
        get options() {
            return options;
        },
        get factoryCalls() {
            return factoryCalls;
        },
        get destroyCalls() {
            return destroyCalls;
        },
        get openCalls() {
            return openCalls;
        },
        get closeCalls() {
            return closeCalls;
        },
        get redrawCalls() {
            return redrawCalls;
        },
        get triggerFocusCalls() {
            return triggerFocusCalls;
        },
    };
}

function createDayElement(date) {
    const attributes = {};
    const markers = [];

    return {
        dateObj: dateFromYmd(date),
        ownerDocument: {
            createElement() {
                return {
                    classList: {
                        values: [],
                        add(...values) {
                            this.values.push(...values);
                        },
                    },
                    attributes: {},
                    setAttribute(name, value) {
                        this.attributes[name] = value;
                    },
                };
            },
        },
        classList: {
            values: [],
            add(...values) { this.values.push(...values); },
            remove(value) { this.values = this.values.filter((item) => item !== value); },
        },
        setAttribute(name, value) {
            attributes[name] = value;
        },
        getAttribute(name) {
            return attributes[name] ?? null;
        },
        appendChild(marker) {
            markers.push(marker);
        },
        get attributes() {
            return attributes;
        },
        get markers() {
            return markers;
        },
    };
}

test('creates one Indonesian single-date Flatpickr instance with Monday-first locale', () => {
    const harness = createHarness({ selectedDate: '2026-11-10' });

    harness.component.init();

    assert.equal(harness.factoryCalls, 1);
    assert.equal(harness.options.mode, 'single');
    assert.equal(harness.options.dateFormat, 'Y-m-d');
    assert.equal(harness.options.defaultDate, '2026-11-10');
    assert.equal(harness.options.disableMobile, true);
    assert.equal(harness.options.locale.firstDayOfWeek, 1);
    assert.equal(harness.options.locale.months.longhand[0], 'Januari');
    assert.equal(harness.options.locale.weekdays.longhand[1], 'Senin');
});

test('does not initialize a second instance when Alpine init is repeated', () => {
    const harness = createHarness({ selectedDate: '2026-11-10' });

    harness.component.init();
    harness.component.init();

    assert.equal(harness.factoryCalls, 1);
});

test('derives a Monday-to-Sunday week using date-only arithmetic', () => {
    assert.deepEqual(getWeekDates('2026-11-10'), [
        '2026-11-09',
        '2026-11-10',
        '2026-11-11',
        '2026-11-12',
        '2026-11-13',
        '2026-11-14',
        '2026-11-15',
    ]);
});

test('rejects malformed and impossible date-only values', () => {
    assert.throws(() => getWeekDates('2026-2-03'), /YYYY-MM-DD/);
    assert.throws(() => getWeekDates('2026-02-30'), /valid calendar date/);
});

test('selecting a date updates Flatpickr and invokes the Livewire callback once', () => {
    const selected = [];
    const harness = createHarness({
        selectedDate: '2026-11-10',
        onSelect: (date) => selected.push(date),
    });

    harness.component.init();
    harness.component.selectDate('2026-11-12');

    assert.deepEqual(selected, ['2026-11-12']);
    assert.equal(ymdFromDate(harness.instance.selectedDates[0]), '2026-11-12');
});

test('week navigation selects the Monday of the adjacent week', () => {
    const selected = [];
    const harness = createHarness({
        selectedDate: '2026-11-11',
        onSelect: (date) => selected.push(date),
    });

    harness.component.init();
    harness.component.shiftWeek(1);

    assert.equal(ymdFromDate(harness.instance.selectedDates[0]), '2026-11-16');
    assert.deepEqual(selected, ['2026-11-16']);
});

test('external selected-date synchronization does not dispatch a selection callback', () => {
    const selected = [];
    const harness = createHarness({
        selectedDate: '2026-11-10',
        onSelect: (date) => selected.push(date),
    });

    harness.component.init();
    harness.component.syncSelectedDate('2026-12-02');

    assert.equal(ymdFromDate(harness.instance.selectedDates[0]), '2026-12-02');
    assert.deepEqual(selected, []);
});

test('week presentation is always derived from the Flatpickr selected date', () => {
    const harness = createHarness({ selectedDate: '2026-11-10' });

    harness.component.init();
    harness.component.selectDate('2026-11-18');

    assert.deepEqual(harness.component.weekDates, [
        '2026-11-16',
        '2026-11-17',
        '2026-11-18',
        '2026-11-19',
        '2026-11-20',
        '2026-11-21',
        '2026-11-22',
    ]);
});

test('indicator synchronization redraws the existing instance without reinitializing it', () => {
    const harness = createHarness({ selectedDate: '2026-11-10' });

    harness.component.init();
    harness.component.syncIndicators({ '2026-11-10': 'present' });

    assert.equal(harness.redrawCalls, 1);
    assert.equal(harness.factoryCalls, 1);
});

test('day markers render every supported attendance indicator and omit null and unknown states', () => {
    const harness = createHarness({
        selectedDate: '2026-11-10',
        indicators: {
            '2026-11-01': 'present',
            '2026-11-02': 'review',
            '2026-11-03': 'none',
            '2026-11-04': 'permission',
            '2026-11-05': 'leave',
            '2026-11-06': 'sick',
            '2026-11-07': 'overtime',
            '2026-11-08': null,
            '2026-11-09': 'unexpected',
        },
    });

    harness.component.init();

    const expected = [
        ['2026-11-01', 'present', 'Hadir'],
        ['2026-11-02', 'review', 'Perlu ditinjau'],
        ['2026-11-03', 'none', 'Tidak ada catatan absensi'],
        ['2026-11-04', 'permission', 'Izin'],
        ['2026-11-05', 'leave', 'Cuti'],
        ['2026-11-06', 'sick', 'Sakit'],
        ['2026-11-07', 'overtime', 'Lembur terjadwal'],
    ];

    for (const [date, status, label] of expected) {
        const day = createDayElement(date);
        harness.options.onDayCreate(null, null, harness.instance, day);

        assert.equal(day.markers.length, 1);
        assert.equal(day.markers[0].attributes['data-status'], status);
        assert.equal(day.attributes['aria-label'], `${date}, ${label}`);
    }

    for (const date of ['2026-11-08', '2026-11-09']) {
        const day = createDayElement(date);
        harness.options.onDayCreate(null, null, harness.instance, day);

        assert.equal(day.markers.length, 0);
    }
});
test('open, close, and destroy delegate to the same Flatpickr instance', () => {
    const harness = createHarness({ selectedDate: '2026-11-10' });

    harness.component.init();
    harness.component.open();
    harness.component.close();
    harness.component.destroy();

    assert.equal(harness.openCalls, 1);
    assert.equal(harness.closeCalls, 1);
    assert.equal(harness.component.isOpen, false);
    assert.equal(harness.destroyCalls, 1);
});


test('uses the combined month trigger as the Flatpickr positioning element without a generated alt input', () => {
    const harness = createHarness({ selectedDate: '2026-11-10' });

    harness.component.init();

    assert.equal(harness.options.altInput, false);
    assert.equal(harness.options.positionElement, harness.trigger);
});


test('formats the selected month trigger in Indonesian without changing the date-only value', () => {
    const harness = createHarness({ selectedDate: '2026-11-10' });

    harness.component.init();

    assert.equal(harness.component.monthLabel, 'November 2026');
    assert.equal(harness.component.selectedDate, '2026-11-10');
});

test('updates the visible and accessible month trigger when Livewire synchronizes the selected date', () => {
    const harness = createHarness({ selectedDate: '2026-11-10' });

    harness.component.init();
    harness.component.syncSelectedDate('2026-03-10');

    assert.equal(harness.monthLabelText, 'Maret 2026');
    assert.equal(harness.triggerAttributes['aria-label'], 'Buka kalender bulan Maret 2026');
});

test('loads the initially visible month and redraws after the response', async () => {
    const requestedMonths = [];
    const harness = createHarness({
        selectedDate: '2026-11-10',
        onMonthChange: async (month) => {
            requestedMonths.push(month);

            return { '2026-11-10': 'present' };
        },
    });

    harness.component.init();
    await harness.options.onReady([], '', harness.instance);

    assert.deepEqual(requestedMonths, ['2026-11']);
    assert.deepEqual(harness.component.indicators, { '2026-11-10': 'present' });
    assert.equal(harness.redrawCalls, 1);
});

test('ignores an older month indicator response after a newer month has loaded', async () => {
    const pending = {};
    const harness = createHarness({
        selectedDate: '2026-11-10',
        onMonthChange: (month) => new Promise((resolve) => {
            pending[month] = resolve;
        }),
    });

    harness.component.init();
    const november = harness.component.loadMonthIndicators('2026-11');
    const december = harness.component.loadMonthIndicators('2026-12');

    pending['2026-12']({ '2026-12-01': 'present' });
    await december;
    pending['2026-11']({ '2026-11-10': 'review' });
    await november;

    assert.deepEqual(harness.component.indicators, { '2026-12-01': 'present' });
    assert.equal(harness.component.indicatorLoadError, false);
});

test('clears stale markers and exposes an error when the latest month request fails', async () => {
    const harness = createHarness({
        selectedDate: '2026-11-10',
        indicators: { '2026-11-10': 'present' },
        onMonthChange: async () => {
            throw new Error('Network unavailable');
        },
    });

    harness.component.init();
    await harness.component.loadMonthIndicators('2026-12');

    assert.deepEqual(harness.component.indicators, {});
    assert.equal(harness.component.indicatorLoadError, true);
    assert.equal(ymdFromDate(harness.instance.selectedDates[0]), '2026-11-10');
});

test('weekly presentation exposes supported indicators and accessible labels', () => {
    const harness = createHarness({
        selectedDate: '2026-11-10',
        indicators: {
            '2026-11-10': 'review',
            '2026-11-11': 'permission',
            '2026-11-12': 'leave',
            '2026-11-13': 'sick',
            '2026-11-14': 'overtime',
            '2026-11-15': 'unknown',
        },
    });

    harness.component.init();

    const expected = [
        ['2026-11-10', 'review', 'Perlu ditinjau'],
        ['2026-11-11', 'permission', 'Izin'],
        ['2026-11-12', 'leave', 'Cuti'],
        ['2026-11-13', 'sick', 'Sakit'],
        ['2026-11-14', 'overtime', 'Lembur terjadwal'],
    ];

    for (const [date, indicator, statusLabel] of expected) {
        const day = harness.component.weekDays.find((item) => item.date === date);

        assert.equal(day.indicator, indicator);
        assert.equal(day.statusLabel, statusLabel);
    }

    const unknownDay = harness.component.weekDays.find((day) => day.date === '2026-11-15');

    assert.equal(unknownDay.indicator, null);
    assert.equal(unknownDay.statusLabel, '');
});
test('deduplicates repeated requests for the same visible month', async () => {
    let requestCount = 0;
    const harness = createHarness({
        selectedDate: '2026-11-10',
        onMonthChange: async () => {
            requestCount += 1;

            return { '2026-11-10': 'present' };
        },
    });

    harness.component.init();
    await Promise.all([
        harness.component.loadMonthIndicators('2026-11'),
        harness.component.loadMonthIndicators('2026-11'),
    ]);
    await harness.component.loadMonthIndicators('2026-11');

    assert.equal(requestCount, 1);
});


test('returning to a loaded month invalidates an in-flight request for another month', async () => {
    let resolveDecember;
    const harness = createHarness({
        selectedDate: '2026-11-10',
        onMonthChange: (month) => {
            if (month === '2026-11') {
                return Promise.resolve({ '2026-11-10': 'present' });
            }

            return new Promise((resolve) => {
                resolveDecember = resolve;
            });
        },
    });

    harness.component.init();
    await harness.component.loadMonthIndicators('2026-11');
    const december = harness.component.loadMonthIndicators('2026-12');

    await harness.component.loadMonthIndicators('2026-11');
    resolveDecember({ '2026-12-01': 'review' });
    await december;

    assert.deepEqual(harness.component.indicators, { '2026-11-10': 'present' });
    assert.equal(harness.component.loadedMonthKey, '2026-11');
    assert.equal(harness.component.loadingIndicators, false);
});


test('exposes the native month button as an accessible dialog trigger and restores focus', () => {
    const harness = createHarness({ selectedDate: '2026-11-10' });

    harness.component.init();

    assert.equal(harness.triggerAttributes['aria-label'], 'Buka kalender bulan November 2026');
    assert.equal(harness.triggerAttributes.role, undefined);
    assert.equal(harness.triggerAttributes.tabindex, undefined);
    assert.equal(harness.triggerAttributes['aria-haspopup'], 'dialog');
    assert.equal(harness.triggerAttributes['aria-expanded'], 'false');
    assert.equal(harness.triggerAttributes['aria-controls'], 'employee-attendance-flatpickr-calendar');

    harness.component.open();

    assert.equal(harness.openCalls, 1);
    assert.equal(harness.component.isOpen, true);
    assert.equal(harness.triggerAttributes['aria-expanded'], 'true');

    harness.component.close();

    assert.equal(harness.component.isOpen, false);
    assert.equal(harness.triggerAttributes['aria-expanded'], 'false');
    assert.equal(harness.triggerFocusCalls, 1);
});
test('binds Livewire date, today, and attendance-recorded updates with cleanup', async () => {
    let requestCount = 0;
    let cleanupCount = 0;
    let bindingCount = 0;
    const watchers = {};
    const events = {};
    const harness = createHarness({
        selectedDate: '2026-11-10',
        todayDate: '2026-11-10',
        onMonthChange: async () => {
            requestCount += 1;

            return { '2026-11-10': 'present' };
        },
    });

    harness.component.init();
    const wire = {
        $watch(name, callback) {
            bindingCount += 1;
            watchers[name] = callback;

            return () => {
                cleanupCount += 1;
            };
        },
        $on(name, callback) {
            bindingCount += 1;
            events[name] = callback;

            return () => {
                cleanupCount += 1;
            };
        },
    };
    harness.component.bindLivewire(wire);
    harness.component.bindLivewire(wire);

    assert.equal(bindingCount, 3);
    watchers.selectedDate('2026-12-31');
    assert.equal(harness.component.selectedDate, '2026-12-31');
    assert.equal(requestCount, 1, 'changing the selected month loads its indicators');

    watchers.todayDate('2026-12-31');
    assert.equal(
        harness.component.weekDays.find((day) => day.date === '2026-12-31').today,
        true,
    );

    await events['attendance-recorded']();
    assert.equal(requestCount, 2, 'attendance-recorded forces a fresh request for the visible month');

    harness.component.destroy();
    assert.equal(cleanupCount, 3);
});

test('forces a fresh indicator request after an attendance mutation in the same month', async () => {
    let requestCount = 0;
    const harness = createHarness({
        selectedDate: '2026-11-10',
        onMonthChange: async () => {
            requestCount += 1;

            return { '2026-11-10': requestCount === 1 ? 'none' : 'present' };
        },
    });

    harness.component.init();
    await harness.component.loadMonthIndicators('2026-11');
    await harness.component.refreshVisibleMonthIndicators();

    assert.equal(requestCount, 2);
    assert.deepEqual(harness.component.indicators, { '2026-11-10': 'present' });
});


test('marks today using the server-provided WITA date rather than browser-local today', () => {
    const harness = createHarness({
        selectedDate: '2026-11-10',
        todayDate: '2026-11-11',
    });
    const todayElement = createDayElement('2026-11-11');
    const otherElement = createDayElement('2026-11-12');

    harness.component.init();
    harness.options.onDayCreate([], '', harness.instance, todayElement);
    harness.options.onDayCreate([], '', harness.instance, otherElement);

    assert.ok(todayElement.classList.values.includes('today'));
    assert.equal(otherElement.classList.values.includes('today'), false);
});


test('can close for the hidden fallback branch without stealing focus from its switch', () => {
    const harness = createHarness({ selectedDate: '2026-11-10' });

    harness.component.init();
    harness.component.open();
    harness.component.close(false);

    assert.equal(harness.component.isOpen, false);
    assert.equal(harness.triggerFocusCalls, 0);

    harness.component.open();
    harness.component.close();

    assert.equal(harness.triggerFocusCalls, 1);
});


test('omits inherited object keys as unknown monthly indicator states', () => {
    const harness = createHarness({
        selectedDate: '2026-11-10',
        indicators: {
            '2026-11-06': 'toString',
            '2026-11-07': 'constructor',
        },
    });

    harness.component.init();

    for (const date of ['2026-11-06', '2026-11-07']) {
        const day = createDayElement(date);
        harness.options.onDayCreate(null, null, harness.instance, day);

        assert.equal(day.markers.length, 0);
    }
});



test('does not constrain Flatpickr to today because future requests must remain inspectable', () => {
    const harness = createHarness({
        selectedDate: '2026-11-10',
        todayDate: '2026-11-18',
    });

    harness.component.init();

    assert.equal(harness.options.maxDate, undefined);

    let updateToday;
    harness.component.bindLivewire({
        $watch(name, callback) {
            if (name === 'todayDate') updateToday = callback;
            return () => {};
        },
    });
    updateToday('2026-11-19');

    assert.equal(harness.options.maxDate, undefined);
});

test('syncing a selected date also jumps the visible calendar month without dispatching selection', async () => {
    const requestedMonths = [];
    const selected = [];
    const harness = createHarness({
        selectedDate: '2026-11-10',
        onSelect: (date) => selected.push(date),
        onMonthChange: async (month) => {
            requestedMonths.push(month);
            return { '2026-12-02': 'review' };
        },
    });

    harness.component.init();
    await harness.component.syncSelectedDate('2026-12-02');

    assert.equal(harness.instance.currentMonth, 11);
    assert.equal(harness.instance.currentYear, 2026);
    assert.deepEqual(requestedMonths, ['2026-12']);
    assert.deepEqual(selected, []);
});

test('week navigation can move forward and backward without a today boundary', () => {
    const selected = [];
    const harness = createHarness({
        selectedDate: '2026-11-17',
        todayDate: '2026-11-18',
        onSelect: (date) => selected.push(date),
    });

    harness.component.init();

    assert.equal(harness.component.canShiftWeek(1), true);
    harness.component.shiftWeek(1);
    assert.equal(ymdFromDate(harness.instance.selectedDates[0]), '2026-11-23');
    assert.deepEqual(selected, ['2026-11-23']);

    assert.equal(harness.component.canShiftWeek(-1), true);
    harness.component.shiftWeek(-1);
    assert.equal(ymdFromDate(harness.instance.selectedDates[0]), '2026-11-16');
    assert.deepEqual(selected, ['2026-11-23', '2026-11-16']);
});

test('selecting today moves both the selected date and the visible month', () => {
    const harness = createHarness({
        selectedDate: '2026-10-12',
        todayDate: '2026-11-18',
    });

    harness.component.init();
    harness.component.selectDate(harness.component.todayDate);

    assert.equal(ymdFromDate(harness.instance.selectedDates[0]), '2026-11-18');
    assert.equal(harness.instance.currentMonth, 10);
    assert.equal(harness.instance.currentYear, 2026);
});

test('weekly future dates remain selectable for inspecting scheduled requests', () => {
    const selected = [];
    const harness = createHarness({
        selectedDate: '2026-11-18',
        todayDate: '2026-11-18',
        onSelect: (date) => selected.push(date),
    });

    harness.component.init();
    const futureDay = harness.component.weekDays.find((day) => day.date === '2026-11-19');
    const today = harness.component.weekDays.find((day) => day.date === '2026-11-18');

    assert.equal(futureDay.disabled, false);
    assert.equal(today.disabled, false);

    harness.component.selectDate('2026-11-19');
    assert.deepEqual(selected, ['2026-11-19']);
});

test('reloads month indicators when Livewire synchronizes selection into another month', async () => {
    const requestedMonths = [];
    const selected = [];
    const harness = createHarness({
        selectedDate: '2026-11-10',
        onSelect: (date) => selected.push(date),
        onMonthChange: async (month) => {
            requestedMonths.push(month);

            return { '2026-12-02': 'review' };
        },
    });

    harness.component.init();
    await harness.component.syncSelectedDate('2026-12-02');

    assert.deepEqual(requestedMonths, ['2026-12']);
    assert.deepEqual(harness.component.indicators, { '2026-12-02': 'review' });
    assert.equal(ymdFromDate(harness.instance.selectedDates[0]), '2026-12-02');
    assert.deepEqual(selected, []);
});
