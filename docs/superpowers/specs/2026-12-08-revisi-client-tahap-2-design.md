# Design Document — Revisi Client Tahap 2 (Absensi Fleksibel, Rekap Kehadiran Tunggal & Koreksi Admin)

**Tanggal:** 08 Desember 2026  
**Sumber:** `docs/superpowers/specs/Revisi Client.md` (Poin 4 + penyesuaian aturan absensi klien) & sesi brainstorming  
**Status:** Selesai diimplementasikan *(catatan sinkronisasi 10 Desember 2026: item poin 6–9 yang sempat dicatat pada Non-Goals Tahap 2 kini sudah diimplementasikan pada tahap berikutnya)*

---

## 1. Latar Belakang & Tujuan (Intent & Why)

Setelah Tahap 1 selesai di-merge ke `main`, tahap ini menyelesaikan **Poin 4** (mematangkan alur & business case koreksi admin beserta desain ulang halaman kehadiran) sekaligus penyesuaian aturan absensi fleksibel dari klien:

1. **Struktur operasional kecil & fokus payroll:** PT SanMal saat ini memiliki 10 pegawai (rencana ke depan maksimal ~20 pegawai, tidak sampai 50). Admin hanya 1 orang (**Supervisor**, yang kadang ikut bekerja onsite) dan superadmin adalah **Direktur** (ingin terima jadi). Pemantauan real-time bukan prioritas; prioritas utama adalah **rekapan yang akurat dan cepat saat tutup buku payroll**.
2. **Halaman kehadiran sebelumnya terpecah & terlalu kompleks:** `/admin/rekap-harian` hanya bisa mengganti status harian tanpa jam, `/admin/kehadiran` terpisah untuk edit jam & melihat foto selfie + masih membawa sistem *"Temuan Absensi"* (`AttendanceFinding`) yang tumpang tindih dengan status `Perlu ditinjau`, dan belum ada jalur input **lupa absen 1 hari penuh** oleh admin.
3. **Absensi perlu lebih fleksibel lintas kota & jenis kerja:** Klien meminta zona waktu (dan jenis kerja `Kantor`/`Onsite`) tidak dikunci dari `Clock In`, karena pegawai dapat melakukan `Clock In` di kota A (mis. `WIB`, `Kantor`) lalu `Mulai Lembur` atau `Clock Out` di kota B (mis. `WITA`, `Onsite`), sambil tetap mempertahankan anchor sesi satu hari agar rekapan tidak ambigu.
4. **Disiplin data payroll:** Status `Hadir` wajib memiliki pasangan event `Clock In` + `Clock Out` agar durasi kerja di Excel tidak pernah kosong, hari kosong/izin `Pending` tetap netral (`Belum absen`, bukan otomatis `Alpa`), dan setiap perubahan data koreksi admin wajib melewati **modal konfirmasi 2-langkah** (*Sebelum → Sesudah*) serta alasan wajib.

---

## 2. Goals, Non-Goals, dan Anti-Goals

### Goals (Masuk Tahap 2)
- Membuka pilihan manual `Zona Waktu` (`WIB`/`WITA`/`WIT`) dan `Jenis Kerja` (`Kantor`/`Onsite`) pada **setiap aksi absensi pegawai** (`Clock In`, `Mulai Lembur`, `Clock Out`) dengan default otomatis mengikuti aksi terakhir di sesi aktif, sementara `session_anchor_id` dan `attendance_date` tetap mengunci ke `Clock In`.
- Menyatukan `/admin/rekap-harian` dan `/admin/kehadiran` menjadi **1 halaman tunggal** (**Rekap Kehadiran**, route `admin.rekap-harian`) dengan **2 mode tampilan**: **Mode Harian** (default, semua pegawai pada tanggal terpilih) dan **Mode Bulanan per Pegawai** (audit 1 pegawai sepanjang 1 bulan untuk payroll).
- Menghapus penuh (*hard drop*) halaman `/admin/kehadiran`, controller/export terpisahnya (`AdminAttendanceExportController`), serta seluruh sistem *"Temuan Absensi"* (`AttendanceFinding`: tabel/migrasi, model, enum, policy, action, detector, console command).
- Memindahkan seluruh bukti log (foto selfie + zoom/unduh/backup Drive, jam + zona waktu per event, `Kantor`/`Onsite`, GPS, alamat, permohonan izin/lembur, riwayat koreksi) ke panel **Detail** baris pegawai di halaman tunggal tersebut.
- Menyediakan **5 aksi koreksi admin terpadu** melalui **1 modal kontekstual 2-langkah** (*Input + Alasan Wajib → Konfirmasi Sebelum–Sesudah → Simpan + Audit Log*):
  1. Input lupa absen 1 hari penuh (`Clock In` + `Clock Out` + opsional `Mulai Lembur` otomatis `Approved`).
  2. Lengkapi `Clock Out` untuk sesi terbuka yang belum pulang.
  3. Edit event yang sudah ada (jam lokal, `Zona Waktu`, dan/atau `Kantor`/`Onsite`) tanpa menimpa bukti asli.
  4. Konfirmasi Hadir khusus baris `Perlu ditinjau` yang **sudah** punya pasangan `Clock In` + `Clock Out`.
  5. Ubah status non-kehadiran (`Tidak hadir` / Alpa, `Sakit`, `Izin`, `Cuti`) — tanpa `Hadir` kosong.

