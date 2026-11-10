# Employee Attendance Flatpickr Prototype — Design Specification

**Status:** Prototype approved for isolated validation  
**Date:** 2026-11-10  
**Target:** Employee Attendance page (`/absensi`)  
**Implementation branch:** `feature/employee-flatpickr-calendar-prototype`

## 1. Intent

Validate a consistent date-selection experience based on one Flatpickr instance, with two presentations:

- **Weekly presentation:** a compact horizontal seven-day strip.
- **Monthly presentation:** Flatpickr's standard month grid with attendance indicators.

The existing weekly strip must remain intact as a fallback until the Flatpickr-backed weekly presentation has passed functional, accessibility, responsive, and visual QA. This prototype must not remove or destructively refactor the current strip before that decision.

This is a focused Employee prototype, not the rollout of the entire shared date/time component family.

## 2. Goals

- Evaluate whether one Flatpickr instance can own selected-date and calendar-navigation state for both weekly and monthly presentations.
- Preserve the existing weekly strip unchanged as a fallback during the experiment.
- Build the new weekly presentation as a thin presentation adapter over Flatpickr's public instance API; do not create a second independent date-selection engine.
- Use Flatpickr's standard monthly grid and `onDayCreate` for monthly attendance markers.
- Preserve the existing `selectedDate` Livewire state and date-specific attendance content.
- Use the same `AttendanceCalendarService::indicatorsForRange()` data source for both presentations.
- Preserve the shared indicator vocabulary: `present`, `review`, `permission`, `leave`, `sick`, `overtime`, `none`, and `null`. `none` means no record for today/past; future dates without an approved schedule use `null`. Do not infer absence from a missing record.
- Use Indonesian locale, Monday-first calendar layout, machine values in `Y-m-d`, and the `Asia/Makassar` attendance-date context.
- Respect the active SanMal light/dark theme without requiring picker reinitialization.

## 3. Non-goals

- Do not introduce the full component family (`date-picker`, `date-range-picker`, `time-picker`, `month-picker`, `week-date-picker`) in this prototype.
- Do not refactor Admin date filters or Admin Daily Attendance in this phase.
- Do not change attendance classification, approval, correction, or clock-in/clock-out business rules.
- Do not change the weekly strip's server-side source of truth or introduce a second status-mapping implementation.
- Do not add a second date-picker library or use Flux Pro-only components.
- Do not modify Flatpickr private internals such as `buildDays`, `daysContainer` internals, or private navigation implementation to force a weekly mode.
- Do not delete the existing weekly strip until the new presentation is accepted.

## 4. Current implementation and constraints

- The Employee Attendance page is a Livewire 4 single-file component at `resources/views/pages/employee/⚡attendance.blade.php`.
- The parent owns `selectedDate`; all calendar presentations must ultimately update this same state.
- The page currently computes `weekCalendarDays` and `monthDays` using `AttendanceCalendarService`.
- `AttendanceCalendarService` maps daily status to the shared indicator vocabulary:
  - `present` → `present`
  - `needs_review` → `review`
  - approved permission → `permission`
  - approved leave → `leave`
  - approved sick leave → `sick`
  - approved scheduled overtime on a future no-record date → `overtime`
  - `no_record` → `none` for today/past; future no-record dates without an approved schedule → `null`
  - other → `null`
- `x-attendance.calendar-indicator` defines the existing visual and accessible labels for those indicator keys.
- The current `x-attendance.calendar` component renders the weekly strip and a bespoke monthly modal. The weekly strip is the fallback and must remain available throughout this prototype.
- `resources/js/app.js` registers Alpine data components before Alpine (provided by Livewire) starts. Alpine must not be added a second time.
- `resources/css/app.css` exposes semantic SanMal tokens and a root `.dark` theme class. Picker styles must consume those tokens.
- Flatpickr is not currently a dependency in `package.json`.

## 5. Architecture decision

### One selection engine, two presentations, one legacy fallback

