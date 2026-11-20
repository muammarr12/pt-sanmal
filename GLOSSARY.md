# Glossary — SanMal

Daftar istilah domain dan konvensi penamaan yang digunakan di kodebase SanMal.
Tujuan: konsistensi terminologi antara kode, database, UI, dan dokumentasi.

## Role & User

| Istilah | English | Keterangan |
|---|---|---|
| pegawai | employee | User dengan role `employee`; pegawai yang melakukan absensi, cuti, lembur |
| admin | admin | User dengan role `admin`; mengelola data master dan memantau pegawai |
| superadmin | superadmin | User dengan role `superadmin`; mewarisi semua admin + buat akun pegawai baru |
| user | user | Model `User` generik (autentikasi); pegawai memiliki relasi ke `Employee` |

## Absensi (Attendance)

| Istilah | English | Keterangan |
|---|---|---|
| absensi | attendance | Aktivitas clock-in / clock-out pegawai |
| clock-in | clock_in | Absensi masuk (`AttendanceType::clock_in`) |
| clock-out | clock_out | Absensi pulang (`AttendanceType::clock_out`) |
| mulai lembur | overtime_start | Absensi mulai lembur (`AttendanceType::overtime_start`) |
| sesi absensi | attendance session | Satu sesi absensi yang dibuka saat clock-in dan ditutup saat clock-out |
| sesi terbuka | open session | Sesi absensi yang belum di-clock-out (`AttendanceSessionQuery::openSession`) |
| rekap harian | daily attendance | Rekap status kehadiran harian per pegawai |
| riwayat absensi | attendance history | Daftar riwayat absensi lengkap per pegawai |
| koreksi absensi | attendance correction | Pengajuan koreksi waktu absensi yang perlu disetujui admin |
| temuan absensi | attendance finding | Temuan yang perlu ditinjau (mis. sesi terbuka terlalu lama) |
| bukti absensi | attendance evidence | Selfie + lokasi (GPS) sebagai bukti absensi |

## Lembur (Overtime)

| Istilah | English | Keterangan |
|---|---|---|
| lembur | overtime | Pengajuan lembur pegawai |
| jadwal lembur | overtime schedule | Jadwal lembur yang telah diapprove |
| mulai lembur | overtime start | Konfirmasi foto saat mulai lembur |
| status lembur | overtime state | `scheduled`, `awaiting_photo`, `in_progress`, `completed`, `cancelled`, `needs_review` |

## Cuti / Permohonan (Leave Request)

| Istilah | English | Keterangan |
|---|---|---|
| permohonan | leave request | Pengajuan cuti/izin pegawai |
| setujui / tolak | approve / reject | Keputusan admin atas permohonan |

## Tipe & Status (Enum)

| Istilah | English | Nilai / Label |
|---|---|---|
| jenis kerja | work type | `office` → Kantor, `onsite` → Onsite (Proyek) |
| sumber selfie | selfie source | `camera` → Kamera, `upload` → Unggah manual |
| tipe absensi | attendance type | `clock_in` → Masuk, `overtime_start` → Mulai lembur, `clock_out` → Pulang |
| status kehadiran harian | daily attendance status | `present`, `incomplete`, `permission`, `sick`, `leave`, `absent`, `needs_review`, `no_record` |
| status persetujuan lembur | overtime approval status | `pending`, `approved`, `rejected` |
| status temuan | attendance finding status | `open`, `in_review`, `resolved`, `dismissed` |

## Zona Waktu

| Istilah | English | Keterangan |
|---|---|---|
| zona waktu pelaporan | reporting timezone | `config('sanmal.reporting_timezone')`, default `Asia/Makassar` (WITA) |
| zona waktu server | server timezone | `config/app.php` → `UTC`; semua timestamp DB disimpan UTC |
| tanggal absensi | attendance date | Tanggal absensi mengikuti zona waktu yang dipilih saat clock-in, bukan zona server |

## Arsitektur & Komponen

| Istilah | English | Keterangan |
|---|---|---|
| Action | Action | Class di `app/Actions/{Attendance,Overtime,Employee}/` dengan method aksi; satu aksi transaksional |
| Service | Service | Class di `app/Services/{Attendance,Employee,Reporting,Integrations}/`; logika domain yang dipakai ulang / injectable |
| Query object | Query object | Class di `app/Queries/` untuk membaca data tanpa mencampur operasi pencatatan |
| Livewire SFC | Livewire SFC | Single-File Component: view `⚡*.blade.php` dengan state & aksi di view yang sama |
| Livewire class component | Livewire class component | Class di `app/Livewire/` dengan state & aksi; view Blade-only di `resources/views/livewire/` |
| anonymous SFC | anonymous SFC | Komponen Livewire tanpa class PHP, diakses via `pages::*` namespace |
| x-ui.* | x-ui component | Komponen UI reusable Blade (`<x-ui.button>`, `<x-ui.card>`, dll.) |
| sanmal-* | sanmal token | Token warna/tailwind kustom SanMal design system |

## Route & URL

| Istilah | English | Keterangan |
|---|---|---|
| URI Indonesia | Indonesian URI | Semua URI aplikasi menggunakan bahasa Indonesia (kecuali route bawaan paket) |
| named route | named route | Nama route menggunakan bahasa Indonesia (mis. `absensi`, `kehadiran`, `lembur`) |

## Aturan Penamaan

- **File enum:** `app/Enums/*.php`, TitleCase (mis. `AttendanceType`, `WorkType`)
- **File Action:** `app/Actions/{Attendance,Overtime,Employee}/`, TitleCase (mis. `Attendance/RecordAttendance`, `Overtime/CreateOvertimeRequest`)
- **File Service:** `app/Services/{Attendance,Employee,Reporting,Integrations}/`, TitleCase (mis. `Attendance/DailyAttendanceStatusService`)
- **Komponen Livewire class:** `app/Livewire/Employee/*.php`, TitleCase (mis. `AttendancePage`)
- **View Blade-only class component:** `resources/views/livewire/employee/*.blade.php`, kebab-case (mis. `attendance-page.blade.php`)
- **View anonim SFC:** `resources/views/pages/**/⚡*.blade.php`, awalan `⚡`
- **URI:** Bahasa Indonesia, kebab-case (mis. `/absensi`, `/riwayat-absensi`, `/koreksi-absensi`)
- **Nama route:** Bahasa Indonesia, titik sebagai pemisah (mis. `absensi`, `attendance-history.index`)
- **Copy UI:** Bahasa Indonesia
- **Label enum:** Gunakan `->label()` untuk tampilan