### Non-Goals (Ditunda ke Tahap Berikutnya)
- **Pembaruan desain komponen `date-picker`:** Dicatat oleh user untuk dibahas terpisah belakangan.
- **Format nama file export XLSX & standardisasi format tanggal seluruh halaman (Revisi Client Poin 6–7):** Ditunda dari Tahap 2; **sudah selesai diimplementasikan** pada tahap berikutnya (`ReportFileName`, `DisplayDateTime`, `IndonesianDate`).
- **Upload KTP, NPWP, Nomor Rekening & pembaruan 6 daftar jabatan resmi (Revisi Client Poin 8–9):** Ditunda dari Tahap 2; **sudah selesai diimplementasikan** pada tahap berikutnya (upload dokumen KTP/NPWP/rekening pegawai dan 6 jabatan resmi).
- **Menambah jenis event baru (`Checkpoint` / perpindahan lokasi ke-2 di tengah hari tanpa lembur):** Tidak ditambahkan karena belum ada permintaan klien; aksi absensi tetap 3 (`Clock In`, `Mulai Lembur`, `Clock Out`).
- **Perubahan dependensi `composer.json` / `composer.lock`.**

### Anti-Goals (Kegagalan Meski Secara Teknis Berjalan)
- Admin bisa menandai pegawai `Hadir` pada hari kosong tanpa pasangan event sehingga jam masuk–pulang & durasi kerja kosong di Excel payroll.
- Hari Sabtu/Minggu, tanggal merah, atau hari izin yang masih `Pending` otomatis berubah menjadi `Tidak hadir` (Alpa) — harus tetap `Belum absen`.
- Perbedaan zona waktu antara `Clock In` (`WIB`) dan `Clock Out` (`WITA`) merusak perhitungan total durasi kerja atau lembur (durasi wajib tetap dihitung dari selisih UTC asli).
- Koreksi admin menimpa bukti asli `recorded_at`, `timezone`, atau `work_type` pada `attendance_records` tanpa jejak audit, atau tersimpan tanpa langkah konfirmasi.
- Masih tersisa menu sidebar `Kehadiran`, route mati ke `admin.kehadiran`, atau artefak `AttendanceFinding` yang yatim.

---

## 3. Batasan Teknis (Constraints)

- Stack: Laravel 13, PHP 8.5, Livewire 4 (SFC), Flux UI, Maatwebsite Excel 4, Pest 5, PHPStan/Larastan, Laravel Pint.
- Seluruh timestamp di database tetap disimpan dalam **UTC**.
- Bukti asli pada `attendance_records` (`recorded_at`, `timezone`, `work_type`) bersifat *immutable* saat event dikoreksi; nilai efektif dibaca dari relasi `approvedCorrection` terakhir.
- Proyek belum masuk produksi dan tidak ada data produksi yang harus dipertahankan, sehingga *hard drop* migrasi `attendance_findings` dan file `/admin/kehadiran` diperbolehkan.
- Guard anti self-correction tetap berlaku: admin tidak boleh mengoreksi absensi atau status harian milik dirinya sendiri (HTTP 403).
- Bahasa antarmuka tetap Bahasa Indonesia.

---

## 4. Pendekatan Implementasi (Approaches)

Tiga pendekatan dipertimbangkan untuk menyatukan halaman kehadiran dan koreksi admin:

1. **Pendekatan A — Satu Halaman Harian + Pintasan `Perlu Ditinjau Bulan Ini`:** Fokus harian 1 tanggal × semua pegawai + daftar pintasan anomali bulanan. *Trade-off:* paling ringan, tetapi untuk melihat riwayat 1 pegawai sebulan penuh saat tutup buku harus keluar ke Excel atau pindah tanggal satu per satu.
2. **Pendekatan B — Satu Halaman dengan 2 Mode (`Harian` & `Bulanan per Pegawai`) (Dipilih):** Menggabungkan Mode Harian (default) dan Mode Bulanan per Pegawai di satu halaman `Rekap Kehadiran` dengan komponen detail bukti dan modal koreksi kontekstual yang sama persis. *Trade-off:* sedikit lebih banyak tampilan/test dibanding Pendekatan A, tetapi memanfaatkan engine `DailyAttendanceStatusService::forEmployeesDateRange` yang sudah ada dan langsung menjawab prioritas audit payroll bulanan di satu pintu.
3. **Pendekatan C — Halaman Harian + Tab Riwayat di Halaman Detail Pegawai (`/admin/pegawai/{id}`):** Memecah riwayat bulanan ke menu `Data Master → Pegawai`. *Trade-off:* memaksa Supervisor berpindah antar dua menu saat tutup buku payroll.