**Canonical experimental engine:** one Flatpickr instance in single-date mode. It owns the selected date and month navigation state. Livewire remains authoritative for validation and page data.

**Presentation A — weekly:** a horizontal seven-day presentation. It may be custom Blade/Alpine markup, but it must be a thin adapter driven by the Flatpickr instance's selected date and public methods. Selecting a day calls `fp.setDate(...)`; changing week moves the instance's view/selection through public methods such as `jumpToDate` and/or `setDate`. Do not keep an independent selected-date state or duplicate date-selection business logic.

**Presentation B — monthly:** Flatpickr's standard month grid. `onDayCreate` adds markers from the shared date-to-status map. The same Flatpickr instance is shown/hidden or presented inline as appropriate; do not instantiate a second Flatpickr instance for the monthly view.

**Fallback — existing weekly strip:** preserve the current Blade/Livewire strip and its behavior unchanged during validation. It must remain possible to switch back to it if the new weekly adapter proves brittle or incomplete. Do not remove its markup, styles, or supporting state as part of the initial experiment.

### Flatpickr capability boundary

- Flatpickr has no native horizontal seven-day strip presentation.
- Its official `weekSelectPlugin` selects a whole week; it is not equivalent to selecting one date from a seven-day strip.
- The plugin lifecycle and public instance API provide extension points for a separate presentation adapter.
- The prototype must use documented public hooks/methods. If the weekly adapter requires private internals, brittle DOM surgery, duplicated date calculations, or a second selection state, treat that as a failed feasibility test and retain the old strip.

### Alternatives considered

1. **Keep the current custom weekly and monthly calendars.** Safest fallback, but it does not validate the desired shared date engine.
2. **Use Flatpickr's weekSelectPlugin as the weekly strip.** Rejected; it selects an entire week, not an individual day in a seven-day row.
3. **One Flatpickr instance with weekly and monthly presentations, preserving the old strip as fallback.** Selected for prototype validation. It tests the desired architecture without risking the working experience.

## 6. Interaction and visual contract

### New weekly presentation

- Seven dates, Monday through Sunday, in one horizontal row.
- Previous/next controls shift exactly one week.
- Selecting a date updates Flatpickr's selected date and then the existing server-authoritative Livewire selection action.
- A Today action selects the current date in `Asia/Makassar`.
- Opening the monthly presentation shows the same selected date and current month.
- Selecting a date in the monthly grid updates the weekly presentation to the week containing that date.
- Weekly indicators come from the same server-provided date-to-status map as monthly markers.
- The weekly presentation must not implement a second independent date parser, selected-date store, or status mapper.

### Existing weekly fallback

- Preserve the current strip's markup, behavior, indicator rendering, and navigation while the new presentation is being tested.
- Keep it reachable through a temporary prototype switch/variant or a clearly isolated fallback branch.
- Do not ship two competing strips simultaneously in the final accepted UI; the fallback is a development/rollback safety net, not a permanent duplicate.

### Monthly presentation

- One standard Flatpickr single-date calendar grid.
- Indonesian locale (`id-ID` / Flatpickr `Indonesian`), Monday as first day of week. Month names and weekday labels in both prototype and fallback are explicitly Indonesian.
- Stored/selected date format is `Y-m-d`; visible labels remain Indonesian and human-readable.
- `onDayCreate` adds a marker for the date using the shared status map. Use DOM APIs and text/ARIA attributes; do not interpolate untrusted HTML.
- Marker labels remain available to assistive technology. Color is supplementary and never the only status signal.
- Month navigation requests the indicator map for the visible month range in one Livewire request; update the map and call `fp.redraw()`. Do not issue one request per date.
- Selecting a date calls the existing server-side date-selection action; the server validates the date and updates `selectedDate`.
- Destroy the Flatpickr instance cleanly when its Alpine component is removed. Prevent duplicate initialization across Livewire morphs.

### Date boundary and navigation contract

