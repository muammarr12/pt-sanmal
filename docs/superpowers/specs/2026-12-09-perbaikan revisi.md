# Perbaikan Revisi — Hasil Review Branch `revisi`

**Repo:** `muammarr12/pt-sanmal` (branch `revisi`)
**Tanggal review:** 09 Desember 2026
**Sumber acuan:** `docs/superpowers/specs/Revisi Client.md` + desain Tahap 1 & 2

Dokumen ini berisi temuan yang **sebaiknya diperbaiki**. Temuan yang butuh keputusan bisnis/klien ada di file terpisah: `pertimbangkan perbaikan revisi.md`.

Prioritas: **P1** = perbaiki sebelum produksi, **P2** = perbaiki dalam revisi ini, **P3** = rapikan bila sempat.

---

## A. Keamanan

### A1. `trustProxies(at: '*')` — P1
**File:** `bootstrap/app.php`

**Status:** Sudah diimplementasikan pada commit `56383f4`; pengujian `TrustedProxyAndHostTest` lulus. Rincian implementasi ada di [plan tahap 2 A1, A5–A7](../plans/2026-12-09-perbaikan-revisi-tahap-2-a1-a5-a7.md#task-1-konfigurasi-proxy-host-dan-contoh-environment-a1-dan-a7). Nilai IP proxy produksi tetap harus ditetapkan sesuai topologi deployment.

---

### A2. Foto profil disimpan di disk `public` — P1
**File:** `resources/views/pages/employee/⚡profil.blade.php`, `app/Http/Controllers/ProfilePhotoController.php`

**Status:** Rincian pekerjaan dipindahkan ke [plan tahap 1 A2–A4](../plans/2026-12-09-perbaikan-revisi-tahap-1-a2-a4.md#task-1-pindahkan-foto-profil-ke-disk-privat). Sudah diimplementasikan pada commit `725cd62`.

---

### A3. Perubahan data sensitif tanpa jejak — P1
**File:** `⚡profil.blade.php` (`savePersonalData`), `EmployeeDocumentController`

**Status:** Rincian pekerjaan dipindahkan ke [plan tahap 1 A2–A4](../plans/2026-12-09-perbaikan-revisi-tahap-1-a2-a4.md#task-2-audit-dan-notifikasi-untuk-data-pribadi-sensitif). Sudah diimplementasikan pada commit `12ff741`. Enkripsi isi file tetap opsional; plan mempertahankan penyimpanan privat dan tidak menambahkan enkripsi.

---

### A4. Jam lembur manual tanpa batas — P1
**File:** `app/Http/Controllers/Admin/Pengajuan/AdminOvertimeRequestController.php` (`finalize`)

**Status:** Rincian pekerjaan dipindahkan ke [plan tahap 1 A2–A4](../plans/2026-12-09-perbaikan-revisi-tahap-1-a2-a4.md#task-3-batasi-finalisasi-jam-lembur-manual). Sudah diimplementasikan pada commit `16f7d4b`. Kebijakan batas durasi 4 jam tidak ditetapkan oleh plan ini.

---

### A5. Properti publik Livewire tidak dikunci — P3
**File:** `app/Livewire/Employee/AttendancePage.php`

**Status:** Implementasi ada di workspace; `todayDate` dikunci dan nilai kalender divalidasi sebelum dipakai. Tes terkait absensi lulus. Rincian dan checklist ada di [plan tahap 2 A1, A5–A7](../plans/2026-12-09-perbaikan-revisi-tahap-2-a1-a5-a7.md#task-2-kunci-dan-validasi-properti-kalender-livewire-a5).

---

### A6. Ekspor rentang tanpa batas — P3
**File:** `AdminDailyAttendanceController::exportMonth`

**Status:** Implementasi ada di workspace; rentang eksplisit dibatasi maksimal 366 tanggal dan `to` tanpa `from` ditolak. Tes ekspor terkait lulus. Rincian dan checklist ada di [plan tahap 2 A1, A5–A7](../plans/2026-12-09-perbaikan-revisi-tahap-2-a1-a5-a7.md#task-3-batasi-rentang-ekspor-maksimal-366-tanggal-a6).

---

### A7. Tidak ada `.env.example` — P2
**Masalah:** variabel konfigurasi tidak terdokumentasi (mis. `ATTENDANCE_*`, zona waktu pelaporan, backup Drive, mail, queue).

**Status:** `.env.example` dibuat pada commit `56383f4`, dilengkapi dokumentasi `SESSION_COOKIE`, dan seluruh 173 key environment dari `config/*.php` sudah tercakup. Lihat [plan tahap 2 A1, A5–A7](../plans/2026-12-09-perbaikan-revisi-tahap-2-a1-a5-a7.md#task-1-konfigurasi-proxy-host-dan-contoh-environment-a1-dan-a7) dan [task verifikasi `.env.example`](../plans/2026-12-09-perbaikan-revisi-tahap-2-a1-a5-a7.md#task-4-verifikasi-dan-catat-konfigurasi-environment-a7).

---

### A8. Catatan: fitur lihat password sementara — informasi
**File:** `RevealTemporaryPassword`

Sudah punya audit log dan masa kedaluwarsa, jadi cukup. Perlu disadari bahwa admin secara teknis bisa login sebagai pegawai yang belum aktivasi. Pastikan SOP internal menyebutkan hal ini.

---

## B. Bug dan celah logika

### B1. Koreksi status non-hadir tidak konsisten dengan lampiran wajib (poin 5) — P2
**File:** `AdminAttendanceCorrectionService::correctNonPresentStatus`

**Masalah**
- Admin dapat menetapkan Sakit/Cuti/Izin hanya dengan alasan teks, tanpa lampiran dan tanpa `LeaveRequest`. Ini melemahkan aturan "lampiran wajib" dari client.
- Tidak ada validasi tanggal di masa depan atau di luar masa kerja pegawai (`joined_at` / `EmploymentPeriod`).

**Perbaikan**
- Tolak tanggal di masa depan.
- Tolak tanggal sebelum `joined_at` atau di luar `EmploymentPeriod` aktif.
- **Keputusan:** koreksi Sakit/Cuti/Izin wajib tertaut ke `LeaveRequest` berstatus Approved, berlampiran, bertipe status yang sama, dan mencakup tanggal koreksi. Alur pengajuan pegawai sudah mewajibkan lampiran. Koreksi Tidak hadir tetap memakai alasan admin.
- Implementasi juga membatasi rentang pengajuan cuti/izin/sakit maksimal 30 hari, paling jauh 7 hari ke belakang, dan paling jauh 1 tahun ke depan.

**Status:** Implementasi selesai di workspace; validasi tanggal masa depan, `joined_at`, `EmploymentPeriod`, dan syarat `LeaveRequest` berstatus Approved + berlampiran sudah diterapkan di `AdminAttendanceCorrectionService::correctNonPresentStatus`. Tes di `AdminAttendanceCorrectionWorkflowTest` lulus.

---

### B2. `recordForgotFullDay` bisa menimpa lembur yang ditolak — P2
**File:** `AdminAttendanceCorrectionService::recordForgotFullDay`

**Masalah:** query `$existingScheduledOvertime` tidak mengecualikan `approval_status = Rejected`. Lembur yang sebelumnya ditolak akan diubah diam-diam menjadi `Approved`.

**Perbaikan:** tambahkan `->where('approval_status', '!=', OvertimeApprovalStatus::Rejected->value)`, atau tolak dengan pesan jelas bila ada lembur Rejected pada tanggal tersebut. Catat perubahan di audit log bila tetap ditimpa.

**Status:** Implementasi selesai di workspace; lembur terjadwal berstatus `Rejected` ditolak dengan `ValidationException` dan query `$existingScheduledOvertime` mengecualikan `OvertimeApprovalStatus::Rejected`. Tes di `AdminAttendanceCorrectionWorkflowTest` lulus.

---

### B3. `created_by` ikut tertimpa saat koreksi status diperbarui — P3
**File:** `AdminAttendanceCorrectionService::upsertDailyStatusCorrection`

**Masalah:** `$correction->update([... 'created_by' => $actor->id])` menghapus pembuat asli dari baris. Info asli hanya ada di audit log.

**Perbaikan:** simpan pembuat asli dan catat pengubah di audit log.

**Status:** Implementasi selesai di workspace; pembaruan `DailyStatusCorrection` mempertahankan `created_by` asli dan mencatat `created_by` serta `userId` pengubah pada `AuditLog`. Tes di `AdminAttendanceCorrectionWorkflowTest` lulus.

---

### B4. Lembur ditolak tanpa foto bisa menggantung — P2 (keyakinan sedang)
**File:** `RecordAttendance`, `DecideOvertimeRequest`

**Masalah:** jika lembur ditolak saat `start_record_id` masih null, `state` tetap `Scheduled`/`AwaitingPhoto`. Setelah Clock Out, kondisi `start_record_id !== null || state === NeedsReview` tidak terpenuhi, sehingga lembur tidak pernah ditutup.

**Perbaikan**
- Pastikan ada job/aturan yang menutup lembur ditolak saat Clock Out (set `state = Cancelled` atau `Completed` tanpa durasi + isi `clock_out_record_id`).
- Tambahkan test: tolak lembur tanpa foto → Clock Out → state akhir tidak lagi `Scheduled`.
- Verifikasi dulu apakah sudah ada penanganan di tempat lain sebelum mengubah.

**Status:** Implementasi selesai di workspace; pada `RecordAttendance::handle`, saat Clock Out lembur `Rejected` dengan `start_record_id === null` ditutup dengan `state = Cancelled`, `clock_out_record_id`, dan `completed_at`. Tes di `AttendanceTimestampCorrectionTest` dan `OvertimeWorkflowTest` lulus. (Catatan: jalur lupa pulang admin via `AttendanceCorrectionSideEffects::afterClockOutCreated` menandai kasus tanpa `start_record_id` sebagai `NeedsReview`.)

---

### B5. Urutan "event terakhir" tidak konsisten — P3
**File:** `RecordAttendance` (Clock Out), `AttendancePage::syncDefaultsFromOpenSession`

**Masalah:** query memakai `orderByDesc('recorded_at')`, sedangkan `AdminAttendanceCorrectionService::completeClockOut` memakai `effectiveRecordedAt()`. Setelah ada koreksi, default zona waktu/jenis kerja bisa berbeda antar jalur.

**Perbaikan:** ambil event dengan `approvedCorrection`, lalu urutkan memakai `effectiveRecordedAt()` seperti di service admin. Satukan di satu helper (mis. di `AttendanceSessionQuery`).

**Status:** Implementasi selesai di workspace; disatukan melalui `AttendanceSessionQuery::latestStartEvent` dan dipakai oleh `RecordAttendance`, `AttendancePage::syncDefaultsFromOpenSession`, dan `AdminAttendanceCorrectionService::completeClockOut`. Tes di `AttendanceTimestampCorrectionTest` lulus.

---

### B6. Notifikasi setelah commit bisa memicu 500 — P3
**File:** semua aksi di `AdminAttendanceCorrectionService`, `AdminOvertimeRequestController`

**Masalah:** `->notify(...)` dipanggil setelah transaksi selesai. Jika notifikasi tidak di-queue dan gagal (mis. SMTP), admin melihat error padahal data sudah tersimpan.

**Perbaikan:** pastikan notifikasi `implements ShouldQueue`, atau bungkus `try/catch` + `report($e)` agar kegagalan kirim tidak menggagalkan respons.

**Status:** Implementasi selesai di workspace; dibungkus melalui `SafeNotificationSender::send` (`try/catch` + `report($exception)`) pada seluruh aksi `AdminAttendanceCorrectionService`, `AdminOvertimeRequestController`, dan `DecideOvertimeRequest`. Unit test `SafeNotificationSenderTest` lulus.

---

### B7. Tanggal cuti/izin/sakit tanpa batas — P2
**File:** `LeaveRequestController::store`

**Masalah:** `start_date`/`end_date` hanya divalidasi sebagai tanggal. Rentang bertahun-tahun, tanggal jauh di masa depan, atau tanggal mundur untuk menutup Alpa dapat diajukan. Rentang panjang juga membebani perhitungan status harian.

**Perbaikan**
- **Keputusan implementasi sementara:** maksimal 30 hari per pengajuan; tanggal mulai paling jauh 7 hari ke belakang; tanggal mulai dan selesai paling jauh 1 tahun ke depan. Batas backdate berlaku sama untuk Izin, Sakit, dan Cuti.
- Batas ini diterapkan di `LeaveRequestController::store`; perlu disahkan klien sebelum rilis produksi.

**Status:** Implementasi selesai di workspace; batas 30 hari, 7 hari ke belakang, dan 1 tahun ke depan diterapkan di `LeaveRequestController::store`. Tes di `LeaveRequestWorkflowTest` lulus; batas sementara ini tetap menunggu pengesahan klien sebelum rilis produksi.

---

## C. Konsistensi dengan revisi client dan kebersihan kode

### C1. Dokumen teknis usang — P2
**File:** `docs/ROUTES.md`, `docs/CONTROLLERS.md`, `docs/SERVICES.md`, `docs/ARCHITECTURE.md`, `docs/EMPLOYEE_FLOWCHART.md`, `docs/PANDUAN_PENGGUNA.pdf`

**Masalah:** masih menyebut Klien/Lokasi/Proyek dan `koreksi-absensi`, dengan catatan "diverifikasi pada commit `3b18de0`".

**Perbaikan:** regenerasi daftar route dari router (`php artisan route:list`), perbarui daftar controller/service, perbarui flowchart dan panduan pengguna. Bersihkan juga sisa referensi `AttendanceFinding`.

**Status:** Selesai di workspace; `ROUTES.md` diregenerasi dari `php artisan route:list --json` (96 route non-vendor), `CONTROLLERS.md` dan `SERVICES.md` diperbarui lewat reflection PHP (21 enum, tanpa Klien/Lokasi/Proyek/`AttendanceFinding`), `ARCHITECTURE.md` dan `EMPLOYEE_FLOWCHART.md` diselaraskan, serta `PANDUAN_PENGGUNA.pdf` (v1.1, 11 halaman) diterbitkan ulang.

---

### C2. Spec tidak sinkron dengan kode — P3
**Masalah:** desain Tahap 1 & 2 menyebut poin 8 dan 9 "ditunda", padahal upload KTP/NPWP/rekening dan 6 jabatan sudah diimplementasi.

**Perbaikan:** perbarui bagian Non-Goals di dokumen desain, atau tambahkan catatan status terkini di bagian atas tiap dokumen.

**Status:** Selesai di workspace; status dan bagian Non-Goals pada `2026-12-08-revisi-client-tahap-1-design.md` dan `2026-12-08-revisi-client-tahap-2-design.md` sudah disinkronkan dengan implementasi terkini.

---

### C3. Poin 10 di `Revisi Client.md` kosong — P3
**Perbaikan:** isi, atau hapus nomor 10 bila memang tidak ada permintaan. Konfirmasi ke client bila ada permintaan yang belum tercatat.

**Status:** Selesai di workspace; nomor `10.` yang kosong di `docs/superpowers/specs/Revisi Client.md` dihapus sesuai konfirmasi pengguna.

---

### C4. Kolom yatim `attendance_corrections.attachment_path` — P3
**File:** `database/migrations/2026_10_20_180954_create_attendance_records_table.php`, `app/Models/AttendanceCorrection.php`

**Masalah:** kolom sisa fitur pengajuan koreksi pegawai yang sudah dihapus. Default `status = 'pending'` juga sisa alur lama.

**Perbaikan:** hapus kolom langsung di migrasi (belum produksi, sesuai pendekatan *hard drop*). Tinjau juga `decision_seen_at` dan default `status`.

**Status:** Selesai di workspace; kolom `attachment_path` dan `decision_seen_at` dihapus dari migrasi serta `AttendanceCorrection::$fillable`/`casts()`/PHPDoc, dan default `status` diubah ke `'approved'`. Terverifikasi di `MasterDataRemovalTest`.

---

### C5. Format tanggal seluruh halaman (poin 7) belum terverifikasi — P2
**Perbaikan:** audit seluruh view dan ekspor yang menampilkan tanggal; pastikan semuanya lewat `DisplayDateTime`/`IndonesianDate`. Cari pemakaian `->format('...')`, `toDateString()`, dan `Y-m-d` yang tampil langsung ke pengguna.

**Status:** Selesai di workspace; seluruh view dan ekspor diaudit dan pemformatan diselaraskan melalui `DisplayDateTime`/`IndonesianDate` — termasuk konversi UTC ke zona pelaporan pada `LeaveRequestsList`, `AdminDashboardController` (heading hari ini pegawai), `date-calendar-filter` (locale `id`), `row-detail-panel`, `⚡lembur.blade.php`, `attendance-page.blade.php`, `ekspor/index.blade.php`, `⚡rekap-harian.blade.php`, `dashboard.blade.php`, dan `riwayat-absensi/index.blade.php`. Tes di `DisplayDateTimeAndPolishTest` lulus.

---

## D. Area yang belum direview (disarankan dicek)

1. **Formula injection pada ekspor Excel** — nama, alasan, dan alamat dari input pegawai yang berawalan `=`, `+`, `-`, `@` dapat dieksekusi saat dibuka di Excel. Cek apakah ada sanitasi.
2. `AdminPengajuanDispatchController` — menerima `{type}/{model}` dari URL; pastikan whitelist `type` dan otorisasi per model.
3. `DailyAttendanceStatusService` dan `AttendanceReportRowBuilder` — kebenaran zona waktu, pembulatan jam, dan status.
4. Halaman Livewire `rekap-harian` dan view Blade — cek XSS (`{!! !!}`) dan otorisasi aksi.
5. `GenerateExportJob`, backup Google Drive, dan suite test.

---

## Daftar periksa

- [x] A1 Batasi `trustProxies` + `trustHosts` — selesai pada commit `56383f4`; nilai proxy produksi perlu diisi sesuai deployment
- [x] A2 Pindahkan foto profil ke disk privat — dirinci di [plan tahap 1 A2–A4](../plans/2026-12-09-perbaikan-revisi-tahap-1-a2-a4.md#task-1-pindahkan-foto-profil-ke-disk-privat); selesai (commit `725cd62`)
- [x] A3 Audit log + notifikasi untuk data sensitif — dirinci di [plan tahap 1 A2–A4](../plans/2026-12-09-perbaikan-revisi-tahap-1-a2-a4.md#task-2-audit-dan-notifikasi-untuk-data-pribadi-sensitif); selesai (commit `12ff741`)
- [x] A4 Batasi rentang `finalize` lembur — dirinci di [plan tahap 1 A2–A4](../plans/2026-12-09-perbaikan-revisi-tahap-1-a2-a4.md#task-3-batasi-finalisasi-jam-lembur-manual); selesai (commit `16f7d4b`)
- [x] A5 Kunci properti Livewire — selesai di workspace; lihat [plan tahap 2](../plans/2026-12-09-perbaikan-revisi-tahap-2-a1-a5-a7.md#task-2-kunci-dan-validasi-properti-kalender-livewire-a5)
- [x] A6 Batasi rentang ekspor — selesai di workspace; lihat [plan tahap 2](../plans/2026-12-09-perbaikan-revisi-tahap-2-a1-a5-a7.md#task-3-batasi-rentang-ekspor-maksimal-366-tanggal-a6)
- [x] A7 Tambah `.env.example` — semua 173 key dari konfigurasi sudah didokumentasikan
- [x] B1 Validasi tanggal kerja dan syarat `LeaveRequest` untuk koreksi status — selesai di workspace
- [x] B2 Jangan timpa lembur Rejected — selesai di workspace
- [x] B3 Pertahankan `created_by` dan audit identitas pembuat — selesai di workspace
- [x] B4 Tutup lembur ditolak tanpa foto — selesai di workspace
- [x] B5 Satukan urutan event terakhir berdasarkan waktu efektif — selesai di workspace
- [x] B6 Amankan notifikasi setelah commit dari kegagalan transport — selesai di workspace
- [x] B7 Batasi rentang dan tanggal pengajuan cuti — selesai di workspace; batas sementara perlu disahkan klien sebelum rilis produksi
- [x] C1 Perbarui dokumen teknis — selesai di workspace (`ROUTES.md`, `CONTROLLERS.md`, `SERVICES.md`, `ARCHITECTURE.md`, `EMPLOYEE_FLOWCHART.md`, `PANDUAN_PENGGUNA.pdf`)
- [x] C2 Sinkronkan spec — selesai di workspace (dokumen desain Tahap 1 & 2)
- [x] C3 Isi/hapus poin 10 — selesai di workspace (nomor 10 kosong dihapus)
- [x] C4 Hapus kolom yatim — selesai di workspace (`attachment_path`, `decision_seen_at`, default `status`)
- [x] C5 Audit format tanggal — selesai di workspace (audit view/ekspor + perbaikan konsistensi `DisplayDateTime`/`IndonesianDate`)
- [ ] D1–D5 Review area yang belum diperiksa
