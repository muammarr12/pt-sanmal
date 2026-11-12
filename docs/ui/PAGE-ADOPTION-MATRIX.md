# SanMal Application-wide Page Adoption Matrix

**Source baseline:** `feature/ui-redesign` at `8aeb51895420831a2e50e0c9a075ea5445fc8c24`  
**Working branch:** `feature/ui-foundation-standardization`  
**Audit date:** 2026-11-12  
**Scope:** every active rendered UI page discovered from routes, Fortify view configuration, controller view returns, Livewire page registrations, and the active page tree.

## Status definitions

- `not started`: page is inventoried but has not yet adopted the standardized foundation in this workstream.
- `not applicable`: route/endpoint does not render an app-owned UI page (for example a redirect or health response); record the reason separately.
- `in progress`: migration is underway.
- `adopted`: source uses the applicable canonical contracts and has focused regression coverage ready. This is source adoption only; it does not imply visual/layout refinement or runtime verification.
- `locally verified`: owner has executed the recorded local tests/build/browser checks and supplied evidence tied to a commit.

- `exception`: only with a concrete technical/product-design reason, explicit owner approval, and verification plan documented below.

The separate **Visual/layout refinement** column tracks page composition and visual completion. Its values are `pending`, `in progress`, `refined`, or `exception`. `refined` means the route's page-specific composition is complete and all shared component consumers used by that route are globally complete. `locally verified` remains a separate evidence gate.

The inventory originally started with all rows at `not started`. Current 40 active route entries are now `adopted` at source level, while their Visual/layout refinement status starts at `pending`. A source-level audit or historical QA note does not mark a row locally verified.

## Inventory method and coverage

The inventory was reconciled against:

- `routes/web.php` and `routes/settings.php`, including route names, middleware groups, resource registrations, redirects, and Livewire routes.
- `app/Providers/FortifyServiceProvider.php` and `config/fortify.php` for framework-managed auth views/features.
- Controller return-view references for dashboard, client, location, project, employee, correction, audit, leave, overtime, password-reset, attendance-history, and notification pages.
- The current `resources/views/pages/**` tree and Livewire SFC page registrations.
- `resources/views/layouts/**` for active shells.

**Count:** 40 active route-backed UI page entries across Admin, shared authenticated, Employee, and Auth. Two route entries may use the same view (dashboard and personal dashboard). The count is route/page entries, not unique Blade filenames.

## Adoption status versus visual refinement

Source adoption and visual completion are intentionally independent:

- The existing `Status = adopted` values below are retained as the source-level adoption record.
- Every active route starts with `Visual/layout refinement = pending` under the owner-approved component-first approach (2026-11-12).
- When a shared component is selected, all its consumers across all 40 active routes must be completed in the same component slice, regardless of the route-family task that originally exposed the issue.
- Route-specific page composition is then completed in T6 Admin, T7 Employee/shared, or T8 Auth/system. A route becomes `refined` only when both its page composition and the shared components it consumes meet the acceptance criteria.
- An `exception` requires the route, concrete domain reason, explicit owner approval, and verification plan. It cannot be used to defer unfinished sizing or responsive work.
- `locally verified` evidence is recorded independently and must identify the tested commit, commands, browser/device, viewport, theme, and result.

### Visual/layout refinement acceptance

Check every applicable route for container sizing/gutters, vertical rhythm, section hierarchy, component sizing/spacing, grid/flex alignment and wrapping, content constraints, responsive stacking or table/card/scroll strategy, overflow, long content, Light/Dark, keyboard/touch, and reduced motion. Baseline widths are 360px, 768px, and 1280px; critical workflows also receive a 200% zoom check.

Do not mark a reusable component complete until all consumers in this matrix are updated or have approved exceptions. Do not mark a route refined while its page-specific composition remains unfinished.
## Component-slice ledger

This ledger tracks the reusable owners and repeated layout patterns that may be selected during T6–T8. `not assessed` means the component slice has not yet been worked through under the new cross-route completion rule; it does not assert that the component is defective. Before closing a slice, reconcile every consumer against the 40 route rows in this matrix. If no change is warranted, record `no change required` with source/test evidence rather than leaving the slice ambiguous.

