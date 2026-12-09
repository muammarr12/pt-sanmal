# Design Document — Revisi Client Tahap 1 (SanMal)

**Tanggal:** 08 Desember 2026  
**Sumber:** `docs/superpowers/specs/Revisi Client.md` & sesi brainstorming  
**Status:** Selesai diimplementasikan *(catatan sinkronisasi 10 Desember 2026: seluruh item yang sempat ditunda di bagian Non-Goals — yaitu poin 4, 6, 7, 8, dan 9 — kini sudah diimplementasikan pada tahap lanjutan)*

---

## 1. Latar Belakang & Tujuan (Intent & Why)

Klien PT SanMal meminta serangkaian penyederhanaan operasional sebelum sistem masuk ke lingkungan produksi:

1. **Beban administrasi Klien & Proyek terlalu tinggi:** Jumlah proyek lapangan bisa mencapai ~20 proyek per hari. Mewajibkan admin menginput master klien/proyek/lokasi dan pegawai memilih proyek sebelum absen justru menghambat pencatatan absensi harian.
2. **Disiplin koreksi kehadiran:** Pemilik tidak ingin pegawai memiliki tombol "Ajukan Koreksi" mandiri di web karena dikhawatirkan membuat aturan terasa longgar dan pegawai mengandalkan koreksi. Pegawai yang butuh koreksi harus menghadap atau menghubungi admin secara langsung.
3. **Kejelasan zona waktu & konsistensi jam kerja:** Admin tidak ingin ada risiko kesalahan deteksi zona waktu otomatis oleh sistem dan tidak ingin membaca rekap Excel yang seluruh jamnya dipaksa dikonversi ke WITA. Yang terpenting adalah jam tampil *raw* sesuai lokasi kerja dengan label zona waktu jelas (`WIB`/`WITA`/`WIT`), serta **total jam kerja selalu konsisten**.
4. **Kejelasan lembur & deteksi anomali:** Alur lembur saat ini memecah *Persetujuan* dan *Finalisasi* sehingga jika admin lupa memfinalisasi, lembur hilang dari Excel. Sistem perlu mencatat waktu final lembur secara otomatis dari waktu berjalan pegawai, sekaligus menandai anomali (seperti lupa clock-out kemarin atau lembur berlebih) lewat satu status tunggal `Perlu ditinjau`.

---

## 2. Goals, Non-Goals, dan Anti-Goals

### Goals (Masuk Tahap 1)
- Menghapus penuh fitur Master Data **Klien**, **Proyek**, dan **Lokasi** hingga ke skema database/migrasi, route, controller, Livewire, filter, dan ekspor.
- Menyederhanakan form absensi menjadi pilihan jenis kerja `Kantor` / `Onsite` + pilihan zona waktu manual (`WIB`, `WITA`, `WIT`) saat Clock-In.
- Mengubah rekap & ekspor Excel absensi/lembur agar menampilkan tanggal & jam *raw* sesuai zona waktu sesi beserta kolom keterangan `WIB`/`WITA`/`WIT`, dengan perhitungan durasi tetap berbasis selisih UTC.
- Menghapus seluruh jalur pengajuan koreksi absensi dari sisi pegawai (form, route, filter, tab di pusat pengajuan).
- Mewajibkan lampiran bukti untuk seluruh permohonan `Sakit`, `Cuti`, dan `Izin`.
- Menyederhanakan alur data & UX halaman Detail Lembur (waktu final otomatis dari waktu berjalan sistem, tetap tercatat di Excel kecuali ditolak/dibatalkan; UX 2 tombol utama `Setujui` & `Tolak` + `Koreksi jam lembur` lewat modal, semua dengan modal konfirmasi).
- Menyatukan konsep *"Perlu perhatian"* dan *"Perlu ditinjau"* menjadi satu status tunggal **`Perlu ditinjau`** di dashboard, metrik, dan filter, serta memperkaya aturan deteksi anomalinya.

