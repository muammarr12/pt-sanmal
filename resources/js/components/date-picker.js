import flatpickr from 'flatpickr';
import { Indonesian } from 'flatpickr/dist/l10n/id.js';

const DISPLAY_FORMAT = 'j F Y';
const RANGE_SEPARATOR = ' sampai ';

export function parseDateOnly(value) {
    if (typeof value !== 'string' || !/^\d{4}-\d{2}-\d{2}$/.test(value)) {
        throw new TypeError('Date must use YYYY-MM-DD format.');
    }

    const [year, month, day] = value.split('-').map(Number);
    const date = new Date(0);
    date.setFullYear(year, month - 1, day);
    date.setHours(0, 0, 0, 0);

    if (
        date.getFullYear() !== year
        || date.getMonth() !== month - 1
        || date.getDate() !== day
    ) {
        throw new RangeError('Date must be a valid calendar date.');
    }

    return date;
}

export function formatDateOnly(date) {
    if (!(date instanceof Date) || Number.isNaN(date.getTime())) {
        throw new TypeError('A valid Date instance is required.');
    }

    return [
        date.getFullYear(),
        String(date.getMonth() + 1).padStart(2, '0'),
        String(date.getDate()).padStart(2, '0'),
    ].join('-');
}

function parseOptionalDate(value) {
    if (value === null || value === undefined || value === '') {
        return null;
    }

    try {
        return parseDateOnly(value);
    } catch {
        return null;
    }
}

function parseConstraintDate(value, name) {
    if (value === null || value === undefined || value === '') {
        return null;
    }

    try {
        return parseDateOnly(String(value));
    } catch {
        throw new TypeError(name + ' must use YYYY-MM-DD format.');
    }
}

function isOutsideConstraints(date, minDate, maxDate) {
    return Boolean(
        (minDate && date < minDate)
        || (maxDate && date > maxDate)
    );
}

function valuesFromDates(dates, mode) {
    const selected = (dates ?? []).map(formatDateOnly);

    return {
        start: selected[0] ?? '',
        end: mode === 'range' ? selected[1] ?? '' : '',
    };
}

