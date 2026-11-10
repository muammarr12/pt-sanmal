# UI Foundation Local QA

**Working branch:** `feature/ui-foundation-standardization`  
**Status:** implementation and test preparation in progress; owner-run runtime/browser evidence pending.

This document separates source-level assertions from commands and browser checks that must run in the local SanMal environment. A test file existing is not evidence that it passed.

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

The first four tests cover global typography, the shared `x-ui.page` container, accessible photo-preview modal behavior, and numeric typography adoption. `AdminLocationRoutesTest.php` protects the route contract: no standalone `admin.locations.show`, while Client-owned Location create/edit/store/update and redirect index routes remain registered. The additional page-family regression command covers Admin attendance, Employee shell, and Auth layout/shared dialect. `UiFoundationBladeSyntaxTest.php` compiles all 23 Blade templates changed in this branch and passes the generated PHP through `token_get_all(..., TOKEN_PARSE)` to catch syntax errors before runtime; it also guards the single-backslash `Y-m-d\\TH:i` DateTime format.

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

Expected: all attendance date-picker unit tests pass; build emits local font assets and the Vite manifest under `public/build`. The Week Strip remains a separate weekly presentation and must not be replaced by Flatpickr.

## Flatpickr browser test

Start the local app server, then export credentials and run:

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

### Date and time input inventory

The source audit now finds **16 date-only input declarations across 10 app-owned Blade view/component files**: 15 are in active route-backed workflows across 9 files; one additional native input is in the dormant legacy recap component used by an unrouted legacy view. The Admin attendance pair is declared through `x-ui.input` (which renders `flux:input`) rather than a literal native `<input>` tag.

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

The current attendance datepicker is a specialized Employee attendance calendar with status indicators and Week Strip synchronization. It is not yet a general-purpose single/range owner. The Week Strip and the recap page's desktop calendar remain separate interaction patterns.

### Date-range binding and URL contract review — 2026-11-11

Static source inspection confirms that the six pairs are semantically related ranges rather than unrelated dates:

- **Project create/edit:** visible controls currently submit start_date and end_date; controller validation requires valid dates and end_date >= start_date. The shared range adapter must serialize back into those exact field names and retain old input on validation failure.
- **Employee leave request create:** start_date and end_date are both required; the controller validates end_date >= start_date and uses both values for overlap checks and persisted period fields. Do not change validation or overlap semantics.
- **Admin Audit Log:** GET query keys are from and to; controller validates Y-m-d and to >= from, filters created_at inclusively, and the view restores values from the request. Preserve both query keys.
- **Employee request list:** GET query keys are from and to; LeaveRequestController::validatedFilters() validates order and normalizes values. The page builds filter links from the current query and the controller pagination/export behavior depends on those values. Preserve both query keys and query-string pagination.
- **Employee attendance history:** GET query keys are from and to; controller validates Y-m-d, enforces to >= from, and can apply a current-month default when both are absent. Export and daily status aggregation consume the normalized range. Preserve the empty/default behavior.
- **Admin attendance filters:** public Livewire properties are dateFrom and dateTo; the page initializes both to WITA today, watches both properties to invalidate computed data/reset pagination, and passes them to AttendanceFilterData as from/to. The range adapter must update both properties atomically and preserve today/today reset behavior. These properties are not marked with Livewire Url attributes in the inspected SFC.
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

### Route and page-tree reconciliation — 2026-11-11

**Audited branch/head:** `feature/ui-foundation-standardization` / `7c7993999e1eeda20999b77bb24b7fcafd728eaf`  
**Sources:** `routes/web.php`, `routes/settings.php`, `app/Providers/FortifyServiceProvider.php`, `config/fortify.php`, the recursive repository tree, page controllers, and `docs/ui/PAGE-ADOPTION-MATRIX.md`. Laravel 13 and Livewire 4 routing guidance was checked against current Context7 docs. This is static source reconciliation; generated runtime routes still need local `route:list` evidence.

