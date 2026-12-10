# Temuan Lanjutan & Keputusan Terkonfirmasi

**Repo:** `muammarr12/pt-sanmal` (branch `revisi`)
**Tanggal:** 10 Desember 2026
**Status:** Semua item (T1–T3, K1–K2, M1–M5, D) selesai dikerjakan dan diverifikasi; lihat checklist & "Hasil Eksekusi" di bawah. Belum di-commit.
**Acuan:** Review codebase lanjutan + konfirmasi pemilik/klien serta [2026-12-09-perbaikan revisi.md](2026-12-09-perbaikan%20revisi.md) & [2026-12-09-pertimbangkan perbaikan revisi.md](2026-12-09-pertimbangkan%20perbaikan%20revisi.md)

---

## A. Keputusan Terkonfirmasi (Perubahan Aturan Bisnis & Tampilan)

### K1. Hapus status `Tidak hadir` dan kolom `Alpa` (cukup gunakan `Belum absen`)
**Area terdampak:**
- `app/Enums/DailyAttendanceStatus.php` (case `Absent`, `label()`, `icon()`, `correctionOptions()`)
- `app/Presentation/DomainStatusPresentation.php`
- `app/Actions/Attendance/AdminAttendanceCorrectionService.php` (`correctNonPresentStatus`, `DailyStatusCorrection`)
- `app/Services/Reporting/DailyAttendanceStatusService.php`, `DailyAttendanceReportQueryService.php`
- `app/Services/Reporting/EmployeePayrollSummaryCollector.php` (hapus kolom `Alpa` dari `HEADINGS` dan agregat `absent`)
- `resources/views/pages/dashboard.blade.php`, `resources/views/pages/admin/⚡rekap-harian.blade.php`, `resources/views/components/admin/attendance/contextual-correction-modal.blade.php`
- Dokumentasi (`SERVICES.md`, `PANDUAN_PENGGUNA.pdf`) & test suite terkait

**Keputusan & Rencana Perubahan:**
- Tidak ada lagi kolom `Alpa` di Excel/UI maupun status `Tidak hadir` pada status absensi/aktivitas dan koreksi admin; gunakan status **`Belum absen`** (`NoRecord`) saja.
- Pastikan opsi koreksi non-hadir admin hanya mencakup `Izin`, `Sakit`, dan `Cuti` (atau bila menghapus koreksi status sebelumnya, kembalikan ke kondisi normal/tanpa status `Absent`).
- Periksa apakah ada data/enum `absent` di migrasi, seeder (`DemoDataSeeder`), dan test yang perlu disesuaikan.

---

### K2. Kebijakan lembur lebih dari 4 jam
**Area terdampak:**
- `app/Actions/Attendance/RecordAttendance.php`, `app/Services/Attendance/AttendanceCorrectionSideEffects.php`
- `app/Services/Reporting/AttendanceReportRowBuilder.php`, `EmployeePayrollSummaryCollector.php`, `AttendanceReportSupplementarySheets.php`
- `docs/superpowers/specs/2026-12-09-pertimbangkan perbaikan revisi.md` (poin 3)

**Keputusan Terkonfirmasi:**
- Lembur lebih dari 4 jam **tetap masuk total perhitungan Excel** (seperti perilaku desain saat ini) dan pada tampilan web **tetap berstatus `Perlu ditinjau`** (`OvertimeState::NeedsReview`).
- Perbarui poin 3 di `2026-12-09-pertimbangkan perbaikan revisi.md` agar tidak hanya membahas status `Pending`, tetapi juga mencatat keputusan eksplisit untuk lembur > 4 jam (seperti kasus lupa Clock Out yang menghasilkan durasi misalnya 14 jam).

---

## B. Prioritas Tinggi (Bug & Keamanan Operasional)

### T1. Periode kerja tertimpa saat data pegawai diedit — P1
**File:** `app/Actions/Employee/Administration/UpdateEmployee.php`

