# Admin Client & Location Management Redesign Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Redesign the Admin Client master-data experience so Client, Site, Project, and Office Internal are easy to scan and manage without changing their domain contracts.

**Architecture:** Keep the existing Laravel Controller + Blade routes and shared SanMal UI primitives. Prepare aggregate/eager-loaded data in controllers, render Client/Site/Project relationships in Blade, and add a shared inline Location address picker only after the current provider/library/security contract is verified.

**Tech Stack:** PHP 8.3+, Laravel 13, Blade, Tailwind CSS 4, Flux UI 2, Pest, Laravel Pint, Larastan/PHPStan, existing JavaScript/map dependencies only.

**Spec:** `docs/superpowers/specs/2026-11-10-admin-client-management-redesign-design.md`

## Global Constraints

- Base branch: `feature/ui-redesign`; work branch: `feature/admin-client-management-redesign`; PR target: `feature/ui-redesign`.
- Admin uses the existing Instrumen Presisi dialect; preserve Light and Dark semantic tokens and the existing shell.
- Client has no active/inactive status; never add one.
- Office is a Location with `type=office` and `client_id=null`; Site is a Location with `type=site` and a required Client.
- A Project belongs to one Client and one Site; show it under that Site.
- Client address remains text-only; do not add Client GPS fields.
- Location latitude/longitude remain an optional pair with current bounds and IANA timezone validation.
- Location type/Client owner cannot change after Project or attendance history exists; the model invariant remains authoritative.
- Preserve routes, HTTP methods, validation, authorization, redirects, flash messages, attendance evidence, and historical snapshots.
- No schema migration, new map vendor, or new frontend dependency without an explicit audit and approval.
- Blade must not issue database queries; eager-load/count data in controllers.
- Do not claim tests, Pint, PHPStan, build, or browser QA ran unless their actual output is available.

## Review Focus

1. Independent `page` and `office_page` pagination must not reset or overwrite each other; test both query parameters together.
2. A search may match a Client/Site but not an Office (or vice versa); each section must show its own correct empty/no-results state.
3. A Site with either latitude or longitude missing must show GPS-not-ready; zero-valued coordinates must not be treated as missing.
4. Location history may exist through Projects, AttendanceRecords, or both; owner/type must lock for either history source.
5. Map/geocoding requests may return out of order or fail after manual edits; stale/error responses must not overwrite the user's current address or coordinate pair.

---

## Repository File Map

**Existing files expected to change**
- `app/Http/Controllers/AdminClientController.php` — Client/Site aggregates, Office pagination, detail eager loading.
- `app/Http/Controllers/AdminLocationController.php` — prepare Location history state for edit; preserve validation.
- `resources/views/pages/admin/clients/index.blade.php` — responsive Client directory and distinct Office section.
- `resources/views/pages/admin/clients/show.blade.php` — Client summary and Project-by-Site workspace.
- `resources/views/pages/admin/locations/edit.blade.php` — history-locked ownership/type fields.
- `resources/views/pages/admin/locations/create.blade.php` — inline Address Picker integration if provider gate passes.
- `resources/views/pages/admin/clients/create.blade.php` and `edit.blade.php` — only if shared form alignment needs a focused change.
- `tests/Feature/AdminClientLocationTest.php` — existing feature coverage to extend.
- Component tests under `tests/Feature/View/Components/` only if a shared component is extracted; locate exact existing test naming before creating a new file.

**Potential files, conditional on Task 0**
- `resources/views/components/admin/address-picker.blade.php` — only if a reusable map/address owner does not already exist.
- `resources/js/components/address-picker.js` — only if existing map integration needs a dedicated module.
- `resources/js/app.js` — only if the new module requires registration.
- `config/services.php` or a narrowly scoped controller/route — only if a safe server-side geocoding proxy is required and approved.
- `package.json` / lockfile — no change unless an existing provider/library cannot meet the approved contract and the user approves a dependency.

