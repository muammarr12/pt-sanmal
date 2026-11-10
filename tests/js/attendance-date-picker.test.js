import assert from 'node:assert/strict';
import test from 'node:test';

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
    const trigger = {
        focus() { triggerFocusCalls += 1; },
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
        locale: { firstDayOfWeek: 0, weekdays: { shorthand: [], longhand: [] }, months: { shorthand: [], longhand: [] } },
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

test('day markers preserve present, review, and none while omitting null and unknown states', () => {
    const harness = createHarness({
        selectedDate: '2026-11-10',
        indicators: {
            '2026-11-01': 'present',
            '2026-11-02': 'review',
            '2026-11-03': 'none',
            '2026-11-04': null,
            '2026-11-05': 'unexpected',
        },
    });

    harness.component.init();

    const expected = [
        ['2026-11-01', 'present', 'Hadir'],
        ['2026-11-02', 'review', 'Perlu ditinjau'],
        ['2026-11-03', 'none', 'Tidak ada catatan absensi'],
    ];

    for (const [date, status, label] of expected) {
        const day = createDayElement(date);
        harness.options.onDayCreate(null, null, harness.instance, day);

        assert.equal(day.markers.length, 1);
        assert.equal(day.markers[0].attributes['data-status'], status);
        assert.equal(day.attributes['aria-label'], `${date}, ${label}`);
    }

    for (const date of ['2026-11-04', '2026-11-05']) {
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


test('uses the visible trigger as the Flatpickr positioning element', () => {
    const harness = createHarness({ selectedDate: '2026-11-10' });

    harness.component.init();

    assert.equal(harness.options.altInput, true);
    assert.equal(harness.options.altFormat, 'F Y');
    assert.equal(harness.options.altInputClass, 'attendance-date-picker__trigger');
    assert.equal(harness.options.positionElement, harness.trigger);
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

test('weekly presentation exposes the same indicator state and accessible labels', () => {
    const harness = createHarness({
        selectedDate: '2026-11-10',
        indicators: { '2026-11-10': 'review', '2026-11-11': 'unknown' },
    });

    harness.component.init();

    const selectedDay = harness.component.weekDays.find((day) => day.date === '2026-11-10');

    assert.equal(selectedDay.indicator, 'review');
    assert.equal(selectedDay.statusLabel, 'Perlu ditinjau');

    const unknownDay = harness.component.weekDays.find((day) => day.date === '2026-11-11');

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


test('exposes an accessible month trigger with keyboard open and focus return', () => {
    const harness = createHarness({ selectedDate: '2026-11-10' });

    harness.component.init();

    assert.equal(harness.triggerAttributes['aria-label'], 'Pilih tanggal absensi');
    assert.equal(harness.triggerAttributes.role, 'combobox');
    assert.equal(harness.triggerAttributes['aria-haspopup'], 'dialog');
    assert.equal(harness.triggerAttributes['aria-expanded'], 'false');
    assert.equal(harness.triggerAttributes['aria-controls'], 'employee-attendance-flatpickr-calendar');

    let prevented = false;
    harness.triggerListeners.keydown({
        key: ' ',
        preventDefault() {
            prevented = true;
        },
    });

    assert.equal(prevented, true);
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


test('opens the month picker with Enter from the visible keyboard trigger', () => {
    const harness = createHarness({ selectedDate: '2026-11-10' });

    harness.component.init();

    let prevented = false;
    harness.triggerListeners.keydown({
        key: 'Enter',
        preventDefault() {
            prevented = true;
        },
    });

    assert.equal(prevented, true);
    assert.equal(harness.openCalls, 1);
    assert.equal(harness.component.isOpen, true);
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



test('uses the WITA today as Flatpickr maxDate and updates the constraint reactively', () => {
    const harness = createHarness({
        selectedDate: '2026-11-10',
        todayDate: '2026-11-18',
    });

    harness.component.init();

    assert.equal(harness.options.maxDate, '2026-11-18');

    let updateToday;
    harness.component.bindLivewire({
        $watch(name, callback) {
            if (name === 'todayDate') updateToday = callback;
            return () => {};
        },
    });
    updateToday('2026-11-19');

    assert.equal(harness.options.maxDate, '2026-11-19');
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

test('week navigation cannot advance beyond the WITA current week', () => {
    const selected = [];
    const harness = createHarness({
        selectedDate: '2026-11-17',
        todayDate: '2026-11-18',
        onSelect: (date) => selected.push(date),
    });

    harness.component.init();

    assert.equal(harness.component.canShiftWeek(1), false);
    harness.component.shiftWeek(1);
    assert.equal(ymdFromDate(harness.instance.selectedDates[0]), '2026-11-17');
    assert.deepEqual(selected, []);

    assert.equal(harness.component.canShiftWeek(-1), true);
    harness.component.shiftWeek(-1);
    assert.equal(ymdFromDate(harness.instance.selectedDates[0]), '2026-11-09');
    assert.deepEqual(selected, ['2026-11-09']);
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

test('weekly dates after WITA today are marked disabled', () => {
    const harness = createHarness({
        selectedDate: '2026-11-18',
        todayDate: '2026-11-18',
    });

    harness.component.init();

    const futureDay = harness.component.weekDays.find((day) => day.date === '2026-11-19');
    const today = harness.component.weekDays.find((day) => day.date === '2026-11-18');

    assert.equal(futureDay.disabled, true);
    assert.equal(today.disabled, false);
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

test('week navigation cannot advance beyond the WITA current week', () => {
    const selected = [];
    const harness = createHarness({
        selectedDate: '2026-11-17',
        todayDate: '2026-11-18',
        onSelect: (date) => selected.push(date),
    });

    harness.component.init();

    assert.equal(harness.component.canShiftWeek(1), false);
    harness.component.shiftWeek(1);
    assert.equal(ymdFromDate(harness.instance.selectedDates[0]), '2026-11-17');
    assert.deepEqual(selected, []);

    assert.equal(harness.component.canShiftWeek(-1), true);
    harness.component.shiftWeek(-1);
    assert.equal(ymdFromDate(harness.instance.selectedDates[0]), '2026-11-09');
    assert.deepEqual(selected, ['2026-11-09']);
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

test('weekly dates after WITA today are marked disabled', () => {
    const harness = createHarness({
        selectedDate: '2026-11-18',
        todayDate: '2026-11-18',
    });

    harness.component.init();

    const futureDay = harness.component.weekDays.find((day) => day.date === '2026-11-19');
    const today = harness.component.weekDays.find((day) => day.date === '2026-11-18');

    assert.equal(futureDay.disabled, true);
    assert.equal(today.disabled, false);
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