**Masalah:**
- Perbandingan `$data['joined_at'] !== $originalJoinedAt` membandingkan string (`Y-m-d`) dengan objek `Carbon` hasil `$employee->getOriginal('joined_at')`, sehingga selalu dianggap berubah.
- Untuk pegawai yang pernah dinonaktifkan lalu diaktifkan kembali, mengedit field apa pun (mis. nomor HP) memundurkan `started_at` pada periode yang sedang terbuka (`whereNull('ended_at')`) ke `joined_at`. Akibatnya masa nonaktif ikut terhitung aktif.

**Perbaikan:**
- Gunakan `$employee->wasChanged('joined_at')` setelah `$employee->update(...)`.
- Ubah `started_at` pada **periode paling awal** (`orderBy('started_at')->orderBy('id')->first()`), bukan pada periode yang sedang terbuka (`whereNull('ended_at')`).
- Tambahkan test regresi untuk pegawai yang pernah dinonaktifkan lalu diaktifkan kembali.

---

### T2. Email berhuruf besar membuat reset password gagal tanpa pesan — P1
**File:** `app/Models/User.php`, `app/Actions/Employee/Administration/CreateEmployee.php`, `app/Actions/Employee/Administration/UpdateEmployee.php`, `app/Actions/Employee/RequestEmployeePasswordReset.php`

**Masalah:**
- `CreateEmployee` dan `UpdateEmployee` menyimpan email apa adanya, sedangkan `RequestEmployeePasswordReset` mengubah input ke huruf kecil (`Str::lower(trim($email))`) lalu membandingkan secara ketat. Pegawai dengan email berhuruf besar tidak bisa reset password dan tidak mendapat pesan error.

**Perbaikan:**
- Tambahkan mutator/accessor pada atribut `email` di model `User` agar selalu dinormalisasi ke huruf kecil (`Str::lower(trim($value))`).
- Rapikan data email lama (normalisasi huruf kecil via migrasi/command atau seeder jika perlu) dan tambahkan test.

---

### T3. Ekspor riwayat pegawai tidak dibatasi rentangnya — P1
**File:** `app/Http/Controllers/AttendanceHistoryController.php` (`export`)

**Masalah:**
- Pegawai dapat mengakses `?from=1900-01-01&to=9999-12-31` dan membebani server hingga timeout. Batas maksimal 366 hari baru diterapkan di ekspor admin (`AdminDailyAttendanceController::exportMonth`).
- Saat `from` dikosongkan, `completeHistoryRange` otomatis mengisinya dari `earliestAvailableDate($employee)` yang juga berpotensi melewati 366 hari.

**Perbaikan:**
- Terapkan batas maksimal 366 hari pada `AttendanceHistoryController::export` (konsisten dengan `AdminDailyAttendanceController::exportMonth`), termasuk setelah `completeHistoryRange` mengisi tanggal otomatis dari data terlama.
- Tambahkan test untuk rentang eksplisit > 366 hari maupun `from` kosong dengan riwayat > 366 hari.

---

## C. Perbaikan Kecil

### M1. `CreateOvertimeRequest` memutasi `$scheduledStart` in-place — P2
**File:** `app/Actions/Overtime/CreateOvertimeRequest.php`

**Masalah:** `$scheduledStart->utc()` dipanggil langsung saat pengecekan jendela sesi, mengubah timezone objek aslinya ke UTC sebelum `$scheduledStart->toDateString()` dipanggil. Jika ada sesi terbuka dan lembur dijadwalkan lebih dari 24 jam setelah Clock In pada dini hari, `session_date` mundur sehari dan lembur tidak tertaut.

**Perbaikan:** gunakan `$scheduledStart->copy()->utc()` pada seluruh pembandingan/penyimpanan UTC, serta tambahkan test kasus dini hari lintas +24 jam.

---

### M2. Nomor telepon `+62…` di ekspor daftar pegawai terkena prefiks `'` — P3
**File:** `app/Support/Reporting/ReportCell.php`, `app/Exports/EmployeeDirectoryExport.php`

**Masalah:** proteksi formula injection di `ReportCell::text()` mengawali string berawalan `+` dengan tanda kutip tunggal (`'`), sehingga nomor telepon `+62…` tampil sebagai `'+62…`.

