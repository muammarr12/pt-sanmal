# Design: Konsolidasi Halaman Pengajuan Admin + Direct Download Export

## Intent and Why

Admin saat ini harus buka 4 halaman terpisah untuk meninjau semua permintaan persetujuan (koreksi absensi, lembur, permohonan cuti/izin/sakit, dan permintaan reset password). Tujuan konsolidasi adalah satu halaman "Pengajuan" dengan tab per jenis, sehingga admin dapat meninjau semua permintaan dari satu tempat.

Part 1 adalah perbaikan UX export: admin saat ini harus membuka notifikasi untuk mengunduh file hasil export queued job. Diinginkan direct download (`Excel::download`) sehingga file langsung terunduh saat klik, halaman tetap bisa digunakan, dengan batasan 10.000 baris untuk mencegah timeout.

UI design (via @impeccable) akan dilakukan setelah Part 1 dan Part 2 selesai sebagai refinemen terpisah.

## Goals

1. Satu halaman `admin.pengajuan` dengan 4 tab: Permohonan Cuti/Izin/Sakit, Lembur, Koreksi Absensi, Permintaan Reset Password.
2. Tab "Permohonan" memiliki sub-filter jenis cuti (izin / sakit / cuti) via `LeaveType`, baik opsi dropdown maupun filter query.
3. Setiap tab tetap memiliki tabel, filter status + tanggal, status pills, metrik ringkasan, dan formulir keputusan (Setujui/Tolak) di halaman detail.
4. Semua export (admin dan employee) diubah dari queued job menjadi sync `Excel::download` dengan batas 10.000 baris.
5. Route lama (`admin.koreksi-absensi`, `admin.lembur`, `admin.permohonan`, `admin.permintaan-reset-password`) di-redirect ke halaman baru dengan parameter `tab`.
6. Export untuk halaman konsolidasi menggunakan satu route terpusat dengan parameter `type`.
7. `ExportAttendanceReport` job, `ExportAttendanceReportReady` notification, dan route `exports/download` dihapus sebagai dead code setelah semua export dikonversi ke sync.

## Non-Goals

- Menggabungkan keempat model ke satu tabel seragam (skema terlalu berbeda).
- Kuota cuti (fitur masa depan, tidak memengaruhi desain ini).
- Mengubah halaman detail/show menjadi inline modal — tetap halaman terpisah.
- UI design via @impeccable (akan dilakukan sebagai tugas terpisah setelah Part 1 dan Part 2).

## Anti-Goals

- Satu tabel gabungan yang memaksa kolom berbeda ke dalam satu baris (hilang detail, sulit dibaca).
- Export async/queued untuk semua export (admin ingin download langsung).
- Menghapus halaman lama tanpa redirect (breaks existing bookmarks/links).

## Constraints

- PHP 8.5, Laravel 13.40, Livewire 4, Flux 2, Tailwind 4.
- Tidak menambah dependensi baru (menggunakan paket yang sudah terpasang: maatwebsite/excel).
- Ikuti pola `ExportRangeOptions` + `export-button` yang sudah ada.
- Ikuti konvensi Pint (`vendor/bin/pint --format agent`).
- Setiap tab mempertahankan otorisasi yang sudah ada.
- Rate limiting yang sudah ada pada route reset password tetap berlaku.

## Approaches

### Part 1: Export Direct Download

**Pilihan A (dipilih):** Semua export pakai sync `Excel::download` dengan batas 10.000 baris. Jika melebihi batas, return 422 dengan pesan persempit filter.

### Part 2: Konsolidasi Halaman Pengajuan

**Pilihan A (dipilih):** Tab per jenis. Setiap jenis punya tabel, filter, metrik sendiri. Sub-filter jenis cuti di tab Permohonan.

## Decisions (How)

### Part 1 — Export