**Keputusan:** **Pendekatan B** dipilih dan telah divalidasi melalui mockup interaktif (`rekap-kehadiran-tahap-2-mockup.html`).

---

## 5. Rancangan Detail Tahap 2

### 5.1 Absensi Pegawai Fleksibel Per Event (`Zona Waktu` & `Kantor`/`Onsite`)

#### Perilaku Sisi Pegawai (`AttendancePage`, `RecordAttendance`, `ConfirmOvertimeStart`)
- **Pilihan per aksi:** Pada `AttendancePage`, pilihan `Jenis Kerja` (`Kantor` / `Onsite`) dan `Zona Waktu` (`WIB` / `WITA` / `WIT`) selalu tampil dan dapat diubah pada **semua 3 aksi**: `Clock In`, `Mulai Lembur`, dan `Clock Out`.
- **Nilai default pintar:**
  - Saat belum ada sesi aktif (mode `Clock In`): default `workType = WorkType::Office` (`Kantor`), `timezone = AppTimezone::Wita`.
  - Saat ada sesi aktif (mode `Mulai Lembur` / `Clock Out`): default `workType` dan `timezone` otomatis diisi dari **event terakhir** pada sesi aktif tersebut (`OvertimeStart` jika sudah mulai lembur, atau `ClockIn` jika belum), tetapi pegawai bebas mengubahnya sebelum menekan tombol aksi.
- **Anchor sesi tetap terkunci ke `Clock In`:**
  - `RecordAttendance::handle()` untuk `ClockOut` dan `ConfirmOvertimeStart::handle()` untuk `OvertimeStart` menerima parameter `WorkType $workType` dan `AppTimezone $timezone` (wajib tervalidasi dari `AppTimezone::indonesian()`), menyimpannya pada `AttendanceRecord` event masing-masing dengan `timezone_source = TimezoneSource::Manual`.
  - `session_anchor_id` tetap menunjuk ke `$openSession->id` (`Clock In`), dan `attendance_date` pada event lanjutan tetap mengikuti `$openSession->attendance_date` (anchor tanggal sesi) agar seluruh sesi lintas tengah malam atau lintas zona waktu tetap dikelompokkan pada 1 tanggal rekap yang sama.
  - `TimezoneSource::SessionAnchor` tidak lagi ditulis oleh alur absensi baru (tetap boleh dipertahankan di enum jika dipakai untuk kompatibilitas migrasi/test lama, atau dibersihkan jika tidak ada pemanggil tersisa — diserahkan ke builder).
- **Keterkaitan dengan `OvertimeRequest`:**
  - Saat `ConfirmOvertimeStart` membuat/memperbarui `OvertimeRequest`, `OvertimeRequest.timezone` diisi dari `$timezone` yang dipilih pada `Mulai Lembur`.
  - Perhitungan durasi lembur (`final_start_at` – `final_end_at`) tetap berbasis selisih **UTC** sehingga tetap 100% akurat walaupun `Mulai Lembur` di `WIB` dan `Clock Out` di `WITA`.

---

### 5.2 Penyatuan Halaman & Hard Drop `/admin/kehadiran` + `AttendanceFinding`

#### Penghapusan `/admin/kehadiran`
- Hapus file & route:
  - `resources/views/pages/admin/⚡kehadiran.blade.php`
  - Route `admin.kehadiran` (`GET /admin/kehadiran`) dan `admin.kehadiran.export` (`GET /admin/kehadiran/ekspor`)
  - `app/Http/Controllers/AdminAttendanceExportController.php`
  - Hapus item menu **`Kehadiran`** dari sidebar (`resources/views/layouts/app/sidebar.blade.php`) dan ubah label item `Rekap Harian` menjadi **`Rekap Kehadiran`** (tetap memakai route `admin.rekap-harian`).
- **Pertahankan route bukti selfie & koreksi:**
  - Route `admin.attendance.selfie`, `admin.attendance.selfie.download`, `admin.attendance.selfie.backup`, dan `admin.attendance.selfie.delete-local` **tetap dipertahankan** karena dipakai langsung oleh panel Detail pada `Rekap Kehadiran`.
  - Route `admin.kehadiran.correct-timestamp` tetap berfungsi atau dipindahkan di bawah prefix `rekap-harian` (pastikan tidak ada link/test lama yang rusak).
