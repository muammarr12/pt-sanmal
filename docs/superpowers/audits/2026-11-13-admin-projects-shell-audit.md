# Admin Mobile Shell & Projects — Batch 1 Audit

**Date:** 2026-11-13
**Audited ref:** `main`
**Feature branch:** `feature/admin-projects-shell-responsive`
**PR:** #43 (Draft)
**Scope:** Read-only source audit. No application code changed.

## Executive summary

The reported Employee bottom dock on `/admin/projects` is explained by the current rendering condition in `resources/views/layouts/app/sidebar.blade.php`.

The layout computes:

- `$employeeDialect` from either `$isEmployee` or a set of personal/Employee route names.
- `$sidebarEmployee` from the authenticated user's Employee relationship, supplied by `AppSidebarComposer`.

The desktop sidebar uses `$isManager` to render the manager navigation tree, while the Employee mobile dock currently renders when **either** `$sidebarEmployee` **or** `$employeeDialect` is truthy:

```blade
@if ($sidebarEmployee || $employeeDialect)
    <x-ui.mobile-nav :unread-decisions="$unseenRequestDecisions ?? 0" />
@endif
```

Consequently, a manager account that also has an Employee profile can receive the Employee dock on an Admin route such as `/admin/projects`, even though the route is not in the Employee-dialect route list. This is consistent with the supplied screenshot and should be verified with a regression test using an Admin user with an Employee relation.

There is already a mobile Flux header with a hamburger toggle and a Flux sidebar component. The Admin navigation tree is already rendered in that sidebar for manager accounts. The likely correction is therefore a narrow condition fix, not a new Admin bottom-navigation component or duplicated menu tree.

## 1. Current shell selection

### Source: `resources/views/layouts/app/sidebar.blade.php`

The current view:

1. Computes `$employeeDialect` as `($isEmployee ?? false) || request()->routeIs(...)`.
2. Applies `dialect-employee` or `dialect-admin` to the body.
3. Applies mobile bottom padding `pb-28 lg:pb-0` only when `$employeeDialect` is true.
4. Renders a single Flux sidebar for all authenticated roles.
5. Renders a mobile `<flux:header>` with `<flux:sidebar.toggle ... icon="bars-2">` for all authenticated users.
6. Renders the Employee mobile dock when `$sidebarEmployee || $employeeDialect`.

The Employee-dialect route names currently include:

- `my-dashboard`
- `attendance`
- `attendance-history.*`
- `leave-requests.*`
- `overtime-requests.*`
- `attendance-corrections.*`
- `profile.edit`

The Admin sidebar navigation is already grouped into personal activity (when an Employee relationship exists), operations, approvals, master data, and system sections for manager accounts. The Projects entry is already present and points to `admin.projects.index`.

### Source: `app/View/Composers/AppSidebarComposer.php`

The composer provides:

- `sidebarUser`: authenticated user
- `sidebarEmployee`: `$user?->employee`
- `isManager`: `$user?->isManager() ?? false`
- `isEmployee`: `$user?->isEmployee() ?? false`
- notification and unseen decision counts

This confirms that Employee-profile existence and Employee role are separate concepts. A manager can have an Employee relation and the sidebar deliberately uses it to include the manager's personal-activity navigation group.

## 2. Root cause and expected route behavior

| User / route context | `isEmployee` | Employee relation | `employeeDialect` | Current dock condition | Intended context |
|---|---:|---:|---:|---:|---|
| Employee on dashboard | true | yes | true | yes | Employee dock |
| Admin without Employee profile on dashboard | false | no | false | no | Admin shell |
| Admin with Employee profile on `/admin/projects` | false | yes | false | yes (defect) | Admin shell, no Employee dock |
| Admin with Employee profile on personal route such as `/attendance` | false | yes | true (route) | yes | Preserve route-specific personal context |
| Superadmin on `/admin/projects` | false | depends on profile | false unless Employee relation triggers current condition | potentially yes | Admin shell, no Employee dock |

The route-aware Employee dialect should not be replaced with a role-only check: an Admin/manager may intentionally access personal Employee-dialect routes. The smallest likely fix is to align dock rendering with the already-computed `$employeeDialect`, rather than using Employee-profile existence as an independent trigger. Confirm this against route authorization and existing product expectations before implementation.

