# Employee Attendance Flatpickr Prototype Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Validate one Flatpickr selection engine with weekly and monthly presentations on Employee Attendance, while preserving the current weekly strip as a working fallback until the new weekly presentation is accepted.

**Architecture:** Livewire remains authoritative for `selectedDate` and attendance indicator data. One Alpine adapter owns one Flatpickr instance. The monthly presentation uses Flatpickr's standard grid and `onDayCreate`; the experimental weekly presentation is a thin presentation adapter driven by the same instance's public methods. The current weekly strip remains intact as a fallback and must not be removed during the feasibility phase.

**Tech Stack:** Laravel 13, Livewire 4, Alpine (bundled with Livewire), Blade, Vite, Tailwind CSS 4, Flatpickr 4.6.13.

**Spec:** `docs/superpowers/specs/2026-11-10-employee-flatpickr-calendar-design.md`

## Global Constraints

- Use `RecordAttendance::DEFAULT_TIMEZONE` (`Asia/Makassar`) for attendance-date calculations.
- Send date-only values as `Y-m-d`; do not serialize calendar dates with `toISOString()`.
- Preserve the shared AttendanceCalendarService indicator keys: `present`, `review`, `permission`, `leave`, `sick`, `overtime`, `none`, and `null`.
- `none` and `null` must not be conflated.
- Alpine is provided by Livewire; do not install or initialize another Alpine runtime.
- Flatpickr styles must use SanMal semantic tokens and respond to the root `.dark` class without reinitialization.
- Respect `prefers-reduced-motion: reduce`.
- Do not change attendance domain logic, authorization, or the Employee page's other workflows.
- Keep the work on `feature/employee-flatpickr-calendar-prototype`; do not add it to PR #35.
- **Do not delete, replace, or destructively refactor the current weekly strip in this prototype.** Preserve it as a rollback/fallback until the new weekly adapter passes acceptance.
- Do not use Flatpickr private internals or DOM surgery to manufacture a weekly mode. If public APIs are insufficient, retain the old strip.

## Review Focus

- **Feasibility first:** establish that the weekly adapter can use the same Flatpickr instance through documented public APIs. The official `weekSelectPlugin` selects an entire week and is not a seven-day strip.
- **Single state:** no independent selected-date store in the weekly adapter; all selection changes pass through Flatpickr and the existing Livewire action.
- **Month navigation races:** a slower response for an older month must not overwrite indicators for the currently visible month.
- **Empty and unknown status keys:** `none` and `null` must not be conflated; unknown keys must not create a marker.
- **Timezone boundaries:** date-only values near UTC midnight must remain the same `Y-m-d` in Asia/Makassar.
- **Livewire DOM morphs:** a picker instance must not be duplicated or orphan its calendar element after component updates.
- **Fallback integrity:** existing weekly strip remains usable and unchanged until the new presentation is explicitly accepted.
- **Keyboard/reduced-motion:** Escape/focus return and reduced-motion behavior must remain usable without pointer input.

---

### Task 1: Inspect the existing calendar and prove the weekly adapter seam

**Files:**
- Read: `resources/views/pages/employee/⚡attendance.blade.php`
- Read: `resources/views/components/attendance/calendar.blade.php`
- Read: `resources/views/components/attendance/calendar-indicator.blade.php`
- Read: `resources/js/app.js`
- Read: `resources/css/app.css`

- [x] **Step 1: Record the existing fallback contract**
  - Identify the exact current weekly-strip markup, navigation handlers, indicator source, selected-date binding, and CSS dependencies.
  - Record which existing markup/state must remain untouched for fallback.
  - Do not remove the current weekly strip or its supporting state.

- [x] **Step 2: Validate Flatpickr's public extension surface**
  - Confirm the instance methods used by the adapter are documented public methods: `setDate`, `jumpToDate`, `changeMonth`, `redraw`, and `destroy` where applicable.
  - Use `onChange`, `onMonthChange`, `onYearChange`, `onDayCreate`, `onReady`, and `onDestroy` hooks as needed.
  - Do not use private implementation details such as `buildDays`, private DOM fields, or monkey-patching.
  - Prototype week navigation and date selection with a single instance. If this requires a second selection state or undocumented internals, mark the approach infeasible and stop the new weekly adapter work; preserve the old strip.