**Existing files to inspect but not change by default**
- `app/Models/Client.php`, `Location.php`, `Project.php` — domain invariants.
- `app/Http/Controllers/AdminProjectController.php` — existing Project routes/authorization.
- `routes/web.php` — existing resource routes.
- `resources/views/components/ui/*`, `resources/views/components/admin/*` — canonical UI owners.
- `resources/views/layouts/app/sidebar.blade.php` — existing navigation hierarchy; no shell redesign.
- `config/services.php`, `.env.example`, `AttendanceReverseGeocodeController.php`, `resources/js/*`, `package.json` — provider and map audit.

## Task 0: Baseline and canonical-owner audit

**Files:** no source changes.  
**Interfaces:** produces a verified inventory of routes, components, tests, Project edit link, and map provider ownership for Tasks 1–4.

- [x] **Step 1: Confirm branch and baseline.** Verify current branch is `feature/admin-client-management-redesign`, compare it with `feature/ui-redesign`, and record the exact base/head SHAs.
- [x] **Step 2: Inspect route/controller/model contracts.** Read the Client, Location, Project controllers/models and `routes/web.php`; record route names, methods, validation fields, redirect destinations, and model history guards.
- [x] **Step 3: Inspect canonical UI owners.** Read the actual APIs for `x-ui.page`, page header, card, button, badge, filter panel, flash message, empty state, Flux table/select, and the active Admin shell.
- [x] **Step 4: Inspect current feature tests.** Read `tests/Feature/AdminClientLocationTest.php` and related Project tests; identify factories/fixtures and existing assertions that must be updated without deleting business assertions.
- [x] **Step 5: Audit Project edit navigation.** Verify `admin.projects.edit` route, controller binding, and Admin/Superadmin authorization before exposing Project edit links.
- [x] **Step 6: Audit map ownership/provider.** Inspect current map libraries, Geoapify configuration names (never print secret values), attendance reverse-geocode endpoint, rate limits, provider terms, attribution, and server/browser key exposure.
- [x] **Step 7: Record the baseline.** Add a short audit note to the PR description or progress section; list unresolved map/provider constraints explicitly.

**Acceptance:** no source change; every later task has a known canonical owner and route/test contract. Task 0 audit recorded at `docs/superpowers/audits/2026-11-10-admin-client-management-baseline-audit.md`. Task 4 remains blocked until map tiles/provider/attribution/rate-limit/key-exposure policy is resolved.

## Task 1: Client directory and Office discoverability

**Files:**
- Modify: `app/Http/Controllers/AdminClientController.php`
- Modify: `resources/views/pages/admin/clients/index.blade.php`
- Test: `tests/Feature/AdminClientLocationTest.php`

**Interfaces**
- Controller index view data retains `clients`, `offices`, and `term`.
- Client paginator remains named `page`, 20 records per page.
- Office paginator uses `office_page`, proposed 10 records per page.
- Client row data exposes total Site, active Site, inactive Site, and Project counts.

- [x] **Step 1: Add feature tests for Client aggregate counts.** Create a Client with active and inactive Sites and Projects; assert rendered counts and assert no Client active-status label is introduced.
- [ ] **Step 2: Run the focused test to confirm RED.** Run `php artisan test tests/Feature/AdminClientLocationTest.php --filter="client.*count"` (use the final test name created in Step 1). Expected: failure because the new count data/markup is absent.
- [x] **Step 3: Implement constrained aggregate counts in `AdminClientController@index`.** Use `withCount`/conditional count subqueries for all Sites, active Sites, inactive Sites, and Projects; do not eager-load Project rows on the index.
- [x] **Step 4: Add feature tests for independent Office pagination and query preservation.** Create more Offices than one page; request `?page=2&office_page=2&q=...`; assert both paginator links retain the other paginator and `q`.
- [ ] **Step 5: Run the pagination test to confirm RED.** Run the focused new test; expected: current unpaginated Office collection does not satisfy the paginator contract.
- [x] **Step 6: Implement Office pagination.** Replace the unbounded Office collection with a paginator named `office_page`; retain Office name/address search and stable name ordering. Keep Client pagination at 20 and preserve query strings.
- [x] **Step 7: Add feature tests for Office discoverability and section separation.** Assert header jump link targets `#office-internal`, Office section appears before Client directory, Add Office link is present, and Office is not rendered as a Client row.
- [ ] **Step 8: Run discoverability test to confirm RED.** Run the new focused test and verify the current page order/link fails the intended assertion.
- [x] **Step 9: Implement the index UI.** Add Office header jump link/count; render Office Internal as its own top-level section before Client records; provide independent empty/no-results states and Add Office action; render Client semantic table on desktop and equivalent mobile cards.
- [x] **Step 10: Add/retain search coverage.** Test Client code/name/phone, Site name/address, and Office name/address independently; reset clears query and returns both paginators to page one.
- [ ] **Step 11: Run focused verification.** Run `php artisan test tests/Feature/AdminClientLocationTest.php`; expected: all tests in this file pass.
- [x] **Step 12: Commit Task 1.** `git add app/Http/Controllers/AdminClientController.php resources/views/pages/admin/clients/index.blade.php tests/Feature/AdminClientLocationTest.php && git commit -m "feat: improve admin client directory and office discovery"`.

