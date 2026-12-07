import flatpickr from 'flatpickr';
import { Indonesian } from 'flatpickr/dist/l10n/id.js';

const FULL_DISPLAY_FORMAT = 'j F Y';
const COMPACT_DISPLAY_FORMAT = 'j M Y';
const FULL_DATETIME_DISPLAY_FORMAT = 'j F Y, H:i';
const COMPACT_DATETIME_DISPLAY_FORMAT = 'j M Y, H:i';
const FULL_RANGE_SEPARATOR = ' sampai ';
const COMPACT_RANGE_SEPARATOR = ' – ';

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

export function parseDateTimeLocal(value) {
    if (typeof value !== 'string') {
        throw new TypeError('Datetime must use YYYY-MM-DDTHH:MM format.');
    }

    const match = value.match(/^(\d{4})-(\d{2})-(\d{2})[T ](\d{2}):(\d{2})(?::\d{2})?$/);
    if (!match) {
        throw new TypeError('Datetime must use YYYY-MM-DDTHH:MM format.');
    }

    const [, year, month, day, hours, minutes] = match.map(Number);
    if (hours < 0 || hours > 23 || minutes < 0 || minutes > 59) {
        throw new RangeError('Datetime must have a valid 24-hour time.');
    }

    const date = new Date(0);
    date.setFullYear(year, month - 1, day);
    date.setHours(hours, minutes, 0, 0);

    if (
        date.getFullYear() !== year
        || date.getMonth() !== month - 1
        || date.getDate() !== day
        || date.getHours() !== hours
        || date.getMinutes() !== minutes
    ) {
        throw new RangeError('Datetime must be a valid calendar date and time.');
    }

    return date;
}

export function formatDateTimeLocal(date) {
    if (!(date instanceof Date) || Number.isNaN(date.getTime())) {
        throw new TypeError('A valid Date instance is required.');
    }

    const datePart = formatDateOnly(date);
    const hours = String(date.getHours()).padStart(2, '0');
    const minutes = String(date.getMinutes()).padStart(2, '0');

    return `${datePart}T${hours}:${minutes}`;
}