### Non-Goals (Ditunda ke Tahap Berikutnya — *Kini Sudah Diimplementasikan*)
- **Desain ulang penuh halaman `/admin/rekap-harian` dan `/admin/kehadiran` serta alur koreksi admin baru (poin 4):** Ditunda dari Tahap 1; **sudah selesai diimplementasikan di Tahap 2** (`/admin/kehadiran` dihapus dan disatukan ke `/admin/rekap-harian`).
- **Format nama file export XLSX (`rekap (halaman)-bulan-tanggal unduh`) dan standardisasi format tanggal seluruh halaman (poin 6–7):** Ditunda dari Tahap 1; **sudah selesai diimplementasikan** (`ReportFileName`, `DisplayDateTime`, `IndonesianDate`).
- **Upload KTP, NPWP, Nomor Rekening & pembaruan 6 daftar jabatan pegawai (poin 8–9):** Ditunda dari Tahap 1; **sudah selesai diimplementasikan** (`EmployeeDocumentController`, kolom dokumen/rekening pegawai, dan `EmployeePosition`).

### Anti-Goals (Kegagalan Meski Secara Teknis Berjalan)
- Total durasi kerja atau lembur di rekap Excel menjadi keliru akibat perubahan tampilan *raw* (durasi wajib tetap dihitung dari selisih timestamp UTC asli).
- Lembur pegawai hilang dari rekap Excel hanya karena admin lupa menekan tombol *Setujui* atau *Finalisasi*.
- Sesi lupa clock-out kemarin yang baru ditutup pegawai keesokan harinya lolos sebagai `Hadir` biasa tanpa ditandai `Perlu ditinjau`.
- Masih tersisa menu, route, filter, atau kolom ekspor yatim yang merujuk ke Klien, Proyek, Lokasi, Koreksi Pegawai, atau istilah *"Perlu perhatian"*.

---

## 3. Batasan Teknis (Constraints)

- Stack: Laravel 13, PHP 8.5, Livewire 4, Flux UI, Maatwebsite Excel 4, Pest 5, Larastan/PHPStan, Laravel Pint.
- Seluruh timestamp database tetap disimpan dalam **UTC**.
- Bahasa antarmuka tetap **Bahasa Indonesia** sesuai konvensi `GLOSSARY.md` & `PRODUCT.md`.
- Aplikasi **belum masuk produksi** dan tidak memiliki data produksi yang perlu dipertahankan, sehingga penghapusan file migrasi/tabel/kolom langsung diperbolehkan.
- Perubahan dependensi `composer.json` (mis. penghapusan paket `aldesrahim/laravel-timezone-indonesia`) ditandai jelas — tidak mengubah `composer.json` secara sepihak tanpa persetujuan eksplisit pada saat eksekusi (cukup hapus pemakaiannya di kode aplikasi pada Tahap 1 kecuali disetujui saat plan).

---

## 4. Pendekatan Implementasi (Approaches)

Dua pendekatan dipertimbangkan untuk pembersihan fitur yang dihapus di Tahap 1:

1. **Pendekatan 1 — Bersih di Aplikasi/UI, *Soft Decommission* di Skema DB:** Menghapus UI/route/controller/filter/export tetapi membiarkan tabel `clients`, `projects`, `locations` dan kolom nullable di DB. *Trade-off:* aman untuk data historis produksi, tetapi menyisakan skema mati dan komplikasi relasi lama.
2. **Pendekatan 2 — *Hard Drop* Skema DB Sekaligus (Dipilih):** Menghapus sekaligus file migrasi `clients`, `locations`, `projects`, menghapus kolom & FK terkait di migrasi `attendance_records` & `attendance_corrections`, serta membersihkan seluruh model, controller, Livewire, view, export, seeder, dan test yang bergantung padanya. *Trade-off:* destruktif untuk data lama, tetapi skema database dan kodebase langsung bersih 100%.