A related consistency issue follows from the same mismatch: the dock can currently render on a manager Admin route while body bottom-padding compensation is absent, because padding is keyed only to `$employeeDialect`. This can allow the dock to overlap bottom content. Aligning dock visibility and padding context should remove this mismatch.

## 3. Existing mobile navigation and drawer ownership

### Existing primitives

- Mobile header: `<flux:header ... lg:hidden>`
- Hamburger: `<flux:sidebar.toggle ... icon="bars-2">`
- Sidebar: `<flux:sidebar sticky collapsible ...>`
- Employee dock: `resources/views/components/ui/mobile-nav.blade.php`

The Employee dock has `data-test="employee-mobile-dock"` and is fixed to the bottom of the viewport. It contains five Employee destinations and a central attendance action. It should remain unchanged for Employee context.

The current mobile header is not Admin-specific: it also contains logo, theme toggle, user menu, and notification dropdown. The drawer is the existing Flux sidebar, whose content is role-sensitive via `$isManager` and `$sidebarEmployee`. Do not duplicate its navigation tree.

The drawer should remain open when the page scrolls. The auto-hide requirement applies to the compact mobile header/hamburger affordance when the drawer is closed. When the drawer is open, keep the drawer and its dismissal controls available.

## 4. Existing tests and regression gaps

### Existing tests inspected

- `tests/Feature/EmployeeMobileNavigationTest.php`: verifies Employee dock markup, route links, tactile classes, and mobile bottom padding.
- `tests/Feature/EmployeeShellTest.php`: verifies Employee dialect/touch targets and verifies an Admin without an Employee profile does not use Employee dialect.
- `tests/Feature/AppSidebarComposerTest.php`: verifies manager composer data and Employee composer data, including that manager Employee relationship is null in its manager fixture.
- `tests/Feature/AdminProjectTest.php`: verifies Admin/Superadmin project management, project card summary, GET filter field names, existing responsive filter panel contract, and Employee authorization denial.

### Missing shell regression coverage

Add a case for an Admin user who **does have an Employee relation** visiting `admin.projects.index` and assert:

- Admin route remains `dialect-admin`.
- `data-test="employee-mobile-dock"` is absent.
- Admin hamburger/sidebar toggle remains present.
- Admin navigation still includes the Projects entry.

Add/retain a route-context case for an Admin with Employee relation visiting an authorized personal Employee-dialect route, to document whether the Employee dock is expected there. The current source explicitly includes those route names in `$employeeDialect`, so preserve that behavior unless the audit of middleware/product rules proves otherwise.

Employee regression coverage already exists; keep it and strengthen only if necessary.

### Auto-hide behavior coverage needed

Server-rendered feature tests can verify markup hooks and role scoping, but cannot prove real scroll-direction timing, flicker resistance, focus behavior, or drawer stability. Those require the repository's browser/E2E test convention and a real browser runtime. The GitHub-only environment cannot execute those checks.

## 5. Projects page behavior and design baseline

### Source: `resources/views/pages/admin/projects/index.blade.php`

Current page composition:

- Shared `x-ui.page` and `x-admin.page-header`.
- Primary `Tambah proyek` action.
- `x-admin.filter-panel` configured as collapsible.
- GET filter form with `q`, `client_id`, `location_id`, `project_type`, and `status`.
- Responsive filter grid: one column by default, then 2, 3, and 5 columns at wider breakpoints.
- Card grid: one column by default, two at md, three at lg.
- Each card shows project name, code, service type, status, Client, Site, attendance record count, expandable period/site details, and Edit action.
- Pagination via `$projects->links()`.
- Empty state message: `Belum ada data proyek.`

The shared `x-admin.filter-panel` already implements the responsive contract:

- Mobile trigger opens a dialog-style filter surface with focus trap and Escape/backdrop dismissal.
- Desktop panel is open by default and collapsible.
- It uses `matchMedia('(min-width: 768px)')` and cleans up its media-query listener in Alpine `x-init`.

This means Batch 3 should refine the existing page and shared component only if the visual audit identifies a specific deficiency. Avoid rebuilding the filter behavior already supplied by the shared component.

