# Desain: Sistem Koreksi Absensi yang Utuh (SanMal)

Repo: `muammarr12/pt-sanmal`, branch `fitur/tombol-koreksi-absensi` (Laravel, Livewire/Blade, Pest, Flux + komponen `x-ui.*`).
Bahasa UI: Indonesia, dibungkus `__()`. Istilah mengikuti `GLOSSARY.md`.
Dokumen ini adalah desain. Dua dokumen instruksi untuk agen Hermes (Bagian 1 dan Bagian 2) ditulis setelah desain ini disetujui.

## 1. Maksud dan alasan

Koreksi absensi ada supaya pegawai bisa memperbaiki catatan yang salah atau terlewat. Saat ini sistem justru menolak koreksi pada kasus yang paling butuh koreksi: sesi yang sudah lengkap, catatan lama, hari yang terlewat sama sekali, dan lembur.

Pemilik produk ingin: pegawai boleh mengajukan koreksi kapan saja, untuk tanggal berapa pun yang sudah lewat, termasuk lembur. Admin hanya menyetujui atau menolak persis seperti yang diajukan. Semua hasilnya harus konsisten di dashboard pegawai, halaman admin, dan seluruh export Excel.

## 2. Sasaran, bukan-sasaran, anti-sasaran

Sasaran:
- Event masuk, pulang, dan mulai lembur yang sudah tercatat bisa dikoreksi pada sesi lengkap maupun tanggal lama.
- Pegawai bisa mengajukan: lupa pulang, lupa absen satu hari, dan lupa mulai lembur, semuanya lewat satu form koreksi dan satu antrean admin (tab Koreksi Absensi di `admin/pengajuan`).
- Koreksi yang disetujui tidak meninggalkan data tidak konsisten (lembur, temuan absensi, tanggal sesi, jam final lembur, export).

Bukan-sasaran:
- Tidak ada penguncian periode atau batas umur catatan.
- Alur absen normal (`RecordAttendance`, `ConfirmOvertimeStart`, `CreateOvertimeRequest`) tidak diubah.
- Tidak ada peran baru dan tidak ada ketergantungan paket baru.

Anti-sasaran (dianggap gagal walau tampak jalan):
- Admin mengubah jam atau lokasi saat menyetujui. Yang disetujui harus sama persis dengan yang diajukan.
- `recorded_at` event asli berubah. Bukti asli tidak boleh disentuh.
- Event hasil koreksi tampil seolah bukti langsung (selfie/GPS) di export.
- Hari yang terkoreksi berubah menjadi "Perlu ditinjau" hanya karena event hasil koreksi tidak punya GPS.

## 3. Keadaan saat ini (hasil pemeriksaan kode)

