# Admin Responsive Filter Panel Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Deliver one accessible Admin filter form that presents as an inline collapsible panel on tablet/desktop and a modal-style panel on mobile, while preserving every existing filter contract and keeping compact status navigation pills visible.

**Architecture:** `x-admin.filter-panel` becomes the single owner of the adaptive Admin presentation and renders its slot exactly once. It composes existing SanMal primitives and Alpine focus behavior; it does not replace `x-ui.filter-panel` or change `x-ui.modal`. Page-specific forms keep their current fields, state owners, request methods, bindings, and actions.

**Tech Stack:** Laravel 13, Livewire 4, Blade, Alpine.js, Flux UI, Tailwind CSS 4, Pest 5.

**Spec:** `docs/superpowers/specs/2026-11-12-admin-responsive-filter-panel-design.md`

## Global Constraints

- Continue only on `feature/ui-foundation-standardization`; do not create branches/worktrees, merge, rebase, or retarget PR #41.
- One adaptive form/field DOM per page; never duplicate form controls for mobile and desktop.
- Breakpoint: mobile below 768 CSS px; tablet and desktop at 768 CSS px and above.
- Mobile modal must provide dialog semantics, focus containment/restoration, Escape and safe backdrop dismissal, and internal scrolling using existing Alpine `x-trap`; add no dependency.
- Desktop/tablet retain inline collapsible Admin card behavior and initialize open where existing filters were previously visible.
- Use base/default field sizing, full-width `min-w-0` controls, responsive grids, 16px field-grid gaps, and approximately 16px mobile / 20px wider panel padding.
- Preserve route, method, field names, query keys, validation, Livewire properties/actions/events, URL state, sorting, pagination, export, draft/applied state, and apply/reset behavior.
- Keep compact status quick-filter pills visible inline on all viewports; do not put them in the mobile modal.
- Keep generic modal-only `x-ui.filter-panel` and Alpine-local `x-ui.modal` distinct from Admin adaptive ownership.
- Light and Dark themes remain supported. Respect reduced motion and the existing focus token.
- No document, page, panel, form, or modal horizontal overflow; wide tables may scroll only inside their own wrapper.
- After every source edit, re-fetch the exact saved file and inspect it. Run PHP lint, focused Pest, Pint, Blade render/compile, and browser checks when a local runtime is available. If not, record them as unverified; do not claim completion.
- Do not mark RED unless the focused test actually runs and fails on the expected assertion.

## Review Focus

1. Breakpoint transitions at 767/768/769px must not leave the mobile overlay open or remount/duplicate controls.
2. Long field labels, long select options, and long search values must wrap or constrain within 360px without page-level overflow.
3. A mobile dialog opened by keyboard must trap focus, close with Escape, and restore focus to its trigger.
4. Livewire draft/applied values and loading/disabled actions on Kehadiran must remain bound to the same single controls.
5. GET forms with existing query strings must preserve exact query keys and reset destinations; quick status pills must remain directly visible on mobile.

---

### Task 1: Adaptive Admin filter-panel owner

**Files:**
- Modify: `resources/views/components/admin/filter-panel.blade.php`
- Modify: `tests/Feature/ReportUiComponentsTest.php`
- Keep unchanged: `resources/views/components/ui/filter-panel.blade.php`, `resources/views/components/ui/modal.blade.php`

**Interfaces:**
- Consumes: current `x-admin.filter-panel` props `padding`, `collapsible`, `title`, `summary`, and `open`; default slot; existing `x-ui.button` and `x-ui.filter-toggle`.
- Produces: the same public Blade component API, with one slot render and responsive behavior. Do not add a second page-owned state API or alter the generic modal API.

- [ ] **Step 1: Add failing owner tests** in `ReportUiComponentsTest.php`:
  - Assert the adaptive Admin component renders exactly one copy of a uniquely named slot control.
  - Assert the mobile trigger references the same panel ID, has an accessible name and expanded state, and the panel has dialog semantics plus `x-trap.noscroll`.
  - Assert desktop disclosure controls remain available and the existing `collapsible=false` card remains a plain card.
  - Assert the generic modal filter test remains unchanged and still renders through `x-ui.modal`.
- [ ] **Step 2: Run the focused test and observe expected assertion failures.**
  Run: `php artisan test tests/Feature/ReportUiComponentsTest.php`
  Expected: new adaptive Admin assertions fail before implementation; existing generic modal tests pass.