- [x] **Step 3: Document the feasibility decision**
  - Record the adapter seam, public methods/hooks used, and any limitation in the spec or a short implementation note.
  - Continue to Task 2 only if the weekly adapter is feasible without private internals. The monthly Flatpickr prototype may still proceed if only the weekly adapter is infeasible.

### Task 2: Add Flatpickr and an isolated Alpine adapter

**Files:**
- Modify: `package.json`
- Modify: `resources/js/app.js`
- Create: `resources/js/components/attendance-date-picker.js`
- Modify: `resources/css/app.css`

**Interfaces:**
- Produces Alpine data component `attendanceDatePicker(config)`.
- Config contains the initial `selectedDate`, indicator map, and Livewire callbacks/element references.
- Adapter owns exactly one Flatpickr instance and exposes narrowly scoped methods for open/close, selected-date synchronization, week navigation, indicator synchronization, and cleanup.
- The adapter must not own attendance business rules or a second authoritative selected-date value.

- [x] **Step 1: Add dependency and locale imports**
  - Add Flatpickr `4.6.13` to application dependencies.
  - Import Flatpickr base CSS and the Indonesian locale module (`flatpickr/dist/l10n/id.js`).
  - Use the Indonesian locale object with `firstDayOfWeek: 1`; first-day configuration belongs inside the locale object, not as a top-level Flatpickr option.
  - Do not import `weekSelectPlugin` as a substitute for the seven-day strip.

- [x] **Step 2: Implement one-instance lifecycle**
  - Initialize on Alpine component init and store the returned instance.
  - Configure `mode: 'single'`, `dateFormat: 'Y-m-d'`, Indonesian locale, and `disableMobile: true` for consistent rendering.
  - Guard against duplicate initialization.
  - Destroy the instance during Alpine cleanup and ensure Livewire morphs do not orphan calendar DOM.

- [x] **Step 3: Implement monthly markers**
  - Use `onDayCreate(dObj, dStr, fp, dayElem)`; derive the key with `fp.formatDate(dayElem.dateObj, 'Y-m-d')`.
  - Append a safe DOM marker based on the shared date-to-status map.
  - Preserve distinct `present`, `review`, `permission`, `leave`, `sick`, `overtime`, `none`, and `null` semantics; unknown keys create no marker.
  - Use accessible status text; do not rely on color alone.

- [x] **Step 4: Implement the weekly presentation adapter only if Task 1 passed**
  - Render a seven-day row as presentation markup, not as a second calendar engine.
  - Derive the visible week from the Flatpickr instance's current selected date.
  - Selecting a day calls `fp.setDate(...)` and then the existing Livewire selection callback.
  - Previous/next week controls move exactly seven calendar days and synchronize the Flatpickr instance using public methods.
  - Opening the monthly grid and selecting a date updates the weekly row to the corresponding week.
  - Keep the legacy weekly strip available through an isolated fallback branch or temporary QA switch.
  - If synchronization becomes brittle, revert only the experimental weekly adapter and continue with the legacy strip.

- [x] **Step 5: Add theme-aware Flatpickr styles**
  - Override calendar surface, border, text, hover, selected, today, focus, navigation, and marker styles with SanMal CSS variables.
  - Keep light/dark changes CSS-driven; do not reinitialize Flatpickr on theme changes.
  - Add restrained transitions and disable non-essential motion under reduced-motion.
  - Avoid changing shared styles outside the picker scope.

- [x] **Step 6: Run focused frontend build**
  - Run: `npm run build`
  - Expected: Vite build succeeds and Flatpickr assets are included.
  - Verified locally on 2026-11-10: `npm run test:js` passed 11/11 tests; `npm run build` completed successfully in 6.85s; `npm install` reported 0 vulnerabilities.

### Task 3: Connect the picker to Employee Attendance data

**Files:**
- Modify: `resources/views/pages/employee/⚡attendance.blade.php`
- Modify: `resources/views/components/attendance/calendar.blade.php`
- Test: `tests/Feature/AttendancePagesTest.php`

