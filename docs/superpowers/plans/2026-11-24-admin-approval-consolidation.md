# Admin Approval Consolidation + Direct Download Export Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Consolidate 4 admin approval pages (koreksi absensi, lembur, permohonan cuti/izin/sakit, permintaan reset password) into one `admin.pengajuan` page with tab-per-type, and convert all export (admin + employee) from queued job to sync `Excel::download` with 10,000-row cap.

**Architecture:** Part 1 modifies 4 export controllers to use `Excel::download` directly with row cap; removes dead queued job/notification/download route. Part 2 creates `AdminPengajuanController` with 4 tab views, reuses existing per-type controllers for show/decide/attachment, adds sub-filter for LeaveType on permohonan tab, adds centralized export route with 3 new exporter classes, redirects legacy routes to new consolidated page.

**Tech Stack:** PHP 8.5, Laravel 13.40, maatwebsite/excel, Flux 2, Tailwind 4, Blade views, Pest tests.

**Spec:** `docs/superpowers/specs/2026-11-24-admin-approval-consolidation-design.md`

## Global Constraints

- PHP 8.5, Laravel 13.40, Livewire 4, Flux 2, Tailwind 4
- No new dependencies (use existing maatwebsite/excel)
- Follow existing `ExportRangeOptions` + `export-button` patterns
- `vendor/bin/pint --format agent` after PHP changes
- Each tab preserves existing authorization (Admin/Superadmin for index; per-type controllers for show/decide)
- Reset-password approve/reject keeps `isSuperadmin() || (isAdmin() && user->role === Employee)` + `throttle:10,1`
- All export uses sync `Excel::download`, 10,000 row cap, 422 if exceeded
- State via query string (`?tab=lembur&status=pending&from=...&to=...`), no session
- UI design via @impeccable is a separate post-completion task, NOT in this plan

## Review Focus

1. Export row cap exceeded → 422 response with "Ekspor melebihi 10.000 baris" message
2. Export on empty result set → returns valid Excel file (not error)
3. Legacy route with bookmark → redirects to `admin.pengajuan?tab=<type>` preserving filter params
4. Admin without Superadmin role accessing reset-password tab detail/decide → 403 via existing per-type controller checks
5. Sub-filter jenis cuti selected but query doesn't filter → ensure `leave_type_id` filters `LeaveRequest` query
6. Concurrent decide on same request → `lockForUpdate()` prevents race, second gets 422 "sudah diproses"

---

## PART 1: Direct Download Export

### Task 1: Convert AdminAttendanceExportController to sync download

**Files:**
- Modify: `app/Http/Controllers/AdminAttendanceExportController.php`
- Test: `tests/Feature/Admin/AttendanceExportTest.php` (create)

**Interfaces:**
- Consumes: `Request $request`, query params `from`, `to`, `type`, `status`, `q`
- Produces: `BinaryFileResponse` via `Excel::download`, or 422 if >10,000 rows

- [ ] **Step 1: Write failing test** — POST/GET export with >10,000 rows expects 422; with small dataset expects file download

```php
public function export_caps_at_10000_rows(): void
{
    // seed 10,001 attendance records
    $response = $this->get(route('admin.kehadiran.export', ['from' => '2026-11-01', 'to' => '2026-11-30']));
    $response->assertStatus(422);
    $response->assertSee('Ekspor melebihi 10.000 baris');
}
```

- [ ] **Step 2: Run test to verify it fails** — `vendor/bin/pest tests/Feature/Admin/AttendanceExportTest.php`

- [ ] **Step 3: Implement** — Replace `ExportAttendanceReport::dispatch(...)` with `Excel::download(...)` using existing `AttendanceReportBuilder`/`ReportWorkbook`, add `abort_if($rows->count() > 10000, 422, ...)`

- [ ] **Step 4: Run test to verify it passes** — `vendor/bin/pest tests/Feature/Admin/AttendanceExportTest.php`

- [ ] **Step 5: Commit** — `git add app/Http/Controllers/AdminAttendanceExportController.php tests/Feature/Admin/AttendanceExportTest.php && git commit -m "feat: convert admin attendance export to sync download with 10k cap"`

