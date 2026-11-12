# UI Foundation Local QA

**Working branch:** `feature/ui-foundation-standardization`  
**Status:** T5 shared behavior accepted by owner; T6–T8 cross-route visual refinement and route-level verification are the active work.

This document separates source-level assertions from commands and browser checks that must run in the local SanMal environment. A test file existing is not evidence that it passed.

## Latest owner decision — 2026-11-12 (supersedes historical T5 pending notes)

The owner has explicitly accepted T5 and confirmed that shared component behavior is safe. The owner also confirms that the consolidated T5 test rerun passed after the two test-contract corrections (`2818a79` and `f6fe6cc`). The exact terminal output and tested SHA were not supplied in this conversation, so record this as **owner-reported green**, not independently executed or attributed to a specific CI run.

**T5 is closed as the behavioral foundation.** Historical T5 checklists below remain useful as test inventory, but their earlier statements that T5 acceptance is still blocked by browser QA are superseded by this owner decision. Do not claim that each historical manual check was independently executed unless separate evidence is supplied.

The remaining work is not a T5 behavior blocker. It is mandatory visual refinement under the component-first strategy in T6–T8:

- Complete sizing, spacing, typography, alignment, width constraints, and content wrapping for every selected component.
- Complete grid/flex parent-child relationships and responsive behavior across every consumer of that component in all 40 active routes.
- Complete route-specific page composition for every Admin, Employee/shared, and Auth/system route.
- Keep source adoption, visual refinement, local tests/build, browser QA, and physical-device QA as separate statuses.

### T6–T8 component-first visual refinement checklist

For each shared component/pattern slice:

- [ ] Record canonical owner and inventory every consumer across all 40 active route entries.
- [ ] Complete every consumer in the same slice; document only owner-approved domain exceptions.
- [ ] Check sizing, padding, gap, typography, icon alignment, min/max width, flex shrink/grow, grid columns, wrapping, and overflow.
- [ ] Inspect 360px, 768px, and 1280px in Light and Dark, plus long Indonesian copy and wide values.
- [ ] Check default, active/selected, focus, disabled, busy/loading, validation/error, and empty states where applicable.
- [ ] Check keyboard, touch target, reduced motion, and 200% zoom where applicable.
- [ ] Run focused behavior/markup tests and record their output separately from visual/browser evidence.

For each route/page-composition slice:

- [ ] Record route, user goal, and current layout friction.
- [ ] Complete container sizing/gutters, vertical rhythm, hierarchy, section grouping, grid/flex layout, alignment, and action placement.
- [ ] Complete responsive stacking, table/card/scroll strategy, content wrapping, and overflow behavior.
- [ ] Preserve every important data point, action, filter, and protected workflow contract.
- [ ] Update the route's Visual/layout refinement value in PAGE-ADOPTION-MATRIX.md to refined only after the composition and shared dependencies are complete.

### Evidence record template

| Evidence | Required record |
|---|---|
| Source adoption | Canonical owner and route consumers |
| Component tests | Exact command, result, and tested SHA |
| Local workflow tests | Exact command, result, and tested SHA |
| Browser visual QA | Browser/version, route, viewport, theme, result, tested SHA |
| Device QA | Device/OS/browser, workflow, result, tested SHA |
| Exception | Route, domain reason, owner approval, verification plan |

Do not mark a route locally verified merely because its source status is adopted or its component unit tests pass. T9 is final regression/acceptance; known layout defects discovered during QA must be returned to the owning T6–T8 task and fixed before closure.

## Prerequisites

- PHP/Composer dependencies installed for the repository's declared PHP/Laravel versions.
- Node.js dependencies installed with the repository's lockfile.
- A local application server reachable at `BASE_URL` (defaults to `http://127.0.0.1:8000`).
- A working local database and an active Employee account with an Employee profile that can access `/absensi`.
- Set `EMPLOYEE_EMAIL` and `EMPLOYEE_PASSWORD` for Playwright. The broader UI baseline additionally requires `ADMIN_EMAIL` and `ADMIN_PASSWORD`.
- Playwright Chromium installed (`npx playwright install chromium`) if not already available.
- Use the local app's own data; no fixed attendance date or fabricated account fixture is assumed.

## Focused PHP tests

Run after switching to `feature/ui-foundation-standardization` and pulling the latest branch:

```bash
php artisan test tests/Feature/UiTypographyContractTest.php
php artisan test tests/Feature/UiLayoutComponentsTest.php
php artisan test tests/Feature/UiPhotoPreviewComponentTest.php
php artisan test tests/Feature/UiNumericTypographyAdoptionTest.php
php artisan test tests/Feature/AdminLocationRoutesTest.php
php artisan test tests/Feature/UiFoundationBladeSyntaxTest.php
php artisan test tests/Feature/AdminAttendancePageTest.php tests/Feature/AdminDailyAttendanceLivewireTest.php tests/Feature/AdminDailyAttendanceCalendarTest.php tests/Feature/EmployeeShellTest.php tests/Feature/AuthLayoutTest.php tests/Feature/AuthSharedDialectTest.php
composer lint:check
composer types:check
php artisan test
```

The first four tests cover global typography, the shared `x-ui.page` container, accessible photo-preview modal behavior, and numeric typography adoption. `AdminLocationRoutesTest.php` protects the route contract: no standalone `admin.locations.show`, while Client-owned Location create/edit/store/update and redirect index routes remain registered. The additional page-family regression command covers Admin attendance, Employee shell, and Auth layout/shared dialect. `UiFoundationBladeSyntaxTest.php` compiles all 26 Blade templates changed in this branch and passes the generated PHP through `token_get_all(..., TOKEN_PARSE)` to catch syntax errors before runtime; it also guards the single-backslash `Y-m-d\\TH:i` DateTime format.

For test-first RED→GREEN checkpoints:
- Typography: test-first commit `5459be0`, implementation branch for GREEN.
- Page container: test-first commit `7841f0b`, implementation branch for GREEN.
- Photo preview: test-first commit `b999620`, implementation branch for GREEN.
- Numeric adoption: test-first commit `9e215d6`, implementation branch for GREEN.
- Location route contract: test-first commit `902ad59`, route implementation commit `11f929d`; focused runtime verification is pending.

Run each focused test at its checkpoint expecting RED, then on the implementation branch expecting GREEN. Do not infer RED/GREEN from the commit sequence alone.

## JavaScript and asset build

```bash
npm run test:js
npm run build
```

Expected: attendance calendar and shared single/range date-picker unit tests pass; build emits local font assets and the Vite manifest under `public/build`. The Week Strip remains a separate weekly presentation and must not be replaced by Flatpickr.

## T2 shared datepicker pilot

The canonical component is `x-ui.date-picker`, backed by `resources/js/components/date-picker.js`.

Pilot routes are deliberately limited to two range workflows (Livewire and GET) and one single-date workflow so the owner can use the control before the remaining date-only fields are migrated:

- `/admin/kehadiran`: one visible Livewire range input; hidden values remain `dateFrom` and `dateTo`, with WITA-today defaults.
- `/admin/audit-log`: one visible GET range input; hidden values remain `from` and `to`.
- `/admin/pegawai/create`: single `joined_at` date.
- `/admin/pegawai/{employee}/edit`: single `joined_at` date.

Run the new focused tests and asset checks locally:

```bash
npm run test:js
php artisan test tests/Feature/UiDatePickerComponentTest.php tests/Feature/UiFoundationBladeSyntaxTest.php tests/Feature/AdminReportingTest.php tests/Feature/AdminEmployeePageTest.php tests/Feature/AdminAttendancePageTest.php
vendor/bin/pint --test resources/views/components/ui/date-picker.blade.php resources/views/components/admin/attendance-filters.blade.php resources/views/pages/admin/audit-logs/index.blade.php resources/views/pages/admin/employees/create.blade.php resources/views/pages/admin/employees/edit.blade.php resources/views/pages/admin/⚡kehadiran.blade.php tests/Feature/UiDatePickerComponentTest.php tests/Feature/UiFoundationBladeSyntaxTest.php tests/Feature/AdminReportingTest.php tests/Feature/AdminEmployeePageTest.php tests/Feature/AdminAttendancePageTest.php
npm run build
```