**Perbaikan:** kecualikan pola nomor telepon valid (mis. `/^\+[0-9\s\-()]{6,30}$/`) dari awalan `'`, atau gunakan helper/opsi khusus sel nomor telepon di `EmployeeDirectoryExport`, sambil tetap memblokir karakter formula berbahaya (`=`, `@`, `-`, atau `+` non-telepon). Tambahkan unit test di `ReportCell` / export test.

---

### M3. `recordForgotFullDay` belum memeriksa `joined_at` dan `EmploymentPeriod` — P2
**File:** `app/Actions/Attendance/AdminAttendanceCorrectionService.php` (`recordForgotFullDay`)

**Masalah:** admin dapat menyimpan absensi lupa 1 hari penuh sebelum `joined_at` atau di luar `EmploymentPeriod` aktif, tetapi data tersebut tidak muncul di rekap Excel.

**Perbaikan:** terapkan validasi `joined_at` dan `EmploymentPeriod` (serta tanggal absensi lokal) di `recordForgotFullDay` seperti pada `correctNonPresentStatus`, lalu tambahkan test.

---

### M4. Validasi format tanggal pengajuan cuti/izin/sakit — P3
**File:** `app/Http/Controllers/LeaveRequestController.php` (`store`)

**Masalah:** `start_date`/`end_date` divalidasi dengan rule `date` lalu string mentahnya dipakai langsung pada query tumpang tindih (`whereDate`).

**Perbaikan:** ganti rule validasi menjadi `date_format:Y-m-d` dan gunakan string tervalidasi/`toDateString()` yang konsisten. Tambahkan test input format tanggal non-`Y-m-d`.

---

### M5. Pesan exception mentah ditampilkan pada ekspor yang gagal — P3
**File:** `app/Jobs/GenerateExportJob.php` (`failed`)

**Masalah:** `GenerateExportJob::failed()` menyimpan `$exception?->getMessage()` ke `error_message`, yang kemudian ditampilkan langsung kepada pengguna di halaman Pusat Unduhan (`/ekspor`).

**Perbaikan:** simpan pesan umum yang ramah pengguna pada `error_message` (mis. `'Export gagal diproses. Silakan coba lagi atau persempit rentang tanggal.'`) dan catat detail `$exception` lengkap ke log (`report($exception)` / `Log::error(...)`). Tambahkan test.

---

## D. Status Area "Belum Direview" — SELESAI

Hasil pengecekan lanjutan terhadap bagian D di `2026-12-09-perbaikan revisi.md`:
- **Sudah dicek & aman:** formula injection pada ekspor Excel (`ReportCell::text`), whitelist & otorisasi `AdminPengajuanDispatchController`, pencarian `{!! !!}` pada view Blade, serta registrasi persistent middleware Livewire.
- **Audit penuh perhitungan status harian & pembulatan/builder ekspor — selesai, tanpa perubahan kode:**
  - `DailyAttendanceStatusService` konsisten: urutan evaluasi (koreksi admin → GPS tak terverifikasi → konflik leave types → leave+event bersamaan → leave only → no-events + overtime anomaly → unanchored events → clock-in-only/open-session → durasi/threshold → present/incomplete); `overtimeAnomalyReason` sesuai aturan lembur > 4 jam (`OvertimeState::NeedsReview` → `Perlu ditinjau`), selaras keputusan K2.
  - `AttendanceReportRowBuilder`: durasi per sesi hanya untuk pasangan 1-in/1-out valid, `$minutes > 0`; `MAX_ROWS = 10000` tetap ada (T3 menambah gate 366 hari di export pegawai).
  - `EmployeePayrollSummaryCollector`: agregat `present/incomplete/needs_review/permission/sick/leave` (tanpa `absent`, sesuai K1); `formatRoundedHours` = `intdiv(max(0,$m)+30,60)` (round half-up jam); desimal `round($m/60, 2)`; sheet admin Ringkasan sengaja tanpa kolom Incomplete (hanya self-service yang punya kolom `Tidak Lengkap`) — bukan bug.
  - `finalizedOvertimeMinutes` (query service) faithful terhadap `AttendanceReportBuilder::finalOvertimeMinutes`; tidak ada pembulatan bermasalah.
