# Employee Attendance & Overtime Status Cards — Design Spec

**Status:** Approved for implementation

## Goal

Improve the employee attendance and overtime status cards: replace native cancellation confirms with the canonical SanMal confirmation modal on both employee pages, clarify overtime actions, and make attendance event timestamps independently readable.

## User decisions

- Cancellation confirmation modal applies to both the Attendance page overtime card and the Overtime Requests history page.
- Modal message is exactly: **Batalkan jadwal lembur ini?** (title: **Konfirmasi pembatalan lembur**)
- Modal actions are **Kembali** and **Konfirmasi**.
- Attendance time information uses the stacked event-row approach.
- Date, time, and timezone are added only to the Status Kehadiran card, not to the Ringkasan Waktu Kerja tiles.

## Design direction

Follow existing SanMal UI contracts and canonical `x-ui.modal` component. Use local Alpine state for each overtime card/modal instance. Keep the existing server-side PATCH endpoint and controller authorization/state validation unchanged.

### 1. Cancellation confirmation modal

Apply to:
- `resources/views/pages/employee/⚡attendance.blade.php`
- `resources/views/pages/employee/overtime-requests/index.blade.php`

Behavior:
- Replace each native `confirm()` with an explicit button opening `x-ui.modal`.
- Modal title: `Konfirmasi pembatalan lembur`; message: `Batalkan jadwal lembur ini?`
- Secondary action: `Kembali` closes the modal without submitting.
- Destructive primary action: `Konfirmasi` submits the existing form using POST + CSRF + PATCH method spoofing to `route('overtime-requests.cancel', $request)`.
- Preserve existing eligibility condition: states `scheduled` or `awaiting_photo` and `start_record_id === null`.
- Preserve controller authorization, transaction lock, state checks, notifications, audit log, and redirect behavior.
- Modal remains open if the form is not submitted; normal server redirect/validation behavior remains authoritative.
- Use a unique stable modal id per request, derived from request id. Keep Alpine state scoped to that request's card so multiple history rows cannot open the wrong form.

### 2. Overtime card action layout

On the Attendance page overtime card:
- Place **Batalkan Lembur** and **Lihat detail** in the same action row.
- Keep the detail action at the far right using `ml-auto`/flex layout and `shrink-0`.
- Preserve existing visibility rules. If cancellation is unavailable, detail remains aligned at the far right.
- Avoid wrapping the two actions into separate rows on narrow layouts; allow the cancel action to shrink sensibly while keeping detail anchored at the end.

### 3. Attendance status information

Only update the **Status Kehadiran** card; do not change `x-attendance.time-summary`.

- Do not combine clock-in and clock-out into one text row.
- Render separate stacked rows with labels **Masuk** and **Pulang**.
- For each existing event, display its own effective timestamp using its own record timezone: `effectiveRecordedAtLocal()->format('d M Y · H:i T')`.
- If clock-in exists, always show the Masuk row. Show Pulang row with timestamp when a clock-out exists; otherwise show an em dash or current empty-state value.
- Do not derive event dates from selected calendar date or browser timezone.
- Preserve location, address, attendance status, and existing business logic.

## Non-goals

- No changes to overtime cancellation backend, route, controller, policies, or business rules.
- No changes to time-summary tiles.
- No changes to attendance calculations, correction logic, session selection, or database schema.
- No new JavaScript dependency and no new modal component.

## Acceptance criteria

1. Both pages use the canonical modal and contain no native cancellation `confirm()`.
2. Modal message is exactly `Batalkan jadwal lembur ini?`; actions are `Kembali` and `Konfirmasi`.
3. Confirm submits the existing PATCH cancellation endpoint; Back never submits.
4. Each overtime history item opens only its own modal/form.
5. Attendance card cancellation and detail actions share one row; detail remains at the far right.
6. Clock-in and clock-out appear on separate stacked rows with their own date, time, and timezone abbreviation.
7. Missing clock-out remains clearly represented; no fabricated timestamp.
8. Ringkasan Waktu Kerja remains unchanged.
9. Existing authorization and server-side cancellation rules remain unchanged.
