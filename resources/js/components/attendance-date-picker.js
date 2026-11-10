import flatpickr from 'flatpickr';
import { Indonesian } from 'flatpickr/dist/l10n/id.js';

const STATUS_LABELS = Object.freeze({
    present: 'Hadir',
    review: 'Perlu ditinjau',
    permission: 'Izin',
    leave: 'Cuti',
    sick: 'Sakit',
    overtime: 'Lembur terjadwal',
    none: 'Tidak ada catatan absensi',
});

function parseDateOnly(value) {
    if (typeof value !== 'string' || !/^\d{4}-\d{2}-\d{2}$/.test(value)) {
        throw new TypeError('Date must use YYYY-MM-DD format.');
    }

    const [year, month, day] = value.split('-').map(Number);
    const date = new Date(Date.UTC(year, month - 1, day));

    if (
        date.getUTCFullYear() !== year
        || date.getUTCMonth() !== month - 1
        || date.getUTCDate() !== day
    ) {
        throw new RangeError('Date must be a valid calendar date.');
    }

    return date;
}

function formatDateOnly(date) {
    return [
        date.getUTCFullYear(),
        String(date.getUTCMonth() + 1).padStart(2, '0'),
        String(date.getUTCDate()).padStart(2, '0'),
    ].join('-');
}

function monthKeyFrom(year, monthIndex) {
    return `${year}-${String(monthIndex + 1).padStart(2, '0')}`;
}

function validateMonthKey(value) {
    if (typeof value !== 'string' || !/^\d{4}-\d{2}$/.test(value)) {
        throw new TypeError('Month must use YYYY-MM format.');
    }

    const [year, month] = value.split('-').map(Number);

    if (month < 1 || month > 12) {
        throw new RangeError('Month must be a valid calendar month.');
    }

    return value;
}

export function getWeekDates(value) {
    const monday = parseDateOnly(value);
    const mondayOffset = (monday.getUTCDay() + 6) % 7;

    monday.setUTCDate(monday.getUTCDate() - mondayOffset);

    return Array.from({ length: 7 }, (_, index) => {
        const date = new Date(monday);
        date.setUTCDate(date.getUTCDate() + index);

        return formatDateOnly(date);
    });
}

function selectedDateFrom(instance) {
    const selectedDate = instance?.selectedDates?.[0];

    return selectedDate ? instance.formatDate(selectedDate, 'Y-m-d') : null;
}