**Interfaces:**
- Livewire method: `calendarIndicatorsForMonth(string $month): array`, where `$month` is strict `Y-m` and the result is `array<string, string|null>` keyed by `Y-m-d`.
- Keep `selectCalendarDate(string $date)` as the server-authoritative selection action; validate a real date by strict `Y-m-d` parse/round-trip, then update `selectedDate` and invalidate the same computed state as today.
- Existing weekly strip continues to receive `weekCalendarDays` unchanged.

- [x] **Step 1: Add feature tests for the month indicator payload**
  - Assert the returned map uses the same `AttendanceCalendarService` statuses as `weekCalendarDays`.
  - Assert invalid month input is rejected.
  - Assert a month payload includes the Monday-aligned 42-day calendar grid.
  - Assert malformed/nonexistent date selection is rejected and a valid arbitrary date updates `selectedDate` and the visible week.

- [x] **Step 2: Implement server month-range retrieval**
  - Validate the month parameter with exact `Y-m` parse/round-trip.
  - Calculate the first Monday on/before the month start and the inclusive end 41 days later.
  - Return `attendanceIndicatorsForRange()` for that range; do not calculate statuses per date and do not mutate selected-date state while fetching a month map.

- [x] **Step 3: Connect selection and month indicators**
  - Configure Flatpickr's `onChange` to call `selectCalendarDate(date)`.
  - Configure `onMonthChange`/initialization to request one month-range indicator map, then redraw the picker.
  - Apply only the latest month response; an older response must not replace markers for the currently visible month.
  - Synchronize external Livewire date changes into the same Flatpickr instance without dispatching a second selection.
  - Keep the existing weekly strip functional and unchanged while the new presentation is evaluated.

- [x] **Step 4: Verify feature tests**
  - Run: `php artisan test tests/Feature/AttendancePagesTest.php`
  - Expected: all attendance page tests pass, including the new date-picker and indicator assertions.

### Task 4: Browser QA and prototype decision

**Files:**
- Modify: `tests/Feature/AttendancePagesTest.php` only if QA exposes a missing server-rendered contract.
- Optional create: `e2e/employee-attendance-calendar.spec.js` if the existing Playwright setup supports authenticated employee fixtures.
- Update: this spec with the feasibility outcome and final decision.

- [ ] **Step 1: Run focused static checks**
  - Run: `vendor/bin/pint --test`
  - Run: `vendor/bin/phpstan analyse --no-progress` for touched PHP files using the repository's configured command.
  - Run: `npm run build`.

- [ ] **Step 2: Verify browser behavior**
  - Desktop and mobile viewport: open picker, select date, navigate months, use Today and week navigation.
  - Light and dark theme: inspect closed and open picker; toggle theme while open.
  - Keyboard: Tab to trigger, Enter/Space to open, arrows to navigate, Enter to select, Escape to close and return focus.
  - Motion: emulate reduced motion and confirm transitions are suppressed.
  - Data: compare markers between weekly strip and monthly picker for present/review/permission/leave/sick/overtime/none dates; confirm null/unknown values do not create misleading markers.
  - Verify the legacy weekly strip remains available as a fallback.

- [ ] **Step 3: Record prototype findings and choose**
  - If the new weekly presentation passes all criteria, document it as the preferred presentation while retaining the old strip until the user approves removal.
  - If it fails or needs private internals, keep the old weekly strip and document the exact limitation; do not force the adapter.
  - Do not promote the component family or refactor Admin pages until the user accepts the prototype.

- [ ] **Step 4: Commit**
  ```bash
  git add package.json resources/js/app.js resources/js/components/attendance-date-picker.js resources/css/app.css resources/views/pages/employee/⚡attendance.blade.php resources/views/components/attendance/calendar.blade.php tests/Feature/AttendancePagesTest.php docs/superpowers/specs/2026-11-10-employee-flatpickr-calendar-design.md
  git commit -m "feat: prototype employee attendance flatpickr calendar"
  ```

## Scope guard

This plan intentionally stops after a validated Employee prototype. The future shared component family (single date, range, time, month, and week strip) and Admin integrations require a separate follow-up plan based on prototype findings. The existing weekly strip is not to be removed as part of this plan.


### Task 2 implementation checkpoint — 2026-11-10

