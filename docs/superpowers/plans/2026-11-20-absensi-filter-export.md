# Rencana Implementasi: Sistem Filter & Export Absensi Admin

> **Eksekusi mengikuti Matt Pocock flow:** gunakan `/grill-with-docs` bila perlu mempertajam, lalu `/to-spec` dan `/to-tickets` jika multi-session, kemudian `/implement` per ticket dengan `/tdd`, dan tutup dengan `/code-review`. Checklist di bawah hanya tracker.

**Goal:** Membangun sistem filter dan export absensi yang fleksibel untuk admin PT SanMal: jam kerja fleksibel tanpa keterlambatan, deteksi anomali lupa clock-out, koreksi absensi admin dengan notifikasi ke pegawai, dan export 4 sheet terpisah via background job.

**Architecture:** Perbaikan logika status harian di `DailyAttendanceStatusService`, penambahan notification saat koreksi, pembuatan Laravel Job/Queue untuk export berat, dan pengaturan controller export untuk memdispatch job alih-ansi memproses secara sinkron.

**Tech Stack:** Laravel 13, PHP 8.5, Pest, Laravel Queue (database), Maatwebsite Excel, Notification database channel.

**Spec:** Requirement dari admin (chat): jam kerja fleksibel, tidak ada keterlambatan, weekend tanpa batasan, lupa clock-out ditandai needs_review, koreksi admin + notifikasi pegawai, export lembur dan izin dalam sheet terpisah, background job untuk export panjang.

## Global Constraints

- PHP 8.5, Pint formatter, Pest test framework, PHPStan level 7.
- Semua nama kolom UI dan export dalam bahasa Indonesia.
- Zona waktu pelaporan: `Asia/Makassar` (WITA), disimpan UTC di database.
- Tidak ada batasan waktu export; export > 1 tahun harus via background job.
- `QUEUE_CONNECTION=database` sudah aktif di `.env`; worker perlu dijalankan via `php artisan queue:work`.
- Seeder dan data demo hanya di environment `local` dan `testing`.
- Superadmin tidak dibuat di seeder; 2 admin + 20 pegawai sudah ada di `DemoDataSeeder`.

## Review Focus

1. Event clock-in tanpa clock-out pada hari yang sama → status `needs_review`, alasan "Lupa clock-out".
2. Admin mengubah `DailyStatusCorrection` atau `AttendanceCorrection` → pegawai terkait mendapat notifikasi database.
3. Export menghasilkan 4 sheet: Ringkasan, Detail, Lembur, Izin/Cuti; difilter sesuai layar admin.
4. Export tidak memblokir HTTP response; job diantrekan, admin diberi notifikasi saat file siap diunduh.
5. Tanpa filter tanggal → default bulan berjalan (bukan seluruh histori).

---

### Task 1: Deteksi anomali lupa clock-out → needs_review (SUDAH IMPLEMENTED)

**Files:**
- Modify: `app/Services/DailyAttendanceStatusService.php` (method `resolveStatus`, sekitar baris 251-266)
- Create: `tests/Feature/AttendanceStatusAnomalyTest.php`

**Interfaces:**
- Consumes: `Collection<int, AttendanceRecord> $events`, `Collection<int, LeaveRequest> $leaveRequests`, `?DailyStatusCorrection $correction`
- Produces: array dengan `status` = `DailyAttendanceStatus::NeedsReview` ketika ada clock-in tapi tidak ada clock-out

- [ ] **Step 1: Write failing test** — Buat Pest test yang memverifikasi saat ada 1 clock-in dan 0 clock-out pada tanggal, hasil `status` adalah `needs_review` dan `reason` menyebut lupa clock-out.
- [ ] **Step 2: Run test to verify it fails** — Jalankan `./vendor/bin/pest tests/Feature/AttendanceStatusAnomalyTest.php`
- [ ] **Step 3: Implement perbaikan di `resolveStatus`** — Tambah kondisi: jika `$hasIn && ! $hasOut` → kembalikan `reviewResult` dengan alasan lupa clock-out.
- [ ] **Step 4: Run test to verify it passes** — Jalankan test lagi, harus PASS.
- [ ] **Step 5: Commit** — `git add` dan commit perubahan.

---

### Task 2: Notifikasi ke pegawai saat admin melakukan koreksi absensi (SUDAH IMPLEMENTED)

**Files:**
- Create: `app/Notifications/AttendanceCorrectedNotification.php`
- Modify: `app/Http/Controllers/AdminDailyAttendanceController.php` (method `correctDailyStatus`, baris 82-137) — panggil notifikasi setelah koreksi disimpan
- Modify: `app/Http/Controllers/AdminAttendanceCorrectionController.php` (method `decide`, jika ada) — panggil notifikasi setelah koreksi event disetujui
- Create: `tests/Feature/AttendanceCorrectionNotificationTest.php`

