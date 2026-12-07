# Revisi Client Tahap 1 Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Implement Stage 1 client revisions for SanMal: remove Client/Project/Location master data (hard DB drop), switch attendance to manual Indonesian timezone with raw Excel output, remove employee attendance corrections, require leave attachments, simplify overtime auto-finalization and admin Detail Lembur UX, and unify `Perlu perhatian` into `Perlu ditinjau` with new anomaly detection rules.

**Architecture:** Clean destructive schema cleanup (no production data yet) paired with modular domain updates across `RecordAttendance`, `DailyAttendanceStatusService`, `AttendanceReportBuilder` / `AttendanceReportRowBuilder`, `AdminOvertimeRequestController`, and `AdminDashboardController`. All timestamps stay stored in UTC while session `attendance_date` and Excel output render raw in each session's manual Indonesian timezone (`WIB`/`WITA`/`WIT`) and durations remain UTC-based.

**Tech Stack:** Laravel 13, PHP 8.5, Livewire 4, Flux UI 2, Maatwebsite Excel 4, Pest 5, Larastan/PHPStan, Laravel Pint.

**Spec:** `docs/superpowers/specs/2026-12-08-revisi-client-tahap-1-design.md`

## Global Constraints

- Stack floors: PHP 8.5, Laravel 13, Livewire 4, Flux UI 2, Maatwebsite Excel 4, Pest 5.
- All database timestamps remain stored in UTC; operational timezones are strictly Indonesian (`Asia/Jakarta` / `WIB`, `Asia/Makassar` / `WITA`, `Asia/Jayapura` / `WIT`).
- All user-facing copy and validation messages must be in Bahasa Indonesia matching `GLOSSARY.md`.
- Do NOT modify `composer.json` / `composer.lock` (leave `aldesrahim/laravel-timezone-indonesia` untouched unless explicitly approved later; only remove its usages from application code).
- Do NOT redesign `/admin/rekap-harian` or `/admin/kehadiran` admin correction flows (Stage 2 scope); only remove Client/Project/Location filters/columns and `Perlu perhatian` metric/filter.
- Run `vendor/bin/pint --dirty --format agent` after PHP edits, verify with targeted Pest tests per task, and run full `composer run types:check` + `php artisan test` at the end.
- Note on `phpstan-baseline.neon`: removing classes/methods listed in the baseline may trigger unmatched-ignore notices in PHPStan; trim obsolete baseline entries for deleted files if PHPStan flags them.

## Review Focus

1. **Cross-midnight WIB vs WITA Clock-In date:** Clocking in at `23:30 WIB` (`00:30 WITA` next day) must save `attendance_date` on the WIB date and render on that WIB date in raw Excel — never shifted to WITA next day. *(Pinned in Task 2 & Task 6)*
2. **Non-Indonesian / `UTC` timezone tampering on Clock-In:** Submitting `UTC` or an arbitrary IANA string to `AttendancePage` / `RecordAttendance` must fail with 422 validation error. *(Pinned in Task 2)*
3. **Forgotten Clock-Out closed next morning (24h session):** Closing yesterday's open session today morning must flag yesterday's `attendance_date` as `Perlu ditinjau` (`> 10 jam` regular) AND surface it on Admin Dashboard's monthly `Perlu ditinjau` queue even while today's new session is normal. *(Pinned in Task 7)*
4. **Photo-exception overtime (`start_record_id = null`) after Clock-Out:** Admin `Setujui` action must be blocked/hidden while `final_start_at`/`final_end_at` are null (must enter times via `Koreksi jam lembur` or `Tolak`). *(Pinned in Task 5)*
5. **Timestamp correction on session with `Manual` vs `Actual` overtime:** Admin `correctTimestamp` on `ClockOut` must re-sync `final_end_at` when `finalization_source === Actual`, but must NOT overwrite `Manual` admin-corrected overtime. *(Pinned in Task 5)*

---

## File Structure Overview

- **Task 1 (Drop Client/Project/Location):** Delete 3 migrations + 14 PHP classes + 3 view dirs + 2 Blade components + 1 JS file + 6 dedicated tests; clean `create_attendance_records_table`, `AttendanceRecord`, `AttendanceCorrection`, `AttendanceSessionQuery`, `RecordAttendance`, `ConfirmOvertimeStart`, `AttendancePage`, `AttendanceFilterData`, `AttendanceRecordFilter`, `AdminAttendanceExportController`, `GenerateExportJob`, `AdminDashboardController`, `EmployeeDashboardAggregationService`, `WorkType`, `routes/web.php`, `sidebar.blade.php`, `kehadiran`, `riwayat-absensi`, `DemoDataSeeder`.
- **Task 2 (Manual Timezone):** Update `TimezoneSource`, delete `AttendanceTimezoneResolver`, update `RecordAttendance`, `AttendancePage`, `attendance-page.blade.php`, `DemoDataSeeder`, `AttendanceTimezoneResolutionTest`.
- **Task 3 (Remove Employee Corrections):** Delete 2 controllers, 1 export, 8 approval action classes, `AttendanceCorrectionKind`, `ForgottenAttendanceRules`, `AttendanceCorrectionPolicy` (if unused), 2 view dirs/files, 4 dedicated tests; clean `routes/web.php`, `LeaveRequestController`, `EmployeeLeaveRequestListingService`, `AppSidebarComposer`, `PengajuanListingService`, `AdminPengajuan*`, `DailyAttendanceActivityReadModel`, `AdminDashboardController`, `EmployeeDashboardAggregationService`, `DemoDataSeeder`.
- **Task 4 (Mandatory Leave Attachment):** Update `LeaveRequestController::store`, `pages/employee/permohonan/create.blade.php`, `LeaveRequestWorkflowTest`.
- **Task 5 (Overtime Lifecycle & Detail Lembur UX):** Update `config/attendance.php`, `OvertimeFinalizationSource`, `RecordAttendance`, `DecideOvertimeRequest`, `AdminOvertimeRequestController`, `routes/web.php`, `pages/admin/pengajuan/show/lembur.blade.php`, `EmployeeDashboardAggregationService`, `OvertimeWorkflowTest`, `EmployeeDashboardAggregationServiceTest`.
- **Task 6 (Raw Excel & Timezone Column):** Update `AttendanceReportBuilder`, `AttendanceReportRowBuilder`, `OvertimeActualColumns`, `AttendanceReportSupplementarySheets`, `EmployeeOvertimeExport`, `OvertimeRequestExport`, export controllers & `GenerateExportJob`, export tests.
- **Task 7 (Unify `Perlu Ditinjau` & Anomaly Rules):** Delete `DailyAttendanceAttentionService`, update `DailyAttendanceStatusService`, `DailyAttendanceReportQueryService`, `DailyAttendanceActivityReadModel`, `pages/admin/⚡rekap-harian.blade.php`, `AdminDailyAttendanceController::exportMonth`, `GenerateExportJob`, `AdminDashboardController`, `pages/dashboard.blade.php`, and tests.

---

### Task 1: Remove Master Data Client, Project, and Location (Hard Drop)