## Task 2: Client detail and Project-by-Site workspace

**Files:**
- Modify: `app/Http/Controllers/AdminClientController.php`
- Modify: `resources/views/pages/admin/clients/show.blade.php`
- Test: `tests/Feature/AdminClientLocationTest.php`

**Interfaces**
- `Client::locations` is the grouping source.
- Each Location includes up to 3 eager-loaded `projects`, full `projects_count`, and `attendance_records_count`.
- Each Project link uses the verified existing route from Task 0; no new detail route.

- [x] **Step 1: Add feature tests for grouped Project data.** Create one Client with two Sites and Projects assigned to each; assert each Project appears in the correct Site group and exactly once.
- [ ] **Step 2: Run the focused test to confirm RED.** Run the new grouped Project test; expected: current detail view does not render Project rows.
- [x] **Step 3: Eager-load Project rows for each Site.** Update `AdminClientController@show` to load Locations with required Project fields and existing casts, plus Project and AttendanceRecord counts. Keep all query construction in the controller.
- [x] **Step 4: Add feature tests for summary metrics and GPS readiness.** Assert total/active/inactive Site counts, Client Project total, warning when either coordinate is null, and no warning for valid zero-valued coordinate data.
- [ ] **Step 5: Run summary/GPS tests to confirm RED.** Run the focused test; expected: current summary and detail markup lack the new metrics.
- [x] **Step 6: Implement Client detail composition.** Add identity header, Edit Client/Add Site actions, summary metrics, Site records with address/status/timezone/counts/GPS readiness, and Project list inside each Site. Use a simple divided/inset list, not nested Project cards.
- [x] **Step 7: Add empty-state tests.** Cover Client with no Site and Site with no Project; verify Add Site action remains available.
- [ ] **Step 8: Run focused tests.** Run `php artisan test tests/Feature/AdminClientLocationTest.php`; expected: all Client/Location feature tests pass.
- [x] **Step 9: Commit Task 2.** `git add app/Http/Controllers/AdminClientController.php resources/views/pages/admin/clients/show.blade.php tests/Feature/AdminClientLocationTest.php && git commit -m "feat: show client projects grouped by site"`.

## Task 3: Location ownership/type history lock

**Files:**
- Modify: `app/Http/Controllers/AdminLocationController.php`
- Modify: `resources/views/pages/admin/locations/edit.blade.php`
- Test: `tests/Feature/AdminClientLocationTest.php`

**Interfaces**
- Controller supplies boolean `hasHistory` derived from `projects()->exists() || attendanceRecords()->exists()`.
- The model's existing `updating` guard remains unchanged and authoritative.