- **Alihkan seluruh tautan lama ke `admin.rekap-harian`:**
  - Perbarui `NotificationController`, `resources/views/pages/dashboard.blade.php`, dan `resources/views/components/admin/operational-hero.blade.php` agar semua tautan yang dulu mengarah ke `admin.kehadiran` kini mengarah ke `admin.rekap-harian` (dengan query `?date=...` bila relevan).
  - Pada `GenerateExportJob`, bersihkan cabang `attendance_admin` jika sudah tidak lagi didispatch (seluruh export kehadiran admin kini melalui jalur `attendance_daily`).

#### Hard Drop Sistem `AttendanceFinding` (*Temuan Absensi*)
Karena seluruh deteksi anomali sudah disatukan ke status tunggal **`Perlu ditinjau`** (Tahap 1), hapus penuh:
- Migrasi `database/migrations/2026_11_09_000001_create_attendance_findings_table.php`
- Model `app/Models/AttendanceFinding.php`
- Enum `app/Enums/AttendanceFindingPriority.php` & `app/Enums/AttendanceFindingStatus.php`
- Policy `app/Policies/AttendanceFindingPolicy.php` (dan registrasinya di `AppServiceProvider` jika ada)
- Action `app/Actions/Attendance/ReviewAttendanceFinding.php`
- Service `app/Services/Attendance/AttendanceFindingDetector.php`
- Console command `app/Console/Commands/DetectAttendanceFindings.php` (serta jadwalnya di `routes/console.php` jika ada)
- Bersihkan referensi `AttendanceFinding` / `AttendanceFindingDetector` pada `RecordAttendance`, `AttendanceCorrectionSideEffects`, `DailyAttendanceActivityReadModel`, `AdminDashboardController`, `DemoDataSeeder`, serta hapus/perbarui test khusus `AttendanceFinding`.

---

### 5.3 Halaman Tunggal `Rekap Kehadiran` (2 Mode)

Route tetap `/admin/rekap-harian` (`name: admin.rekap-harian`), komponen Livewire `pages::admin.rekap-harian`, judul halaman **`Rekap Kehadiran`**.

#### Elemen Bersama di Bagian Atas
1. **Header & Switcher Mode:**
   - Switcher 2 mode di URL (`#[Url] public string $mode = 'daily'` — nilai `'daily'` atau `'monthly'`):
     - **`Mode Harian`** (default)
     - **`Bulanan per Pegawai`**
   - **Satu tombol `Export`** (dengan `:allow-photo-toggle="true"` dan `:allow-async="true"`):
     - Di Mode Harian: opsi (1) *Bulan terpilih, seluruh pegawai (Payroll)* (`Ringkasan`, `Detail`, `Lembur`, `Izin`), dan (2) *Tanggal terpilih sesuai filter* (`Detail`). Jika `Sertakan foto selfie` dicentang, foto langsung di-embed di kolom `Foto Masuk` & `Foto Pulang` pada sheet `Detail` (tanpa sheet terpisah).
     - Di Mode Bulanan per Pegawai: opsi (1) *Bulan terpilih — pegawai terpilih saja* (`Ringkasan`, `Detail`, `Lembur`, `Izin`), dan (2) *Bulan terpilih — seluruh pegawai (Payroll)*.
2. **Banner Pintasan `Perlu ditinjau bulan ini (N)`:**
   - Menghitung seluruh baris berstatus `Perlu ditinjau` dari awal bulan hingga hari ini (atau akhir bulan terpilih) untuk bulan yang sedang dilihat.
   - Dapat diperluas (*collapsible*) menampilkan daftar ringkas (`Nama Pegawai · Tanggal · Alasan singkat`) dengan tombol **`Tinjau`** yang langsung mengarahkan ke tanggal/baris tersebut dan membuka detailnya.

#### Mode 1 — `Mode Harian` (Default)
- **4 Metrik:** `Total pegawai`, `Hadir`, `Perlu ditinjau` (klik untuk toggle filter `status = needs_review`), `Belum absen`.
- **Filter:** Tanggal rekap (`<`, `>`, `Hari ini`), cari pegawai, filter status (`DailyAttendanceStatus::cases()`).
- **Tabel pegawai (seluruh 10–20 pegawai muat 1 halaman; pagination per 50 tetap aman):**
  - Kolom: `Pegawai`, `Status` (beserta alasan ringkas jika ada), `Masuk` (jam efektif + singkatan zona waktu `WIB`/`WITA`/`WIT` + `Kantor`/`Onsite`), `Pulang` (jam efektif + singkatan zona waktu + penanda `(+1h)` bila lintas hari + `Kantor`/`Onsite`), `Durasi` (durasi sesi + info `+ Lembur Xj Ym` bila ada), `Aksi` (`Koreksi` + tombol expand `Detail`).

#### Mode 2 — `Bulanan per Pegawai`
- **Filter:**
  - `employeeId` (`#[Url]`): dropdown daftar pegawai aktif (default pegawai pertama sesuai urutan nama, atau pegawai yang diklik dari Mode Harian).
  - `month` (`#[Url]`, format `Y-m`, default bulan berjalan).
  - `monthlyFilter`: `all` (*Semua tanggal*), `needs_review` (*Hanya Perlu Ditinjau*), `has_activity` (*Hanya yang ada catatan*).