export function createAttendanceDatePicker(config = {}, dependencies = {}) {
    const flatpickrFactory = dependencies.flatpickrFactory ?? flatpickr;
    const locale = dependencies.locale ?? Indonesian;

    return {
        instance: null,
        indicators: { ...(config.indicators ?? {}) },
        todayDate: config.todayDate ?? null,
        isOpen: false,
        restoreFocusOnClose: true,
        loadingIndicators: false,
        indicatorLoadError: false,
        monthRequestSequence: 0,
        loadedMonthKey: null,
        pendingMonthKey: null,
        pendingMonthPromise: null,
        triggerElement: null,
        triggerKeydownHandler: null,
        cleanupLivewire: [],
        livewireBound: false,

        get selectedDate() {
            return selectedDateFrom(this.instance) ?? config.selectedDate ?? null;
        },

        get weekDates() {
            return this.selectedDate ? getWeekDates(this.selectedDate) : [];
        },

        get weekDays() {
            return this.weekDates.map((date) => {
                const parsedDate = parseDateOnly(date);
                const rawIndicator = this.indicators[date];
                const indicator = Object.hasOwn(STATUS_LABELS, rawIndicator) ? rawIndicator : null;

                return {
                    date,
                    day: parsedDate.getUTCDate(),
                    label: new Intl.DateTimeFormat('id-ID', {
                        weekday: 'short',
                        timeZone: 'UTC',
                    }).format(parsedDate),
                    today: date === this.todayDate,
                    disabled: Boolean(this.todayDate && date > this.todayDate),
                    indicator,
                    statusLabel: STATUS_LABELS[indicator] ?? '',
                };
            });
        },

        getTriggerElement() {
            return this.$refs?.input?.parentElement?.querySelector('.attendance-date-picker__trigger') ?? null;
        },

        syncTriggerAttributes() {
            const trigger = this.getTriggerElement();

            if (this.triggerElement !== trigger) {
                this.triggerElement?.removeEventListener?.('keydown', this.triggerKeydownHandler);
                this.triggerElement = trigger;

                this.triggerKeydownHandler ??= (event) => {
                    if (event.key === ' ' || event.key === 'Enter') {
                        event.preventDefault();
                        this.open();
                    }
                };

                this.triggerElement?.addEventListener?.('keydown', this.triggerKeydownHandler);
            }

            if (!trigger) {
                return;
            }

            trigger.removeAttribute('aria-hidden');
            trigger.setAttribute('tabindex', '0');
            trigger.setAttribute('aria-label', 'Pilih tanggal absensi');
            trigger.setAttribute('role', 'combobox');
            trigger.setAttribute('aria-haspopup', 'dialog');
            trigger.setAttribute('aria-expanded', String(this.isOpen));
            trigger.setAttribute('aria-controls', 'employee-attendance-flatpickr-calendar');
            trigger.setAttribute('aria-readonly', 'true');
        },

        bindLivewire(wire) {
            if (this.livewireBound) {
                return;
            }

            this.livewireBound = true;
            const cleanups = [];

            if (typeof wire?.$watch === 'function') {
                cleanups.push(
                    wire.$watch('selectedDate', (value) => this.syncSelectedDate(value)),
                    wire.$watch('todayDate', (value) => {
                        this.todayDate = value;
                        this.instance?.set('maxDate', value);
                        this.instance?.redraw();
                    }),
                );
            }

            if (typeof wire?.$on === 'function') {
                cleanups.push(
                    wire.$on('attendance-recorded', () => this.refreshVisibleMonthIndicators()),
                );
            }

            this.cleanupLivewire = cleanups.filter((cleanup) => typeof cleanup === 'function');
        },

        refreshVisibleMonthIndicators() {
            if (!this.instance) {
                return Promise.resolve();
            }

            const month = monthKeyFrom(this.instance.currentYear, this.instance.currentMonth);

            this.monthRequestSequence += 1;
            this.pendingMonthKey = null;
            this.pendingMonthPromise = null;
            this.loadedMonthKey = null;
            this.loadingIndicators = false;

            return this.loadMonthIndicators(month);
        },

        init() {
            if (this.instance || !this.$refs?.input) {
                return this.instance;
            }

            this.instance = flatpickrFactory(this.$refs.input, {
                mode: 'single',
                dateFormat: 'Y-m-d',
                altInput: true,
                altFormat: 'F Y',
                altInputClass: 'attendance-date-picker__trigger',
                defaultDate: config.selectedDate,
                maxDate: config.todayDate,
                disableMobile: true,
                locale: {
                    ...locale,
                    firstDayOfWeek: 1,
                },
                onChange: (_selectedDates, dateString) => {
                    if (dateString) {
                        config.onSelect?.(dateString);
                    }
                },
                onMonthChange: (_selectedDates, _dateString, instance) => (
                    this.loadVisibleMonth(instance)
                ),
                onYearChange: (_selectedDates, _dateString, instance) => (
                    this.loadVisibleMonth(instance)
                ),
                onDayCreate: (_dateObject, _dateString, instance, dayElement) => {
                    this.renderDayIndicator(instance, dayElement);
                },
                onReady: (_selectedDates, _dateString, instance) => {
                    instance.calendarContainer?.classList.add('attendance-date-picker__calendar');

                    if (instance.calendarContainer) {
                        instance.calendarContainer.id = 'employee-attendance-flatpickr-calendar';
                        instance.calendarContainer.setAttribute('role', 'dialog');
                        instance.calendarContainer.setAttribute('aria-label', 'Pilih tanggal absensi');
                    }

                    this.syncTriggerAttributes();

                    return this.loadVisibleMonth(instance);
                },
                onOpen: () => {
                    this.isOpen = true;
                    this.syncTriggerAttributes();
                },
                onClose: () => {
                    this.isOpen = false;
                    this.syncTriggerAttributes();

                    if (this.restoreFocusOnClose) {
                        this.triggerElement?.focus?.();
                    }

                    this.restoreFocusOnClose = true;
                },
            });

            const trigger = this.getTriggerElement();

            if (trigger) {
                this.instance.set('positionElement', trigger);
            }

            this.syncTriggerAttributes();

            return this.instance;
        },

        loadVisibleMonth(instance = this.instance) {
            if (!instance) {
                return Promise.resolve();
            }

            return this.loadMonthIndicators(monthKeyFrom(instance.currentYear, instance.currentMonth));
        },

        loadMonthIndicators(month) {
            validateMonthKey(month);

            if (this.loadedMonthKey === month && !this.indicatorLoadError) {
                if (this.pendingMonthKey !== null) {
                    this.monthRequestSequence += 1;
                    this.pendingMonthKey = null;
                    this.pendingMonthPromise = null;
                    this.loadingIndicators = false;
                }

                return Promise.resolve();
            }

            if (this.pendingMonthKey === month && this.pendingMonthPromise) {
                return this.pendingMonthPromise;
            }

            const requestSequence = ++this.monthRequestSequence;
            this.pendingMonthKey = month;
            this.loadingIndicators = true;
            this.indicatorLoadError = false;

            const request = (async () => {
                try {
                    const indicators = await config.onMonthChange?.(month);

                    if (requestSequence !== this.monthRequestSequence) {
                        return;
                    }

                    this.syncIndicators(indicators);
                    this.loadedMonthKey = month;
                    this.loadingIndicators = false;
                } catch {
                    if (requestSequence !== this.monthRequestSequence) {
                        return;
                    }

                    this.indicators = {};
                    this.loadedMonthKey = null;
                    this.loadingIndicators = false;
                    this.indicatorLoadError = true;
                    this.instance?.redraw();
                } finally {
                    if (requestSequence === this.monthRequestSequence) {
                        this.pendingMonthKey = null;
                        this.pendingMonthPromise = null;
                    }
                }
            })();

            this.pendingMonthPromise = request;

            return request;
        },

        selectDate(value) {
            parseDateOnly(value);

            if (this.todayDate && value > this.todayDate) {
                return;
            }

            this.instance?.setDate(value, true, 'Y-m-d');
            this.instance?.jumpToDate(value, true);
        },

        canShiftWeek(direction) {
            if (direction !== -1 && direction !== 1) {
                return false;
            }

            if (direction === -1 || !this.todayDate || !this.selectedDate) {
                return true;
            }

            const [monday] = getWeekDates(this.selectedDate);
            const nextMonday = parseDateOnly(monday);
            nextMonday.setUTCDate(nextMonday.getUTCDate() + 7);

            return formatDateOnly(nextMonday) <= this.todayDate;
        },

        shiftWeek(direction) {
            if (direction !== -1 && direction !== 1) {
                throw new RangeError('Week direction must be -1 or 1.');
            }

            if (!this.selectedDate || !this.instance || !this.canShiftWeek(direction)) {
                return;
            }

            const [monday] = getWeekDates(this.selectedDate);
            const nextMonday = parseDateOnly(monday);
            nextMonday.setUTCDate(nextMonday.getUTCDate() + direction * 7);
            const nextDate = formatDateOnly(nextMonday);

            this.instance.setDate(nextDate, true, 'Y-m-d');
            this.instance.jumpToDate(nextDate, true);
        },

        syncSelectedDate(value) {
            parseDateOnly(value);

            this.instance?.setDate(value, false, 'Y-m-d');
            this.instance?.jumpToDate(value, true);

            return this.loadVisibleMonth();
        },

        syncIndicators(indicators) {
            this.indicators = { ...(indicators ?? {}) };
            this.indicatorLoadError = false;
            this.instance?.redraw();
        },

        renderDayIndicator(instance, dayElement) {
            const date = instance.formatDate(dayElement.dateObj, 'Y-m-d');

            if (date === this.todayDate) {
                dayElement.classList.add('today');
            } else {
                dayElement.classList.remove('today');
            }

            const status = this.indicators[date];
            const label = Object.hasOwn(STATUS_LABELS, status)
                ? STATUS_LABELS[status]
                : null;

            if (!label) {
                return;
            }

            const marker = dayElement.ownerDocument.createElement('span');
            marker.classList.add('attendance-date-picker__marker', `is-${status}`);
            marker.setAttribute('data-status', status);
            marker.setAttribute('aria-hidden', 'true');

            const existingLabel = dayElement.getAttribute('aria-label') || date;

            dayElement.setAttribute('aria-label', `${existingLabel}, ${label}`);
            dayElement.appendChild(marker);
        },

        open() {
            this.instance?.open();
        },

        close(restoreFocus = true) {
            const wasOpen = this.isOpen;
            this.restoreFocusOnClose = restoreFocus;
            this.instance?.close();
            this.isOpen = false;

            if (!wasOpen) {
                this.restoreFocusOnClose = true;
            }
        },

        destroy() {
            this.monthRequestSequence += 1;
            this.cleanupLivewire.forEach((cleanup) => cleanup());
            this.cleanupLivewire = [];
            this.livewireBound = false;

            this.restoreFocusOnClose = false;
            const instance = this.instance;
            this.instance = null;
            instance?.destroy();
            this.restoreFocusOnClose = true;

            this.triggerElement?.removeEventListener?.('keydown', this.triggerKeydownHandler);
            this.triggerElement = null;
        },
    };
}

export default function attendanceDatePicker(config = {}) {
    return createAttendanceDatePicker(config);
}
