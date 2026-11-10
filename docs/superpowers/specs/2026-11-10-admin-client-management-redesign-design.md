# Admin Client & Location Management — Design Specification

Date: 2026-11-10  
Repository: leonsmith128/pt-sanmal  
Base branch: feature/ui-redesign  
Work branch: feature/admin-client-management-redesign  
Scope: Admin master data — Client, Site (Location type = site), Office Internal (Location type = office), and Project visibility  
Status: Approved product/design direction; implementation in progress

## 1. Purpose and product outcome

Redesign the Admin master-data experience so an administrator can quickly answer four operational questions:

1. Client mana yang terdaftar dan bagaimana mengidentifikasi Client tersebut?
2. Site mana yang dimiliki Client, apakah Site aktif, dan apakah data operasionalnya siap dipakai?
3. Project apa saja yang berada di setiap Site?
4. Di mana kantor internal SanMal dikelola tanpa tercampur dengan Client?

The experience must improve scanning, navigation, and data-entry confidence without changing domain behavior, authorization, or historical attendance evidence.

This is an Admin workflow: desktop/tablet information-first, mobile-friendly. It follows SanMal's existing Admin visual dialect, **Instrumen Presisi**, and the current seamless-first design foundation. This is not a new visual system or a request to redesign the global shell.

## 2. Approved decisions

| ID | Decision | Contract |
|---|---|---|
| D1 | Client directory uses a responsive hybrid presentation | Semantic table on wide screens; equivalent compact Client cards on narrow screens |
| D2 | Client detail groups Project under its owning Site | No separate Project tab/section in the first iteration |
| D3 | Location address picker map is inline in the form | No modal map workflow |
| D4 | Office Internal is separate from Client data | A distinct, clearly named section on the master-data page, with a direct jump affordance |
| D5 | Client has no active/inactive status | Never add a Client status badge or status filter |
| D6 | Site and Office are Location records with different ownership rules | Site belongs to one Client; Office has no Client |
| D7 | Client address remains text-only | Do not add Client latitude/longitude columns or map behavior |
| D8 | Location coordinates remain an optional pair | Latitude and longitude are both empty or both valid; preserve current validation |
| D9 | Location ownership/type is immutable after Project or attendance history exists | UI must explain and lock the fields when history exists; backend remains authoritative |
| D10 | Existing CRUD routes and business contracts are retained | No Livewire migration, route renaming, schema redesign, or domain rewrite |
| D11 | Leaflet + Geoapify Maps are approved | Leaflet 1.9.4 renders the inline map; Geoapify osm-carto tiles and Geocoding API are accessed through authenticated Laravel endpoints using the existing server-side GEOAPIFY_API_KEY. The key is never emitted to browser code or markup. |

## 2A. Approaches considered

The existing implementation already has one Client index, one Client detail page, and Location CRUD routes. The selected design improves those owners instead of adding a parallel workspace.

| Concern | Approach | Trade-off | Decision |
|---|---|---|---|
| Client directory | A. Keep Client cards with Site mini-cards nested in every record | Familiar but variable-height records, duplicated address detail, difficult comparison | Rejected |
| Client directory | B. Responsive hybrid: semantic Client table on desktop, equivalent Client cards on mobile; Site details live on Client detail | Better comparison and less list noise; requires deliberate mobile parity | **Selected** |
| Project visibility | A. Separate Project tab/section on Client detail | Adds context switching and separates Project from the Site used for operations | Rejected |
| Project visibility | B. Group Project rows inside each owning Site | Preserves the domain relationship and keeps Site context visible | **Selected** |
| Office discovery | A. Keep Office below the paginated Client collection | Smallest change, but Office is difficult to find when the Client list grows | Rejected |
| Office discovery | B. Separate top-level Office section before Client list, plus header jump link | More discoverable while retaining the existing page/route | **Selected** |
| Address selection | A. Modal map | Separates map from the rest of the form and adds overlay/focus/scroll complexity | Rejected |
| Address selection | B. Inline map inside Location form | Context stays visible; takes vertical space, especially on mobile | **Selected** |
| Address selection | C. Manual address and coordinates only | Lowest dependency/security cost, but does not provide the requested map-based selection | Retained only as a failure/manual fallback |