- **5 Metrik Ringkasan Payroll Bulanan (untuk pegawai & bulan terpilih):**
  - `Hadir` (jumlah hari), `Total Jam Kerja` (akumulasi UTC seluruh sesi valid), `Total Lembur` (akumulasi UTC lembur yang dihitung payroll), `Perlu Ditinjau` (jumlah hari), `Izin / Sakit / Cuti / Alpa` (jumlah hari).
- **Tabel Harian Sebulan Penuh:**
  - Menggunakan `DailyAttendanceStatusService::forEmployeesDateRange(collect([$employee]), $start, $end)` dengan urutan tanggal terbaru di atas (`desc`).
  - Setiap baris tanggal memiliki kolom `Tanggal`, `Status`, `Masuk`, `Pulang`, `Durasi & Lembur`, `Aksi` (`Koreksi` + `Detail`), menggunakan komponen panel Detail dan modal Koreksi yang **sama persis** dengan Mode Harian.

#### Panel Detail Baris Pegawai (Inline Expand, Dipakai Bersama di Kedua Mode)
Saat tombol `Detail` diklik pada baris mana pun:
1. **Timeline Event Absensi Hari Itu (`Clock In`, `Mulai Lembur`, `Clock Out`):**
   - Thumbnail foto selfie (bila ada) yang bisa diklik untuk membuka **modal preview/lightbox** lengkap dengan tombol **Unduh** (serta status/aksi backup Drive jika aktif).
   - Jam efektif + singkatan zona waktu (`WIB`/`WITA`/`WIT`) + penanda `(+1 hari)` jika lintas hari; bila pernah dikoreksi, tampilkan juga jam/zona waktu asli sebagai pembanding kecil.
   - Badge `Kantor`/`Onsite`, badge `Koreksi Admin` bila event dibuat/diedit oleh admin.
   - Status GPS (`Terverifikasi` / `Tidak tersedia` / `Input Admin`), koordinat, dan `address_snapshot`.
   - Tombol pintas **`Edit event ini`** yang langsung membuka modal Koreksi di tab *Edit Event* pada event tersebut.
2. **Aktivitas Terkait:**
   - Permohonan Izin/Sakit/Cuti pada tanggal tersebut (menampilkan status `Menunggu persetujuan` maupun `Disetujui` + tautan ke halaman detail Pengajuan) dan permohonan Lembur (tautan ke halaman detail Lembur).
3. **Riwayat Koreksi Admin pada Tanggal Tersebut** (dari `AttendanceCorrection` & `DailyStatusCorrection`).
4. Di Mode Harian, tampilkan tautan pintas **`Lihat rekap 1 bulan pegawai ini →`** yang langsung berpindah ke Mode Bulanan dengan `employeeId` & `month` terpilih.

---

### 5.4 Lima Aksi Koreksi Admin Terpadu (Modal Kontekstual 2-Langkah)

Setiap baris (baik di Mode Harian maupun Mode Bulanan) memiliki satu tombol **`Koreksi`** yang membuka **modal Flux kontekstual 2-langkah**:
- **Langkah 1 (Isian):** Menampilkan hanya tab aksi yang valid untuk kondisi hari tersebut + field isian + **Alasan wajib (`min:5`, `max:2000`)**.
- **Langkah 2 (Konfirmasi):** Menampilkan perbandingan ringkas **Sebelum → Sesudah**, alasan yang akan dicatat, pemberitahuan bahwa perubahan langsung memengaruhi rekap payroll & dicatat permanen di Audit Log, serta tombol **`← Ubah Isian`** dan **`Ya, Simpan Koreksi`**.

#### Aturan Ketersediaan Tab & Perilaku Backend per Aksi

| Kondisi Hari Ini | Tab Aksi yang Muncul di Modal |
|---|---|
| Belum ada `Clock In` & `Clock Out` (`Belum absen` / status non-hadir) | 1. **Input Lupa Absen (1 Hari)** · 2. **Ubah Status Non-Kehadiran** |
| Sudah ada `Clock In`, belum ada `Clock Out` (sesi terbuka) | 1. **Lengkapi Clock Out** · 2. **Edit Event** · 3. **Ubah Status Non-Kehadiran** |
| Sudah ada pasangan `Clock In` + `Clock Out`, status bukan `Hadir` (`Perlu ditinjau` atau hasil *Ubah Status Non-Kehadiran*) | 1. **Edit Event** · 2. **Konfirmasi Hadir** · 3. **Ubah Status Non-Kehadiran** |
| Sudah ada pasangan `Clock In` + `Clock Out`, status `Hadir` | 1. **Edit Event** · 2. **Ubah Status Non-Kehadiran** |

#### Detail Aturan Bisnis & Efek Database

