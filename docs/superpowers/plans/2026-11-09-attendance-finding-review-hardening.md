# Attendance Finding Review Hardening Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans. Steps use checkbox syntax.

**Goal:** Close PR #31 dismissal-length, Livewire pagination-isolation, and changed-code PHPStan gaps, and classify the two DashboardTest failures.
**Architecture:** Preserve existing Laravel action and anonymous Livewire component; add server/UI validation, narrow lifecycle invalidation, precise Eloquent cast PHPDoc, and diff-driven PHPStan.
**Tech Stack:** PHP ^8.3, Laravel ^13.17, Livewire ^4.1, Larastan ^3.9, PHPStan level 7, Pest ^5.3, MariaDB 11, SQLite, GitHub Actions.
**Spec:** docs/superpowers/specs/2026-11-09-attendance-finding-review-hardening-design.md

## Global Constraints
- Dismissal reason is required, trimmed, max 255; keep database string(255) and validation key reason.
- Preserve transaction, row lock, authorization, status transitions, and audit logging.
- Only attendance filters invalidate attendance computed data and reset both paginators.
- Review-note typing only clears its own validation error.
- Changed-code PHPStan analyzes every changed existing PHP file under app/ and fails on errors.
- Do not weaken repository-wide PHPStan, add a baseline, merge PR #31, or retarget it.

## Review Focus
1. Empty/whitespace, 255, and 256-character dismissal reasons; verify no partial persistence.
2. Review field typing with both paginators on page 2; verify state and validation errors are isolated.
3. A changed app PHP file with a type error must fail changed-code PHPStan.
4. OvertimeRequest enum/datetime casts must be inferred correctly by Larastan.
5. Compare exact DashboardTest failures on PR base and head.

---

### Task 1: Dismissal reason boundary
**Files:** app/Actions/ReviewAttendanceFinding.php; resources/views/pages/admin/⚡kehadiran.blade.php; tests/Feature/AdminAttendanceFindingReviewTest.php; tests/Feature/AdminAttendancePageTest.php.

- [ ] Add action tests: 255 chars accepted/stored; 256 chars throws ValidationException under reason, finding remains active, no dismissal audit event.
- [ ] Run focused action tests and verify RED for 256.
- [ ] Validate trimmed reason server-side with Laravel required|string|max:255; preserve existing required message and reason key.
- [ ] Verify x-ui.textarea forwards native attributes; add maxlength="255" and assert rendered HTML.
- [ ] Run both focused test files and Pint; verify GREEN.

### Task 2: Livewire pagination isolation
**Files:** resources/views/pages/admin/⚡kehadiran.blade.php; tests/Feature/AdminAttendancePageTest.php.

- [ ] Add test with enough attendance records/findings to set default and findingsPage paginators to page 2.
- [ ] Set findingNote and findingDismissReason; assert both page values stay 2 and only matching validation error clears.
- [ ] Run focused test and verify RED.
- [ ] Make updated($property) return after clearing validation for either review field. Only an explicit allowlist of attendance filters may unset records/notYetPresent/findingsWorkspace and reset default plus findingsPage.
- [ ] Run AdminAttendancePageTest and Pint; verify GREEN and existing filter resets remain intact.

### Task 3: Larastan and changed-code CI
**Files:** app/Models/OvertimeRequest.php; app/Actions/RecordAttendance.php; app/Services/AttendanceFindingDetector.php; app/Actions/ReviewAttendanceFinding.php; .github/workflows/tests.yml.

- [ ] Capture current PHPStan errors by analyzing OvertimeRequest, AttendanceFindingDetector, and ReviewAttendanceFinding.
- [ ] Add a precise array-shape PHPDoc to OvertimeRequest::casts(): all date/datetime string casts and class-string<OvertimeState>/class-string<OvertimeApprovalStatus>.
- [ ] Run targeted PHPStan on those three files and verify GREEN.
- [ ] Replace hard-coded unrelated CI paths with a NUL-safe list of changed existing app/**/*.php files from BASE_SHA...GITHUB_SHA; print list; skip explicitly only if empty; pass every path to PHPStan. Keep this step fail-closed.
- [ ] Push and inspect Actions logs to verify actual changed file list and result.

### Task 4: DashboardTest baseline classification
**Files:** tests/Feature/DashboardTest.php only if a regression is proven.

- [ ] Identify exact two failing tests and assertions from latest CI.
- [ ] Run the same tests on the current PR base SHA in an isolated temporary branch/workflow context.
- [ ] Run them on final PR head.
- [ ] If base passes/head fails, trace dashboard diff and fix with TDD. If both fail, record base evidence.
- [ ] Re-run both on final head.

### Task 5: Final verification and handoff
**Files:** docs/superpowers/progress/2026-11-09-attendance-finding-review-hardening.md; PR #31 description.

- [ ] Run focused finding and Admin attendance tests, Pint, changed-app PHPStan, full MariaDB suite, SQLite suite independently, and frontend build.
- [ ] Inspect every failure; record totals, skips, base/head classification, Actions URLs, and browser QA limitations.
- [ ] Review final diff and update PR description. Keep PR #31 Draft if any required gate or browser visual QA remains unresolved. Do not merge.