1. `AttendanceCorrectionController::store()` untuk event Clock Out menolak dengan 422 "Sesi ini sudah memiliki Clock Out". Event yang dikoreksi itu sendiri adalah Clock Out, jadi koreksi jam pulang pada sesi lengkap selalu ditolak.
2. Hanya jenis `clock_in` dan `clock_out` yang bisa dikoreksi. `overtime_start` ditolak di `store()`, di `ApproveAttendanceCorrection` ("jenis tidak didukung"), di `AdminDailyAttendanceController::correctTimestamp`, dan tombolnya disembunyikan di modal Riwayat Absensi (`canRequestCorrection`).
3. Form tanpa parameter memakai dropdown 30 event terakhir (`AttendanceCorrectionController::create()`), sehingga catatan lama tidak terjangkau dari jalur itu.
4. Lupa pulang hanya untuk sesi terbuka terakhir (`AttendanceSessionQuery::openSession`). Absen masuk baru ditolak selama sesi terbuka ada, jadi praktis hanya ada satu sesi terbuka.
5. Persetujuan lupa pulang (`ApproveAttendanceCorrection`) hanya membuat event Clock Out. Ia tidak: mengisi `overtime_requests.clock_out_record_id` dan status lembur, menutup temuan absensi (`AttendanceFindingDetector::closeForSession`). Akibatnya finalisasi lembur ditolak ("setelah sesi absensi ditutup"), dashboard pegawai menghitung lembur "berjalan" terus, dan temuan "sesi terbuka" tetap terbuka.
6. Jam lembur final disimpan sebagai angka saat finalisasi (`final_start_at`, `final_end_at`, `finalization_source` = Scheduled/Actual/Manual, di `AdminOvertimeRequestController::finalize`). Rekap periode (`AttendanceReportBuilder::finalOvertimeMinutes`), sheet Lembur (`AttendanceReportSupplementarySheets`), `ProjectTimesheetReportBuilder`, `OvertimeRequestExport`, dan `EmployeeOvertimeExport` membaca angka tersimpan itu. Dashboard pegawai (`EmployeeDashboardAggregationService::overtimeInterval`) menghitung dari jam efektif bila sumbernya Actual. Koreksi yang disetujui setelah finalisasi membuat keduanya berbeda.
7. `overtime_requests.session_date` tidak ikut pindah bila koreksi Clock In mengubah tanggal lokal sesi. Export lembur memakai `session_date`, absensi memakai tanggal efektif.
8. Urutan `Clock In < Mulai lembur < Clock Out` tidak divalidasi (`AttendanceSessionTimeline` hanya mengenal Clock In dan Clock Out).
9. Pengajuan lembur biasa menolak tanggal lampau ("tidak boleh di masa lalu") dan menolak bila sesi hari itu sudah berakhir. Satu pengajuan per sesi, semua status dihitung (`CreateOvertimeRequest`).
10. Hari tanpa catatan tidak muncul di Riwayat Absensi (`status !== 'no_record'` disaring di `AttendanceHistoryController`).
11. `DailyAttendanceStatusService::resolveStatus`: koreksi status harian admin (`DailyStatusCorrection`) selalu menang. Bila ada cuti/izin disetujui dan ada event absensi pada tanggal yang sama, hasilnya "Perlu ditinjau". Bila `timezone_source` bukan Legacy dan `location_status` bukan Captured pada event mana pun, hasilnya juga "Perlu ditinjau". Event Clock Out buatan koreksi lolos dari pemeriksaan GPS ini hanya karena kolom `timezone_source` terisi default `legacy`.
12. Skema: `attendance_corrections` hanya punya satu waktu (`requested_recorded_at`) dan satu jenis (`requested_type`, string 20). Tidak ada kolom jam pulang kedua, jenis kerja, lokasi, proyek, zona waktu, atau penanda jenis pengajuan. `locations.timezone` ada (default `Asia/Makassar`). `attendance_records.source`, `attendance_correction_id`, dan kolom bukti (selfie, GPS) yang boleh kosong sudah ada.

## 4. Keputusan

Disetujui pemilik produk:
- Pegawai boleh mengajukan koreksi untuk tanggal lampau berapa pun (contoh: tanggal 18 diajukan pada tanggal 27), termasuk lembur.
- Event lembur (`overtime_start`) dan Clock In bisa dikoreksi seperti Clock Out.
- Jam final lembur dihitung ulang otomatis bila sumbernya Aktual. Sumber Jadwal dan Manual tidak berubah. Pemberitahuan ke admin berupa pesan hasil di layar persetujuan, catatan audit, dan keterangan di detail lembur, tanpa notifikasi baru.
- Lupa absen satu hari masuk ke tab Koreksi Absensi. Admin hanya setuju atau tolak persis seperti diajukan.
- Tanggal yang sudah punya cuti/izin yang disetujui tidak boleh diajukan sebagai lupa absen satu hari.
- Lupa mulai lembur mencakup dua kasus: lembur yang belum pernah diajukan, dan lembur yang sudah diajukan tetapi foto mulainya terlewat.
- Pendekatan: satu tabel `attendance_corrections` dengan kolom `kind`, satu handler per jenis.