The selected product choices were approved by the product owner in the conversation on 10 November 2026. The provider implementation decision was subsequently approved: Leaflet 1.9.4 + Geoapify Maps (osm-carto) with a server-side proxy backed by the existing GEOAPIFY_API_KEY.

## 3. Verified domain and implementation facts

The following were checked against source on `feature/ui-redesign`:

- `Client` has code, name, address, phone, and relations to Locations and Projects. It has no active/inactive state.
- `Location` has `type` (`site` or `office`), nullable `client_id`, name, address, nullable latitude/longitude, IANA timezone, and `is_active`.
- An Office must have `client_id = null`; a Site must have a Client.
- A Project belongs to a Client and one Location/Site. Active Project validation requires an active Site belonging to the same Client.
- A Location's type and Client owner cannot change after it has Project or attendance history; the model rejects the change.
- Location coordinates are validated as an optional pair with latitude/longitude bounds.
- `AdminClientController@index` currently paginates Clients by 20, eager-loads Locations and counts Projects/attendance, and searches Client code/name/phone plus Location name/address. Office records are queried separately but currently retrieved as an unpaginated collection.
- The same index currently renders Office Internal below the Client list, so it is visually separated but can be hard to discover on a long Client page.
- `AdminClientController@show` loads Site counts and Client Project count, but does not currently eager-load Project rows for display under each Site.
- `AdminLocationController@index` redirects to the Client master-data index. Existing create/edit routes are retained.
- Location create/edit forms currently expose address and coordinate fields separately. Location edit exposes type and owner selectors even though the model blocks changing them after history.
- The application uses Blade + Controllers for these request/response pages, Tailwind CSS 4, Flux UI 2, and shared `x-ui.*` / `x-admin.*` components.

These are source-level facts, not browser QA findings. Verify again at implementation time because the branch may advance.

## 4. Information architecture

### 4.1 Master Data Client page

Keep the existing route and page identity: `admin.clients.index` / “Master Data Client”.

Page hierarchy:

1. Page header: “Master Data Client”.
2. Header actions:
   - Primary: “Tambah Client”.
   - Secondary anchor/jump action: “Office Internal” with the current Office count when available; scrolls to the dedicated Office section.
3. Shared search/filter surface.
4. Dedicated “Office Internal SanMal” section.
5. “Daftar Client” section with Client count, responsive records, and Client pagination.

Office is a peer master-data collection, not a child of Client. It must not appear inside a Client row/card or be represented as a Client without a name.

The Office section is deliberately placed before the Client directory so it is visible without scrolling past all Client records. It also has a stable anchor ID (`office-internal`) and a visible jump link in the page header for quick access from any scroll position. The section has its own “Tambah Office” action.

### 4.2 Client detail page

Keep `admin.clients.show` as the Client workspace.

Hierarchy:

1. Breadcrumb/back link to Master Data Client.
2. Client identity header: code, name, address, phone.
3. Header actions: “Edit Client” and primary “Tambah Site”.
4. Compact summary: number of Sites, active Sites, inactive Sites, total Projects.
5. Client contact/address information where it is not already clear from the header.
6. “Site milik Client” collection: one Site card/row per Location.
7. Inside each Site group, show the Projects belonging to that Site.

Do not add tabs for Site/Project in this iteration. A Project is shown in the context of its Site, because the Site is the Location relationship that matters for attendance and operations. Do not add Office to this page.

## 5. Detailed UI contract

### 5.0 Composition wireframes

These wireframes define hierarchy and relationships, not final pixel measurements or sample data.

**Master Data Client — desktop**

