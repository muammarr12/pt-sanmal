# Admin Client & Location Management Redesign — Implementation Plan

Date: 2026-11-10  
Repository: leonsmith128/pt-sanmal  
Base: `feature/ui-redesign`  
Branch: `feature/admin-client-management-redesign`  
Design spec: `docs/superpowers/specs/2026-11-10-admin-client-management-redesign-design.md`  
Status: Approved plan; documentation committed before implementation

## Objective

Deliver the approved Client/Site/Office management redesign in small, reviewable tasks. Preserve existing Laravel Controller + Blade architecture and all domain/authorization/history contracts. Do not start implementation until this plan and the paired design spec are the active references.

## Repository workflow

- Keep all work on `feature/admin-client-management-redesign`.
- PR target is `feature/ui-redesign`; do not target `main` or merge automatically.
- Commit each task in focused commits.
- Re-check branch HEAD and file blob SHA before every GitHub write.
- Do not rewrite or replace unrelated files.
- Keep the PR open for owner review; do not merge without explicit approval.
- The PR begins as documentation/specification-only. Implementation commits are added to the same branch after the design contract is reviewed.

## Initial source inventory

### Application code
- `app/Http/Controllers/AdminClientController.php`
- `app/Http/Controllers/AdminLocationController.php`
- `app/Http/Controllers/AdminProjectController.php`
- `app/Models/Client.php`
- `app/Models/Location.php`
- `app/Models/Project.php`
- `resources/views/pages/admin/clients/index.blade.php`
- `resources/views/pages/admin/clients/show.blade.php`
- `resources/views/pages/admin/clients/create.blade.php`
- `resources/views/pages/admin/clients/edit.blade.php`
- `resources/views/pages/admin/locations/create.blade.php`
- `resources/views/pages/admin/locations/edit.blade.php`
- `resources/views/pages/admin/projects/index.blade.php`
- `routes/web.php`
- Existing UI primitives under `resources/views/components/ui` and `resources/views/components/admin`

### Tests to locate/extend
- Existing Client/Location feature tests, including `tests/Feature/AdminClientLocationTest.php` if still present.
- Component tests for any shared component changed or extracted.
- Existing Project tests that assert Location ownership and eligibility.
- Existing route/authorization tests for Admin and Superadmin access.

### Provider/configuration audit before map work
- `config/services.php`
- `.env.example` (names only; never expose secret values)
- Current map/geocoding JavaScript and CSS dependencies in `package.json` / `resources/js`.
- `AttendanceReverseGeocodeController` and its provider/rate-limit/authorization contract.
- Current map provider terms and server-side key handling, if documented.

## Task 0 — Baseline and canonical ownership audit

**Purpose:** establish current truth before modifying markup.

1. Confirm branch HEAD, compare base/head, and verify no unrelated changes are in the working branch.
2. Re-read the approved design spec and current Admin visual foundation/token source.
3. Inspect all source paths above and relevant tests.
4. Inspect `x-ui.page`, `x-ui.page-header`, `x-ui.card`, `x-ui.button`, `x-ui.badge`, `x-admin.filter-panel`, flash/empty-state, and Flux table/select behavior.
5. Confirm the active sidebar route labels and existing Admin navigation hierarchy; do not add a duplicate navigation destination without evidence.
6. Inventory route names, controller validation, redirect destinations, and ownership/history invariants.
7. Confirm whether Project edit route and its authorization are suitable for a nested Project link.
8. Confirm no existing reusable map/address owner already satisfies the inline picker contract.

**Deliverables**
- A concise audit note in the task progress section or PR description.
- Explicitly recorded gaps between spec and current source.

**Acceptance**
- No source changes in this task.
- Every component/route/data owner used by subsequent tasks is identified.
- Any conflicting domain contract is escalated before implementation.

## Task 1 — Client directory and Office Internal discoverability

**Files likely to change**
- `app/Http/Controllers/AdminClientController.php`
- `resources/views/pages/admin/clients/index.blade.php`
- Focused Client/Location feature tests.

**Backend/data preparation**
1. Keep Client pagination at the established 20 unless a verified project-wide convention requires otherwise.
2. Add constrained Site counts: total, active, inactive; do not introduce Client status.
3. Keep aggregate Project count.
4. Keep current search predicates for Client code/name/phone and Site name/address.
5. Keep Office search predicates for Office name/address.
6. Paginate Offices independently with a separate query parameter (proposed `office_page`) and a deliberate page size (proposed 10); preserve query string and ensure Reset clears both paginator states.
7. Do not eager-load every Project on the index; counts only.
8. Verify query count and absence of N+1.

