# Admin Shell & Projects Responsive Refinement Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Correct Admin mobile navigation and refine `/admin/projects` responsively without changing project-domain behavior or regressing Employee navigation.

**Architecture:** Keep the existing Admin sidebar/navigation definition as the source of truth. Resolve the mobile shell using the repository's existing route-aware shell conventions, with Admin using a hide/reveal compact header and drawer while Employee retains its current dock. Refine the Projects Blade/Livewire view in place using existing SanMal tokens and components.

**Tech Stack:** Laravel, Blade, Livewire, Alpine.js, Tailwind CSS, existing SanMal UI components and PHPUnit feature tests (confirm exact versions and conventions during Batch 1).

**Spec:** `docs/superpowers/specs/2026-11-13-admin-shell-projects-responsive-design.md`

## Global Constraints

- Base branch is `main`; feature branch is `feature/admin-projects-shell-responsive`.
- Deliver four sequential batches in one draft PR.
- Admin mobile uses hamburger + Admin sidebar drawer; no Employee bottom navigation on Admin routes.
- Employee keeps its existing bottom navigation.
- The mobile Admin navigation bar hides on downward scroll and reappears on upward scroll after a direction-stability delay.
- An open drawer is not dismissed by scrolling; dismiss through close control, destination selection, Escape, or backdrop.
- Projects remains card-based and retains existing domain, authorization, validation, filtering, pagination, and Livewire contracts.
- Reuse existing components, tokens, and dependencies; do not introduce a new framework or dependency.
- Respect light/dark themes, keyboard access, and reduced-motion preferences.
- Do not merge the PR automatically.

## Review Focus

- Admin accounts with an Employee profile: verify shell selection does not depend only on profile existence.
- Admin users on authorized personal/Employee-dialect routes: preserve intended route-specific shell behavior.
- Scroll jitter, quick direction reversals, top-of-page state, and nested scroll containers: navigation must not flicker or trap the user.
- Drawer open during scroll, keyboard navigation, Escape, backdrop click, and focus return: drawer state remains predictable.
- Narrow screens, long project/client/site names, zero projects, zero filter matches, and pagination edges: content remains readable and operable.

---

## File and responsibility map

Exact paths must be confirmed in Batch 1 before implementation; do not create parallel shell components if an existing canonical owner is present.

- Inspect: `resources/views/layouts/app/sidebar.blade.php` — current sidebar and mobile dock selection.
- Inspect: existing Admin/Employee layout, header, sidebar, mobile navigation, and shared UI component files identified by the audit.
- Inspect: existing shell tests, including `tests/Feature/EmployeeMobileNavigationTest.php`, `tests/Feature/EmployeeShellTest.php`, and `tests/Feature/AppSidebarComposerTest.php` where present.
- Inspect: Admin Projects route, Livewire component, Blade view, related component tests, and CSS/Alpine behavior.
- Batch 1 output: `docs/superpowers/audits/2026-11-13-admin-projects-shell-audit.md`.
- Batch 2 modifies only the audited shell/navigation owners and their focused tests.
- Batch 3 modifies only the audited Projects page/component owners and their focused tests.
- Batch 4 adds/updates regression tests and final report: `docs/superpowers/audits/2026-11-13-admin-projects-shell-consistency-report.md`.

## Batch 1 — Audit and root-cause verification

### Task 1: Map shell selection and reproduce the role/route mismatch

**Files:**
- Inspect: `resources/views/layouts/app/sidebar.blade.php`
- Inspect: shell/layout/navigation components and composers discovered from the layout.
- Inspect: `tests/Feature/EmployeeMobileNavigationTest.php`
- Inspect: `tests/Feature/EmployeeShellTest.php`
- Inspect: `tests/Feature/AppSidebarComposerTest.php`