```text
┌──────────────────────────────────────────────────────────────────────────────┐
│ Master Data Client                                  [Office Internal · 4]    │
│ Kelola Client, Site, dan kantor internal SanMal.          [ + Tambah Client ]│
├──────────────────────────────────────────────────────────────────────────────┤
│ [ Cari kode/nama Client, Site, alamat, atau Office... ] [Cari] [Reset]      │
├──────────────────────────────────────────────────────────────────────────────┤
│ OFFICE INTERNAL SANMAL                                      [ + Tambah Office]│
│ Lokasi kantor internal tidak terikat pada Client.                           │
│ Nama Office       Alamat                   Zona waktu    Status   Absensi Aksi│
│ Kantor Makassar   ...                      Asia/Makassar Aktif    124      Edit│
│ Kantor Jakarta    ...                      Asia/Jakarta  Aktif     36      Edit│
├──────────────────────────────────────────────────────────────────────────────┤
│ DAFTAR CLIENT                                              24 Client         │
│ Client                 Kontak       Site             Project          Aksi    │
│ PT Contoh              ...          3 (2 aktif)      5                Detail  │
│   CL-001                            1 nonaktif                        Edit    │
│ PT Lain                ...          1 (1 aktif)      2                Detail  │
│   CL-002                                                             Edit    │
│                                                              [Pagination]    │
└──────────────────────────────────────────────────────────────────────────────┘
```

**Master Data Client — mobile**

```text
┌───────────────────────────────┐
│ Master Data Client            │
│ [Office Internal · 4]         │
│ [ + Tambah Client ]           │
├───────────────────────────────┤
│ [Cari Client / Site / Office] │
├───────────────────────────────┤
│ OFFICE INTERNAL SANMAL        │
│ [ + Tambah Office ]           │
│ Kantor Makassar      [Aktif]  │
│ Alamat · Asia/Makassar        │
│ 124 catatan absensi    [Edit] │
├───────────────────────────────┤
│ DAFTAR CLIENT                 │
│ PT Contoh                     │
│ CL-001                        │
│ Kontak: ...                   │
│ Site 3 · 2 aktif · 1 nonaktif │
│ Project 5                     │
│ [Detail Client]        [Edit] │
└───────────────────────────────┘
```

**Client detail — Site is the parent context for Project**

```text
┌──────────────────────────────────────────────────────────────────────────────┐
│ ‹ Master Data Client                                                        │
│ CL-001 · PT Contoh                   [Edit Client] [ + Tambah Site ]        │
│ Alamat Client · Telepon                                                   │
├──────────────────────────────────────────────────────────────────────────────┤
│ 3 Site              2 Aktif              1 Nonaktif             5 Project   │
├──────────────────────────────────────────────────────────────────────────────┤
│ SITE MILIK CLIENT                                                           │
│ ┌────────────────────────────────────────────────────────────────────────┐ │
│ │ Site Makassar                                      [Aktif] [Edit Site] │ │
│ │ Alamat lengkap · Asia/Makassar                                         │ │
│ │ 3 Project · 82 catatan absensi · GPS siap                              │ │
│ │ PROJECT DI SITE INI                                                     │ │
│ │ PRJ-001 · Kalibrasi alat                     [Aktif] [Edit Project]     │ │
│ │ PRJ-002 · Pelatihan                           [Pending] [Edit Project]  │ │
│ └────────────────────────────────────────────────────────────────────────┘ │
│ ┌────────────────────────────────────────────────────────────────────────┐ │
│ │ Site Gowa                                           [Nonaktif] [Edit]  │ │
│ │ Alamat belum diisi · Asia/Makassar                                     │ │
│ │ 2 Project · 14 catatan absensi · Koordinat belum diatur               │ │
│ │ PRJ-003 · ...                                                          │ │
│ └────────────────────────────────────────────────────────────────────────┘ │
└──────────────────────────────────────────────────────────────────────────────┘
```

**Location form — inline address picker**

```text
┌──────────────────────────────────────────────────────────────┐
│ Nama lokasi                                                   │
│ [ Site Makassar___________________________________________ ]  │
│ Alamat lengkap                                                │
│ [ Cari alamat atau ketik manual__________________________ ]  │
│ [ Hasil saran alamat bila tersedia                         ]  │
│ ┌──────────────────────────────────────────────────────────┐ │
│ │                                                          │ │
│ │                 PETA INLINE                              │ │
│ │                    [PIN]                                 │ │
│ │                                                          │ │
│ └──────────────────────────────────────────────────────────┘ │
│ Koordinat (dapat diedit manual)                               │
│ Latitude [ -5.xxxxxxxx ]  Longitude [ 119.xxxxxxxx ]         │
│ Status: Koordinat lengkap / belum diatur / lookup gagal       │
│ Zona waktu [ Asia/Makassar______________________________ ]    │
│ Status [ Aktif ▾ ]                                            │
│                                      [Batal] [Simpan Location]│
└──────────────────────────────────────────────────────────────┘
```