- [ ] **Step 3: Implement the adaptive presentation** in `admin/filter-panel.blade.php`. Keep the slot rendered once; use one Alpine state owner with a `matchMedia('(min-width: 768px)')` change listener to select the presentation and close the mobile overlay when crossing to tablet/desktop. Reuse `x-ui.filter-toggle`/button primitives as appropriate. Apply role/aria-modal/focus trap only while the mobile overlay is open; restore focus and avoid background scrolling. Preserve current desktop open/collapse behavior.
- [ ] **Step 4: Run the focused test again.**
  Run: `php artisan test tests/Feature/ReportUiComponentsTest.php tests/Feature/UiModalComponentTest.php`
  Expected: PASS; generic modal behavior and existing modal accessibility tests are unchanged.
- [ ] **Step 5: Run syntax/style checks and inspect saved source.**
  Run: `php -l resources/views/components/admin/filter-panel.blade.php` and `vendor/bin/pint --test resources/views/components/admin/filter-panel.blade.php` where supported.
- [ ] **Step 6: Commit** the owner and focused tests as one coherent commit.

### Task 2: Kehadiran fields and workflow

**Files:**
- Modify: `resources/views/components/admin/attendance-filters.blade.php`
- Modify: `resources/views/pages/admin/⚡kehadiran.blade.php`
- Test: `tests/Feature/AdminAttendancePageTest.php`

**Interfaces:**
- Consumes: adaptive `x-admin.filter-panel` from Task 1; existing `x-admin.attendance-filters` props and Livewire filter properties/actions.
- Produces: the same eight filter fields and existing `applyFilters` / `resetAdditionalFilters` behavior, with base-sized controls and responsive layout.

- [ ] **Step 1: Add failing presentation assertions** to `AdminAttendancePageTest.php`: one instance of each named filter control; base field sizing (no `size="sm"` on the eight filter fields); 16px grid gaps; mobile dialog trigger and panel; desktop inline disclosure; existing date range, draft/apply/reset tests remain intact.
- [ ] **Step 2: Run the focused attendance tests and record the expected failures.**
  Run: `php artisan test tests/Feature/AdminAttendancePageTest.php`
- [ ] **Step 3: Update `attendance-filters.blade.php`** to use base-sized date/select/input controls, `gap-4` field rhythm, `min-w-0` and full-width controls, responsive one/two/four-column layout where content supports it, and consistent action spacing. Keep the existing filter-count summary and slot-owned actions.
- [ ] **Step 4: Update the Kehadiran form composition** in `⚡kehadiran.blade.php` only as needed to use the adaptive owner and fit the 8 fields at mobile/tablet/desktop widths. Do not change Livewire bindings or filter logic.
- [ ] **Step 5: Run focused tests.**
  Run: `php artisan test tests/Feature/AdminAttendancePageTest.php`
  Expected: PASS, including existing draft/applied, date range, reset, export, and findings tests.
- [ ] **Step 6: Run Blade/PHP checks, inspect rendered markup, and commit.**

### Task 3: Rekap Harian filter composition

**Files:**
- Modify: `resources/views/pages/admin/⚡daily-attendance.blade.php`
- Test: `tests/Feature/AdminDailyAttendanceLivewireTest.php`

**Interfaces:**
- Consumes: adaptive `x-admin.filter-panel`; existing URL-bound Livewire properties `search`, `status`, and `activity`.
- Produces: same search/status/activity controls, validation, immediate binding, and `resetFilters` behavior.

- [ ] **Step 1: Add failing assertions** for one instance of each filter control, mobile dialog semantics, tablet/desktop inline panel, base-sized controls, responsive field/action gaps, and no duplicate field IDs.
- [ ] **Step 2: Run** `php artisan test tests/Feature/AdminDailyAttendanceLivewireTest.php` and record expected assertion failures.
- [ ] **Step 3: Adapt the existing filter composition** to the Admin adaptive owner; use base-sized controls and the approved grid/padding rhythm without converting immediate Livewire bindings into deferred form submission.
- [ ] **Step 4: Re-run** `php artisan test tests/Feature/AdminDailyAttendanceLivewireTest.php`.
  Expected: PASS, including URL restoration, validation, reset, and pagination tests.