- The server-provided `todayDate` in `RecordAttendance::DEFAULT_TIMEZONE` (`Asia/Makassar`) is the inclusive maximum selectable date.
- Every historical date through WITA today remains selectable. Future dates are disabled in Flatpickr and the weekly presentation, and both Livewire selection actions reject future values.
- The weekly presentation is derived from the selected date, not from the month currently visible in Flatpickr.
- Previous-week navigation remains available. Next-week navigation is available only when the next Monday is not later than WITA today; it is disabled at the current week.
- The Today action and external Livewire selected-date synchronization update both the selected date and Flatpickr's visible month through public instance APIs (`setDate` and `jumpToDate`).
- The month trigger is one content-sized native button containing the localized month/year label and calendar icon. It uses a dialog popup relationship without redundant combobox semantics.
- Attendance markers retain the shared `present`, `review`, `permission`, `leave`, `sick`, `overtime`, `none`, and `null` semantics. Small markers are enlarged and outlined for clearer contrast in light and dark themes.
- Outside-click dismissal must retain Flatpickr's native behavior. Do not add a second document-level dismissal listener unless browser reproduction proves the native behavior fails.

### Theme and styling

- Use SanMal semantic variables for calendar surface, border, text, muted text, selected date, hover, focus, and status markers.
- Theme switching through the root `.dark` class updates an already-open picker without destroying/recreating the instance.
- Keep the existing SanMal soft, rounded visual language; do not introduce a new palette or hardcoded light-only backgrounds.

### Motion and accessibility

- Week changes may use a short opacity/translate transition (approximately 140–180 ms) without changing row height or causing horizontal overflow.
- Picker open/close may use a subtle opacity + small vertical offset transition (approximately 120–160 ms).
- Respect `prefers-reduced-motion: reduce`.
- Calendar trigger has a descriptive accessible name and exposes expanded/open state.
- Keyboard navigation and focus indication must remain visible.
- Escape closes the popup and focus returns to the trigger.
- Day markers include accessible status text; selected/today states are not conveyed by color alone.
- Touch targets should be at least 44px where practical.
- Verify no clipping at mobile viewport widths and no horizontal page overflow.

## 7. Data and timezone rules

- Server remains authoritative for attendance date validation and selection.
- All date-only values cross the Livewire/JavaScript boundary as `Y-m-d`.
- Do not use `toISOString()` to serialize a local calendar date; UTC conversion can shift the date.
- Use `RecordAttendance::DEFAULT_TIMEZONE` (`Asia/Makassar`) for today and server date calculations.
- Indicator ranges cover the visible calendar grid (Monday-aligned start through the 42nd day) and are returned as a compact date-to-status map.
- `none` and `null` retain distinct meanings throughout both presentations.

## 8. Failure, fallback, and lifecycle behavior

- If month indicator retrieval fails, retain date selection; omit stale markers rather than displaying markers for the wrong month.
- Ignore out-of-order month responses; only the latest visible month may update the marker map.
- Do not let a Livewire rerender create a second Flatpickr instance or orphan calendar DOM.
- If the weekly adapter needs Flatpickr private internals, fails keyboard/accessibility requirements, or cannot stay synchronized through public APIs, reject that adapter and keep the existing weekly strip.
- The existing weekly strip must remain functional until the prototype is explicitly accepted.
- Document the feasibility result and the reason for either adopting the new adapter or retaining the fallback.

## 9. Acceptance criteria

- [ ] Existing weekly strip remains present in the codebase and usable as a fallback throughout the prototype.
- [ ] New weekly presentation can be driven by the same Flatpickr instance used for the monthly grid.
- [ ] Weekly and monthly presentations share one selected-date state and one Livewire selection action.
- [ ] No Flatpickr private internals or brittle DOM surgery are required for the new weekly presentation.
- [ ] Employee can select any valid date from both presentations.
- [ ] Weekly navigation shifts exactly seven days and respects week boundaries.
- [ ] Monthly markers match weekly indicators for the same dates.
- [ ] Present, review, permission, leave, sick, overtime, none, and null states preserve their shared semantics and accessible labels.
- [ ] Month navigation refreshes indicators by visible range, not per day.
- [ ] Light/dark themes both render correctly, including while the picker is open.
- [ ] Keyboard, Escape, focus return, touch target, and reduced-motion behavior are verified.
- [ ] No date shifts occur around timezone boundaries in Asia/Makassar.
- [ ] Focused feature tests and frontend build pass; browser QA covers mobile, desktop, light, and dark.
- [ ] No Admin page or shared component-family rollout is included in this prototype.

