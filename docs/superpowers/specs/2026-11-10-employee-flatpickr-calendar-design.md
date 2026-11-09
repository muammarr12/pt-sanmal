# Employee Attendance Flatpickr Prototype — Design Specification

**Status:** Proposed for approval  
**Date:** 2026-11-10  
**Target:** Employee Attendance page (`/absensi`)  
**Implementation branch:** `feature/employee-flatpickr-calendar-prototype`

## 1. Intent

Replace the bespoke monthly date-grid modal on the Employee Attendance page with a Flatpickr-powered date picker, while retaining the existing compact Monday–Sunday weekly strip. The prototype validates whether Flatpickr can preserve the attendance calendar's day indicators, date-selection contract, responsive behavior, and SanMal light/dark visual language before the library is standardized across the application.

This is a focused prototype, not the rollout of the entire shared date/time component family.

## 2. Goals

- Use Flatpickr for the monthly date-selection surface.
- Keep the weekly seven-day strip as a custom Blade + Alpine/Livewire companion; it is not a Flatpickr mode.
- Preserve the existing `selectedDate` Livewire state and date-specific attendance content.
- Render monthly attendance indicators using the same `AttendanceCalendarService::indicatorsForRange()` data source as the weekly strip.
- Preserve the exact indicator mapping: `present`, `review`, `none`, and `null`. Do not infer absence from a missing record.
- Use Indonesian locale, Monday-first calendar layout, machine values in `Y-m-d`, and the `Asia/Makassar` attendance-date context.
- Respect the active SanMal light/dark theme without requiring picker reinitialization.
- Provide restrained interaction feedback and accessible keyboard/focus behavior.

## 3. Non-goals

- Do not introduce the full component family (`date-picker`, `date-range-picker`, `time-picker`, `month-picker`, `week-date-picker`) in this prototype.
- Do not refactor Admin date filters or Admin Daily Attendance in this phase.
- Do not change attendance classification, approval, correction, or clock-in/clock-out business rules.
- Do not change the weekly strip's server-side source of truth or introduce a second status-mapping implementation.
- Do not add a second date-picker library or use Flux Pro-only components.
- Do not add animation that changes layout geometry, delays date selection, or harms reduced-motion users.

## 4. Current implementation and constraints

- The Employee Attendance page is a Livewire 4 single-file component at `resources/views/pages/employee/⚡attendance.blade.php`.
- The parent owns `selectedDate`; the weekly strip and monthly picker must continue to update this same state.
- The page currently computes `weekCalendarDays` and `monthDays` using `AttendanceCalendarService`.
- `AttendanceCalendarService` maps daily status to:
  - `present` → `present`
  - `needs_review` → `review`
  - `no_record` → `none`
  - other → `null`
- `x-attendance.calendar-indicator` defines the existing visual and accessible labels for those indicator keys.
- The current `x-attendance.calendar` component renders both the weekly strip and a bespoke monthly modal.
- `resources/js/app.js` registers Alpine data components before Alpine (provided by Livewire) starts. Alpine must not be added a second time.
- `resources/css/app.css` exposes semantic SanMal tokens and a root `.dark` theme class. Picker styles must consume those tokens.
- Flatpickr is not currently a dependency in `package.json`.

## 5. Chosen approach

Use Flatpickr for the monthly date picker and retain the weekly strip as a custom companion component.

### Alternatives considered

1. **Keep the current custom monthly calendar.** Lowest implementation risk, but it duplicates calendar interaction and styling that the shared date/time component family is intended to standardize.
2. **Use Flatpickr for both weekly and monthly surfaces.** Rejected because Flatpickr's inline and week-selection modes do not provide the required horizontal seven-day navigation strip.
3. **Flatpickr monthly picker + custom weekly strip.** Selected. It uses Flatpickr for the calendar interaction while preserving the compact weekly navigation and its existing indicator data contract.

## 6. Interaction and visual contract

### Weekly strip

- Seven dates, Monday through Sunday, in one horizontal row.
- Previous/next controls shift exactly one week.
- Selecting a date updates `selectedDate` and the page's date-specific content.
- A Today action selects the current date in `Asia/Makassar`.
- A calendar action opens Flatpickr; selecting an arbitrary date moves the weekly strip to the week containing that date.
- Weekly indicators continue to come from `weekCalendarDays`, populated by `AttendanceCalendarService`.

### Monthly picker