### Task 2: Convert AdminDailyAttendanceController::exportMonth to sync download

**Files:**
- Modify: `app/Http/Controllers/AdminDailyAttendanceController.php`
- Test: `tests/Feature/Admin/DailyAttendanceExportTest.php` (create)

**Interfaces:**
- Consumes: `Request $request`, `DailyAttendanceReportQueryService $reportQuery`
- Produces: `BinaryFileResponse` via `Excel::download`, or 422 if >10,000 rows

- [ ] **Step 1: Write failing test** — export with >10,000 rows expects 422

- [ ] **Step 2: Run test to verify it fails**

- [ ] **Step 3: Implement** — Replace queued dispatch with `Excel::download`, add row cap

- [ ] **Step 4: Run test to verify it passes**

- [ ] **Step 5: Commit**

### Task 3: Convert AttendanceHistoryController::export (employee) to sync download

**Files:**
- Modify: `app/Http/Controllers/AttendanceHistoryController.php`
- Test: `tests/Feature/Employee/AttendanceHistoryExportTest.php` (create)

**Interfaces:**
- Consumes: `Request $request`
- Produces: `BinaryFileResponse` via `Excel::download`, or 422 if >10,000 rows

- [ ] **Step 1: Write failing test**

- [ ] **Step 2: Run test to verify it fails**

- [ ] **Step 3: Implement** — Replace queued dispatch with `Excel::download`, add row cap

- [ ] **Step 4: Run test to verify it passes**

- [ ] **Step 5: Commit**

### Task 4: Remove dead code (ExportAttendanceReport job, notification, exports/download route)

**Files:**
- Delete: `app/Jobs/ExportAttendanceReport.php`
- Delete: `app/Notifications/ExportAttendanceReportReady.php`
- Modify: `routes/web.php` — remove `exports.download` route and import
- Test: `tests/Feature/ExportDeadCodeTest.php` (create) — verify removed classes don't exist, route 404s

**Interfaces:**
- Consumes: none
- Produces: removed classes and route

- [ ] **Step 1: Write failing test** — `assertFalse(class_exists(ExportAttendanceReport::class))`, route `exports/download` returns 404

- [ ] **Step 2: Run test to verify it fails**

- [ ] **Step 3: Implement** — delete files, remove route

- [ ] **Step 4: Run test to verify it passes**

- [ ] **Step 5: Commit**

- [ ] **Step 6: Run pint** — `vendor/bin/pint --format agent`

- [ ] **Step 7: Run full test suite** — `vendor/bin/pest` to confirm no regressions from Part 1

- [ ] **Step 8: Commit** — `git commit -m "chore: remove dead export job, notification, and download route"`

---

## PART 2: Halaman Pengajuan Admin (Konsolidasi 4 Tab)

### Task 5: Create AdminPengajuanController with index showing 4 tabs

**Files:**
- Create: `app/Http/Controllers/AdminPengajuanController.php`
- Create: `resources/views/pages/admin/pengajuan/index.blade.php`
- Create: `resources/views/components/admin/pengajuan-tab.blade.php` (shared tab partial)
- Test: `tests/Feature/Admin/PengajuanIndexTest.php` (create)

**Interfaces:**
- Consumes: `Request $request`, query params `tab`, `status`, `from`, `to`, `leave_type_id`
- Produces: View with 4 tabs, each tab's data fetched from existing per-type controllers/services
- Default tab: `permohonan` (first tab)

- [ ] **Step 1: Write failing test** — GET `admin.pengajuan` returns 200, contains all 4 tab names, default tab is permohonan

```php
public function pengajuan_page_shows_all_four_tabs(): void
{
    $response = $this->get(route('admin.pengajuan'));
    $response->assertStatus(200);
    $response->assertSee('Permohonan Cuti/Izin/Sakit');
    $response->assertSee('Lembur');
    $response->assertSee('Koreksi Absensi');
    $response->assertSee('Permintaan Reset Password');
}
```