**Keputusan:** **Pendekatan 2** dipilih karena proyek belum masuk produksi dan tidak ada data historis yang perlu dijaga.

---

## 5. Rancangan Detail Tahap 1

### 5.1 Penghapusan Master Data Klien, Proyek, dan Lokasi

#### Skema Database & Migrasi
- Hapus file migrasi:
  - `database/migrations/2026_10_20_180830_create_clients_table.php`
  - `database/migrations/2026_10_20_180900_create_locations_table.php`
  - `database/migrations/2026_10_20_180911_create_projects_table.php`
- Perbarui `database/migrations/2026_10_20_180954_create_attendance_records_table.php`:
  - Pada tabel `attendance_records`: hapus kolom & FK `location_id`, `project_id`, `client_code_snapshot`, `client_name_snapshot`, `project_code_snapshot`, `project_name_snapshot`, `location_name_snapshot`, `snapshot_source`.
  - Pada tabel `attendance_corrections`: hapus kolom & FK `location_id`, `project_id` (tabel `attendance_corrections` sendiri **tetap dipertahankan** untuk mencatat koreksi langsung oleh admin seperti `correctTimestamp`).

#### Aplikasi, UI, Route, dan Ekspor
- Hapus model `Client`, `Project`, `Location`, enum `LocationType`, `ProjectStatus`, `ProjectType`, `SnapshotSource`, serta service `GoogleMapsUrlResolver` & `LocationAddressGeocoder` (hanya dipakai oleh Master Lokasi).
- Hapus controller, Livewire, export, dan view untuk:
  - `AdminClientController`, `ClientDirectoryExport`, `resources/views/pages/admin/klien/*`
  - `AdminProjectController`, `AdminProjectExportController`, `ProjectDirectory`, `ProjectDirectoryExport`, `ProjectTimesheetReportBuilder`, `resources/views/pages/admin/proyek/*`, `resources/views/livewire/admin/project-directory.blade.php`
  - `AdminLocationController`, `AdminLocationGeocodingController`, `resources/views/pages/admin/lokasi/*`, `resources/views/components/admin/location-address-picker.blade.php`
- Hapus menu sidebar **Proyek** dan **Klien & Lokasi** di `resources/views/layouts/app/sidebar.blade.php`.
- Ubah label `WorkType::Onsite` dari `'Onsite (Proyek)'` menjadi `'Onsite'` (`WorkType::Office` tetap `'Kantor'`).
- Bersihkan seluruh referensi `client_id`, `project_id`, `location_id` pada:
  - `AttendancePage`, `RecordAttendance`, `ConfirmOvertimeStart`, `AttendanceSessionQuery`
  - `AttendanceFilterData`, `AttendanceRecordFilter`, `AdminAttendanceExportController`, `GenerateExportJob`
  - Halaman `/admin/kehadiran`, `/riwayat-absensi`, `AdminDashboardController`, dan seeder (`DemoDataSeeder`).
- Saat absensi `Kantor` maupun `Onsite`, pegawai **tidak perlu memilih lokasi/proyek**; bukti posisi tetap terekam melalui foto selfie, koordinat GPS, akurasi, dan `address_snapshot` (reverse geocode tetap aktif).

---

### 5.2 Zona Waktu Manual & Rekap Excel Raw

#### Pemilihan Zona Waktu saat Absensi
- Di `AttendancePage` (mode **Clock-In**), tampilkan pilihan zona waktu manual dengan 3 opsi resmi dari `AppTimezone::indonesian()`:
  - `WIB` (`Asia/Jakarta`)
  - `WITA` (`Asia/Makassar`) — **default**
  - `WIT` (`Asia/Jayapura`)