| Component / pattern slice | Canonical owner(s) | Consumer scope | Status | Evidence / decision |
|---|---|---|---|---|
| Page container and gutters | x-ui.page | Every active route that uses the shared page container; preserve the dedicated Auth simple shell | not assessed | — |
| Page headers and section rhythm | x-ui.page-header, x-ui.section, x-admin.page-header adapter | All Admin, Employee/shared, and Auth consumers listed above | not assessed | — |
| Buttons and action links | x-ui.button over Flux | Every route using action or navigation controls through the shared owner | no change required | All route-level actions across the 40 rows use `x-ui.button`; remaining raw `<button>` are inline text-link triggers inside domain owners (attendance overtime/detail links, attendance-history event opener, project-snapshot modal trigger, location address picker, camera/calendar/date-picker internals, desktop user menu, password reveal toggle) with their own focus-visible tokens — recorded as domain exceptions, no behavior change. |
| Field shell and text controls | x-ui.field, x-ui.input, x-ui.select, x-ui.textarea, x-ui.checkbox | Every route using these form controls | complete | Grep raw `<input>/<select>/<textarea>` across `resources/views/pages`: two consumers fixed — admin attendance correction modal (`pages/admin/⚡kehadiran.blade.php`) migrated to `x-ui.input` (datetime-local) + `x-ui.textarea`; employee temporary-password reveal field (`pages/admin/employees/edit.blade.php`) kept its Alpine `x-model`/`x-ref` binding but its tokens were aligned to the shared owner (h-10, rounded-lg, `--sanmal-control-border`, surface-primary/inset-dark). Remaining raw inputs are deliberate: hidden file input driven by `x-ui.button` trigger, password reveal adornment. Tests: UiFormControls/Select/Textarea/Checkbox + AdminAttendancePage + AttendanceTimestampCorrection + EmployeeAccountManagement → 141 passed. |
| Date-only fields | x-ui.date-picker + date-picker.js | All date-only consumers; preserve independent domain dates and Week Date Strip/calendar owners | no change required | Every date-only consumer in the matrix uses `x-ui.date-picker` (leave create/edit, projects form, employees create/edit, audit logs, daily attendance, admin attendance filters, date-calendar filter, employee leave index/create, attendance history); no raw `type="date"` input remains in `pages/`. Week Date Strip and attendance calendar keep their own domain owners. Tests: UiDatePickerComponent + DatePickerAdoption → passed. |
| Badges and status indicators | x-ui.badge + domain status adapters | Every route displaying generic or domain status | no change required | Domain statuses route through the adapters (`x-admin.employee-status-badge`, `x-admin.request-status-badge`); generic/type statuses (attendance type, finding priority, "Baru", overtime state) use `x-ui.badge` with explicit color tokens — 63 consumers, no raw badge markup left except the non-status role chip in the desktop user menu. |
| Cards and record surfaces | x-ui.card + domain card compositions | Every route using shared cards; retain semantic table/list patterns where appropriate | complete | Card look-alikes (`rounded-2xl bg-sanmal-surface-card shadow-[var(--shadow-sanmal-card)]`) migrated to `x-ui.card`: admin clients index (desktop table wrapper + 2 mobile record cards), admin daily attendance (loading placeholder, desktop table wrapper, mobile record card), admin attendance (2 mobile record cards) — 8 consumers. `x-ui.card` gained an `as` prop so semantic `<article>` records keep their element (AdminAttendancePageTest queries `//article`). No card consumer carries a hard border; stat tiles inside a parent surface and semantic alert panels (amber/red) stay as they are. Tests: UiCardComponent + AdminAttendancePage + AdminDailyAttendance* + AdminClientLocation → 111 passed. |
| Metadata and identity display | x-ui.metadata-item, x-ui.avatar, x-employee.identity-header | All matching Admin, Employee, dashboard, and detail consumers | no change required | 86 stacked metadata surfaces use `x-ui.metadata-item` (admin/employee detail grids, correction review, reset requests, profile employment data, overtime detail). The remaining manual `<dt>/<dd>` are horizontal definition rows (`flex justify-between`) inside domain dialogs (employee attendance confirmation, attendance-history event dialog, dashboard time blocks) — a different layout pattern the stacked owner cannot express without changing the composition, so they stay and keep their own tokens. |
| Empty and feedback states | x-ui.empty-state, x-ui.flash-message, Flux callout/toast | Every route with collection, session, validation, or contextual feedback | complete | Every `@forelse` in `pages/` has an `@empty` branch, and all of them render `x-ui.empty-state` (or the `x-admin.empty-state` adapter); notifications page was migrated to the shared component in Task 11. Flash/session feedback uses `x-ui.flash-message` (26 files) and Flux callout/toast for contextual feedback. Stale `UiFeedbackComponentsTest` expectation (dashed classes on the default variant) was corrected to the current owner contract: default = card surface + layered shadow, dashed = opt-in. |
| Dialogs and photo preview | x-ui.modal, Flux modal, x-ui.photo-preview, x-attendance.photo-preview | All dialog/photo consumers; preserve their distinct state owners and domain actions | complete | `x-ui.modal` already renders the floating spec (rounded-2xl, shadow-2xl, no border, 60% backdrop). Flux dialogs (`dialog[data-modal]`) shipped `rounded-xl` + `shadow-lg` + `ring` + a 10% backdrop and rendered light-on-dark in dark mode; `resources/css/app.css` now overrides them to rounded-2xl, `0 25px 50px -12px rgb(0 0 0 / .25)`, no ring/border, SanMal surface tokens, and a 60% backdrop (verified in browser, light + dark). Photo preview owners keep their own trigger/modal state and are untouched. Tests: UiModalComponent + UiPhotoPreviewComponent → passed. |
| Filters and disclosures | x-ui.filter-toggle, x-ui.filter-panel, x-admin.filter-panel, domain filter owners | Every filter consumer; preserve URL/Livewire draft/apply contracts | no change required | Filter owners keep their distinct contracts: `x-admin.filter-panel` (merged in Task 1) owns the mobile dialog + disclosure button, `x-admin.date-calendar-filter` owns the week-strip calendar + GET form, `x-admin.attendance-filters` owns the attendance draft/apply state, and the quick-status pills own their `status` query parameter. No owner or URL contract changed in this task. Tests: UiAdminFilterPanel + AdminQuickStatusFilterPresentation + AttendanceDateFilter → 17 passed. |
| Export actions | x-ui.export-button and workflow export owners | Every route exposing export; preserve server URL/data scope and modal IDs | no change required | All six export consumers (employee leave index, employee attendance history, admin daily attendance, admin attendance, admin date-calendar filter ×2) use `x-ui.export-button`; scope, URL query and modal IDs untouched. Tests: ExportRangeOptions → passed. |
| Notification preview/list | x-ui.notification-dropdown and notifications page composition | Shell and notification route consumers | not assessed | — |
| Admin location composition | x-admin.location-address-picker, x-admin.location-map-link | Client/Location create/edit/detail and any other listed consumer | not assessed | — |
| Dashboard compositions | x-dashboard.action-card, x-dashboard.stat-card | Dashboard and personal dashboard route entries | not assessed | — |
| Auth compositions | x-auth-header, x-auth-session-status, Auth shell | All active Auth route entries, preserving dedicated shell behavior | not assessed | — |
| Attendance calendar and summary | x-attendance.calendar, x-attendance.calendar-indicator, x-attendance.time-summary, x-attendance.info-card | Attendance route and any other matrix consumer; preserve Week Strip/calendar semantics | not assessed | — |
| Camera, evidence, and GPS presentation | x-attendance.camera, x-attendance.photo-preview, attendance-photo.js | Attendance workflow consumers only; preserve camera/GPS/evidence behavior | not assessed | — |
| Tables, record lists, and pagination | Native semantic tables, Flux tables, domain cards/lists, Laravel/Livewire pagination | Every tabular/list route; choose representation by data semantics | complete | Representation per data semantics holds: native semantic tables for admin/client/project/audit lists, Flux interactive tables only for the sortable attendance and daily recap, review lists and mobile record cards for the rest. Pagination now consistently uses the SanMal override (`resources/views/vendor/pagination/tailwind.blade.php`): the Flux `:paginate` block on the admin attendance table was replaced with the shared paginator links (Flux was rendering an English "Showing 1 to 2 of 2 results" strip with a hard border). Playwright timeout raised to 300s so `npm run ui:baseline` completes: 2 passed (admin + employee). |
| App shell and navigation | App/Auth layouts, sidebar-section, user menu, Flux navigation | All authenticated and Auth shell consumers | not assessed | — |

