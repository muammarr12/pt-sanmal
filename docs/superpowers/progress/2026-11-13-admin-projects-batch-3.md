# Batch 3 — Admin Projects refinement progress

**Date:** 2026-11-13  
**Branch:** `feature/admin-projects-shell-responsive`  
**PR:** #43 (Draft)  
**Scope:** `/admin/projects` page composition and focused regression coverage; no project-domain behavior changed.

## Design direction

Preserve the established SanMal product register from `DESIGN.md`: Plus Jakarta Sans, semantic color tokens, card surfaces with restrained layered elevation, and the existing x-ui / x-admin component owners. The page remains a card-based project directory; no dashboard KPIs, project photos, new statuses, or alternate navigation were introduced.

## Implemented changes

### Header and filters

- Kept the existing `x-ui.page`, `x-admin.page-header`, and canonical `x-admin.filter-panel`.
- Primary `Tambah proyek` action has a comfortable mobile target and returns to intrinsic width on larger screens.
- Preserved the existing GET filter fields and semantics: `q`, `client_id`, `location_id`, `project_type`, and `status`.
- Kept desktop/tablet filters expanded by default and collapsible; mobile still opens the existing adaptive filter dialog from its Filter trigger.
- Added `Hapus filter` only when at least one filter is active; it links to the clean index URL and clears all filter query parameters.
- Added an accessible clear control for the search field. It clears immediately and returns focus to the input; applying remains explicit through the existing `Terapkan filter` submit action, so current GET semantics do not change.

### Project cards

- Grid now uses one column on mobile, two on tablet, and three at wide desktop (`md:grid-cols-2 xl:grid-cols-3`).
- Made project name the card's primary heading; code and service type sit directly below it; current status remains a domain enum-backed badge.
- Client and Site are visible without opening a disclosure.
- Attendance-record count remains visible in the card footer.
- The native Details disclosure now wraps only the `Detail proyek` control and secondary period/Site-status metadata. Project identity and Client/Site metadata are no longer part of the disclosure click target.
- `Edit proyek` remains a separate link action, outside the disclosure; no nested interactive controls were introduced.
- Long project names and Site/Client values retain wrapping behavior.

### Collection states

- Empty dataset: `Belum ada proyek`, explanatory copy, and the existing `Tambah proyek` destination.
- Filtered no-results: `Tidak ada proyek yang sesuai dengan filter.`, correction guidance, and a reset action.
- Existing paginator remains in place and continues to receive the controller paginator with its query string.
- This is a synchronous controller-rendered GET index, not a Livewire async collection; no new loading state was invented. Existing flash/error feedback owners remain unchanged.

## Files changed in Batch 3

- `resources/views/pages/admin/projects/index.blade.php`
- `tests/Feature/AdminProjectTest.php`
- `.github/workflows/tests.yml` — added a dedicated MariaDB step for `AdminProjectTest.php`, so this page's focused contract remains independently visible even while unrelated full-suite baseline failures exist.
- `docs/superpowers/plans/2026-11-13-admin-shell-projects-responsive.md`
- `docs/ui/PAGE-ADOPTION-MATRIX.md`

## Test-first evidence

The new reset/no-results assertions were committed first and failed for the expected missing UI states. The focused CI step then passed after implementation.

The search-clear assertion was added separately and failed because the clear binding/accessible action did not yet exist. After implementing the input clear control, the focused test suite passed.

## Verification evidence

Latest branch-head CI run: [GitHub Actions run #43383167302](https://github.com/leonsmith128/pt-sanmal/actions/runs/43383167302), documentation head `61fd69220a794343289fa873620ab8437bd656e8`; application code under test is `68bb27e6a6ad734021e86be66e0a41a7bc34b61f`.

- JavaScript component tests: passed.
- `composer setup` completed successfully; this repository script includes `npm install` and `npm run build`.
- Changed-PHP Pint check: passed.
- Repository static-analysis workflow step: completed successfully (configured non-blocking for known baseline debt).
- All focused PHPStan steps: passed.
- Dedicated `php artisan test tests/Feature/AdminProjectTest.php`: **11 passed, 73 assertions**.
- SQLite step: workflow step completed; it is configured `continue-on-error`, so it is not used as a release gate.
- Full MariaDB test run remains red on existing, out-of-scope failures:
  - Two `AdminAttendancePageTest.php` assertions (expected `size="sm"` at line 636 and `sm:grid-cols-4` at line 777).
  - `tests/Feature/Deployment/ReleaseBootTest.php` has committed merge-conflict markers at line 7. Both this file and `AdminAttendancePageTest.php` were compared against `main`: their blob SHAs are identical on main and the feature branch, and neither file is changed in this PR.

## Acceptance still pending

- Browser QA for the new page composition at 360px, 768px, and 1280px.
- Light and Dark theme review.
- Keyboard review for search clear, filter dialog, disclosure, edit action, and pagination.
- Confirm no horizontal overflow with long Client/Site/project names and at 200% zoom.
- Confirm Admin shell header auto-hide/reveal and open Flux drawer behavior on real mobile browser.
- Confirm Employee shell regression in a real browser.

The GitHub-only execution environment cannot launch the application or browser. CI proves server-rendered Blade compilation and the focused feature tests; it does not prove rendered layout, touch behavior, focus restoration, or real scroll/drawer behavior.

## Review and risk

- No controller, model, enum, route, query, authorization, validation, persistence, attendance calculation, or pagination behavior was changed.
- No new dependency or shared UI primitive was introduced.
- The page adoption matrix now marks visual refinement `in progress`, not `refined` or locally verified, until browser QA is supplied.
- Batch 4 consistency audit is not started.
- PR remains Draft and must not be merged automatically.


## Follow-up — independent card expansion and filter actions (2026-11-13)

After reviewing the rendered desktop/mobile screenshots, three composition defects were corrected:

- **Grid row stretching:** removed `h-full` from the card surface and applied `self-start` to each grid item. Each project card now keeps its intrinsic height; expanding one native `details` disclosure must not stretch sibling cards in the same CSS Grid row.
- **Disclosure row stability:** attendance count and the Detail proyek affordance now share the native `summary` row. The expanded metadata panel renders below that row at the full card width; Edit remains a separate action below it. Native `details` preserves independent open state per card without adding shared Alpine state.
- **Filter action consistency:** the apply action now uses canonical `x-ui.button variant="primary" icon="funnel"`; Reset filter sits immediately before it. The action group uses `justify-end` and intrinsic button widths at mobile and desktop sizes.

Regression coverage was updated to assert intrinsic card sizing, the disclosure structure, right-aligned action group, and rendered primary submit button semantics.

**Latest CI:** [run #43385629775](https://github.com/leonsmith128/pt-sanmal/actions/runs/43385629775), branch head `3f4897fea8b853a1f244c6f05e81ab166215258a`. Dedicated `AdminProjectTest.php`: **11 passed, 78 assertions**. Setup/build, JS tests, Pint, and all focused PHPStan checks passed. The full MariaDB suite remains red on the pre-existing attendance-review regression step and the known ReleaseBootTest conflict-marker baseline; SQLite suite passed.

Real-browser screenshot QA is still required to confirm that the new CSS grid sizing and disclosure geometry match the intended result at 360px, 768px, and 1280px, including Light/Dark and keyboard operation.