**UI implementation**
1. Update header description to describe Client and Office management without implying Office belongs to Client.
2. Add a visible “Office Internal” jump link/count in the page header.
3. Move Office Internal into a distinct top-level section before the Client directory; assign `id="office-internal"`.
4. Include “Tambah Office” in section header and empty state.
5. Use an independent Office list/table with name, address, timezone, active status, attendance count, and Edit.
6. Render Client records as a semantic desktop/tablet table with mobile cards; retain all specified fields and actions.
7. Keep Client and Office records visually separate. Never show Office as a Client row.
8. Preserve search/reset semantics and all existing route names.

**Tests**
- Search by Client code/name/phone.
- Search by Site name/address.
- Search by Office name/address.
- Client counts: total/active/inactive Sites and Project count.
- Independent Client and Office pagination parameters; query string preserved.
- Empty Client vs no Client matches.
- Empty Office vs no Office matches.
- Office quick-jump target and add route are present in rendered page.
- Authorization and existing CRUD route tests remain green.

**Acceptance**
- Desktop and mobile information parity.
- Office is findable from the page header and appears before the Client list.
- Office pagination does not reset Client page and vice versa.
- No Client active status introduced.

## Task 2 — Client detail and Project-by-Site workspace

**Files likely to change**
- `app/Http/Controllers/AdminClientController.php`
- `resources/views/pages/admin/clients/show.blade.php`
- Focused Client/Project feature tests.

**Data preparation**
1. Eager-load each Client Location.
2. Per Location, eager-load Projects with only required fields and the existing enum casts.
3. Keep `projects_count` and `attendance_records_count` counts.
4. Add Client total/active/inactive Site aggregates.
5. Ensure nested Project rows use actual Site ownership; do not infer grouping from Project Client only.
6. Verify the query count is bounded as Site count grows.

**UI implementation**
1. Create the Client identity header with code, name, address, and phone.
2. Add Edit Client and primary Add Site actions.
3. Add summary metrics: total Site, active Site, inactive Site, total Project.
4. Render one Site workspace per Location, showing address, status, timezone, Project/attendance counts, GPS readiness, and Edit.
5. Render Project names/codes/type/status inside the corresponding Site group.
6. Use a simple inset/divided Project list, not nested Project cards.
7. Add the specified no-Site and no-Project empty states.
8. Do not add tabs, a separate Project panel, or Office records.

**Tests**
- Client with multiple Sites and Projects in more than one Site.
- Project appears exactly under its owning Site.
- Project status/type labels map from existing enum values.
- Site counts and Client Project total remain accurate.
- GPS warning appears only when either coordinate is missing.
- Empty Site and empty Project states.
- Existing edit/add Site links route correctly.

**Acceptance**
- Project grouping is unambiguous and does not duplicate Projects.
- No N+1 query introduced.
- No new Project detail route or workflow.

## Task 3 — Location ownership/history lock

**Files likely to change**
- `app/Http/Controllers/AdminLocationController.php`
- `resources/views/pages/admin/locations/edit.blade.php`
- `tests/Feature/AdminClientLocationTest.php` or current equivalent.

**Implementation**
1. Prepare a single `hasHistory` value based on existence of Projects or AttendanceRecords.
2. When `hasHistory` is true, render type and Client owner as read-only values; do not render editable selectors.
3. Explain why ownership/type are locked.
4. When no history exists, retain current editable controls and ownership constraints.
5. Keep name, address, coordinates, timezone, and active status editable subject to current validation.
6. Do not weaken model event guards or controller validation.

**Tests**
- Location without history can still change owner/type subject to valid pairing.
- Location with Project history cannot change owner/type.
- Location with AttendanceRecord history cannot change owner/type.
- Existing model-level validation still rejects crafted invalid updates.
- Other editable fields remain updateable when history exists.

**Acceptance**
- UI and model invariants agree.
- No change to historical attendance snapshots or Project ownership.

## Task 4 — Inline Location Address Picker

**This task is conditional on Task 0 provider audit. Do not begin map implementation if provider/security/ownership is unresolved.**

**Files potentially involved**
- New shared component under `resources/views/components/admin/` (candidate `address-picker.blade.php`).
- Location create/edit Blade views.
- A focused JS module under `resources/js/components/` if existing map stack requires it.
- `resources/js/app.js` only if registration is needed.
- Server endpoint/controller only if a safe master-data geocoding proxy is required and separately verified.
- Component/feature tests and package manifest only if a dependency is approved.

**Audit gate**
1. Identify the current map library and map tile provider, if any.
2. Inspect Geoapify/service configuration and current secret handling.
3. Inspect attendance reverse-geocode endpoint; determine whether it can safely support master-data use or must remain separate.
4. Check provider terms, rate limits, CORS, attribution, and production key restrictions.
5. Confirm whether the app already has a reusable map/marker module.
6. Prefer existing dependencies/provider. No new vendor or package without a documented reason.