### 5.1 Client directory — desktop/tablet

Use a semantic table at the breakpoint where the available content width supports all columns without compressing labels. The table is read-oriented; do not use ARIA grid semantics.

Columns, in order:

| Column | Content |
|---|---|
| Client | Name as the primary line; code as compact secondary identifier |
| Kontak | Phone; show “Belum diisi” when absent |
| Site | Total Site count, with active/inactive split in supporting text |
| Project | Total Project count |
| Aksi | “Detail” as the primary row navigation; Edit as a secondary action/menu if the existing component pattern supports it |

- The Client name/code cell is the identity anchor and may link to the detail route.
- Keep actions aligned consistently; do not create a large cluster of outlined buttons per row.
- Counts use tabular numerals.
- Do not render the full list of Site addresses inside the Client row. That creates variable-height rows and duplicates detail content.
- Client has no status badge.
- Do not add sorting unless the existing backend/query contract is intentionally extended and separately tested. Current ordering is by Client name.

### 5.2 Client directory — mobile

Use stacked Client cards instead of shrinking the table or forcing horizontal scroll.

Each card retains equivalent information:
- Client name and code.
- Phone (or “Kontak belum diisi”).
- Site count and active/inactive split.
- Project count.
- One obvious “Detail Client” navigation action; Edit remains secondary.

Do not omit the Site or Project counts on mobile. Do not duplicate desktop and mobile records in the accessibility tree at the same viewport.

### 5.3 Office Internal section

This section must read as a separate operational collection.

Visual structure:
- Section heading “Office Internal SanMal”.
- Supporting sentence: “Lokasi kantor internal tidak terikat pada Client.”
- Count of Office records.
- Primary action “Tambah Office”.
- Compact list/table of Offices, independent from Client records and Client pagination.

Each Office record shows:
- Office name.
- Address (wrap naturally; no truncation without an accessible way to read the full value).
- IANA timezone.
- Active/Nonaktif status.
- Attendance-record count as supporting operational metadata.
- Edit action.

Do not show Client code/name in this section. Do not mix Site and Office in one list with only a badge distinguishing them.

**Discoverability contract**
- Header action “Office Internal” jumps to `#office-internal`.
- The Office section appears before the Client directory, not after all paginated Client records.
- Section heading and “Tambah Office” action remain visible and descriptive.
- Empty state says “Belum ada Office Internal SanMal” and retains the “Tambah Office” action.
- Search query applies to both Client/Site search and Office name/address search, matching current behavior.
- Office pagination uses an independent query parameter (proposed `office_page`) so it does not collide with Client `page`. Preserve search query strings in both paginators.
- Do not introduce a new route solely for Office in this task; the existing Location create/edit routes remain the CRUD entry points.

### 5.4 Client detail — summary and Site workspace

Summary metrics:
- Total Site.
- Site Aktif.
- Site Nonaktif.
- Total Project.

Do not label Client as active/inactive. Site counts must be derived from Location `is_active`; Project count must reflect the actual Client/Site relationship.

Each Site group contains:
- Site name and active/inactive badge.
- Full address, or “Alamat belum diisi”.
- Timezone.
- Project count.
- Attendance-record count.
- GPS readiness indicator:
  - Coordinates complete: no warning.
  - Either coordinate missing: “Koordinat belum diatur; radius absensi belum dapat digunakan.”
- “Edit Site” action.
- Nested Project list for this Site.

Project list fields:
- Project name and code.
- Project type.
- Project status (using existing enum/status mapping).
- Optional date range only when the source values are present and the format is clear.
- A direct link to the existing Project edit route, if current authorization and route contract permit it.

Project rows are grouped under their owning Site. Do not list a Project under the Client independently of its Site. Do not invent a Project detail route or create a new Project CRUD workflow.

If a Site has no Project, show a quiet inline empty message (“Belum ada Project pada Site ini”) rather than a nested card. If a Client has no Site, show a single empty state with a “Tambah Site” action. Avoid card-in-card: Site can be an article/list surface, and its Project list should be a simple inset/divided list rather than another bordered card per Project.