1. **Input Lupa Absen (1 Hari Penuh):**
   - **Input:** `clock_in_local` (jam/tanggal), `clock_in_timezone` (`WIB`/`WITA`/`WIT`), `clock_in_work_type` (`Kantor`/`Onsite`), `clock_out_local` (tanggal + jam agar mendukung lintas tengah malam), `clock_out_timezone`, `clock_out_work_type`, checkbox opsional `include_overtime` (jika aktif: `overtime_start_local`, `overtime_start_timezone`, `overtime_start_work_type`), dan `reason` (min 5).
   - **Validasi:** Tidak boleh sudah ada sesi/Clock-In pada `attendance_date` tersebut; seluruh timestamp UTC tidak boleh di masa depan; `Clock Out (UTC) > Clock In (UTC)`; jika lembur aktif, `Clock In (UTC) < Mulai Lembur (UTC) < Clock Out (UTC)`.
   - **Efek DB (dalam `DB::transaction` + `lockForUpdate` pada `Employee`):**
     - Buat `AttendanceCorrection` (`kind = 'forgot_full_day'`, `status = Approved`, `reviewed_by = admin_id`, `reviewed_at = now()`).
     - Buat `AttendanceRecord` `ClockIn` (anchor, `source = AttendanceRecordSource::Correction`, `timezone_source = TimezoneSource::Correction`, `location_status = GeoLocationStatus::Unavailable`, `attendance_correction_id = $correction->id`), opsional `OvertimeStart`, dan `ClockOut` (keduanya tertaut `session_anchor_id = $clockIn->id` dan `attendance_date = $clockIn->attendance_date`).
     - Jika `include_overtime` aktif, buat `OvertimeRequest` tertaut ke `clock_in_record_id`, `start_record_id`, `clock_out_record_id` dengan:
       - `approval_status = OvertimeApprovalStatus::Approved`, `approved_by = admin_id`, `approved_at = now()`
       - `state = OvertimeState::Completed`, `completed_at = now()`
       - `finalization_source = OvertimeFinalizationSource::Actual`, `final_start_at = Mulai Lembur (UTC)`, `final_end_at = Clock Out (UTC)`, `finalized_by = admin_id`, `finalized_at = now()`, `finalization_reason = 'Diinput langsung melalui koreksi lupa absen oleh admin.'`
       - `timezone = overtime_start_timezone`.
     - Jika sebelumnya terdapat `DailyStatusCorrection` pada tanggal tersebut (mis. dulu sempat ditandai `Alpa`), hapus record `DailyStatusCorrection` tersebut agar status hari kembali dihitung dari pasangan event baru (catat di `AuditLog`).
     - Catat `AuditLog` (`attendance.forgot_full_day_recorded`) dan kirim `AttendanceCorrectedNotification`.

2. **Lengkapi `Clock Out`:**
   - **Input:** `clock_out_local` (tanggal + jam), `clock_out_timezone` (default dari event terakhir sesi), `clock_out_work_type` (default dari event terakhir sesi), `reason` (min 5).
   - **Validasi:** Sesi harus memiliki `Clock In` anchor dan belum memiliki `Clock Out`; `Clock Out (UTC)` tidak boleh di masa depan dan harus `> Clock In (UTC)` (serta `> Mulai Lembur (UTC)` jika sudah ada `OvertimeStart`).
   - **Efek DB:**
     - Buat `AttendanceCorrection` (`kind = 'forgot_clock_out'`, `status = Approved`, `session_anchor_id = $anchor->id`).
     - Buat `AttendanceRecord` `ClockOut` (`source = Correction`, `timezone_source = Correction`, `location_status = Unavailable`, `session_anchor_id = $anchor->id`, `attendance_date = $anchor->effectiveAttendanceDate()`).
     - Panggil `AttendanceCorrectionSideEffects::afterClockOutCreated()` yang diperbarui agar menautkan `OvertimeRequest` (jika ada) sekaligus mengisi auto-finalisasi (`final_start_at`, `final_end_at`, `finalization_source = Actual`, `finalized_at`, serta `state = NeedsReview` bila `Rejected` atau durasi `> 4 jam`, konsisten dengan `RecordAttendance` di Tahap 1).
     - *(Keputusan builder check)* Jika sebelumnya terdapat `DailyStatusCorrection` non-kehadiran (`Alpa`/`Sakit`/`Izin`/`Cuti`) pada tanggal anchor tersebut, hapus agar status hari dihitung ulang dari sesi yang kini lengkap (catat di `AuditLog`).
     - Catat `AuditLog` (`attendance.clock_out_completed`) dan kirim `AttendanceCorrectedNotification`.

