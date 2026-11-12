# Employee Attendance & Overtime Status Cards Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [x]`) syntax for tracking.

**Goal:** Standardize overtime cancellation confirmation on both employee pages, improve overtime action alignment, and make clock-in/out timestamps independently readable.

**Architecture:** Reuse the canonical `x-ui.modal` with request-scoped Alpine state and the existing PATCH cancellation form. Keep backend cancellation rules untouched. Render attendance events as stacked Blade rows using each record's `effectiveRecordedAtLocal()` timestamp and timezone abbreviation.

**Tech Stack:** Laravel Blade, Alpine.js, existing SanMal `x-ui.modal`, Carbon date formatting, Tailwind CSS.

**Spec:** `docs/superpowers/specs/2026-11-13-employee-attendance-status-cards.md`

## Global Constraints

- Modal message: `Batalkan jadwal lembur ini?`
- Modal actions: `Kembali` and `Konfirmasi`.
- Preserve POST + CSRF + PATCH spoofing to `route('overtime-requests.cancel', $request)`.
- Preserve eligibility: state in `scheduled` or `awaiting_photo`, and `start_record_id === null`.
- Use canonical `x-ui.modal`; do not add a new modal component or dependency.
- Use unique modal IDs derived from each overtime request ID.
- Only the Status Kehadiran card receives full date/time/timezone; do not change Ringkasan Waktu Kerja tiles.
- Event display format: `effectiveRecordedAtLocal()->format('d M Y · H:i T')`.
- No backend, route, database, attendance calculation, or cancellation business-rule changes.
- Automated tests are not required for this change per project owner; perform source/diff verification and clearly state tests were not run.

## Review Focus

- Multiple overtime cards on one page: each modal must submit only its own request.
- A request that is no longer cancellable: no cancel button/modal should be rendered.
- Missing clock-out: show an explicit empty value without inventing a date or timezone.
- Clock-in and clock-out on different local dates/timezones: each timestamp must use its own record's timezone.
- Responsive action row: detail action remains at the far right even when cancellation action is absent.

---

### Task 1: Replace native cancellation confirms on both pages

**Files:**
- Modify: `resources/views/pages/employee/⚡attendance.blade.php`
- Modify: `resources/views/pages/employee/overtime-requests/index.blade.php`
- Reference only: `resources/views/components/ui/modal.blade.php`

**Interfaces:**
- Local Alpine state per overtime item: `cancelOvertimeOpen: false`.
- Modal ID: `cancel-overtime-{request-id}`.
- Form action remains `route('overtime-requests.cancel', $request)`.

- [x] **Step 1: Add request-scoped modal to the Attendance overtime item**

  Wrap each overtime item region in a local Alpine scope with `cancelOvertimeOpen: false`. Replace inline `onsubmit="return confirm(...)"` with a button that sets `cancelOvertimeOpen = true`. Render `x-ui.modal` inside the same scope, with a unique ID using `$overtimeItem->id`, title `Batalkan jadwal lembur ini?`, and model `cancelOvertimeOpen`. Its slot contains the concise confirmation prompt; actions contain a secondary `Kembali` button that closes the modal and a destructive `Konfirmasi` submit button inside the existing CSRF/PATCH form.

- [x] **Step 2: Add request-scoped modal to Overtime Requests history**

  Apply the same pattern to each `$request` card using modal ID `cancel-overtime-{{ $request->id }}`. Keep the existing eligibility conditional unchanged. Remove the native confirm handler and keep the exact existing route, CSRF token, and PATCH method spoofing.

- [x] **Step 3: Verify cancellation contract by source inspection**

  Confirm both pages contain no native `confirm()` for overtime cancellation; each eligible item has its own Alpine state/modal id/form; `Kembali` is not a submit button; `Konfirmasi` is the only submit action; the route and method are unchanged. Confirm controller cancellation code is untouched.

### Task 2: Refine the Attendance overtime card actions

**Files:**
- Modify: `resources/views/pages/employee/⚡attendance.blade.php`

- [x] **Step 1: Consolidate actions into one flex row**

  Place the conditional Batalkan Lembur trigger and always-visible Lihat detail button in one shared `flex items-center gap-2` row. Use `ml-auto shrink-0` on Lihat detail so it stays at the far right. If cancellation is unavailable, the detail button must still occupy the right edge. Preserve existing visibility conditions and Livewire `showOvertimeDetails()` action.