- [ ] **Step 5: Inspect Blade output and commit.**

### Task 4: Audit Log GET filter form

**Files:**
- Modify: `resources/views/pages/admin/audit-logs/index.blade.php`
- Create or extend: `tests/Feature/AdminAuditLogPageTest.php` (first confirm no equivalent test exists in the current tree).

**Interfaces:**
- Consumes: adaptive `x-admin.filter-panel`; existing GET search/date range fields.
- Produces: unchanged `from` and `to` query keys, validation, search, and reset destination.

- [ ] **Step 1: Add failing page tests** for one copy of search/from/to controls, responsive Admin panel semantics, base sizing and 16px spacing; assert GET query keys remain exactly `q`, `from`, and `to` (confirm exact current names from the view before asserting) and that reversed/invalid ranges retain current validation behavior.
- [ ] **Step 2: Run** `php artisan test tests/Feature/AdminAuditLogPageTest.php` and record expected failures.
- [ ] **Step 3: Adapt only the filter presentation**; do not alter the audit query, date validation, pagination, or read-only log content.
- [ ] **Step 4: Run the new focused test** and any existing audit-log-related test discovered in the tree.
- [ ] **Step 5: Inspect Blade output and commit.**

### Task 5: Client and Project GET filter forms

**Files:**
- Modify: `resources/views/pages/admin/clients/index.blade.php`
- Modify: `resources/views/pages/admin/projects/index.blade.php`
- Test: `tests/Feature/AdminClientLocationTest.php`
- Test: `tests/Feature/AdminProjectTest.php`

**Interfaces:**
- Consumes: adaptive `x-admin.filter-panel`; existing GET form fields and request-derived values.
- Produces: unchanged query keys, result filtering, and reset behavior.

- [ ] **Step 1: Add failing assertions** in both existing test files for mobile dialog trigger/panel, desktop/tablet disclosure, one instance of each field, base-sized controls, `min-w-0`, responsive grids, and 16px gaps.
- [ ] **Step 2: Run** `php artisan test tests/Feature/AdminClientLocationTest.php tests/Feature/AdminProjectTest.php` and record expected failures.
- [ ] **Step 3: Adapt Client search** to a responsive one-field form with action wrapping that does not clip at 360px.
- [ ] **Step 4: Adapt Project search/client/site/type/status fields** to a responsive grid that uses the available width without forcing a narrow desktop-like row on tablet.
- [ ] **Step 5: Re-run** the two focused suites; existing search, filters, sort, and pagination behavior must remain unchanged.
- [ ] **Step 6: Inspect Blade output and commit.**

### Task 6: Employee management GET filter form

**Files:**
- Modify: `resources/views/pages/admin/employees/index.blade.php`
- Test: `tests/Feature/AdminEmployeePageTest.php`

**Interfaces:**
- Consumes: adaptive `x-admin.filter-panel`; existing `filterOpen` state only if still required by other page UI; GET query fields `q` and `status`.
- Produces: unchanged employee search/status filters, sorting links, reset URL, result summary, and pagination.

- [ ] **Step 1: Add failing assertions** for the mobile adaptive trigger, same form/control IDs, desktop/tablet inline presentation, and preserved `q`/`status` query behavior.
- [ ] **Step 2: Run** `php artisan test tests/Feature/AdminEmployeePageTest.php` and record expected assertion failures.
- [ ] **Step 3: Replace the modal-only wrapper** with the adaptive Admin owner. Remove only page-owned Alpine state that becomes redundant; retain state still used elsewhere.
- [ ] **Step 4: Re-run** `php artisan test tests/Feature/AdminEmployeePageTest.php`.
  Expected: PASS, including existing filter/sort/reset/pagination behavior.
- [ ] **Step 5: Inspect Blade output and commit.**

### Task 7: Keep compact status quick-filter pills inline

**Files:**
- Modify: `resources/views/pages/admin/attendance-corrections/index.blade.php`
- Modify: `resources/views/pages/admin/leave-requests/index.blade.php`
- Modify: `resources/views/pages/admin/overtime-requests/index.blade.php`
- Test: extend the closest existing workflow tests or create `tests/Feature/AdminQuickStatusFilterPresentationTest.php`.

**Interfaces:**
- Consumes: current request-query-driven status pill arrays and route URLs.
- Produces: status navigation remains visible and directly usable on mobile, tablet, and desktop; no status semantics or URL changes.