- [ ] Trace the variables and conditions selecting desktop sidebar, mobile header, drawer, and Employee dock.
- [ ] Trace Admin users with and without Employee profiles on Admin routes and authorized personal/Employee-dialect routes.
- [ ] Identify the canonical navigation configuration and component ownership; record any duplicate definitions.
- [ ] Run the existing focused shell tests and record the exact command and result.
- [ ] Write `docs/superpowers/audits/2026-11-13-admin-projects-shell-audit.md` with root cause, route/role matrix, component map, motion conventions, exact implementation files, and regression gaps.
- [ ] Commit: `docs: audit admin mobile shell and projects page`.

**Batch gate:** root cause is proven from current source; no production behavior has changed.

## Batch 2 — Correct Admin mobile shell

### Task 2: Pin the route-aware shell contract with tests

**Files:**
- Modify: existing shell feature tests identified in Task 1.
- Test: existing Admin/Employee shell tests; add a focused test file only if no current owner fits.

- [ ] Add failing assertions that Admin on `/admin/projects` does not render Employee bottom navigation and exposes the Admin hamburger/drawer entry point.
- [ ] Add assertions that Employee mobile navigation still renders unchanged.
- [ ] Add cases for Admin users with an Employee profile and relevant authorized personal/Employee-dialect routes, using the audited expected behavior.
- [ ] Run the focused tests and confirm the new assertions fail for the reported defect.

### Task 3: Implement the smallest canonical shell correction

**Files:**
- Modify: exact shell/navigation owner(s) named by the audit.
- Modify: existing shell tests from Task 2.

- [ ] Correct the route-aware mobile dock decision without duplicating Admin navigation definitions.
- [ ] Ensure Admin mobile renders hamburger + the existing Admin sidebar as a drawer; Employee dock remains scoped to Employee context.
- [ ] Run focused shell tests and confirm all cases pass.
- [ ] Commit: `fix: use admin navigation in admin mobile shell`.

### Task 4: Add Admin navigation hide/reveal behavior

**Files:**
- Modify: audited Admin mobile header/navigation owner.
- Modify: existing shell tests; add browser/component coverage following repository conventions.

- [ ] Add failing coverage for visible-at-top, hide-after-downward-scroll threshold, reveal-after-upward-scroll stability delay, and always-visible-at-top behavior.
- [ ] Add coverage that small scroll deltas do not flicker the header and an open drawer is not dismissed by scrolling.
- [ ] Implement lightweight passive scroll-direction handling in the existing Alpine/JavaScript owner; use existing motion tokens where available.
- [ ] Choose and document threshold, direction-stability delay, and transition duration based on existing project conventions; do not hard-code arbitrary values if tokens/configuration exist.
- [ ] Ensure hidden controls are not focusable, reduced-motion is respected, and the header does not cause content layout shift.
- [ ] Verify Escape, backdrop, close button, destination selection, and focus return for the drawer.
- [ ] Run the focused shell and browser tests.
- [ ] Commit: `feat: add scroll-aware admin mobile navigation`.

**Batch gate:** Admin Projects mobile shows no Employee dock; Admin drawer is usable; hide/reveal behavior is stable; Employee behavior is unchanged.

## Batch 3 — Refine Admin Projects

### Task 5: Capture current Projects behavior and add visual contract tests

**Files:**
- Inspect/modify: exact Admin Projects Livewire component and Blade view identified in Task 1.
- Modify: existing Projects feature tests; add focused tests only where necessary.

- [ ] Record current filter names/semantics, pagination behavior, query-string behavior, CRUD entry points, authorization, and loading states.
- [x] Existing tests preserve filter semantics, site filtering, and CRUD; added reset/no-results coverage before visual refactoring.
- [ ] Run targeted Projects tests and confirm baseline behavior.

### Task 6: Refine responsive page header and filters

**Files:**
- Modify: audited Projects Blade view and existing shared filter components only where appropriate.
- Test: Projects feature tests and responsive/browser checks following repository conventions.

