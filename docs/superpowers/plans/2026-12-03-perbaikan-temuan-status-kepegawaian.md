# Perbaikan Temuan Status Kepegawaian dan Akun

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Perbaiki 8 temuan bug terkait status kepegawaian (`employment_status`) dan status akun (`is_active`) pada branch `fitur/tombol-koreksi-absensi`.

**Architecture:** Setiap temuan diperbaiki di level root cause dengan TDD: tulis tes gagal dulu, lalu implementasi minimal, verifikasi semua tes lolos. Middleware persistent dipasang di `AppServiceProvider::boot()`. Exception `HistoricalEmployeeRosterDataGap` ditangkap di `DailyAttendanceReportQueryService`. `employment_status` ditambahkan ke `CreateEmployee`, `UpdateEmployee`, form, dan validasi. Ekspor bulanan/rentang difilter `is_active`. Audit log mencatat `joined_at` dan `phone`. `ForgottenAttendanceRules` memeriksa periode nonaktif. Tampilan profil menggunakan `->label()`.

**Tech Stack:** PHP 8.5, Laravel 13.45.0, Livewire 4.4.10, Pest.

**Spec:** Attachment temuan kode (8 temuan yang telah diverifikasi terhadap codebase aktual).

## Global Constraints

- Tidak mengubah dependencies (composer.json/package.json tidak disentuh).
- Semua tes baru harus gagal sebelum kode produksi ditulis (TDD iron law).
- Setiap perubahan diikuti `vendor/bin/pest` pada file tes terkait, lalu `vendor/bin/pint --format agent` pada file PHP yang diubah.
- Jangan commit atau push tanpa persintaan user.

## Review Focus

1. Akun nonaktif yang memanggil aksi Livewire (submit/requestOvertime) lewat endpoint asli — middleware route tidak dijalankan oleh Livewire::test.
2. Satu pegawai dengan `joined_at` kosong dalam rekap harian — harus tidak membuat seluruh rekap error.
3. `employment_status` pada form tambah dan ubah pegawai — harus tersimpan dan ditampilkan dengan `->label()`.
4. Ekspor bulanan/rentang — harus hanya mencakup pegawai `is_active = true`.
5. Perubahan `joined_at` via `UpdateEmployee` — harus tercatat di AuditLog.
6. Pengajuan "lupa absen satu hari" pada tanggal saat pegawai nonaktif — harus diblokir.
7. Tampilan profil pegawai — `employment_status` harus pakai `->label()`, tidak nilai mentah.

---

### Task 1: Persistent middleware untuk mencegah akun nonaktif bertindak lewat halaman terbuka

**Files:**
- Modify: `app/Providers/AppServiceProvider.php`
- Test: `tests/Feature/Authentication/InactiveUserActionTest.php` (create)

**Interfaces:**
- Consumes: `App\Http\Middleware\EnsureUserIsActive`, `Illuminate\Session\Middleware\AuthenticateSession`, `App\Http\Middleware\EnsureUserHasRole`, `App\Http\Middleware\EnsurePasswordIsChanged`
- Produces: `Livewire::addPersistentMiddleware([...])` di `AppServiceProvider::boot()`

- [x] **Step 1: Write failing test** — akun nonaktif yang memanggil aksi Livewire (submit) harus diarahkan ke login dengan error.
- [x] **Step 2: Run test to verify it fails** — `vendor/bin/pest tests/Feature/Authentication/InactiveUserActionTest.php --compact` → FAIL.
- [x] **Step 3: Implement persistent middleware** — tambahkan `Livewire::addPersistentMiddleware([AuthenticateSession::class, EnsureUserIsActive::class, EnsureUserHasRole::class, EnsurePasswordIsChanged::class])` di `AppServiceProvider::boot()`.
- [x] **Step 4: Run test to verify it passes** — PASS.
- [x] **Step 5: Commit**

---

### Task 2: Tangkap HistoricalEmployeeRosterDataGap agar satu pegawai tidak gagalkan rekap harian semua orang

**Files:**
- Modify: `app/Services/Reporting/DailyAttendanceReportQueryService.php:73-74`
- Test: `tests/Feature/Reporting/DailyRecapDataGapTest.php` (create)

**Interfaces:**
- Consumes: `App\Services\Employee\EmployeeActivePeriodService`, `App\Exceptions\HistoricalEmployeeRosterDataGap`
- Produces: try/catch di sekitar `activeEmployeeIdsForDate()`, pegawai yang gagal di-skip dengan peringatan.

- [ ] **Step 1: Write failing test** — rekap harian dengan satu pegawai `joined_at` kosong tidak error, hanya skip pegawai tersebut.
- [ ] **Step 2: Run test to verify it fails** → FAIL.
- [ ] **Step 3: Implement try/catch** — tangkap `HistoricalEmployeeRosterDataGap`, skip ID pegawai yang gagal, lanjutkan rekap untuk yang lain.
- [ ] **Step 4: Run test to verify it passes** → PASS.
- [ ] **Step 5: Commit**

---

### Task 3: Isian `employment_status` pada form tambah dan ubah pegawai

**Files:**
- Modify: `app/Actions/Employee/Administration/CreateEmployee.php:22-24,44-50`
- Modify: `app/Actions/Employee/Administration/UpdateEmployee.php:15-16,64-68,70-77`
- Modify: `app/Http/Requests/Employee/StoreEmployeeRequest.php` (create or modify) — tambah `Rule::enum(EmploymentStatus::class)`
- Modify: `app/Http/Requests/Employee/UpdateEmployeeRequest.php` (create or modify) — tambah `Rule::enum(EmploymentStatus::class)`
- Modify: `resources/views/pages/admin/pegawai/create.blade.php` — tambah input `employment_status`
- Modify: `resources/views/pages/admin/pegawai/edit.blade.php` — tambah input `employment_status`
- Test: `tests/Feature/Employee/EmploymentStatusTest.php` (create)