- [ ] **Step 2: Run test to verify it fails**

- [ ] **Step 3: Implement** — Controller delegates to existing per-type index logic inline (or via service), view renders 4 tabs with shared partial

- [ ] **Step 4: Run test to verify it passes**

- [ ] **Step 5: Commit**

### Task 6: Add sub-filter jenis cuti (LeaveType) to permohonan tab

**Files:**
- Modify: `app/Http/Controllers/AdminPengajuanController.php`
- Modify: `resources/views/pages/admin/pengajuan/index.blade.php`
- Test: `tests/Feature/Admin/PengajuanLeaveTypeFilterTest.php` (create)

**Interfaces:**
- Consumes: `LeaveType::where('is_active', true)->get()` for dropdown options
- Produces: `LeaveRequest` query filtered by `leave_type_id` when selected

- [ ] **Step 1: Write failing test** — GET `admin.pengajuan?tab=permohonan&leave_type_id=1` filters LeaveRequest to that leave type

```php
public function leave_type_filter_applies_to_permohonan_tab(): void
{
    $izinType = LeaveType::factory()->create(['code' => 'izin', 'name' => 'Izin']);
    $cutiType = LeaveType::factory()->create(['code' => 'cuti', 'name' => 'Cuti']);
    // seed LeaveRequest for each type
    $response = $this->get(route('admin.pengajuan', ['tab' => 'permohonan', 'leave_type_id' => $izinType->id]));
    $response->assertStatus(200);
    // assert only izin-type rows appear
}
```

- [ ] **Step 2: Run test to verify it fails**

- [ ] **Step 3: Implement** — Add `leave_type_id` validation and `->where('leave_type_id', ...)` to LeaveRequest query; pass LeaveTypes to view; render dropdown sub-filter

- [ ] **Step 4: Run test to verify it passes**

- [ ] **Step 5: Commit**

### Task 7: Add per-tab metrics (total, pending, approved, rejected, pending_global badge)

**Files:**
- Modify: `app/Http/Controllers/AdminPengajuanController.php`
- Modify: `resources/views/pages/admin/pengajuan/index.blade.php`

**Interfaces:**
- Consumes: query results from each per-type model
- Produces: metrics array per tab + pending_global badge

- [ ] **Step 1: Write failing test** — Controller returns metrics with pending_global count per tab

- [ ] **Step 2: Run test to verify it fails**

- [ ] **Step 3: Implement** — For each tab type, run count queries for total/pending/approved/rejected (filtered) and pending_global (unfiltered status=Pending)

- [ ] **Step 4: Run test to verify it passes**

- [ ] **Step 5: Commit**

### Task 8: Create 3 new exporter classes for consolidated export

**Files:**
- Create: `app/Exports/AttendanceCorrectionExport.php`
- Create: `app/Exports/OvertimeRequestExport.php`
- Create: `app/Exports/PasswordResetRequestExport.php`
- Test: `tests/Feature/Admin/ConsolidatedExportTest.php` (create)

**Interfaces:**
- Consumes: collection of models (AttendanceCorrection/OvertimeRequest/PasswordResetRequest)
- Produces: Maatwebsite Excel export object (implements `FromCollection` or `WithMultipleSheets`)
- LeaveRequest export already exists (`LeaveRequestReport`)

- [ ] **Step 1: Write failing test** — Each exporter produces valid Excel with expected columns

```php
public function attendance_correction_export_has_expected_columns(): void
{
    $export = new AttendanceCorrectionExport(AttendanceCorrection::factory()->count(3)->create());
    $writer = $export->writer(); // or via Excel::download
    // assert headers contain: pegawai, tanggal, jenis, status, alasan
}
```

- [ ] **Step 2: Run test to verify it fails**

- [ ] **Step 3: Implement** — Create 3 exporter classes following `LeaveRequestReport` pattern

- [ ] **Step 4: Run test to verify it passes**

- [ ] **Step 5: Commit**

### Task 9: Create centralized export route admin.pengajuan.export with type parameter