- The matrix's **40 active rendered page entries** reconcile structurally to 22 Admin, 11 shared authenticated/Employee, and 7 Auth entries. The five Livewire full-page SFCs in the page tree match the five explicit `Route::livewire()` registrations in the two route files: Admin attendance, Admin daily attendance, Employee attendance, Employee profile, and settings security.
- The root route and Location index are redirects, `/up` is a health endpoint, and the fallback redirects guests or aborts authenticated requests. These are not additional app-owned page views.
- The Admin Location resource is intentionally limited to index/create/store/edit/update, with index redirecting to Client management and no standalone show route. The existing `AdminLocationRoutesTest` protects this contract.
- **New route anomaly — Project show:** `Route::resource('projects', AdminProjectController::class)->except(['destroy'])` registers the standard `show` endpoint (`GET /admin/projects/{project}`, route name `admin.projects.show`). However, `AdminProjectController` has no `show()` method and the page tree has no Project detail view. The adoption matrix currently lists only Project index/create/edit and omits this registered endpoint. The existing `AdminProjectTest` covers index/create/store/edit/update but not show. This is an exposed route with no corresponding controller action/page, not a confirmed user-facing page. **Do not silently add a page or remove the route during the audit**; resolve its intended contract with the owner before T0 closure or implementation.
- `AdminDailyAttendanceController::daily()` still returns the legacy `pages::admin.daily-attendance` view, but no route in the current `routes/web.php` maps to that method. The active recap route is the Livewire SFC. Keep the legacy view/controller method as an unresolved cleanup candidate; no deletion in T0.
- Fortify view callbacks configure login, verification, password confirmation, forgot-password, and reset-password views. The current Fortify feature list enables email verification only; the application’s custom password-reset request/approved-reset routes use separate views. The forgot/reset callbacks and corresponding Blade files are therefore treated as dormant/unconfirmed until local generated-route inspection proves otherwise. Do not count them as active page entries or delete them based on static inspection alone.
- The page tree contains five full-page Livewire SFCs, the 40 matrix page entries, supporting partials, and the identified legacy/dormant views. No app-owned error template was found; framework-rendered error pages remain in the later system-page QA scope.

**T0 route audit status:** source-level matrix reconciliation is substantially complete, but the generated Fortify route list and the `admin.projects.show` anomaly remain unresolved. The 40-page count must not be described as a complete count of all registered GET endpoints.

### Remaining T0 work

- Finish route reconciliation with owner/local `php artisan route:list` evidence for Fortify-generated routes and resolve the registered-but-unimplemented `admin.projects.show` contract; the static 40-page matrix reconciliation and route anomaly are recorded above.
- Obtain owner-run tests for the range adapter paired values, validation restoration, Livewire updates, query preservation, and timezone behavior. Current Flux and tracked JavaScript date-control paths have been inspected; runtime DOM verification remains open.
- Reproduce theme flicker in a real browser and identify whether it is initial paint, transitions, or component lifecycle.
- Finish the exhaustive color/token scan across remaining active Admin/Employee/Auth views and shared components; targeted findings from the central stylesheet, shared attendance/UI components, and affected workflow views are recorded above.
- Obtain fresh owner-run focused tests/build/browser evidence and record exact outputs.

## Evidence ledger

| Date | Commit SHA | Command / browser | Result | Notes |
|---|---|---|---|---|
| 2026-11-11 | typography implementation branch | Owner-reported `php artisan test tests/Feature/UiTypographyContractTest.php` | PASS (owner-confirmed) | Raw PHP output not included in chat. |
| 2026-11-11 | typography implementation branch | `npm run build` | PASS (output supplied) | Vite Plus built CSS/JS, manifest, Plus Jakarta Sans, IBM Plex Sans, and IBM Plex Mono assets. |
| Pending | — | `UiLayoutComponentsTest.php`, `UiPhotoPreviewComponentTest.php`, `UiNumericTypographyAdoptionTest.php` | NOT RUN | Await owner execution. |
| Pending | — | `npm run test:js` | NOT RUN | Await owner execution. |
| Pending | — | `npx playwright test e2e/attendance-date-picker.spec.js` | NOT RUN | Browser evidence must be supplied by owner. |
| Pending | — | `npm run ui:baseline` | NOT RUN | Full route/theme review remains later in the plan. |
