# Admin Application Shell & Projects Responsive Design Specification

**Status:** Approved design direction; implementation pending
**Date:** 2026-11-13
**Repository:** `leonsmith128/pt-sanmal`
**Base branch:** `main`
**Work branch:** `feature/admin-projects-shell-responsive`
**Delivery:** One draft pull request, four sequential batches

## 1. Problem

The `/admin/projects` page, when opened by an Admin account on a mobile viewport, currently shows the Employee bottom navigation. The page itself is an Admin page, so its mobile navigation context is inconsistent with the authenticated role and route.

The existing desktop Admin sidebar is the navigation source to preserve. The Employee mobile bottom navigation is an intentional Employee experience and must remain intact.

The Projects page also needs a responsive visual refinement, but its domain behavior and existing CRUD/filter contracts must not be changed as part of this work.

## 2. Approved design direction

### 2.1 Admin mobile shell

Use the existing Admin navigation as the source of truth at every viewport.

- Desktop Admin keeps the current Admin sidebar.
- Mobile Admin uses a compact top navigation/header with a hamburger control.
- The hamburger opens the Admin sidebar as a drawer/overlay.
- Admin pages do **not** render the Employee bottom navigation.
- Do not create a second, reduced Admin bottom-navigation system.
- Reuse existing shell primitives where appropriate; do not duplicate navigation definitions.
- Employee retains the current Employee bottom navigation and Employee shell.
- Route context remains relevant: personal/Employee-dialect routes that an Admin is authorized to visit must be assessed in the audit before changing current route-specific behavior. Do not replace route-aware behavior with a simplistic role-only check.

### 2.2 Mobile Admin navigation auto-hide/reveal

The mobile Admin navigation affordance (top bar/hamburger trigger) should conserve vertical space while remaining quickly reachable:

- At the top of the page, the navigation bar is visible.
- When the user scrolls down beyond a small movement threshold, hide the compact navigation bar/hamburger.
- When the user scrolls upward, reveal it after a short, intentional direction-stability delay so small scroll jitter does not cause flicker.
- The drawer itself is opened explicitly by the hamburger. Once open, it stays open until the user closes it, selects a destination, presses Escape, or activates the backdrop. Scrolling must not unexpectedly dismiss an open drawer.
- Returning to the top always restores the visible navigation bar.
- Ignore tiny scroll deltas and avoid rapid show/hide oscillation. Use a restrained transition consistent with SanMal motion tokens and honor reduced-motion preferences.
- Scroll handling must be passive/lightweight and must not introduce layout shifts or interfere with the page's own scroll container.
- The exact threshold, delay, and transition duration must be selected during implementation after inspecting existing motion conventions; document the chosen values in the audit/implementation notes.

This behavior is specific to the mobile Admin shell. It must not be applied to Employee bottom navigation unless existing Employee behavior explicitly requires it.

### 2.3 Projects page visual direction

Keep the established SanMal visual language and the current card-based information architecture.

- Keep the page title, short explanatory text, and primary “Tambah proyek” action.
- Desktop keeps the Admin sidebar and a multi-column project-card grid.
- Mobile uses a single-column project-card list.
- Desktop filter panel is expanded by default and remains collapsible.
- Mobile filter controls are initially collapsed behind a “Filter” trigger; opening reveals a single-column filter form.
- Show a clear active-filter count and a reset action only when meaningful.
- Preserve the existing search, Client, Site, service-type, and status filter semantics.
- Improve card hierarchy: project name, project code/service type, status, Client, Site, attendance-record summary, project detail action, and edit action.
- Keep semantic status colors tied to actual domain statuses. Do not invent statuses or change status meaning.
- Do not add project photos, charts, summary KPIs, or other new domain features without evidence that the current data model and product requirements support them.
- Keep pagination discoverable and usable at narrow widths.
- Provide distinct and accessible empty-dataset and no-filter-results states if current page behavior supports both.
- Preserve light/dark theme support and existing design tokens. Avoid introducing hard-coded one-off colors.

## 3. Interaction and accessibility requirements

- Hamburger is a real button with an accessible name and expanded state.
- Drawer supports keyboard focus, Escape dismissal, backdrop dismissal, and sensible focus return.
- Hidden mobile navigation must not leave invisible focusable controls in the tab order.
- Project card actions remain distinct controls; the card itself must not create nested interactive targets.
- Filter controls have programmatic labels and visible focus states.
- Status meaning is conveyed by text, not color alone.
- Respect reduced-motion preferences for navigation and disclosure transitions.
- Ensure sticky/overlay navigation does not cover page headings, form controls, pagination, or bottom content.

## 4. Non-goals and constraints