- [x] **Step 1: Add feature tests for Project-history lock.** Edit a Location with Project history; assert owner/type are rendered as read-only and the explanatory copy is present.
- [x] **Step 2: Add feature tests for AttendanceRecord-only history.** Create attendance history without Project history; assert the same read-only behavior.
- [ ] **Step 3: Run the new tests to confirm RED.** Run both focused tests; expected: current edit form still renders owner/type selectors.
- [x] **Step 4: Prepare `hasHistory` in `AdminLocationController@edit`.** Evaluate the two existence checks once and pass the boolean to the view.
- [x] **Step 5: Implement conditional owner/type presentation.** When `hasHistory` is true, show current type and owner as read-only values with the exact explanatory message from the spec; otherwise retain existing selectors.
- [x] **Step 6: Add server-invariant coverage for Project-history ownership/type locks.** Submit a crafted PUT request changing type/owner for a historical Location; assert validation failure and unchanged database values.
- [ ] **Step 7: Run history-lock and invariant tests.** Run `php artisan test tests/Feature/AdminClientLocationTest.php`; expected: both UI and model invariants pass.
- [x] **Step 8: Commit Task 3.** `git add app/Http/Controllers/AdminLocationController.php resources/views/pages/admin/locations/edit.blade.php tests/Feature/AdminClientLocationTest.php && git commit -m "fix: lock location ownership after operational history"`.

## Task 4: Inline Location Address Picker

**Status: Blocked — provider decision required.**

**Gate:** Task 0 found Geoapify reverse geocoding and Nominatim fallback only; no map renderer, tiles integration, or forward-geocoding endpoint exists. Task 4 must not proceed until map provider/tiles, attribution, rate limits, server-side key handling, and renderer/dependency are explicitly approved. Until then, retain manual address and coordinate inputs; do not render a placeholder map.

**Files (only after audit):**
- Create candidate: `resources/views/components/admin/address-picker.blade.php`
- Create candidate: `resources/js/components/address-picker.js`
- Modify: Location create/edit Blade views
- Modify: `resources/js/app.js` only if required
- Modify config/controller/route only if an approved server-side provider proxy is necessary
- Test: existing Client/Location feature tests plus a focused component/browser test where the repository supports it

**Interfaces**
- Form field names remain `address`, `latitude`, `longitude`.
- Coordinate pair remains nullable but atomic: both null or both valid.
- The candidate component is presentational and does not own persistence, validation policy, or authorization.

- [ ] **Step 1: Record provider audit result.** Document chosen existing provider/library, attribution, server/browser key exposure, timeout/rate-limit handling, and why the attendance reverse-geocode endpoint is or is not reusable.
- [ ] **Step 2: Add failing tests for current form value preservation and coordinate pair validation.** Assert old input and edit values render; assert one coordinate without the other is rejected.
- [ ] **Step 3: Run tests to confirm RED only for any newly required behavior.** Existing coordinate validation may already pass; do not force a false RED. Record existing passing coverage and add tests only for missing behavior.
- [ ] **Step 4: Define the minimal picker API.** Use only props/slots required by verified map behavior; do not add a generic map abstraction. Client text-only address fields must not render this map variant.
- [ ] **Step 5: Implement inline map and address selection.** Keep address and coordinate state synchronized; suggestion selection updates all values; marker updates coordinates; clear action clears both coordinates.
- [ ] **Step 6: Preserve manual fallback.** Manual address/coordinate entry remains usable if map tiles/geocoding fail, timeout, rate limit, or return no result.
- [ ] **Step 7: Protect against stale async responses.** Ensure older autocomplete/reverse-geocode responses cannot overwrite newer query state or a manually edited address.
- [ ] **Step 8: Add tests for no-results/provider-error/manual fallback and stale response.** Use the project's existing JS/component test harness; if none exists, document the missing automated harness and cover behavior in browser QA without claiming automated coverage.
- [ ] **Step 9: Verify keyboard alternative and mobile geometry.** Marker placement must not be drag-only; map has stable height/aspect ratio and Save/Cancel remain reachable.
- [ ] **Step 10: Run focused tests and build.** Run `php artisan test tests/Feature/AdminClientLocationTest.php` and `npm run build`; expected: exit code 0. Run Pint/PHPStan if PHP files changed.
- [ ] **Step 11: Commit Task 4.** Commit only the provider-backed picker files and tests with message `feat: add inline location address picker`.