## 10. Calls left to implementation

- Exact weekly presentation adapter shape, provided it uses only Flatpickr public APIs and does not duplicate selection state.
- Whether the monthly grid is rendered inline or as a popup, provided focus and responsive contracts are met.
- Exact Flatpickr CSS override selectors and popup positioning, provided they satisfy semantic-token and responsive contracts.
- How the temporary fallback switch is exposed during QA; it must not become a permanent user-facing setting.


## 11. Feasibility spike — 2026-11-10

**Decision: feasible with a presentation adapter; not a native Flatpickr weekly view.**

The existing Employee page provides a clear fallback contract:

- `selectedDate` is the Livewire-owned date.
- `weekDays` derives Monday–Sunday from `selectedDate`.
- `weekCalendarDays` adds statuses from `AttendanceCalendarService::indicatorsForRange()`.
- `selectDate()` currently accepts dates in the current week (plus today); `shiftWeek()` moves the selection to the Monday of the adjacent week.
- `x-attendance.calendar` renders the current seven-day strip and a separate Livewire monthly dialog. Keep this component and its existing behavior intact while the new version is introduced.
- `x-attendance.calendar-indicator` distinguishes `present`, `review`, `permission`, `leave`, `sick`, `overtime`, and `none`; `null` has no visible marker.

Flatpickr's documented public API supports the adapter without touching private internals:

- `setDate(date, triggerChange, format)` updates the selected date and can trigger the normal `onChange` hook.
- `jumpToDate(date, triggerChange)` moves the visible month/year.
- `changeMonth(delta)` moves the displayed month.
- `redraw()` rebuilds the month grid and reruns `onDayCreate`.
- `destroy()` removes listeners and generated calendar DOM.
- `onChange`, `onMonthChange`, `onDayCreate`, `onReady`, and `onDestroy` are documented hooks.

**Weekly adapter seam:** derive the seven display dates from the Flatpickr instance's selected date (not a second selected-date store). Use date-only UTC arithmetic on explicit `Y-m-d` components to avoid browser-local/UTC conversion shifts. Previous/next week should call `fp.setDate(adjacentMonday, true, 'Y-m-d')`, matching the current page's behavior of selecting the Monday when moving weeks. Selecting an individual strip day calls `fp.setDate(day, true, 'Y-m-d')`. Flatpickr's `onChange` then invokes the existing Livewire date-selection action. The weekly row is a presentation adapter; it does not own selection state.

**Monthly marker seam:** use `onDayCreate` and `fp.formatDate(dayElem.dateObj, 'Y-m-d')` to look up the same server-provided indicator map. Append marker nodes through DOM APIs; do not inject HTML strings.

**Important integration correction:** the current `selectCalendarDate()` checks membership in the bespoke `monthDays` computed property and closes the old monthly modal. Before the Flatpickr instance can be the canonical selection engine, the implementation must introduce a strict server-side date validator/action that does not depend on the legacy modal's rendered 42-day collection. Preserve the old action and component behavior for the fallback until the new picker is accepted; do not silently change its contract.

**Limitation:** Flatpickr does not render a horizontal seven-day row. The adapter still renders seven small day buttons in Blade/Alpine, but it delegates selection and visible month state to the same Flatpickr instance. If a later implementation needs private Flatpickr internals, or introduces a second selected-date state, reject the adapter and keep the existing strip.

**Evidence:** Context7 documentation for Flatpickr 4.6.13, specifically the public instance methods, hooks, locale configuration, and destroy lifecycle. The official `weekSelectPlugin` is not used because its behavior selects an entire week rather than one day in a seven-day strip.