1. `AdminAttendanceExportController::export` diubah dari `ExportAttendanceReport::dispatch` ke `Excel::download` langsung.
2. `AdminDailyAttendanceController::exportMonth` diubah dari queued job ke `Excel::download` langsung.
3. `AttendanceHistoryController::export` (employee riwayat absensi) diubah dari queued job ke `Excel::download` langsung.
4. `LeaveRequestController::export` (employee permohonan) sudah sync — tidak perlu diubah.
5. Semua export diberi batasan `abort_if($rows->count() > 10000, 422, 'Ekspor melebihi 10.000 baris. Persempit filter lalu coba lagi.')`.
6. Hapus `ExportAttendanceReport` job, `ExportAttendanceReportReady` notification, dan route `exports/download` sebagai dead code setelah semua export terkonfirmasi tidak lagi mengacu padanya.

### Part 2 — Halaman Pengajuan

1. Buat `AdminPengajuanController` dengan method `index` yang menampilkan 4 tab.
2. Setiap tab menerima filter `status`, `from`, `to` (dan `leave_type_id` untuk tab Permohonan).
3. Route baru: `admin.pengajuan` (index), `admin.pengajuan.{type}.show` (detail), `admin.pengajuan.{type}/keputusan` (decide), `admin.pengajuan.export` (export).
4. Route lama di-redirect ke `admin.pengajuan` dengan parameter `tab` sesuai jenis.
5. Sub-filter jenis cuti di tab Permohonan menggunakan `LeaveType::where('is_active', true)->get()` untuk dropdown, dan query difilter dengan `leave_type_id` saat dipilih.
6. Metrik per tab: total (filtered), pending (filtered), approved (filtered), rejected (filtered), plus `pending_global` badge (total Pending terlepas filter).
7. URL detail dan decide: `admin.pengajuan.{type}/{id}` dan `admin.pengajuan.{type}/{id}/keputusan`, pakai model binding ID.
8. Otorisasi: Index `admin.pengajuan` pakai `EnsureUserHasRole(Admin, Superadmin)`. Show/decide/attachment tetap di controller masing-masing dengan otorisasi yang sudah ada. Reset-password approve/reject tetap cek `isSuperadmin() || (isAdmin() && user->role === Employee)` + rate limit `throttle:10,1`.
9. State tab dan filter disimpan di query string (`?tab=lembur&status=pending&from=...&to=...`), tidak ada session state.
10. Export konsolidasi: satu route `admin.pengajuan.export` dengan parameter `type`, parameter `type` = `koreksi-absensi`, `lembur`, `permohonan`, `reset-password`. Setiap tipe menggunakan exporter sesuai modelnya.
11. Perlu membuat 3 exporter baru: `AttendanceCorrectionExport`, `OvertimeRequestExport`, `PasswordResetRequestExport`. `LeaveRequestExport` sudah ada (`LeaveRequestReport`).

## What's Left to the Builder

- Menentukan nama exporter class untuk masing-masing tipe (atau adaptasi listing service yang ada).
- Menentukan default tab saat halaman pertama kali dibuka (rekomendasi: tab pertama atau tab yang ada pending-nya).
- Menentukan apakah `PasswordResetRequest` perlu filter tanggal (saat ini index-nya tidak ada filter tanggal).
- Menentukan apakah notifikasi real-time (Reverb) perlu dihubungkan ke halaman konsolidasi ini.

---

## Approval Required

Design doc ini perlu approval Anda sebelum lanjut ke implementation plan (per brainstorming skill HARD-GATE). Silakan review dan konfirmasi apakah design ini capture apa yang Anda inginkan, atau ada yang perlu diubah.

<dcp-system-reminder>
Evaluate the conversation for compressible ranges.

If any messages are cleanly closed and unlikely to be needed again, use the compress tool on them.
If direction has shifted, compress earlier ranges that are now less relevant.

The goal is to filter noise and distill key information so context accumulation stays under control.
Keep active context uncompressed.

Compressed block context:
- Active compressed blocks in this session: 1 (@b6@)
- If your selected compression range includes any listed block, include each required placeholder exactly once in the summary using `@b1@`.
</dcp-system-reminder>

@250@