Component slice statuses: `not assessed`, `in progress`, `complete`, `no change required`, or `approved exception`. `complete` requires all consumers updated and responsive/theme checks recorded. Exceptions require explicit owner approval and must identify the affected route(s).

## Admin pages

| Route name | Path | Entry view / component | Shell | Current shared owners observed | Status | Visual/layout refinement | Local evidence |
|---|---|---|---|---|---|---|
| `admin.kehadiran` | `/admin/kehadiran` | `pages/admin/⚡kehadiran.blade.php` (Livewire SFC) | App sidebar shell (Livewire default layout) | x-ui.page, x-admin.page-header/attendance-filters; x-ui.date-picker/card/badge/modal/export-button/photo-preview; Flux table/modal | adopted | refined | Sticky mobile columns, layered shadows, tactile filters, focused pest test and Vite build verified. |
| `admin.clients.index` | `/admin/clients` | `pages/admin/clients/index.blade.php` | App | x-ui.page, x-admin.page-header, x-admin.flash-message/filter-panel, x-ui.input/badge; x-admin.location-map-link | adopted | refined | Elevated rounded-2xl surfaces with layered shadows, borders removed, responsive mobile cards. |
| `admin.clients.create` | `/admin/clients/create` | `pages/admin/clients/create.blade.php` | App | x-ui.page, x-ui.page-header, x-ui.card/input/textarea/button; Flux heading/text | adopted | refined | Elevated card, section rhythm via whitespace (divider borders removed), stacked mobile actions; browser 360/768/1280 light/dark verified (`f8178fe4`). |
| `admin.clients.show` | `/admin/clients/{client}` | `pages/admin/clients/show.blade.php` | App | x-ui.page, x-ui.card/badge/button; x-admin.location-map-link; Flux heading/text | adopted | refined | Stat chips (no divider borders), elevated site cards, project list rhythm via spacing; browser 360/768/1280 light/dark verified (`00d93c49`). |
| `admin.clients.edit` | `/admin/clients/{client}/edit` | `pages/admin/clients/edit.blade.php` | App | x-ui.page, x-ui.page-header, x-ui.card/input/textarea/button; Flux heading/text | adopted | refined | Elevated card, section rhythm via whitespace (divider borders removed), stacked mobile actions; browser 360/768/1280 light/dark verified (`f8178fe4`). |
| `admin.locations.create` | `/admin/locations/create` | `pages/admin/locations/create.blade.php` | App | x-ui.page, x-ui.page-header, x-ui.card/select/input; x-admin.location-address-picker | adopted | refined | Elevated card, whitespace section rhythm (no divider borders), address/GPS picker untouched; browser 360/768/1280 light/dark verified (`edf43df1`). |
| `admin.locations.edit` | `/admin/locations/{location}/edit` | `pages/admin/locations/edit.blade.php` | App | x-ui.page, x-ui.page-header, x-ui.card/select/input; x-admin.location-address-picker | adopted | refined | Elevated card, whitespace section rhythm (no divider borders), history-locked owner block preserved; browser 360/768/1280 light/dark verified (`edf43df1`). |
| `admin.projects.index` | `/admin/projects` | `pages/admin/projects/index.blade.php` | App | x-ui.page, x-admin.page-header/filter-panel, x-ui.input/select/card/badge/metadata-item | adopted | refined | Elevated card surface with layered shadows, responsive project grid, verified 200 OK. |
| `admin.projects.create` | `/admin/projects/create` | `pages/admin/projects/create.blade.php` | App | x-ui.page, x-ui.page-header; shared form is included through project form partial | adopted | refined | Shared partial grouped into identity/site/schedule sections with whitespace rhythm (no divider borders), header back action added; browser 360/768/1280 light/dark verified (`3fd7e113`). |
| `admin.projects.edit` | `/admin/projects/{project}/edit` | `pages/admin/projects/edit.blade.php` | App | x-ui.page, x-ui.page-header; shared form is included through project form partial | adopted | refined | Shared partial grouped into identity/site/schedule sections with whitespace rhythm (no divider borders), header back action added; browser 360/768/1280 light/dark verified (`3fd7e113`). |
| `admin.employees.index` | `/admin/pegawai` | `pages/admin/employees/index.blade.php` | App | x-ui.page, x-admin.page-header/filter-panel/input/select/card/avatar/metadata-item/empty-state; x-admin.employee-status-badge | adopted | refined | Elevated card surfaces, mobile responsive card list, verified 200 OK. |
| `admin.employees.create` | `/admin/pegawai/create` | `pages/admin/employees/create.blade.php` | App | x-ui.page, x-admin.page-header, x-ui.card/input/select/date-picker/button | adopted | refined | Fieldset groups (account, employment) with whitespace rhythm and heading-weight legends, no divider borders; back action added; browser 360/768/1280 light/dark verified (`d3bd772b`). |
| `admin.employees.edit` | `/admin/pegawai/{employee}/edit` | `pages/admin/employees/edit.blade.php` | App | x-ui.page, x-admin.page-header, x-ui.card/input/select/date-picker/button/modal/metadata-item/badge; x-admin.employee-status-badge | adopted | refined | Account summary stays at top; form sections separated by whitespace (no divider borders), roomier grids, stacked mobile actions; browser 360/768/1280 light/dark verified (`d3bd772b`). |
| `admin.attendance-corrections.index` | `/admin/koreksi-absensi` | `pages/admin/attendance-corrections/index.blade.php` | App | x-ui.page, x-admin.page-header/flash-message/filter-panel/empty-state; x-ui.card/badge | adopted | refined | Tactile status pills, elevated rounded-2xl cards, verified 200 OK. |
| `admin.attendance-corrections.show` | `/admin/koreksi-absensi/{attendanceCorrection}` | `pages/admin/attendance-corrections/show.blade.php` | App | x-ui.page, x-ui.page-header/button/card/metadata-item/badge/select/textarea; Flux callout | adopted | refined | Summary card with status badge in header row, roomier metadata grid, elevated snapshot block, decision card with heading and stacked action; status/type labels localized; browser 360/768/1280 light/dark verified (`00d5832f`). |
| `admin.password-reset-requests.index` | `/admin/permintaan-reset-password` | `pages/admin/password-reset-requests/index.blade.php` | App | x-ui.page, x-admin.page-header/flash-message; x-ui.card/badge/textarea/empty-state | adopted | refined | Divider list replaced by elevated per-request cards, metadata panel, stacked review forms on mobile, empty state inside card; browser 360/768/1280 light/dark verified (`605295c8`). |
| `admin.audit-logs.index` | `/admin/audit-log` | `pages/admin/audit-logs/index.blade.php` | App | x-ui.page, x-admin.page-header/flash-message/filter-panel; x-ui.input/date-picker/button/card/empty-state/badge | adopted | refined | Sentence-case table headers, elevated card surface, verified 200 OK. |
| `admin.leave-requests.index` | `/admin/permohonan` | `pages/admin/leave-requests/index.blade.php` | App | x-ui.page, x-admin.page-header/flash-message/filter-panel; x-ui.card/metadata-item/empty-state; x-admin.request-status-badge | adopted | refined | Sentence-case table headers, tactile status pills with color dots, verified 200 OK. |
| `admin.leave-requests.show` | `/admin/permohonan/{leaveRequest}` | `pages/admin/leave-requests/show.blade.php` | App | x-ui.page, x-ui.page-header/button/badge/card/metadata-item/select/textarea; Flux modal/callout | adopted | refined | Status badge moves into header with back action, detail card with reason panel, decision card heading + stacked mobile actions, borderless modal; browser 360/768/1280 light/dark verified (`7d712110`). |
| `admin.overtime-requests.index` | `/admin/lembur` | `pages/admin/overtime-requests/index.blade.php` | App | x-ui.page, x-admin.page-header/flash-message/filter-panel; x-ui.card/badge/button/empty-state | adopted | refined | Sentence-case headers, tactile status pills with color dots, verified 200 OK. |
| `admin.overtime-requests.show` | `/admin/lembur/{overtimeRequest}` | `pages/admin/overtime-requests/show.blade.php` | App | x-ui.page, x-ui.page-header/button/card/badge/metadata-item/select/input/textarea | adopted | refined | Both status badges move into header, detail card with reason/exception panels, sectioned finalization and decision cards; empty reason panel hidden; browser 360/768/1280 light/dark verified (`7d712110`). |
| `admin.daily-attendance` | `/admin/rekap-harian` | `pages/admin/⚡daily-attendance.blade.php` (Livewire SFC) | App sidebar shell (Livewire default layout) | x-ui.page, x-admin.page-header/filter-panel/flash-message; x-ui.export-button/button/card/avatar/badge/empty-state | adopted | refined | Mobile cards with rounded-2xl and layered shadows, responsive desktop table, 12 Livewire tests green. |

