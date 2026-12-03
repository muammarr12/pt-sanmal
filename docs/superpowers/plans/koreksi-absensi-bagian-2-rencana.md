# Rencana Implementasi Koreksi Absensi Bagian 2

Referensi: `instruksi-hermes-koreksi-absensi-bagian-2.md`, `desain-koreksi-absensi.md` (bagian 4, 7, 11).
Branch: `fitur/tombol-koreksi-absensi`.

## Status saat ini (sudah selesai dari Bagian 1)

- Migration `2026_12_03_030610_add_kind_and_request_details_to_attendance_corrections_table`: kolom `kind`, `requested_clock_out_at`, `work_type`, `location_id`, `project_id`, `timezone` sudah ada. **Tugas 1 migrasi/enum/model dianggap selesai.**
- Enum `AttendanceCorrectionKind`: 4 case lengkap dengan `label()`.
- `TimezoneSource` + `SnapshotSource`: case `Correction` sudah ada.
- `ApproveAttendanceCorrection`: kerangka + `AttendanceCorrectionSideEffects` sudah ada.
- Handler `ApproveTimeCorrection` dan `ApproveForgotClockOut` sudah ada.
- `AttendanceCorrectionController::store()`: menangani `kind` dan `overtime_start`, tanpa blok Clock Out.
- `AttendanceSessionTimeline`: `assertOvertimeStart`, `assertClockIn`, `assertClockOut` sudah ada.
- `DailyAttendanceStatusService`: ada di `app/Services/Attendance/DailyAttendanceStatusService.php`.
- Baseline: 39 tes Pest hijau.

## Tugas yang masih harus dikerjakan (Bagian 2)

### T1. `ForgottenAttendanceRules.php` + `overlapsExistingSession`
Buat `app/Support/Attendance/ForgottenAttendanceRules.php` dengan metode validasi untuk `ForgotFullDay` dan `ForgotOvertimeStart` (versi `*BlockReason` dan `assert*`).
Tambah `AttendanceSessionTimeline::overlapsExistingSession(employeeId, start, end)`.

### T2. Refaktor `ApproveAttendanceCorrection` (tanpa perubahan perilaku)
Kerangka shared (kunci, tolak sendiri, pending, validasi keputusan, update status, efek samping setelah Approved, notifikasi, audit) yang mendelegasikan ke handler per jenis.

### T3. Handler `ApproveForgotFullDay`
Validasi ulang via aturan. Buat Clock In lalu Clock Out (sumber Correction, anchor, snapshot, `location_status = Unavailable`, tanpa selfie/GPS, `attendance_date` = tanggal lokal jam masuk, Clock Out `session_anchor_id` = id Clock In). Isi `session_anchor_id` pengajuan.

### T4. Handler `ApproveForgotOvertimeStart`
Validasi ulang. Buat event `overtime_start`. Buat/lengkapi `OvertimeRequest`. Finalisasi `Actual`. Audit. Tambah kunci ringkasan `overtime_completed`.

### T5. `DailyAttendanceStatusService`: abaikan event sumber Correction dari pemeriksaan GPS
`$hasUnverifiedGps` mengabaikan event dengan `timezone_source === TimezoneSource::Correction` (atau `source === Correction`).

### T6. Form pegawai per jenis (`AttendanceCorrectionController` + `create.blade.php`)
Mode: `record` (TimeCorrection), `session` (ForgotClockOut), `lembur` (ForgotOvertimeStart, 404 bila tidak memenuhi syarat), `hari` (ForgotFullDay). Form mengirim `kind`. `store()` validasi per jenis.

### T7. Pintu masuk Riwayat (`AttendanceHistoryController` + `riwayat-absensi/index.blade.php`)
Tombol "Lupa absen satu hari" (`?hari=1`); tombol "Lupa mulai lembur" di modal Clock In (daftar ID sesi yang memenuhi syarat dihitung controller).

### T8. Tampilan admin dan Permohonan (`AdminAttendanceCorrectionController::show` + view detail + `PengajuanListingService`)
Tampilkan jenis dan data per jenis + peringatan Pending (teks persis). Label jenis di daftar admin dan halaman Permohonan pegawai.

### T9. Notifikasi `AttendanceCorrectedNotification`
Teks sesuai jenis dan keputusan. Koreksi langsung admin tandai dengan argumen `direct: true` (teks lama).

### T10. Export `AttendanceCorrectionExport`
"Jenis Pengajuan" dari `kind->label()`; tambah kolom "Jam Pulang Diminta (WITA)", "Jenis Kerja", "Lokasi/Proyek"; eager load `location` dan `project`.

### T11. Uji (Pest, TDD)
Test untuk semua skenario di instruksi Bagian 2. Update uji lama yang gagal karena perubahan sengaja.

## Selesai bila
Migrasi berjalan, `vendor/bin/pest` hijau (full suite), Pint bersih, semua commit lokal (satu tugas = satu commit, jangan push).

## Rekomendasi eksekusi
Karena tugas ini besar dan saling bergantung, seseorakkan dalam 2 sesi: (A) backend/handler/form + tests, (B) UI/admin/export/notifikasi + tests. Setiap task di-commit terpisah.

Silakan konfirmasi: (A) saya implementasikan sesuai rencana di atas, (B) revisi rencana, atau (C) hentikan.