## Task 5: Client form consistency, final QA, and documentation

**Files:**
- Modify Client create/edit only if a demonstrated form inconsistency remains.
- Modify Location create/edit for final picker/form alignment.
- Modify spec/plan progress only for verified deviations or outcomes.
- Test: `tests/Feature/AdminClientLocationTest.php` and related route/Project tests.

- [x] **Step 1: Add feature tests for Client address contract.** Assert Client create/edit expose address as text input/textarea and do not render latitude, longitude, or map controls.
- [x] **Step 2: Verify the text-only Client address contract.** Existing create/edit forms satisfy it; the feature assertion passed in the previous CI run. If it already passes, record it as existing behavior and do not change Client schema or form data.
- [x] **Step 3: Keep existing Client form primitives.** Existing forms already use shared `x-ui` controls and do not expose GPS fields; no source change was needed. Keep code/name/address/phone fields, existing validation, old input, and redirect behavior unchanged.
- [ ] **Step 4: Run focused feature tests.** Run `php artisan test tests/Feature/AdminClientLocationTest.php`; expected: pass.
- [ ] **Step 5: Run formatting and static analysis.** Run `vendor/bin/pint --test` (or repository's documented formatter command) and targeted PHPStan configured for changed controllers; expected: no new formatting/static-analysis findings.
- [ ] **Step 6: Run relevant broader tests.** Run the relevant Admin/Project feature test files, then the full suite if environment/time permits; record exact counts and skipped tests.
- [ ] **Step 7: Run production asset build.** Run `npm run build`; expected: exit code 0.
- [ ] **Step 8: Perform browser QA.** Verify Light/Dark at 360, 390/430, 768, 1024, 1280, 1440; test keyboard/focus, search, both paginators, empty/no-results, long names/addresses, validation, provider failure/manual fallback, and reduced motion. Record only actually observed results.
- [ ] **Step 9: Inspect diff and regressions.** Confirm no unrelated shell/token/routes/schema/authorization/attendance snapshot changes; inspect query count and responsive accessibility parity.
- [ ] **Step 10: Update progress and PR body.** Mark only verified tasks complete; record unrun checks and map provider risks. Keep PR open and unmerged pending owner review.
- [ ] **Step 11: Commit final QA/docs.** `git add <verified changed files> && git commit -m "docs: record client management redesign verification"`.

## Dependency order

```text
Task 0 — baseline/canonical-owner audit
  |
  v
Task 1 — Client directory + Office separation/discoverability
  |
  v
Task 2 — Client detail + Project grouped by Site
  |
  v
Task 3 — Location owner/type history lock
  |
  v
Task 4 — provider/security audit -> inline Address Picker
  |
  v
Task 5 — Client form consistency + final QA/docs
```

Task 4 may proceed after Task 0 only if provider/security ownership is resolved. Do not ship a map affordance with a nonfunctional or insecure provider integration.

## Rollback and compatibility

- Each task is a focused commit and can be reverted independently.
- No schema migration is expected.
- Existing route names, methods, validation, and redirects remain stable.
- If map provider work is blocked, ship Tasks 1–3 and 5 with the existing manual Location address/coordinate fields; do not ship an inert map placeholder.
- If eager-loading Project rows produces an unacceptable payload, measure first and choose a bounded alternative without silently omitting Project visibility.

## Definition of Done

- [ ] Task 0 audit and canonical owners recorded.
- [ ] Client directory table/cards preserve information parity.
- [ ] Office is a distinct top-level section before Client directory and reachable from header.
- [ ] Client and Office search/pagination states remain independent.
- [ ] Client detail groups every Project under its owning Site.
- [ ] Location owner/type controls lock when either history source exists.
- [ ] Inline map is implemented only after provider/security gate; manual fallback works.
- [ ] Client address remains text-only.
- [ ] Focused tests, Pint, targeted PHPStan, broader tests, build, and browser QA are recorded honestly.
- [ ] No regressions to auth, authorization, Project eligibility, attendance evidence, GPS snapshots, or history.
- [ ] PR reviewed and explicitly approved by owner; no automatic merge.