### Source: `app/Http/Controllers/AdminProjectController.php`

The index query currently:

- Eager-loads Client and Location.
- Counts attendance records.
- Supports `q`, `client_id`, `location_id`, `status`, and `project_type`.
- Orders by newest `created_at`.
- Uses 20 records per page and `withQueryString()`.
- Supplies clients, site locations (optionally constrained by client), ProjectStatus cases, and ProjectType cases.

No controller/query change is required for a visual-only refinement.

### Existing tests

`tests/Feature/AdminProjectTest.php` already covers:
- Admin and Superadmin project CRUD access.
- Project card summary presentation.
- Project ownership and validation invariants.
- Attendance history behavior.
- Employee denial for project management.
- Site filter behavior.
- Existing responsive filter panel and exact GET field names.

Preserve these contracts. Before any card markup change, review selectors asserted by the test suite to avoid changing test semantics merely to match new presentation.

## 6. Motion and implementation considerations

The current shell has no discovered scroll-direction hide/reveal implementation. The mobile header is rendered by Flux and the drawer is owned by Flux sidebar state.

Batch 2 should inspect installed Alpine/Flux versions and existing project motion tokens before selecting implementation details. The GitHub source audit does not establish a current global scroll utility or a standard delay/threshold value.

Requirements:
- Scope scroll behavior to the mobile Admin header only.
- Use a small movement threshold and direction-stability delay to prevent jitter.
- Restore the header at scroll top.
- Avoid content layout shift; prefer a transform/visibility strategy consistent with existing CSS conventions.
- Keep the drawer open and operable during scroll.
- Respect reduced motion.
- Ensure hidden hamburger/header controls cannot receive keyboard focus.
- Avoid a global listener leak; attach and clean up listeners using the project's Alpine lifecycle conventions.

No numeric threshold/delay is prescribed by the current source. Choose and document those values during implementation after checking the installed library documentation and browser behavior.

## 7. Exact likely implementation scope

### Batch 2 candidates (confirm during implementation)

- Modify: `resources/views/layouts/app/sidebar.blade.php` — align Employee dock visibility with the route-aware dialect, then add Admin mobile header hide/reveal behavior around the existing header.
- Modify: `tests/Feature/EmployeeMobileNavigationTest.php` or `tests/Feature/EmployeeShellTest.php` — add manager-with-Employee-profile route regression.
- Possibly add browser/E2E coverage in the existing browser test location, after discovering its convention.

Do not create a second Admin sidebar or Admin mobile navigation menu.

### Batch 3 candidates

- Modify: `resources/views/pages/admin/projects/index.blade.php` only for evidenced visual hierarchy/spacing/card refinements.
- Modify shared filter panel only if a concrete cross-page improvement is approved; current responsive filter behavior is already implemented.
- Extend `tests/Feature/AdminProjectTest.php` only for changed presentation contracts; keep existing query/CRUD assertions.

### Batch 4

- Compare shell and Projects UI against adjacent Admin pages and the canonical UI docs.
- Run focused feature tests, Pint, frontend build, and browser QA in a local-capable environment. Record evidence in the final report.

## 8. Verification limitations in this environment

The current execution environment is limited to GitHub connector read/write operations. It cannot:
- run `php artisan test` / Pest,
- run Pint or frontend build,
- launch the Laravel app or browser,
- execute scroll interaction tests,
- inspect the checked-out filesystem or local dependencies.

Therefore this audit is source-based. Test execution and visual/browser verification must be run by a developer in a local or CI environment. Do not mark those checks as passed based only on reading GitHub source.

## 9. Batch 1 conclusion

The source supports a specific, low-risk explanation for the screenshot: `$sidebarEmployee` independently enables the Employee dock, even when `$employeeDialect` is false on an Admin route. Existing Admin navigation and mobile hamburger/sidebar drawer already exist.

Recommended next action: implement a regression test for Admin + Employee relation on `/admin/projects`, then change only the dock condition to use the existing route-aware Employee dialect. Keep the Employee dock unchanged. After that, implement mobile Admin header hide/reveal around the existing Flux sidebar toggle, with browser verification performed outside this GitHub-only environment.