### 5.5 Client create/edit

Keep the existing form and request contract:
- Code (required, unique).
- Name (required).
- Address (optional, text-only).
- Phone (optional).

Address is not a geospatial field for Client. Do not add latitude/longitude, map preview, geocoding, or a location pin to Client records.

Use the shared form primitives and consistent field/error/action spacing. Save and Cancel actions retain current routes and redirect behavior. Preserve old input and server validation messages.

### 5.6 Site/Office create/edit and inline Address Picker

The Location form owns geospatial data. The approved map is **inline within the form**, not in a modal.

The intended Location address area:
1. Address search/text input.
2. Suggestions/results when the configured provider supports forward geocoding.
3. Inline map panel with a draggable/click-to-place marker, if the current mapping library/provider supports it.
4. Manual coordinate fields remain available as an explicit fallback.
5. Reverse-geocoded address may populate the address field, but user can edit it.
6. Clear/reset coordinate action.
7. A small status line indicating whether coordinates are set, incomplete, or unavailable.

The map is part of the normal form flow and must not cover the Save/Cancel actions. On mobile it stacks below the address search; it must remain usable without hover and without horizontal overflow.

**Address Picker data contract**
- Output to Location form: `address`, `latitude`, `longitude`.
- Coordinates are either both null or both valid; never submit one without the other.
- Existing values are restored after validation failure and when editing.
- Manual entry remains possible if geocoding or map tiles fail.
- Selecting a suggestion updates address and coordinate pair together.
- Moving the marker updates coordinate pair; reverse geocoding is best-effort and must not erase a manually edited address on provider failure.
- Clear action clears both coordinates; address is cleared only if the user explicitly chooses the full reset action.
- Do not silently snap the pin to a provider result after the user has manually adjusted it.

**Provider/security gate**
- Audit the existing Geoapify/service configuration and the attendance reverse-geocode endpoint before implementation.
- Attendance reverse geocoding is an attendance workflow; do not reuse it as a master-data endpoint without proving its authorization, rate-limit, provider, and response contracts are suitable.
- Never expose a private provider API key in browser JavaScript. Use a server-side proxy if the provider requires a secret.
- Provider timeout, rate limit, empty results, invalid response, and network failure must leave manual address/coordinate entry usable.
- Do not add a new geocoding provider or map dependency until the current stack/configuration is inspected and the need is demonstrated.

**Component extraction**
- Candidate shared component: `x-admin.address-picker`, with a geospatial Location variant.
- Do not force Client text-only address fields through a component that renders a map.
- Build/extract only after verifying whether the same interaction is genuinely reusable and after confirming the current map/geocoding library.
- Keep server validation and persistence in `AdminLocationController` / domain models; the component only collects and presents values.

### 5.7 Location ownership/history lock

On Location edit:
- Determine whether the Location has any Project history or AttendanceRecord history.
- If no history exists, preserve the current owner/type editing capability, with the existing Site/Office ownership constraints.
- If history exists, lock the type and Client owner controls. Show the existing value as read-only text and explain: “Jenis dan pemilik lokasi tidak dapat diubah setelah lokasi digunakan oleh Project atau absensi.”
- Name, address, coordinates, timezone, and active status remain editable subject to existing domain validation.
- Do not use a disabled control as the only explanation; display a readable explanation adjacent to the locked field.
- The backend model invariant remains the final authority. UI locking is a usability affordance, not authorization or validation replacement.

The controller should pass a clear history flag (for example `hasHistory`) derived from Projects or AttendanceRecords. Avoid running the same existence queries repeatedly in Blade.

### 5.8 Shared visual and interaction language