- **Pewarisan sesi:** Zona waktu hanya dipilih saat **Clock-In**. Event **Mulai Lembur** (`ConfirmOvertimeStart`) dan **Clock-Out** (`RecordAttendance`) pada sesi yang sama otomatis mewarisi `$openSession->timezone` (`TimezoneSource::SessionAnchor`), sehingga 1 sesi kerja selalu memiliki 1 zona waktu yang konsisten.
- `RecordAttendance::handle()` menerima parameter `AppTimezone $timezone` untuk Clock-In, memvalidasinya ke zona waktu Indonesia (`WIB`/`WITA`/`WIT`), dan menyimpan:
  - `timezone` = nilai IANA pilihan pegawai (`Asia/Jakarta`, `Asia/Makassar`, atau `Asia/Jayapura`)
  - `timezone_source` = `TimezoneSource::Manual` (menggantikan `OfficeFixed`, `GpsResolved`, dan `Fallback`; hapus class `AttendanceTimezoneResolver`).
  - `attendance_date` = `$now->copy()->setTimezone($timezone)->toDateString()`.

#### Rekap & Ekspor Excel Raw
- Hapus paksaan konversi seluruh jam ke `reporting_timezone` (WITA) pada rekap & ekspor absensi:
  - Pengelompokan hari di `AttendanceReportBuilder`, `DailyAttendanceReportQueryService`, dan `AdminDashboardController` menggunakan `reportingTimezone = null` sehingga setiap sesi muncul pada `attendance_date` aslinya (sesuai zona waktu yang dipilih pegawai saat Clock-In).
  - Kolom jam di `AttendanceReportRowBuilder` (`Clock In Efektif`, `Clock Out Efektif`, `Waktu Asli Clock In`, `Waktu Asli Clock Out`, `Detail Sesi`, `Event Lain`) diformat menggunakan zona waktu asli event (`effectiveRecordedAtLocal()` / `recorded_at->setTimezone($event->timezone)`), **bukan** dipaksa ke WITA.
  - Hapus sufiks `(WITA)` pada heading kolom absensi & lembur, hapus kolom Klien/Proyek/Lokasi/Sumber Data Administrasi, dan tambahkan kolom **`Zona Waktu`** berisi label singkat `WIB` / `WITA` / `WIT` (menggunakan `AppTimezone::abbreviationFor()`).
  - Pada sheet tambahan **`Lembur`** (`AttendanceReportSupplementarySheets`) dan ekspor lembur pegawai (`EmployeeOvertimeExport`), hapus label `(WITA)` dan tambahkan kolom **`Zona Waktu`** (`WIB` / `WITA` / `WIT`); waktu mulai/selesai ditampilkan dalam `$request->timezone`.
  - **Konsistensi jam kerja:** `Total Durasi` kerja dan `Total Lembur` **tetap dihitung dari selisih timestamp UTC asli** (`effectiveRecordedAt()` / `final_start_at` – `final_end_at`), sehingga jumlah jam kerja selalu akurat 100% tanpa bias zona waktu.

---

### 5.3 Penghapusan Pengajuan Koreksi Absensi Pegawai

- Hapus seluruh jalur pengajuan koreksi mandiri pegawai:
  - Route `koreksi-absensi.create`, `koreksi-absensi.store`, `koreksi-absensi.cancel`, dan route admin `admin.koreksi-absensi.*` / tab koreksi di `AdminPengajuan`.
  - Controller `AttendanceCorrectionController`, `AdminAttendanceCorrectionController`, export `AttendanceCorrectionExport`, view `resources/views/pages/employee/koreksi-absensi/*` dan `resources/views/pages/admin/pengajuan/show/koreksi-absensi.blade.php`.
  - Action persetujuan pengajuan pegawai yang tidak lagi dipakai (`ApproveAttendanceCorrection`, `ApproveTimeCorrection`, `ApproveForgotClockOut`, `ApproveForgotFullDay`, `ApproveForgotOvertimeStart`, `AttendanceCorrectionHandler`, `AttendanceCorrectionOutcome`, `ResolvesCorrectionAnchor`) serta policy/notifikasi yang khusus untuk pengajuan koreksi pegawai.
  - Filter tipe `koreksi_absensi` di `/permohonan` (`LeaveRequestController`, `EmployeeLeaveRequestListingService`) dan tab `koreksi-absensi` di `/admin/pengajuan` (`AdminPengajuan`, `PengajuanListingService`, `AdminPengajuanExportController`, `AdminPengajuanDispatchController`).
  - Metrik `pendingCorrections` di `AdminDashboardController` dan tombol "Ajukan Koreksi" di riwayat/sidebar pegawai.
