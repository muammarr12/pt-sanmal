# Batch 2 — Admin Shell implementation progress

**Date:** 2026-11-13  
**Branch:** `feature/admin-projects-shell-responsive`  
**PR:** #43 (Draft)  
**Execution mode:** Inline execution with author self-review. No subagent-dispatch capability is available in this GitHub-only environment.

## Implemented source changes

- `resources/views/layouts/app/sidebar.blade.php`
  - Shell navigation is now selected independently from page visual dialect.
  - Admin/Superadmin accounts always use the fixed Admin mobile header + existing Flux sidebar drawer, including authorized Employee personal routes such as `/absensi`.
  - Actual Employee accounts retain the Employee mobile dock; Admin/Superadmin sessions never render that dock or its bottom padding.
  - Employee visual dialect remains route-aware for the personal attendance page composition.
  - Admin mobile header keeps its reserved 4rem spacer and existing hide/reveal behavior.

- `resources/js/components/admin-mobile-header.js`
  - Added Alpine data component for Admin mobile header visibility.
  - Passive window scroll listener; desktop breakpoint check at 1024px.
  - Header hides after 8px accumulated downward movement.
  - Header reveals after 18px accumulated upward movement and a 220ms stability delay.
  - Scroll position at or below 24px restores the header immediately.
  - Focus within the header prevents it from hiding.
  - Hidden header becomes `inert` and `aria-hidden`.
  - Alpine `destroy()` cleans up scroll, resize, media-query, focus listeners and pending timers.
  - The component does not mutate Flux sidebar/drawer state.

- `resources/js/app.js`
  - Registers `adminMobileHeader` during `alpine:init`.

- `tests/Feature/EmployeeShellTest.php`
  - Added Admin-with-Employee-profile regression case for `/admin/projects`.
  - Added Admin personal-route regression: employee dialect is preserved, Admin mobile header/drawer is present, and Employee dock/bottom padding are absent.
  - Added Employee attendance-route regression to ensure the Employee dock remains intact.
  - Added main-content width assertions to guard against intrinsic-width collapse.

- `tests/js/admin-mobile-header.test.js`
  - Added unit coverage for downward hide threshold, accumulated small deltas, delayed upward reveal, jitter, top reset, desktop behavior, direction reversal, and listener/timer cleanup.

- `docs/ui/UX-CONTRACT.md`
  - Recorded the approved Admin mobile navigation behavior and concrete interaction thresholds.

## Design/engineering decisions

- Reuse Flux for the drawer; do not create a second drawer or Admin bottom navigation.
- The auto-hide behavior belongs to the Admin header only. Employee navigation is not changed.
- Fixed header + same-height spacer was selected instead of a sticky transformed header, because a transformed sticky element would leave a blank strip in the viewport.
- Scroll movement is accumulated across small scroll events rather than requiring one event to exceed the threshold; this avoids missing smooth/touch scroll input.
- Reduced motion is respected through Tailwind's `motion-reduce:transition-none`.
- Context7 documentation confirmed Alpine data components support `destroy()` cleanup and Flux's existing sidebar/header/toggle layout is the canonical drawer pattern.

## Verification status

**Verification status: partially verified by GitHub Actions; browser QA remains pending.**

Latest-head workflow: [run #2738](https://github.com/leonsmith128/pt-sanmal/actions/runs/43379569038), commit `8ba7166934fe1c20aaad9d277a70e49e490738f3`.

- [x] JavaScript component test suite passed.
- [x] Changed PHP formatting check (Pint) passed after removing the extra blank line.
- [x] Repository-wide static analysis step passed.
- [x] All targeted PHPStan steps passed.
- [x] Full SQLite test suite passed.
- [ ] MariaDB CI is not fully green: the focused `AdminAttendancePageTest` run has two failures in existing attendance-page assertions (`size="sm"` at line 636 and `sm:grid-cols-4` at line 777). These files are not changed by this PR; treat them as unrelated baseline failures unless a later baseline comparison proves otherwise.
- [ ] Run the focused `EmployeeShellTest.php` explicitly in a local/CI run and record its output independently.
- [ ] `npm run build` is not a named step in this workflow; run it in a build-capable environment.
- [ ] Browser QA at 360px / 768px / 1024px, including drawer-open scroll, focus, Escape/backdrop, reduced motion, and Employee regression.

The GitHub-only interactive environment cannot run local PHP, Node, Pint, Vite, Laravel, or browser commands; GitHub Actions supplies the executable test evidence above.

## Review notes / unresolved risk

- The GitHub-only environment cannot visually confirm the exact Flux z-index, drawer focus behavior, or scroll event behavior in a real browser. Browser QA remains a required gate before Batch 2 is accepted.
- The Admin personal-route test is intended to preserve the existing route-based Employee dialect; verify the request is authorized and renders successfully in the project test environment.
- No project business logic, authorization rules, controller behavior, or Employee dock component was changed.


## Follow-up — Admin mobile navigation on Employee pages (2026-11-13)

The supplied mobile screenshot showed an Admin session on the Employee attendance route with the Employee floating dock visible. The earlier shell selector intentionally followed route dialect for dock visibility; this was clarified: **authenticated Admin/Superadmin role owns navigation shell**, while the route may still own the page visual dialect.

Changes:

- Admin/Superadmin on `/absensi` now receives the fixed Admin hamburger header and existing Flux sidebar drawer; the Employee dock and `pb-28` compensation are removed.
- Actual Employee accounts keep the Employee dock unchanged.
- The shared authenticated `flux:main` now explicitly uses `w-full min-w-0 flex-1` so the page can occupy available viewport width.
- Updated `EmployeeShellTest.php` for both role paths and main width contract.
- Updated `UX-CONTRACT.md` and the approved design specification with this clarified role-vs-dialect rule.

CI for this follow-up is running on the latest branch head. Browser verification at 360px/435px/768px/1280px is still required; the GitHub-only environment cannot launch the app or capture a browser screenshot.


## Follow-up — Employee mobile shell and dock (2026-11-13)

A second responsive pass targets the actual Employee role, separately from the Admin shell correction:

- The shared document body, Employee mobile-header wrapper/header, and authenticated main surface explicitly retain full available width with `w-full min-w-0`.
- The Employee floating dock now uses a five-column grid within the existing centered `max-w-sm` surface. The central attendance action is centered and non-shrinking; the four destinations share equal columns and no longer impose 3.5rem minimum widths that can force narrow layouts to overflow.
- Dock labels remain on one line and step down to 9px below 360px; existing touch targets, safe-area inset, active states, and bottom padding compensation remain in place.
- Added server-rendered regression assertions for Employee dashboard and attendance routes, full-width shell, and the dock layout contract.
- Admin shell selection and Admin hide/reveal behavior are unchanged.

CI and browser QA are pending. The GitHub-only environment cannot measure actual device viewport geometry or test touch/scroll behavior.
