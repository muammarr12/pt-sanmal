# Employee Attendance Flatpickr Prototype Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Replace the Employee Attendance page's custom monthly date modal with a Flatpickr prototype that renders the existing AttendanceCalendarService indicators while retaining the weekly date strip.

**Architecture:** Keep the Livewire Employee Attendance SFC as the authoritative owner of `selectedDate` and indicator data. Add one focused Alpine integration module to own the Flatpickr instance lifecycle; use Flatpickr's `onDayCreate` hook for month markers and retain the existing Blade weekly strip. Do not generalize this into the full date/time component family yet.

**Tech Stack:** Laravel 13, Livewire 4, Alpine (bundled with Livewire), Blade, Vite, Tailwind CSS 4, Flatpickr 4.6.13.

**Spec:** `docs/superpowers/specs/2026-11-10-employee-flatpickr-calendar-design.md`

## Global Constraints

- Use `RecordAttendance::DEFAULT_TIMEZONE` (`Asia/Makassar`) for attendance-date calculations.
- Send date-only values as `Y-m-d`; do not serialize calendar dates with `toISOString()`.
- Preserve the exact AttendanceCalendarService indicator keys: `present`, `review`, `none`, and `null`.
- Alpine is provided by Livewire; do not install or initialize another Alpine runtime.
- Flatpickr styles must use SanMal semantic tokens and respond to the root `.dark` class without reinitialization.
- Respect `prefers-reduced-motion: reduce`.
- Do not change attendance domain logic, authorization, or the Employee page's other workflows.
- Keep the work on `feature/employee-flatpickr-calendar-prototype`; do not add it to PR #35.

## Review Focus

- **Month navigation races:** a slower response for an older month must not overwrite indicators for the currently visible month. Test that only the latest requested month is applied.
- **Empty and unknown status keys:** `none` and `null` must not be conflated; unknown keys must not create a marker.
- **Timezone boundaries:** date-only values near UTC midnight must remain the same `Y-m-d` in Asia/Makassar.
- **Livewire DOM morphs:** a picker instance must not be duplicated or orphan its calendar element after component updates.
- **Keyboard/reduced-motion:** Escape/focus return and reduced-motion behavior must remain usable without pointer input.

---

### Task 1: Add Flatpickr and an isolated Alpine adapter

**Files:**
- Modify: `package.json`
- Modify: `resources/js/app.js`
- Create: `resources/js/components/attendance-date-picker.js`
- Modify: `resources/css/app.css`

**Interfaces:**
- Produces Alpine data component `attendanceDatePicker(config)`.
- Config contains `selectedDate`, `indicators`, and the calendar trigger/input selectors or element references.
- Adapter owns exactly one Flatpickr instance and exposes `init()`, `open()`, `syncSelectedDate(date)`, `syncIndicators(month, indicators)`, and `destroy()`.

- [ ] **Step 1: Add dependency and locale imports**
  - Add Flatpickr `4.6.13` to application dependencies.
  - Import Flatpickr base CSS and the Indonesian locale module (`flatpickr/dist/l10n/id.js`).
  - Use the Indonesian locale object with `firstDayOfWeek: 1`; first-day configuration belongs inside the locale object, not as a top-level Flatpickr option.
  - Do not import `monthSelectPlugin` in this date-only prototype.

- [ ] **Step 2: Implement Alpine adapter lifecycle**
  - Initialize on Alpine component init and store the returned instance.
  - Configure `mode: 'single'`, `dateFormat: 'Y-m-d'`, `locale: { ...Indonesian, firstDayOfWeek: 1 }`, and `disableMobile: true` for consistent rendering.
  - Use `onDayCreate(dObj, dStr, fp, dayElem)`; derive the key with `fp.formatDate(dayElem.dateObj, 'Y-m-d')` and append a safe DOM marker based on the current date-to-status map.
  - Use `destroy()` during Alpine cleanup and guard against duplicate initialization.

- [ ] **Step 3: Add theme-aware Flatpickr styles**
  - Override calendar surface, border, text, hover, selected, today, focus, navigation, and marker styles with SanMal CSS variables.
  - Keep light/dark changes CSS-driven; do not reinitialize Flatpickr on theme changes.
  - Add restrained open/day/week transitions and disable non-essential motion under reduced-motion.