**Files:**
- Delete migrations:
  - `database/migrations/2026_10_20_180830_create_clients_table.php`
  - `database/migrations/2026_10_20_180900_create_locations_table.php`
  - `database/migrations/2026_10_20_180911_create_projects_table.php`
- Modify migration: `database/migrations/2026_10_20_180954_create_attendance_records_table.php`
- Delete backend classes:
  - `app/Models/Client.php`, `app/Models/Location.php`, `app/Models/Project.php`
  - `app/Enums/LocationType.php`, `app/Enums/ProjectStatus.php`, `app/Enums/ProjectType.php`, `app/Enums/SnapshotSource.php`
  - `app/Http/Controllers/AdminClientController.php`, `app/Http/Controllers/AdminLocationController.php`, `app/Http/Controllers/AdminLocationGeocodingController.php`, `app/Http/Controllers/AdminProjectController.php`, `app/Http/Controllers/AdminProjectExportController.php`
  - `app/Livewire/Admin/ProjectDirectory.php`
  - `app/Exports/ClientDirectoryExport.php`, `app/Exports/ProjectDirectoryExport.php`
  - `app/Services/Integrations/GoogleMapsUrlResolver.php`, `app/Services/Integrations/LocationAddressGeocoder.php`
  - `app/Services/Reporting/ProjectTimesheetReportBuilder.php`
- Delete views & JS:
  - `resources/views/pages/admin/klien/` (directory)
  - `resources/views/pages/admin/lokasi/` (directory)
  - `resources/views/pages/admin/proyek/` (directory)
  - `resources/views/livewire/admin/project-directory.blade.php`
  - `resources/views/components/admin/location-address-picker.blade.php`
  - `resources/views/components/admin/attendance/project-snapshot-modal.blade.php`
  - `resources/js/components/location-address-picker.js` (and remove its import in `resources/js/app.js` if present)
- Delete obsolete tests:
  - `tests/Feature/AdminClientLocationTest.php`, `tests/Feature/AdminLocationAddressPickerTest.php`, `tests/Feature/AdminLocationRoutesTest.php`, `tests/Feature/AdminProjectTest.php`, `tests/Feature/AttendanceIdentitySnapshotTest.php`, `tests/js/location-address-picker.test.js`
- Modify:
  - `app/Enums/WorkType.php`
  - `app/Models/AttendanceRecord.php`, `app/Models/AttendanceCorrection.php`
  - `app/Queries/Attendance/AttendanceSessionQuery.php`
  - `app/Actions/Attendance/RecordAttendance.php`, `app/Actions/Overtime/ConfirmOvertimeStart.php`
  - `app/Livewire/Employee/AttendancePage.php`, `resources/views/livewire/employee/attendance-page.blade.php`
  - `app/Data/Attendance/AttendanceFilterData.php`, `app/Filters/Attendance/AttendanceRecordFilter.php`
  - `app/Http/Controllers/AdminAttendanceExportController.php`, `app/Jobs/GenerateExportJob.php`
  - `app/Http/Controllers/AdminDashboardController.php`, `app/Services/Employee/EmployeeDashboardAggregationService.php`, `app/Services/Attendance/DailyAttendanceStatusService.php`
  - `app/Services/Reporting/AttendanceReportRowBuilder.php` (remove `$event->project` / `$event->location` references temporarily until Task 6 cleans headings)
  - `routes/web.php`, `resources/views/layouts/app/sidebar.blade.php`
  - `resources/views/pages/admin/⚡kehadiran.blade.php`, `resources/views/pages/employee/riwayat-absensi/index.blade.php`, `resources/views/pages/dashboard.blade.php`
  - `database/seeders/DemoDataSeeder.php`
- Test: `tests/Feature/EmployeeAttendancePageTest.php`, `tests/Feature/AttendancePagesTest.php`, `tests/Feature/DemoDataSeederTest.php`

**Interfaces:**
- Produces:
  - `WorkType::Onsite->label(): string` returns `'Onsite'` (`WorkType::Office->label()` returns `'Kantor'`).
  - `RecordAttendance::handle(Employee $employee, AttendanceType $type, ?WorkType $workType, ?float $latitude, ?float $longitude, ?float $accuracy, UploadedFile $selfie, ?string $addressSnapshot = null, ?CarbonInterface $capturedAt = null): AttendanceRecord` (no `$locationId`, no `$projectId`).
  - `AttendanceFilterData::__construct(?string $from = null, ?string $to = null, ?int $employeeId = null, ?string $search = null, ?string $attendanceType = null, ?string $workType = null)`.
  - `AttendanceSessionQuery` exposes only `openSession()`, `hasActiveSession()`, `hasClockInOnDate()` (no `availableProjects()`, no `officeLocations()`).
  - Routes `/admin/klien*`, `/admin/lokasi*`, `/admin/proyek*` return 404.

- [ ] **Step 1: Write failing tests for Client/Project/Location removal & simplified attendance**

Add assertions in `tests/Feature/EmployeeAttendancePageTest.php` (or a new test `tests/Feature/MasterDataRemovalTest.php`):
```php
test('client, location, and project routes return 404 and are absent from sidebar', function () {
    $admin = createAdminUser();
    $this->actingAs($admin)->get('/admin/klien')->assertNotFound();
    $this->actingAs($admin)->get('/admin/lokasi')->assertNotFound();
    $this->actingAs($admin)->get('/admin/proyek')->assertNotFound();
    $this->actingAs($admin)->get('/dashboard')
        ->assertDontSee('Klien & Lokasi')
        ->assertDontSee('Proyek');
});

test('employee can clock in for office or onsite without location or project', function () {
    // ClockIn with WorkType::Office succeeds with no location/project columns
    // ClockIn with WorkType::Onsite succeeds with no location/project columns
    expect(WorkType::Onsite->label())->toBe('Onsite');
    expect(Schema::hasTable('clients'))->toBeFalse();
    expect(Schema::hasTable('locations'))->toBeFalse();
    expect(Schema::hasTable('projects'))->toBeFalse();
    expect(Schema::hasColumns('attendance_records', ['location_id', 'project_id', 'client_code_snapshot', 'snapshot_source']))->toBeFalse();
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --compact tests/Feature/MasterDataRemovalTest.php`
Expected: FAIL (routes return 200, tables/columns still exist, `WorkType::Onsite->label()` is `'Onsite (Proyek)'`).

- [ ] **Step 3: Delete Client/Project/Location migrations, classes, views, JS, and obsolete tests**

1. Delete the 3 migrations and remove `location_id`, `project_id`, `client_code_snapshot`, `client_name_snapshot`, `project_code_snapshot`, `project_name_snapshot`, `location_name_snapshot`, `snapshot_source` from `database/migrations/2026_10_20_180954_create_attendance_records_table.php` (both `attendance_records` and `attendance_corrections`).
2. Delete all listed models, enums, controllers, Livewire, exports, services, views, JS, and dedicated tests. Check `resources/js/app.js` and `vite.config.js` to drop any import of `location-address-picker.js`.
3. Update `WorkType::Onsite->label()` to `'Onsite'`.

- [ ] **Step 4: Clean all remaining references in attendance, filters, views, routes, and seeder**