Follow existing SanMal design foundation and actual runtime tokens:
- Admin dialect: Instrumen Presisi.
- Instrument Sans typography; respect loaded weights and established type scale.
- Semantic light/dark tokens from `resources/css/app.css`; no new palette or raw color utilities for status.
- Use `x-ui.page`, `x-admin.page-header` / `x-ui.page-header`, `x-ui.card`, `x-ui.button`, `x-ui.badge`, `x-admin.filter-panel`, `x-admin.flash-message`, and `x-admin.empty-state` where their contracts fit.
- Seamless-first: avoid unnecessary cards, nested cards, decorative shadows, and redundant borders.
- Page gutter remains owned by the application shell; do not add another blanket horizontal gutter.
- Preserve global sidebar, navbar, shell, tokens, and unrelated Admin pages.
- Keep UI copy in Indonesian and use consistent vocabulary: Client, Site, Office Internal, Project, Location only where existing product terminology requires it.
- Preserve semantic buttons/links, visible focus, hover/pressed/disabled/busy states, and reduced-motion behavior.
- Icon-only controls require accessible names and adequate touch targets.

No bespoke typeface, palette, chart, illustration, tabs, or global navigation redesign is part of this work.

## 5.4 Location address picker — provider and behavior contract

**Approved provider decision**

- Renderer: Leaflet 1.9.4, bundled through Vite and imported from the leaflet package.
- Tiles: Geoapify Maps raster tiles, style osm-carto.
- Geocoding: Geoapify Address Autocomplete and Reverse Geocoding APIs, Indonesian language (lang=id) and Indonesia country filter (countrycode:id).
- Credential: reuse the existing Laravel config('services.geoapify.key'), sourced from server .env variable GEOAPIFY_API_KEY. Do not add a VITE_ alias and do not expose the key in HTML, JSON responses, JavaScript, logs, or browser network requests to Geoapify.
- Transport: browser requests same-origin authenticated Admin endpoints. Laravel proxies geocoding and map tiles to Geoapify; map tiles are cached server-side for seven days. Autocomplete responses are cached five minutes; reverse geocoding one day.
- Rate limits: autocomplete 60 requests/minute, reverse geocoding 30 requests/minute, map tile proxy 180 requests/minute per route throttle policy. Debounce autocomplete by 350 ms and abort superseded requests.
- Attribution: show Geoapify and OpenStreetMap contributor attribution inside the map.
- Fallback: manual address and paired coordinate inputs remain usable when provider lookup or map tiles fail. No Nominatim fallback is used for master-data autocomplete; existing attendance reverse-geocoding behavior remains separate.
- Default map center when coordinates are absent: Makassar; do not persist the center until the user chooses a point.

**Interaction contract**

1. Typing at least three characters requests suggestions. Selecting a suggestion updates address, latitude, longitude, marker, and map viewport as one selection.
2. Clicking the map places/moves the marker and requests reverse geocoding. Dragging the marker is supported but is not the only way to place it.
3. Latitude and longitude can be edited manually; changing either updates the marker when the pair is valid.
4. Clearing the location clears address and both coordinates together.
5. Provider failures, empty results, and invalid coordinates are communicated inline; no browser dialogs.
6. A stale autocomplete/reverse response must not overwrite a newer query or manually edited address.
7. Leaflet instance and pending requests are disposed/aborted when the component is destroyed.
8. Map geometry remains stable on mobile and desktop; map is inline, never a modal.

## 6. Interaction and state contract

| Element | Interaction | Required behavior |
|---|---|---|
| Search | GET submit / clear | Search Client code/name/phone, Site name/address, and Office name/address; preserve current query semantics |
| Reset | Link | Clears query and resets both paginators |
| Office jump link | Anchor | Moves focus/viewport to the Office section; accessible text label |
| Add Client | Link | Existing Client create route |
| Client identity/Detail | Link | Existing Client detail route |
| Edit Client | Link | Existing Client edit route |
| Add Site | Link | Existing Location create route with `client_id` |
| Add Office | Link | Existing Location create route with `type=office` |
| Edit Site/Office | Link | Existing Location edit route |
| Project row | Link | Existing Project edit route only when permitted |
| Address suggestion | Select | Updates address + coordinate pair consistently |
| Map marker | Pointer/keyboard alternative | Updates coordinates; no drag-only interaction |
| Manual coordinates | Input | Validated latitude/longitude pair |
| Clear coordinates | Button | Clears both coordinates; does not accidentally erase address |
| Save | Submit | Existing HTTP method, validation, redirect, flash behavior |
| Cancel | Link | Existing parent/detail destination |