3. **Edit Event yang Sudah Ada:**
   - **Input:** target `AttendanceRecord`, `recorded_at_local` (`Y-m-d\TH:i`), `timezone` (`WIB`/`WITA`/`WIT`), `work_type` (`Kantor`/`Onsite`), `reason` (min 5).
   - **Validasi:** Parsing `recorded_at_local` memakai `timezone` baru; tidak boleh di masa depan; urutan timeline UTC sesi (`Clock In < Mulai Lembur < Clock Out`) tetap valid; untuk `Clock In`, tidak bentrok tanggal lokal dengan sesi lain milik pegawai tsb (`TimestampCorrectionRules::assertNoClockInDateConflict`).
   - **Efek DB:**
     - Buat `AttendanceCorrection` (`kind = 'time_correction'`, `status = Approved`) menyimpan `requested_recorded_at` (UTC), `attendance_date` (tanggal lokal baru), `timezone` baru, `work_type` baru. Record asli `attendance_records` **tidak ditimpa**.
     - Tambahkan helper efektif pada `AttendanceRecord`:
       - `effectiveTimezone(): string` → `$this->approvedCorrection?->timezone ?? $this->timezone`
       - `effectiveWorkType(): WorkType` → `$this->approvedCorrection?->work_type ?? $this->work_type`
       - `effectiveRecordedAtLocal()` → `$this->effectiveRecordedAt()->copy()->setTimezone($this->effectiveTimezone())`
     - Panggil `AttendanceCorrectionSideEffects::afterTimestampCorrected()` untuk memindahkan `OvertimeRequest.session_date` (jika `ClockIn` berpindah tanggal) dan menghitung ulang `final_start_at`/`final_end_at` lembur aktual (jika `OvertimeStart` atau `ClockOut` diubah). Jika hasil edit membuat `OvertimeRequest` kembali valid atau melewati batas 4 jam, sinkronkan `state` (`Completed`/`NeedsReview`) secara konsisten.
     - *(Keputusan builder check)* `Edit Event` **tidak** menghapus `DailyStatusCorrection(Present)` (agar konfirmasi hadir admin tidak ter-reset saat sekadar memperbaiki typo zona waktu/jenis kerja), namun **menghapus** `DailyStatusCorrection` non-kehadiran jika ada agar status dihitung ulang dari event yang diperbaiki.
     - Catat `AuditLog` (`attendance.timestamp_corrected`) dan kirim `AttendanceCorrectedNotification`.

4. **Konfirmasi Hadir (Resolusi `Perlu ditinjau` / kembalikan ke `Hadir` tanpa ubah jam):**
   - **Syarat ketat (backend validation):**
     - Hanya diizinkan apabila pegawai pada tanggal tersebut **memiliki pasangan `Clock In` dan `Clock Out` yang valid** (1 `Clock In`, 1 `Clock Out`, `Clock Out (UTC) > Clock In (UTC)`). Ditolak HTTP 422 jika tidak punya pasangan event.
     - *(Keputusan builder check)* **Menolak HTTP 422** jika pada tanggal tersebut masih terdapat `OvertimeRequest` aktif (non-`Cancelled`) berstatus `approval_status = Pending` atau `state = NeedsReview`, dengan pesan jelas yang mengarahkan admin menyelesaikan lembur terlebih dahulu di halaman Detail Lembur (mencegah peringatan lembur tersembunyi sementara durasinya tetap masuk payroll).
     - **Diizinkan** untuk menyelesaikan konflik `LeaveRequest` `Approved` pada tanggal yang sama maupun anomali durasi/GPS, sekaligus menjadi jalur keluar apabila admin sempat salah mengubah baris berpasangan ke status non-kehadiran (`Alpa`/`Izin`/dll.).
   - **Efek DB:** Menyimpan/memperbarui `DailyStatusCorrection` dengan `status = DailyAttendanceStatus::Present` dan `reason` wajib, mencatat `AuditLog` (`attendance.daily_status_confirmed_present`), dan mengirim `AttendanceCorrectedNotification`.

5. **Ubah Status Non-Kehadiran:**
   - **Pilihan status:** Ubah `DailyAttendanceStatus::correctionOptions()` agar **hanya** mengembalikan `[Permission, Sick, Leave, Absent]` — **menghapus `Present`** dari opsi override status bebas.
   - **Default sistem tetap netral:** Hari tanpa catatan maupun hari dengan permohonan Izin/Sakit/Cuti yang masih `Pending` tetap berstatus **`Belum absen`** (`NoRecord`), bukan otomatis `Tidak hadir` (Alpa).
   - **Efek DB:** Menyimpan/memperbarui `DailyStatusCorrection` dengan `status` terpilih dan `reason` wajib, mencatat `AuditLog`, dan mengirim `AttendanceCorrectedNotification`.

---

### 5.5 Struktur Baru Laporan & Ekspor Excel (4 Sheet Ramping & Fokus Payroll)

