# Task 0 — Baseline and canonical-owner audit

**Date:** 10 November 2026  
**Branch:** `feature/admin-client-management-redesign`  
**Base:** `feature/ui-redesign`  
**Base SHA:** `eba26eca5223a83df6121064351401527fc43688`  
**Scope:** read-only source audit; no application source changed by this audit.

## Verified domain and route contracts

- Admin Client and Location resources are registered under the existing Admin/Superadmin middleware group in `routes/web.php`.
- Existing route names include `admin.clients.index/show/create/store/edit/update`, `admin.locations.create/store/edit/update`, and `admin.projects.edit`.
- Client stores code, name, address, and phone; Client has no `is_active` column.
- Location ownership invariant: Office has `client_id = null`; Site has a non-null Client.
- Location coordinates are optional but must be provided as a pair; latitude/longitude have numeric geographic bounds and timezone is an IANA identifier.
- Project belongs to one Client and one Location/Site. Project edit route and controller exist.
- Location model blocks changing `type` or `client_id` after either Project or AttendanceRecord history exists. Controller currently does not expose that state to the edit view.
- Location and attendance historical snapshot semantics must remain unchanged.

## Existing UI owners

- Existing page/surface/action primitives: `x-ui.page`, `x-ui.page-header`, `x-admin.page-header`, `x-ui.card`, `x-ui.button`, `x-ui.badge`, `x-ui.input`, `x-ui.select`, `x-ui.textarea`, `x-admin.filter-panel`, `x-admin.flash-message`, and `x-admin.empty-state`.
- Existing Admin list and detail use Blade + Controller. No reactive server state is needed for the approved design; retain Blade + Controller.
- Existing table and form conventions are documented in `docs/ui/DESIGN-FOUNDATION.md` and `docs/ui/REUSABLE-BLADE-COMPONENTS.md` on the repository default branch. The current PR base branch does not contain those documents at the audited paths; this is a documentation parity gap, not permission to duplicate or redefine the design system.
- Follow the Seamless-first principle: avoid nested cards; Admin is desktop/tablet information-first and mobile-friendly. Use shared text/surface/status tokens and preserve light/dark theme.
- Existing `x-ui.button` wraps Flux; keep its supported size/variant API. Do not add a parallel primitive.

## Project navigation and data access

- `admin.projects.edit` exists in the resource route and `AdminProjectController@edit` is implemented. It is suitable for Site-grouped Project edit links.
- `Client::locations`, `Client::projects`, `Location::projects`, and `Location::attendanceRecords` are existing Eloquent relationships.
- Controller owns eager loading and counts; do not query from Blade.

## Geocoding/map audit

- `config/services.php` contains server-side `geoapify.key` sourced from `GEOAPIFY_API_KEY`; the key must never be emitted to browser markup or JavaScript.
- `AttendanceReverseGeocoder` uses Geoapify reverse geocoding first, then Nominatim fallback. Nominatim is rate-limited to one request per minute; this is attendance reverse-geocode behavior and must not be reused as an autocomplete/map tile service without a separate policy review.
- `GET attendance.reverse-geocode` is behind authenticated session middleware and has a 30/minute route throttle. It accepts latitude/longitude and returns a resolved address; it does not provide forward search or map tiles.
- `package.json` currently lists Tailwind/Vite and Flatpickr; no Leaflet, MapLibre, or other map renderer dependency was found.
- No existing map tile integration or forward-geocoding endpoint was verified in the audited files. Therefore the inline map task is **blocked pending a provider/tiles/attribution/rate-limit/key-exposure decision**. Manual address and coordinate fields remain the safe supported fallback. Do not ship a non-functional map surface.

## Task 0 acceptance

- [x] Branch and base SHAs verified; branch is five commits ahead and zero behind at audit time.
- [x] Domain models, resource routes, controllers, current views, and focused feature test read.
- [x] Shared UI primitive owners inspected.
- [x] Project edit route/controller verified.
- [x] Geocoding endpoint/provider and secret-handling reviewed.
- [x] No schema, route, authorization, attendance, or map-provider changes made.
- [x] Map/provider uncertainty explicitly recorded as a Task 4 gate.

## Verification limitation

The GitHub connector provides repository read/write operations but does not provide a local PHP/Node worktree or command execution in this session. No Pest, Pint, PHPStan, asset build, browser, or visual QA command has been run. CI results will be checked after source commits; browser QA still requires a real running application.


## Post-audit provider decision — approved 10 November 2026

The product owner approved Leaflet + Geoapify Maps for the inline Location address picker after the baseline audit.

- Leaflet 1.9.4 is added as a pinned runtime dependency and bundled by Vite.
- Geoapify Maps uses the osm-carto raster tile style.
- Geoapify autocomplete and reverse geocoding are called through authenticated Laravel routes.
- Map tiles are also proxied through an authenticated Laravel route and cached server-side. This avoids placing the existing API key in browser code, markup, or tile URLs.
- All upstream requests use the existing server configuration: services.geoapify.key -> GEOAPIFY_API_KEY in the server .env. The repository .env file and secret value are not accessed or committed.
- Autocomplete is limited to Indonesia and Indonesian result language; requests are debounced and superseded requests aborted.
- Routes are protected by the existing Admin/Superadmin middleware group and have explicit throttles. Tile and geocoding failures leave manual address and paired coordinate entry available.
- Map attribution names Geoapify and OpenStreetMap contributors.
- AttendanceReverseGeocoder and its Nominatim fallback remain untouched and are not reused for master-data autocomplete.
- Feature coverage added for autocomplete normalization, reverse geocoding, tile proxy, missing API key, validation bounds, and Admin-only authorization.

The initial audit's blocked status accurately describes the state before the product owner approved the provider decision. Task 4 is now implemented in source; CI, build, and real-browser verification remain pending.

## Decision update — 10 November 2026

The inline Leaflet + Geoapify Maps implementation described in the earlier provider addendum has been superseded by the product owner. The final master Location workflow is text-first and coordinate-driven:

- Leaflet, Geoapify raster tiles, address autocomplete, tile proxy, and map UI are removed.
- The master Location record now stores an optional exact `google_maps_url` alongside address and paired nullable Decimal Degrees coordinates.
- Long Maps URLs are parsed locally into place/viewport candidates; the admin must choose when more than one candidate exists.
- Short Maps URLs are expanded server-side with redirect following disabled by default, a bounded redirect chain, and a strict HTTPS Google host allowlist.
- DMS parsing uses `geo-coordinates-parser`; the database continues to store Decimal Degrees.
- Geoapify remains only as optional reverse geocoding. The separate attendance reverse-geocoding and Nominatim fallback are unchanged.