## 7. Data, performance, and backend constraints

- No database migration or new domain model is expected.
- No Client active/inactive property.
- No ProjectAssignment restoration.
- No attendance snapshot mutation.
- No change to attendance camera/GPS/clock-in/out behavior.
- No route name/method/payload changes.
- No authorization weakening or new client-side-only permission logic.
- Controller should prepare all counts and nested Project data; Blade must not issue queries.
- Avoid N+1: eager-load Locations, Projects, and required counts.
- Use constrained counts/conditional aggregates for Site active/inactive totals.
- Client and Office pagination must be independent and preserve the query string.
- If the number of Offices is currently small, still choose a deliberate bound; proposed 10 per page, subject to existing pagination conventions.
- Keep search semantics identical unless a bug is proven and the change is recorded.
- Use stable ordering (Client name; Office name; Site name; Project name).
- Ensure filter/search changes reset the relevant paginator(s) to page 1.
- Avoid fetching all Project records for every Client on the index; the index only needs aggregate counts.

## 8. Responsive behavior

QA checkpoints (not new mandatory breakpoints):
- 360–390 px: stacked header/actions, Client cards, Office list, inline map stacked.
- 414–430 px: long Client/Site names, phone/address wrapping, action fit.
- 768 px: tablet filter wrapping and list density.
- 1024 px: account for sidebar width; do not assume full viewport is available to page content.
- 1280–1440 px: semantic Client table and dense but readable Office list.

No horizontal page overflow. If the Office list uses a table at desktop, horizontal scrolling is owned by that table region only; on mobile use a compact list/card representation.

## 9. Loading, empty, error, and recovery states

- Initial page load: keep header and section geometry stable.
- Client empty: distinguish “Belum ada Client” from “Tidak ada Client yang cocok dengan pencarian”.
- Office empty: show explicit Office empty state and Add Office action.
- Site empty: show Add Site action.
- Project empty per Site: inline text, no nested empty card.
- Search with no Office matches: Office section shows its own no-results state; Client results can still exist, and vice versa.
- Geocoding loading: show an inline, bounded loading state without moving Save/Cancel.
- Geocoding no-results: explain that no matching address was found; preserve manual input.
- Geocoding/provider error: state that map lookup is unavailable and manual entry can continue.
- Form validation error: preserve all values; coordinate pair errors are associated with the picker/coordinate fields.
- Save pending: prevent duplicate submission without changing button dimensions.
- Stale async geocoding responses must not overwrite a newer query or manually edited address.
- No browser `alert()`, `confirm()`, or `prompt()`.

## 10. Accessibility requirements

- Semantic table headers with `scope="col"`; no ARIA grid.
- Responsive table/card representation exposes only one copy of each record to assistive technology per viewport.
- Search input has a visible label, clear button when populated, and keyboard operation.
- Office anchor is keyboard accessible and target heading receives focus appropriately.
- All navigation uses anchors; all state-changing controls use buttons.
- Visible `:focus-visible` with SanMal focus token.
- Status always has text; do not rely on color alone.
- Map marker placement has a non-drag alternative (keyboard/pointer coordinate entry).
- Map controls have accessible names; map does not become the only way to set coordinates.
- At least 44×44 CSS px target for touch-first controls.
- Respect reduced motion and maintain light/dark contrast.

## 11. Anti-scope

Do not include without a separate product decision:
- Client active/inactive state.
- Office as a Client or a Site.
- New Client, Location, or Project tables/columns.
- New route group, API, or Livewire migration.
- Project tabs or a standalone Project workspace on Client detail.
- Dashboard KPIs/charts/trends unrelated to Client/Site/Office counts.
- Bulk delete, bulk status, bulk export, or destructive Client/Location operations.
- Rework of global sidebar/navbar or design tokens.
- Any map/geocoding provider other than the approved Leaflet + Geoapify combination.
- Changes to GPS attendance radius calculation, attendance evidence, or historical snapshots.
- New role/permission rules.

## 12. Acceptance criteria

### Client directory
- Desktop/tablet presents a readable semantic table; mobile presents equivalent Client cards.
- Client identity, phone, Site count with active/inactive split, Project count, and Detail/Edit navigation are present.
- No Client active/inactive badge appears.
- Search behavior covers the existing Client/Site and Office fields and preserves query strings.
- Client pagination works independently from Office pagination.