**Interfaces:**
- Consumes: `User $user` (pegawai), `DailyStatusCorrection|AttendanceCorrection $correction`
- Produces: `Notification` disimpan di tabel `notifications` (channel database), bisa dilihat via `NotificationController`

- [ ] **Step 1: Write failing test** — Buat Pest test yang memverifikasi saat admin menyimpan `DailyStatusCorrection`, pegawai terkait memiliki notifikasi di database.
- [ ] **Step 2: Run test to verify it fails** — Jalankan test Pest terkait.
- [ ] **Step 3: Implement `AttendanceCorrectedNotification`** — Class notification dengan channel database, isi pesan bahwa admin melakukan koreksi absensi pada tanggal tertentu.
- [ ] **Step 4: Wire notifikasi ke controller** — Di `correctDailyStatus`, setelah `AuditLog::record`, panggil `Notification::send($employee->user, new AttendanceCorrectedNotification($correction))`.
- [ ] **Step 5: Run test to verify it passes** — Jalankan test, harus PASS.
- [ ] **Step 6: Commit** — `git add` dan commit.

---

### Task 3: Export 4 sheet terpisah (Ringkasan, Detail, Lembur, IzinCuti)

**Files:**
- Modify: `app/Services/AttendanceReportBuilder.php` — tambah method untuk sheet Lembur dan Izin/Cuti, ubah `build` untuk menghasilkan 4 sheet
- Create: `tests/Feature/AttendanceExportSheetsTest.php`

**Interfaces:**
- Consumes: `Builder $employeesQuery`, `Carbon $start`, `Carbon $end`, `AttendanceFilterData $filters`
- Produces: `ReportWorkbook` dengan 4 sheet (`Ringkasan`, `Detail`, `Lembur`, `IzinCuti`)

- [ ] **Step 1: Write failing test** — Buat Pest test yang memverifikasi workbook export memiliki 4 sheet dengan judul yang benar dan data lembur/izin terpisah.
- [ ] **Step 2: Run test to verify it fails** — Jalankan test Pest terkait.
- [ ] **Step 3: Implement sheet Lembur** — Query `OvertimeRequest` dengan `final_start_at` dan `final_end_at`, hitung total menit per pegawai per tanggal.
- [ ] **Step 4: Implement sheet Izin/Cuti** — Query `LeaveRequest` dengan status approved, durasi hari, alasan.
- [ ] **Step 5: Integrasi ke `build`** — Return `ReportWorkbook` dengan 4 `ReportSheet`.
- [ ] **Step 6: Run test to verify it passes** — Jalankan test, harus PASS.
- [ ] **Step 7: Commit** — `git add` dan commit.

---

### Task 4: Background job untuk export panjang (tidak blokir HTTP)

**Files:**
- Create: `app/Jobs/ExportAttendanceReport.php` (implementasi `ShouldQueue`)
- Create: `app/Notifications/ExportAttendanceReportReady.php` (notifikasi selesai export)
- Modify: `app/Http/Controllers/AttendanceHistoryController.php` (method `export`) — dispatch job alih-ansi synchronous Excel download
- Modify: `app/Http/Controllers/AdminAttendanceExportController.php` (method `export`) — sama
- Modify: `app/Http/Controllers/AdminDailyAttendanceController.php` (method `exportMonth`) — sama
- Create: `tests/Feature/AttendanceExportJobTest.php`

**Interfaces:**
- Consumes: `AttendanceFilterData $filters`, `User $adminUser`, `string $reportType`
- Produces: File XLSX di `storage/app/exports`, notifikasi download ke admin

- [ ] **Step 1: Write failing test** — Buat Pest test (mungkin menggunakan `Queue::fake`) yang memverifikasi controller memdispatch `ExportAttendanceReport` alih-ansi memproses langsung.
- [ ] **Step 2: Run test to verify it fails** — Jalankan test Pest.
- [ ] **Step 3: Implement `ExportAttendanceReport` job** — Handle generate 4-sheet workbook, simpan ke `storage/app/exports`, kirim notifikasi selesai.
- [ ] **Step 4: Ubah 3 controller** — Ganti panggilan `Excel::download` langsung dengan `ExportAttendanceReport::dispatch(...)`, balas response segera ke admin.
- [ ] **Step 5: Run test to verify it passes** — Jalankan test, harus PASS.
- [ ] **Step 6: Commit** — `git add` dan commit.

---

### Task 5: Verifikasi akhir dan dokumentasi worker