- No changes to project business logic, authorization rules, validation, persistence, relationships, or attendance calculations.
- No replacement of Livewire or Alpine patterns without a demonstrated need.
- No new UI framework or dependency.
- No global navigation redesign beyond the Admin/Employee shell behavior needed to fix the reported mismatch.
- No Employee navigation redesign.
- No automatic merge.

## 5. Four-batch delivery and acceptance gates

### Batch 1 — Audit

Deliver an audit report documenting:
- Current shell/layout selection and role/route decision points.
- Why an Admin session receives the Employee mobile dock.
- Existing sidebar, mobile header, drawer, and Employee dock ownership.
- Relevant Blade, Livewire, Alpine, CSS, and test coverage.
- Admin users visiting Employee-dialect/personal routes and the expected behavior.
- Existing responsive, theme, and motion conventions.
- Exact files and tests proposed for subsequent batches.

Acceptance: root cause is demonstrated from source; no production UI behavior is changed in this batch; audit findings and implementation boundaries are documented.

### Batch 2 — Admin shell correction

Deliver:
- Correct Admin mobile shell with hamburger and Admin sidebar drawer.
- Employee bottom navigation preserved for Employee context.
- Admin mobile navigation auto-hide on downward scroll and reveal on upward scroll with direction-stability delay.
- Drawer remains stable while open and supports keyboard/backdrop dismissal.
- Regression tests for Admin, Employee, and relevant Admin personal/Employee-dialect routes.

Acceptance: Admin `/admin/projects` has no Employee bottom dock; Employee navigation is unchanged; scroll behavior is stable and accessible; relevant shell tests pass.

### Batch 3 — Admin Projects refinement

Deliver:
- Responsive page header and primary action.
- Desktop and mobile filter behavior.
- Refined project-card hierarchy and action placement.
- Status, pagination, empty/no-results, loading/error states where supported by existing behavior.
- Light/dark theme and keyboard/focus refinement.

Acceptance: existing project CRUD, authorization, filter semantics, query-string/state behavior, pagination, and Livewire contracts remain unchanged; responsive UI checks and targeted tests pass.

### Batch 4 — Consistency and regression

Deliver:
- Cross-check shell and Projects page against canonical SanMal UI patterns and adjacent Admin pages.
- Check desktop, tablet, and mobile breakpoints; light and dark themes.
- Check accessibility, long labels, empty data, no matches, and navigation edge cases.
- Run focused tests, relevant feature suite, Pint, and frontend build as appropriate.
- Final consistency report and unresolved-risk list.

Acceptance: no known visual or functional regression in affected Admin/Employee navigation; all required checks are recorded; PR remains draft until review readiness is explicitly confirmed.

## 6. Verification matrix

| Context | Expected shell/navigation | Key checks |
|---|---|---|
| Admin, desktop, Admin route | Admin sidebar | No Employee dock; current desktop behavior preserved |
| Admin, mobile, Admin route | Compact Admin header + Admin drawer | Auto-hide down, delayed reveal up, drawer interactions |
| Employee, mobile | Existing Employee shell + bottom navigation | No visual or interaction regression |
| Employee, desktop | Existing Employee shell | No visual or interaction regression |
| Admin on authorized personal/Employee-dialect route | Existing audited route-specific context | Preserve intended navigation context; do not infer from role alone |
| Projects, desktop | Admin shell + grid cards + expanded collapsible filters | Layout, filtering, pagination, CRUD |
| Projects, mobile | Admin shell + single-column cards + collapsed filter trigger | No Employee dock, no horizontal overflow, usable actions |

## 7. Design decisions to preserve

1. Admin mobile uses hamburger + Admin sidebar drawer, not a bottom navigation.
2. Employee keeps its existing bottom navigation.
3. The Admin mobile navigation affordance hides while scrolling down and reappears while scrolling up after a short stability delay.
4. Projects remains card-based; the work is refinement, not a total redesign.
5. One feature branch and one draft PR target `main`; four batches are separated by reviewable commits.


## Follow-up decision — Admin on personal Employee routes (2026-11-13)

Clarification from screenshot review: shell navigation is selected by authenticated role, while the visual dialect remains route-aware.

- Admin/Superadmin accounts retain the Admin mobile hamburger + existing Flux sidebar drawer on authorized personal Employee routes (including `/absensi`). Their sidebar continues to include personal links and grouped administration sections.
- Do not render the Employee bottom dock or its bottom-padding compensation for Admin/Superadmin accounts, even when the current route uses Employee page composition/styles.
- Actual Employee accounts keep their existing bottom dock unchanged.
- Ensure the shared authenticated main surface explicitly grows to available width (`w-full min-w-0 flex-1`) to prevent intrinsic-width collapse in narrow layouts.

This supersedes the earlier ambiguous phrase “Employee routes retain the existing Employee mobile dock” for Admin/Superadmin sessions only; it does not change route authorization or personal attendance business rules.