Keputusan saya (bisa dikoreksi):
- Form tanpa parameter tidak lagi menampilkan dropdown. Halamannya tetap tampil (HTTP 200) berisi kartu petunjuk dengan tombol ke Riwayat Absensi, karena ubin dashboard pegawai, uji `EmployeeWorkflowPagesTest`, dan e2e memanggil rute itu tanpa parameter.
- Lupa absen satu hari: pegawai mengisi jam masuk, jam pulang, jenis kerja, dan lokasi kantor atau proyek. Tanggal diturunkan dari jam masuk. Zona waktu tidak diisi pegawai: kantor memakai `Asia/Makassar`, proyek memakai `locations.timezone` dari lokasi proyek, dan nilainya dibekukan di pengajuan.
- Aturan lupa absen satu hari: jam pulang setelah jam masuk dan paling lama 24 jam sesudahnya, keduanya tidak di masa depan, tanggal tidak sebelum `employees.joined_at`, hari itu belum punya Clock In (aturan satu sesi per tanggal tetap berlaku), tidak tumpang tindih dengan sesi lain, satu pengajuan menunggu per pegawai per tanggal. Cuti yang masih menunggu tidak memblokir. Semua aturan dicek ulang saat persetujuan, dan bila gagal admin harus menolak.
- Bila tanggal itu punya koreksi status harian admin, pengajuan tetap boleh. Admin diberi peringatan di halaman detail: menyetujui menambahkan jam, tetapi status harian tetap mengikuti koreksi admin.
- Lupa mulai lembur: sesi sasaran harus sudah punya Clock Out, belum punya event Mulai lembur, jam mulai ada di antara jam masuk dan jam pulang. Pengajuan lembur sesi itu boleh belum ada, atau ada dengan `start_record_id` kosong, belum difinalisasi, status persetujuan Pending/Approved, status operasional Scheduled/AwaitingPhoto/NeedsReview. Selain itu form menolak.
- Efek persetujuan lupa mulai lembur: dibuat event `overtime_start` (sumber Koreksi). Bila belum ada pengajuan lembur, dibuat satu dengan status Disetujui dan Selesai, `scheduled_start_at` = jam mulai yang diminta, lalu difinalisasi sumber Actual. Bila sudah ada, dilengkapi: `start_record_id` dan `clock_out_record_id` terisi, status Selesai, persetujuan Pending ikut menjadi Disetujui, lalu difinalisasi sumber Actual. Jam selesai selalu jam pulang efektif sesi.
- Lupa pulang pada sesi yang punya pengajuan lembur tanpa event Mulai lembur (status Scheduled/AwaitingPhoto): status lembur menjadi NeedsReview dan `clock_out_record_id` diisi, supaya admin bisa memfinalisasi dengan Jadwal atau Manual.
- Event hasil koreksi tidak memicu status "Perlu ditinjau" karena GPS: `DailyAttendanceStatusService` mengabaikan event bersumber Koreksi pada pemeriksaan GPS.
- Lampiran tetap opsional untuk semua jenis.
- Jam lembur susulan dan lupa absen satu hari adalah dua pengajuan terpisah. Lembur susulan baru bisa diajukan setelah sesi lengkap.

## 5. Pendekatan yang dipertimbangkan

A. Satu tabel `attendance_corrections` + kolom `kind` + handler per jenis (dipilih). Satu antrean admin, satu export, satu pola notifikasi. Kekurangan: beberapa kolom opsional.
B. Tabel terpisah untuk lupa absen dan lembur susulan. Skema bersih, tetapi antrean, export, notifikasi, dan halaman Permohonan harus ditulis dua kali. Ditolak karena pemilik produk ingin satu tab.
C. Lupa satu hari sebagai dua baris koreksi berpasangan. Tanpa kolom jam kedua, tetapi admin melihat dua baris untuk satu keputusan dan ada risiko separuh tersimpan. Ditolak.

## 6. Bagian 1: koreksi per event (tanpa migrasi)

