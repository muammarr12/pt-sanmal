# Revisi Client Tahap 2 Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Deliver flexible per-event employee attendance (`Zona Waktu` & `Kantor`/`Onsite`), unify `/admin/kehadiran` and `/admin/rekap-harian` into a single 2-mode **Rekap Kehadiran** workspace (`Harian` & `Bulanan per Pegawai`) with hard-drop of `AttendanceFinding`, implement 5 unified admin correction flows behind a 2-step confirmation modal, and streamline Excel payroll exports into 4 lean sheets (`Ringkasan`, `Detail` with inline photos, `Lembur`, `Izin`).

**Architecture:** Preserve immutable raw evidence on `attendance_records` (`recorded_at`, `timezone`, `work_type`) while resolving effective values through `AttendanceRecord::approvedCorrection` (`effectiveTimezone()`, `effectiveWorkType()`, `effectiveRecordedAtLocal()`). Consolidate admin attendance reporting and corrections onto `admin.rekap-harian` (`pages::admin.rekap-harian` + `DailyAttendanceReportQueryService` + `AdminDailyAttendanceController`), removing `AttendanceFinding` and `/admin/kehadiran` completely. Streamline `AttendanceReportBuilder` and `EmployeePayrollSummaryCollector` to emit the 4 lean payroll sheets with inline photo drawings on `Detail`.

**Tech Stack:** Laravel 13, PHP 8.5, Livewire 4 (SFC), Flux UI, Maatwebsite Excel 4 (`PhpSpreadsheet`), Pest 5, PHPStan/Larastan, Laravel Pint.

**Spec:** `docs/superpowers/specs/2026-12-08-revisi-client-tahap-2-design.md`

## Global Constraints

- All database timestamps remain stored in **UTC**; session durations and overtime durations are always computed from UTC timestamp differences.
- Original evidence columns on `attendance_records` (`recorded_at`, `timezone`, `work_type`) are never overwritten during `Edit Event`; effective values read from the latest approved `AttendanceCorrection`.
- Do not modify `composer.json` or `composer.lock`.
- Hard-drop of `attendance_findings` migration/model/artifacts and `/admin/kehadiran` is approved because the project is pre-production.
- Self-correction guard (HTTP 403) applies to every admin attendance/status correction endpoint.
- All UI copy, validation messages, and Excel headings remain in **Bahasa Indonesia**.
- Run `vendor/bin/pint --dirty --format agent` after modifying PHP files, and verify PHPStan baseline parity with `vendor/bin/phpstan analyse --memory-limit=1G --no-progress --generate-baseline=phpstan-baseline.neon && git diff --exit-code phpstan-baseline.neon`.
- Note on sandbox: `.git` is mounted read-only inside the standard sandbox; run edits, Pint, PHPStan, and Pest sandboxed and git mutations (`git add`, `git commit`) separately if needed.

## Review Focus

- **Cross-timezone session math & anchor date attribution (Task 1 & Task 5):** Clock-In at `08:00 WIB` (`01:00 UTC`) and Clock-Out at `18:00 WITA` (`10:00 UTC`) must compute **9 hours** (not 10), and midnight-crossing sessions (`23:30 WIB` → `02:30 WITA` next day) remain anchored to the Clock-In local date.
- **Authorization & self-correction guard on all 5 admin correction endpoints (Task 3):** An admin with an `Employee` profile receives HTTP 403 when attempting any of the 5 correction endpoints for themselves, and a regular employee receives HTTP 403 on all 5.
- **Monthly cumulative hour rounding boundary on `Ringkasan` (Task 5):** Rounding (`< 30` min down, `>= 30` min up via `intdiv($minutes + 30, 60)`) applies to the **monthly cumulative total**, not per day (e.g., 2 days × `8h 20m` = `1000m` → `17 jam`, `509m` → `8 jam`, `510m` → `9 jam`, `0m` → `0 jam`).
- **Overlap & cross-timezone UTC ordering on `Input Lupa Absen` (Task 3):** Inputting a forgot-full-day session whose Clock-Out overlaps another day's session or has a later wall-clock time in a different Indonesian timezone that is earlier in UTC must fail HTTP 422 with zero partial records created.
- **`Konfirmasi Hadir` overtime blocker vs non-present revert & leave conflict resolution (Task 3):** `confirmPresent` rejects HTTP 422 when any non-Cancelled `OvertimeRequest` on that date is `Pending` or `NeedsReview`, but succeeds when resolving an approved `LeaveRequest` conflict or reverting a mistaken `DailyStatusCorrection(Absent)` on a day with a valid `Clock In` + `Clock Out` pair.

---

### Task 1: Flexible Per-Event Timezone & WorkType on Employee Attendance + Effective Record Accessors

**Files:**
- Modify: `app/Models/AttendanceRecord.php`
- Modify: `app/Services/Attendance/DailyAttendanceStatusService.php`
- Modify: `app/Actions/Attendance/RecordAttendance.php`
- Modify: `app/Actions/Overtime/ConfirmOvertimeStart.php`
- Modify: `app/Livewire/Employee/AttendancePage.php`
- Modify: `resources/views/livewire/employee/attendance-page.blade.php`
- Test: `tests/Feature/FlexibleAttendanceEventTest.php` (Create)
- Test: `tests/Feature/AttendanceTimezoneResolutionTest.php`, `tests/Feature/EmployeeAttendancePageTest.php`, `tests/Feature/OvertimeWorkflowTest.php` (Update as needed)

