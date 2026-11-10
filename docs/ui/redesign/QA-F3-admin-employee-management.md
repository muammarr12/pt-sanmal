# QA F3 — Admin Employee Management

## Header

- Scope: Admin employee index, create, edit
- Implementation branch: `feature/admin-employee-management-redesign-ui`
- Base: `feature/admin-employee-management-redesign` (stacked on documentation PR #39)
- Date: 2026-11-10
- Status: **Audit findings S-01–S04 and P-01 remediated in source; targeted verification and browser/build QA still pending**

## Changes reviewed

- [x] Phone shown in mobile cards and desktop table.
- [x] Empty phone uses an em dash.
- [x] Search semantics remain unchanged; phone is not added as a search key. Controller index query now uses a qualified users join to support the explicit sorting scope extension.
- [x] Create form uses one compact workspace with section divider and semantic `type="tel"`.
- [x] Edit form uses one workspace with dividers and sibling form boundaries.
- [x] Removed redundant technical helper text from employee number and account status sections.
- [x] Role field is editable only for Superadmin when editing another Employee/Admin account; Admin, self-account, and Superadmin targets remain readonly. Superadmin assignment remains terminal-only.
- [x] Save action opens the canonical `x-ui.modal` confirmation before submitting the existing update form.
- [x] Mobile edit form uses tighter card/section spacing and compact two-column account status summary.
- [x] Temporary password is fetched only after an explicit admin action; initial HTML contains no plaintext credential.
- [x] Password field is masked by default, with accessible show/hide control and separate copy action.
- [x] Existing reveal endpoint request contract remains POST, same-origin credentials, no-store, CSRF, and JSON accept.
- [x] Rotation requires the existing app-owned confirmation modal.
- [x] Role update scope extension: controller validates role and position for Superadmin only; `UpdateEmployee` persists role and records old/new role in AuditLog. No Model, route, migration, or account-lifecycle change.
- [x] Feature tests cover phone display/search exclusion, edit workspace, initial password secrecy, four sortable columns, sort direction, invalid sort fallback, filter persistence, Superadmin role switching, Admin role-change denial, reserved Superadmin role denial, and concise create copy.
- [x] JavaScript unit tests cover on-demand reveal request, default masked state, clipboard success, and manual fallback.

## Employee index sorting scope extension\n\nOwner-approved on 2026-11-10: desktop table columns Akun, Nomor, Role, and Jabatan are sortable server-side. The controller maps four public sort keys to fixed qualified columns; direction is constrained to `asc`/`desc`. Invalid values fall back to Nomor ascending. Sort links preserve search/status filters, remove `page` when changing sort, and pagination preserves sort through `withQueryString()`. Telepon, Status, and Aksi remain non-sortable. Mobile cards consume the same ordered paginator results and do not add separate sort controls.\n\n## Sort indicator refinement (2026-11-10)

- Replaced Unicode arrow characters in the four sortable table headers with native Flux icons: `chevron-up-down` for inactive columns, `chevron-up` for ascending, and `chevron-down` for descending.
- Kept the existing ordinary GET links and server-side allowlisted sorting. Flux's Livewire table sorting action is not used because this index remains a request/response Blade + Controller page; adopting `wire:click` would change the interaction architecture and is unnecessary for a visual icon refinement.
- Verified source contains Flux icon components for all four sortable headers and no arrow glyph characters. Runtime/browser rendering remains subject to CI/browser QA.

## Superadmin role-management scope extension (2026-11-10)\n\n- Superadmin may switch Employee ↔ Admin on another account's Edit page. Position options switch to the target role's enum and default to a valid position when role changes.\n- Admin role requests are rejected server-side (`prohibited`), even if manually submitted.\n- `superadmin` is not an allowed role in employee create/update UI; bootstrap/recovery terminal flow and the single-Superadmin invariant remain unchanged. Self-role changes and editing a Superadmin target's role are blocked.\n- Create page copy is shortened: redundant page description, employee-number helper text, and long password/activation callout are removed.\n\n## Automated verification

Workflow: [GitHub Actions run #2435](https://github.com/leonsmith128/pt-sanmal/actions/runs/42812013554)

| Check | Result | Notes |
|---|---|---|
| JavaScript component tests | **PASS** | Includes temporary-password reveal/copy tests |
| Pint changed PHP files | **PASS** | Changed feature test files are formatted |
| PHPStan workflow checks | **PASS** | All configured targeted PHPStan jobs completed successfully |
| `AdminEmployeePageTest` | **PASS (previous revision only)** | Earlier index/edit assertions passed on MariaDB and SQLite. New sorting assertions have not yet been executed in CI. |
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
- [ ] Exercise index/create/edit at 360px, 768px, and 1280px in Light and Dark; verify sortable header focus/hover/active states at desktop.
- [ ] Verify save confirmation, keyboard submit, modal focus trap/restoration, reveal, masked default, eye/eye-off toggle, clipboard success/fallback, resend, and rotate confirmation in a browser.
- [ ] Verify keyboard focus, touch targets, and reduced motion.
- [ ] Recheck CI after PR #39 is merged and this stacked PR is retargeted to `feature/ui-redesign`.

## Known limitation

This report distinguishes passing targeted checks from the unrelated base-branch failures. It does not mark browser, build, or visual verification as passed. Keep this PR in draft until the remaining verification is completed.

## Audit remediation — 2026-11-11

- [x] S-01: Employee/Admin position controls now use distinct IDs while retaining the shared `name="position"` request field.
- [x] S-02: Password reveal/copy/fallback feedback now uses one polite live region; the duplicate copied-success region was removed. Feedback never includes the password.
- [x] S-03: Index eager-loads only `user`; credential and activation relations remain loaded on Edit where required.
- [x] S-04: Role-management eligibility is centralized in one private controller method used by Edit and Update.
- [x] P-01: Active → inactive confirmation now explains loss of application access and invalidation of outstanding activation/reset links. Backend lifecycle behavior is unchanged.
- [x] P-02: PR description and handoff are synchronized with the implementation branch and audit remediation.
- [ ] P-03: `npm run build` and browser QA at 360/768/1280, Light/Dark, keyboard/focus, and reduced motion remain NOT RUN because no local repository runtime/browser session is available.

### Verification boundary

The source changes and regression assertions are committed, but no local PHP/Node runtime was available to demonstrate RED → GREEN, run Pint/PHPStan, execute feature/JavaScript tests, or run the Vite build. The previous workflow #42848901771 remains a historical result for its own commit: JavaScript, Pint, and targeted PHPStan passed; focused attendance review and full MariaDB suite failed; SQLite suite passed. That workflow is not evidence for this remediation commit. New CI evidence must be checked after the branch update.