1. `store()`: hapus blokir "Sesi ini sudah memiliki Clock Out" pada mode event. Terima `requested_type` = `overtime_start`. Validasi urutan memakai `AttendanceSessionTimeline`.
2. `AttendanceSessionTimeline`: tambah `assertOvertimeStart`, dan perluas `assertClockIn` dan `assertClockOut` agar menjaga `Clock In < Mulai lembur < Clock Out` untuk event mulai lembur pada sesi yang sama.
3. `create()` dan view form: terima event `overtime_start`. Tanpa parameter: tetap tampil (HTTP 200) berupa kartu petunjuk ke Riwayat Absensi (hapus dropdown 30 event).
4. Modal Riwayat Absensi: tombol "Ajukan koreksi absensi" juga untuk event Mulai lembur.
5. `ApproveAttendanceCorrection`: tambah cabang `overtime_start`; ekstrak efek samping pasca-persetujuan ke satu service bersama, misalnya `App\Services\Attendance\AttendanceCorrectionSideEffects`, dipakai juga oleh `AdminDailyAttendanceController::correctTimestamp`. Efeknya:
   - Lupa pulang disetujui: menautkan lembur (aturan di bagian 4), menutup temuan absensi `closeForSession` dengan alasan merujuk koreksi.
   - Koreksi Clock In yang mengubah tanggal lokal: pindahkan `session_date` pengajuan lembur sesi itu, dengan catatan audit.
   - Koreksi pada Mulai lembur atau Clock Out (termasuk yang baru dibuat) pada pengajuan lembur yang sudah difinalisasi dengan sumber Actual: hitung ulang `final_start_at` dan `final_end_at` dari jam efektif (dihitung setelah status koreksi tersimpan Approved), `finalized_by` = admin yang menyetujui, `finalization_reason` merujuk koreksi, catat audit `overtime.refinalized_after_correction` dengan nilai lama dan baru. Bila hasilnya tidak valid (selesai tidak setelah mulai), persetujuan ditolak dengan pesan jelas. Sumber Scheduled/Manual tidak diubah.
   - `ApproveAttendanceCorrection::handle()` mengembalikan ringkasan efek samping; `AdminAttendanceCorrectionController::decide` menambahkan kalimat ke pesan hasil bila lembur dihitung ulang. Halaman detail lembur menampilkan keterangan "dihitung ulang karena koreksi #id".
6. `AdminDailyAttendanceController::correctTimestamp`: izinkan `overtime_start`, pakai service efek samping yang sama.
7. Perintah artisan sekali jalan (dengan `--dry-run`, idempotent) untuk data lama: menautkan lembur yang lupa pulangnya sudah disetujui tetapi `clock_out_record_id` kosong, dan menutup temuan sesi yang kini sudah punya Clock Out.
8. Export:
   - `AttendanceCorrectionExport`: tambah kolom "Jenis Pengajuan", "Waktu Asli Event (WITA)", "Ada Lampiran". Muat relasi `attendanceRecord` di `AdminPengajuanExportController`.
   - `OvertimeRequestExport`, `EmployeeOvertimeExport`, sheet Lembur di `AttendanceReportSupplementarySheets`: tambah "Sumber Finalisasi", "Mulai Aktual (WITA)", "Selesai Aktual (WITA)", "Dikoreksi (Ya/Tidak)". Muat `startRecord.approvedCorrection` dan `clockOutRecord.approvedCorrection` di semua tempat yang membangun export itu.
   - `AttendanceReportRowBuilder`: event bersumber Koreksi tidak tampil sebagai "Waktu Asli"; tampilkan "Dibuat melalui koreksi #id".
   - `ProjectTimesheetReportBuilder`: tambahkan "Jam dikoreksi" ke kolom Catatan bila ada event terkoreksi atau bersumber Koreksi.
9. Uji (Pest): pada setiap perilaku di atas, termasuk koreksi Clock Out pada sesi lengkap, koreksi mulai lembur, hitung ulang jam final Actual (dan tidak berubah untuk Jadwal/Manual), `session_date` pindah, lupa pulang menutup lembur dan temuan, validasi urutan Clock In < Mulai lembur < Clock Out, export kolom baru. Perbarui uji lama yang bergantung pada form lama (form tanpa parameter) dan uji export yang membandingkan header.

## 7. Bagian 2: jenis baru (dengan migrasi)