- Perbarui `AttendanceReportRowBuilder`, `EmployeePayrollSummaryCollector`, dan `DailyAttendanceStatusService` agar seluruh pembacaan event memakai `$event->effectiveTimezone()` dan `$event->effectiveWorkType()`.
- Pada `AdminDailyAttendanceController::exportMonth`, tambahkan dukungan opsional `employee_id` (untuk Mode Bulanan per Pegawai) dan aktifkan dukungan `include_photos=true` pada profil `AdminDailyRecapDay` maupun `AdminDailyRecapPeriod` (hapus profil `AdminAttendance` dan hapus sheet terpisah `BuktiLapangan` / `BuktiFoto`).
- **Penamaan & Struktur Sheet Workbook `Rekap Kehadiran` (tanpa sheet bukti terpisah):**
  - **Mode Bulanan / Rentang (`AdminDailyRecapPeriod`):** 4 sheet tetap — **`Ringkasan`**, **`Detail`**, **`Lembur`**, **`Izin`**.
  - **Mode Harian (`AdminDailyRecapDay`):** 1 sheet — **`Detail`**.
- **Rancangan Kolom Tiap Sheet (dirampingkan, tanpa `ID Pegawai` internal DB):**
  1. **`Ringkasan`** *(11 kolom — murni payroll, tanpa `Hadir Kantor`/`Hadir Onsite`, tanpa kolom `(Desimal)`, tanpa `Status Kepegawaian`/`Tidak Lengkap`/`Tanpa Catatan`)*:
     `Nomor Pegawai`, `Nama Pegawai`, `Jabatan`, `Hari Hadir`, `Perlu Ditinjau`, `Izin`, `Sakit`, `Cuti`, `Alpa`, `Total Jam Kerja`, `Total Lembur`.
     - **Aturan format & pembulatan durasi (`Total Jam Kerja` & `Total Lembur`):** Format jam bulat tanpa menit (contoh: `168 jam`, `12 jam`, `0 jam`), dihitung dari **total akumulasi menit dalam periode** lalu dibulatkan dengan aturan: sisa menit **`< 30` dibulatkan ke bawah**, sisa menit **`>= 30` dibulatkan ke atas** (`intdiv($totalMinutes + 30, 60)`).
  2. **`Detail`** *(10 kolom tanpa foto · 12 kolom saat `Sertakan foto selfie` dicentang)*:
     `Nomor Pegawai`, `Nama Pegawai`, `Tanggal`, `Status`, `Masuk`, `Pulang`, `Durasi`, `Lembur`, `Alamat`, *(opsional saat foto aktif: `Foto Masuk`, `Foto Pulang`)*, `Catatan`.
     - `Masuk` & `Pulang` menampilkan jam efektif sesuai `effectiveTimezone()` masing-masing event beserta singkatan zona waktu & jenis kerjanya (contoh: `08:02 WIB · Kantor`, `18:15 WITA · Onsite`).
     - `Durasi` & `Lembur` tetap dihitung dari selisih timestamp UTC asli.
     - `Alamat` menggabungkan alamat Masuk & Pulang dalam 1 sel (2 baris: `Masuk: ...` dan `Pulang: ...`).
     - Saat `Sertakan foto selfie` dicentang, kolom `Foto Masuk` dan `Foto Pulang` ditambahkan langsung di sheet `Detail` untuk menanamkan thumbnail foto selfie secara bersih tanpa menimpa teks alamat (tetap menjaga batas aman `MAX_EMBEDDED_PHOTOS = 200` dan dukungan async `Export Center`).
     - `Catatan` merangkum info koreksi/alasan anomali jika ada.
  3. **`Lembur`** *(9 kolom — fokus verifikasi lembur payroll)*:
     `Nomor Pegawai`, `Nama Pegawai`, `Tanggal`, `Zona Waktu`, `Mulai Lembur`, `Selesai Lembur`, `Durasi Lembur`, `Status Persetujuan`, `Alasan`.
  4. **`Izin`** *(7 kolom — khusus permohonan Izin/Sakit/Cuti berstatus Disetujui)*:
     `Nomor Pegawai`, `Nama Pegawai`, `Jenis`, `Tanggal Mulai`, `Tanggal Selesai`, `Durasi`, `Alasan`.

---

## 6. Yang Diserahkan ke Builder (Left to the Builder)

- Pilihan apakah 5 aksi koreksi dikirim lewat endpoint controller POST di `AdminDailyAttendanceController` (konsisten dengan pola CSRF/redirect saat ini) atau Livewire action, selama validasi, otorisasi, `DB::transaction` + `lockForUpdate`, audit log, dan notifikasi identik serta modal mempertahankan isian/error saat validasi gagal.
- Penamaan komponen Blade/Livewire internal untuk modal koreksi 2-langkah dan modal preview selfie.
- Penataan responsif mobile (card list) untuk Mode Harian dan Mode Bulanan.
- Pembersihan `TimezoneSource::SessionAnchor` jika dipastikan tidak lagi memiliki pemanggil tersisa di kodebase/test.