**Files:**
- Create: `app/Http/Controllers/AdminPengajuanExportController.php`
- Modify: `routes/web.php` — add route `admin.pengajuan.export` inside admin group
- Test: `tests/Feature/Admin/PengajuanExportTest.php` (create)

**Interfaces:**
- Consumes: `Request $request`, param `type` (koreksi-absensi|lembur|permohonan|reset-password), `from`, `to`, `status`, `leave_type_id`
- Produces: `BinaryFileResponse` via `Excel::download`, 422 if >10,000 rows

- [ ] **Step 1: Write failing test** — GET `admin.pengajuan.export?type=lembur` downloads file; >10,000 rows returns 422

- [ ] **Step 2: Run test to verify it fails**

- [ ] **Step 3: Implement** — Controller switches on `type`, calls appropriate exporter, wraps in `Excel::download`, adds row cap

- [ ] **Step 4: Run test to verify it passes**

- [ ] **Step 5: Commit**

### Task 10: Redirect legacy routes to admin.pengajuan with tab parameter

**Files:**
- Modify: `routes/web.php` — change `admin.koreksi-absensi.index`, `admin.lembur.index`, `admin.permohonan.index`, `admin.permintaan-reset-password.index` to redirect to `admin.pengajuan?tab=...`

**Interfaces:**
- Consumes: legacy route request with filter params
- Produces: 302 redirect to `admin.pengajuan?tab=<type>&status=...&from=...&to=...`

- [ ] **Step 1: Write failing test** — GET `admin.koreksi-absensi` redirects to `admin.pengajuan?tab=koreksi-absensi`

- [ ] **Step 2: Run test to verify it fails**

- [ ] **Step 3: Implement** — Replace legacy index controller calls with `redirect()->route('admin.pengajuan', ['tab' => '...', ...$request->except('_token')])`

- [ ] **Step 4: Run test to verify it passes**

- [ ] **Step 5: Commit**

### Task 11: Wire show/decide/attachment to per-type controllers via admin.pengajuan.{type}/{id} routes

**Files:**
- Modify: `routes/web.php` — add `admin.pengajuan.{type}.show`, `admin.pengajuan.{type}/keputusan`, `admin.pengajuan.{type}/attachment` routes delegating to existing controllers

**Interfaces:**
- Consumes: model ID via route binding
- Produces: delegates to `AdminLeaveRequestController@show/decide`, `AdminOvertimeRequestController@show/decide`, `AdminAttendanceCorrectionController@show/decide/attachment`, `AdminPasswordResetRequestController@approve/reject`

- [ ] **Step 1: Write failing test** — GET `admin.pengajuan.permohonan/1` delegates to AdminLeaveRequestController@show

- [ ] **Step 2: Run test to verify it fails**

- [ ] **Step 3: Implement** — Route model binding with type-based controller dispatch

- [ ] **Step 4: Run test to verify it passes**

- [ ] **Step 5: Commit**

### Task 12: Add export button to consolidated page UI

**Files:**
- Modify: `resources/views/pages/admin/pengajuan/index.blade.php`
- Modify: `app/Http/Controllers/AdminPengajuanController.php` — pass export options

**Interfaces:**
- Consumes: `ExportRangeOptions::make('admin.pengajuan.export', [...])`
- Produces: `export-button` component with dropdown opsi rentang tanggal

- [ ] **Step 1: Write failing test** — View contains export-button component with options

- [ ] **Step 2: Run test to verify it fails**

- [ ] **Step 3: Implement** — Add export-button to tab header area with ExportRangeOptions

- [ ] **Step 4: Run test to verify it passes**

- [ ] **Step 5: Commit**

### Task 13: Run pint and full test suite

**Files:** none

- [ ] **Step 1: Run pint** — `vendor/bin/pint --format agent`

- [ ] **Step 2: Run full test suite** — `vendor/bin/pest`

- [ ] **Step 3: Fix any failures** — iterate until green

- [ ] **Step 4: Commit** — `git commit -m "chore: apply pint formatting and verify test suite"`

---


---