1. Migrasi tambahan (bukan mengubah migrasi lama) pada `attendance_corrections`: `kind` string(30) default `time_correction` (indeks); `requested_clock_out_at` timestamp nullable; `work_type` string(20) nullable; `location_id` dan `project_id` FK nullable (restrictOnDelete); `timezone` string(50) nullable. Backfill: `kind = forgot_clock_out` untuk baris dengan `attendance_record_id` kosong.
2. Enum `AttendanceCorrectionKind`: `time_correction`, `forgot_clock_out`, `forgot_full_day`, `forgot_overtime_start`, dengan `label()`. Tambah case `Correction` pada `TimezoneSource` dan `SnapshotSource` (periksa tes kesiapan enum dan presentasi status yang ada).
3. Model `AttendanceCorrection`: fillable, casts, relasi `location`, `project`, dan `generatedAttendanceRecords()` (hasMany) menggantikan pemakaian `generatedAttendanceRecord` (hasOne).
4. Refaktor `ApproveAttendanceCorrection` menjadi kerangka bersama (kunci, cegah menyetujui koreksi milik sendiri, status pending, notifikasi, audit) yang mendelegasikan ke handler per jenis di `app/Actions/Attendance/`. Langkah pertama adalah refaktor murni tanpa perubahan perilaku dengan semua uji tetap hijau.
5. Form pegawai satu halaman, beberapa mode lewat parameter: `record` (koreksi event, Bagian 1), `session` (lupa pulang), `lembur` (lupa mulai lembur, parameter anchor sesi), `hari` (lupa absen satu hari). `store()` memvalidasi sesuai `kind`.
6. Pintu masuk: tombol "Lupa absen satu hari" di Riwayat Absensi; tombol "Lupa mulai lembur" di modal event Clock In pada sesi yang memenuhi syarat; tombol "Lupa absen pulang" yang sudah ada.
7. Lupa absen satu hari saat persetujuan: dibuat event Clock In lalu Clock Out (sumber Koreksi, `attendance_correction_id`, snapshot client/proyek/lokasi dari master, selfie dan GPS kosong, `location_status` Unavailable, `timezone_source` Correction), `session_anchor_id` pengajuan diisi anchor baru. Validasi diulang (cuti disetujui, tanggal, tumpang tindih).
8. Lupa mulai lembur saat persetujuan: sesuai bagian 4.
9. Admin: halaman detail `pengajuan/show/koreksi-absensi.blade.php` menampilkan data per jenis (hanya baca) dan peringatan (status harian admin, pengajuan lembur yang sudah ada). Daftar (`PengajuanListingService`, `livewire/admin/pengajuan/index.blade.php`) menampilkan lencana jenis. Halaman Permohonan pegawai menampilkan jenis.
10. Notifikasi `AttendanceCorrectedNotification`: teks sesuai jenis dan keputusan.
11. Export: `AttendanceCorrectionExport` tambah "Jam Pulang Diminta (WITA)", "Jenis Kerja", "Lokasi/Proyek". Event bersumber Koreksi tampil terbedakan di rekap.
12. Uji (Pest) per jenis: pengajuan lolos, tiap aturan penolakan, persetujuan membuat data yang benar, penolakan tidak membuat apa pun, status harian tidak menjadi "Perlu ditinjau" karena GPS, cuti disetujui memblokir (form dan saat persetujuan).

## 8. Aturan proyek untuk builder (dari AGENTS.md)

- Pest, bukan PHPUnit. Gunakan factory model. Jalankan uji yang paling sempit: `php artisan test --compact <path>`.
- Setelah mengubah PHP jalankan `vendor/bin/pint --dirty --format agent`.
- Pakai `php artisan make:...` dengan `--no-interaction` untuk file baru. Tidak membuat folder dasar baru, tidak menambah dependensi, tidak membuat file dokumentasi.
- Ikuti konvensi sibling file. Teks UI Indonesia dengan `__()`. Prefer route bernama.

## 9. Diserahkan ke builder (perlu diverifikasi di kode)

- Di mana `EmployeeOvertimeExport` dibangun, dan semua query yang perlu eager load relasi baru.
- Isi `AttendanceCorrectedNotification` dan apakah label jenis `overtime_start` sudah aman.
- Uji dan e2e yang mengacu ke `koreksi-absensi.create` atau ke teks form lama.
- Ada atau tidaknya aturan pada tes kesiapan enum saat menambah case enum.
- Nama perintah artisan mengikuti konvensi command yang ada.