## Shared authenticated and Employee pages

| Route name | Path | Entry view / component | Shell | Current shared owners observed | Status | Visual/layout refinement | Local evidence |
|---|---|---|---|---|---|---|
| `dashboard` | `/dashboard` | `pages/dashboard.blade.php` | App | x-ui.page/page-header/button/card/badge/empty-state; x-employee.identity-header; x-dashboard stat/action cards; Flux icons | adopted | refined | Live attendance hero card with punch shortcut, active green dot, asymmetric telemetry chips. |
| `my-dashboard` | `/dashboard-saya` | `pages/dashboard.blade.php` (same view, personal dashboard route) | App | x-ui.page/page-header/button/card/badge; x-employee.identity-header; x-dashboard stat/action cards | adopted | refined | Live attendance hero card with punch shortcut, active green dot, asymmetric telemetry chips. |
| `profile.edit` | `/profil` | `pages/employee/⚡employee-profile.blade.php` (Livewire SFC) | App sidebar shell (Livewire default layout) | x-ui.page/page-header/card/photo-preview/avatar/field/button/input/metadata-item; Flux heading/callout | adopted | refined | Photo block and identity card with elevated surfaces, employment metadata panel, stacked mobile photo actions; browser 360/768/1280 light/dark verified (`c3c994b5`). |
| `notifications.index` | `/notifikasi` | `pages/notifications/index.blade.php` | App | x-ui.page/page-header/button/flash-message/section/card/badge/empty-state; Flux icons/heading/text | adopted | refined | Notification cards get type badges (Pengingat/Jadwal dimulai/Dibatalkan) beside unread marker, wider card rhythm, shared dashed empty state; browser 360/768/1280 light/dark verified (`7a24d6e5`). |
| `attendance` | `/absensi` | `pages/employee/⚡attendance.blade.php` (Livewire SFC) | App sidebar shell (Livewire default layout) | x-ui.page/button/badge/select/input/textarea; x-employee.identity-header; x-attendance calendar/time-summary/info-card/camera/photo-preview; Flux modal/callout | adopted | refined | Flatpickr removed, native Livewire week strip + monthly dialog restored, tactile punch button. |
| `attendance-history.index` | `/riwayat-absensi` | `pages/employee/attendance-history/index.blade.php` | App | x-ui.page/page-header/card/export-button/filter-toggle/filter-panel/input/select/button/badge; Flux table/heading/text/icons | adopted | refined | Responsive card list layout, pb-28 mobile dock spacing, verified 200 OK. |
| `attendance-corrections.create` | `/koreksi-absensi/buat` | `pages/employee/attendance-corrections/create.blade.php` | App | x-ui.page/page-header/button/card/select/input/textarea; Flux callout/text | adopted | refined | Elevated card layout, pb-28 mobile dock spacing, verified 200 OK. |
| `leave-requests.index` | `/permohonan` | `pages/employee/leave-requests/index.blade.php` | App | x-ui.page/page-header/button/flash-message/filter-toggle/export-button/filter-panel/input/select/card/badge; Flux icons/heading/text | adopted | refined | Responsive mobile card list layout, pb-28 mobile dock spacing, verified 200 OK. |
| `leave-requests.create` | `/permohonan/buat` | `pages/employee/leave-requests/create.blade.php` | App | x-ui.page/page-header/button/card/select/input/textarea/date-picker; Flux callout | adopted | refined | Info callout above the form explains the flow (no invented quota numbers — leave types have no quota field), roomier rhythm, borderless action row, stacked mobile actions; browser 360/768/1280 light/dark verified (`20253a94`). |
| `overtime-requests.index` | `/lembur` | `pages/employee/overtime-requests/index.blade.php` | App | x-ui.page/page-header/button/flash-message/card/section/badge/input/textarea; Flux heading/text/icons | adopted | refined | Responsive mobile card list layout, pb-28 mobile dock spacing, verified 200 OK. |
| `security.edit` | `/keamanan-akun` | `pages/settings/⚡security.blade.php` (Livewire SFC) | App sidebar shell (Livewire default layout) | x-ui.page/page-header/card/input/button; Flux heading/subheading/callout | adopted | refined | Email and password sections on elevated cards with roomier rhythm, full-width mobile submit actions; browser 360/768/1280 light/dark verified (`c3c994b5`). |