- [ ] **Step 4: Run focused frontend build**
  - Run: `npm run build`
  - Expected: Vite build succeeds and Flatpickr assets are included.

### Task 2: Connect the picker to Employee Attendance data

**Files:**
- Modify: `resources/views/pages/employee/⚡attendance.blade.php`
- Modify: `resources/views/components/attendance/calendar.blade.php`
- Test: `tests/Feature/AttendancePagesTest.php`

**Interfaces:**
- Livewire method: `calendarIndicatorsForMonth(string $month): array`, where `$month` is strict `Y-m` and the result is `array<string, string|null>` keyed by `Y-m-d`.
- Keep `selectCalendarDate(string $date)` as the server-authoritative selection action; validate a real date by strict `Y-m-d` parse/round-trip, then update `selectedDate` and invalidate the same computed state as today.
- Existing weekly strip continues to receive `weekCalendarDays`.

- [ ] **Step 1: Add feature tests for the month indicator payload**
  - Assert the returned map uses the same `AttendanceCalendarService` statuses as `weekCalendarDays`.
  - Assert invalid month input is rejected.
  - Assert a month payload includes the Monday-aligned 42-day calendar grid.
  - Assert malformed/nonexistent date selection is rejected and a valid arbitrary date updates `selectedDate` and the weekly strip's week.

- [ ] **Step 2: Implement server month-range retrieval**
  - Validate the month parameter with exact `Y-m` parse/round-trip.
  - Calculate the first Monday on/before the month start and the inclusive end 41 days later.
  - Return `attendanceIndicatorsForRange()` for that range; do not calculate statuses per date and do not mutate selected-date state while fetching a month map.

- [ ] **Step 3: Replace the custom monthly modal with Flatpickr trigger**
  - Remove the bespoke month-grid markup and its open/close/shift/`monthDays` state that is no longer needed.
  - Retain the weekly strip and existing `selectedDate` state.
  - Configure Flatpickr's `onChange` to call `selectCalendarDate(date)`.
  - Configure `onMonthChange` to request one month-range indicator map, then redraw the picker.
  - Apply only the latest month response; an older response must not replace markers for the current visible month.
  - Synchronize external Livewire date changes into the Flatpickr instance without dispatching a second selection.

- [ ] **Step 4: Verify feature tests**
  - Run: `php artisan test tests/Feature/AttendancePagesTest.php`
  - Expected: all attendance page tests pass, including the new date-picker and indicator assertions.

### Task 3: Browser QA and prototype acceptance

**Files:**
- Modify: `tests/Feature/AttendancePagesTest.php` only if QA exposes a missing server-rendered contract.
- Optional create: `e2e/employee-attendance-calendar.spec.js` if the existing Playwright setup supports authenticated employee fixtures.

- [ ] **Step 1: Run focused static checks**
  - Run: `vendor/bin/pint --test`
  - Run: `vendor/bin/phpstan analyse --no-progress` for touched PHP files using the repository's configured command.
  - Run: `npm run build`.

- [ ] **Step 2: Verify browser behavior**
  - Desktop and mobile viewport: open picker, select date, navigate months, use Today and week navigation.
  - Light and dark theme: inspect closed and open picker; toggle theme while open.
  - Keyboard: Tab to trigger, Enter/Space to open, arrows to navigate, Enter to select, Escape to close and return focus.
  - Motion: emulate reduced motion and confirm transitions are suppressed.
  - Data: compare markers between weekly strip and monthly picker for present/review/none dates.

- [ ] **Step 3: Record prototype findings**
  - Document any Flatpickr limitations, accessibility gaps, responsive issues, and required shared adapter changes.
  - Do not promote the component family or refactor Admin pages until the user accepts the prototype.

- [ ] **Step 4: Commit**
  ```bash
  git add package.json resources/js/app.js resources/js/components/attendance-date-picker.js resources/css/app.css resources/views/pages/employee/⚡attendance.blade.php resources/views/components/attendance/calendar.blade.php tests/Feature/AttendancePagesTest.php
  git commit -m "feat: prototype employee attendance flatpickr calendar"
  ```

## Scope guard

This plan intentionally stops after a validated Employee prototype. The future shared component family (single date, range, time, month, and week strip) and Admin integrations require a separate follow-up plan based on prototype findings.