1. `AttendanceRecord` & `AttendanceCorrection`: remove `location_id`, `project_id`, snapshot columns from `#[Fillable]`, casts, PHPDocs, and `location()` / `project()` relations.
2. `AttendanceSessionQuery`: remove `availableProjects()`, `officeLocations()`, and eager loads of `location`/`project`.
3. `RecordAttendance::handle()`: remove `$locationId`, `$projectId`, `resolveTarget()`, and `$identitySnapshot`; require `$workType !== null` on `ClockIn` (else fail `'workType' => 'Jenis lokasi kerja wajib dipilih.'`).
4. `ConfirmOvertimeStart`: remove `location_id`, `project_id`, and identity snapshot copying.
5. `AttendancePage` & `attendance-page.blade.php`: remove `$locationId`, `$projectId`, `officeLocations()`, `projects()`, `attendancePlace()`, `confirmPlace()` (or return `$workType->label()`); remove location/project dropdowns from the Clock-In form.
6. `AttendanceFilterData`, `AttendanceRecordFilter`, `AdminAttendanceExportController`, `GenerateExportJob` (remove `'project_timesheet'` branch & `ProjectTimesheetReportBuilder` injection), `pages/admin/⚡kehadiran.blade.php`: remove `clientId`, `locationId`, `projectId` properties, filter inputs, eager loads, and table columns.
7. `routes/web.php`: remove `admin.klien.*`, `admin.lokasi.*`, `admin.proyek.*` routes and unused controller imports.
8. `sidebar.blade.php`: remove `Proyek` and `Klien & Lokasi` sidebar items.
9. `AdminDashboardController`, `EmployeeDashboardAggregationService`, `DailyAttendanceStatusService`, `AttendanceReportRowBuilder`, `pages/employee/riwayat-absensi/index.blade.php`, `DemoDataSeeder`: remove all `Client`/`Project`/`Location` queries, eager loads, and references. Keep `ApproveForgotFullDay` / `AttendanceCorrectionController` compiling temporarily (removed in Task 3) by dropping their `location_id`/`project_id`/`snapshot_source` writes.
10. Update `tests/Feature/EnumProductionReadinessTest.php` and any remaining tests referencing `Client`, `Location`, or `Project` factories/models so they no longer break.

- [ ] **Step 5: Run tests & Pint to verify Task 1**

Run: `vendor/bin/pint --dirty --format agent`
Run: `php artisan test --compact tests/Feature/MasterDataRemovalTest.php tests/Feature/EmployeeAttendancePageTest.php tests/Feature/AttendancePagesTest.php tests/Feature/DemoDataSeederTest.php tests/Feature/EnumProductionReadinessTest.php`
Expected: PASS

- [ ] **Step 6: Commit Task 1**

```bash
git add -A
git commit -m "refactor: remove client, project, and location master data"
```

---

### Task 2: Manual Indonesian Timezone on Clock-In & Remove GPS Timezone Resolver

**Files:**
- Delete: `app/Services/Attendance/AttendanceTimezoneResolver.php`
- Modify:
  - `app/Enums/TimezoneSource.php`
  - `app/Actions/Attendance/RecordAttendance.php`
  - `app/Livewire/Employee/AttendancePage.php`
  - `resources/views/livewire/employee/attendance-page.blade.php`
  - `app/Services/Attendance/DailyAttendanceStatusService.php` (remove `TimezoneSource::Fallback` reference)
  - `database/seeders/DemoDataSeeder.php` (use `TimezoneSource::Manual` on Clock-In)
- Test: `tests/Feature/AttendanceTimezoneResolutionTest.php`

**Interfaces:**
- Consumes: Task 1's `RecordAttendance::handle()` without `$locationId`/`$projectId`.
- Produces:
  - `TimezoneSource` cases: `Legacy`, `Manual` (`'manual'`, label `'Pilihan manual'`), `SessionAnchor`, `Correction`.
  - `RecordAttendance::handle(Employee $employee, AttendanceType $type, ?WorkType $workType, ?float $latitude, ?float $longitude, ?float $accuracy, UploadedFile $selfie, ?string $addressSnapshot = null, ?CarbonInterface $capturedAt = null, ?AppTimezone $timezone = null): AttendanceRecord` — validates on `ClockIn` that `$timezone` (defaulting to `AppTimezone::Wita` only if explicitly null in internal callers, or rejecting `AppTimezone::Utc`) is in `AppTimezone::indonesian()`, stores `timezone_source = TimezoneSource::Manual`, and derives `attendance_date` from `$now->copy()->setTimezone($timezone->value)->toDateString()`.
  - `AttendancePage` exposes `public string $timezone = AppTimezone::Wita->value;` validated against `AppTimezone::indonesianValues()` on `ClockIn`.

- [ ] **Step 1: Rewrite `tests/Feature/AttendanceTimezoneResolutionTest.php` with failing tests for manual timezone**

