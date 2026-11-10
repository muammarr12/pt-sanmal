# QA F3 — Admin Employee Management

## Header

- Scope: Admin employee index, create, edit
- Implementation branch: `feature/admin-employee-management-redesign-ui`
- Base: `feature/admin-employee-management-redesign` (stacked on documentation PR #39)
- Date: 2026-11-10
- Status: **Initial implementation and edit-page refinement committed; automated checks for latest commits pending; browser/build verification pending**

## Changes reviewed

- [x] Phone shown in mobile cards and desktop table.
- [x] Empty phone uses an em dash.
- [x] Search field and controller query remain unchanged; phone is not added as a search key.
- [x] Create form uses one compact workspace with section divider and semantic `type="tel"`.
- [x] Edit form uses one workspace with dividers and sibling form boundaries.
- [x] Removed redundant technical helper text from employee number and account status sections.
- [x] Role application is rendered as a readonly field, consistent with editable fields.
- [x] Save action opens the canonical `x-ui.modal` confirmation before submitting the existing update form.
- [x] Mobile edit form uses tighter card/section spacing and compact two-column account status summary.
- [x] Temporary password is fetched only after an explicit admin action; initial HTML contains no plaintext credential.
- [x] Password field is masked by default, with accessible show/hide control and separate copy action.
- [x] Existing reveal endpoint request contract remains POST, same-origin credentials, no-store, CSRF, and JSON accept.
- [x] Rotation requires the existing app-owned confirmation modal.
- [x] No controller, Action, Model, route, migration, query, authorization, or account-lifecycle changes.
- [x] Feature tests cover phone display/search exclusion, edit workspace, and initial password secrecy.
- [x] JavaScript unit tests cover on-demand reveal request, default masked state, clipboard success, and manual fallback.

## Automated verification

Workflow: [GitHub Actions run #2435](https://github.com/leonsmith128/pt-sanmal/actions/runs/42812013554)

| Check | Result | Notes |
|---|---|---|
| JavaScript component tests | **PASS** | Includes temporary-password reveal/copy tests |
| Pint changed PHP files | **PASS** | Changed feature test files are formatted |
| PHPStan workflow checks | **PASS** | All configured targeted PHPStan jobs completed successfully |
| `AdminEmployeePageTest` | **PASS** | Passed on MariaDB and SQLite |
| `EmployeeAccountManagementTest` | **PASS** | Passed on MariaDB and SQLite |
| Full MariaDB suite | **FAIL — baseline failures** | 5 failed, 543 passed, 1 skipped |
| Full SQLite suite | **FAIL — baseline failures** | 10 failed, 537 passed, 2 skipped (workflow step itself reports success) |
| Vite production build | **NOT RUN** | No build step in the current CI workflow; no local repository runtime available |
| Browser QA: 360 / 768 / 1280 | **NOT RUN** | Browser app and credentials not available in this execution environment |
| Light / Dark visual QA | **NOT RUN** | Browser app not available |
| Keyboard / reduced motion | **NOT RUN** | Browser app not available |

### Baseline comparison

Base commit `405da98e9ca94201e13ee4a16b741311c23cdda6` (documentation branch head before implementation) already fails the same unrelated CI areas:

- MariaDB: 5 failures, 540 passed, 1 skipped.
- SQLite: 10 failures, 534 passed, 2 skipped.
- The same failing test groups appear in `AdminAttendancePageTest`, `AttendancePagesTest`, `DashboardTest`, and `DesignTokensTest`; the focused attendance review regression job also failed on the base commit.

The implementation run adds three passing PHP feature tests versus that base run; both employee-management feature test files pass on both database drivers. No new full-suite failure group was introduced by this change. The workflow remains red because the baseline attendance/dashboard/design-token failures remain unresolved and are outside this task's scope.

## Required follow-up before merge

- [ ] Run `npm run build` in the repository environment.
- [ ] Exercise index/create/edit at 360px, 768px, and 1280px in Light and Dark.
- [ ] Verify save confirmation, keyboard submit, modal focus trap/restoration, reveal, masked default, eye/eye-off toggle, clipboard success/fallback, resend, and rotate confirmation in a browser.
- [ ] Verify keyboard focus, touch targets, and reduced motion.
- [ ] Recheck CI after PR #39 is merged and this stacked PR is retargeted to `feature/ui-redesign`.

## Known limitation

This report distinguishes passing targeted checks from the unrelated base-branch failures. It does not mark browser, build, or visual verification as passed. Keep this PR in draft until the remaining verification is completed.
