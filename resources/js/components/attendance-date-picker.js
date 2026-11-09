import flatpickr from 'flatpickr';
import { Indonesian } from 'flatpickr/dist/l10n/id.js';

const STATUS_LABELS = Object.freeze({
    present: 'Hadir',
    review: 'Perlu ditinjau',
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
        loadingIndicators: false,
        indicatorLoadError: false,
        monthRequestSequence: 0,
        loadedMonthKey: null,
        pendingMonthKey: null,
        pendingMonthPromise: null,

        get selectedDate() {
            return selectedDateFrom(this.instance) ?? config.selectedDate ?? null;
        },

        get monthLabel() {
            if (!this.selectedDate) {
                return '';
            }

            return new Intl.DateTimeFormat('id-ID', {
                month: 'long',
                year: 'numeric',
                timeZone: 'UTC',
            }).format(parseDateOnly(this.selectedDate));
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
                    today: date === config.todayDate,
                    indicator,
                    statusLabel: STATUS_LABELS[indicator] ?? '',
                };
            });
        },

        init() {
            if (this.instance || !this.$refs?.input) {
                return this.instance;
            }

            this.instance = flatpickrFactory(this.$refs.input, {
                mode: 'single',
                dateFormat: 'Y-m-d',
                defaultDate: config.selectedDate,
                disableMobile: true,
                positionElement: this.$refs.trigger,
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

                    return this.loadVisibleMonth(instance);
                },
                onOpen: () => {
                    this.isOpen = true;
                },
                onClose: () => {
                    this.isOpen = false;
                    this.$refs?.trigger?.focus?.();
                },
            });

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

            this.instance?.setDate(value, true, 'Y-m-d');
        },

        shiftWeek(direction) {
            if (direction !== -1 && direction !== 1) {
                throw new RangeError('Week direction must be -1 or 1.');
            }

            if (!this.selectedDate || !this.instance) {
                return;
            }

            const [monday] = getWeekDates(this.selectedDate);
            const nextMonday = parseDateOnly(monday);
            nextMonday.setUTCDate(nextMonday.getUTCDate() + direction * 7);

            this.instance.setDate(formatDateOnly(nextMonday), true, 'Y-m-d');
        },

        syncSelectedDate(value) {
            parseDateOnly(value);

            this.instance?.setDate(value, false, 'Y-m-d');
        },

        syncIndicators(indicators) {
            this.indicators = { ...(indicators ?? {}) };
            this.indicatorLoadError = false;
            this.instance?.redraw();
        },

        renderDayIndicator(instance, dayElement) {
            const date = instance.formatDate(dayElement.dateObj, 'Y-m-d');
            const status = this.indicators[date];
            const label = STATUS_LABELS[status];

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
            this.instance?.calendarContainer?.querySelector('.flatpickr-day.selected')?.focus();
        },

        close() {
            this.instance?.close();
            this.isOpen = false;
            this.$refs?.trigger?.focus?.();
        },

        destroy() {
            this.monthRequestSequence += 1;

            if (!this.instance) {
                return;
            }

            const instance = this.instance;
            this.instance = null;
            instance.destroy();
        },
    };
}

export default function attendanceDatePicker(config = {}) {
    return createAttendanceDatePicker(config);
}