**Interfaces:**
- Consumes: `AppTimezone::indonesian()`, `AppTimezone::indonesianValues()`, `WorkType`, `TimezoneSource::Manual`, `AttendanceCorrection` (`timezone`, `work_type` columns already exist).
- Produces:
  - `AttendanceRecord::effectiveTimezone(): string`
  - `AttendanceRecord::effectiveWorkType(): WorkType`
  - `AttendanceRecord::effectiveRecordedAtLocal(): CarbonInterface` (using `effectiveTimezone()`)
  - `RecordAttendance::handle(..., ?WorkType $workType, ..., ?AppTimezone $timezone = null): AttendanceRecord` (now honors explicit `$workType` & `$timezone` on `ClockOut`, defaulting to latest session event's effective values when null, writing `TimezoneSource::Manual` while preserving `session_anchor_id` & `attendance_date` from `$open`)
  - `ConfirmOvertimeStart::handle(..., ?WorkType $workType = null, ?AppTimezone $timezone = null): AttendanceRecord` (defaults to `$clockIn`'s effective values when null, validates Indonesian timezone, writes `TimezoneSource::Manual`, updates `OvertimeRequest.timezone`)

- [ ] **Step 1: Write failing tests in `tests/Feature/FlexibleAttendanceEventTest.php`**

Cover these exact behaviors:
1. Employee clocks in at `08:00 WIB` (`Kantor`), then clocks out at `18:00 WITA` (`Onsite`) via `RecordAttendance`: Clock-Out saves `timezone = 'Asia/Makassar'`, `work_type = WorkType::Onsite`, `timezone_source = TimezoneSource::Manual`, `session_anchor_id = $clockIn->id`, `attendance_date = $clockIn->attendance_date`; `DailyAttendanceStatusService` resolves status `'present'` with exact UTC duration of `540` minutes (`9` hours), and midnight-crossing `23:30 WIB` → `02:30 WITA` stays grouped under the `ClockIn` local date.
2. `ConfirmOvertimeStart::handle()` accepts explicit `WorkType::Onsite` and `AppTimezone::Wit`, stores them with `TimezoneSource::Manual`, keeps `session_anchor_id` & `attendance_date` from `ClockIn`, and updates `OvertimeRequest.timezone = 'Asia/Jayapura'`.
3. Non-Indonesian timezone (`AppTimezone::Utc`) passed to `ClockOut` or `OvertimeStart` throws `ValidationException` on `'timezone'`.
4. `AttendancePage` Livewire test: when an open session exists (Clock-In `WIB` + `Kantor`, or after `OvertimeStart` `WITA` + `Onsite`), `mount()` prefills `$workType` and `$timezone` from the latest event in the open session, renders both `workType` and `timezone` selectors for `overtime_start` and `clock_out` modes, and submits the changed values cleanly.
5. `AttendanceRecord::effectiveTimezone()`, `effectiveWorkType()`, and `effectiveRecordedAtLocal()` return values from `approvedCorrection` when present without mutating raw columns.

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --compact tests/Feature/FlexibleAttendanceEventTest.php`
Expected: FAIL (`effectiveTimezone` undefined / `ClockOut` locks `work_type` & `timezone` to `$open`).

- [ ] **Step 3: Add effective accessors on `app/Models/AttendanceRecord.php` and update `app/Services/Attendance/DailyAttendanceStatusService.php`**

- In `AttendanceRecord`:
  - Add `public function effectiveTimezone(): string`: returns `filled($this->approvedCorrection?->timezone) ? (string) $this->approvedCorrection->timezone : $this->timezone`.
  - Add `public function effectiveWorkType(): WorkType`: returns `$this->approvedCorrection?->work_type ?? $this->work_type`.
  - Update `effectiveRecordedAtLocal()` to call `$this->effectiveRecordedAt()->copy()->setTimezone($this->effectiveTimezone())`.
- In `DailyAttendanceStatusService`: replace direct `$event->timezone` / `$clockInRecord?->timezone` reads with `effectiveTimezone()` so corrected timezones are honored in open-session & date-attribution checks.

- [ ] **Step 4: Update `RecordAttendance::handle()` and `ConfirmOvertimeStart::handle()`**

- In `RecordAttendance::handle()` (`ClockOut` branch):
  - Resolve latest event in the open session (`$open->sessionEvents()->with('approvedCorrection')->orderByDesc('recorded_at')->orderByDesc('id')->first() ?? $open`).
  - Resolve `$resolvedWorkType = $workType ?? $latestEvent->effectiveWorkType()`.
  - Resolve `$selectedTimezone = $timezone ?? AppTimezone::tryFromString($latestEvent->effectiveTimezone()) ?? AppTimezone::Wita`; validate `in_array($selectedTimezone, AppTimezone::indonesian(), true)` or fail on `'timezone'` with `'Zona waktu harus dipilih dari WIB, WITA, atau WIT.'`.
  - Store `work_type = $resolvedWorkType`, `timezone = $selectedTimezone->value`, `timezone_source = TimezoneSource::Manual`, keeping `session_anchor_id = $open->session_anchor_id ?? $open->id` and `attendance_date = $open->effectiveAttendanceDate()`.
- In `ConfirmOvertimeStart::handle()`:
  - Add optional `?WorkType $workType = null` and `?AppTimezone $timezone = null` parameters at the end of `handle()`.
  - Default to `$clockIn->effectiveWorkType()` and `AppTimezone::tryFromString($clockIn->effectiveTimezone()) ?? AppTimezone::Wita`; validate Indonesian timezone; store `work_type`, `timezone`, `timezone_source = TimezoneSource::Manual`, keeping `session_anchor_id` & `attendance_date` from `$clockIn`; update `$locked->update([..., 'timezone' => $selectedTimezone->value])`.

- [ ] **Step 5: Update `AttendancePage` and `resources/views/livewire/employee/attendance-page.blade.php`**

- In `AttendancePage`:
  - Add helper `syncDefaultsFromOpenSession(): void` called in `mount()` and after `submit()`: if `$this->openSession` exists, load latest session event (`OvertimeStart` if present else `ClockIn`) and set `$this->workType = $latest->effectiveWorkType()->value` and `$this->timezone = $latest->effectiveTimezone()`; otherwise reset to `WorkType::Office->value` and `AppTimezone::Wita->value`.
  - Update `activeTimezone()` to prefer the validated Indonesian `$this->timezone` (so confirmation modal & live label reflect the user's currently selected timezone for the action).
  - Update `confirmWork()` to return `WorkType::tryFrom($this->workType)?->label()`.
  - Update `validateInput(AttendanceType $type)` to validate `workType` and `timezone` for ALL 3 active actions (`ClockIn`, `OvertimeStart`, `ClockOut`).
  - Update `submit()` to pass `workType: WorkType::tryFrom($this->workType)` and `timezone: AppTimezone::tryFromString($this->timezone)` to both `ConfirmOvertimeStart::handle()` and `RecordAttendance::handle()`, then call `$this->syncDefaultsFromOpenSession()`.
- In `resources/views/livewire/employee/attendance-page.blade.php`:
  - Render the `workType` + `timezone` select grid for all 3 active modes (`clock_in`, `overtime_start`, `clock_out`) — i.e., `in_array($this->mode, ['clock_in', 'overtime_start', 'clock_out'], true)` — with a concise helper note when `$this->openSession` is active indicating the session anchor date (`attendance_date`) stays locked to Clock In.
- Update any existing tests in `AttendanceTimezoneResolutionTest.php` / `EmployeeAttendancePageTest.php` / `OvertimeWorkflowTest.php` that previously asserted `ClockOut`/`OvertimeStart` wrote `TimezoneSource::SessionAnchor`.

- [ ] **Step 6: Verify tests & Pint, then commit**

Run:
```bash
vendor/bin/pint --dirty --format agent
php artisan test --compact tests/Feature/FlexibleAttendanceEventTest.php tests/Feature/AttendanceTimezoneResolutionTest.php tests/Feature/EmployeeAttendancePageTest.php tests/Feature/OvertimeWorkflowTest.php
```
Expected: All pass.

Commit:
```bash
git add -A
git commit -m "feat: allow per-event timezone and work type selection with effective record accessors"
```

---

### Task 2: Hard Drop `AttendanceFinding` System & `/admin/kehadiran` Page/Route

**Files:**
- Delete: `database/migrations/2026_11_09_000001_create_attendance_findings_table.php`
- Delete: `app/Models/AttendanceFinding.php`
- Delete: `app/Enums/AttendanceFindingPriority.php`
- Delete: `app/Enums/AttendanceFindingStatus.php`
- Delete: `app/Policies/AttendanceFindingPolicy.php`
- Delete: `app/Actions/Attendance/ReviewAttendanceFinding.php`
- Delete: `app/Services/Attendance/AttendanceFindingDetector.php`
- Delete: `app/Console/Commands/DetectAttendanceFindings.php`
- Delete: `resources/views/pages/admin/⚡kehadiran.blade.php`
- Delete: `app/Http/Controllers/AdminAttendanceExportController.php`
- Delete tests: `tests/Feature/AdminAttendanceFindingReviewTest.php`, `tests/Feature/AttendanceFindingDetectorTest.php`, `tests/Feature/AttendanceFindingPersistenceTest.php`, `tests/Feature/AttendanceFindingTimezoneTest.php`, `tests/Feature/DetectAttendanceFindingsCommandTest.php`, `tests/Feature/RecordAttendanceFindingLifecycleTest.php`, `tests/Feature/AdminAttendancePageTest.php`
- Modify: `routes/web.php`, `routes/console.php`, `app/Actions/Attendance/RecordAttendance.php`, `app/Services/Attendance/AttendanceCorrectionSideEffects.php`, `app/Services/Reporting/DailyAttendanceActivityReadModel.php`, `app/Http/Controllers/NotificationController.php`, `app/Jobs/GenerateExportJob.php`, `app/Presentation/DomainStatusPresentation.php` (if referencing `AttendanceFindingStatus`), `database/seeders/DemoDataSeeder.php`, `resources/views/layouts/app/sidebar.blade.php`, `resources/views/pages/dashboard.blade.php`, `resources/views/components/admin/operational-hero.blade.php`
- Test: `tests/Feature/AttendanceUnificationRemovalTest.php` (Create)
- Test: Update surviving tests (`AdminOperationalDialectTest.php`, `AttendancePagesTest.php`, `DailyAttendanceActivityReadModelTest.php`, `DemoDataSeederTest.php`, `EnumProductionReadinessTest.php`, `ExportSuiteEnhancementsTest.php`, `GenerateExportJobTest.php`, `LeaveRequestWorkflowTest.php`, `ExportRangeOptionsTest.php`, `AttendanceDateFilterTest.php`, `Admin/AttendanceExportTest.php`, `AttendanceXlsxExportTest.php`)

**Interfaces:**
- Consumes: Task 1 (`RecordAttendance`).
- Produces:
  - Clean `RecordAttendance::__construct(AttendanceSessionQuery $attendanceSessionQuery)` (no `AttendanceFindingDetector`).
  - Clean `AttendanceCorrectionSideEffects` (no `AttendanceFindingDetector` dependency; remove `'finding_closed'` from `emptySummary()` return shape).
  - Sidebar has single admin attendance link **`Rekap Kehadiran`** pointing to `route('admin.rekap-harian')`; `admin.kehadiran` & `admin.kehadiran.export` routes return 404; selfie routes (`admin.attendance.selfie`, `admin.attendance.selfie.download`, `admin.attendance.selfie.backup`, `admin.attendance.selfie.delete-local`) and `admin.kehadiran.correct-timestamp` remain registered.
  - Note: keep `AttendanceExportProfile::AdminAttendance` temporarily in Task 2 so existing export unit tests remain green until Task 5 removes it together with the 4-sheet workbook refactor.

- [ ] **Step 1: Write failing test in `tests/Feature/AttendanceUnificationRemovalTest.php`**

Assert:
1. `GET /admin/kehadiran` and `GET /admin/kehadiran/ekspor` return 404 (not registered).
2. `Schema::hasTable('attendance_findings')` is `false`.
3. `Route::has('admin.kehadiran')` and `Route::has('admin.kehadiran.export')` are `false`, while `Route::has('admin.rekap-harian')`, `Route::has('admin.attendance.selfie')`, `Route::has('admin.attendance.selfie.download')`, `Route::has('admin.kehadiran.correct-timestamp')` are `true`.
4. Admin dashboard renders without route errors and sidebar shows `Rekap Kehadiran` without a separate `Kehadiran` menu item.
5. `RecordAttendance` records Clock-In and Clock-Out without any `AttendanceFindingDetector` dependency.

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --compact tests/Feature/AttendanceUnificationRemovalTest.php`
Expected: FAIL (`attendance_findings` table exists, `/admin/kehadiran` returns 200).

- [ ] **Step 3: Hard-drop `AttendanceFinding` files, `/admin/kehadiran` files, and grep-clean every reference**

- Delete the 10 source/migration files and 7 obsolete finding/kehadiran test files listed in **Files**.
- Remove `Schedule::command('attendance:detect-findings')...` from `routes/console.php`.
- Remove `admin.kehadiran` and `admin.kehadiran.export` from `routes/web.php` (keep all `admin.attendance.selfie*` and `admin.kehadiran.correct-timestamp` routes).
- Remove `AttendanceFindingDetector` injection/calls from `RecordAttendance` and `AttendanceCorrectionSideEffects`, and remove `AttendanceFinding` block from `DailyAttendanceActivityReadModel`, `DemoDataSeeder`, and `DomainStatusPresentation` (verify via `grep -rn "AttendanceFinding\|attendance_findings\|admin\.kehadiran" app/ resources/ routes/ database/ tests/`).
- Update `NotificationController`, `resources/views/pages/dashboard.blade.php`, and `resources/views/components/admin/operational-hero.blade.php` to link to `route('admin.rekap-harian', ...)` instead of `admin.kehadiran`.
- In `resources/views/layouts/app/sidebar.blade.php`: remove the `Kehadiran` sidebar item and change `Rekap Harian` label to `Rekap Kehadiran`.
- In `app/Jobs/GenerateExportJob.php`: remove the `'attendance_admin'` match branch and `buildAdminAttendance()`.
- Update surviving tests that referenced `admin.kehadiran`, `admin.kehadiran.export`, `attendance_admin`, or `AttendanceFinding*` (note: tests for `Admin/AttendanceExportTest.php` can be switched to `admin.rekap-harian.export` here or verified alongside Task 5 — ensure the suite stays green at the end of Task 2!).

- [ ] **Step 4: Run verification & Pint, then commit**

Run:
```bash
vendor/bin/pint --dirty --format agent
php artisan test --compact tests/Feature/AttendanceUnificationRemovalTest.php tests/Feature/DailyAttendanceActivityReadModelTest.php tests/Feature/DemoDataSeederTest.php tests/Feature/EnumProductionReadinessTest.php tests/Feature/AttendancePagesTest.php tests/Feature/AdminOperationalDialectTest.php tests/Feature/GenerateExportJobTest.php
```
Expected: All pass, zero grep hits for `AttendanceFinding` or `route('admin.kehadiran')` in `app/` and `resources/`.

Commit:
```bash
git add -A
git commit -m "refactor: hard-drop AttendanceFinding system and admin kehadiran page"
```

---

### Task 3: Unified Backend for 5 Admin Corrections & Side-Effect Sync

**Files:**
- Modify: `app/Enums/DailyAttendanceStatus.php`
- Modify: `app/Services/Attendance/AttendanceCorrectionSideEffects.php`
- Create: `app/Actions/Attendance/AdminAttendanceCorrectionService.php` (focused transactional service for the 5 corrections so `AdminDailyAttendanceController` stays thin and testable)
- Modify: `app/Http/Controllers/AdminDailyAttendanceController.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/AdminAttendanceCorrectionWorkflowTest.php` (Create)
- Test: `tests/Feature/AttendanceTimestampCorrectionTest.php` (Update)

**Interfaces:**
- Consumes: Task 1 (`AttendanceRecord::effectiveTimezone()`, `effectiveWorkType()`, `effectiveRecordedAtLocal()`), Task 2 (clean `AttendanceCorrectionSideEffects`), `TimestampCorrectionRules`, `AttendanceSessionTimeline`, `DailyAttendanceStatusService`.
- Produces:
  - `DailyAttendanceStatus::correctionOptions(): array` → `[Permission, Sick, Leave, Absent]` (`Present` removed).
  - Routes (all inside admin middleware group):
    - `POST admin/rekap-harian/lupa-absen` → `admin.rekap-harian.forgot-full-day` (`AdminDailyAttendanceController::recordForgotFullDay`)
    - `POST admin/rekap-harian/lengkapi-pulang` → `admin.rekap-harian.complete-clock-out` (`AdminDailyAttendanceController::completeClockOut`)
    - `POST admin/kehadiran/{record}/koreksi-waktu` → `admin.kehadiran.correct-timestamp` (`AdminDailyAttendanceController::correctTimestamp` — enhanced with `timezone` & `work_type`)
    - `POST admin/rekap-harian/konfirmasi-hadir` → `admin.rekap-harian.confirm-present` (`AdminDailyAttendanceController::confirmPresent`)
    - `POST admin/rekap-harian/koreksi` → `admin.rekap-harian.correct` (`AdminDailyAttendanceController::correctDailyStatus` — non-present statuses only)
  - `AdminAttendanceCorrectionService` methods:
    - `recordForgotFullDay(User $actor, Employee $employee, array $input): AttendanceCorrection`
    - `completeClockOut(User $actor, Employee $employee, AttendanceRecord $anchor, array $input): AttendanceCorrection`
    - `correctEvent(User $actor, AttendanceRecord $record, array $input): array` (returns `['summary' => array, 'record' => AttendanceRecord, 'correction' => AttendanceCorrection]`)
    - `confirmPresent(User $actor, Employee $employee, string $attendanceDate, string $reason): DailyStatusCorrection`
    - `correctNonPresentStatus(User $actor, Employee $employee, string $attendanceDate, DailyAttendanceStatus $status, string $reason): DailyStatusCorrection`

- [ ] **Step 1: Write failing tests in `tests/Feature/AdminAttendanceCorrectionWorkflowTest.php`**

Cover all 5 actions + Review Focus edge cases:
1. **Input Lupa Absen (1 Hari):**
   - Creates `AttendanceCorrection` (`kind = 'forgot_full_day'`, `Approved`), `ClockIn` + `ClockOut` (`source = Correction`, `timezone_source = Correction`, `location_status = Unavailable`) with distinct per-event timezones (`WIB` → `WITA`) and work types (`Kantor` → `Onsite`), clears any prior `DailyStatusCorrection(Absent)` on that date, writes `AuditLog`, sends `AttendanceCorrectedNotification`.
   - With `include_overtime = true`: creates `OvertimeStart` + `OvertimeRequest` with `approval_status = Approved`, `state = Completed`, `finalization_source = Actual`, `final_start_at`/`final_end_at` set, `timezone = overtime_start_timezone`.
   - **Review Focus:** Rejects HTTP 422 with zero partial records if Clock-Out UTC <= Clock-In UTC (including wall-clock later in `WIT` that is earlier in UTC than `WIB`), if any timestamp is in the future, if a session already exists on `attendance_date`, or if the new range overlaps an existing session (`overlapsExistingSession`).
2. **Lengkapi Clock Out:**
   - Adds `ClockOut` (`Correction`) to an open anchor with explicit timezone & work type, removes any non-Present `DailyStatusCorrection` on anchor date, auto-finalizes linked `OvertimeRequest` (`final_start_at`/`final_end_at`/`finalization_source = Actual`, `NeedsReview` if `> 4h` or `Rejected`), writes `AuditLog` + notification.
   - Rejects HTTP 422 if anchor already has `ClockOut`, if `ClockOut <= ClockIn`, or if `ClockOut <= OvertimeStart`.
3. **Edit Event (`correctTimestamp`):**
   - Accepts `recorded_at_local`, `timezone` (`WIB`/`WITA`/`WIT`), `work_type` (`Kantor`/`Onsite`), `reason`; keeps raw `attendance_records` columns unchanged while updating `effectiveRecordedAtLocal()`, `effectiveTimezone()`, `effectiveWorkType()`.
   - Re-finalizes linked `OvertimeRequest` and syncs `state` (`NeedsReview` when crossing `> 4h`, back to `Completed` when corrected `<= 4h` if not `Rejected`).
   - Preserves an existing `DailyStatusCorrection(Present)`, but deletes an existing non-Present `DailyStatusCorrection(Absent)`.
4. **Konfirmasi Hadir (`confirmPresent`):**
   - Succeeds on a `NeedsReview` day with a valid `ClockIn` + `ClockOut` pair (e.g. `> 10h` or GPS unavailable), resolves an approved `LeaveRequest` conflict, and reverts a mistaken `DailyStatusCorrection(Absent)` back to `Present` — writing `DailyStatusCorrection(Present)` + `AuditLog` + notification.
   - Rejects HTTP 422 when no valid `ClockIn` + `ClockOut` pair exists (empty day or open session).
   - **Review Focus:** Rejects HTTP 422 with actionable message when a non-Cancelled `OvertimeRequest` on that date has `approval_status = Pending` or `state = NeedsReview`.
5. **Ubah Status Non-Kehadiran (`correctDailyStatus`):**
   - Allows `Absent`, `Sick`, `Permission`, `Leave`; rejects `Present` with HTTP 422.
6. **Review Focus (Auth & Self-Correction Guard):**
   - Admin with own `Employee` profile gets HTTP 403 on all 5 endpoints for self; regular employee gets HTTP 403 on all 5 endpoints.

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --compact tests/Feature/AdminAttendanceCorrectionWorkflowTest.php`
Expected: FAIL (routes/endpoints not defined, `Present` still in `correctionOptions()`).

- [ ] **Step 3: Implement `DailyAttendanceStatus::correctionOptions()`, `AttendanceCorrectionSideEffects`, `AdminAttendanceCorrectionService`, controller methods, and routes**

- Update `DailyAttendanceStatus::correctionOptions()` to return `[self::Permission, self::Sick, self::Leave, self::Absent]`.
- Update `AttendanceCorrectionSideEffects`:
  - In `afterClockOutCreated()`: mirror `RecordAttendance` Tahap 1 auto-finalization — when `$overtime->start_record_id !== null`, compute `$startAt = $overtime->startRecord->effectiveRecordedAt()` and `$endAt = $clockOut->effectiveRecordedAt()`, set `final_start_at`, `final_end_at`, `finalization_source = OvertimeFinalizationSource::Actual`, `finalized_at = now()`, `finalized_by = null`, and set `state = NeedsReview` if `approval_status === Rejected` or `!$endAt->gt($startAt)` or `$startAt->diffInMinutes($endAt) > config('attendance.max_overtime_duration_hours', 4) * 60` (else `Completed`).
  - In `afterTimestampCorrected()` → `refinalizeActualOvertime()`: after updating `final_start_at`/`final_end_at`, sync `state` (`NeedsReview` if `approval_status === Rejected` or duration `> max_overtime_duration_hours * 60`, else `Completed` if `approval_status !== Rejected`).
- Create `app/Actions/Attendance/AdminAttendanceCorrectionService.php` implementing all 5 transactional flows with `Employee::query()->whereKey(...)->lockForUpdate()`, self-correction 403 check, `TimestampCorrectionRules`, `AttendanceSessionTimeline`, `DailyStatusCorrection` cleanup rules from Spec 5.4, `AuditLog::record(...)`, and `AttendanceCorrectedNotification`.
- Register the 3 new routes in `routes/web.php` and delegate all 5 actions from `AdminDailyAttendanceController` (keeping optional `redirect_mode` / `redirect_month` / `redirect_employee_id` query preservation on redirect back to `admin.rekap-harian` so Mode Bulanan stays on the same tab after submit!).
- Update `tests/Feature/AttendanceTimestampCorrectionTest.php` to pass/verify the enhanced `timezone` and `work_type` inputs (keeping defaults backward-compatible when omitted if existing callers omit them, or updating test payloads explicitly).

- [ ] **Step 4: Run tests & Pint, then commit**

Run:
```bash
vendor/bin/pint --dirty --format agent
php artisan test --compact tests/Feature/AdminAttendanceCorrectionWorkflowTest.php tests/Feature/AttendanceTimestampCorrectionTest.php tests/Feature/AdminDailyAttendanceLivewireTest.php
```
Expected: All pass.

Commit:
```bash
git add -A
git commit -m "feat: implement five unified admin attendance correction flows and side-effect sync"
```

---

### Task 4: Monthly-per-Employee & Monthly Review Queue Query Services

**Files:**
- Modify: `app/Services/Reporting/DailyAttendanceReportQueryService.php`
- Test: `tests/Feature/DailyAttendanceMonthlyQueryTest.php` (Create)

**Interfaces:**
- Consumes: Task 1 (`AttendanceRecord::effectiveTimezone()`, `effectiveWorkType()`), `DailyAttendanceStatusService`, `DailyAttendanceActivityReadModel`, `EmployeeActivePeriodService`.
- Produces:
  - `DailyAttendanceReportQueryService::build(...)`: now also attaches `overtime_minutes: int` and `overtime_label: ?string` to each row's `daily` array (summing non-Rejected, non-Cancelled finalized overtime minutes for that date).
  - `DailyAttendanceReportQueryService::buildMonthlyForEmployee(Employee $employee, string $month, ?string $filter = null): array`:
    - `$filter`: `null` / `'all'`, `'needs_review'`, or `'has_activity'`.
    - Returns:
      - `rows`: `Collection<int, array{date: string, daily: array<string, mixed>, activity: array{items: list<array<string, mixed>>, activity_count: int, actionable_count: int}}>` ordered by `date` descending (`Y-m-d`), capped at today when `$month` is current month (or full month end for past months) and never before `$employee->joined_at`.
      - `summary`: `array{present_days: int, work_minutes: int, work_label: string, overtime_minutes: int, overtime_label: string, needs_review_days: int, non_present_days: int}` (computed across the **full unfiltered** month so KPI cards stay stable when switching `$filter`).
  - `DailyAttendanceReportQueryService::monthlyNeedsReviewQueue(string $month): Collection`:
    - Returns `Collection<int, array{employee: Employee, date: string, reason: ?string}>` for all active employees in `$month` (capped at today if current month) whose status is strictly `DailyAttendanceStatus::NeedsReview`, sorted by `date` desc then `employee.id` asc.

- [ ] **Step 1: Write failing tests in `tests/Feature/DailyAttendanceMonthlyQueryTest.php`**

Assert:
1. `buildMonthlyForEmployee()` returns descending dates for the month, computes exact UTC `work_minutes` (including a `WIB` → `WITA` day = `540` min) and payroll `overtime_minutes` (counting finalized `Pending` + `Approved`, excluding `Rejected` and `Cancelled`), counts `present_days`, `needs_review_days`, and `non_present_days` (`sick`, `permission`, `leave`, `absent`), and filters rows by `'needs_review'` / `'has_activity'` without distorting `summary`.
2. `monthlyNeedsReviewQueue()` returns only `NeedsReview` items (excluding `Incomplete` and `NoRecord`) across active employees for the selected month, ordered by date desc.
3. `build()` exposes `overtime_minutes` and `overtime_label` on each row.

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --compact tests/Feature/DailyAttendanceMonthlyQueryTest.php`
Expected: FAIL (`buildMonthlyForEmployee` / `monthlyNeedsReviewQueue` undefined).

- [ ] **Step 3: Implement `buildMonthlyForEmployee()`, `monthlyNeedsReviewQueue()`, and overtime summary enrichment in `DailyAttendanceReportQueryService`**

- Reuse `DailyAttendanceStatusService::forEmployeesDateRange(..., null)` (raw local dates) and `DailyAttendanceActivityReadModel` (batch-loading activities cleanly without N+1 queries for the employee's month range).
- Ensure `events.approvedCorrection` is loaded so UI detail panels never trigger lazy-load N+1 queries.

- [ ] **Step 4: Run tests & Pint, then commit**

Run:
```bash
vendor/bin/pint --dirty --format agent
php artisan test --compact tests/Feature/DailyAttendanceMonthlyQueryTest.php tests/Feature/AdminDailyAttendanceLivewireTest.php
```
Expected: All pass.

Commit:
```bash
git add -A
git commit -m "feat: add monthly per-employee and monthly review queue queries to DailyAttendanceReportQueryService"
```

---

### Task 5: Lean 4-Sheet Payroll Excel Export (`Ringkasan`, `Detail` with Inline Photos, `Lembur`, `Izin`)

**Files:**
- Modify: `app/Enums/AttendanceExportProfile.php`
- Modify: `app/Exports/ReportSheet.php` (enable `wrapText` on multiline `Alamat` cells cleanly)
- Modify: `app/Services/Reporting/EmployeePayrollSummaryCollector.php`
- Modify: `app/Services/Reporting/AttendanceReportRowBuilder.php`
- Modify: `app/Services/Reporting/AttendanceReportSupplementarySheets.php`
- Modify: `app/Services/Reporting/AttendanceReportBuilder.php`
- Modify: `app/Http/Controllers/AdminDailyAttendanceController.php` (`exportMonth`: support optional `employee_id` filter)
- Modify: `app/Jobs/GenerateExportJob.php` (`buildDailyAttendance`: support optional `employee_id` filter)
- Test: `tests/Feature/AttendanceXlsxExportTest.php`, `tests/Feature/Admin/AttendanceExportTest.php`, `tests/Feature/ExportSuiteEnhancementsTest.php`, `tests/Feature/GenerateExportJobTest.php`

**Interfaces:**
- Consumes: Task 1 (`effectiveTimezone()`, `effectiveWorkType()`, `effectiveRecordedAtLocal()`), Task 2 (removal of `AdminAttendance` profile callers), Task 4 (`DailyAttendanceReportQueryService`).
- Produces:
  - `AttendanceExportProfile`: removes `AdminAttendance`; `AdminDailyRecapDay` & `AdminDailyRecapPeriod` return `primarySheetTitle() === 'Detail'`, `supportsInlinePhotos(): bool` === `true`, `supportsEvidenceSheet(): bool` === `false` (employee history keeps its own sheets unaffected unless shared).
  - Workbook structure for `AdminDailyRecapPeriod`: exact 4 sheets **`Ringkasan`**, **`Detail`**, **`Lembur`**, **`Izin`** (no `BuktiLapangan`/`BuktiFoto` sheet).
  - Workbook structure for `AdminDailyRecapDay`: exact 1 sheet **`Detail`**.
  - Exact headings:
    - `Ringkasan` (11 cols): `['Nomor Pegawai', 'Nama Pegawai', 'Jabatan', 'Hari Hadir', 'Perlu Ditinjau', 'Izin', 'Sakit', 'Cuti', 'Alpa', 'Total Jam Kerja', 'Total Lembur']`
    - `Detail` without photos (10 cols): `['Nomor Pegawai', 'Nama Pegawai', 'Tanggal', 'Status', 'Masuk', 'Pulang', 'Durasi', 'Lembur', 'Alamat', 'Catatan']`
    - `Detail` with `include_photos=true` (12 cols): inserts `'Foto Masuk'`, `'Foto Pulang'` immediately before `'Catatan'` and embeds `BaseDrawing` thumbnails directly in those cells (capped at `MAX_EMBEDDED_PHOTOS = 200`).
    - `Lembur` (9 cols): `['Nomor Pegawai', 'Nama Pegawai', 'Tanggal', 'Zona Waktu', 'Mulai Lembur', 'Selesai Lembur', 'Durasi Lembur', 'Status Persetujuan', 'Alasan']`
    - `Izin` (7 cols): `['Nomor Pegawai', 'Nama Pegawai', 'Jenis', 'Tanggal Mulai', 'Tanggal Selesai', 'Durasi', 'Alasan']`
  - `EmployeePayrollSummaryCollector::formatRoundedHours(int $totalMinutes): string` → `intdiv($totalMinutes + 30, 60).' jam'`.
  - `GET admin/rekap-harian/export` accepts optional `employee_id` (filters export to that single employee).

- [ ] **Step 1: Write failing tests in `tests/Feature/AttendanceXlsxExportTest.php` and `tests/Feature/Admin/AttendanceExportTest.php`**

Assert:
1. Period export produces exact 4 sheet titles `['Ringkasan', 'Detail', 'Lembur', 'Izin']` with the exact 11, 10, 9, and 7 headings (no `ID Pegawai`, no `Hadir Kantor`/`Hadir Onsite`, no `(Desimal)`, no `BuktiLapangan`).
2. **Review Focus (`Ringkasan` cumulative rounding):**
   - 2 days × `8h 20m` (`1000` min) → `'17 jam'` (cumulative rounding, not `8 + 8 = 16`).
   - `509` min (`8h 29m`) → `'8 jam'`; `510` min (`8h 30m`) → `'9 jam'`; `0` min → `'0 jam'`.
   - Same rounding rule applies to `Total Lembur`.
3. **Review Focus (Cross-timezone & corrected event on `Detail`):**
   - `Clock In` `08:02 WIB · Kantor` and `Clock Out` `18:15 WITA · Onsite` renders `'08:02 WIB · Kantor'` in `Masuk`, `'18:15 WITA · Onsite'` in `Pulang`, `'9j 13m'` (or exact UTC duration format) in `Durasi`, and 2-line combined address `"Masuk: ...\nPulang: ..."` in `Alamat`; corrected timezone/work_type from `AttendanceCorrection` is reflected.
4. `include_photos=true` on both `mode=day` and `mode=month` keeps the exact same sheet count (1 or 4 — no extra `BuktiFoto` sheet), expands `Detail` to 12 columns with `'Foto Masuk'` & `'Foto Pulang'`, and embeds actual PhpSpreadsheet drawings anchored to those columns.
5. `GET admin/rekap-harian/export?month=2026-12&employee_id={id}` exports only the selected employee's data (and works with `async=1` via `GenerateExportJob`).

- [ ] **Step 2: Run tests to verify they fail**

Run: `php artisan test --compact tests/Feature/AttendanceXlsxExportTest.php tests/Feature/Admin/AttendanceExportTest.php`
Expected: FAIL (old sheet names `RekapPegawai`/`RekapHarian`/`IzinCuti`, old headings, no inline photos on `Detail`).

- [ ] **Step 3: Implement the 4-sheet lean export across `AttendanceExportProfile`, `EmployeePayrollSummaryCollector`, `AttendanceReportRowBuilder`, `AttendanceReportSupplementarySheets`, `AttendanceReportBuilder`, `ReportSheet`, `AdminDailyAttendanceController`, and `GenerateExportJob`**

- Remove `AttendanceExportProfile::AdminAttendance`; update `primarySheetTitle()` to `'Detail'` for `AdminDailyRecapDay`/`AdminDailyRecapPeriod`, and add `supportsInlinePhotos(): bool`. Keep `AttendanceExportProfile::EmployeeHistory` working for `/riwayat-absensi` exports without regressions.
- Update `EmployeePayrollSummaryCollector`: rename admin sheet to `'Ringkasan'`, use exact 11 headings, remove `office`/`onsite` tracking from admin summary, format `Total Jam Kerja` and `Total Lembur` with `formatRoundedHours(int $totalMinutes): string` (`intdiv(max(0, $totalMinutes) + 30, 60).' jam'`).
- Update `AttendanceReportRowBuilder` & `AttendanceReportBuilder`:
  - Build admin `Detail` rows with `Masuk` (`H:i TZ · WorkType`), `Pulang` (`H:i TZ · WorkType`, with `(+1h)` if local date > session date), `Alamat` (`Masuk: ...\nPulang: ...`), `Catatan` (correction/review reason), and when `includePhotos` is true on admin profiles, attach drawings directly onto `Detail`'s `Foto Masuk` / `Foto Pulang` columns (preserving `MAX_EMBEDDED_PHOTOS = 200` and clean fallback text `'-'` when no selfie exists).
  - In `ReportSheet::registerEvents()`, enable `wrapText` on columns containing `\n` (such as `Alamat`) so 2-line addresses render cleanly.
- Update `AttendanceReportSupplementarySheets`: `Lembur` (9 cols) and `Izin` (7 cols, renamed from `IzinCuti`), using `effectiveTimezone()` where applicable.
- Add optional `'employee_id' => ['nullable', 'integer', 'exists:employees,id']` support to `AdminDailyAttendanceController::exportMonth()` and `GenerateExportJob::buildDailyAttendance()`.
- Update remaining assertions in `ExportSuiteEnhancementsTest.php`, `GenerateExportJobTest.php`, `ReportingTimezoneTest.php`, and `EnumProductionReadinessTest.php`.

- [ ] **Step 4: Run tests & Pint, then commit**

Run:
```bash
vendor/bin/pint --dirty --format agent
php artisan test --compact tests/Feature/AttendanceXlsxExportTest.php tests/Feature/Admin/AttendanceExportTest.php tests/Feature/ExportSuiteEnhancementsTest.php tests/Feature/GenerateExportJobTest.php tests/Feature/ReportingTimezoneTest.php
```
Expected: All pass.

Commit:
```bash
git add -A
git commit -m "feat: streamline admin attendance Excel export to four payroll sheets with inline photos"
```

---

### Task 6: Unified 2-Mode `Rekap Kehadiran` UI, Inline Evidence Detail, Selfie Lightbox & 2-Step Contextual Correction Modal

**Files:**
- Modify: `resources/views/pages/admin/⚡rekap-harian.blade.php`
- Create: `resources/views/components/admin/attendance/row-detail-panel.blade.php`
- Create: `resources/views/components/admin/attendance/selfie-lightbox-modal.blade.php`
- Create: `resources/views/components/admin/attendance/contextual-correction-modal.blade.php`
- Delete: `resources/views/components/admin/attendance/daily-correction-modal.blade.php`
- Test: `tests/Feature/AdminRekapKehadiranUnifiedPageTest.php` (Create)
- Test: Update `tests/Feature/AdminDailyAttendanceLivewireTest.php` & `tests/Feature/AdminDailyAttendanceCalendarTest.php` (if needed)

**Interfaces:**
- Consumes:
  - Task 1 (`AttendanceRecord::effectiveTimezone()`, `effectiveWorkType()`, `effectiveRecordedAtLocal()`).
  - Task 2 (retained `admin.attendance.selfie`, `admin.attendance.selfie.download`, `admin.attendance.selfie.backup`, `admin.attendance.selfie.delete-local` routes).
  - Task 3 (all 5 correction routes: `admin.rekap-harian.forgot-full-day`, `admin.rekap-harian.complete-clock-out`, `admin.kehadiran.correct-timestamp`, `admin.rekap-harian.confirm-present`, `admin.rekap-harian.correct`).
  - Task 4 (`DailyAttendanceReportQueryService::build()`, `buildMonthlyForEmployee()`, `monthlyNeedsReviewQueue()`).
  - Task 5 (`admin.rekap-harian.export` with `employee_id` & `include_photos`).
- Produces:
  - Livewire SFC `pages::admin.rekap-harian` (`#[Title('Rekap Kehadiran')]`) with URL-synced properties: `$mode` (`'daily'|'monthly'`), `$date`, `$search`, `$status`, `$employeeId`, `$month`, `$monthlyFilter` (`'all'|'needs_review'|'has_activity'`), plus helper actions `switchMode()`, `openMonthlyFor(int $employeeId)`, `jumpToReview(string $date)`, and `toggleNeedsReviewFilter()`.
  - Shared `row-detail-panel`, `selfie-lightbox-modal`, and 2-step `contextual-correction-modal` components usable identically in both Mode Harian and Mode Bulanan (desktop & mobile).

- [ ] **Step 1: Write failing tests in `tests/Feature/AdminRekapKehadiranUnifiedPageTest.php`**

Assert:
1. Default `GET /admin/rekap-harian` renders title `Rekap Kehadiran`, Mode Harian switcher, collapsible `Perlu ditinjau bulan ini` banner showing count & items, 4 metrics, per-event `H:i WIB/WITA/WIT` + `Kantor`/`Onsite` display, Export button with photo toggle enabled (`include_photos`), and inline detail containing selfie thumbnail URL (`route('admin.attendance.selfie', $record)`), GPS status, and address.
2. Switching to `mode=monthly` (`?mode=monthly&employeeId={id}&month=2026-12`) renders the 5 payroll summary metrics, employee dropdown, month selector, monthly filter (`all`/`needs_review`/`has_activity`), per-date descending table, and the 1-employee monthly export option (`employee_id={id}`).
3. Clicking `openMonthlyFor($employeeId)` transitions cleanly from Mode Harian to Mode Bulanan for that employee and month.
4. Contextual correction modal renders ONLY valid tabs per row state:
   - `Belum absen` row → `Input Lupa Absen (1 Hari)` + `Ubah Status Non-Kehadiran` (and does NOT render `Hadir` in non-present status options or `Lengkapi Clock Out`).
   - Open session (`Clock In` without `Clock Out`) → `Lengkapi Clock Out` + `Edit Event` + `Ubah Status Non-Kehadiran`.
   - `Perlu ditinjau` with valid `Clock In` + `Clock Out` → `Edit Event` + `Konfirmasi Hadir` + `Ubah Status Non-Kehadiran`.
   - `Hadir` with valid `Clock In` + `Clock Out` → `Edit Event` + `Ubah Status Non-Kehadiran`.
   - Step 2 confirmation UI (`Konfirmasi Perubahan Data` / `Sebelum` / `Sesudah` / `Ya, Simpan Koreksi`) is present in the modal markup before form submit.
5. `Edit event ini` button inside the inline detail panel opens the contextual correction modal pre-selected to `edit_event` for that specific `AttendanceRecord`.

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --compact tests/Feature/AdminRekapKehadiranUnifiedPageTest.php`
Expected: FAIL (mode switcher, monthly mode, banner, and contextual modal not yet implemented).

- [ ] **Step 3: Build the 3 Blade components and update `resources/views/pages/admin/⚡rekap-harian.blade.php`**

- Create `resources/views/components/admin/attendance/selfie-lightbox-modal.blade.php` (Flux modal displaying full selfie preview, event metadata, address, and download link; supports Drive backup status/actions where configured).
- Create `resources/views/components/admin/attendance/row-detail-panel.blade.php`:
  - Renders event timeline (`Clock In`, `Mulai Lembur`, `Clock Out`) with selfie thumbnail triggering the lightbox modal, `effectiveRecordedAtLocal()->format('H:i')` + `AppTimezone::abbreviationFor($event->effectiveTimezone())` + `effectiveWorkType()->label()`, original-timestamp comparison when `approvedCorrection` exists, `Koreksi Admin` badge when `source === AttendanceRecordSource::Correction`, GPS status & `address_snapshot`, and `Edit event ini` button dispatching Alpine event to open the row's contextual correction modal directly on `edit_event` + that `$event->id`.
  - Renders related leave/overtime items (including `Pending` leave requests with link to `admin.pengajuan.*`), admin correction history, and (in daily mode) `Lihat rekap 1 bulan pegawai ini →` button calling `wire:click="openMonthlyFor({{ $employee->id }})"`.
- Create `resources/views/components/admin/attendance/contextual-correction-modal.blade.php` (deleting `daily-correction-modal.blade.php`):
  - Alpine-managed 2-step Flux modal (`step: 1 | 2`, `activeTab`, client-side check for mandatory reason >= 5 chars before advancing to Step 2, Step 2 renders concrete **Sebelum → Sesudah** comparison + reason + Audit Log notice + `← Ubah Isian` & `Ya, Simpan Koreksi` submit button).
  - Supports all 5 contextual tabs posting to the 5 Task 3 routes with CSRF token and hidden return-context fields (`redirect_mode`, `redirect_date`, `redirect_month`, `redirect_employee_id`), plus validation-error reopening to Step 1 with `old()` values preserved.
- Update `resources/views/pages/admin/⚡rekap-harian.blade.php`:
  - Add `$mode`, `$employeeId`, `$month`, `$monthlyFilter` (`#[Url]`), computed `monthlyReviewQueue`, `monthlyReport`, `employees`, mode-aware `exportOptions` (with `:allow-photo-toggle="true"`), collapsible `Perlu ditinjau bulan ini` banner, Mode Harian desktop + mobile layout, and Mode Bulanan per Pegawai desktop + mobile layout.
- Update `tests/Feature/AdminDailyAttendanceLivewireTest.php` if any assertions checked old copy (`Rekap Harian`, `daily-correction-desktop-*`, or `Present` in the status dropdown).

- [ ] **Step 4: Run full verification (Pint, PHPStan baseline check, JS tests, Pest suite), then commit**

Run:
```bash
vendor/bin/pint --dirty --format agent
vendor/bin/phpstan analyse --memory-limit=1G --no-progress --generate-baseline=phpstan-baseline.neon && git diff --exit-code phpstan-baseline.neon
node --test tests/js/*.test.js
php artisan test --compact tests/Feature/AdminRekapKehadiranUnifiedPageTest.php tests/Feature/AdminDailyAttendanceLivewireTest.php tests/Feature/AdminDailyAttendanceCalendarTest.php
```
Expected: Pint passes, PHPStan baseline has zero new errors on modified files (update `phpstan-baseline.neon` only to remove deleted `AttendanceFinding` / `AdminAttendanceExportController` entries if any existed, verifying zero diff on re-run), JS tests pass, Pest tests pass.

Commit:
```bash
git add -A
git commit -m "feat: build unified two-mode Rekap Kehadiran page with inline evidence and two-step correction modal"
```