- One standard Flatpickr single-date calendar popup.
- Indonesian locale, Monday as first day of week.
- Stored/selected date format is `Y-m-d`; visible labels remain Indonesian and human-readable.
- `onDayCreate` adds a marker for the date using the existing status map. Use DOM APIs and text/ARIA attributes; do not interpolate untrusted HTML.
- Marker labels must remain available to assistive technology. Color is supplementary and never the only status signal.
- When the displayed month changes, fetch the indicator map for the visible month range in one Livewire request, then update the client map and call `fp.redraw()`. Do not issue one request per date.
- Selecting a date calls the existing server-side date-selection action; the server validates the date and updates `selectedDate`.
- The Flatpickr instance must be destroyed cleanly when its Alpine component is removed. Prevent duplicate initialization across Livewire morphs.

### Theme and styling

- Use SanMal semantic variables for calendar surface, border, text, muted text, selected date, hover, focus, and status markers.
- Theme switching through the root `.dark` class must update an already-open picker without destroying/recreating the instance.
- Keep the Employee dialect's soft, rounded visual language; selected date uses the existing SanMal navy primary treatment.
- Avoid introducing a new palette or hardcoded light-only backgrounds.

### Motion and micro-interactions

- Week changes may use a short opacity/translate transition (approximately 140–180 ms) without changing row height or causing horizontal overflow.
- Picker open/close may use a subtle opacity + small vertical offset transition (approximately 120–160 ms).
- Day hover/pressed/selected states use restrained color and border transitions; selected state must remain immediately legible.
- Avoid spring/bounce motion, large scale effects, animated gradients, and motion that delays interaction.
- Under `prefers-reduced-motion: reduce`, disable non-essential transitions and transforms.

### Accessibility and responsive behavior

- Calendar trigger has a descriptive accessible name and exposes expanded/open state.
- Flatpickr supports keyboard navigation; focus indication uses `--sanmal-focus`.
- Escape closes the popup and focus returns to the trigger.
- Day markers include accessible status text; selected/today states are not conveyed by color alone.
- Touch targets should be at least 44px where practical.
- Verify no clipping at mobile viewport widths and no horizontal page overflow.

## 7. Data and timezone rules

- Server remains authoritative for attendance date validation and selection.
- All date-only values cross the Livewire/JavaScript boundary as `Y-m-d`.
- Do not use `toISOString()` to serialize a local calendar date; UTC conversion can shift the date.
- Use `RecordAttendance::DEFAULT_TIMEZONE` (`Asia/Makassar`) for today and server date calculations.
- Monthly indicator ranges should cover the calendar grid (Monday-aligned start through the 42nd day) and be returned as a compact date-to-status map.

## 8. Failure and lifecycle behavior

- If month indicator retrieval fails, retain the picker and selected date functionality; omit stale markers rather than displaying markers for the wrong month.
- Ignore out-of-order month responses if a user navigates quickly; only the latest visible month may update the marker map.
- Do not let a Livewire rerender create a second Flatpickr instance or orphan calendar DOM.
- Keep the existing weekly strip usable if JavaScript initialization fails; the picker enhancement must not break date-specific attendance content.

## 9. Acceptance criteria

- [ ] Employee can open the monthly picker and select any valid date.
- [ ] Selection updates the existing Livewire `selectedDate` and the date-specific page content.
- [ ] Weekly strip follows the selected date and still supports previous/next week and Today.
- [ ] Monthly markers match the existing weekly indicators for the same dates.
- [ ] Present, review, none, and null states preserve their existing semantics and accessible labels.
- [ ] Month navigation refreshes indicators by visible month range, not per day.
- [ ] Light and dark themes both render correctly, including when the theme changes while the picker is open.
- [ ] Keyboard, Escape, focus return, touch target, and reduced-motion behavior are verified.
- [ ] No date shifts occur around timezone boundaries in Asia/Makassar.
- [ ] Focused feature tests and frontend build pass; browser QA covers mobile, desktop, light, and dark.
- [ ] No Admin page or shared component-family rollout is included in this prototype.

## 10. Calls left to implementation

- Exact Flatpickr CSS override selectors and popup positioning, provided they satisfy the semantic-token and responsive contracts.
- Whether the month indicator request is initiated by `onMonthChange` or a small Alpine method invoked by that hook; it must be debounced/ordered and issue at most one request per displayed month.
- Exact animation easing/duration within the ranges above, with reduced-motion support.