- [x] **Step 2: Inspect narrow layout and conditional cases**

  Verify both actions remain on one row at narrow widths, detail remains right-aligned when cancel is hidden, and cancellation modal markup remains within the request's Alpine scope.

### Task 3: Improve Status Kehadiran event readability

**Files:**
- Modify: `resources/views/pages/employee/⚡attendance.blade.php`
- Do not modify: `resources/views/components/attendance/time-summary.blade.php`

- [x] **Step 1: Replace combined time paragraph with stacked event rows**

  Inside the Status Kehadiran card, replace the single paragraph that combines Masuk and Pulang with separate vertically stacked rows. Keep Masuk visible when `$clockInForDisplay` exists. Display the clock-in record's `effectiveRecordedAtLocal()->format('d M Y · H:i T')`. Display Pulang on its own row, using the clock-out record's own `effectiveRecordedAtLocal()->format('d M Y · H:i T')`; if absent, render `—`. Keep labels and timestamps visually distinct and use existing SanMal text tokens.

- [x] **Step 2: Verify record-local time semantics**

  Inspect the model method `effectiveRecordedAtLocal()` and confirm it applies each record's `timezone`. Do not use selected date, `now()`, app timezone, or browser timezone to construct event timestamps.

- [x] **Step 3: Confirm summary tiles are unchanged**

  Re-fetch and compare `resources/views/components/attendance/time-summary.blade.php`; no edits to Ringkasan Waktu Kerja are permitted.

### Task 4: Final source review

**Files:**
- Review all modified files from Tasks 1–3.

- [x] **Step 1: Verify modal semantics and accessibility**

  Confirm canonical modal shell provides `role="dialog"`, `aria-modal`, focus trap, Escape handling, and close control. Confirm local Alpine state is scoped to the matching overtime item and no duplicated IDs exist.

- [x] **Step 2: Verify business-rule preservation**

  Confirm only the Blade interaction changed. Route/controller/model authorization, transactional cancellation checks, notifications, audit logging, and eligibility conditions are unchanged.

- [x] **Step 3: Verify card layout and time formatting**

  Confirm action row, far-right detail placement, stacked event rows, date/time/timezone format, missing clock-out placeholder, and unchanged summary tiles.

- [x] **Step 4: Review final diff**

  Confirm no backend, route, schema, attendance calculations, or unrelated views were modified. Automated tests are intentionally not run; report source-level verification separately.

- [x] **Step 5: Commit**

  Commit message: `ui: refine employee attendance status cards`.


## Execution Record

**Status:** Implemented and source-reviewed on `fix/attendance-camera-location-snapshot`.

- Replaced native cancellation confirmation on the Attendance overtime card and Overtime Requests history with the existing `x-ui.modal`.
- Modal state is scoped to each overtime item; modal IDs derive from the overtime request ID.
- Both forms retain the existing route, POST method, CSRF token, and PATCH method spoofing. The eligibility condition remains unchanged.
- The modal title is `Konfirmasi pembatalan lembur` and its message is exactly `Batalkan jadwal lembur ini?`, with `Kembali` (non-submit) and destructive `Konfirmasi` (submit) actions.
- Attendance overtime actions now share a non-wrapping flex row. `Lihat detail` uses `ml-auto shrink-0` and remains at the far right when cancellation is unavailable.
- Status Kehadiran now renders Masuk and Pulang as separate stacked rows. Each timestamp uses that event record's `effectiveRecordedAtLocal()->format('d M Y · H:i T')`; missing clock-out displays `—`.
- `AttendanceRecord::effectiveRecordedAtLocal()` was inspected and uses the record's own `timezone`.
- `resources/views/components/attendance/time-summary.blade.php`, modal component, route, controller, and model were read only; no backend, schema, or summary-tile changes were made.
- **Verification:** Re-fetched the two changed Blade pages and canonical modal; inspected modal accessibility semantics (dialog role, aria-modal, focus trap, Escape/backdrop dismissal), request-scoped state/IDs, cancellation eligibility, PATCH forms, action row, event timestamp formatting, and timezone method. No native overtime-cancellation `confirm()` remains in either target page.
- **Tests:** Not run, per the project owner's explicit instruction to use GitHub read/write and source-level verification only. No test-pass claim is made.
- **Review:** Self-review by the implementer; no independent reviewer/subagent was available through the GitHub-only workflow.
- **Commit mechanics:** GitHub file-write connector created separate commits for the two application files and documentation. No force push, merge, or PR was performed.