**Interfaces:**
- Consumes: `App\Enums\EmploymentStatus`, `Illuminate\Validation\Rule::enum()`
- Produces: `employment_status` tersimpan di `Employee`, divalidasi via `Rule::enum`, ditampilkan via `->label()`.

- [ ] **Step 1: Write failing test** — `CreateEmployee` dan `UpdateEmployee` menyimpan `employment_status`; form memiliki field; validasi menolak nilai di luar enum.
- [ ] **Step 2: Run test to verify it fails** → FAIL.
- [ ] **Step 3: Implement** — tambah `employment_status` ke `$data` parameter, `Employee::create()`/`update()`, validasi request, input Blade.
- [ ] **Step 4: Run test to verify it passes** → PASS.
- [ ] **Step 5: Commit**

---

### Task 4: Ekspor bulanan/rentang hanya pegawai aktif (`is_active`)

**Files:**
- Modify: `app/Http/Controllers/AdminDailyAttendanceController.php:177,182`
- Test: `tests/Feature/Reporting/MonthlyRecapActiveOnlyTest.php` (create)

**Interfaces:**
- Consumes: `Employee::query()->where('is_active', true)`
- Produces: `$employeeIds` hanya pegawai aktif untuk mode bulan dan rentang tanggal.

- [ ] **Step 1: Write failing test** — ekspor bulanan/rentang tidak mencakup pegawai `is_active = false`.
- [ ] **Step 2: Run test to verify it fails** → FAIL.
- [ ] **Step 3: Implement** — tambah `->where('is_active', true)` pada baris 177 dan 182.
- [ ] **Step 4: Run test to verify it passes** → PASS.
- [ ] **Step 5: Commit**

---

### Task 5: Audit log mencatat `joined_at` dan `phone` pada `UpdateEmployee`

**Files:**
- Modify: `app/Actions/Employee/Administration/UpdateEmployee.php:21-28,70-77`
- Test: `tests/Feature/Employee/EmployeeAuditLogTest.php` (create)

**Interfaces:**
- Consumes: `Employee`, `AuditLog::record()`
- Produces: `oldValues` dan new values mencakup `joined_at` dan `phone`.

- [ ] **Step 1: Write failing test** — mengubah `joined_at` atau `phone` via `UpdateEmployee` menghasilkan baris AuditLog dengan kedua field.
- [ ] **Step 2: Run test to verify it fails** → FAIL.
- [ ] **Step 3: Implement** — tambah `joined_at` dan `phone` ke `$oldValues` dan AuditLog data array.
- [ ] **Step 4: Run test to verify it passes** → PASS.
- [ ] **Step 5: Commit**

---

### Task 6: `ForgottenAttendanceRules` memeriksa periode nonaktif pada pengajuan lupa absen

**Files:**
- Modify: `app/Support/Attendance/ForgottenAttendanceRules.php:64-67`
- Test: `tests/Feature/AttendanceCorrection/InactivePeriodBlockTest.php` (create)

**Interfaces:**
- Consumes: `Employee::joined_at`, audit log `is_active` transisi (atau `Employee::user->is_active`)
- Produces: block reason jika tanggal pengajuan berada dalam periode nonaktif.

- [ ] **Step 1: Write failing test** — pengajuan lupa absen pada tanggal saat pegawai nonaktif diblokir.
- [ ] **Step 2: Run test to verify it fails** → FAIL.
- [ ] **Step 3: Implement** — tambah pemeriksaan periode nonaktif (mirror logika `EmployeeActivePeriodService`) di `fullDayBlockReason`.
- [ ] **Step 4: Run test to verify it passes** → PASS.
- [ ] **Step 5: Commit**

---

### Task 7: Tampilan profil pegawai gunakan `->label()` untuk `employment_status`

**Files:**
- Modify: `resources/views/pages/employee/⚡profil.blade.php:183`
- Test: `tests/Feature/Employee/ProfileLabelTest.php` (create)

**Interfaces:**
- Consumes: `EmploymentStatus::label()`
- Produces: teks label (misal "Harian Lepas") bukan nilai mentah (`daily_worker`).

- [ ] **Step 1: Write failing test** — halaman profil menampilkan `employment_status?->label()` bukan nilai mentah.
- [ ] **Step 2: Run test to verify it fails** → FAIL.
- [ ] **Step 3: Implement** — ganti `auth()->user()->employee->employment_status ?: 'Belum diatur'` dengan `auth()->user()->employee->employment_status?->label() ?: 'Belum diatur'`.
- [ ] **Step 4: Run test to verify it passes** → PASS.
- [ ] **Step 5: Commit**

---

### Task 8: Verifikasi akhir — jalankan seluruh test suite dan pint

**Files:**
- None (verification only)

- [ ] **Step 1: Run full test suite** — `vendor/bin/pest --compact` → semua lolos.
- [ ] **Step 2: Run pint** — `vendor/bin/pint --format agent` → tidak ada perubahan.
- [ ] **Step 3: Report selesai** — ringkasan semua temuan yang diperbaiki, tes yang ditambahkan, dan sisa pekerjaan (temuan 6 belum dikerjakan karena perlu keputusan bisnis).