- **Catatan:** Model `AttendanceCorrection`, `AttendanceCorrectionSideEffects`, dan `AdminDailyAttendanceController::correctTimestamp` **tetap dipertahankan** sebagai mekanisme internal koreksi langsung admin sampai Tahap 2 mematangkan desain koreksi admin.

---

### 5.4 Lampiran Wajib Permohonan (Sakit, Cuti, Izin)

- Di `LeaveRequestController::store()`:
  - Ubah validasi `attachment` dari `['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:1024']` menjadi **`['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:1024']`** dengan pesan error Bahasa Indonesia (`'Lampiran wajib diunggah.'`).
- Di view `resources/views/pages/employee/permohonan/create.blade.php`:
  - Tambahkan atribut `required` pada input file lampiran, ubah label & teks bantuan agar jelas menyatakan lampiran **wajib** untuk semua jenis permohonan (Izin, Sakit, Cuti), format JPG/PNG/PDF maks. 1 MB.

---

### 5.5 Penyederhanaan Alur Data & UX Detail Lembur

#### Alur Data Lembur
- **Pengajuan & pelaksanaan pegawai tetap sederhana:**
  - Maksimal 1 pengajuan lembur per sesi kerja.
  - Pegawai mengajukan jadwal mulai lembur + alasan → mengambil foto **Mulai Lembur** saat waktunya tiba → menyelesaikan sesi dengan **Clock-Out**.
  - Jika pegawai lupa foto mulai lembur sebelum Clock-Out, pegawai tetap dapat membatalkan lembur sendiri, atau admin memberi *Pengecualian tanpa foto*.
- **Otomatisasi Waktu Final saat Clock-Out (`RecordAttendance`):**
  - Saat pegawai melakukan Clock-Out pada sesi yang memiliki lembur dengan `start_record_id !== null` (sudah foto mulai lembur) dan belum dibatalkan:
    - Isi otomatis `final_start_at = $startRecord->effectiveRecordedAt()`, `final_end_at = $clockOutRecord->effectiveRecordedAt()`, `finalization_source = OvertimeFinalizationSource::Actual`, `finalized_at = $now` (dengan `finalized_by = null` karena otomatis dari sistem).
    - Jika `approval_status === Rejected` **atau** durasi lembur melebihi `config('attendance.max_overtime_duration_hours')` (default `4 jam`), set `state = OvertimeState::NeedsReview` (bahkan jika sebelumnya sudah `Approved` sebelum Clock-Out) agar ditinjau ulang admin; selain itu set `state = OvertimeState::Completed`.
  - Hapus kasus `OvertimeFinalizationSource::Scheduled` (opsi "Sesuai jadwal" yang rusak karena `scheduled_end_at` selalu null).
#### Perhitungan di Rekap, Ekspor, & Dashboard Pegawai
- **Rekap & Excel Absensi (`AttendanceReportBuilder`, `AttendanceReportSupplementarySheets`):**
  - Query lembur yang masuk rekap/sheet `Lembur` mencakup semua `OvertimeRequest` yang memiliki `final_start_at < final_end_at` **dan** `approval_status !== Rejected` **dan** `state !== Cancelled` (sehingga baik yang `Approved` maupun yang lupa di-approve/`Pending` tetap tercatat di Excel, dengan kolom `Status Persetujuan` tetap menampilkan `Menunggu` atau `Disetujui`).
  - Jika admin menolak (`Rejected`), lembur tidak dihitung (`0` / tidak masuk total lembur di Excel).