### Office discoverability and separation
- Office Internal is not nested inside Client records.
- Office section is placed before the Client directory and has a distinct heading/surface/list.
- Header jump link takes the user directly to the Office section.
- Add Office action is visible in the section and in the empty state.
- Office rows show name, address, timezone, active status, attendance count, and Edit.
- Office search/no-results state is independent of Client results.

### Client detail
- Summary shows total/active/inactive Site and total Project counts.
- Every Site shows address, status, timezone, Project count, attendance count, GPS readiness, and Edit.
- Project rows are nested under their actual Site with existing status/type mapping.
- Empty states exist for no Sites and no Projects per Site.
- No Office appears in Client detail.

### Forms and address picker
- Client address remains text-only; no Client GPS fields.
- Location map is inline, not modal.
- Existing values restore on edit and validation failure.
- Manual coordinates/address work when provider/map lookup fails.
- Coordinate pair validation remains intact.
- Ownership/type fields lock with an explanation when history exists.
- Existing server-side invariants and route contracts remain unchanged.

### Engineering and QA
- No N+1 queries introduced.
- Focused feature/component tests cover counts, search, pagination, grouped Project data, ownership lock, and form values.
- Pint, relevant PHPStan, targeted Pest tests, full relevant test suite, and production build are run where environment permits.
- Browser QA covers light/dark, 360, 390/430, 768, 1024, 1280/1440, keyboard, focus, empty/no-results, form errors, map provider failure, and reduced motion.
- All unrun checks are reported as unverified; no claim of browser QA from source inspection alone.

## Implementation revision — coordinate-first, text-only Location address workflow

**Supersedes D11 and the earlier inline-map provider contract above.** Leaflet + Geoapify Maps was initially approved, then deliberately withdrawn after real-world address completeness and map reliability were evaluated. Do not implement the older inline-map diagrams or Leaflet behavior.

### Current Location input contract

- Address: editable full-text field and the primary display text.
- Google Maps URL: optional, persisted exactly in `locations.google_maps_url`. Display views render the full address as the link text and use this saved URL as the destination. For legacy rows without a saved URL, a coordinate-based Google Maps search URL may be generated as a fallback.
- Coordinates: optional latitude/longitude pair persisted as Decimal Degrees. Coordinates are required together for geofence readiness, not for saving the Location record.
- Coordinate input accepts DMS and Decimal Degrees. Use `geo-coordinates-parser` for DMS conversion, validate latitude [-90, 90] and longitude [-180, 180], and store only Decimal Degrees.
- Long Google Maps URLs are parsed locally. `!3dLAT!4dLNG` pairs represent place candidates; `@LAT,LNG` represents the map viewport center; supported query coordinate pairs are also candidates. Every candidate must be shown with its source/label and explicitly selected by the admin, even when only one candidate is found. Never auto-select a map-center coordinate.
- Short Google Maps URLs (`maps.app.goo.gl` and `goo.gl`) are expanded by a Laravel service with redirects disabled, a bounded redirect count, timeout, and HTTPS host allowlist validation at every hop. Do not use a Puppeteer-based unshortener dependency. If expansion is unavailable, preserve the URL and allow manual coordinates.
- Geoapify is used only for optional reverse geocoding from confirmed coordinates. Its API key remains server-side. Reverse-geocoding failure must not block address editing or Location saving.
- Remove Leaflet, Geoapify map tiles, Geoapify address autocomplete, map attribution, map tile proxy, and all associated browser assets/routes/controllers.
- Do not modify the independent attendance reverse-geocoder or its Nominatim fallback.

### Revised verification

- Feature tests cover named place vs viewport extraction, short-link redirects, redirect host rejection, reverse geocoding, URL persistence/allowlist validation, and create/edit form rendering without a map.
- JavaScript tests cover DMS parsing, decimal input, and coordinate bounds.
- Browser QA must verify desktop/mobile form layout, keyboard access, candidate selection, address/URL persistence without coordinates, reverse-geocoding failure fallback, and that address links open the saved Maps URL.
