# Attendance Finding Review Hardening — Progress

- Plan: `docs/superpowers/plans/2026-11-09-attendance-finding-review-hardening.md`
- Spec: `docs/superpowers/specs/2026-11-09-attendance-finding-review-hardening-design.md`
- Branch: `feature/admin-attendance-monitoring`

## Execution notes

- Execution is performed through the GitHub repository connector because this session has no local repository/worktree or shell access. GitHub Actions is the executable verification environment.
- Context7 references used: Laravel 13 validation; Livewire 4 named pagination and lifecycle hooks; Larastan 3.x model-cast inference; PHPStan CLI path arguments.
- The `x-ui.textarea` wrapper forwards native attributes through `$attributes` to `flux:textarea`; no shared component change is required.
- PR #31 remains Draft/Open and its base is unchanged.

## Task evidence

### Task 1 — Dismissal length

- RED: Actions run #2050 (commit `143d004`) ran the new 256-character test against the existing action. It failed with MariaDB SQLSTATE[22001], "Data too long for column 'closure_reason'", confirming the missing server-side validation.
- The first implementation missed the Validator facade import; Actions #2058 exposed `Class "App\\Actions\\Validator" not found`. The import has since been added; GREEN is pending.
- GREEN implementation committed: `ReviewAttendanceFinding::dismiss()` now trims then validates `required|string|max:255` with Laravel Validator and preserves `reason` error key; the UI dismissal textarea has `maxlength="255"`.
- UI regression test added to assert the rendered maxlength. The first run containing that test (#2053) stopped at Pint due an extra blank line at EOF; file ending was normalized in commit `f1d66ce`. It has not yet had a passing test run.

### Task 2 — Pagination isolation

- Regression test added in `AdminAttendancePageTest`: seeds 31 activity rows and 9 findings, moves both paginators to page 2, then edits review fields and expects both paginator states to remain on page 2.
- RED: Actions #2058 (`da15d65`) ran the focused regression tests and proved the pagination defect: after setting both paginator states to page 2, editing a review field reset the page to 1. The final allowlisted hook implementation is now committed; GREEN is pending.
- A focused CI step for `AdminAttendanceFindingReviewTest` and `AdminAttendancePageTest` was added before PHPStan to expose regression output even when the changed-code analysis is red.

### Task 3 — Larastan and changed-file PHPStan

- CI changed-code step now discovers changed existing PHP files under `app/` using NUL-delimited git pathspec output, prints the selected list, and analyzes every path; it is fail-closed.
- The first edit used double-escaped printf delimiters; corrected to actual NUL/newline printf escapes in commit `dc758c9`.
- `OvertimeRequest::casts()` precise array-shape PHPDoc is pending.
- RED: Actions #2057 (`dc758c9`) confirmed the NUL-safe selection and analyzed eight changed app files. It exposed 19 errors: OvertimeRequest enum/datetime cast inference, RecordAttendance builder generics and target return inference, direct attendance-date access, and detector enum nullsafe access. The run stopped at changed-code PHPStan as expected.

### Task 4 — DashboardTest baseline

- BASELINE CONFIRMED: temporary Draft PR #33 ran the normal workflow from exact PR #31 base SHA `24761b5d2de56aed2aa9e61aeb1b0ed2e93f07c8`. Actions #2071 failed with the same two DashboardTest failures: `Informasi` missing at DashboardTest.php:138 and `Durasi kerja hari ini` missing at DashboardTest.php:166. Base suite: 416 passed, 3 failed, 1 skipped; the third failure is `ThemeIsLightOnlyTest`.
- `DashboardTest.php` is byte-identical at base and head. The dashboard Blade diff contains visual theme/icon/link classes only. The two DashboardTest failures are confirmed pre-existing on the base branch and are not regressions introduced by PR #31.
- Temporary PR #33 was closed without merging after collecting the base evidence. Its audit branch remains unmerged.

## CI runs

- #2050 — `143d004`: formatting, repository PHPStan, old changed-code check, focused finding lifecycle tests passed; MariaDB 478 passed, 3 failed, 1 skipped. The new 256-character test failed as expected with MariaDB truncation. Two DashboardTest failures remained.
- #2053 — `c9c7ea0`: stopped at Pint because `AdminAttendancePageTest.php` had `single_blank_line_at_eof`; no test steps ran.
- #2057 — `dc758c9`: failed at changed-code PHPStan as expected; 19 errors across eight changed app files, exact list recorded above.
- #2058 — `da15d65`: focused regression step ran; 46 passed, 5 failed. Failures included the expected pagination RED, plus the missing Validator import and existing review error-mapping tests failing as a consequence. UI maxlength assertion passed.
- #2068 — `317843`: Pint stopped before tests due `phpdoc_align` in the multiline OvertimeRequest cast shape. The annotation has been reformatted to the repository's one-line array-shape convention; verification pending.

## Known limitations

- No local shell/worktree/browser is exposed in this session; no local commands or visual browser QA can be claimed.
- Full MariaDB and SQLite verification must be performed by CI on the final head.
- PR #31 must remain Draft until the required CI and browser QA gates are satisfied.


### SQLite cross-check

- #2079 — current hardening head: SQLite **475 passed, 7 failed, 2 skipped**.
- #2080 — temporary PR #34 from pre-hardening PR #31 head `d33094b`: SQLite **471 passed, 7 failed, 2 skipped**.
- Both runs have the exact same seven failures: five `AdminAttendancePageTest` finding-rendering tests and the two `DashboardTest` cases. The new 255/256 dismissal tests and pagination-isolation test pass on the current SQLite run.
- This confirms the five SQLite finding-rendering failures predate this hardening follow-up and are already present in the original PR #31 head. They are not caused by the changes in this follow-up, but remain an unresolved PR #31 cross-database compatibility gap.
- Temporary PR #34 was closed without merging. Temporary PR #33 was also closed without merging.
- The temporary log-tail diagnostic produced no application log files and was removed. The durable CI change remains: SQLite runs even if MariaDB fails, provided application setup succeeded.


## GitHub Actions evidence

- [#2071 — exact base SHA DashboardTest verification](https://github.com/leonsmith128/pt-sanmal/actions/runs/42652100614)
- [#2074 — focused GREEN, changed-code PHPStan GREEN, MariaDB full suite](https://github.com/leonsmith128/pt-sanmal/actions/runs/42652596968)
- [#2079 — SQLite diagnostics run on current hardening head](https://github.com/leonsmith128/pt-sanmal/actions/runs/42653582233)
- [#2080 — SQLite comparison on pre-hardening PR #31 head](https://github.com/leonsmith128/pt-sanmal/actions/runs/42653813713)
- [#2082 — latest documentation/workflow head verification](https://github.com/leonsmith128/pt-sanmal/actions/runs/42654440831)

Temporary verification PRs #33 and #34 are closed without merging. PR #31 remains Draft/Open and is not merged.