Implemented and committed:
- Pinned `flatpickr@4.6.13` in `package.json` and `package-lock.json`.
- Registered the adapter through the existing Livewire-provided Alpine lifecycle; no second Alpine runtime.
- Added `attendanceDatePicker(config)` with one-instance guard, public Flatpickr methods, date-only UTC week derivation, status marker rendering, synchronization, and destroy cleanup.
- Imported Flatpickr base CSS and added SanMal token-based light/dark styles with reduced-motion handling.
- Added Node's built-in test suite for the adapter contract and wired `npm run test:js` into `tests.yml`.

**Local verification passed (2026-11-10):** `npm run test:js` passed 11/11 tests; `npm run build` completed successfully in 6.85s; `npm install` reported 0 vulnerabilities. Laravel Fonts emitted a non-blocking notice because optional `fontaine` is not installed. The CI JavaScript component-test step also passed. The overall CI run remains red because the MariaDB test stage reports 8 failures in existing `AdminAttendancePageTest`/`DashboardTest` assertions (474 passed, 2 skipped); these are outside this Employee calendar prototype and are not attributed to the adapter. Browser QA remains Task 4.


### Task 3 implementation checkpoint — 2026-11-10

Implemented and committed on `feature/employee-flatpickr-calendar-prototype`:
- Added the Livewire `#[Json]` action `calendarIndicatorsForMonth(string $month): array`. It strictly parses `Y-m`, calculates a Monday-aligned 42-day grid in `RecordAttendance::DEFAULT_TIMEZONE`, and delegates all status calculation to the existing `AttendanceCalendarService`.
- Hardened `selectCalendarDate()` with strict `Y-m-d` parse/error/round-trip validation. Valid dates outside the old 42-day grid now update `selectedDate`, `calendarMonth`, and the existing computed-state invalidation; malformed and impossible dates return 422.
- Enabled the Flatpickr presentation only on Employee Attendance. The existing weekly strip and monthly dialog markup remain intact behind a reversible prototype/fallback switch.
- Connected initial month loading and Flatpickr month/year hooks to the JSON action. Requests are deduplicated per month, stale responses are ignored, and returning to an already-loaded month invalidates an in-flight request for another month.
- The picker subtree uses `wire:ignore` so Livewire polling cannot remove Flatpickr-generated DOM. `bindLivewire()` watches `selectedDate` and WITA `todayDate`, listens for `attendance-recorded`, and unregisters all listeners on destroy. Clock-in/out dispatch that event so the visible month map is refreshed after a successful attendance mutation.
- External Livewire `selectedDate` changes synchronize into the same Flatpickr instance with `triggerChange: false`; failed indicator retrieval clears markers and shows a non-blocking message while date selection remains available.
- The weekly row and monthly markers use the shared status vocabulary: `present`, `review`, `permission`, `leave`, `sick`, `overtime`, `none`, and `null`. Unknown keys are omitted; `none` remains distinct from `null`.
- Added a visible native month button containing the Indonesian month/year label and calendar icon. The Flatpickr popup is positioned against that button and exposes dialog/expanded semantics without redundant combobox behavior. Native Space/Enter activation, Escape close/focus return, and the reversible legacy-calendar switch remain available. Switching to the hidden legacy branch suppresses focus return to the now-hidden trigger and moves focus to the newly visible switch.