function parseOptionalDate(value, mode = 'single') {
    if (value === null || value === undefined || value === '') {
        return null;
    }

    try {
        return mode === 'datetime' ? parseDateTimeLocal(value) : parseDateOnly(value);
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

function normalizeLocalDate(date) {
    const normalized = new Date(date.getTime());
    normalized.setHours(0, 0, 0, 0);

    return normalized;
}

function addDays(date, days) {
    const next = normalizeLocalDate(date);
    next.setDate(next.getDate() + days);

    return next;
}

function addMonthsClamped(date, months) {
    const next = normalizeLocalDate(date);
    const targetDay = next.getDate();
    next.setDate(1);
    next.setMonth(next.getMonth() + months);
    const lastDayOfTargetMonth = new Date(next.getFullYear(), next.getMonth() + 1, 0).getDate();
    next.setDate(Math.min(targetDay, lastDayOfTargetMonth));

    return next;
}

function valuesFromDates(dates, mode) {
    const formatter = mode === 'datetime' ? formatDateTimeLocal : formatDateOnly;
    const selected = (dates ?? []).map(formatter);

    return {
        start: selected[0] ?? '',
        end: mode === 'range' ? selected[1] ?? '' : '',
    };
}

function datesMatchValues(selectedDates, startValue, endValue, mode) {
    const current = valuesFromDates(selectedDates, mode);

    return current.start === startValue && (mode !== 'range' || current.end === endValue);
}

function formatReadableDate(value, monthFormat = 'long') {
    const date = parseOptionalDate(value, 'single');

    return date
        ? new Intl.DateTimeFormat('id-ID', {
            day: 'numeric',
            month: monthFormat,
            year: 'numeric',
        }).format(date)
        : value;
}

function formatReadableDateTime(value, monthFormat = 'long') {
    const date = parseOptionalDate(value, 'datetime');
    if (!date) {
        return value;
    }

    const dateText = new Intl.DateTimeFormat('id-ID', {
        day: 'numeric',
        month: monthFormat,
        year: 'numeric',
    }).format(date);
    const hours = String(date.getHours()).padStart(2, '0');
    const minutes = String(date.getMinutes()).padStart(2, '0');

    return `${dateText}, ${hours}:${minutes}`;
}

function buildDisplayText(startValue, endValue, mode, { compact = false, endOnly = false } = {}) {
    const monthFormat = compact ? 'short' : 'long';
    const separator = compact ? COMPACT_RANGE_SEPARATOR : FULL_RANGE_SEPARATOR;

    if (mode === 'datetime') {
        return startValue ? formatReadableDateTime(startValue, monthFormat) : '';
    }

    if (mode === 'single') {
        return startValue ? formatReadableDate(startValue, monthFormat) : '';
    }

    if (startValue && endValue) {
        return formatReadableDate(startValue, monthFormat)
            + separator
            + formatReadableDate(endValue, monthFormat);
    }

    if (endOnly && endValue) {
        return 'Sampai ' + formatReadableDate(endValue, monthFormat);
    }

    return startValue ? formatReadableDate(startValue, monthFormat) : '';
}

function getFocusableElements(container) {
    if (typeof container?.querySelectorAll !== 'function') {
        return [];
    }

    const candidates = Array.from(container.querySelectorAll(
        '.flatpickr-prev-month:not(.flatpickr-disabled), '
        + '.flatpickr-monthDropdown-months:not(:disabled), '
        + '.numInput.cur-year:not(:disabled), '
        + '.flatpickr-next-month:not(.flatpickr-disabled), '
        + '.flatpickr-day[tabindex="0"]:not(.flatpickr-disabled), '
        + '.flatpickr-time .numInput:not(:disabled), '
        + '.sanmal-date-picker__footer button:not(:disabled)',
    ));

    return candidates.filter((element) => {
        if (typeof element?.focus !== 'function') {
            return false;
        }

        if (element.offsetParent === null && element.getClientRects?.().length === 0) {
            return false;
        }

        return true;
    });
}

export function createDatePicker(config = {}, dependencies = {}) {
    const flatpickrFactory = dependencies.flatpickrFactory ?? flatpickr;
    const locale = dependencies.locale ?? Indonesian;
    const nowProvider = dependencies.now ?? (() => new Date());
    const mode = config.mode ?? 'single';
    const isDateTime = mode === 'datetime';
    const compact = Boolean(config.compact);
    const displayFormat = isDateTime
        ? (compact ? COMPACT_DATETIME_DISPLAY_FORMAT : FULL_DATETIME_DISPLAY_FORMAT)
        : (compact ? COMPACT_DISPLAY_FORMAT : FULL_DISPLAY_FORMAT);
    const rangeSeparator = compact ? COMPACT_RANGE_SEPARATOR : FULL_RANGE_SEPARATOR;
    const canClearInFooter = config.clearable !== false && !config.required;
    const showTodayButton = config.showTodayButton !== false;

    if (!['single', 'range', 'datetime'].includes(mode)) {
        throw new TypeError('Date picker mode must be single, range, or datetime.');
    }

    return {
        instance: null,
        startValue: String(config.startValue ?? ''),
        endValue: mode === 'range' ? String(config.endValue ?? '') : '',
        hasInvalidInitialValue: false,
        hasEndOnlyInitialValue: false,
        isOpen: false,
        openedByKeyboard: false,
        livewireCleanups: [],
        livewireBound: false,
        livewire: null,
        modalHost: null,
        repositionHandler: null,
        escapeHandler: null,
        inputKeydownHandler: null,
        calendarKeydownHandler: null,
        todayButton: null,
        clearFooterButton: null,
        restoreFocusOnClose: false,

        get hasValue() {
            return Boolean(this.startValue || this.endValue);
        },

        get initialDates() {
            const start = parseOptionalDate(this.startValue, mode);
            const end = parseOptionalDate(this.endValue, 'single');
            const hasInvalidStart = Boolean(this.startValue) && !start;
            const hasInvalidEnd = Boolean(this.endValue) && !end;
            const minDate = parseConstraintDate(config.minDate, 'minDate');
            const maxDate = parseConstraintDate(config.maxDate, 'maxDate');

            if (mode === 'single' || mode === 'datetime') {
                const compareDate = start ? normalizeLocalDate(start) : null;
                this.hasInvalidInitialValue = hasInvalidStart
                    || Boolean(compareDate && isOutsideConstraints(compareDate, minDate, maxDate));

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
            const dialogHost = this.$refs.input.closest?.('dialog')
                ?? this.$refs.input.closest?.('[role="dialog"]')
                ?? undefined;
            this.modalHost = dialogHost ?? null;

            this.escapeHandler = (event) => {
                const calendar = this.instance?.calendarContainer;
                const targetIsInsidePicker = event.target === this.$refs.input
                    || calendar?.contains?.(event.target);

                if (event.key === 'Escape' && this.isOpen && targetIsInsidePicker) {
                    event.preventDefault();
                    event.stopPropagation?.();
                    this.restoreFocusOnClose = true;
                    this.instance?.close();
                }
            };
            this.repositionHandler = () => {
                if (this.isOpen && this.modalHost) {
                    this.positionInModal(this.instance);
                }
            };
            this.inputKeydownHandler = (event) => {
                if ((event.key === 'Enter' || event.key === ' ' || event.key === 'ArrowDown') && !this.isOpen) {
                    event.preventDefault();
                    this.openedByKeyboard = true;
                    this.instance?.open();
                }
            };
            this.calendarKeydownHandler = (event) => this.handleCalendarKeydown(event);

            this.instance = flatpickrFactory(this.$refs.input, {
                mode: isDateTime ? 'single' : mode,
                enableTime: isDateTime,
                time_24hr: isDateTime,
                minuteIncrement: 1,
                dateFormat: displayFormat,
                rangeSeparator,
                defaultDate: initialDates,
                minDate: minDate ?? undefined,
                maxDate: maxDate ?? undefined,
                appendTo: dialogHost,
                allowInput: false,
                disableMobile: true,
                clickOpens: true,
                position: 'auto',
                locale: {
                    ...locale,
                    firstDayOfWeek: 1,
                    rangeSeparator,
                },
                onReady: (_selectedDates, _dateString, instance) => {
                    const calendar = instance.calendarContainer;

                    calendar?.classList.add('sanmal-date-picker__calendar');
                    if (this.modalHost && calendar && typeof calendar.showPopover === 'function') {
                        calendar.setAttribute('popover', 'manual');
                    }
                    calendar?.setAttribute(
                        'id',
                        config.calendarId ?? 'sanmal-date-picker-calendar',
                    );
                    calendar?.setAttribute('role', 'dialog');
                    calendar?.setAttribute(
                        'aria-label',
                        config.calendarLabel ?? 'Pilih tanggal',
                    );

                    if (this.hasInvalidInitialValue) {
                        instance.input.value = this.initialDisplayValue();
                        instance.input.setAttribute('aria-invalid', 'true');
                    } else if (this.hasEndOnlyInitialValue) {
                        instance.input.value = this.initialDisplayValue();
                    }

                    this.enhanceCalendarDom(calendar);
                    this.syncInputTitle(instance);
                    this.syncDayTabIndexes();
                    this.syncFooterState();
                },
                onOpen: (_selectedDates, _dateString, instance) => {
                    this.isOpen = true;
                    this.restoreFocusOnClose = false;

                    if (this.modalHost) {
                        const calendar = instance?.calendarContainer;
                        if (calendar && typeof calendar.showPopover === 'function') {
                            try {
                                if (!calendar.matches?.(':popover-open')) {
                                    calendar.showPopover();
                                }
                            } catch {
                                // Ignore if popover is already open or unsupported in test DOM.
                            }
                        }
                        this.positionInModal(instance);
                        if (typeof requestAnimationFrame === 'function') {
                            requestAnimationFrame(() => this.positionInModal(instance));
                        }
                    }

                    this.syncDayTabIndexes();
                    this.syncFooterState();

                    if (this.openedByKeyboard) {
                        this.openedByKeyboard = false;
                        this.focusInitialDay();
                    }
                },
                onMonthChange: () => {
                    this.syncDayTabIndexes();
                    if (this.isOpen && this.modalHost) {
                        this.positionInModal(this.instance);
                    }
                },
                onYearChange: () => {
                    this.syncDayTabIndexes();
                    if (this.isOpen && this.modalHost) {
                        this.positionInModal(this.instance);
                    }
                },
                onClose: (_selectedDates, _dateString, instance) => {
                    this.isOpen = false;
                    this.openedByKeyboard = false;

                    if (this.modalHost) {
                        const calendar = instance?.calendarContainer;
                        if (calendar && typeof calendar.hidePopover === 'function') {
                            try {
                                if (calendar.matches?.(':popover-open')) {
                                    calendar.hidePopover();
                                }
                            } catch {
                                // Ignore if popover is already closed.
                            }
                        }
                    }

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

                        if (selectedDates.length === 1) {
                            this.syncSelection(selectedDates, !config.rangeAction);
                        }

                        this.syncDayTabIndexes();
                        this.syncFooterState();

                        return;
                    }

                    this.restoreFocusOnClose = mode === 'single'
                        ? selectedDates.length === 1
                        : (mode === 'range' ? selectedDates.length === 2 : false);

                    this.syncSelection(selectedDates, true);
                    this.syncDayTabIndexes();
                    this.syncFooterState();
                },
            });

            this.$refs.input.ownerDocument?.addEventListener('keydown', this.escapeHandler, true);
            this.$refs.input.addEventListener('keydown', this.inputKeydownHandler);
            if (this.modalHost && typeof window !== 'undefined') {
                window.addEventListener('resize', this.repositionHandler, { passive: true });
                window.addEventListener('scroll', this.repositionHandler, { capture: true, passive: true });
            }

            return this.instance;
        },

        positionInModal(instance = this.instance) {
            const calendar = instance?.calendarContainer;
            const input = instance?.input ?? this.$refs?.input;
            if (
                !this.modalHost
                || !calendar?.style
                || typeof input?.getBoundingClientRect !== 'function'
                || typeof calendar?.getBoundingClientRect !== 'function'
                || typeof window === 'undefined'
            ) {
                return;
            }

            const margin = 8;
            const gap = 6;
            const inputRect = input.getBoundingClientRect();
            const calRect = calendar.getBoundingClientRect();
            const calWidth = calRect.width || calendar.offsetWidth || 308;
            const calHeight = calRect.height || calendar.offsetHeight || 360;
            const viewportWidth = window.innerWidth || 1024;
            const viewportHeight = window.innerHeight || 768;

            const maxLeft = Math.max(margin, viewportWidth - calWidth - margin);
            const left = Math.min(Math.max(margin, inputRect.left), maxLeft);

            const spaceBelow = viewportHeight - inputRect.bottom - margin;
            const spaceAbove = inputRect.top - margin;
            let top = inputRect.bottom + gap;

            if (spaceBelow < calHeight + gap && spaceAbove > spaceBelow) {
                top = Math.max(margin, inputRect.top - calHeight - gap);
            } else if (top + calHeight > viewportHeight - margin) {
                top = Math.max(margin, viewportHeight - calHeight - margin);
            }

            calendar.style.position = 'fixed';
            calendar.style.inset = 'auto';
            calendar.style.margin = '0';
            calendar.style.right = 'auto';
            calendar.style.bottom = 'auto';
            calendar.style.left = `${Math.round(left)}px`;
            calendar.style.top = `${Math.round(top)}px`;
        },

        enhanceCalendarDom(calendar) {
            if (!calendar) {
                return;
            }

            if (typeof calendar.addEventListener === 'function' && this.calendarKeydownHandler) {
                calendar.addEventListener('keydown', this.calendarKeydownHandler);
            }

            if (typeof calendar.querySelector === 'function') {
                const enhanceArrow = (selector, label) => {
                    const arrow = calendar.querySelector(selector);
                    if (!arrow) return;

                    arrow.setAttribute('role', 'button');
                    arrow.setAttribute('tabindex', '0');
                    arrow.setAttribute('aria-label', label);
                    arrow.addEventListener?.('keydown', (event) => {
                        if (event.key === 'Enter' || event.key === ' ') {
                            event.preventDefault();
                            arrow.click?.();
                        }
                    });
                };

                enhanceArrow('.flatpickr-prev-month', 'Bulan sebelumnya');
                enhanceArrow('.flatpickr-next-month', 'Bulan berikutnya');

                calendar.querySelector('.flatpickr-monthDropdown-months')
                    ?.setAttribute('aria-label', 'Pilih bulan');
                calendar.querySelector('.numInput.cur-year')
                    ?.setAttribute('aria-label', 'Tahun');
                calendar.querySelector('.numInput.flatpickr-hour')
                    ?.setAttribute('aria-label', 'Jam');
                calendar.querySelector('.numInput.flatpickr-minute')
                    ?.setAttribute('aria-label', 'Menit');
            }

            if (
                (!showTodayButton && !canClearInFooter && !isDateTime)
                || typeof calendar.ownerDocument?.createElement !== 'function'
                || typeof calendar.appendChild !== 'function'
                || calendar.querySelector?.('.sanmal-date-picker__footer')
            ) {
                return;
            }

            const doc = calendar.ownerDocument;
            const footer = doc.createElement('div');
            footer.className = 'sanmal-date-picker__footer';

            if (showTodayButton) {
                const todayBtn = doc.createElement('button');
                todayBtn.type = 'button';
                todayBtn.className = 'sanmal-date-picker__footer-btn is-today';
                todayBtn.textContent = isDateTime ? 'Sekarang' : 'Hari ini';
                todayBtn.addEventListener('click', () => this.goToToday());
                footer.appendChild(todayBtn);
                this.todayButton = todayBtn;
            }

            if (canClearInFooter) {
                const clearBtn = doc.createElement('button');
                clearBtn.type = 'button';
                clearBtn.className = 'sanmal-date-picker__footer-btn is-clear';
                clearBtn.textContent = 'Bersihkan';
                clearBtn.addEventListener('click', () => {
                    this.restoreFocusOnClose = true;
                    this.clear();
                    this.instance?.close();
                });
                footer.appendChild(clearBtn);
                this.clearFooterButton = clearBtn;
            }

            if (isDateTime) {
                const doneBtn = doc.createElement('button');
                doneBtn.type = 'button';
                doneBtn.className = 'sanmal-date-picker__footer-btn is-done';
                doneBtn.textContent = 'Selesai';
                doneBtn.addEventListener('click', () => {
                    this.restoreFocusOnClose = true;
                    this.instance?.close();
                });
                footer.appendChild(doneBtn);
            }

            calendar.appendChild(footer);
        },

        goToToday() {
            if (!this.instance) {
                return;
            }

            const now = nowProvider();
            const today = normalizeLocalDate(now);
            const minDate = parseConstraintDate(config.minDate, 'minDate');
            const maxDate = parseConstraintDate(config.maxDate, 'maxDate');

            if (isOutsideConstraints(today, minDate, maxDate)) {
                return;
            }

            if (mode === 'datetime') {
                const currentMinute = new Date(now.getTime());
                currentMinute.setSeconds(0, 0);
                this.instance.setDate(currentMinute, true);

                return;
            }

            if (mode === 'single') {
                this.restoreFocusOnClose = true;
                this.instance.setDate(today, true);
                this.instance.close();

                return;
            }

            this.instance.jumpToDate?.(today, true);
            this.syncDayTabIndexes();
            this.focusDayForDate(today);
        },

        syncFooterState() {
            if (this.todayButton) {
                const today = normalizeLocalDate(nowProvider());
                const minDate = parseConstraintDate(config.minDate, 'minDate');
                const maxDate = parseConstraintDate(config.maxDate, 'maxDate');
                const outOfBounds = isOutsideConstraints(today, minDate, maxDate);

                this.todayButton.disabled = outOfBounds;
                this.todayButton.setAttribute('aria-disabled', outOfBounds ? 'true' : 'false');
            }

            if (this.clearFooterButton) {
                const isEmpty = !this.hasValue;
                this.clearFooterButton.disabled = isEmpty;
                this.clearFooterButton.setAttribute('aria-disabled', isEmpty ? 'true' : 'false');
            }
        },

        syncDayTabIndexes() {
            const calendar = this.instance?.calendarContainer;
            if (typeof calendar?.querySelectorAll !== 'function') {
                return;
            }

            const days = Array.from(calendar.querySelectorAll('.flatpickr-day'));
            if (days.length === 0) {
                return;
            }

            days.forEach((day) => day.setAttribute('tabindex', '-1'));

            const preferred = calendar.querySelector('.flatpickr-day.selected:not(.prevMonthDay):not(.nextMonthDay):not(.flatpickr-disabled)')
                ?? calendar.querySelector('.flatpickr-day.startRange:not(.prevMonthDay):not(.nextMonthDay):not(.flatpickr-disabled)')
                ?? calendar.querySelector('.flatpickr-day.today:not(.prevMonthDay):not(.nextMonthDay):not(.flatpickr-disabled)')
                ?? calendar.querySelector('.flatpickr-day:not(.prevMonthDay):not(.nextMonthDay):not(.flatpickr-disabled)')
                ?? calendar.querySelector('.flatpickr-day:not(.flatpickr-disabled)');

            preferred?.setAttribute('tabindex', '0');
        },

        focusInitialDay() {
            const calendar = this.instance?.calendarContainer;
            if (typeof calendar?.querySelector !== 'function') {
                return;
            }

            const target = calendar.querySelector('.flatpickr-day[tabindex="0"]')
                ?? calendar.querySelector('.flatpickr-day:not(.flatpickr-disabled)');
            target?.focus?.();
        },

        focusDayForDate(targetDate) {
            const calendar = this.instance?.calendarContainer;
            if (typeof calendar?.querySelectorAll !== 'function') {
                return;
            }

            const targetKey = formatDateOnly(targetDate);
            const days = Array.from(calendar.querySelectorAll('.flatpickr-day'));
            const match = days.find((day) => (
                day.dateObj instanceof Date
                && !day.classList?.contains('prevMonthDay')
                && !day.classList?.contains('nextMonthDay')
                && !day.classList?.contains('flatpickr-disabled')
                && formatDateOnly(day.dateObj) === targetKey
            )) ?? days.find((day) => (
                day.dateObj instanceof Date
                && !day.classList?.contains('flatpickr-disabled')
                && formatDateOnly(day.dateObj) === targetKey
            ));

            if (match) {
                days.forEach((day) => day.setAttribute('tabindex', '-1'));
                match.setAttribute('tabindex', '0');
                match.focus?.();
            }
        },

        handleCalendarKeydown(event) {
            const calendar = this.instance?.calendarContainer;
            if (!calendar || !this.isOpen) {
                return;
            }

            if (event.key === 'Escape') {
                event.preventDefault();
                event.stopPropagation?.();
                this.restoreFocusOnClose = true;
                this.instance?.close();

                return;
            }

            if (event.key === 'Tab') {
                const focusables = getFocusableElements(calendar);
                if (focusables.length === 0) {
                    return;
                }

                const activeIndex = focusables.indexOf(event.target);
                event.preventDefault();

                if (event.shiftKey) {
                    const prevIndex = activeIndex <= 0 ? focusables.length - 1 : activeIndex - 1;
                    focusables[prevIndex]?.focus?.();
                } else {
                    const nextIndex = activeIndex === -1 || activeIndex >= focusables.length - 1
                        ? 0
                        : activeIndex + 1;
                    focusables[nextIndex]?.focus?.();
                }

                return;
            }

            const dayTarget = event.target?.closest?.('.flatpickr-day')
                ?? (event.target?.classList?.contains?.('flatpickr-day') ? event.target : null);

            if (!dayTarget || !(dayTarget.dateObj instanceof Date)) {
                return;
            }

            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                if (!dayTarget.classList?.contains('flatpickr-disabled')) {
                    dayTarget.click?.();
                }

                return;
            }

            let nextDate = null;
            const currentDate = dayTarget.dateObj;

            switch (event.key) {
                case 'ArrowLeft':
                    nextDate = addDays(currentDate, -1);
                    break;
                case 'ArrowRight':
                    nextDate = addDays(currentDate, 1);
                    break;
                case 'ArrowUp':
                    nextDate = addDays(currentDate, -7);
                    break;
                case 'ArrowDown':
                    nextDate = addDays(currentDate, 7);
                    break;
                case 'Home': {
                    const mondayOffset = (currentDate.getDay() + 6) % 7;
                    nextDate = addDays(currentDate, -mondayOffset);
                    break;
                }
                case 'End': {
                    const mondayOffset = (currentDate.getDay() + 6) % 7;
                    nextDate = addDays(currentDate, 6 - mondayOffset);
                    break;
                }
                case 'PageUp':
                    nextDate = addMonthsClamped(currentDate, event.shiftKey ? -12 : -1);
                    break;
                case 'PageDown':
                    nextDate = addMonthsClamped(currentDate, event.shiftKey ? 12 : 1);
                    break;
                default:
                    return;
            }

            event.preventDefault();

            const minDate = parseConstraintDate(config.minDate, 'minDate');
            const maxDate = parseConstraintDate(config.maxDate, 'maxDate');

            if (isOutsideConstraints(nextDate, minDate, maxDate)) {
                return;
            }

            if (
                nextDate.getMonth() !== this.instance.currentMonth
                || nextDate.getFullYear() !== this.instance.currentYear
            ) {
                this.instance.jumpToDate?.(nextDate, true);
                this.syncDayTabIndexes();
            }

            this.focusDayForDate(nextDate);
        },

        initialDisplayValue() {
            if (mode === 'single' || mode === 'datetime') {
                return this.startValue;
            }

            if (this.startValue && this.endValue) {
                return buildDisplayText(this.startValue, this.endValue, 'range', { compact });
            }

            if (this.endValue) {
                return buildDisplayText('', this.endValue, 'range', { compact, endOnly: true });
            }

            return this.startValue;
        },

        syncInputTitle(instance = this.instance) {
            const input = instance?.input ?? this.$refs?.input;
            if (!input) {
                return;
            }

            if (this.hasInvalidInitialValue) {
                const rawTitle = mode === 'range' && this.startValue && this.endValue
                    ? `${this.startValue} – ${this.endValue}`
                    : (this.startValue || this.endValue);

                if (rawTitle) {
                    input.setAttribute('title', rawTitle);
                } else {
                    input.removeAttribute('title');
                }

                return;
            }

            const title = buildDisplayText(this.startValue, this.endValue, mode, {
                compact: false,
                endOnly: this.hasEndOnlyInitialValue,
            });

            if (title) {
                input.setAttribute('title', title);
            } else {
                input.removeAttribute('title');
            }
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

            const isSelectionComplete = mode === 'range'
                ? selectedDates.length === 2
                : selectedDates.length === 1;

            if ((hadInvalidInitialValue && !config.serverInvalid) || (config.serverInvalid && isSelectionComplete)) {
                instance.input.removeAttribute('aria-invalid');
                instance.input.removeAttribute('data-invalid');
            }

            const canApplyRangeAtomically = notify
                && mode === 'range'
                && typeof this.livewire?.$call === 'function'
                && config.rangeAction;

            this.writeHiddenValue(this.$refs.start, values.start, notify && !canApplyRangeAtomically);

            if (mode === 'range') {
                this.writeHiddenValue(this.$refs.end, values.end, notify && !canApplyRangeAtomically);

                if (canApplyRangeAtomically) {
                    this.livewire.$call(config.rangeAction, values.start, values.end);
                }
            }

            this.syncInputTitle(instance);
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
                    const nextValue = String(value ?? '');
                    if (
                        nextValue === this.startValue
                        && !this.hasInvalidInitialValue
                        && (!this.instance || datesMatchValues(this.instance.selectedDates, this.startValue, this.endValue, mode))
                    ) {
                        return;
                    }

                    this.startValue = nextValue;
                    this.syncFromLivewire();
                });

                if (typeof cleanup === 'function') {
                    this.livewireCleanups.push(cleanup);
                }
            }

            if (mode === 'range' && config.endModel) {
                const cleanup = wire.$watch(config.endModel, (value) => {
                    const nextValue = String(value ?? '');
                    if (
                        nextValue === this.endValue
                        && !this.hasInvalidInitialValue
                        && (!this.instance || datesMatchValues(this.instance.selectedDates, this.startValue, this.endValue, mode))
                    ) {
                        return;
                    }

                    this.endValue = nextValue;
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

            this.syncInputTitle(this.instance);
            this.syncDayTabIndexes();
            this.syncFooterState();
        },

        clear() {
            if (this.instance) {
                this.instance.clear();

                if (this.startValue || this.endValue || this.hasInvalidInitialValue || this.hasEndOnlyInitialValue) {
                    this.syncSelection([], true);
                }

                this.syncInputTitle(this.instance);
                this.syncDayTabIndexes();
                this.syncFooterState();
                this.instance.input.focus();

                return;
            }

            this.startValue = '';
            this.endValue = '';
            this.hasInvalidInitialValue = false;
            this.hasEndOnlyInitialValue = false;
            this.writeHiddenValue(this.$refs?.start, '', true);

            if (mode === 'range') {
                this.writeHiddenValue(this.$refs?.end, '', true);
            }

            this.syncInputTitle(null);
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

            if (this.calendarKeydownHandler) {
                this.instance?.calendarContainer?.removeEventListener?.('keydown', this.calendarKeydownHandler);
                this.calendarKeydownHandler = null;
            }

            if (this.repositionHandler && typeof window !== 'undefined') {
                window.removeEventListener('resize', this.repositionHandler);
                window.removeEventListener('scroll', this.repositionHandler, true);
                this.repositionHandler = null;
            }

            this.modalHost = null;

            this.livewireCleanups.forEach((cleanup) => cleanup());
            this.livewireCleanups = [];
            this.livewireBound = false;
            this.todayButton = null;
            this.clearFooterButton = null;

            const instance = this.instance;
            this.instance = null;
            instance?.destroy();
            this.isOpen = false;
            this.openedByKeyboard = false;
        },
    };
}

export default function datePicker(config = {}) {
    return createDatePicker(config);
}