- **Ekspor Riwayat Lembur Mandiri (`EmployeeOvertimeExport`, `OvertimeRequestExport`) *(keputusan desain)*:**
  - Karena ekspor ini adalah riwayat pengajuan (bukan sheet payroll), baris berstatus `Ditolak` tetap ditampilkan sebagai jejak riwayat dengan `Durasi Final = -` dan dikecualikan dari total, serta heading `(WITA)` diganti menjadi jam *raw* + kolom `Zona Waktu` (`WIB`/`WITA`/`WIT`).
- **Dashboard Pegawai (`EmployeeDashboardAggregationService`) *(keputusan desain)*:**
  - Kartu metrik lembur bulanan menyelaraskan query-nya dengan Excel (menghitung lembur yang memiliki `final_start_at < final_end_at` dan tidak `Rejected`/`Cancelled`, termasuk yang `Pending`) agar angka yang dilihat pegawai selalu cocok dengan rekap, dengan label *"tercatat bulan ini"*.
- **Sinkronisasi koreksi timestamp:**
  - Jika admin mengoreksi jam event `OvertimeStart` atau `ClockOut` lewat `correctTimestamp`, `AttendanceCorrectionSideEffects::refinalizeActualOvertime()` tetap menyinkronkan `final_start_at`/`final_end_at` selama `finalization_source === Actual` (tidak menimpa koreksi manual admin).

#### UX Halaman Detail Lembur (`/admin/pengajuan/lembur/{id}`)
- Hapus kartu terpisah **"Finalisasi rentang lembur"** dan kolom "Waktu selesai terjadwal (data lama)".
- Tampilkan 1 kartu ringkas **Waktu Lembur Tercatat di Rekap**:
  - Menampilkan rentang aktif (`final_start_at` – `final_end_at` dalam zona waktu sesi + label `WIB`/`WITA`/`WIT` + total durasi), sumber (`Otomatis (waktu berjalan sistem)` vs `Koreksi manual admin`), serta keterangan status di Excel (masuk rekap / `0` karena ditolak).
- Panel **Aksi Admin** (tanpa self-approval untuk pengajuan milik sendiri):
  1. **Tampilan utama (ketika `approval_status === Pending`):** 2 tombol utama sejajar — **`Setujui`** *(primary)* dan **`Tolak`** *(danger/outline)*.
     - Klik **`Setujui`** → buka **Modal Konfirmasi Persetujuan** (menampilkan ringkasan status `Menunggu → Disetujui`, jam final yang berlaku, catatan opsional) → Simpan.
     - *(Keputusan desain)* Jika lembur berstatus pengecualian tanpa foto dan belum memiliki `final_start_at`/`final_end_at`, tombol **`Setujui`** disembunyikan/diblokir hingga admin mengisi jam lewat **`Koreksi jam lembur`** (tombol **`Tolak`** tetap tersedia).
     - Klik **`Tolak`** → buka **Modal Konfirmasi Penolakan** (menampilkan ringkasan status `Menunggu → Ditolak`, dampak durasi Excel `→ 0`, **alasan penolakan wajib min. 5 karakter**) → Simpan.
  2. **Aksi konfirmasi lembur melebihi batas (ketika `approval_status === Approved` dan `state === NeedsReview` setelah Clock-Out karena durasi `> 4 jam`):** tombol **`Konfirmasi sesuai aktual`** (membuka modal konfirmasi untuk memindahkan `state` dari `NeedsReview` → `Completed` dan menutup tanda `Perlu ditinjau` tanpa perlu mengubah jam) berdampingan dengan **`Koreksi jam lembur`**.
  3. **Aksi sekunder (tersembunyi di balik trigger tombol, tersedia saat sesi sudah memiliki Clock-Out, tidak `Cancelled`, dan tidak `Rejected` *(keputusan desain: status `Rejected` tetap immutable)*):** tombol **`Koreksi jam lembur`** → membuka **Modal Koreksi Jam Lembur** 2 langkah:
     - Langkah 1: input `Mulai final`, `Selesai final` (dalam zona waktu sesi), dan `Alasan koreksi` (wajib min. 5 karakter).
     - Langkah 2 (dalam modal/konfirmasi): ringkasan **Sebelum → Sesudah** (jam lama → jam baru, status → `Disetujui`, sumber → `Koreksi manual`) + tombol *Ya, Simpan Perubahan*.
     - Menyimpan koreksi jam otomatis menyetujui pengajuan (`approval_status = Approved`, `finalization_source = Manual`, `finalized_by = admin`, `finalized_at = now()`, `state = Completed`), dicatat ke Audit Log, dan mengirim notifikasi ke pegawai.
  4. **Aksi kondisional (hanya saat `state` = `Scheduled`/`AwaitingPhoto` dan belum ada `start_record_id`):** tombol **`Beri pengecualian tanpa foto`** → membuka **Modal Konfirmasi Pengecualian** (input alasan wajib + penjelasan bahwa pegawai dapat melanjutkan Clock-Out dan lembur ditandai `Perlu ditinjau`).