**Files:**
- Modify: `docs/superpowers/plans/` (dokumen rencana ini)
- Create: `docs/superpowers/plans/2026-11-20-absensi-filter-export-implementation-notes.md` (catatan operasi worker)
- Run: `./vendor/bin/pest --compact`, `vendor/bin/pint --parallel --test`, `phpstan analyse`

**Interfaces:**
- Tidak ada interface baru; verifikasi seluruh alur

- [ ] **Step 1: Jalankan seluruh test suite** — `./vendor/bin/pest --compact`, pastikan nol kegagalan.
- [ ] **Step 2: Jalankan Pint dan PHPStan** — `vendor/bin/pint --parallel --test` dan `phpstan analyse`, pastikan lolos.
- [ ] **Step 3: Uji job secara nyata** — Jalankan `php artisan queue:work` di terminal terpisah, trigger export, verifikasi file terbentuk dan notifikasi datang.
- [ ] **Step 4: Commit akhir** — `git add` dan commit semua perubahan.
- [ ] **Step 5: Sampaikan hasil ke user** — Beri laporan singkat apa yang selesai dan apa yang masih perlu (mis. supervisor/systemd untuk worker production).

---

## Eksekusi

Plan ini tersimpan di `docs/superpowers/plans/2026-11-20-absensi-filter-export.md`.

**Pertanyaan untuk review:** Apakah rencana ini menangkap kebutuhan admin, dan pendekatan eksekusi mana yang kamu pilih?

- **Subagent-driven** — Setiap task dikerjakan subagent terpisah, direview sebelum task berikutnya dimulai. Thorough, tapi mahal konteks.
- **Native** — Saya (agent ini) mengerjakan setiap task dalam session ini, satu reviewer di akhir. Cepat dan murah.

Pilih salah satu, atau saya bisa langsung mulai dengan Task 1 jika setuju.

Saya juga perlu membuat dokumen rencana secara fisik di `docs/superpowers/plans/`. Mari saya buat direktori dan file tersebut.


---

## Revisi 20 Nov 2026

- Task 1 dan Task 2 ternyata sudah terimplementasi di kode saat ini; jangan ulang dari nol.
- Nama sheet Excel tidak boleh mengandung `/`; gunakan `IzinCuti`, bukan `Izin/Cuti`. Sesuaikan `LeaveRequestReport`, controller, dan asersi test.
- Jangan melemahkan test konten menjadi `expect(true)->toBeTrue()`. Controller test cukup memverifikasi dispatch + response; konten workbook diuji di level Job/Service.
- Stale test yang masih mereferensikan `resources/views/pages/employee/⚡attendance.blade.php` harus diarahkan ke `resources/views/livewire/employee/attendance-page.blade.php`.
- Release/deployment test membutuhkan working tree bersih; commit atau stash perubahan sebelum menjalankannya.


---

### Task 6: Perbaikan UI/UX filter & export dengan browser debugging

**Files:**
- Modify: `resources/views/pages/admin/⚡kehadiran.blade.php` (atau komponen admin filter yang relevan)
- Modify: `resources/views/pages/admin/daily-attendance.blade.php`
- Create/modify: `e2e/attendance-filter-export.spec.js` (jika diperlukan)
- Run: browser smoke test terhadap filter, export, notifikasi, dan responsive layout

**Checklist:**
- [ ] Buka halaman admin kehadiran dengan browser, verifikasi filter tanggal/pegawai/proyek berfungsi.
- [ ] Trigger export, pastikan response segera kembali dengan pesan background process.
- [ ] Cek console browser untuk error JS, network request gagal, atau layout rusak.
- [ ] Uji responsive desktop/tablet/mobile, terutama tabel/filter yang overflow.
- [ ] Verifikasi notifikasi selesai export muncul dan link download dapat diakses.
- [ ] Catat temuan UI/UX di plan atau issue sebelum implementasi perbaikan.


---

## Revisi 2 (20 Nov 2026)

- Mekanisme filter dicek: `AttendanceFilterData` dan controller sudah menangani rentang tanggal, pembalikan from/to, default bulan berjalan, dan filter pegawai/proyek/lokasi/jenis kerja/tipe absensi.
- Sheet Excel yang mengandung `/` diperbaiki menjadi `IzinCuti` di `AttendanceReportBuilder` dan `LeaveRequestReport`.
- Test terkait (`AttendanceXlsxExportTest`, `RequestCenterTest`, `AttendanceDateFilterTest`) lulus setelah perubahan.
- Langkah berikutnya: perbaikan UI/UX filter/export dengan browser debugging (Task 6), lalu stabilkan test stale yang masih mereferensikan SFC attendance lama.