export function createDatePicker(config = {}, dependencies = {}) {
    const flatpickrFactory = dependencies.flatpickrFactory ?? flatpickr;
    const locale = dependencies.locale ?? Indonesian;
    const mode = config.mode ?? 'single';

    if (!['single', 'range'].includes(mode)) {
        throw new TypeError('Date picker mode must be single or range.');
    }

    return {
        instance: null,
        startValue: String(config.startValue ?? ''),
        endValue: mode === 'range' ? String(config.endValue ?? '') : '',
        hasInvalidInitialValue: false,
        hasEndOnlyInitialValue: false,
        isOpen: false,
        livewireCleanups: [],
        livewireBound: false,
        livewire: null,
        escapeHandler: null,
        inputKeydownHandler: null,
        restoreFocusOnClose: false,

        get hasValue() {
            return Boolean(this.startValue || this.endValue);
        },

        get initialDates() {
            const start = parseOptionalDate(this.startValue);
            const end = parseOptionalDate(this.endValue);
            const hasInvalidStart = Boolean(this.startValue) && !start;
            const hasInvalidEnd = Boolean(this.endValue) && !end;
            const minDate = parseConstraintDate(config.minDate, 'minDate');
            const maxDate = parseConstraintDate(config.maxDate, 'maxDate');

            if (mode === 'single') {
                this.hasInvalidInitialValue = hasInvalidStart
                    || Boolean(start && isOutsideConstraints(start, minDate, maxDate));

                return start && !this.hasInvalidInitialValue ? start : null;
            }

            const hasOutOfBoundsEndpoint = [start, end]
                .filter(Boolean)
                .some((date) => isOutsideConstraints(date, minDate, maxDate));

            if (hasInvalidStart || hasInvalidEnd || hasOutOfBoundsEndpoint || (start && end && end < start)) {
                this.hasInvalidInitialValue = true;
                this.hasEndOnlyInitialValue = false;
                return [];
            }

            this.hasInvalidInitialValue = false;
            this.hasEndOnlyInitialValue = !start && Boolean(end);

            if (start && end) return [start, end];
            if (start) return [start];

            return [];
        },

        init() {
            if (this.instance || !this.$refs?.input || !this.$refs?.start) {
                return this.instance;
            }

            this.startValue = String(this.$refs.start.value ?? this.startValue);
            this.endValue = mode === 'range'
                ? String(this.$refs.end?.value ?? this.endValue)
                : '';

            const initialDates = this.initialDates;
            const minDate = parseConstraintDate(config.minDate, 'minDate');
            const maxDate = parseConstraintDate(config.maxDate, 'maxDate');

            this.escapeHandler = (event) => {
                const calendar = this.instance?.calendarContainer;
                const targetIsInsidePicker = event.target === this.$refs.input
                    || calendar?.contains?.(event.target);

                if (event.key === 'Escape' && this.isOpen && targetIsInsidePicker) {
                    event.preventDefault();
                    this.restoreFocusOnClose = true;
                    this.instance?.close();
                }
            };
            this.inputKeydownHandler = (event) => {
                if ((event.key === 'Enter' || event.key === ' ') && !this.isOpen) {
                    event.preventDefault();
                    this.instance?.open();
                }
            };

            this.instance = flatpickrFactory(this.$refs.input, {
                mode,
                dateFormat: DISPLAY_FORMAT,
                rangeSeparator: RANGE_SEPARATOR,
                defaultDate: initialDates,
                minDate: minDate ?? undefined,
                maxDate: maxDate ?? undefined,
                allowInput: false,
                disableMobile: true,
                clickOpens: true,
                position: 'auto',
                locale: {
                    ...locale,
                    firstDayOfWeek: 1,
                    rangeSeparator: RANGE_SEPARATOR,
                },
                onReady: (_selectedDates, _dateString, instance) => {
                    instance.calendarContainer?.classList.add('sanmal-date-picker__calendar');
                    instance.calendarContainer?.setAttribute(
                        'id',
                        config.calendarId ?? 'sanmal-date-picker-calendar',
                    );
                    instance.calendarContainer?.setAttribute('role', 'dialog');
                    instance.calendarContainer?.setAttribute(
                        'aria-label',
                        config.calendarLabel ?? 'Pilih tanggal',
                    );

                    if (this.hasInvalidInitialValue) {
                        instance.input.value = this.initialDisplayValue();
                        instance.input.setAttribute('aria-invalid', 'true');
                    } else if (this.hasEndOnlyInitialValue) {
                        instance.input.value = this.initialDisplayValue();
                    }
                },
                onOpen: () => {
                    this.isOpen = true;
                    this.restoreFocusOnClose = false;
                },
                onClose: (_selectedDates, _dateString, instance) => {
                    this.isOpen = false;

                    if (this.restoreFocusOnClose) {
                        instance.input.focus();
                    }

                    this.restoreFocusOnClose = false;
                },
                onChange: (selectedDates, _dateString, instance) => {
                    if (mode === 'range' && this.hasEndOnlyInitialValue && selectedDates.length === 1) {
                        const existingEnd = parseOptionalDate(this.endValue);
                        const selectedStart = selectedDates[0];

                        this.hasEndOnlyInitialValue = false;

                        if (existingEnd && selectedStart <= existingEnd) {
                            const completedRange = [selectedStart, existingEnd];

                            this.restoreFocusOnClose = true;
                            instance.setDate(completedRange, false);
                            this.syncSelection(completedRange, true);
                            instance.close();

                            return;
                        }
                    }

                    if (mode === 'range' && selectedDates.length < 2) {
                        this.restoreFocusOnClose = false;

                        return;
                    }

                    this.restoreFocusOnClose = mode === 'single'
                        ? selectedDates.length === 1
                        : selectedDates.length === 2;

                    this.syncSelection(selectedDates, true);
                },
            });

            this.$refs.input.ownerDocument?.addEventListener('keydown', this.escapeHandler, true);
            this.$refs.input.addEventListener('keydown', this.inputKeydownHandler);

            return this.instance;
        },

        initialDisplayValue() {
            if (mode === 'single') {
                return this.startValue;
            }

            const formatDisplayDate = (value) => {
                const date = parseOptionalDate(value);

                return date
                    ? new Intl.DateTimeFormat('id-ID', {
                        day: 'numeric',
                        month: 'long',
                        year: 'numeric',
                    }).format(date)
                    : value;
            };

            if (this.startValue && this.endValue) {
                return formatDisplayDate(this.startValue) + RANGE_SEPARATOR + formatDisplayDate(this.endValue);
            }

            if (this.endValue) {
                return 'Sampai ' + formatDisplayDate(this.endValue);
            }

            return this.startValue;
        },

        syncSelection(selectedDates, notify = false) {
            const instance = this.instance;

            if (!instance) {
                return;
            }

            const hadInvalidInitialValue = this.hasInvalidInitialValue;
            const values = valuesFromDates(selectedDates, mode);
            this.startValue = values.start;
            this.endValue = values.end;
            this.hasInvalidInitialValue = false;
            this.hasEndOnlyInitialValue = false;

            if (hadInvalidInitialValue && !config.serverInvalid) {
                instance.input.removeAttribute('aria-invalid');
            }

            const canApplyRangeAtomically = notify
                && mode === 'range'
                && typeof this.livewire?.$call === 'function'
                && config.rangeAction;

            const canDeferRangeUpdate = notify
                && mode === 'range'
                && !canApplyRangeAtomically
                && typeof this.livewire?.$set === 'function'
                && config.startModel
                && config.endModel;

            this.writeHiddenValue(this.$refs.start, values.start, notify && !canDeferRangeUpdate && !canApplyRangeAtomically);

            if (mode === 'range') {
                this.writeHiddenValue(this.$refs.end, values.end, notify && !canDeferRangeUpdate && !canApplyRangeAtomically);

                if (canApplyRangeAtomically) {
                    this.livewire.$call(config.rangeAction, values.start, values.end);
                } else if (canDeferRangeUpdate) {
                    this.livewire.$set(config.startModel, values.start, false);
                    this.livewire.$set(config.endModel, values.end, false);
                    this.livewire.$refresh?.();
                }
            }

            config.onChange?.(mode === 'range' ? values : values.start);
        },

        writeHiddenValue(input, value, notify) {
            if (!input) {
                return;
            }

            const changed = String(input.value ?? '') !== value;
            input.value = value;

            if (changed && notify) {
                const event = dependencies.createInputEvent
                    ? dependencies.createInputEvent()
                    : new Event('input', { bubbles: true });

                input.dispatchEvent(event);
            }
        },

        bindLivewire(wire) {
            if (this.livewireBound || typeof wire?.$watch !== 'function') {
                return;
            }

            this.livewireBound = true;
            this.livewire = wire;

            if (config.startModel) {
                const cleanup = wire.$watch(config.startModel, (value) => {
                    this.startValue = String(value ?? '');
                    this.syncFromLivewire();
                });

                if (typeof cleanup === 'function') {
                    this.livewireCleanups.push(cleanup);
                }
            }

            if (mode === 'range' && config.endModel) {
                const cleanup = wire.$watch(config.endModel, (value) => {
                    this.endValue = String(value ?? '');
                    this.syncFromLivewire();
                });

                if (typeof cleanup === 'function') {
                    this.livewireCleanups.push(cleanup);
                }
            }
        },

        syncFromLivewire() {
            this.writeHiddenValue(this.$refs.start, this.startValue, false);

            if (mode === 'range') {
                this.writeHiddenValue(this.$refs.end, this.endValue, false);
            }

            if (!this.instance) {
                return;
            }

            const hadInvalidInitialValue = this.hasInvalidInitialValue;
            const dates = this.initialDates;
            this.instance.setDate(dates ?? [], false);

            if (this.hasInvalidInitialValue) {
                this.instance.input.value = this.initialDisplayValue();
                this.instance.input.setAttribute('aria-invalid', 'true');
            } else if (this.hasEndOnlyInitialValue) {
                this.instance.input.value = this.initialDisplayValue();

                if (hadInvalidInitialValue && !config.serverInvalid) {
                    this.instance.input.removeAttribute('aria-invalid');
                }
            } else if (hadInvalidInitialValue && !config.serverInvalid) {
                this.instance.input.removeAttribute('aria-invalid');
            }
        },

        clear() {
            if (this.instance) {
                this.instance.clear();

                if (this.startValue || this.endValue) {
                    this.syncSelection([], true);
                }

                this.instance.input.focus();

                return;
            }

            this.startValue = '';
            this.endValue = '';
            this.writeHiddenValue(this.$refs?.start, '', true);

            if (mode === 'range') {
                this.writeHiddenValue(this.$refs?.end, '', true);
            }

            this.$refs?.input?.focus();
        },

        destroy() {
            if (this.escapeHandler) {
                this.$refs?.input?.ownerDocument?.removeEventListener('keydown', this.escapeHandler, true);
                this.escapeHandler = null;
            }

            if (this.inputKeydownHandler) {
                this.$refs?.input?.removeEventListener('keydown', this.inputKeydownHandler);
                this.inputKeydownHandler = null;
            }

            this.livewireCleanups.forEach((cleanup) => cleanup());
            this.livewireCleanups = [];
            this.livewireBound = false;

            const instance = this.instance;
            this.instance = null;
            instance?.destroy();
            this.isOpen = false;
        },
    };
}

export default function datePicker(config = {}) {
    return createDatePicker(config);
}