- Semua keputusan/koreksi lembur admin dicatat ke `AuditLog` dan mengirim notifikasi ke pegawai.

---

### 5.6 Penyatuan Status `Perlu Ditinjau` & Rules Deteksi Anomali

#### Penghapusan Konsep "Perlu Perhatian"
- Hapus istilah, metrik, dan filter **"Perlu perhatian"** (`needs_attention`) dari:
  - **Dashboard admin (`AdminDashboardController` & `resources/views/pages/dashboard.blade.php`):**
    - Metrik kehadiran hari ini menampilkan: Total Pegawai, Hadir, **Perlu Ditinjau (Bulan Ini)**, dan Belum Absen (hari ini).
    - Kartu antrean sisi kanan hanya menampilkan status **`Perlu ditinjau`** (menghapus `Belum lengkap` dan `Belum absen` dari antrean tersebut—`Belum absen` cukup di kartu metriknya sendiri).
    - Cakupan antrean **`Perlu ditinjau`** di Dashboard adalah **bulan berjalan** (`startOfMonth()` s.d. hari ini) agar anomali dari hari sebelumnya di bulan yang sama (mis. lupa clock-out kemarin yang baru ditutup pagi ini) langsung terlihat; tiap item menampilkan tanggal sesinya dan mengarah langsung ke `/admin/rekap-harian?date=YYYY-MM-DD`.
  - **Halaman `/admin/rekap-harian` (`DailyAttendanceReportQueryService` & `resources/views/pages/admin/⚡rekap-harian.blade.php`):** hapus dropdown filter `Aktivitas: Semua / Perlu perhatian` (cukup filter `Status kehadiran` yang sudah memuat `Perlu ditinjau`), dan ganti kartu metrik `Perlu perhatian` menjadi **`Perlu ditinjau`**.
  - Hapus service `DailyAttendanceAttentionService`.

#### Aturan Deteksi `Perlu Ditinjau` (Configurable)
Semua ambang batas disimpan di `config/attendance.php` (dengan default berikut dan dukungan env override):
- `open_session_threshold_hours` = `12` *(sudah ada — untuk deteksi sesi terbuka di `AttendanceFindingDetector`)*
- `max_regular_session_hours` = `10` *(baru — batas wajar durasi sesi selesai **tanpa lembur**)*
- `max_overtime_session_hours` = `16` *(baru — batas wajar total durasi sesi selesai **dengan lembur**)*
- `min_session_duration_minutes` = `60` *(baru — menangkap sesi selesai terlalu singkat `< 1 jam`)*
- `max_overtime_duration_hours` = `4` *(baru — menangkap lembur selesai melebihi 4 jam)*

