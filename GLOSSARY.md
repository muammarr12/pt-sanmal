# Glossary — SanMal

Daftar istilah domain dan konvensi penamaan yang digunakan di kodebase SanMal.
Tujuan: konsistensi terminologi antara kode, database, UI, dan dokumentasi.

## Role & User

| Istilah | English | Label UI (`UserRole`) | Keterangan |
|---|---|---|---|
| pegawai | employee | Pegawai | User dengan role `employee`; pegawai yang melakukan absensi, permohonan, lembur, dan koreksi absensi |
| admin | admin | Administrator | User dengan role `admin`; mengelola operasional, persetujuan, data master, dan memantau pegawai |
| superadmin | superadmin | Super Admin | User dengan role `superadmin`; mewarisi semua kewenangan admin + membuat akun pegawai/admin baru |
| user | user | — | Model `User` (autentikasi); pegawai maupun admin dapat memiliki relasi ke `Employee` |

## Absensi (Attendance)

| Istilah | English | Keterangan |
|---|---|---|
| absensi | attendance | Aktivitas masuk, mulai lembur, dan pulang pegawai |
| clock-in | clock_in | Absensi masuk (`AttendanceType::ClockIn` → `Masuk`) |
| mulai lembur | overtime_start | Konfirmasi foto mulai lembur (`AttendanceType::OvertimeStart` → `Mulai lembur`) |
| clock-out | clock_out | Absensi pulang (`AttendanceType::ClockOut` → `Pulang`) |
| sesi absensi | attendance session | Satu sesi kerja yang dibuka saat clock-in dan ditutup saat clock-out |
| sesi terbuka | open session | Sesi absensi yang belum di-clock-out (`AttendanceSessionQuery::openSession`) |
| rekap harian | daily attendance | Rekap status kehadiran harian seluruh pegawai aktif per tanggal |
| riwayat absensi | attendance history | Daftar riwayat absensi lengkap milik pegawai |
| koreksi absensi | attendance correction | Pengajuan koreksi oleh pegawai (4 jenis: `time_correction`, `forgot_clock_out`, `forgot_full_day`, `forgot_overtime_start`) yang diputuskan admin |
| koreksi langsung | direct correction | Koreksi jam event (`/admin/kehadiran/{record}/koreksi-waktu`) atau koreksi status harian (`/admin/rekap-harian/koreksi`) oleh admin |
| temuan absensi | attendance finding | Temuan anomali (mis. sesi terbuka melewati ambang peninjauan) yang dideteksi otomatis oleh `attendance:detect-findings` |
| bukti absensi | attendance evidence | Foto selfie (`jpg/jpeg/png/webp`, maks. 200 KB) + lokasi GPS (akurasi ≤ ±100 m) & snapshot alamat |
| backup Google Drive | drive backup | Cadangan foto selfie absensi ke Google Drive; salinan lokal dapat dihapus setelah status `Terverifikasi` |

## Lembur (Overtime)

| Istilah | English | Keterangan |
|---|---|---|
| lembur | overtime | Pengajuan lembur pegawai pada sesi kerja |
| jadwal lembur | overtime schedule | Jadwal mulai dan estimasi selesai lembur yang disetujui admin |
| status persetujuan lembur | overtime approval status | `pending` (Menunggu persetujuan), `approved` (Disetujui), `rejected` (Ditolak) |
| status operasional lembur | overtime state | `scheduled` (Terjadwal), `awaiting_photo` (Menunggu foto mulai lembur), `in_progress` (Lembur berjalan), `completed` (Selesai), `cancelled` (Dibatalkan), `needs_review` (Perlu ditinjau admin) |
| pengecualian foto | photo exception | Aksi admin mengizinkan clock-out tanpa foto mulai lembur (wajib alasan, memindahkan status ke `needs_review`) |
| finalisasi lembur | overtime finalization | Penetapan rentang final lembur oleh admin (`scheduled`, `actual`, atau `manual`) setelah sesi ditutup |

## Permohonan, Pengajuan & Ekspor

| Istilah | English | Keterangan |
|---|---|---|
| permohonan | leave request | Pengajuan `Izin`, `Sakit`, atau `Cuti` oleh pegawai (lampiran opsional JPG/PNG/PDF maks. 1 MB) |
| pengajuan (admin) | approval hub | Pusat persetujuan terpadu `/admin/pengajuan` dengan 4 tab: Permohonan, Lembur, Koreksi Absensi, dan Reset Password |
| pusat unduhan | export center | Halaman `/ekspor` untuk memantau dan mengunduh file XLSX yang diproses di latar belakang (retensi 7 hari) |
| setujui / tolak | approve / reject | Keputusan admin atas pengajuan pegawai (dengan catatan keputusan opsional) |
| password sementara | temporary password | Kata sandi awal akun pegawai baru (berlaku 24 jam, wajib diganti saat login pertama) |

## Tipe & Status (Enum Utama)