- [x] Keep the page title, description, and primary add-project action; refine responsive spacing and alignment.
- [x] Desktop: filters expanded by default in a collapsible panel.
- [x] Mobile: filters collapsed behind a Filter trigger; expanded controls stack in one column.
- [x] Show active-filter count and a reset action only when meaningful; preserve all existing filter semantics.
- [x] Preserve labels and add an accessible search clear control with focus return; explicit Apply semantics remain unchanged. Browser overflow/focus verification is pending.
- [x] Targeted filter tests pass in CI; browser responsive checks remain pending.
- [x] Commits: `feat: refine admin projects header and filters` (source changes are committed in the feature branch).

### Task 7: Refine project cards and page states

**Files:**
- Modify: audited Projects card markup/component and pagination/empty-state owner.
- Test: existing Projects feature tests and any focused component tests.

- [x] Establish the hierarchy: project name; code/service type; status; Client; Site; attendance-record summary; Detail and Edit actions.
- [x] Preserve the existing ProjectStatus enum labels and current semantic badge mapping.
- [x] Preserve distinct Detail and Edit controls; disclosure and edit link are separate interactive elements.
- [x] Keep a single-column mobile list, two-column tablet grid, and three-column wide-desktop grid; long names retain break-word behavior. Browser checks remain pending.
- [x] Preserve the existing paginator; distinguish empty dataset from filtered no-results. Loading/error states are not applicable to this synchronous controller-rendered GET index; existing flash/error owners remain unchanged.
- [ ] Verify light/dark themes and keyboard focus in a real browser (source retains semantic theme tokens and focus-visible states).
- [x] Targeted AdminProjectTest passes in CI (11 tests, 73 assertions); browser responsive checks remain pending.
- [x] Commit: `feat: refine admin project cards and responsive states` (source changes are committed in the feature branch).

**Batch gate:** CRUD, authorization, validation, filter semantics, pagination, and Livewire contracts are unchanged; visual requirements pass.

## Batch 4 — Consistency and regression

### Task 8: Cross-page consistency and accessibility audit

**Files:**
- Inspect: affected Admin pages sharing the shell and components.
- Modify: only directly related regressions discovered by the audit.
- Create: `docs/superpowers/audits/2026-11-13-admin-projects-shell-consistency-report.md`.

- [ ] Compare Admin Projects header, filters, cards, buttons, badges, sidebar, and mobile header with canonical adjacent Admin pages.
- [ ] Verify Admin and Employee shell separation without forcing identical navigation composition.
- [ ] Check desktop, tablet, and mobile; light and dark; keyboard and reduced-motion.
- [ ] Check long labels, empty dataset, no results, pagination edges, Admin with Employee profile, and authorized personal routes.
- [ ] Record each finding, severity, resolution, and remaining risk in the consistency report.
- [ ] Commit: `test: verify admin shell and projects consistency`.

### Task 9: Final regression and PR readiness

**Files:**
- Test: affected shell and Projects suites.
- Verify: repository-standard Pint, frontend build, and broader relevant tests.

- [ ] Run focused shell tests.
- [ ] Run focused Projects tests.
- [ ] Run the broader relevant feature suite.
- [ ] Run Laravel Pint in the repository's prescribed mode.
- [ ] Run the frontend build and any repository-required static checks.
- [ ] Perform browser QA at representative desktop/tablet/mobile widths, including scroll hide/reveal and open-drawer behavior.
- [ ] Review the complete diff for accidental domain logic, route, authorization, or Employee changes.
- [ ] Update the draft PR description with batch outcomes, test evidence, and remaining risks; keep it draft until review readiness is explicitly approved.

**Final gate:** all checks and QA evidence are recorded; no known Admin/Employee navigation regression; PR remains unmerged.

---

## Execution notes

- Execute batches sequentially; do not begin Batch 3 before Batch 2 passes its gate.
- Use test-first changes for shell and page behavior.
- Prefer small commits aligned with the batch/task boundaries.
- If the audit disproves the initial hypothesis about Employee-profile detection, update the spec/plan before implementing the shell fix.
- If an existing canonical component or test path differs from the inspected candidate, update the file map based on repository evidence rather than creating a parallel implementation.