**CI verification (run #2240, commit `2a7ce0a38af84e2d00a987ac1c0d1d4bcd363cf6`):**
- JavaScript adapter tests: 23/23 passed.
- Pint formatting check: passed.
- Vite production build (run by `composer setup`): passed in 0.965s.
- `AttendancePagesTest` passed as part of the full SQLite suite, including the month payload, strict date/NUL validation, arbitrary-date selection, and fallback-switch tests.
- The CI gate remains red before MariaDB-wide/static-analysis stages because the existing Admin attendance regression gate has 1 failure (50 passed), and the full SQLite suite reports 8 Admin/Dashboard failures (479 passed, 2 skipped). No `AttendancePagesTest` failures were reported.
- Browser QA remains Task 4; the PR remains draft and must not be merged before that review.


### Task 3 verification follow-up — 2026-11-10

- CI run #2245 exposed one JavaScript test expectation error in `binds Livewire date, today, and attendance-recorded updates with cleanup`: the test changed the selected date into another month (which correctly loads that month's indicators) and then dispatched `attendance-recorded` (which correctly forces a second fresh request). The assertion incorrectly expected one total request.
- Updated the test to assert both distinct refresh paths: one request after cross-month Livewire date synchronization, then a second request after `attendance-recorded`. No production behavior was changed.
- Follow-up commit: `29582bb0869f1b47b1eff5be46ac519d72a51fe4`.
- CI run #2246: JavaScript adapter tests **26/26 passed**; changed-PHP Pint check **passed**; `AttendancePagesTest` **passed** in the SQLite suite, including the new calendar payload and strict date-selection tests.
- CI remains red on unrelated Admin/Dashboard baseline assertions: MariaDB focused `AdminAttendancePageTest` has 1 failure (50 passed), caused by the existing assertion at line 924 expecting `px-2 py-3 sm:py-2`; full SQLite suite reports 8 Admin/Dashboard failures (479 passed, 2 skipped). No Employee `AttendancePagesTest` failures were reported.
- Task 3 implementation and its focused Employee feature tests are complete. Task 4 browser QA remains open; PR #36 must stay draft and unmerged until browser QA and explicit prototype approval.


### Calendar behavior hardening checkpoint — 2026-11-10

Implemented follow-up behavior in the Employee prototype:
- Flatpickr `maxDate` is initialized and reactively updated from the server-provided WITA `todayDate`.
- Future dates are disabled in the week strip and rejected by both `selectDate()` and `selectCalendarDate()`.
- Next-week navigation is disabled once the selected week reaches the current WITA week; the server action also rejects attempts to advance into a future week.
- Date synchronization now uses `setDate()` plus public `jumpToDate()` so the selected date, visible month, and indicator request remain aligned.
- The Today action follows the same synchronization path.
- The month/year trigger is one content-sized button with the calendar icon inside it. Weekly navigation buttons sit at the far left/right of the seven-day row, and Today remains in the header.
- Flatpickr month/weekday labels use the official Indonesian locale pack; the trigger month uses `Intl.DateTimeFormat('id-ID')`. The fallback explicitly applies Carbon locale `id` to month and weekday labels without changing the application-wide locale.
- The month trigger's visible and accessible labels are synchronized after user selection and external Livewire date changes.
- Attendance markers are larger and outlined while preserving the shared status tokens (`present`, `review`, `permission`, `leave`, `sick`, `overtime`, `none`, `null`) and the `none`/`null` distinction.
- Added JS regression coverage for date limits, week boundaries, visible-month synchronization, and Today; added Livewire feature coverage for future-date rejection and future-week navigation.
- Outside-click dismissal remains on Flatpickr's native behavior pending real-browser reproduction; do not add a competing global listener without evidence.

**Verification status (CI #2260):** JavaScript adapter tests passed 31/31; Pint formatting passed; `AttendancePagesTest` (including the new future-date and week-boundary cases) passed in the SQLite run. The MariaDB-focused Admin regression stage remains blocked by the known unrelated `AdminAttendancePageTest.php:924` assertion (`px-2 py-3 sm:py-2`, 50 passed / 1 failed); the full SQLite run also reports the existing Admin/Dashboard baseline failures. CI #2261 is running against the final compact-trigger CSS adjustment. Browser QA is still required for outside-click/touch dismissal, popup positioning, light/dark contrast, and responsive interaction. Keep PR #36 in Draft.


**Prototype UX and locale alignment (PR #37 parity):**
- Replaced the generated Flatpickr alt input with one native month button containing the month/year label and calendar icon.
- Moved previous/next week controls to the far edges of the seven-day strip; kept Today in the header. The legacy fallback and Flatpickr presentation now share the same header/strip hierarchy.
- Kept Indonesian localization explicit in Flatpickr (`Indonesian` locale, Monday-first), JavaScript month/weekday formatting (`id-ID`), and Employee Livewire fallback labels (Carbon `id`).
- Added tests for Indonesian month names, locale weekday names, selected-date synchronization, and accessible native-button trigger semantics.