- **Backup Google Drive (`AttendanceSelfieDriveBackup`) — diverifikasi aman, tanpa perubahan kode:** verify-before-delete lokal, checksum MD5 + ukuran, metadata remote dicek sebelum download, token OAuth di-cache dengan expiry-60s, kegagalan upload → `drive_backup_status=Failed` + throw.
- **Eksekusi penuh test suite** — lihat bagian "Hasil Eksekusi" di bawah.

---

## Daftar Periksa (Urutan Pengerjaan Disarankan)

- [x] **1. (T1)** Perbaiki sync `joined_at` di `UpdateEmployee` pakai `wasChanged('joined_at')` dan perbarui periode kerja paling awal + test — `UpdateEmployee.php` memakai `wasChanged('joined_at')` dan menggeser periode kerja **paling awal** (`orderBy('started_at')->orderBy('id')->first()`), bukan periode terbuka. Test regresi reaktivasi pegawai ada di `EmploymentPeriodTest` (10/10 lulus).
- [x] **2. (T2)** Tambah mutator normalisasi huruf kecil pada `User::$email`, rapikan data lama, dan verifikasi reset password + test — mutator `email()` di `User` (lowercase+trim); `CreateEmployee`/`UpdateEmployee`/`AdminEmployeeController` menormalkan sebelum simpan/banding; migrasi `normalize_user_emails_to_lowercase` menolak duplikat (throw) dan menormalkan data lama; perbandingan email memakai nilai ternormalisasi. Test reset password lulus (21/21 dengan EmploymentPeriodTest).
- [x] **3. (T3)** Batasi rentang `AttendanceHistoryController::export` maksimal 366 hari (termasuk saat `from` kosong) + test — `abort(422)` bila rentang (setelah `completeHistoryRange` mengisi otomatis dari `earliestAvailableDate`) melebihi 366 hari. Test ada di `AttendanceHistoryExportTest`.
- [x] **4. (K1)** Hapus status `Tidak hadir` (`DailyAttendanceStatus::Absent`) dan kolom `Alpa` di UI, koreksi admin, & ekspor; gunakan `Belum absen` saja + perbarui test & docs — case enum, `DomainStatusPresentation`, `EmployeePayrollSummaryCollector` (HEADINGS + agregat `absent`), `DailyAttendanceReportQueryService`, `AdminAttendanceCorrectionService`, validasi `status` di `AdminDailyAttendanceController`, view dashboard/rekap-harian/modal koreksi, CSS `.is-absent`, docs (`SERVICES.md`, `GLOSSARY.md`). Migrasi data baru menghapus baris `daily_status_corrections` ber-`status='absent'` (keputusan dicatat di bawah). Suite terkait lulus.
- [x] **5. (K2)** Dokumentasikan keputusan lembur > 4 jam (tetap masuk total Excel, status web `Perlu ditinjau`) dan selaraskan `pertimbangkan perbaikan revisi.md` — poin 3 mendapat sub-bagian "Keputusan terkonfirmasi (10 Desember 2026)": lembur > 4 jam tetap masuk total Excel + tampil `Perlu ditinjau` (`OvertimeState::NeedsReview`), termasuk kasus lupa Clock Out durasi ~14 jam; penyesuaian lewat koreksi/review admin, bukan mengecualikan dari ekspor.
- [x] **6. (M1)** Perbaiki mutasi `$scheduledStart->copy()->utc()` di `CreateOvertimeRequest` + test dini hari > 24 jam — 3 pemanggilan `->utc()` yang memutasi in-place diganti `->copy()->utc()`; test regresi "keeps the scheduled local date when overtime is more than 24 hours after an early-morning clock in" di `OvertimeWorkflowTest` (51 lulus).
- [x] **7. (M2)** Kecualikan pola nomor telepon `+62…` dari prefiks `'` di `ReportCell::text` / `EmployeeDirectoryExport` + test — method baru `ReportCell::phone()` (pola valid `/^\+[0-9\s\-()]{6,30}$/` dikembalikan apa adanya; selain itu fallback ke `text()` sehingga formula tetap terproteksi); `EmployeeDirectoryExport` memakainya untuk kolom Nomor Telepon. Unit test di `ReportCellTest`.
- [x] **8. (M3)** Tambah validasi `joined_at` & `EmploymentPeriod` pada `AdminAttendanceCorrectionService::recordForgotFullDay` + test — sebelum membuat record, tanggal divalidasi terhadap `joined_at` dan periode kerja (`started_at <= tanggal` dan `ended_at` null/`>=` tanggal); di luar itu throw `ValidationException` dengan key `clock_in_local`. Test di `AdminAttendanceCorrectionWorkflowTest` ("rejects forgot full day before joined_at or outside the employment period").
- [x] **9. (M4)** Ganti validasi `start_date`/`end_date` di `LeaveRequestController::store` ke `date_format:Y-m-d` + test — rule diubah, query tumpang tindih memakai string tervalidasi (`whereDate`); test "rejects leave request dates that are not in Y-m-d format" di `LeaveRequestWorkflowTest` (20 lulus).
- [x] **10. (M5)** Ganti `error_message` mentah di `GenerateExportJob::failed()` menjadi pesan umum & catat detail ke log + test — `error_message` = `'Export gagal diproses. Silakan coba lagi atau persempit rentang tanggal.'`, exception dilaporkan via `report($exception)`; import `Str` dihapus. Test di `GenerateExportJobTest` (5 lulus).
- [x] **11. (D)** Selesaikan audit penuh perhitungan status/ekspor, backup Google Drive, dan jalankan seluruh test suite — audit tanpa perubahan kode (lihat bagian D); suite penuh dijalankan; hasil di bawah.

