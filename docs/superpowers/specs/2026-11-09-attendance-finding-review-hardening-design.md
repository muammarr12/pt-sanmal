# PR #31 — Attendance Finding Review Hardening

- **Status:** Approved for implementation by project owner
- **Date:** 2026-11-09
- **Branch:** `feature/admin-attendance-monitoring`
- **Scope:** Close the dismissal input-length, Livewire pagination-isolation, and changed-code static-analysis gaps identified during the PR #31 pre-merge audit; establish evidence for the two DashboardTest failures.

## Intent

Harden the existing attendance-finding review workflow before PR #31 is merged into `feature/ui-redesign`. Preserve the current domain model, review lifecycle, authorization, transaction boundaries, audit trail, and page structure while making input validation, pagination state, and CI static-analysis coverage reliable.

## Approved approach

Use minimal, local changes that follow the installed stack:
- Laravel `^13.17`, Livewire `^4.1`, Larastan `^3.9`, PHP `^8.3`, PHPStan level 7, Pest `^5.3`.
- Enforce the dismissal reason's database limit (255 characters) at the server boundary and in the UI.
- Restrict Livewire's generic `updated($property)` behavior to the existing attendance filter properties; review-note typing must not invalidate computed attendance data or reset either paginator.
- Make the existing changed-application-code PHPStan step analyze the actual changed PHP files under `app/`, rather than three unrelated hard-coded files.
- Fix the `OvertimeRequest::casts()` return annotation so Larastan can infer enum and datetime attribute types.
- Compare the two currently failing DashboardTest cases against the PR base branch before classifying them as baseline or regressions.

## Alternatives considered

1. **Minimal targeted hardening (chosen):** adjust validation, Livewire property lifecycle handling, Eloquent cast return shape, and CI changed-file selection. Smallest behavioral surface and directly addresses evidence from the audit.
2. **Refactor the review workflow into new form/request objects:** rejected because the current Livewire action and domain action boundaries already exist; this would add unrelated architecture.
3. **Replace or weaken repository-wide PHPStan configuration:** rejected because the repository-wide debt is pre-existing and the immediate defect is that changed-code analysis misses the new application files. Do not mask new errors with a baseline or `continue-on-error`.

## Decisions and constraints

- Dismissal reason remains a required trimmed string with a maximum of 255 characters; do not widen the database column in this task.
- Keep validation in `ReviewAttendanceFinding::dismiss()`, because it is the domain action boundary and can be invoked outside the Livewire component.
- Preserve `ValidationException` error key `reason` so the existing component maps it to `findingDismissReason`.
- The browser `maxlength` is usability assistance only; server validation remains authoritative.
- Keep the default attendance paginator and named `findingsPage` paginator independent.
- Only attendance filters invalidate `records`, `notYetPresent`, and `findingsWorkspace` and reset both paginator states. Review note typing only clears the corresponding validation error.
- Keep current `DB::transaction()`, `lockForUpdate()`, policy checks, and audit logging unchanged.
- Do not change global PHPStan baseline policy or claim repository-wide PHPStan is clean.
- If the base-branch DashboardTest cases already fail, record them as baseline evidence. If they pass on base and fail on PR head, treat them as regressions and fix them before merge.
- Do not merge PR #31 or change its base branch in this task.

## Verification

- Pest regression tests must demonstrate the old behavior (RED) before the production changes (GREEN).
- Run the focused review and page tests, the focused attendance lifecycle tests, Pint, changed-application PHPStan, full MariaDB suite, and SQLite suite.
- CI must expose the changed PHP file list and fail if changed application PHP files are not analyzed.
- Verify both DashboardTest cases against the base branch independently.
- Browser visual QA remains a separate requirement; do not claim it was performed by GitHub Actions.


## Verification-driven scope refinement

The first fail-closed changed-application PHPStan run selected eight application files and exposed 19 errors, not only the four original detector errors. The approved minimal approach remains unchanged, but the static-analysis task must now include the concrete type information needed by the changed attendance workflow:
- Generic Eloquent builder return types in `RecordAttendance`.
- Eloquent cast array-shape and relation generics in `OvertimeRequest`.
- Non-null enum access in `AttendanceFindingDetector`.
- Use the existing `AttendanceRecord::effectiveAttendanceDate()` contract rather than directly calling a date method on a property Larastan currently sees as a string.
- Explicitly import Laravel's Validator facade in `ReviewAttendanceFinding`.

This is not a broader repository-wide PHPStan cleanup. Only errors reached through the changed application files in this PR are in scope.