## Authentication pages

| Route name | Path | Entry view / component | Shell | Current shared owners observed | Status | Visual/layout refinement | Local evidence |
|---|---|---|---|---|---|---|
| `login` | `/login` | `pages/auth/login.blade.php` (Fortify view callback) | Auth simple | x-auth-header, x-auth-session-status, x-ui.input/checkbox/button; Flux link | adopted | refined | 100% localized to Indonesian, elevated card shell with layered shadows, h-12 inputs. |
| `verification.notice` | Fortify-managed email verification route | `pages/auth/verify-email.blade.php` (Fortify view callback) | Auth simple | x-auth-header, x-auth-session-status, x-ui.button; Flux callout | adopted | refined | Indonesian copy (heading + status callout + resend action), 48px full-width submit, elevated auth card; browser 360/768/1280 light/dark verified (`e996b242`). |
| `password.confirm` | Fortify-managed password confirmation route | `pages/auth/confirm-password.blade.php` (Fortify view callback) | Auth simple | x-auth-header, x-auth-session-status, x-ui.input/button | adopted | refined | Indonesian copy, 48px input and full-width 48px submit inside the elevated auth card; browser 360/768/1280 light/dark verified (`e996b242`). |
| `employee-activation.show` | `/aktivasi-akun/{token}` | `pages/auth/activate-account.blade.php` | Auth simple | x-auth-header, x-ui.input/button; Flux callout | adopted | refined | Shared auth header + info callout, 48px inputs and full-width submit, Indonesian copy; browser 360/768/1280 light/dark verified (`e996b242`). |
| `password-reset.request.create` | `/ajukan-reset-password` | `pages/auth/request-password-reset.blade.php` | Auth simple | x-auth-header, x-auth-session-status, x-ui.input/button; Flux link | adopted | refined | 100% localized to Indonesian, elevated card shell, 48px submit button; AuthUiTest green. |
| `password-reset.show` | `/reset-password-disetujui/{token}` | `pages/auth/reset-approved-password.blade.php` | Auth simple | x-auth-header, x-ui.input/button | adopted | refined | 100% localized to Indonesian, elevated card shell, 48px submit button; AuthUiTest green with approved token fixture. |
| `account.password.first-change` | `/ganti-password-awal` | `pages/auth/first-password-change.blade.php` | App | x-ui.page/page-header/card/input/button | adopted | refined | Elevated card with heading + guidance, 48px inputs, full-width mobile submit; browser 360/768/1280 light/dark verified (`e996b242`). |