- [ ] **Step 1: Add failing assertions** that the three status groups are not hidden behind the adaptive mobile dialog or a collapsed disclosure, every status option keeps its current `href`/query parameters and active state, and the group wraps without horizontal page overflow.
- [ ] **Step 2: Run the focused quick-status test and record expected failures.**
- [ ] **Step 3: Remove the collapsible wrapper from these compact navigation groups or use its non-collapsible card mode; keep the pill group itself visible inline at all widths.**
- [ ] **Step 4: Re-run the focused test and relevant correction/leave/overtime workflow tests.**
- [ ] **Step 5: Inspect Blade output and commit.**

### Task 8: Reconcile component ownership, page adoption, and QA contracts

**Files:**
- Modify: `docs/ui/UX-CONTRACT.md`
- Modify: `docs/ui/COMPONENT-OWNERSHIP.md`
- Modify: `docs/ui/PAGE-ADOPTION-MATRIX.md`
- Modify: `docs/ui/UI-FOUNDATION-QA.md`
- Modify if needed: `docs/superpowers/specs/2026-11-12-admin-responsive-filter-panel-design.md`
- Modify if needed: `docs/superpowers/plans/2026-11-11-sanmal-ui-redesign-master-plan.md`

- [ ] **Step 1: Update ownership/API docs** so `x-admin.filter-panel` owns one adaptive Admin form DOM; `x-ui.filter-panel` remains modal-only and `x-ui.filter-toggle` remains a trigger primitive.
- [ ] **Step 2: Update UX and adoption contracts** for all completed Admin form consumers and the always-visible quick-pill exceptions. Do not mark any route visually complete until source and QA evidence exist.
- [ ] **Step 3: Update the QA checklist** for 360, 390, 768, 1024, 1280px and 767/768/769px; Light/Dark; keyboard/focus; Escape/backdrop; reduced motion; long labels/options; internal modal scroll; and no document-level horizontal overflow.
- [ ] **Step 4: Re-fetch all changed documentation and verify ownership descriptions agree with the final component API.**
- [ ] **Step 5: Commit documentation as a separate docs-only commit.**

### Task 9: Full verification and owner handoff

- [ ] **Step 1: Run focused tests together:**
  `php artisan test tests/Feature/ReportUiComponentsTest.php tests/Feature/UiModalComponentTest.php tests/Feature/AdminAttendancePageTest.php tests/Feature/AdminDailyAttendanceLivewireTest.php tests/Feature/AdminAuditLogPageTest.php tests/Feature/AdminClientLocationTest.php tests/Feature/AdminProjectTest.php tests/Feature/AdminEmployeePageTest.php tests/Feature/AdminQuickStatusFilterPresentationTest.php`
  Adjust only if the audit/quick-status test was added to an existing file instead.
- [ ] **Step 2: Run required project checks:** `composer lint:check`, `composer types:check`, and `npm run build`; run the repository's relevant full Pest suite where available.
- [ ] **Step 3: Run browser QA** for each affected route at 360, 390, 767, 768, 769, 1024, and 1280px in Light and Dark. Verify modal keyboard behavior, breakpoint transitions, field usability, quick-pill visibility, and table-local scrolling.
- [ ] **Step 4: Record exact commands, output, browser evidence, and tested commit SHA in `docs/ui/UI-FOUNDATION-QA.md`.**
- [ ] **Step 5: Inspect final diff, verify all changed files at the branch head, and report separate statuses for content committed, syntax verified, focused tests verified, broader suite verified, and browser QA verified. Do not merge PR #41.**

---

## Handoff

**Execution authorized by owner on 2026-11-12.** Implement sequentially through the GitHub Connector on `feature/ui-foundation-standardization`, committing each coherent source/test/documentation slice to the existing umbrella PR #41. Do not create another branch/worktree, merge, rebase, or change the PR base.

The ChatGPT session has no local repository checkout or Laravel/browser runtime. Use GitHub Actions results only when an actual workflow run is available; otherwise report syntax, Pest, Pint, static-analysis, build, and browser checks as not run rather than inferring success from committed content. The owner will perform the final localhost browser inspection across the documented viewport/theme matrix and report any issues for correction. Keep the PR open and unmerged for owner review.