Cover:
1. Employee Clock-In with `WIB` (`Asia/Jakarta`), `WITA` (`Asia/Makassar`), or `WIT` (`Asia/Jayapura`) stores chosen `timezone` and `TimezoneSource::Manual`.
2. **Review Focus #1 (Cross-midnight):** At `2026-12-08 16:30:00 UTC` (`23:30 WIB` on Dec 8 = `00:30 WITA` on Dec 9), Clock-In with `WIB` stores `attendance_date = '2026-12-08'`; Clock-In with `WITA` stores `attendance_date = '2026-12-09'`.
3. **Review Focus #2 (UTC/invalid tampering):** Submitting `timezone = 'UTC'` or `'America/New_York'` on `AttendancePage` or `RecordAttendance` throws `ValidationException` on `timezone` (422).
4. Clock-Out and `ConfirmOvertimeStart` inherit `$open->timezone` with `TimezoneSource::SessionAnchor` regardless of any timezone property change.
5. `AttendancePage` renders timezone selector with `WIB`, `WITA`, `WIT` options defaulting to `Asia/Makassar` (`WITA`) in Clock-In mode and displays selected timezone abbreviation in confirm modal.

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --compact tests/Feature/AttendanceTimezoneResolutionTest.php`
Expected: FAIL (`TimezoneSource::Manual` undefined / `AttendanceTimezoneResolver` still forcing `OfficeFixed` or GPS).

- [ ] **Step 3: Update `TimezoneSource`, delete `AttendanceTimezoneResolver`, and update `RecordAttendance` & `AttendancePage`**

1. Update `app/Enums/TimezoneSource.php`: remove `OfficeFixed`, `GpsResolved`, `Fallback`; add `case Manual = 'manual';` with label `'Pilihan manual'`.
2. Delete `app/Services/Attendance/AttendanceTimezoneResolver.php` (do NOT modify `composer.json`).
3. Update `RecordAttendance`: remove `AttendanceTimezoneResolver` dependency; accept `?AppTimezone $timezone = null`; on `ClockIn`, resolve `$selectedTimezone = $timezone ?? AppTimezone::Wita`, fail validation `'timezone' => 'Zona waktu harus dipilih dari WIB, WITA, atau WIT.'` if `! in_array($selectedTimezone, AppTimezone::indonesian(), true)`, store `timezone = $selectedTimezone->value`, `timezone_source = TimezoneSource::Manual`, `attendance_date = $now->copy()->setTimezone($selectedTimezone->value)->toDateString()`.
4. Update `AttendancePage` (`public string $timezone = AppTimezone::Wita->value;`, validate `'timezone' => ['required', 'string', Rule::in(AppTimezone::indonesianValues())]` on `ClockIn`, pass `timezone: AppTimezone::tryFrom($this->timezone)` to `RecordAttendance::handle()`, compute `hasClockInToday` using `$this->timezone` or open session timezone) and `resources/views/livewire/employee/attendance-page.blade.php` (add `<x-ui.select>` or radio pills for `WIB` / `WITA` / `WIT` on Clock-In + show timezone in confirmation modal).
5. Remove `TimezoneSource::Fallback` branch in `DailyAttendanceStatusService.php` and update `DemoDataSeeder.php` to use `TimezoneSource::Manual`.

- [ ] **Step 4: Run tests & Pint to verify Task 2**

Run: `vendor/bin/pint --dirty --format agent`
Run: `php artisan test --compact tests/Feature/AttendanceTimezoneResolutionTest.php tests/Feature/EmployeeAttendancePageTest.php tests/Unit/DailyAttendanceStatusServiceTest.php`
Expected: PASS

- [ ] **Step 5: Commit Task 2**

```bash
git add -A
git commit -m "feat: switch attendance clock-in to manual Indonesian timezone selection"
```

---

### Task 3: Remove Employee Attendance Correction Requests

**Files:**
- Delete backend classes:
  - `app/Http/Controllers/AttendanceCorrectionController.php`
  - `app/Http/Controllers/Admin/Pengajuan/AdminAttendanceCorrectionController.php`
  - `app/Exports/AttendanceCorrectionExport.php`
  - `app/Actions/Attendance/ApproveAttendanceCorrection.php`, `ApproveTimeCorrection.php`, `ApproveForgotClockOut.php`, `ApproveForgotFullDay.php`, `ApproveForgotOvertimeStart.php`, `AttendanceCorrectionHandler.php`, `AttendanceCorrectionOutcome.php`, `ResolvesCorrectionAnchor.php`
  - `app/Enums/AttendanceCorrectionKind.php`
  - `app/Support/Attendance/ForgottenAttendanceRules.php`
  - `app/Policies/AttendanceCorrectionPolicy.php` (verify via grep that no `authorize(..., AttendanceCorrection)` call remains; `AdminDailyAttendanceController::correctTimestamp` uses `AttendanceRecordPolicy::correctTimestamp`)
- Delete views & obsolete tests:
  - `resources/views/pages/employee/koreksi-absensi/` (directory)
  - `resources/views/pages/admin/pengajuan/show/koreksi-absensi.blade.php`
  - `tests/Feature/AttendanceCorrectionPrefillTest.php`, `tests/Feature/AttendanceCorrectionWorkflowTest.php`, `tests/Feature/AttendanceForgotClockOutActiveSessionTest.php`, `tests/Feature/AttendanceOvertimeStartCorrectionTest.php`
- Modify:
  - `routes/web.php`
  - `app/Http/Controllers/LeaveRequestController.php`
  - `app/Services/Employee/EmployeeLeaveRequestListingService.php`
  - `app/View/Composers/AppSidebarComposer.php`
  - `app/Services/Admin/PengajuanListingService.php`
  - `app/Http/Controllers/Admin/Pengajuan/AdminPengajuanDispatchController.php`
  - `app/Http/Controllers/Admin/Pengajuan/AdminPengajuanExportController.php`
  - `app/Http/Controllers/Admin/Pengajuan/AdminPengajuanTabRedirectController.php`
  - `app/Livewire/Admin/Forms/PengajuanFilterForm.php`
  - `app/Http/Controllers/AdminDashboardController.php`, `app/Services/Employee/EmployeeDashboardAggregationService.php`
  - `app/Services/Reporting/DailyAttendanceActivityReadModel.php` (remove `admin.koreksi-absensi.show` link & employee request rows)
  - `app/Models/AttendanceCorrection.php` (keep model for admin direct `correctTimestamp`, drop `kind` enum cast if `AttendanceCorrectionKind` deleted)
  - `resources/views/livewire/admin/pengajuan/index.blade.php`
  - `resources/views/pages/employee/permohonan/index.blade.php`, `resources/views/pages/employee/riwayat-absensi/index.blade.php`, `resources/views/pages/dashboard.blade.php`
  - `database/seeders/DemoDataSeeder.php`
- Test: `tests/Feature/RequestCenterTest.php`, `tests/Feature/AttendanceTimestampCorrectionTest.php`, `tests/Feature/AppSidebarComposerTest.php`

**Interfaces:**
- Produces:
  - `PengajuanListingService::VALID_TABS = ['permohonan', 'lembur', 'reset-password']`.
  - `LeaveRequestController::TYPES = ['izin', 'sakit', 'cuti', 'lembur']`.
  - Routes `/koreksi-absensi/*` and `/admin/koreksi-absensi/*` return 404.
  - Admin direct timestamp correction (`POST /admin/kehadiran/{record}/koreksi-waktu`) continues working via `AttendanceCorrection` & `AttendanceCorrectionSideEffects`.

- [ ] **Step 1: Write failing tests proving employee correction paths are removed while admin `correctTimestamp` stays functional**

In `tests/Feature/RequestCenterTest.php` (or new `tests/Feature/EmployeeCorrectionRemovalTest.php`):
```php
test('employee attendance correction routes and admin pengajuan tab are removed', function () {
    $employee = createEmployeeUser();
    $admin = createAdminUser();

    $this->actingAs($employee)->get('/koreksi-absensi/buat')->assertNotFound();
    $this->actingAs($employee)->post('/koreksi-absensi', [])->assertNotFound();
    $this->actingAs($admin)->get('/admin/koreksi-absensi')->assertNotFound();
    $this->actingAs($admin)->get('/admin/pengajuan/ekspor?type=koreksi-absensi')->assertSessionHasErrors('type');
    $this->actingAs($admin)->get('/admin/pengajuan')
        ->assertOk()
        ->assertDontSee('Koreksi Absensi');
    $this->actingAs($employee)->get('/permohonan')
        ->assertOk()
        ->assertDontSee('Koreksi Absensi');
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --compact tests/Feature/EmployeeCorrectionRemovalTest.php`
Expected: FAIL (routes still exist and UI still shows `Koreksi Absensi`).

- [ ] **Step 3: Delete employee correction classes, views, routes, and clean all references**

1. Delete all listed controllers, actions, export, enum, rule helper, views, and dedicated tests. Grep for `AttendanceCorrectionPolicy` and delete it if unused (unregister from `AppServiceProvider` if registered).
2. Remove `koreksi-absensi.*` and `admin.koreksi-absensi.*` routes from `routes/web.php`.
3. Update `PengajuanListingService`, `AdminPengajuanDispatchController`, `AdminPengajuanExportController`, `AdminPengajuanTabRedirectController`, `PengajuanFilterForm`, and `resources/views/livewire/admin/pengajuan/index.blade.php` to support strictly `['permohonan', 'lembur', 'reset-password']`.
4. Update `LeaveRequestController`, `EmployeeLeaveRequestListingService`, `AppSidebarComposer`, `pages/employee/permohonan/index.blade.php`, `pages/employee/riwayat-absensi/index.blade.php` (remove any "Ajukan koreksi" button/links).
5. Update `AdminDashboardController`, `EmployeeDashboardAggregationService`, `pages/dashboard.blade.php`, `DailyAttendanceActivityReadModel` (remove `AttendanceCorrection` pending request rows and `route('admin.koreksi-absensi.show', ...)` call), `AttendanceCorrection` model (drop `kind` enum cast), `AdminDailyAttendanceController::correctTimestamp` (remove the obsolete "cancel pending employee corrections" loop if no employee pending corrections can exist, or keep safe), and `DemoDataSeeder`.

- [ ] **Step 4: Run tests & Pint to verify Task 3**

Run: `vendor/bin/pint --dirty --format agent`
Run: `php artisan test --compact tests/Feature/EmployeeCorrectionRemovalTest.php tests/Feature/RequestCenterTest.php tests/Feature/AttendanceTimestampCorrectionTest.php tests/Feature/AppSidebarComposerTest.php tests/Feature/DailyAttendanceActivityReadModelTest.php`
Expected: PASS

- [ ] **Step 5: Commit Task 3**

```bash
git add -A
git commit -m "refactor: remove employee self-service attendance correction workflow"
```

---

### Task 4: Require Attachment for All Leave Requests (Sakit, Cuti, Izin)

**Files:**
- Modify:
  - `app/Http/Controllers/LeaveRequestController.php:103-119`
  - `resources/views/pages/employee/permohonan/create.blade.php:106-121`
- Test: `tests/Feature/LeaveRequestWorkflowTest.php`

**Interfaces:**
- Produces: `POST /permohonan` requires `attachment` (`required|file|mimes:jpg,jpeg,png,pdf|max:1024`) with error `'attachment.required' => 'Lampiran wajib diunggah.'` for every `LeaveType` (Sakit, Cuti, Izin).

- [ ] **Step 1: Write failing tests in `tests/Feature/LeaveRequestWorkflowTest.php`**

Add test asserting submitting Izin, Sakit, and Cuti without `attachment` fails validation on `attachment` with `'Lampiran wajib diunggah.'`, while submitting with a valid PDF/JPG/PNG (`<= 1024 KB`) succeeds, and `GET /permohonan/buat` renders `'Lampiran (wajib)'` with `required` attribute.

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --compact tests/Feature/LeaveRequestWorkflowTest.php`
Expected: FAIL (submission without attachment currently succeeds).

- [ ] **Step 3: Enforce mandatory attachment in controller and Blade view**

1. In `LeaveRequestController::store()`: change `'attachment'` rule from `'nullable'` to `'required'` and add `'attachment.required' => 'Lampiran wajib diunggah.'`.
2. In `resources/views/pages/employee/permohonan/create.blade.php`: change label to `__('Lampiran (wajib)')`, description to `__('Wajib untuk semua permohonan Izin, Sakit, atau Cuti. Format JPG, PNG, atau PDF. Ukuran maksimal 1 MB.')`, and add `required` attribute to `<x-ui.input name="attachment" ... required />`.
3. Update existing tests in `tests/Feature/LeaveRequestWorkflowTest.php` (and any other feature tests hitting `permohonan.store`) to attach `UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf')` when testing happy-path leave creation.

- [ ] **Step 4: Run tests & Pint to verify Task 4**

Run: `vendor/bin/pint --dirty --format agent`
Run: `php artisan test --compact tests/Feature/LeaveRequestWorkflowTest.php`
Expected: PASS

- [ ] **Step 5: Commit Task 4**

```bash
git add -A
git commit -m "feat: require attachment for all leave, sick, and permission requests"
```

---

### Task 5: Simplify Overtime Lifecycle, Auto-Finalization & Detail Lembur Admin UX

**Files:**
- Modify:
  - `config/attendance.php`
  - `app/Enums/OvertimeFinalizationSource.php`
  - `app/Actions/Attendance/RecordAttendance.php`
  - `app/Actions/Overtime/DecideOvertimeRequest.php`
  - `app/Http/Controllers/Admin/Pengajuan/AdminOvertimeRequestController.php`
  - `app/Services/Employee/EmployeeDashboardAggregationService.php`
  - `routes/web.php`
  - `resources/views/pages/admin/pengajuan/show/lembur.blade.php`
  - `resources/views/pages/dashboard.blade.php` (employee monthly overtime label: *"tercatat bulan ini"*)
- Test: `tests/Feature/OvertimeWorkflowTest.php`, `tests/Unit/EmployeeDashboardAggregationServiceTest.php`, `tests/Feature/AttendanceTimestampCorrectionTest.php`

**Interfaces:**
- Produces:
  - `config/attendance.php` keys:
    - `'open_session_threshold_hours' => (int) env('ATTENDANCE_OPEN_SESSION_THRESHOLD_HOURS', 12)`
    - `'max_regular_session_hours' => (int) env('ATTENDANCE_MAX_REGULAR_SESSION_HOURS', 10)`
    - `'max_overtime_session_hours' => (int) env('ATTENDANCE_MAX_OVERTIME_SESSION_HOURS', 16)`
    - `'min_session_duration_minutes' => (int) env('ATTENDANCE_MIN_SESSION_DURATION_MINUTES', 60)`
    - `'max_overtime_duration_hours' => (int) env('ATTENDANCE_MAX_OVERTIME_DURATION_HOURS', 4)`
  - `OvertimeFinalizationSource` cases: `Actual`, `Manual` (no `Scheduled`).
  - On `RecordAttendance` Clock-Out with `$overtime->start_record_id !== null`: sets `final_start_at`, `final_end_at`, `finalization_source = Actual`, `finalized_at = $now`, `finalized_by = null`, and sets `state = NeedsReview` if `approval_status === Rejected` OR duration `> config('attendance.max_overtime_duration_hours') * 60` minutes; otherwise `state = Completed`.
  - New route `POST admin/lembur/{overtimeRequest}/konfirmasi-aktual` (`admin.lembur.confirm-actual`) → `AdminOvertimeRequestController::confirmActual()`.
  - `POST admin/lembur/{overtimeRequest}/finalisasi` (`admin.lembur.finalize`) accepts manual correction (`final_start_local`, `final_end_local`, `finalization_reason` min:5), rejects `Rejected`/`Cancelled`/unclosed sessions, sets `approval_status = Approved`, `state = Completed`, `finalization_source = Manual`.
  - `POST admin/lembur/{overtimeRequest}/keputusan` (`admin.lembur.decide`): requires `decision_note` (`min:5`) when `decision === 'rejected'`; blocks `decision === 'approved'` when `clock_out_record_id !== null && ($final_start_at === null || $final_end_at === null)`.

- [ ] **Step 1: Write failing tests covering the simplified overtime lifecycle and Review Focus #4 & #5**

In `tests/Feature/OvertimeWorkflowTest.php`, `tests/Unit/EmployeeDashboardAggregationServiceTest.php`, and `tests/Feature/AttendanceTimestampCorrectionTest.php`:
1. Clock-Out after `overtime_start` auto-populates `final_start_at`, `final_end_at`, `finalization_source = Actual`, `finalized_at` (with `finalized_by = null`) even while `approval_status = Pending`.
2. Pre-approved overtime finishing at `4h 30m` (`> 4h`) transitions to `state = OvertimeState::NeedsReview` on Clock-Out; admin calling `admin.lembur.confirm-actual` transitions it to `Completed` and writes `AuditLog`.
3. **Review Focus #4 (Photo-exception guard):** Photo-exception overtime after Clock-Out (`start_record_id = null`, `final_start_at = null`) rejects `Setujui` (`decision = approved`) with 422, allows `Tolak` (requiring `decision_note` min:5), and allows `Koreksi jam lembur` (`admin.lembur.finalize`) which sets times + `Approved` + `Completed`.
4. **Immutable `Rejected`:** Calling `admin.lembur.finalize` on an already-`Rejected` overtime returns 422.
5. **Reject requires reason:** Calling `admin.lembur.decide` with `decision = rejected` and empty/short `decision_note` fails validation.
6. **Review Focus #5 (Manual vs Actual timestamp sync):** Admin `correctTimestamp` on `ClockOut` updates `final_end_at` when `finalization_source === Actual`, and leaves `final_end_at` unchanged when `finalization_source === Manual`.
7. **Employee Dashboard alignment:** `EmployeeDashboardAggregationService` includes auto-finalized `Pending` overtime in `monthly.overtimeMinutes` and excludes `Rejected`/`Cancelled`.
8. **Detail Lembur UI:** Renders primary `Setujui` + `Tolak` buttons when `Pending` (and hides `Setujui` on photo-exception without times), renders `Koreksi jam lembur` trigger (not inline uncollapsed form), omits `"Waktu selesai terjadwal (data lama)"` and `"Finalisasi rentang lembur"` card.

- [ ] **Step 2: Run tests to verify they fail**

Run: `php artisan test --compact tests/Feature/OvertimeWorkflowTest.php tests/Unit/EmployeeDashboardAggregationServiceTest.php`
Expected: FAIL

- [ ] **Step 3: Implement config, enum, actions, controller, dashboard aggregation, and Detail Lembur UX**

1. Update `config/attendance.php` with the 5 thresholds (remove `allow_forgot_clock_out_when_active`).
2. Remove `case Scheduled` from `app/Enums/OvertimeFinalizationSource.php` and clean any reference to `OvertimeFinalizationSource::Scheduled` (including `EmployeeDashboardAggregationService::overtimeInterval()` and `DemoDataSeeder`).
3. Update `RecordAttendance::handle()` Clock-Out block to load `$overtime->startRecord` and auto-populate `final_start_at`, `final_end_at`, `finalization_source = OvertimeFinalizationSource::Actual`, `finalized_at = $now`, and compute `state = NeedsReview` when `Rejected` or duration `> config('attendance.max_overtime_duration_hours') * 60` minutes.
4. Update `DecideOvertimeRequest::handle()` & `AdminOvertimeRequestController::decide()`:
   - Require `decision_note` (`required_if:decision,rejected`, `min:5`, `max:2000`) when rejecting.
   - Guard against approving a photo-exception overtime that has closed (`clock_out_record_id !== null`) without `final_start_at`/`final_end_at` (abort 422 with message instructing admin to use `Koreksi jam lembur`).
   - When approving a completed overtime in `NeedsReview` that has valid `final_start_at`/`final_end_at`, set `state = Completed`.
   - Notify `$locked->employee->user` via `OvertimeScheduleNotification` (or existing decision notification pattern).
5. Add `AdminOvertimeRequestController::confirmActual()` + route `admin.lembur.confirm-actual`: requires `approval_status === Approved`, `state === NeedsReview`, valid `final_start_at < final_end_at`, non-self, transitions `state = Completed`, logs `overtime.actual_confirmed`, notifies employee.
6. Refactor `AdminOvertimeRequestController::finalize()` to manual-only correction: validate `final_start_local`, `final_end_local`, `finalization_reason` (`required|string|min:5|max:2000`); abort 422 if `Rejected`, `Cancelled`, or `clock_out_record_id === null`; set `approval_status = Approved`, `decided_by`/`decided_at` (if null), `state = Completed`, `finalization_source = Manual`, `final_start_at`, `final_end_at`, `finalized_by`, `finalized_at`, `AuditLog`, notify employee.
7. Update `EmployeeDashboardAggregationService::forEmployee()`: change overtime query from `where('approval_status', OvertimeApprovalStatus::Approved)` to `where('approval_status', '!=', OvertimeApprovalStatus::Rejected)->where('state', '!=', OvertimeState::Cancelled)` and update `overtimeInterval()` so `Manual` uses `final_start_at`/`final_end_at` even without `startRecord` (photo exception!). Update employee dashboard view copy from `"disetujui bulan ini"` to `"tercatat bulan ini"`.
8. Redesign `resources/views/pages/admin/pengajuan/show/lembur.blade.php` with Flux modals:
   - Single summary card **"Waktu Lembur Tercatat di Rekap"** showing raw range in `$overtimeRequest->timezone` + `AppTimezone::abbreviationFor($overtimeRequest->timezone)` + duration + source + Excel note.
   - Panel **Aksi Admin**:
     - Primary side-by-side **`Setujui`** & **`Tolak`** buttons (when `Pending`, hiding `Setujui` with hint if photo-exception lacks times), each triggering a Flux confirmation modal.
     - **`Konfirmasi sesuai aktual`** button + confirmation modal (when `Approved` & `NeedsReview` with valid final times).
     - Secondary **`Koreksi jam lembur`** button (when `clock_out_record_id !== null && !Cancelled && !Rejected`) opening a 2-step Alpine + Flux modal (Step 1: edit start/end + reason min 5; Step 2: Before → After summary + submit).
     - Conditional **`Beri pengecualian tanpa foto`** button + confirmation modal (when `Scheduled`/`AwaitingPhoto` & `start_record_id === null`).

- [ ] **Step 4: Run tests & Pint to verify Task 5**

Run: `vendor/bin/pint --dirty --format agent`
Run: `php artisan test --compact tests/Feature/OvertimeWorkflowTest.php tests/Unit/EmployeeDashboardAggregationServiceTest.php tests/Feature/AttendanceTimestampCorrectionTest.php tests/Feature/EnumProductionReadinessTest.php`
Expected: PASS

- [ ] **Step 5: Commit Task 5**

```bash
git add -A
git commit -m "feat: auto-finalize overtime on clock-out and redesign detail lembur admin UX"
```

---

### Task 6: Raw Excel Exports with Explicit Timezone Column (`WIB`/`WITA`/`WIT`)

**Files:**
- Modify:
  - `app/Services/Reporting/AttendanceReportBuilder.php`
  - `app/Services/Reporting/AttendanceReportRowBuilder.php`
  - `app/Support/Reporting/OvertimeActualColumns.php`
  - `app/Services/Reporting/AttendanceReportSupplementarySheets.php`
  - `app/Exports/EmployeeOvertimeExport.php`
  - `app/Exports/OvertimeRequestExport.php`
  - `app/Http/Controllers/AdminAttendanceExportController.php`
  - `app/Http/Controllers/AdminDailyAttendanceController.php` (`exportMonth`)
  - `app/Http/Controllers/AttendanceHistoryController.php` (`export`)
  - `app/Jobs/GenerateExportJob.php`
  - `app/Filters/Attendance/AttendanceRecordFilter.php` (`apply()` uses `AttendanceDateFilter::apply($query, ...)` when `$reportingTimezone === null`)
- Test: `tests/Feature/AttendanceXlsxExportTest.php`, `tests/Feature/Employee/AttendanceHistoryExportTest.php`, `tests/Feature/ReportingTimezoneTest.php`, `tests/Feature/ExportSuiteEnhancementsTest.php`, `tests/Feature/GenerateExportJobTest.php`

**Interfaces:**
- Consumes: Task 2 manual timezone on `AttendanceRecord`, Task 5 auto-finalized `OvertimeRequest`.
- Produces:
  - `AttendanceReportBuilder::SUMMARY_HEADINGS` has no `(WITA)` suffixes, no Client/Project/Location/Sumber Data Administrasi columns, and includes `'Zona Waktu'` (`WIB`/`WITA`/`WIT`).
  - `AttendanceReportBuilder::build()` passes `$reportingTimezone = null` by default (raw `attendance_date` grouping) and `finalOvertimeMinutes()` counts all overtime where `final_start_at < final_end_at`, `approval_status !== Rejected`, `state !== Cancelled`.
  - `AttendanceReportRowBuilder` formats every event timestamp in `$event->timezone` (raw), populates `'Zona Waktu'` via `AppTimezone::abbreviationFor()`, and computes `'Total Durasi'` from UTC `effectiveRecordedAt()`.
  - `OvertimeActualColumns::HEADINGS = ['Sumber Finalisasi', 'Mulai Aktual', 'Selesai Aktual', 'Dikoreksi (Ya/Tidak)']` formatted in `$overtime->timezone`.
  - `AttendanceReportSupplementarySheets`, `EmployeeOvertimeExport`, `OvertimeRequestExport`: include `'Zona Waktu'` column, no `(WITA)` suffixes; standalone exports keep `Rejected` rows visible with `Durasi Final = '-'` and excluded from totals; `EmployeeOvertimeExport` total row sums non-`Rejected`/non-`Cancelled` auto-finalized & approved rows (`'TOTAL LEMBUR TERCATAT'`).

- [ ] **Step 1: Write failing export assertions (including Review Focus #1 cross-midnight raw date & Pending/Rejected overtime)**

Update/add tests in `tests/Feature/ReportingTimezoneTest.php` and `tests/Feature/AttendanceXlsxExportTest.php`:
1. Employee with `WIB` Clock-In `2026-12-08 08:00 WIB` and Clock-Out `17:00 WIB` exports as `08:00:00` / `17:00:00`, `Zona Waktu = 'WIB'`, `Total Durasi = '9j 0m'` (NOT converted to `09:00` WITA).
2. **Review Focus #1 (Cross-midnight in Excel):** `2026-12-08 23:30 WIB` (`00:30 WITA` Dec 9) exports under `Tanggal Laporan = 2026-12-08` with `Zona Waktu = 'WIB'`.
3. Summary & detail sheets contain zero Client/Project/Location/`(WITA)` columns.
4. Auto-finalized `Pending` overtime appears in `Total Lembur Final` and sheet `Lembur` (with `Status Persetujuan = 'Menunggu'`), while `Rejected` overtime is excluded from `Total Lembur Final` and sheet `Lembur`, and displays `Durasi Final = '-'` in `EmployeeOvertimeExport` / `OvertimeRequestExport`.

- [ ] **Step 2: Run tests to verify they fail**

Run: `php artisan test --compact tests/Feature/ReportingTimezoneTest.php tests/Feature/AttendanceXlsxExportTest.php`
Expected: FAIL

- [ ] **Step 3: Refactor report builders, row builders, overtime exports, and export controllers**

1. Update `AttendanceReportBuilder`: remove Client/Project/Location/Sumber Data Administrasi & `(WITA)` from `SUMMARY_HEADINGS` & `allDetailHeadings()`, add `'Zona Waktu'`; pass `$reportingTimezone` as-is (`null` by default, do NOT coalesce `??= self::timezone()` for date grouping); update `finalOvertimeMinutes()` to filter `approval_status != Rejected` & `state != Cancelled`.
2. Update `AttendanceReportRowBuilder`: replace `$this->wita(...)` with per-event local timezone helper `$this->eventLocal($event, $time)` using `$event->timezone`; remove `administrativeContext()`; populate `'Zona Waktu'` from unique `AppTimezone::abbreviationFor($event->timezone)` values.
3. Update `OvertimeActualColumns`, `AttendanceReportSupplementarySheets`, `EmployeeOvertimeExport`, `OvertimeRequestExport`: raw `$overtime->timezone`, `'Zona Waktu'` column, no `(WITA)`, `Rejected`/`Cancelled` excluded from duration/totals (shown with `'-'` in standalone history exports).
4. Update `AdminAttendanceExportController`, `AdminDailyAttendanceController::exportMonth`, `AttendanceHistoryController::export`, `GenerateExportJob`, and `AttendanceRecordFilter::apply()` to pass/respect `reportingTimezone: null` (use `AttendanceDateFilter::apply()` when `null`).

- [ ] **Step 4: Run export tests & Pint to verify Task 6**

Run: `vendor/bin/pint --dirty --format agent`
Run: `php artisan test --compact tests/Feature/ReportingTimezoneTest.php tests/Feature/AttendanceXlsxExportTest.php tests/Feature/Employee/AttendanceHistoryExportTest.php tests/Feature/ExportSuiteEnhancementsTest.php tests/Feature/GenerateExportJobTest.php`
Expected: PASS

- [ ] **Step 5: Commit Task 6**

```bash
git add -A
git commit -m "feat: output raw event times with explicit timezone column in Excel exports"
```

---

### Task 7: Unify `Perlu Ditinjau`, Anomaly Detection Rules & Remove `Perlu Perhatian`

**Files:**
- Delete: `app/Services/Attendance/DailyAttendanceAttentionService.php`
- Modify:
  - `app/Services/Attendance/DailyAttendanceStatusService.php`
  - `app/Services/Reporting/DailyAttendanceReportQueryService.php`
  - `app/Services/Reporting/DailyAttendanceActivityReadModel.php`
  - `app/Http/Controllers/AdminDailyAttendanceController.php` (`exportMonth`: remove `activity` param)
  - `app/Jobs/GenerateExportJob.php` (`buildDailyAttendance`: remove `activity` arg)
  - `resources/views/pages/admin/⚡rekap-harian.blade.php`
  - `app/Http/Controllers/AdminDashboardController.php`
  - `resources/views/pages/dashboard.blade.php`
- Test:
  - `tests/Unit/DailyAttendanceStatusServiceTest.php`
  - `tests/Feature/Admin/DailyAttendanceReportQueryTest.php`
  - `tests/Feature/AdminDailyAttendanceLivewireTest.php`
  - `tests/Feature/AdminDashboardUiTest.php`
  - `tests/Feature/DashboardTest.php`
  - `tests/Feature/DailyAttendanceActivityReadModelTest.php`

**Interfaces:**
- Consumes: Task 5 `config/attendance.php` keys (`max_regular_session_hours = 10`, `max_overtime_session_hours = 16`, `min_session_duration_minutes = 60`, `max_overtime_duration_hours = 4`, `open_session_threshold_hours = 12`).
- Produces:
  - `DailyAttendanceStatusService::resolveStatus(Collection $events, Collection $leaveRequests, ?DailyStatusCorrection $correction, ?string $date = null, \DateTimeInterface|string|null $asOf = null, ?Collection $overtimeRequests = null): array`.
  - `DailyAttendanceReportQueryService::build(Carbon|string $date, ?string $search = null, ?string $status = null): array` returning `metrics: ['total', 'present', 'needs_review', 'no_record']` (no `activity` parameter, no `needs_attention` keys).
  - `AdminDashboardController` passes `needsReviewItems` & `needsReviewCount` scoped to `startOfMonth()..today`, strictly containing `DailyAttendanceStatus::NeedsReview` items (NO `Incomplete`, NO `NoRecord`).

- [ ] **Step 1: Write failing unit & feature tests for all anomaly rules and unified `Perlu ditinjau` (including Review Focus #3)**

In `tests/Unit/DailyAttendanceStatusServiceTest.php`, `tests/Feature/Admin/DailyAttendanceReportQueryTest.php`, `tests/Feature/DashboardTest.php`:
1. Regular session `9h 59m` → `Present`; `10h 01m` without overtime → `NeedsReview`.
2. Session with approved `3h` overtime totaling `13h` (`<= 16h`) → `Present`; session with approved overtime totaling `16h 01m` (`> 16h`) → `NeedsReview`.
3. Completed session `< 60 minutes` (`45m`) → `NeedsReview`.
4. Completed `Pending` overtime → `NeedsReview`; once admin approves (`<= 4h`), status becomes `Present`.
5. Pre-approved overtime `> 4h` (in `OvertimeState::NeedsReview`) → `NeedsReview`; once admin confirms actual (`OvertimeState::Completed`), status becomes `Present` (when total session `<= 16h`).
6. **Review Focus #3 (Forgotten Clock-Out yesterday closed today morning):** Employee clocks in yesterday `08:00`, forgets Clock-Out, clocks out today `08:05` (24h 5m), then clocks in today `08:10`. Yesterday resolves to `NeedsReview`; Admin Dashboard's monthly `Perlu ditinjau` queue includes yesterday's entry with yesterday's date & link `/admin/rekap-harian?date=<yesterday>&status=needs_review`, while `Incomplete` and `NoRecord` employees do NOT appear in that queue.
7. `/admin/rekap-harian` shows metric `'Perlu ditinjau'` and does NOT render `'Perlu perhatian'` or the `activity` filter dropdown.

- [ ] **Step 2: Run tests to verify they fail**

Run: `php artisan test --compact tests/Unit/DailyAttendanceStatusServiceTest.php tests/Feature/Admin/DailyAttendanceReportQueryTest.php tests/Feature/DashboardTest.php`
Expected: FAIL

- [ ] **Step 3: Implement unified `Perlu ditinjau` rules across StatusService, Rekap Harian, and Dashboard**

1. Delete `app/Services/Attendance/DailyAttendanceAttentionService.php`.
2. Update `DailyAttendanceStatusService`:
   - In `forEmployeesDateRange()`, batch-load non-`Cancelled` `OvertimeRequest` records for `$employeeIds` in `$start..$end` (matched by `session_date` or `clock_in_record_id` of loaded events) and pass relevant day overtime into `resolveStatus(..., $overtimeRequests)`.
   - In `resolveStatus()`:
     - When `$hasIn && ! $hasOut`: flag `NeedsReview` if `! $isToday` OR open duration `> config('attendance.open_session_threshold_hours') * 60` minutes.
     - When `$hasIn && $hasOut`: compute `$durationMinutes = $clockIn->effectiveRecordedAt()->diffInMinutes($clockOut->effectiveRecordedAt())`.
       - If `$durationMinutes < config('attendance.min_session_duration_minutes')` → `NeedsReview`.
       - Check active non-`Cancelled`, non-`Rejected` overtime on the day:
         - If none and `$durationMinutes > config('attendance.max_regular_session_hours') * 60` → `NeedsReview`.
         - If present and `$durationMinutes > config('attendance.max_overtime_session_hours') * 60` → `NeedsReview`.
     - Check overtime anomalies on the day:
       - Any overtime with `state === OvertimeState::NeedsReview` → `NeedsReview`.
       - Any completed overtime (`clock_out_record_id !== null`) with `approval_status === OvertimeApprovalStatus::Pending` → `NeedsReview`.
       - Any completed overtime with duration `> config('attendance.max_overtime_duration_hours') * 60` whose `state !== Completed` or `approval_status !== Approved` → `NeedsReview`.
3. Update `DailyAttendanceReportQueryService::build()`: remove `$activity`, remove `needs_attention` / `attention_count`, pass `reportingTimezone: null`, compute `metrics['needs_review']` from `DailyAttendanceStatus::NeedsReview`. Update `DailyAttendanceActivityReadModel` to remove `needs_attention` key if unused (or keep internal item list clean without `Perlu perhatian` UI).
4. Update `resources/views/pages/admin/⚡rekap-harian.blade.php`, `AdminDailyAttendanceController::exportMonth`, and `GenerateExportJob::buildDailyAttendance`: remove `activity` filter/property and `Perlu perhatian` label/badges; show `Perlu ditinjau` metric.
5. Update `AdminDashboardController` & `resources/views/pages/dashboard.blade.php`:
   - Query `forEmployeesDateRange($employees, $monthStart, $today, null)` where `$monthStart = now($reportingTimezone)->startOfMonth()->toDateString()`.
   - Build `$needsReviewItems` strictly from all `(employee, date)` pairs in `$monthStart..$today` with `status === 'needs_review'`, sorted by `date desc`, `name asc`.
   - Render *"Perlu ditinjau (bulan ini)"* card showing date badge + reason + link to `route('admin.rekap-harian', ['date' => $item['date'], 'status' => 'needs_review'])`; drop `Incomplete` and `NoRecord` from that queue (keep `Belum absen` as its own today metric card).

- [ ] **Step 4: Run full verification suite**

Run: `vendor/bin/pint --dirty --format agent`
Run: `composer run types:check` *(trim obsolete entries in `phpstan-baseline.neon` only if PHPStan reports unmatched ignores for deleted files)*
Run: `php artisan test`
Expected: All Pint checks clean, PHPStan 0 errors, full Pest test suite PASS.

- [ ] **Step 5: Commit Task 7**

```bash
git add -A
git commit -m "feat: unify perlu ditinjau status and add attendance and overtime anomaly rules"
```