**Implementation**
1. Implement inline map in Location create/edit; never modal.
2. Bind address, latitude, and longitude as one coherent UI state.
3. Keep manual coordinate entry as a first-class fallback.
4. Ensure suggestion selection updates address and both coordinates atomically.
5. Ensure marker movement updates coordinates; provide keyboard/pointer alternative to drag.
6. Reverse geocoding is best-effort and must not overwrite manual address edits after failure or stale response.
7. Clear coordinates as a pair.
8. Restore old input/current values on edit and validation failure.
9. Use a stable map container aspect ratio/min-height to avoid layout shift.
10. Keep save/cancel actions reachable on mobile; no page-wide horizontal overflow.
11. Handle loading, no results, provider errors, timeout, rate limit, and offline state.
12. Never expose private API keys in the browser.

**Tests**
- Address and coordinate values are submitted together.
- Coordinate pair validation.
- Manual entry works without geocoding.
- Empty/no-result/provider-error state preserves values.
- Stale search response cannot overwrite a newer selection.
- Clear action clears coordinate pair.
- Keyboard-accessible marker alternative exists.
- Provider secret is not embedded in compiled JS.

**Acceptance**
- Inline map is usable on desktop and mobile.
- Manual fallback remains fully functional.
- No attendance reverse-geocode behavior is changed.

## Task 5 — Client form consistency and final responsive QA

**Files likely to change**
- Client create/edit Blade views only if shared form consistency needs a focused adjustment.
- Location create/edit views for final layout alignment.
- Relevant tests and documentation.

**Implementation**
1. Keep Client address as plain text input/textarea.
2. Do not add Client GPS/map fields.
3. Align form width, labels, field spacing, errors, and action order with existing SanMal form primitives.
4. Ensure Location inline picker and timezone/status fields form a coherent sequence.
5. Keep Cancel as navigation and Save as submit.
6. Preserve old input and server error association.

**QA matrix**
- Viewports: 360, 390, 430, 768, 1024, 1280, 1440.
- Themes: Light and Dark.
- Inputs: keyboard-only, visible focus, touch, long names/address, empty values, validation failures.
- Lists: empty, no results, independent pagination, long Client/Site/Project names.
- Map: initial load, no result, timeout/error, manual fallback, clear, edit existing pin, keyboard alternative.
- Motion: reduced-motion preference.
- Navigation: header jump link to Office; back/detail/edit/add flows.
- Accessibility: table headers, responsive parity, icon names, anchor focus, status text.

**Engineering checks**
- Run focused Pest tests for each task.
- Run Pint on changed PHP.
- Run targeted PHPStan for changed controllers/services where configured.
- Run relevant full Feature suite.
- Run `npm run build`.
- Run browser QA if a browser/runtime and valid test credentials are available.
- Do not claim unrun checks. Record exact commands/results and unresolved risks.

**Acceptance**
- Spec acceptance criteria are met.
- No unrelated page or global shell changes.
- Diff reviewed for route, authorization, validation, historical data, N+1, and responsive regressions.
- PR remains unmerged until owner approval.

## Dependency order

```text
Task 0 — baseline/canonical audit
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
Task 4 — provider audit -> inline Address Picker
   |
   v
Task 5 — Client form consistency + full QA/docs
```

Task 4 can proceed after Task 0 and may be developed in parallel with Task 2/3 only if the map/provider owner is resolved. Do not merge a UI that exposes a map affordance with a nonfunctional or insecure provider integration.

## Rollback and compatibility

- Each task is a focused commit and can be reverted independently.
- No schema migration is planned.
- Existing route names and HTTP methods remain stable.
- Existing Client and Location records remain readable/editable under current validation.
- If map provider work is blocked, ship Tasks 1–3 and 5 without a map UI; retain manual address/coordinate fields. Do not ship a dead map placeholder.
- If Project eager-loading creates an unacceptable payload, use a measured alternative only after profiling; do not silently omit Projects from a Site.

## Definition of Done

- [ ] Approved spec and plan are the active references.
- [ ] Task 0 source/component/route/test audit recorded.
- [ ] Client directory responsive parity complete.
- [ ] Office section is distinct, above Client list, and reachable by header jump link.
- [ ] Independent Client and Office pagination/search states work.
- [ ] Client detail groups Project under each Site.
- [ ] Location history lock matches model invariants.
- [ ] Inline Address Picker is implemented only after provider/security audit.
- [ ] Client address remains text-only.
- [ ] Relevant tests, Pint, PHPStan, build, and browser QA results recorded honestly.
- [ ] No regressions to auth, authorization, attendance, GPS evidence, Project eligibility, or history.
- [ ] PR reviewed and explicitly approved by owner; no automatic merge.
