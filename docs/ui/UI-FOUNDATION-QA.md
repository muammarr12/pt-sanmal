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

## Evidence ledger

| Date | Commit SHA | Command / browser | Result | Notes |
|---|---|---|---|---|
| 2026-11-11 | typography implementation branch | Owner-reported `php artisan test tests/Feature/UiTypographyContractTest.php` | PASS (owner-confirmed) | Raw PHP output not included in chat. |
| 2026-11-11 | typography implementation branch | `npm run build` | PASS (output supplied) | Vite Plus built CSS/JS, manifest, Plus Jakarta Sans, IBM Plex Sans, and IBM Plex Mono assets. |
| Pending | — | `UiLayoutComponentsTest.php`, `UiPhotoPreviewComponentTest.php`, `UiNumericTypographyAdoptionTest.php` | NOT RUN | Await owner execution. |
| Pending | — | `npm run test:js` | NOT RUN | Await owner execution. |
| Pending | — | `npx playwright test e2e/attendance-date-picker.spec.js` | NOT RUN | Browser evidence must be supplied by owner. |
| Pending | — | `npm run ui:baseline` | NOT RUN | Full route/theme review remains later in the plan. |
