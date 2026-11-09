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

        get selectedDate() {
            return selectedDateFrom(this.instance) ?? config.selectedDate ?? null;
        },

        get weekDates() {
            return this.selectedDate ? getWeekDates(this.selectedDate) : [];
        },

        get weekDays() {
            return this.weekDates.map((date) => {
                const parsedDate = parseDateOnly(date);

                return {
                    date,
                    day: parsedDate.getUTCDate(),
                    label: new Intl.DateTimeFormat('id-ID', {
                        weekday: 'short',
                        timeZone: 'UTC',
                    }).format(parsedDate),
                    today: date === config.todayDate,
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
                locale: {
                    ...locale,
                    firstDayOfWeek: 1,
                },
                onChange: (_selectedDates, dateString) => {
                    if (dateString) {
                        config.onSelect?.(dateString);
                    }
                },
                onDayCreate: (_dateObject, _dateString, instance, dayElement) => {
                    this.renderDayIndicator(instance, dayElement);
                },
                onReady: (_selectedDates, _dateString, instance) => {
                    instance.calendarContainer?.classList.add('attendance-date-picker__calendar');
                },
            });

            return this.instance;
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
        },

        close() {
            this.instance?.close();
        },

        destroy() {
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