Owner manual browser inspection (do not run Playwright yet; it is deferred at the owner's request):

1. Sign in with a local Superadmin account.
2. Open `/admin/kehadiran`. Confirm the draft date range starts at the current WITA date. Change dates, selects, and search; verify no request is sent and the displayed results/URL remain unchanged. Select a complete range and press **Terapkan Filter** once; verify all draft filters apply together, both hidden date models update, the URL stores the applied date range, and result counts/aggregates match only the newest filter set. Start a new range but leave its end unselected; Apply must show date validation and must not reuse the previous end date. Use Reset filter and confirm both applied and draft values return to WITA today/defaults.
3. Open `/admin/audit-log`. Confirm the range is one visible input, choose both endpoints, submit, and verify the URL retains `from=YYYY-MM-DD` and `to=YYYY-MM-DD`. Also open the page with only a `to` query value, confirm it is preserved as an end boundary, choose an earlier start to complete the range, and choose a later start in a separate attempt to confirm it begins a new range instead of reversing endpoints. Clear the range and submit again; both query keys should be empty/absent without a stale value.
4. Open `/admin/pegawai/create`. Choose a joined date, then submit with another required field intentionally missing. Confirm the validation response restores the selected date. Clear the optional date and confirm it remains empty.
5. Open an existing local Employee at `/admin/pegawai/{employee}/edit`. Confirm the stored joined date is displayed and can be cleared. Do not save changes to production or non-disposable data.
6. Test keyboard access: Tab to the input, Enter/Space to open, arrow navigation, Enter to select, Escape to close, and confirm focus returns to the input. Verify the clear action has an accessible name and is disabled with the field.
7. Inspect the popup at 360px, 768px, and 1280px in Light and Dark. Check it remains in the viewport, range endpoints and in-range days are distinguishable, and text/control contrast is readable.
8. Enable reduced motion and a coarse-pointer/touch viewport. Confirm transitions are reduced and day targets remain comfortably tappable.
9. Reload after selecting dates and confirm values remain literal `Y-m-d`; no date shifts when the browser is in Asia/Makassar (WITA).

Record browser/version, route, viewport, theme, local timezone, result, and the tested commit SHA. Report any issue before broad date-only page migration. This manual checkpoint does not claim Playwright, runtime, PHP, Pint, or build verification until the corresponding command is actually run.

## T2 CI verification checkpoint

GitHub Actions run `42918846908` on code commit `399978578e84834edc2b6757436668a533e4916a` completed:

- **Passed:** JavaScript component suite (`npm run test:js`).
- **Passed:** Pint check for changed PHP files.
- **Passed:** six targeted PHPStan checks.
- **Passed:** historical employee active-period tests, daily attendance report/KPI tests, daily attendance activity read-model tests, and attendance finding lifecycle tests.
- **Passed:** full SQLite test suite.
- **Passed:** T2 feature coverage in `UiDatePickerComponentTest`, `AdminReportingTest` (including end-only GET range), Employee joined-date tests, and the two new Admin Attendance Livewire range tests.
- **Still failing on MariaDB:** the existing focused attendance-review and full regression steps contain unrelated finding-card/row-layout, daily-attendance label, employee temporary-password disclosure, and weekly-calendar markup assertions. These failures are not datepicker assertions; the new T2 feature tests pass. Do not interpret the full MariaDB suite as green.

Playwright remains intentionally deferred. Owner browser inspection is still required for popup placement, actual focus behavior, Livewire morph stability, Light/Dark, responsive sizes, and reduced-motion behavior.

## Existing Employee attendance Playwright spec (deferred)

Owner decision: defer Playwright for the initial T2 datepicker inspection. Use the manual pilot checklist above first; do not treat the previous credential-configuration failure as a datepicker behavior failure. The existing Employee attendance spec remains available for a later explicitly requested run.


**Do not execute this command during the current T2 checkpoint.** It is retained for a later owner-approved E2E pass after the manual pilot inspection and credential setup are complete.

When the owner explicitly approves the later E2E pass, start the local app server, then export credentials and run:

```bash
export BASE_URL=http://127.0.0.1:8000
export EMPLOYEE_EMAIL='your-local-employee@example.test'
export EMPLOYEE_PASSWORD='your-local-password'
npx playwright test e2e/attendance-date-picker.spec.js
```


The focused Playwright spec covers:
- Opening/closing Flatpickr and month navigation.
- Month-indicator refresh through the Livewire update request.
- Selecting a future date and confirming the selected day in the existing Week Strip.
- Keyboard opening and Escape dismissal, with focus returned to the trigger.
- Popup bounds at 360px and 1280px, plus Light/Dark token response.
- Reduced-motion transition behavior and coarse-pointer day-cell sizing.

Record browser version, viewport, theme, command, commit SHA, and full failure output if any assertion fails. The spec must be run against a local app with a valid Employee account.

## Responsive UI baseline

```bash
export ADMIN_EMAIL='your-local-admin@example.test'
export ADMIN_PASSWORD='your-local-admin-password'
npm run ui:baseline
```

This existing baseline covers only its documented Admin/Employee route subset and widths 360, 768, and 1280px; it is not full route coverage.

### Responsive filter and overflow acceptance — owner-approved 2026-11-12

**Expected filter presentation**
- Desktop/tablet (>=768 CSS px): `x-admin.filter-panel` renders one inline collapsible Admin card; it initializes open by default.
- Mobile (<768 CSS px): a compact horizontal Filter button and active-filter count sit directly in the page flow with no card wrapper. The same `x-admin.filter-panel` form/slot opens as a modal overlay with dialog semantics, focus containment/restoration, Escape/backdrop dismissal, scroll lock, and internal vertical scrolling. The Filter button is approximately 36px high; the desktop chevron control is approximately 32px square.
- `x-ui.filter-panel` remains a separate generic modal-only owner and is not the mobile implementation of the Admin adapter.
- Correction, leave, and overtime status quick-filter pills remain visible inline at every viewport; they must not be hidden behind the mobile modal or a collapsed disclosure.
- Verify that breakpoint changes preserve the same form fields, values, options, validation, applied state, query/URL or Livewire bindings, and apply/reset behavior. No duplicate field IDs or controls; no unexpected filter-state reset.

**Overflow acceptance**
- Document/page root, page container, filter panel, form, and modal: no horizontal overflow.
- Wide table: horizontal scrolling may occur only inside the table's own wrapper; verify the document width does not grow and the page itself does not acquire a horizontal scrollbar.
- Keep table columns readable. Confirm headers, long values, row actions, and sticky/fixed elements remain reachable while scrolling.
- Check nested flex/grid children for missing \`min-w-0\`, oversized intrinsic widths, unwrapped labels/actions, and fixed-width controls that force overflow.
- Inspect the actual responsive transition boundaries, not just the nominal device labels.

**Viewport set**
- Mobile: 360px and 390px.
- Breakpoint boundary: 767px, 768px, and 769px.
- Tablet: 1024px.
- Desktop: 1280px.
- Run relevant checks in Light and Dark. Record the route, browser/version, viewport, theme, observed filter surface, horizontal-scroll location (if any), result, and tested commit SHA.

**Pass criteria:** horizontal scrolling is present only inside an intentionally scrollable component such as a wide table. Any page-level horizontal scrollbar, clipped filter/form/modal content, or unreachable table content is a failure. These are QA requirements, not evidence that the current implementation has passed them.



## T3 theme initialization and transition checkpoint

Owner decision: do not use Playwright for this UI standardization pass. Keep automated UI coverage small and rely on source review, existing PHP/JavaScript checks, CI, and this focused manual browser checkpoint.

Source findings on `feature/ui-foundation-standardization`:
- The shared head previously emitted `@vite(...)` before `@fluxAppearance`; the order has been changed so Flux resolves the persisted appearance before app assets.
- Flux controls previously transitioned background and border colors for 150ms. SanMal button variants also transitioned theme-dependent background, border, and/or text colors. These properties now switch atomically; only box-shadow/focus elevation remains transitioned.
- Flux remains the single owner of persisted appearance and the root `.dark` state. No second localStorage key, duplicate Alpine store, navigation listener, arbitrary delay, or global transition reset was added.
- This source change addresses two evidenced causes of staggered rendering, but it does not prove that all refresh/navigation flashes are gone. The Livewire navigation path still requires the manual check below.

Manual check (owner-run; no Playwright):
1. In Dark mode, hard-refresh an Admin page containing Flux fields and SanMal buttons. Confirm the first visible frame is Dark.
2. Navigate with `wire:navigate` between two Admin pages that contain forms, then to an Employee page. Confirm fields, buttons, labels, icons, cards, and shell surfaces never flash Light.
3. Repeat in Light mode and verify no stale Dark styles.
4. Toggle Light↔Dark repeatedly using desktop, mobile, and Auth theme controls. Confirm colors change together without fields/buttons lagging behind page surfaces.
5. Open a dropdown, dialog, and datepicker in each theme; confirm overlays and controls inherit the active semantic tokens.
6. Enable reduced motion and confirm focus/interaction transitions remain reduced without affecting theme correctness.

Record browser/version, route sequence, viewport, theme, and observed result. If any flash remains, capture a short screen recording and note the exact component and navigation sequence. Until this is recorded, T3 remains source-adjusted but not browser-verified.

## Page-by-page smoke checklist

Inspect every route below at **360px, 768px, and 1280px**, in **Light and Dark**. On every page check Plus Jakarta Sans body typography, IBM Plex Sans tabular numerals where numeric data is shown, shared page gutters/vertical rhythm where x-ui.page owns the container, no horizontal overflow/clipping, readable hierarchy, visible focus, and stable loading/empty/error states. Auth simple pages intentionally use their own centered-card shell rather than x-ui.page.

Use existing local records for detail/edit routes. For create/edit workflows, exercise required-field validation and preserve/back behavior; do not commit destructive or irreversible changes against real data. Use disposable local fixtures for approval/rejection or account-state mutations.

### Admin (22 route entries)

| Route | Critical checks |
|---|---|
| **/admin/kehadiran** | Attendance filters, responsive table/card layout, detail/photo preview, map/detail actions, export menu. |
| **/admin/clients** | Client/Office sections, search/filter, responsive table/cards, location map links. |
| **/admin/clients/create** | Narrow form width, labels/errors, required fields, cancel/back and submit feedback. |
| **/admin/clients/{client}** | Client identity/code, counts, locations/projects, map links and back navigation. |
| **/admin/clients/{client}/edit** | Prefilled values, validation, save/cancel, retained narrow form width. |
| **/admin/locations/create** | Client association, address picker/map selection, timezone, validation and save feedback. |
| **/admin/locations/{location}/edit** | Prefilled address/timezone, update validation and save/cancel. |
| **/admin/projects** | Search/filter/status, project codes, counts, responsive list/table and detail navigation. |
| **/admin/projects/create** | Shared project form partial, client/location choices, date/status validation. |
| **/admin/projects/{project}/edit** | Prefilled project form, validation, save/cancel and client/location context. |
| **/admin/pegawai** | Search/filter, employee identifiers/contact, status badges, pagination and actions. |
| **/admin/pegawai/create** | Employee/Admin account mode, field validation, role-specific fields and save feedback. |
| **/admin/pegawai/{employee}/edit** | Profile data, activation state, temporary-password reveal/copy, confirmation and modal focus. |
| **/admin/koreksi-absensi** | Request filters, status/employee/date context, empty state and detail navigation. |
| **/admin/koreksi-absensi/{attendanceCorrection}** | Original/requested timestamps, evidence context, decision controls, validation and feedback. |
| **/admin/permintaan-reset-password** | Request status, user context, approve/reject feedback and empty state. |
| **/admin/audit-log** | Search/date filters, read-only event details, timestamps and pagination. |
| **/admin/permohonan** | Leave/request filters, employee/type/period/status and list density. |
| **/admin/permohonan/{leaveRequest}** | Request period/reason/evidence, approval/rejection actions and confirmation/failure states. |
| **/admin/lembur** | Overtime list/filter, schedule/status indicators and pagination. |
| **/admin/lembur/{overtimeRequest}** | Scheduled/operational states, employee/timestamp details, allowed actions and feedback. |
| **/admin/rekap-harian** | WITA date navigation, employee summary, filters, export and empty/loading states. |

### Shared authenticated and Employee (11 route entries)

| Route | Critical checks |
|---|---|
| **/dashboard** | Admin dashboard summary, numeric metrics, action cards and navigation. |
| **/dashboard-saya** | Personal dashboard composition, identity/metrics and Employee-specific actions. |
| **/profil** | Profile fields/photo preview, focus trap/focus return, save and validation feedback. |
| **/notifikasi** | Read/unread state, pagination/empty state, notification navigation and feedback. |
| **/absensi** | Employee identity, Flatpickr/Week Strip separation, date sync, camera/GPS permissions and safe attendance states. |
| **/riwayat-absensi** | Summary metrics, filters, responsive records, detail dialog, photo preview and focus return. |
| **/koreksi-absensi/buat** | Eligible event selection, form validation, evidence context and submit feedback. |
| **/permohonan** | Combined request types, filters, reference/timestamp typography, responsive table/cards and navigation. |
| **/permohonan/buat** | Request type, date range, required fields, validation and submit feedback. |
| **/lembur** | Scheduled overtime context, request form, validation and state-specific actions. |
| **/keamanan-akun** | Email/password controls, confirmation/re-auth flow, validation and feedback. |

### Authentication (7 route entries)

| Route | Critical checks |
|---|---|
| **/login** | Auth shell, password manager/autofill, validation/session errors and submit state. |
| Fortify route name **verification.notice** | Verification status, resend action, session feedback and Auth shell. |
| Fortify route name **password.confirm** | Password confirmation, validation and Auth shell. |
| **/aktivasi-akun/{token}** | Valid/expired token states, new-password validation and submit feedback. |
| **/ajukan-reset-password** | Reset request form, neutral privacy-safe response and validation. |
| **/reset-password-disetujui/{token}** | Approved reset token states, password validation and submit feedback. |
| **/ganti-password-awal** | App shell + narrow page container, new-password validation and save feedback. |

The standalone `admin.locations.show` route is intentionally not registered: Location is managed from the Client context, and no separate detail page exists. `AdminLocationRoutesTest.php` protects this decision while retaining the existing Location create/edit and geocoding routes. The redirect route admin.locations.index, /up health endpoint, and framework fallback are not app-owned rendered page entries.

## T0 source audit — 2026-11-11

**Audited branch/head:** `feature/ui-foundation-standardization` / `5cd24be377a4679211c87a5f7082b4e5cf90b695`  
**PR:** [#41](https://github.com/leonsmith128/pt-sanmal/pull/41), Draft, base `feature/ui-redesign`.  
**Method:** GitHub source inspection and Context7 documentation review. No application runtime, browser, PHP test, Pint, PHPStan, or Vite build was executed in this audit.

### Date and time input inventory — pre-T2 baseline

The initial source audit (before the shared datepicker pilot) found **16 date-only input declarations across 10 app-owned Blade view/component files**: 15 were in active route-backed workflows across 9 files; one additional native input was in the dormant legacy recap component used by an unrouted legacy view. The table below preserves that baseline inventory, not the current post-pilot count. The Admin attendance pair is declared through `x-ui.input` (which renders `flux:input`) rather than a literal native `<input>` tag.

| Source | Count | Initial classification |
|---|---:|---|
| `pages/admin/projects/_form.blade.php` | 2 | Project start_date / end_date — semantic range; preserve both POST names and old-input restoration |
| `pages/admin/audit-logs/index.blade.php` | 2 | from / to GET filters — semantic range; preserve query keys and to >= from validation |
| `pages/employee/leave-requests/create.blade.php` | 2 | Leave start_date / end_date — semantic range; preserve required POST fields and validation |
| `components/admin/attendance-filters.blade.php` | 2 | dateFrom / dateTo — semantic range; preserve both Livewire properties, today/today default, and filter reset behavior |
| `components/admin/date-calendar-filter.blade.php` | 1 | Single selected recap date in the dormant legacy recap view; preserve separate desktop Week Strip/calendar if reactivated |
| `pages/admin/employees/create.blade.php` | 1 | Employee joined_at — single date |
| `pages/admin/employees/edit.blade.php` | 1 | Employee joined_at — single date |
| `pages/employee/leave-requests/index.blade.php` | 2 | Independent period filters; verify URL/query contract |
| `pages/employee/attendance-history/index.blade.php` | 2 | Independent period filters; verify URL/query contract |

| `pages/admin/⚡daily-attendance.blade.php` | 1 | Active Livewire recap date — single date; preserve Url query key date, WITA default, and Y-m-d validation |

The six semantic range pairs are Project dates, Audit Log filters, Leave Request creation dates, Admin attendance filters, Employee request-list filters, and Employee attendance-history filters. The three active single-date fields are Employee joined_at on create/edit and the Livewire daily-recap date. The legacy date-calendar-filter is a fourth source-level single input but is outside the active route path because its Blade caller is unrouted.

The source inventory also found **6 `datetime-local` inputs in 5 files**: Admin overtime detail (2), Employee overtime form (1), Employee attendance correction (1), Admin attendance correction modal (1), and Employee attendance view (1). These are not date-only fields and must not be migrated to date-only Flatpickr. No native `type="time"`, `type="month"`, or `type="week"` occurrences were found by the source search. This does not rule out date-like Flux fields or JavaScript-generated controls; those remain to be checked.

After the T2 pilot integration, generic date-only fields are owned by `x-ui.date-picker` (`single` and `range`) and `resources/js/components/date-picker.js`. The pilot now uses that owner for Admin Attendance (`dateFrom` / `dateTo` applied Livewire range with separate deferred draft fields and an explicit Apply button), Admin Audit Log (`from` / `to` GET range), and Employee `joined_at` on create/edit (single). These are deliberately limited pilot adopters; the remaining project, leave-request, Employee request/history, and Admin daily-recap date controls remain on their existing owners until T6–T8 adoption. The specialized `x-attendance.calendar`, Employee Week Date Strip, and recap page's desktop calendar remain separate interaction patterns.

### Post-T2 pilot source inventory update — 2026-11-11

The four pilot pages replace six original date-only input declarations with three `x-ui.date-picker` instances:
- Admin Attendance: two hidden backend endpoint values (`dateFrom`, `dateTo`) behind one visible range control.
- Admin Audit Log: two hidden GET endpoint values (`from`, `to`) behind one visible range control.
- Employee create/edit: one hidden `joined_at` value behind one visible single-date control on each page.

The pre-T2 table above remains the baseline used to plan adoption. After these pilot replacements, the source inventory leaves **9 active native date-only declarations** (Project 2, Employee Leave Request create 2, Employee request list 2, Employee attendance history 2, Admin daily recap 1) plus **1 dormant legacy declaration**. The shared picker adds its own hidden endpoint inputs; those are intentionally `type="hidden"` and are not additional visible date controls.

### Date-range binding and URL contract review — 2026-11-11

Static source inspection confirms that the six pairs are semantically related ranges rather than unrelated dates:

- **Project create/edit:** visible controls currently submit start_date and end_date; controller validation requires valid dates and end_date >= start_date. The shared range adapter must serialize back into those exact field names and retain old input on validation failure.
- **Employee leave request create:** start_date and end_date are both required; the controller validates end_date >= start_date and uses both values for overlap checks and persisted period fields. Do not change validation or overlap semantics.
- **Admin Audit Log:** GET query keys are from and to; controller validates Y-m-d and to >= from, filters created_at inclusively, and the view restores values from the request. Preserve both query keys.
- **Employee request list:** GET query keys are from and to; LeaveRequestController::validatedFilters() validates order and normalizes values. The page builds filter links from the current query and the controller pagination/export behavior depends on those values. Preserve both query keys and query-string pagination.
- **Employee attendance history:** GET query keys are from and to; controller validates Y-m-d, enforces to >= from, and can apply a current-month default when both are absent. Export and daily status aggregation consume the normalized range. Preserve the empty/default behavior.
- **Admin attendance filters:** applied Livewire properties are dateFrom and dateTo, both marked with #[Url], initialized to WITA today, and passed to AttendanceFilterData as from/to. The filter form binds to separate draft properties (filterDateFrom/filterDateTo and the other filter-prefixed fields) using deferred wire:model. One applyFilters action validates the date pair, normalizes reversed dates, copies the complete draft set into applied properties, invalidates records/findings/aggregates/export summaries, and resets both paginators. Editing controls must not trigger a request or change result data; only form submission commits the filter set and updates URL-backed dates. Reset synchronizes applied and draft values.
- **Admin daily recap single date:** the active Livewire SFC uses a single date property marked with Livewire Url(except: ''), validates Y-m-d, defaults to WITA today, and uses that date for day navigation/report state. Keep it in single mode; do not convert it to a range.
- **Employee hire date:** create/edit use one joined_at field each; keep single mode.

All date-only serialization should remain a literal Y-m-d value; do not round-trip through a UTC timestamp or JavaScript Date parsing that can shift the calendar day. This is a source-level contract inventory, not runtime verification of validation restoration, Livewire synchronization, or URL behavior.

### Theme startup and flicker trace

- Both authenticated and Auth shells include `resources/views/partials/head.blade.php`.
- That partial emits `@vite([...app.css, app.js])` followed by `@fluxAppearance` inside `<head>`.
- Flux's current appearance implementation reads `localStorage['flux.appearance']` (default `system`) and applies the root appearance; the app toggles via `$flux.appearance`.
- Tailwind uses a class-based `.dark` selector. App CSS defines light tokens on `:root` and dark overrides on `.dark`.
- CSS contains targeted color transitions for controls/links and existing Flatpickr reduced-motion handling; no global transition suppression was found in the inspected base rules.
- **No proven root cause yet:** the bootstrap placement is a timing risk worth reproducing, but static inspection cannot distinguish first-paint FOUC from intentional transition animation or Livewire/Alpine reinitialization. Browser evidence is required before changing the startup sequence.

### Initial semantic-color drift

The central stylesheet defines a substantial semantic token set, but the source search still finds residual legacy utilities in active views/components, including `text-red-*`, `bg-red-*`, `text-blue-*`, and `bg-blue-*` in attendance camera, Employee overtime/leave/attendance/history, and Admin leave/overtime/attendance-correction surfaces. These usages need contextual classification (error, warning, destructive action, informational link, selected state) before replacement. The CSS also contains several direct hex values in button/badge variants and a second Employee dialect surface override; these are not automatically defects, but need to be checked for token ownership and duplication.

### Flux and JavaScript-generated date control scan — 2026-11-11

- `composer.json` declares `livewire/flux: ^2.13.1`. The app-owned `x-ui.input` wrapper delegates to `flux:input` and forwards its `type` prop. The Admin attendance range currently uses this wrapper with `type="date"`; other active date declarations are native inputs.
- The source search found no `flux:date-picker` usage. Current Flux documentation distinguishes the Date picker as a Flux Pro component; the generic Flux input remains the current installed owner path. The app already imports Flatpickr in `resources/js/app.js` and registers a specialized `attendanceDatePicker` Alpine component. The shared single/range control should therefore extend the app-owned Flatpickr integration rather than introduce Flux Pro or a second date library.
- The eight current files under `resources/js` were inspected. No JavaScript code creates date/time/month/week input elements or initializes another datepicker. Date handling in `attendance-date-picker.js` is limited to parsing/formatting date-only strings and syncing the Employee calendar/Week Strip.
- This closes the inspected Flux/JavaScript source gap for current tracked files; runtime DOM inspection and a broader scan for dynamically injected third-party controls remain part of local QA.

### Extended semantic color scan — 2026-11-11

This is a targeted source scan of the central stylesheet, shared UI/attendance components, and affected Admin/Employee workflow views; it is not yet an exhaustive scan of every active page and Auth view.

**Confirmed drift requiring semantic review:**

- `resources/css/app.css` defines semantic `--color-sanmal-danger`, `--color-sanmal-success`, warning/info tokens, and text-role tokens, but `.sanmal-button-danger` still hardcodes red hex values across default/hover/active and dark variants. These should be mapped to danger surface/foreground/hover tokens, not simply replaced with one generic color.
- `.sanmal-badge-success/warning/danger/info/neutral` define light and dark surface/foreground colors with raw hex values even though semantic foreground tokens exist. Their surface tokens/variants should be centralized before adoption.
- `.dialect-employee` overrides `--sanmal-surface-page` and `--sanmal-border` with a second pair of raw hex values; the dark dialect then overrides them again. Confirm whether this Employee light palette is an intentional brand/dialect distinction or redundant token duplication.
- The compatibility rules only normalize `.text-blue-700` and `.focus-visible:outline-blue-600` in both dialects. They do not cover the remaining blue link/hover classes found in Employee attendance (e.g. `text-blue-600`, `hover:bg-blue-50`, `hover:text-blue-700`) or every direct feedback utility.
- Status filter dots in Admin Leave, Overtime, and Attendance Correction lists use `amber-500`, `emerald-500`, and `red-500`; their selected state becomes white. These should map to shared status roles and be checked against selected-state contrast in both themes.
- Additional repository search found direct green success-message utilities in the shared Auth session-status component and the account-security verification feedback. These are semantically success states but should consume the same theme-aware success text token used by the rest of the app.
- Admin Client detail already consumes semantic `text-sanmal-warning-text` / `text-sanmal-success-text` and badge color props for coordinate readiness and Project/Location status. Dashboard summary uses semantic warning/danger tokens and badge color props. Preserve these as positive adoption examples; avoid migrating already-semantic implementations backwards.
- Admin Overtime detail uses `amber-50/300/900` and `emerald-50` surfaces; Employee attendance history uses an `amber-50/800` notice. These light-only surfaces need explicit dark counterparts or semantic callout tokens.
- Attendance camera surfaces intentionally use dark neutral backgrounds and white text for media contrast. Their error/success text classes (`red` / `green`) are semantic feedback candidates and should be checked against both themes rather than normalized as generic neutrals.
- Destructive cancellation actions in Employee Leave/Overtime use red text and hover surfaces; retain destructive meaning while migrating to shared danger action tokens.

**Scope caution:** direct color utilities are not automatically defects. Preserve intentional media contrast, status/data visualization, brand colors, and semantic feedback. No color code has been changed in this audit.

### Regression triage

Historical owner-provided QA recorded:
- JS tests and asset build passed at that earlier checkpoint.
- Numeric typography adoption failed on the dashboard stat card.
- Admin attendance/daily attendance feature tests had failures around findings queue, URL filter state, and activity timeline.
- Pint reported a formatting issue in `UiLayoutComponentsTest.php`.
- PHPStan worker exit 255 was associated with the turbo extension and is not evidence of an application type error.
- Playwright checks were blocked by missing local credentials/environment.

These are historical baseline notes only. They were not rerun on this audit head and must not be reported as current pass/fail evidence.

### Route and page-tree reconciliation — local runtime evidence supplied 2026-11-11

**Local command:** `php artisan route:list`  
**Result:** Laravel reported **125 registered routes**. This is runtime route-registration evidence from the owner's local environment; the local commit SHA and environment branch were not included.

Confirmed by the route list:
- Fortify-generated routes are present, including `verification.notice` (`GET /email/verify`), `verification.verify` (`GET /email/verify/{id}/{hash}`), `verification.send`, `password.confirm`, `password.confirm.store`, and `user.confirmed-password-status`.
- The Project resource route is registered as `GET|HEAD /admin/projects/{project}`, name `admin.projects.show`, action `AdminProjectController@show`.
- `admin.locations.index` is registered. Its presence does not itself add a rendered page if its controller action redirects to Client management.
- The 125 total includes application routes plus framework/vendor assets, Livewire endpoints, Flux assets, storage, health, and fallback/redirect endpoints. It must not be equated with the number of app-owned rendered UI pages.

**Important distinction — Project show remains unresolved:** the route list proves that Laravel registered the route with the action string `AdminProjectController@show`; it does **not** prove that the controller method exists or that dispatch succeeds. The audited branch source for `AdminProjectController` still has no public `show()` method and the page tree has no Project detail view. Therefore the original concern is narrowed, not closed: the route is registered but its action/view contract remains unverified and inconsistent with the controller source. Do not remove the route or invent a detail page during T0. Resolve the intended product contract, then add a focused request/feature test that dispatches `GET /admin/projects/{project}` and asserts the intended response (or explicitly tests the intended redirect/404 if that is the product decision).

The route list supplies the previously missing local evidence for generated Fortify routes. This closes the **route-registration** part of Fortify reconciliation, but does not prove each route's middleware, authorization, view rendering, or successful dispatch. Use `php artisan route:list -v` only if middleware detail is needed; use feature tests for dispatch and response behavior.

The existing matrix count remains **40 app-owned rendered page entries** as currently inventoried; route-only endpoints, redirects, exports, actions, framework/vendor endpoints, and the unresolved Project show registration are not automatically new rendered pages. Reconcile the Project show contract before treating the matrix as complete. The existing Admin Location index redirect remains a non-page route entry.

**T0 route audit status:** Fortify route registration is locally confirmed. Project show is still unresolved at dispatch/controller level. The 125-route total is not a replacement for the 40-page adoption matrix.

### Remaining T0 work

- Fortify-generated route registration is confirmed by local `php artisan route:list`. The unsupported `admin.projects.show` route is now excluded by owner decision and protected by `AdminProjectTest`; owner-reported focused test + Pint GREEN closes this route anomaly. The 40-page matrix remains a rendered-page inventory, not a count of all 125 registered endpoints.
- Obtain owner-run tests for the range adapter paired values, validation restoration, Livewire updates, query preservation, and timezone behavior. Current Flux and tracked JavaScript date-control paths have been inspected; runtime DOM verification remains open.
- Reproduce theme flicker in a real browser and identify whether it is initial paint, transitions, or component lifecycle.
- Finish the exhaustive color/token scan across remaining active Admin/Employee/Auth views and shared components; targeted findings from the central stylesheet, shared attendance/UI components, and affected workflow views are recorded above.
- Obtain fresh owner-run focused tests/build/browser evidence and record exact outputs.

## Evidence ledger

| Date | Commit SHA | Command / browser | Result | Notes |
|---|---|---|---|---|
| 2026-11-11 | typography implementation branch | Owner-reported `php artisan test tests/Feature/UiTypographyContractTest.php` | PASS (owner-confirmed) | Raw PHP output not included in chat. |
| 2026-11-11 | typography implementation branch | `npm run build` | PASS (output supplied) | Vite Plus built CSS/JS, manifest, Plus Jakarta Sans, IBM Plex Sans, and IBM Plex Mono assets. |
| 2026-11-11 | local environment; SHA not supplied | `php artisan test tests/Feature/UiLayoutComponentsTest.php` | PASS (9 tests, 36 assertions) | Owner supplied raw output. |
| 2026-11-11 | local environment; SHA not supplied | `php artisan test tests/Feature/UiPhotoPreviewComponentTest.php` | PASS (2 tests, 18 assertions) | Owner supplied raw output. |
| 2026-11-11 | local environment; SHA not supplied | `php artisan test tests/Feature/UiNumericTypographyAdoptionTest.php` | FAIL (1 test, 2 assertions) | Missing `sanmal-numeric` contract in `resources/views/components/dashboard/stat-card.blade.php`. |
| 2026-11-11 | local environment; SHA not supplied | Admin attendance + daily recap + calendar + Employee shell + Auth test command (six test files) | FAIL (10 failed, 56 passed, 299 assertions) | Six failures in `AdminAttendancePageTest`, four in `AdminDailyAttendanceLivewireTest`; calendar, Employee shell, and Auth tests passed. Failures are not yet diagnosed. |
| Pending | — | `npm run test:js` | NOT RUN | Await owner execution. |
| Pending | — | `npx playwright test e2e/attendance-date-picker.spec.js` | NOT RUN | Browser evidence must be supplied by owner. |
| 2026-11-12 | `cd5b920` + e2e/playwright commits | `npm run ui:baseline` (ADMIN_*/EMPLOYEE_* env, local server) | PASS (3 passed, 5.1m) | Extended spec: 29 admin routes (incl. create + resolved detail/edit), 10 employee routes, 2 auth routes at 360/768/1280; artifacts in `e2e/baseline-shots/`. |
| 2026-11-12 | `cd5b920` | Browser QA: 404 (auth + public), 403, 200 % zoom (absensi, approval), reduced-motion emulation | PASS | Fallback error pages accepted per owner decision §10.5; no horizontal overflow at 640 px; transitions collapse to 1e-05s under reduced motion. |

### Local QA triage — owner output supplied 2026-11-11

The owner supplied these focused results from the local environment:

- `UiLayoutComponentsTest.php`: **9 passed, 36 assertions**.
- `UiPhotoPreviewComponentTest.php`: **2 passed, 18 assertions**.
- `UiNumericTypographyAdoptionTest.php`: **1 failed, 2 assertions**. The test expects `sanmal-numeric` in `resources/views/components/dashboard/stat-card.blade.php`; the current component does not satisfy that source contract.
- Combined page-family command: **56 passed, 10 failed, 299 assertions**.
  - `AdminAttendancePageTest`: 6 failures. Five concern expected findings-queue markup/data attributes (`data-finding-id`, `attendance-finding-cards`, `data-active-findings`); one expects the compact row class `px-2 py-3 sm:py-2`.
  - `AdminDailyAttendanceLivewireTest`: 4 failures. Two expect URL-restored filter content/pagination state; two expect activity timeline disclosure/empty-state markup.
  - `AdminDailyAttendanceCalendarTest.php`, `EmployeeShellTest.php`, `AuthLayoutTest.php`, and `AuthSharedDialectTest.php` passed in the same command.
- Across the three invocations, this is **67 passed and 11 failed** (10 failures in the combined command plus the separate numeric typography failure). Do not conflate the grouped-command summary with the separate numeric test.

**Triage status:** the numeric typography failure has a concrete, narrow source-level expectation and can be handled as a T0 regression. The ten Livewire/attendance failures identify mismatches between expected output/state and rendered output, but the supplied logs alone do not establish whether implementation behavior regressed, tests became stale, or fixtures/setup changed. Keep them open; inspect the exact tests, SFCs, fixtures, and tested commit before changing production code. No JS tests, asset build, Pint, PHPStan, full suite, or browser run was included in this upload.
### Deep source audit — Livewire attendance failures (2026-11-11)

Scope: read-only comparison of the currently committed tests, Livewire SFCs, query/read-model services, and current Livewire 4 documentation. No production/test code was changed and no test command could be executed through the GitHub source connector. This audit uses branch head `d08dfd62262f00404904582a8765263341c26195`; the owner's local test SHA remains unknown.

#### A. `AdminDailyAttendanceLivewireTest` — four failures have a strong fixture-date explanation

The current `DailyAttendanceReportQueryService::build()` always calls `EmployeeActivePeriodService::activeEmployeeIdsForDate()` before building rows. The active-period service defines the first active period as beginning on the user's `created_at` calendar date (in `Asia/Makassar`) and excludes a report date earlier than that creation date. This is intentional historical-roster behavior.

Four failing tests use a fixed report date of **2026-11-10** while creating their employee fixtures with `User::factory()` at the test's current clock, without freezing or backdating `created_at`:

- `restores the selected date and combined filters from URL query parameters` — lines 44–47, report date at lines 74–80.
- `resets Livewire pagination when a URL-bound filter changes` — lines 89–105; 51 employees are created at current time, then the report date is set to 2026-11-10.
- `renders the batched employee activity timeline in desktop and mobile disclosures` — lines 198–235; employee is created at current time, while URL date is fixed to 2026-11-10.
- `renders a clear empty state inside each employee activity disclosure` — lines 244–251; employee is created at current time, while URL date is fixed to 2026-11-10.

Given the current date of 2026-11-11, those fixtures are created one calendar day after the selected report date. The historical roster service therefore excludes them, which explains why the URL/search result, page-two result, timeline disclosure, and per-employee empty state are absent. This is a **test fixture clock/data problem**, not evidence that the production URL binding, pagination reset, or disclosure markup is missing.

Recommended test-only correction (not applied): freeze the Laravel/Carbon test clock to a consistent date before creating the employee fixtures, or explicitly set the fixture user's `created_at` to 2026-11-10 (with `is_active=true`) so the user is historically active on the selected report date. Keep the report date and assertions unchanged. Ensure the test clock reset runs after each test. Re-run the four tests before changing production code.

Source references: `app/Services/EmployeeActivePeriodService.php` (creation date initializes `activeFrom`; report dates before it are not active), `app/Services/DailyAttendanceReportQueryService.php` (historical roster is applied before status/activity read models), and `tests/Feature/AdminDailyAttendanceLivewireTest.php` (the four fixture/date combinations above).

#### B. `AdminDailyAttendanceLivewireTest` — implementation contracts checked

- URL state is declared with `#[Url]` for `date`, `status`, and `activity`, and `#[Url(as: 'q')]` for `search`; the tests use `withQueryParams()` with matching keys. Livewire 4.4.8 documentation confirms that `withQueryParams()` simulates URL parameters and `#[Url]` initializes component properties from the query string. The repository declares Livewire `^4.1`; verify against the installed lockfile version when executing locally.
- The `updated(string $property)` hook handles the four filter properties, calls `resetPage()`, validates the changed property, and invalidates the computed `report`. No source-level omission was found for the pagination-reset contract.
- Desktop and mobile disclosure markup, `aria-controls`, Alpine expanded state, the timeline heading, and the per-employee empty-state copy are present in the SFC. The timeline read model includes date-scoped leave requests and converts timestamps to `Asia/Makassar`; the test's `2026-11-10 01:15 UTC` timestamp should render as `09:15 WITA`.
- These source checks do not substitute for a successful rendered-output test. The fixture-date explanation above accounts for the four reported failures more directly than a missing implementation does.

#### C. `AdminAttendancePageTest` — five findings-queue failures remain unproven; one spacing assertion is a definite source mismatch

- The current SFC contains the expected `data-finding-id`, `data-active-findings`, `data-attendance-findings-section`, `.attendance-finding-cards`, and grid classes. The findings queue is rendered when the query succeeds and `activeCount > 0`.
- `findingsWorkspace()` wraps both the count and paginator queries in a broad `catch (Throwable)`. On any query failure it reports the exception, returns `failed=true`, and the Blade view intentionally renders `data-active-findings="unknown"` plus a retry message instead of the findings section/cards. This fallback can explain a cluster of missing finding attributes even though the normal markup exists, but the underlying exception is not present in the supplied summary. Inspect the Laravel test log / reported exception for the exact cause; do not remove the fallback or weaken assertions.
- The default-date test freezes `CarbonImmutable` and creates findings for the matching WITA date. Other findings tests use `CarbonImmutable::now('Asia/Makassar')` for their finding dates. Static inspection does not reveal a consistent date-scope mismatch for these five failures; the exact assertion output and exception log are required to distinguish query fallback, fixture drift, or a local checkout mismatch.
- One failure is confirmed as a test/source class mismatch: `keeps attendance activity headings readable and table rows compact` expects `px-2 py-3 sm:py-2`, while the current SFC emits `px-3 py-3 sm:py-2` on the activity table cells. This is a stale exact-class assertion or a real spacing regression depending on the intended approved visual contract. No change is made until the desired density is confirmed; the assertion must not be broadened blindly.

#### D. Triage decision

| Failure group | Audit conclusion | Next evidence/action |
|---|---|---|
| Daily recap URL restore + pagination | Strongly explained by fixtures created on 2026-11-11 but queried for 2026-11-10 under historical active-period rules | Correct fixture clock/date only, then rerun the four tests |
| Daily recap timeline + empty state | Same historical fixture-date issue explains employee rows not being present | Correct fixture clock/date only, then rerun the two rendering tests |
| Attendance findings queue (five failures) | Normal markup exists; broad query catch can suppress it if the findings query throws. Root exception not available in supplied output | Inspect reported exception in Laravel test log and verify the tested local SHA |
| Attendance compact row class (one failure) | Confirmed `px-2` expected vs `px-3` actual | Decide intended density from approved UI baseline; update test or class deliberately |

**No implementation changes are justified by this audit alone.** The four daily-recap failures have a concrete likely fixture cause. The findings-query failures need the exact exception, and the compact-row discrepancy needs a visual-contract decision. Do not mark the ten failures resolved until the owner reruns the corrected tests and supplies output tied to a commit SHA.

### Browser console triage — Alpine attendance expressions (owner log, 2026-11-10)

The owner supplied browser-log output from two pages:

- `/absensi`: Alpine reports `Unexpected token '!=='` while evaluating the weekly date button class expression.
- `/admin/rekap-harian`: Alpine reports `Invalid or unexpected token` for the employee activity disclosure's dynamic `aria-label`.

Source inspection on `feature/ui-foundation-standardization` confirmed the defects:

1. `resources/views/components/attendance/calendar.blade.php` contained an invalid Alpine object entry (`day.today && !== ...`) in the Flatpickr prototype week strip. The same shared component also had malformed server-rendered class fragments for the Livewire week strip and monthly calendar; PHP array expressions had been appended as literal text instead of Blade conditionals.
2. `resources/views/pages/admin/⚡daily-attendance.blade.php` embedded Blade `@js(...)` directives inside an Alpine ternary expression for both desktop and mobile disclosure labels. This produced a JavaScript expression that Alpine could not parse.

**Changes committed on the existing branch (no new branch/worktree):**

- `9d345fcefa332b76e52874ee3477631961c6edac` — add source-contract regression tests in `UiFoundationBladeSyntaxTest`.
- `8063d261718044f26787845da51f0019c4d46ed0` — repair all three attendance calendar class bindings using valid Alpine object syntax and Blade conditional class expressions.
- `0df0ad235b80a6d05945a69ccc65480dfb1fd1db` — move translated disclosure labels into Alpine `x-data` using `@js`, then bind `aria-label` to `labels.close` / `labels.open`.

The test additions cover the malformed calendar tokens and the unsafe disclosure interpolation. Static re-fetch of the branch confirms the malformed fragments are absent and the expected expressions are present.

**Verification limitation:** no local PHP/Pest/browser runtime is available through the GitHub source connection. CI for head `0df0ad235b80a6d05945a69ccc65480dfb1fd1db` was observed in progress (workflow run `42903460247`); no passing result is claimed yet. Owner should rerun the focused test and reload both routes with DevTools Console open after CI completes. Also verify the Monthly Calendar Picker and Week Strip in both employee and admin contexts because they share the corrected Blade component.


### CI follow-up — Alpine fix verification attempt

Workflow run [#2492](https://github.com/leonsmith128/pt-sanmal/actions/runs/42903460247) ran against code-fix commit `0df0ad235b80a6d05945a69ccc65480dfb1fd1db` and **failed**. This is not a clean verification of the final branch head because the workflow ran before two subsequent test/style corrections.

Observed results:

- JavaScript component tests: **40 passed**.
- Targeted PHPStan checks for the daily attendance services/controller/read model: **all passed**.
- Historical employee active-period tests: **12 passed**.
- Daily attendance report query tests: **8 passed**.
- Daily attendance activity read-model tests: **2 passed**.
- Focused attendance review + Admin Attendance page tests: **50 passed, 1 failed**. The only failure is the already-known compact activity-row spacing assertion at `tests/Feature/AdminAttendancePageTest.php:924`: expected `px-2 py-3 sm:py-2`, actual markup uses `px-3 py-3 sm:py-2`. Findings-queue behavior tests passed in this run.
- Attendance finding lifecycle tests: **4 passed**.
- Pint failed because the new regression test had a PHP parse error at line 49 and `UiLayoutComponentsTest.php` had extra blank lines.
- Full MariaDB and SQLite suites could not complete because the regression test parse error prevented test discovery/execution.

Follow-up corrections on the same branch:

- `d80a1469c7e6c285df14552520dc24ead0711732` — rewrote Blade-source assertions using PHP nowdoc / non-interpolated fragments; a standalone PHP syntax check of the added test snippet reports no syntax errors.
- `a1aeb59a624c4d98177007d508047c1db1a3a7eb` — removed the extra blank lines flagged by Pint.

**Current verification status:** the failed workflow belongs to the earlier SHA `0df0ad2`; the latest branch head is `a1aeb59`, and GitHub has not supplied a new workflow/status result for that head. Do not treat run #2492 as a pass or as a definitive result for the latest test source. The compact-row spacing contract remains open pending the intended density decision and a rerun. Browser-console confirmation for `/absensi` and `/admin/rekap-harian` also remains open.


### Latest owner-reported verification — 2026-11-11

The owner subsequently confirmed that the following checks passed after the Alpine expression corrections:

- `php artisan test tests/Feature/UiFoundationBladeSyntaxTest.php` — PASS (owner-reported; raw output and tested SHA not supplied).
- `vendor/bin/pint --test tests/Feature/UiFoundationBladeSyntaxTest.php tests/Feature/UiLayoutComponentsTest.php` — PASS (owner-reported; raw output and tested SHA not supplied).
- `npm run test:js` — PASS (owner-reported; raw output and tested SHA not supplied).
- Browser QA on `/absensi` and `/admin/rekap-harian` — PASS (owner-reported): calendar and desktop/mobile disclosure interactions checked; no Alpine SyntaxError observed in the browser console.

This is newer owner-supplied evidence and supersedes the earlier statement that these specific focused checks and browser-console confirmations were still pending. It does not supersede the historical failed workflow run `42903460247`, which ran on the earlier `0df0ad2` commit. The tested local SHA was not supplied, so these results cannot be attributed to current GitHub head `b136b127a9be88dc2f605a2b70a73cb86b93586a` or described as a passing CI run. Asset build, full PHP suite, full Pint, PHPStan, date-range runtime contracts, theme-flicker reproduction, and exhaustive color inventory remain separate open checks.

| 2026-11-11 | local environment; SHA not supplied | `php artisan test tests/Feature/UiFoundationBladeSyntaxTest.php` | PASS (owner-reported) | Focused Blade compilation and Alpine source-contract regression checks. |
| 2026-11-11 | local environment; SHA not supplied | `vendor/bin/pint --test tests/Feature/UiFoundationBladeSyntaxTest.php tests/Feature/UiLayoutComponentsTest.php` | PASS (owner-reported) | Focused formatting verification. |
| 2026-11-11 | local environment; SHA not supplied | `npm run test:js` | PASS (owner-reported) | JavaScript test suite. |
| 2026-11-11 | local browser; SHA not supplied | `/absensi`, `/admin/rekap-harian` | PASS (owner-reported) | Calendar and desktop/mobile disclosure checks; no Alpine SyntaxError in console. |


### Project resource route reconciliation — 2026-11-11

- The current resource declaration registers the conventional `admin.projects.show` endpoint because it uses `Route::resource('projects', AdminProjectController::class)->except(['destroy'])`.
- `AdminProjectController` implements `index`, `create`, `store`, `edit`, and `update`; it has no `show` action. No project show Blade view exists in the active page tree.
- Repository code search found project route usage for `index`, `create`, `store`, `edit`, and `update`; no `admin.projects.show` caller was found. The index page exposes project details through an inline `<details>` disclosure, so a separate show route is not currently part of the observed workflow.
- Owner decision: do not create a new detail page; exclude `show` from the resource declaration, matching the existing explicit exclusion of unused resource actions elsewhere (for example Location excludes `show`).
- Regression test added first in `tests/Feature/AdminProjectTest.php`: `does not register an unused project show route`. The expected RED was observed locally (1 failed / 7 passed / 44 assertions; failure was `Route::has('admin.projects.show')` remaining true). Production route exclusion was then committed in `routes/web.php` using `except(['destroy', 'show'])`. Owner has now confirmed the focused test and Pint command both pass (GREEN); raw output and tested local SHA were not supplied, so this is owner-reported local verification, not CI evidence.

### System/error page tree reconciliation — 2026-11-11

- The current tracked `resources/views/pages/**` tree contains the Admin, Employee, shared authenticated, and Auth page families recorded in the adoption matrix.
- No app-owned `resources/views/errors/**` directory or custom 403/404/500 Blade error view was found in the tracked tree. This means the repository currently has no discovered custom error-page UI to add to the 40-page application-owned matrix; framework/default error rendering remains environment-dependent and needs local HTTP smoke verification for 403, 404, and 500 behavior.
- Fortify custom view callbacks are explicitly configured in `FortifyServiceProvider` for login, email verification, password confirmation, reset password, and password-reset-link request. Additional Auth pages (activation, first password change, approved reset, request password reset) are application-owned views and remain covered by route/controller reconciliation.



### Owner-reported verification follow-up — 2026-11-11 (additional run)

The owner supplied fresh output for these commands:

- `php artisan test tests/Feature/UiFoundationBladeSyntaxTest.php` — PASS, 3 tests / 9 assertions.
- `vendor/bin/pint --test tests/Feature/UiFoundationBladeSyntaxTest.php tests/Feature/UiLayoutComponentsTest.php` — PASS, 2 files.
- `npm run test:js` — PASS, 40 tests / 0 failures.

The JavaScript output includes coverage for Flatpickr single-date behavior, initialization idempotence, date-only parsing and week arithmetic, Livewire synchronization, month indicator race handling, accessibility/focus behavior, WITA server date handling, Google Maps coordinate parsing, and temporary-password reveal/copy behavior.

These are owner-provided terminal logs, not independently executed in this session. The local tested SHA is not included. They do not verify `tests/Feature/AdminProjectTest.php`, the proposed `admin.projects.show` route change, a production asset build, full PHP suite, full Pint, or browser QA in this run. Keep those statuses separate.


### Project show route — RED observed and minimal route change committed — 2026-11-11

- Owner ran `php -l tests/Feature/AdminProjectTest.php`: PASS (no syntax errors).
- Owner ran `php artisan test tests/Feature/AdminProjectTest.php`: expected RED observed. The new assertion `Route::has('admin.projects.show')` returned true, so the test failed with “Failed asserting that true is false”; the other 7 tests passed (44 assertions reported overall).
- Owner ran `vendor/bin/pint --test tests/Feature/AdminProjectTest.php`: PASS (1 file).
- This is a valid TDD RED: the test executed and failed for the intended reason, not a parse/setup error.
- Minimal production change committed in `routes/web.php`: project resource now excludes both `destroy` and `show`, matching the owner-approved workflow and existing Location route convention. Commit: `11ce1fe3450c3056df3c6ef3677fd588a02b7282`.
- GREEN is **not yet verified**. Owner must rerun `php artisan test tests/Feature/AdminProjectTest.php` and `vendor/bin/pint --test routes/web.php tests/Feature/AdminProjectTest.php` against the updated branch. Do not mark this route task complete until the focused test passes.


### Project route focused verification — owner confirmation 2026-11-11

The owner confirmed both commands passed after the route exclusion commit:

- `php artisan test tests/Feature/AdminProjectTest.php` — PASS (GREEN; owner-reported; raw output and tested SHA not supplied).
- `vendor/bin/pint --test routes/web.php tests/Feature/AdminProjectTest.php` — PASS (owner-reported; raw output and tested SHA not supplied).

The test had previously produced the expected RED against the registered resource route. The production declaration now excludes both `destroy` and `show`. This closes the Project show route-registration anomaly for T0. It does not constitute full Project workflow/browser QA.

| 2026-11-11 | local environment; SHA not supplied | `php artisan test tests/Feature/AdminProjectTest.php` | PASS (owner-reported) | Project resource route regression test; GREEN after excluding show. |
| 2026-11-11 | local environment; SHA not supplied | `vendor/bin/pint --test routes/web.php tests/Feature/AdminProjectTest.php` | PASS (owner-reported) | Formatting verification for route and regression test. |


## T4 semantic color/token reconciliation

Source audit: `docs/ui/SEMANTIC-COLOR-AUDIT.md`.

Source implementation now:
- Exposes theme-aware feedback surfaces, focus, link/link-hover, and brand-blue foreground as Tailwind v4 semantic aliases in `resources/css/app.css`.
- Migrates the audited shared components and Admin/Employee views away from page-local red/amber/green/blue/zinc text, border, outline, and feedback-surface utilities.
- Keeps the attendance camera's dark media/control chrome and photo-preview scrim as explicit overlay exceptions; keeps neutral RGB only in elevation/pressed-state shadows.
- Preserves the existing brand palette, semantic feedback values, domain status identity, visible labels, and all business behavior.
- Adds `tests/Feature/UiSemanticColorUtilityTest.php` as a static/token-drift regression guard.

Owner-run verification (not yet executed in this environment):

```bash
php artisan test tests/Feature/UiSemanticColorUtilityTest.php tests/Feature/UiSemanticButtonColorTokenTest.php tests/Feature/UiBadgeComponentTest.php tests/Feature/AttendanceCalendarIndicatorTest.php tests/Unit/DomainStatusPresentationTest.php
vendor/bin/pint --test tests/Feature/UiSemanticColorUtilityTest.php resources/views/components/auth-session-status.blade.php resources/views/components/dashboard/stat-card.blade.php resources/views/components/ui/metadata-item.blade.php resources/views/components/ui/photo-preview.blade.php resources/views/components/attendance/camera.blade.php resources/views/layouts/app.blade.php resources/views/layouts/app/sidebar.blade.php resources/views/pages/admin/attendance-corrections/index.blade.php resources/views/pages/admin/leave-requests/index.blade.php resources/views/pages/admin/overtime-requests/index.blade.php resources/views/pages/admin/overtime-requests/show.blade.php resources/views/pages/employee/attendance-history/index.blade.php resources/views/pages/employee/leave-requests/index.blade.php resources/views/pages/employee/overtime-requests/index.blade.php resources/views/pages/employee/⚡attendance.blade.php resources/views/pages/settings/⚡security.blade.php resources/views/pages/auth/forgot-password.blade.php
npm run test:js
npm run build
```

The JS suite includes `tests/js/attendance-photo.test.js`, which guards the attendance watermark's use of the canonical brand-yellow CSS token.

Manual visual QA: check Light/Dark at 360px, 768px, and 1280px for active filters, status markers/badges, warning/success surfaces, links and focus rings, camera permission/error/loading overlays, and photo preview. Confirm semantic status remains legible without relying on color alone. Record tested SHA and actual output; do not mark T4 accepted before these checks.
## T5 shared component verification

The following source changes and contract tests were added during T5.5–T5.7. Run these commands from the repository root after pulling the latest `feature/ui-foundation-standardization`:

```bash
php artisan test \
  tests/Feature/UiButtonComponentTest.php \
  tests/Feature/UiFormControlsTest.php \
  tests/Feature/UiSelectComponentTest.php \
  tests/Feature/UiTextareaComponentTest.php \
  tests/Feature/UiCheckboxComponentTest.php \
  tests/Feature/UiBadgeComponentTest.php \
  tests/Feature/UiCardComponentTest.php \
  tests/Feature/UiFeedbackComponentsTest.php \
  tests/Feature/UiLayoutComponentsTest.php \
  tests/Feature/UiModalComponentTest.php \
  tests/Feature/UiPhotoPreviewComponentTest.php \
  tests/Feature/NotificationDropdownTest.php \
  tests/Feature/ReportUiComponentsTest.php

npm run test:js

vendor/bin/pint --test \
  tests/Feature/UiCardComponentTest.php \
  tests/Feature/UiFeedbackComponentsTest.php \
  tests/Feature/UiLayoutComponentsTest.php \
  tests/Feature/UiPhotoPreviewComponentTest.php

npm run build
```

The new T5 coverage includes:
- Flash Message: session success, multiple validation errors, and no-feedback state.
- Page Header: semantic level-one heading.
- Card: non-linked cards remain non-interactive surfaces; linked cards remain anchors.
- Photo Preview: explicit reduced-motion transition behavior.
- Submit Guard: `pageshow` restores submitting state and Alpine `destroy()` removes the global listener safely.

Manual browser acceptance remains required:
1. In Light and Dark, inspect Badge tones, linked/non-linked Cards, Page Header actions, Empty State (including table-row mode), and success/error Flash Message.
2. Keyboard through Modal, Filter Panel, Notification Dropdown, and Photo Preview. Confirm Escape/outside dismissal follows each component's contract and focus returns to the invoking control when the overlay closes.
3. Confirm notification popover remains non-modal; do not trap focus or alter notification read authorization.
4. Open/close Photo Preview with reduced motion enabled; confirm no animated opacity transition remains.
5. Verify Checkbox keyboard operation and focus/contrast in both themes (the outstanding T5.4 browser gate).
6. Inspect responsive behavior at 360px, 768px, and 1280px, including the Admin daily recap responsive export controls. Confirm mobile/desktop export dialogs have distinct IDs and each opens the correct option scope.

Record command output, browser/version, viewport, theme, and tested commit SHA. These instructions are not evidence that any command or browser check has passed.


### T5 consolidated verification checkpoint — first run

Owner-run results before the test-contract corrections:
- PHP Feature: **80 passed, 3 failed** (346 assertions).
- JavaScript: **68 passed, 0 failed**.
- Pint: **4 selected files passed**.
- Vite production build: **passed**.

Failure classification:
- `UiFeedbackComponentsTest` (2 failures): standalone Blade rendering did not pass through Laravel's `ShareErrorsFromSession` middleware, so the global `$errors` variable was not present. Laravel's view-test contract supports explicitly hydrating the shared bag with `withViewErrors([])`. Tests corrected in commit `2818a79`; no production component change.
- `UiLayoutComponentsTest` (1 failure): assertion expected a Tailwind `focus-visible:ring-[var(--sanmal-focus)]` class. Actual source contract is the `sanmal-button-ghost` class emitted by `x-ui.button` plus the global CSS selector `.sanmal-button-ghost:focus-visible` using `outline: 2px solid var(--sanmal-focus)`. Assertion corrected in commit `f6fe6cc`; no production component/CSS change.

**Current state:** both test-only corrections are committed to `feature/ui-foundation-standardization`. The consolidated command must be rerun against the latest branch before T5 can be considered automated-test green. Browser acceptance remains outstanding, especially Checkbox keyboard/focus/contrast in Light and Dark.

## T6 responsive Admin filter panel — implementation handoff (2026-11-12)

**Source checkpoint:** `feature/ui-foundation-standardization` at `22c8334df8060a2fe39d6d5a4b47d787566b07d9`.

The adaptive Admin filter owner and the planned Admin form consumers have been updated in source. Focused Pest assertions were added for the component, Kehadiran, Rekap Harian, Audit Log, Client, Project, Pegawai, and inline quick-status groups. The generic `x-ui.filter-panel` / `x-ui.modal` owners remain unchanged. Correction, leave, and overtime status navigation remains inline and non-collapsible.

**Verification status at this checkpoint:**

| Check | Status | Evidence |
|---|---|---|
| GitHub source/documentation commits | Committed | Branch content fetched again after updates; see PR #41 commit history. |
| PHP/Blade syntax | Not run | This ChatGPT session has no repository checkout or PHP/Laravel runtime. |
| Focused Pest tests | Authored, not run | No GitHub Actions run or commit status was returned for the checkpoint. TDD RED/GREEN was not observed; no runtime is available in this session. |
| Pint | Not run | No PHP runtime/vendor installation available in this session. |
| PHPStan | Not run | No PHP runtime/vendor installation available in this session. |
| Production asset build | Not run | No Node project checkout/runtime available in this session. |
| Browser / responsive / keyboard QA | Pending owner localhost review | Must be checked in Light and Dark at all listed widths; source assertions are not browser evidence. |

**Focused test command for the owner to run locally:**

```bash
php artisan test \
  tests/Feature/ReportUiComponentsTest.php \
  tests/Feature/UiModalComponentTest.php \
  tests/Feature/AdminAttendancePageTest.php \
  tests/Feature/AdminDailyAttendanceLivewireTest.php \
  tests/Feature/AdminAuditLogPageTest.php \
  tests/Feature/AdminClientLocationTest.php \
  tests/Feature/AdminProjectTest.php \
  tests/Feature/AdminEmployeePageTest.php \
  tests/Feature/AdminQuickStatusFilterPresentationTest.php
```

**Additional project checks:**

```bash
composer lint:check
composer types:check
npm run test:js
npm run build
php artisan test
```

**Browser acceptance routes:**

- `/admin/kehadiran`
- `/admin/rekap-harian`
- `/admin/audit-log`
- `/admin/clients`
- `/admin/projects`
- `/admin/pegawai`
- `/admin/koreksi-absensi`
- `/admin/permohonan`
- `/admin/lembur`

For each route, inspect 360, 390, 767, 768, 769, 1024, and 1280 CSS px in Light and Dark. Verify that the same fields remain mounted when switching across 768px, mobile focus is trapped/restored, Escape and backdrop close the overlay, internal modal scrolling works, desktop disclosure works, quick-status pills stay visible, query/Livewire behavior is unchanged, and no page-level horizontal overflow appears. Record browser/version, route, viewport, theme, tested SHA, and any defects before marking visual refinement complete.

This section records implementation and handoff only. It does not mark the T6 tasks complete or claim that any runtime check passed.
### Owner-reported follow-up — cardless mobile trigger and Blade ParseError (2026-11-12)

- Mobile adaptive filter trigger now sits outside the desktop card surface and displays the page-supplied active-filter count. Trigger height is reduced to 36px with horizontal proportions; desktop chevron is 32px square. The modal close control retains its 44px touch target.
- All six T6 page consumers now pass `:collapsible="true"` explicitly. This addresses the reported `unexpected identifier "collapsible"` ParseError at `resources/views/pages/admin/employees/index.blade.php:23` at source level.
- Added component regression assertions for the cardless mobile row, active-filter summary, and compact controls.
- **Runtime status:** not verified in this session. The reported additional 21 test errors have not been diagnosed because their full output/stack traces were not supplied. Re-run the focused suite and retain every failure; do not mark this task green until each is triaged.

### T6 border-to-shadow paradigm shift & test stabilization checkpoint (2026-11-12)

- **Source checkpoint:** `feature/ui-foundation-standardization` commit `fc0af47c`.
- **Card, Modal, & Shell Refinement:** Migrated canonical `x-ui.card`, `x-ui.modal`, `x-ui.notification-dropdown`, `x-admin.filter-panel`, and auth simple shell from rigid 1px borders to modern layered soft shadows (`shadow-[0_2px_12px_-4px_rgba(14,59,107,0.06),0_1px_3px_rgba(0,0,0,0.04)]` on cards, `shadow-2xl` on modals/dropdowns).
- **Page Container & Header Layout:** Upgraded `x-ui.page` vertical rhythm to responsive gaps (`gap-4 sm:gap-5` to `gap-5 sm:gap-6`) and `x-ui.page-header` to balanced center alignment on desktop.
- **Dashboard Stat & Action Cards:** Restructured into an asymmetric, hierarchy-driven layout with elevated hover interactions.
- **Verification:**
  - `composer lint:check` (Pint): PASSED.
  - Focused UI Pest tests (`UiCardComponentTest`, `UiLayoutComponentsTest`, `ReportUiComponentsTest`, `UiModalComponentTest`): 20/20 PASSED.
  - `npm run build`: Vite compiled assets successfully (0 errors).

## Release-completion QA run — 2026-11-12 (Fase 3, Task 19)

**Branch:** `feature/ui-foundation-standardization` · **Tested head:** `cd5b920` (+ commits `e2e/ui-baseline.spec.js`, `playwright.config.js`)
**Environment:** local app at `http://127.0.0.1:8000` (PHP artisan serve), MariaDB dev database, Chromium via Playwright, Light + Dark.

### 1. Extended Playwright baseline

`e2e/ui-baseline.spec.js` now covers, at 360 / 768 / 1280 px:

| Set | Routes |
|---|---|
| Admin | 14 index/report routes + `/admin/clients/create`, `/admin/projects/create`, `/admin/pegawai/create`, `/admin/locations/create` + detail/edit routes resolved from the live index pages (client, project, employee, location, leave request, overtime request, attendance correction) |
| Employee | 10 routes (`/dashboard-saya`, `/absensi`, `/riwayat-absensi`, `/permohonan`, `/permohonan/buat`, `/koreksi-absensi/buat`, `/lembur`, `/profil`, `/keamanan-akun`, `/notifikasi`) |
| Auth (no session) | `/login`, `/ajukan-reset-password` |

Command and result:

```bash
ADMIN_EMAIL=... ADMIN_PASSWORD=... EMPLOYEE_EMAIL=... EMPLOYEE_PASSWORD=... npm run ui:baseline
# 3 passed (5.1m) — admin (3.6m), employee (1.2m), auth (12.5s)
# artifacts: e2e/baseline-shots/{admin,employee,auth} (87 admin route renders, 6 auth renders)
```

The spec fails a route only on HTTP ≥ 500; 4xx pages are captured as screenshots instead. Playwright timeout was raised from 120 s to 900 s because the admin set now walks 29 routes × 3 widths.

### 2. Error screens

| Case | URL | Result |
|---|---|---|
| 404 authenticated | `/admin/clients/9999` | Framework fallback page ("404 Not Found"), SanMal shell absent — accepted per owner decision §10.5 (fallback accepted as-is) |
| 404 public | `/halaman-yang-tidak-ada` | Same framework fallback, no Auth shell |
| 403 | `/absensi` while signed in as an account without an Employee profile | Framework fallback "403 Forbidden" — correct guard behaviour (`abort_unless($user->is_active && $user->employee, 403)`) |

No app-owned error screen exists today; the fallback is the documented product decision, so no branded error page was added in this branch.

### 3. 200 % zoom on critical flows

Zoom 200 % was approximated by rendering the 1280 px layouts in a 640 CSS px viewport (the effective CSS viewport of a 200 % zoom on a 1280 px screen).

| Flow | Viewport | Result |
|---|---|---|
| Employee attendance (`/absensi`) | 640 px | No horizontal overflow (`scrollWidth === clientWidth === 640`); week strip, stat tiles and the clock-in form stack correctly; the employee dock stays fixed at the bottom |
| Admin approval (`/admin/permohonan/1`) | 640 px | No horizontal overflow; decision form, reason panel and actions stack; Flux confirmation dialog remains centred |

### 4. Reduced motion

`prefers-reduced-motion: reduce` was emulated in Chromium (DevTools media emulation) on the approval page: computed `transition-duration` of shared buttons collapsed to `1e-05s`, and `window.matchMedia('(prefers-reduced-motion: reduce)').matches` returned `true`. Source support: `resources/css/app.css` reduced-motion blocks for controls, buttons, menu items, links, dock and press feedback, plus `motion-reduce:` utilities in the shared modal, photo preview, filter panel, dashboard action card and notification dropdown.

### 5. Known items carried to release

- Framework 404/403 fallback pages are unbranded (owner decision §10.5) and remain in English.
- `backdrop-filter` on a dialog `::backdrop` is not honoured by Chromium; the blur is progressive enhancement only, the dimming and elevation are the reliable part.
- The admin recap week strip (`x-attendance.calendar` with Alpine interaction) is now only reachable through the `x-admin.date-calendar-filter` owner; the active recap route uses the shared `x-ui.date-picker`.


## Employee Attendance History refinement — 2026-11-13

- **Branch:** `fix/attendance-camera-location-snapshot`
- **Spec:** `docs/superpowers/specs/2026-11-13-employee-attendance-history-responsive-filter-design.md`
- **Plan:** `docs/superpowers/plans/2026-11-13-employee-attendance-history-refinement.md`
- **Source changes:** opt-in responsive `x-ui.filter-panel`, attendance-history toolbar order, opt-in compact Laravel paginator, human-language summary/date/event/detail copy, and grouped detail evidence cards.
- **Tests added/updated:** `UiFilterPanelComponentTest`, `UiPaginationCompactTest`, and `AttendancePagesTest`.
- **Execution status:** source and test files were written through the GitHub connector. This session has no project runtime or workflow-dispatch capability, so Pest, Pint, frontend build, strict project audit, and browser checks have **not** been executed. The TDD RED/GREEN cycle is therefore not evidenced here; do not mark these tests as passing until run locally/CI.
- **Visual status:** in progress. Required viewport/theme/accessibility checks remain pending.