## 10. Hubungan dengan dokumen Hermes lama

`docs/superpowers/plans/instruksi-hermes-tombol-koreksi-absensi.md` Bagian 1 sudah terpasang di branch. Bagian 2 dokumen itu (ubah `abort(422)` jadi pesan di form, validasi urutan sesi saat submit, lampiran 2 MB + kompresi, notifikasi per keputusan, catatan penolakan wajib, teks modal) belum dikerjakan dan menyentuh file yang sama dengan Bagian 1 di sini (`store()`, `ApproveAttendanceCorrection`, notifikasi, view form). Keputusan penyerapan atau pemisahan menunggu pemilik produk.

Benturan konkret bila diserap: catatan penolakan wajib (desain ini: admin menolak bila validasi saat persetujuan gagal, sehingga catatan wajib memudahkan), lampiran 2 MB + kompresi (desain ini: lampiran opsional, batas ukuran tidak diubah), notifikasi per keputusan (desain ini: per jenis dan per keputusan, bisa digabung), `abort(422)` menjadi pesan di form (desain ini menulis ulang `store()` sehingga sebaiknya sekaligus).

## 11. Jawaban atas pertanyaan reviewer

Dijawab dari kode atau keputusan saya (bisa dikoreksi):

- Koreksi berulang pada satu event: diizinkan. Model sudah mendukungnya: `AttendanceRecord::approvedCorrection` adalah `latestOfMany('reviewed_at')` untuk koreksi berstatus Approved, jadi koreksi terakhir yang disetujui menentukan jam efektif, dan `recorded_at` asli tidak pernah berubah. Satu pengajuan menunggu per event tetap berlaku. Event yang dibuat oleh koreksi (Clock Out atau Clock In hasil lupa absen) juga boleh dikoreksi lagi; "Waktu Asli Event" untuk event itu adalah `recorded_at`-nya, yaitu jam yang disetujui pada pengajuan pembuatnya. Kolom "Dikoreksi" bernilai Ya bila ada koreksi disetujui yang menargetkan event itu, atau event itu sendiri bersumber Koreksi.
- Otorisasi: pengajuan koreksi dan lembur diputuskan di grup rute admin yang sama (`Admin/Pengajuan`). Pada persetujuan lupa mulai lembur, pemeriksaan hak sama dengan persetujuan koreksi saat ini; aturan "tidak boleh memproses milik sendiri" tetap berlaku. Builder memverifikasi middleware di `routes/web.php` dan tidak menambah izin baru.
- Isi pengajuan lembur yang dibuat koreksi: `reason` = alasan pegawai pada pengajuan koreksi, `scheduled_start_at` = jam mulai yang diminta, `scheduled_end_at` = jam pulang efektif sesi, `timezone` = zona sesi, `clock_in_record_id` = anchor sesi, `session_date` = tanggal efektif sesi, `decided_by` dan `decided_at` = admin penyetuju dan waktu persetujuan, `decision_note` = "Disetujui melalui koreksi absensi #id". Pegawai tidak mengisi isian lembur lain.
- Pilihan lokasi dan proyek pada lupa absen satu hari: daftar yang sama dengan absen normal, yaitu `AttendanceSessionQuery::officeLocations()` dan `availableProjects()` (proyek aktif dengan klien dan lokasi site aktif). Sistem tidak punya penugasan proyek per pegawai. Keterbatasan: untuk tanggal lampau, proyek yang kini sudah tidak aktif tidak bisa dipilih; kasus itu ditangani lewat jalur admin yang sudah ada.
- Lupa pulang disetujui pada sesi yang pengajuan lemburnya sudah punya event Mulai lembur: meniru absen pulang normal (`RecordAttendance`): `clock_out_record_id` diisi, status menjadi Completed, dan `completed_at` diisi. Bila persetujuan lembur sudah Rejected, status menjadi NeedsReview. Finalisasi tidak otomatis kecuali sumber Aktual yang sudah ada (aturan hitung ulang di bagian 6 butir 5).

Menunggu pemilik produk: keputusan di bagian 10.