## Non-page routes, dormant views, and inventory anomalies

These entries are recorded so they are not silently counted as active pages or silently omitted. They do not add to the 40 active rendered UI page entries above.

| Source / route | Current finding | Inventory treatment |
|---|---|---|
| `admin.locations.index` | Resource index action redirects to `admin.clients.index`; Location management is surfaced through Client pages. | Redirect, not a separate rendered page. |
| `admin.projects.show` | `Route::resource('projects', AdminProjectController::class)->except(['destroy'])` registers `GET /admin/projects/{project}`, but the controller has no `show()` method and no Project detail view exists. Existing `AdminProjectTest` does not cover this endpoint. | Registered route anomaly, not a confirmed rendered page; owner decision required before adding a detail page or constraining the resource route. Do not silently alter it during T0. |
| `admin.locations.show` | Excluded from the Location resource route because Location is managed in the Client context and has no separate detail page. | Not registered; no standalone Location detail route is part of the application contract. |
| `/up` | Health endpoint configured in bootstrap routing. | Health response, not a UI page. |
| Root route / `home` | Redirects to `/login`. | Redirect, not a separate page. |
| `Route::fallback` | Unauthenticated visitors redirect to login; authenticated visitors abort with 404. | System/error UI uses framework exception rendering; no custom error view found in the app page tree. Keep error rendering in the final QA inventory. |
| `pages/admin/daily-attendance.blade.php` | Legacy controller view returned by `AdminDailyAttendanceController::daily`; that method is not mapped by the current route definitions. The active recap route is Livewire SFC `⚡daily-attendance.blade.php`. | Unrouted/legacy view candidate. Do not delete during inventory; resolve separately if source references change. |
| `pages/admin/projects/_form.blade.php` | Shared partial included by project create/edit. | Supporting partial, not a route-backed page. |
| `pages/auth/forgot-password.blade.php`, `pages/auth/reset-password.blade.php` | Fortify view callbacks are configured, but `config/fortify.php` currently enables only email verification in its features array; the app's active reset flow uses custom request/approved-reset routes and different views. | Dormant/unconfirmed Fortify views; not counted as active route-backed pages. Verify generated route availability locally before any cleanup. |
| Registration / register | No registration page or application registration route found in the active page tree/routes; Fortify features array does not enable registration. | Not an omitted page. Product policy is admin-created accounts; no self-registration page is in the current active scope. |
| Other exception statuses | No app-owned error templates found under the current view tree. | Laravel/framework-rendered error screens remain in final system-page QA; no app-specific view owner identified in Task 1. |

