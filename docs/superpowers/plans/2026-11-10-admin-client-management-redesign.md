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

**Status: Implemented in source; automated CI and browser verification pending.**

**Approved provider contract:** Leaflet 1.9.4 + Geoapify Maps (osm-carto) tiles and Geoapify Geocoding API. Reuse the existing server-side GEOAPIFY_API_KEY via Laravel proxy endpoints. Never expose the key through Vite, HTML, JSON, browser URLs, or logs. Keep attendance reverse-geocoding and its Nominatim fallback separate.

**Files changed**
- Create: resources/views/components/admin/location-address-picker.blade.php
- Create: resources/js/components/location-address-picker.js
- Create: app/Services/LocationAddressGeocoder.php
- Create: app/Http/Controllers/AdminLocationGeocodingController.php
- Create: app/Http/Controllers/AdminLocationMapTileController.php
- Modify: resources/views/pages/admin/locations/create.blade.php
- Modify: resources/views/pages/admin/locations/edit.blade.php
- Modify: resources/js/app.js, resources/css/app.css
- Modify: routes/web.php, package.json, package-lock.json, .env.example
- Create: tests/Feature/AdminLocationAddressPickerTest.php

**Interfaces**
- Form field names remain address, latitude, and longitude.
- Coordinate pair remains nullable but atomic; existing controller validation remains authoritative.
- Client create/edit never uses the map component and stays text-only.
- Browser calls authenticated same-origin routes for autocomplete, reverse geocoding, and tile images.

- [x] **Step 1: Record provider audit and approval.** Provider, tile style, attribution, API key boundary, cache, timeout, and rate-limit behavior recorded in the design spec and audit addendum.
- [x] **Step 2: Preserve existing values and coordinate validation.** Existing Location forms retain old input and edit values through component props; existing paired-coordinate validation remains unchanged.
- [x] **Step 3: Define the minimal shared picker API.** Component accepts only address/latitude/longitude values; it does not own persistence, domain validation, or authorization.
- [x] **Step 4: Implement inline Leaflet map and address selection.** Suggestions update address + coordinates; map click/marker drag updates coordinates; marker and viewport remain synchronized.
- [x] **Step 5: Preserve manual fallback.** Address and coordinates remain directly editable if tiles/geocoding fail; no map result is required to save.
- [x] **Step 6: Protect against stale async responses.** Superseded requests are aborted; address revision prevents a late reverse response from replacing a manual edit.
- [x] **Step 7: Keep Geoapify key server-side.** Laravel proxies all tile and geocoding requests; key is not serialized to browser config. Tile and geocoding endpoints are authenticated and throttled.
- [x] **Step 8: Add endpoint feature tests.** Cover normalized autocomplete results, reverse geocoding, tile proxy, missing key, input bounds, and Admin-only authorization. Browser interaction/stale-response coverage remains a QA item.
- [ ] **Step 9: Verify keyboard alternative, map geometry, and mobile behavior in a real browser.** Source provides coordinate fields as a non-drag alternative; runtime QA remains pending.
- [ ] **Step 10: Run focused tests, Pint, PHPStan, and production asset build.** Run php artisan test tests/Feature/AdminLocationAddressPickerTest.php, related Client/Location tests, vendor/bin/pint --test, targeted PHPStan, and npm run build; record actual output.
- [x] **Step 11: Add Task 4 implementation and provider decision to the PR.** No secret value or actual .env file is committed.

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

Task 4 provider/security ownership is approved and the source implementation is present. Do not mark the PR ready until CI and browser QA verify map tiles, geocoding, fallback, keyboard operation, and responsive behavior.

## Rollback and compatibility

- Each task is a focused commit and can be reverted independently.
- No schema migration is expected.
- Existing route names, methods, validation, and redirects remain stable.
- If Geoapify is unavailable at runtime, manual Location address/coordinate entry remains usable; do not require a successful lookup to save.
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

## Approved implementation revision — 10 November 2026

The product owner superseded the inline Leaflet map-picker decision. This revision is the active implementation contract for Location master data; the earlier map-picker checklist above is historical.

- Remove Leaflet, map tiles, map picker UI, Geoapify forward autocomplete, tile proxy, and their routes/controllers/tests.
- Keep the Location form text-first: editable full address, optional Google Maps URL, optional paired latitude/longitude, and a coordinate paste/parse control. No map canvas.
- Persist the exact validated Google Maps URL in `locations.google_maps_url`; the address remains the visible link text. When a saved URL exists, use it as the link destination. A coordinate-generated Google Maps URL remains a fallback for legacy rows without a saved URL.
- Parse long Google Maps URLs locally. Extract named `!3dLAT!4dLNG` place candidates, `@LAT,LNG` viewport candidates, and supported coordinate query parameters. Require the admin to explicitly choose every extracted candidate, including a single result; never auto-select the map-center coordinate.
- Resolve `maps.app.goo.gl` / `goo.gl` short URLs in Laravel only. Disable automatic redirects, follow a bounded redirect chain, and validate every hop against HTTPS Google Maps host allowlists to prevent SSRF. If expansion fails or returns no coordinates, keep the URL and allow manual coordinate input.
- Use `geo-coordinates-parser` for DMS-to-Decimal-Degrees conversion in the browser. Persist latitude/longitude as Decimal Degrees; validate WGS84 bounds and require the pair together.
- Geoapify is retained only for optional reverse geocoding from the selected coordinates. Address remains editable and saveable if Geoapify is unavailable or returns no result.
- Attendance reverse-geocoding and its Nominatim fallback are out of scope and remain unchanged.

**Revised acceptance:** no Leaflet dependency/import/style/route/controller remains; Location create/edit persists the exact Maps URL; long and short URL parsing has feature coverage; DMS and decimal parsing has JS coverage; multiple candidates require explicit selection; address and URL remain saveable without coordinates; existing GPS/geofence and attendance behavior is unchanged.