Pada `DailyAttendanceStatusService::resolveStatus()`, suatu hari/pegawai berstatus **`Perlu ditinjau` (`DailyAttendanceStatus::NeedsReview`)** bila **belum ada `DailyStatusCorrection`** (keputusan final admin) dan memenuhi salah satu kondisi:
1. **Sesi terbuka melewati batas:** Clock-In tanpa Clock-Out melewati hari atau durasi sesi terbuka `> 12 jam` (`AttendanceFindingDetector` tetap membuat/menutup `AttendanceFinding`).
2. **Durasi absensi selesai melebihi batas:**
   - **Tanpa lembur aktif** (tidak ada lembur yang sah/berjalan pada sesi tersebut): selisih `effectiveRecordedAt()` antara Clock-In dan Clock-Out **`> 10 jam`** (menangkap kerja reguler berlebihan sekaligus kasus lupa clock-out kemarin yang baru ditutup hari ini).
   - **Dengan lembur aktif** (sesi memiliki lembur yang tidak `Cancelled`/`Rejected`): selisih `effectiveRecordedAt()` antara Clock-In dan Clock-Out **`> 16 jam`**.
3. **Durasi absensi selesai terlalu singkat:** selisih Clock-In dan Clock-Out **`< 60 menit`**.
4. **Anomali lembur selesai pada tanggal sesi tersebut:**
   - Lembur sudah selesai (Clock-Out) tetapi `approval_status` masih `Pending` (`Menunggu`),
   - Durasi lembur selesai **`> 4 jam`** (termasuk jika admin sudah *pre-approve* sebelum Clock-Out: saat Clock-Out `RecordAttendance` otomatis menandai `OvertimeRequest->state = NeedsReview` agar admin meninjau ulang lewat *"Konfirmasi sesuai aktual"* atau *"Koreksi jam lembur"*),
   - Lembur berstatus operasional `NeedsReview` (pengecualian tanpa foto atau ditolak padahal sempat berjalan).
5. **Bukti & integritas sesi (tetap aktif):**
   - GPS tidak tersedia / tidak terverifikasi (`GeoLocationStatus !== Captured`) pada event yang bukan hasil koreksi admin,
   - Konflik antara absensi aktual dengan permohonan izin/sakit/cuti yang disetujui pada tanggal sama, atau lebih dari satu jenis izin disetujui di hari sama,
   - Event tidak lengkap/duplikat/tidak urut (`Clock-Out <= Clock-In`, >1 Clock-In/Clock-Out, event tanpa anchor).
- **Dihapus:** Rule lama `TimezoneSource::Fallback` (tidak berlaku lagi karena zona waktu dipilih manual).
- **Resolusi:** Begitu admin memperbaiki penyebabnya (mis. menyetujui/mengonfirmasi/mengoreksi/menolak lembur, mengoreksi jam Clock-Out sehingga durasi normal, atau menyimpan `DailyStatusCorrection`), status `Perlu ditinjau` otomatis bersih.

---

## 6. Yang Diserahkan ke Builder (Left to the Builder)

- Rincian daftar file tepat yang perlu dihapus/direfaktor serta urutan pembersihan agar tidak memutus import, route, atau Livewire component.
- Penyesuaian `DemoDataSeeder` dan factory agar seed bersih tanpa Client/Project/Location/EmployeeCorrection.
- Penyesuaian dan penambahan test Pest (menghapus test khusus fitur yang dibuang, memperbarui test absensi/ekspor/rekap/lembur, dan menambah test regresi untuk: absensi tanpa lokasi/proyek + zona waktu manual, Excel raw + label zona waktu, lampiran wajib, auto-finalisasi lembur saat Clock-Out + tetap tercatat di Excel saat Pending + 0 saat Rejected, UX aksi detail lembur, dan seluruh aturan `Perlu ditinjau`).
- Menjalankan `vendor/bin/pint --dirty --format agent`, PHPStan (`composer run types:check`), dan test suite Pest hingga hijau.
- Menjaga `composer.json` tetap tidak diubah kecuali diminta secara eksplisit (tidak menghapus `aldesrahim/laravel-timezone-indonesia` tanpa persetujuan user).