| Istilah | Enum | Nilai → Label UI |
|---|---|---|
| jenis kerja | `WorkType` | `office` → Kantor, `onsite` → Onsite (Proyek) |
| sumber selfie | `SelfieSource` | `camera` → Kamera, `upload` → Unggah manual |
| tipe absensi | `AttendanceType` | `clock_in` → Masuk, `overtime_start` → Mulai lembur, `clock_out` → Pulang |
| jenis koreksi | `AttendanceCorrectionKind` | `time_correction` → Koreksi waktu event, `forgot_clock_out` → Lupa absen pulang, `forgot_full_day` → Lupa absen satu hari, `forgot_overtime_start` → Lupa mulai lembur |
| status kehadiran harian | `DailyAttendanceStatus` | `present` → Hadir, `incomplete` → Absensi belum lengkap, `permission` → Izin, `sick` → Sakit, `leave` → Cuti, `absent` → Tidak hadir, `needs_review` → Perlu ditinjau, `no_record` → Belum absen |
| status temuan | `AttendanceFindingStatus` | `open` → Perlu ditinjau, `in_review` → Sedang ditinjau, `resolved` → Selesai, `dismissed` → Bukan masalah |
| jenis lokasi | `LocationType` | `office` → Kantor, `site` → Site (Klien) |
| jenis proyek | `ProjectType` | `service` → Kalibrasi, `training` → Pelatihan |
| status proyek | `ProjectStatus` | `pending` → Pending, `active` → Sedang Dikerjakan, `completed` → Selesai, `cancelled` → Dibatalkan |
| status kepegawaian | `EmploymentStatus` | `contract` → Kontrak (PKWT), `permanent` → Tetap (PKWTT), `probation` → Percobaan, `internship` → Magang, `daily_worker` → Harian Lepas |
| status ekspor | `ExportRequestStatus` | `queued` → Dalam antrean, `processing` → Sedang diproses, `ready` → Siap diunduh, `failed` → Gagal, `expired` → Kedaluwarsa |

Daftar lengkap seluruh 30 enum beserta nilai dan labelnya tersedia di [`docs/SERVICES.md`](docs/SERVICES.md).

## Zona Waktu

| Istilah | English | Keterangan |
|---|---|---|
| zona waktu server | server timezone | `config/app.php` → `UTC`; seluruh kolom timestamp database disimpan dalam UTC |
| zona waktu pelaporan | reporting timezone | `config('sanmal.reporting_timezone')` (`APP_REPORTING_TIMEZONE`), default `Asia/Makassar` (WITA) |
| zona waktu operasional | Indonesian timezones | Dibatasi oleh `AppTimezone` ke `Asia/Jakarta` (WIB), `Asia/Makassar` (WITA), dan `Asia/Jayapura` (WIT); GPS `Asia/Pontianak` dipetakan ke label `WIB` |
| tanggal absensi | attendance date | Mengikuti zona waktu kejadian saat clock-in (`AttendanceTimezoneResolver`), bukan zona waktu server |

## Arsitektur & Komponen

| Istilah | English | Keterangan |
|---|---|---|
| Action | Action | Class di `app/Actions/{Attendance,Employee,Fortify,Leave,Overtime}/`; satu aksi transaksional |
| Service | Service | Class di `app/Services/{Admin,Attendance,Employee,Integrations,Reporting}/`; logika domain yang dipakai ulang |
| Query object | Query object | Class di `app/Queries/Attendance/AttendanceSessionQuery` untuk membaca sesi & opsi absensi |
| Policy | Policy | Class di `app/Policies/` untuk otorisasi granular (`AttendanceCorrectionPolicy`, `AttendanceFindingPolicy`, `AttendanceRecordPolicy`, `EmployeePolicy`) |
| Livewire SFC | Livewire SFC | Single-File Component anonim di `resources/views/pages/**/⚡*.blade.php` diakses via namespace `pages::*` |
| Livewire class component | Livewire class component | Class di `app/Livewire/` dengan view Blade terpisah di `resources/views/livewire/` |
| x-ui.* | x-ui component | Komponen UI reusable Blade (`<x-ui.button>`, `<x-ui.card>`, `<x-ui.metric>`, dll.) |
| sanmal-* | sanmal token | Token warna/tipografi/bayangan kustom sistem desain SanMal (`DESIGN.md`) |

## Aturan Penamaan

- **File enum:** `app/Enums/*.php`, TitleCase (mis. `AttendanceType`, `AppTimezone`, `WorkType`)
- **File Action:** `app/Actions/{Attendance,Employee,Leave,Overtime}/`, TitleCase
- **File Service:** `app/Services/{Admin,Attendance,Employee,Integrations,Reporting}/`, TitleCase
- **Komponen Livewire class:** `app/Livewire/{Admin,Employee}/*.php`, TitleCase (`AttendancePage`, `AdminPengajuan`, `ProjectDirectory`, `LeaveRequestsList`)
- **View anonim SFC:** `resources/views/pages/**/⚡*.blade.php`, awalan `⚡`, nama Indonesia (`⚡profil`, `⚡lembur`, `⚡kehadiran`, `⚡rekap-harian`)
- **URI & route name:** Bahasa Indonesia, kebab-case (`notifikasi.*`, `ekspor.*`, `riwayat-absensi.*`, `koreksi-absensi.*`, `permohonan.*`, `lembur.*`, `admin.pengajuan.*`, `admin.pegawai.*`, `admin.rekap-harian*`, `admin.klien.*`, `admin.lokasi.*`, `admin.proyek.*`, `admin.audit-log.*`)
- **Copy UI:** Bahasa Indonesia; tampilan enum selalu menggunakan `->label()`