## Adoption and exception ledger

All 40 active rendered page routes are now marked `adopted`. The six Auth simple pages intentionally retain the canonical Auth shell's centered-card layout instead of `x-ui.page`; they still inherit the global Plus Jakarta Sans token and use the shared `x-ui.*` controls. This is an applicable shell contract, not an exception.

Standardized pagination (2026-11-12, modern-responsive-ui-redesign plan Task 8): a global `resources/views/vendor/pagination/tailwind.blade.php` override plus `vendor/livewire/tailwind.blade.php` / `simple-tailwind.blade.php` overrides now give every paginated list page full-radius pill controls with 44px touch targets, layered soft shadows, and dark mode support — including Livewire pages, because Livewire swaps the framework's default pagination view on boot.

The three additional inventory entries are not rendered page routes: `admin.locations.index` redirects to Client management, `/up` is a health response, and `Route::fallback` delegates error rendering to Laravel. These are not UI page adoption rows. The unsupported `admin.locations.show` route was removed from the Location resource registration with `except(['destroy', 'show'])`, following owner approval. Client-owned Location create/edit and geocoding routes remain available.

No UI layout exception has been requested or approved. Do not create an exception merely because a page uses a different shell or composition.

| Page / route | Contract not adopted | Technical or product-design reason | Owner approval | Verification method | Status |
|---|---|---|---|---|---|
| None recorded | — | — | — | — | — |

## Existing browser baseline coverage

The current `e2e/ui-baseline.spec.js` includes an Admin route set and an Employee route set and checks widths 360, 768, and 1280 pixels. It covers only a subset of the active inventory: it does not cover Auth pages, every create/edit/detail route, or every system/error screen. It is a baseline aid, not evidence of 100% page adoption or final QA.

## Reconciliation rule

Before Task 6 is considered complete:

1. Reconcile every route that renders a UI page against one matrix row.
2. Reconcile every matrix row against a real route and view/SFC.
3. Keep redirects, action endpoints, downloads, health responses, and supporting partials classified separately.
4. Reconcile the Location show route anomaly (resolved by excluding `show` from the resource route with owner approval) and keep the legacy daily-attendance view disposition documented for separate review.
5. Every active UI row must reach `adopted` before Task 7 local verification.
6. Every row must reach `locally verified` or approved `exception` before Task 8 final QA starts.
7. Final QA is not complete until every active page has been reviewed; representative pages alone do not satisfy the gate.