## Hasil Eksekusi (10 Desember 2026)

- `vendor/bin/pint --dirty --format agent` dijalankan (3 file diformat: `UpdateEmployee.php`, `normalize_user_emails_to_lowercase.php`, `LeaveRequestWorkflowTest.php`); re-test `EmploymentPeriodTest|LeaveRequestWorkflowTest` → 30/30 lulus.
- Suite penuh `php artisan test`: **879 tests — 869 lulus, 1 gagal (sudah diperbaiki & diverifikasi 10/10 lulus: `ExportSuiteEnhancementsTest` salah posisi kolom setelah penghapusan Alpa — kolom Total Jam Kerja/Total Lembur pindah ke I/J), 8 error, 1 skipped.**
- **8 error diverifikasi bukan dari pekerjaan ini:**
  1. `DemoDataSeederTest` — seeder `DemoDataSeeder.php:437` mengisi `attachment_path` pada insert `attendance_corrections`, tetapi migration HEAD tidak memiliki kolom itu. Diverifikasi pre-existing: `git stash -u` lalu run test pada tree bersih → error identik.
  2. `ReleaseBootTest` (×2) + `ReleasePackageTest` (×5) — gagal by-design karena working tree kotor (`git status --porcelain` menunjukkan file berubah; pesan eksplisit meminta checkout bersih). Baru lulus setelah commit — commit belum dilakukan.
- `npm run test:js`: **3 failure**, semuanya di `tests/js/date-picker.test.js` (format `j F Y` vs aktual `d F Y`). Tidak ada perubahan JS sama sekali di diff ini (`git diff -- '*.js' tests/js resources/js` kosong) → pre-existing dan tidak terkait.
- **Keputusan implementasi yang perlu dicatat:**
  - K1: baris `daily_status_corrections` ber-`status='absent'` dihapus via migrasi `delete_absent_daily_status_corrections` (kembali ke kondisi netral/`Belum absen`), bukan dipetakan ke status lain.
  - T3: gate 366 hari diterapkan *setelah* `completeHistoryRange` agar berlaku juga saat `from` dikosongkan.
  - M2: proteksi formula injection di `ReportCell::text()` tidak dilemahkan; nomor telepon `+62…` hanya lolos lewat method `phone()` yang khusus.
  - M5: detail exception hanya ke log/`report()`; pengguna hanya melihat pesan generik.
- Belum di-commit (menunggu keputusan pemilik).
