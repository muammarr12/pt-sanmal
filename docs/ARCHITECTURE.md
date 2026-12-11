# Arsitektur & Konvensi

Panduan orientasi teknis untuk pengembang yang bekerja pada portal internal **SanMal** (diverifikasi pada 10 Desember 2026). Untuk daftar endpoint lihat [`ROUTES.md`](ROUTES.md); untuk inventaris controller, komponen Livewire, service, action, dan enum lihat [`CONTROLLERS.md`](CONTROLLERS.md) dan [`SERVICES.md`](SERVICES.md).

## Stack Teknologi

- **Backend:** **Laravel 13** (PHP `^8.3`, dikembangkan di PHP 8.5), **Livewire 4** (Anonymous Single-File Components `⚡` + komponen berclass), **Livewire Blaze 1.0**, **Flux UI 2**, **Tailwind CSS 4**.
- **Autentikasi:** **Laravel Fortify** hanya untuk login/logout, verifikasi email, dan `password.confirm`. Alur aktivasi akun, ganti password awal, dan reset password berbasis persetujuan admin dibangun secara kustom.
- **Pelaporan & Ekspor:** **Maatwebsite Excel 4.0** (ekspor XLSX sinkron & antrean latar belakang).
- **Zona Waktu & Geolocation:** Pemilihan zona waktu operasional manual (`AppTimezone`: `WIB`/`WITA`/`WIT`) pada setiap aksi absensi, serta integrasi opsional Geoapify / Nominatim untuk reverse geocoding alamat.
- **Real-time:** **Laravel Reverb** + Laravel Echo (opsional; pada produksi cPanel dinonaktifkan via `BROADCAST_CONNECTION=null` dan halaman rekap menggunakan polling aman).
- **Database:** **MariaDB/MySQL** (`DB_*` di `.env`), dengan queue, session, dan cache bawaan berbasis driver `database`.
- **Frontend Bundler:** **Vite+ (`vite-plus`)** — `npm run build` menjalankan `vp build` ke `public/build`, `npm run dev` menjalankan `vp dev`.

## Struktur Direktori Penting

| Jalur | Isi |
|---|---|
| `routes/web.php`, `routes/settings.php`, `routes/console.php` | Seluruh route aplikasi, redirect settings, dan jadwal console command |
| `app/Http/Controllers` | Controller HTTP tipis (termasuk subfolder `Admin/Pengajuan/` untuk persetujuan) |
| `app/Livewire` | Komponen Livewire berclass (`Admin/AdminPengajuan`, `Employee/AttendancePage`, `Employee/LeaveRequestsList`, `Actions/Logout`) & Form objects (`Admin/Forms/PengajuanFilterForm`) |
| `app/Actions/{Attendance,Employee,Fortify,Leave,Overtime}` | Aksi bisnis transaksional per domain (`Employee/Administration` khusus administrasi pegawai) |
| `app/Services/{Admin,Attendance,Employee,Integrations,Reporting}` | Logika domain, pelaporan, dan integrasi pihak ketiga (Google Drive, Geoapify/Nominatim) |
| `app/Queries/Attendance` | Query pembacaan sesi absensi (`AttendanceSessionQuery`) |
| `app/Policies` | Policy otorisasi (`AttendanceRecordPolicy`, `EmployeePolicy`) |
| `app/Enums` | 21 string-backed enum (termasuk `AppTimezone`, `DailyAttendanceStatus`, `EmployeePosition`, `OvertimeState`) |
| `app/Exports`, `app/Jobs`, `app/Events`, `app/Notifications` | Builder workbook XLSX, `GenerateExportJob`, event broadcast, dan notifikasi email/database |
| `app/Models`, `app/Data`, `app/Filters`, `app/Presentation`, `app/Support` | Model Eloquent, DTO, filter query, presentasi badge status, serta helper aturan bisnis, pemformatan tanggal (`DisplayDateTime`, `IndonesianDate`), dan pelaporan |
| `resources/views/pages/**` | Halaman Blade & Livewire Anonymous SFC (`⚡*.blade.php`) |
| `resources/views/livewire/**` | View Blade-only untuk komponen Livewire berclass |
| `resources/views/components/ui/**` | Komponen UI reusable (`x-ui.*`: button, card, metric, badge, modal, filter-panel, mobile-nav, dll.) |
| `resources/views/components/admin/**` | Komponen khusus area administrasi (termasuk panel detail & modal koreksi absensi) |
| `scripts/build-release.sh` | Script build arsip ZIP deterministik siap deploy ke cPanel |
| `tests/Feature`, `tests/Unit`, `e2e/` | Test Pest (backend/feature/unit) dan Playwright (E2E/UI baseline) |

## Siklus Request

### Halaman HTTP biasa

```text
routes/web.php → Controller → Action / Service / Policy → view pages::* → layout app
```

### Halaman Livewire

Terdapat dua pola resmi (pilih satu per halaman, jangan dicampur):

1. **Anonymous SFC (view `⚡`)** — state & aksi berada di satu file view:
   ```text
   Route::livewire('profil', 'pages::employee.profil')
     → resources/views/pages/employee/⚡profil.blade.php
   ```
   Dipakai untuk: `/profil`, `/lembur`, `/keamanan-akun`, `/admin/rekap-harian`.
2. **Komponen Berclass** — state & logika di class PHP (`app/Livewire/...`), view Blade-only terpisah di `resources/views/livewire/...`:
   ```text
   Route::livewire('absensi', \App\Livewire\Employee\AttendancePage::class)
     → resources/views/livewire/employee/attendance-page.blade.php
   Route::livewire('pengajuan', \App\Livewire\Admin\AdminPengajuan::class)
     → resources/views/livewire/admin/pengajuan/index.blade.php
   ```
   Juga dipakai untuk widget/tabel tersemat: `App\Livewire\Employee\LeaveRequestsList`.

## Alur Autentikasi, Aktivasi & Keamanan

1. **Login (`POST /login`)** — Fortify; middleware `guest`, throttle `login`.
2. **Proteksi Session & Persistent Livewire Middleware** — grup utama memakai `auth`, `auth.session`, `EnsureUserIsActive`, dan `EnsurePasswordIsChanged` (juga didaftarkan sebagai persistent middleware Livewire agar request AJAX Livewire tetap tervalidasi).
3. **Akun Nonaktif** — `EnsureUserIsActive` otomatis logout, menginvalidasi session, dan mengarahkan ke `/login` bila `is_active = false`.
4. **Wajib Ganti Password Awal** — `EnsurePasswordIsChanged` mengalihkan user ke `/ganti-password-awal` bila `must_change_password = true`.
5. **Aktivasi Akun Pegawai & Password Sementara (TTL 24 Jam)** — Superadmin membuat akun via `CreateEmployee` → `IssueEmployeeActivation` mengirim tautan `/aktivasi-akun/{token}` dan menyimpan password sementara terenkripsi (berlaku 24 jam). Admin/Superadmin dapat melihat (selama belum kedaluwarsa), merotasi password sementara, atau mengirim ulang tautan aktivasi.
6. **Lupa Password Berbasis Persetujuan Admin** — pengguna mengajukan di `/ajukan-reset-password` → admin menyetujui di `/admin/pengajuan?tab=reset-password` → token dikirim via email → pengguna menyetel password baru di `/reset-password-disetujui/{token}`.
7. **Keamanan Akun (`/keamanan-akun`)** — dilindungi `password.confirm` untuk ganti email, verifikasi email, dan ganti password (mencabut session perangkat lain).
8. **Penyimpanan Privat & Proxy HTTPS Produksi** — foto profil, foto selfie, lampiran permohonan, serta dokumen KTP/NPWP disimpan di disk privat `local` dan diakses melalui controller berotorisasi. `trustProxies` & `trustHosts` dikonfigurasi melalui `bootstrap/app.php` dan variabel `.env`.

## Ekspor Laporan & Riwayat Export

- Ekspor ringan (≤ 1000 baris pada `AsyncExportDispatcher::SYNC_ROW_THRESHOLD`) diunduh langsung secara sinkron dengan batas keras 10.000 baris (`SYNC_MAX_ROWS`), dengan penamaan file standar `rekap-{halaman}-{bulan}-{tanggal-unduh}.xlsx` (`ReportFileName`) dan rentang tanggal eksplisit maksimal 366 hari.
- Ekspor besar (> 1000 baris, atau menyertakan foto selfie, atau diminta asinkron) diantrekan ke `GenerateExportJob` melalui `AsyncExportDispatcher::dispatch()`, lalu pengguna diarahkan ke **Riwayat Export (`/ekspor`)**. Ekspor yang menyertakan foto selalu diproses di latar belakang.
- File hasil ekspor disimpan di storage privat selama **7 hari** (`ExportRequest::RETENTION_DAYS`), memicu `ExportReadyNotification` saat selesai, dan dibersihkan otomatis setiap hari pukul 02:00 oleh command `exports:prune`.

## Konvensi UI & Tema

- Gunakan komponen `<x-ui.*>` dan token desain `sanmal-*` ([`DESIGN.md`](../DESIGN.md)).
- **Tema Terang & Gelap (Anti-FOUC):** preferensi tema disinkronkan antara cookie server-side dan `window.sanmalTheme` agar tidak terjadi kedipan tema saat muat ulang halaman.
- **Dialek Tata Letak:** area pegawai menggunakan mobile dock di bagian bawah (`x-ui.mobile-nav`), sedangkan area admin memakai tata letak operasional lebih rapat dengan sidebar desktop.
- **Paginator:** default compact (`resources/views/vendor/pagination/tailwind.blade.php`) untuk HTTP dan `WithPagination` untuk Livewire.
- **Aksesibilitas:** target sentuh minimal 44 px (`min-h-11`), fokus keyboard terlihat, dan seluruh copy UI dalam Bahasa Indonesia dengan label enum via `->label()` serta pemformatan tanggal melalui `DisplayDateTime` / `IndonesianDate`.

## Validasi & Otorisasi

- Tidak menggunakan `FormRequest`; validasi dilakukan inline dengan `validator()` atau `$request->validate()`.
- Otorisasi berbasis role lewat middleware `EnsureUserHasRole` serta otorisasi granular lewat Policy (`AttendanceRecordPolicy`, `EmployeePolicy`) dan aturan domain (mis. admin tidak dapat menyetujui, memfinalisasi, atau mengoreksi absensi/pengajuan miliknya sendiri).

## Zona Waktu

- Database selalu menyimpan timestamp dalam **UTC** (`config/app.php`).
- Zona waktu pelaporan berasal dari `config('sanmal.reporting_timezone')` (env `APP_REPORTING_TIMEZONE`, default `Asia/Makassar` / WITA).
- Zona waktu operasional dibatasi oleh enum `AppTimezone` hanya ke zona waktu Indonesia: **WIB (`Asia/Jakarta`)**, **WITA (`Asia/Makassar`)**, dan **WIT (`Asia/Jayapura`)**.
- Detail lengkap lihat [`SERVICES.md#aturan-zona-waktu-penting`](SERVICES.md#aturan-zona-waktu-penting).

## Testing & Kualitas Kode

- **Unit & Feature Tests:** **Pest 5** (`tests/Feature`, `tests/Unit`) dengan `RefreshDatabase` dan `LeaveTypeSeeder` bila diperlukan. Jalankan: `./vendor/bin/pest --compact` atau `composer test`.
- **Static Analysis & Linting:** Larastan/PHPStan (`composer types:check`) dan Laravel Pint (`composer lint` / `vendor/bin/pint --dirty --format agent`).
- **Frontend & E2E Tests:** `npm run test:js` dan Playwright UI baseline (`npm run ui:baseline`).
- `Tests\TestCase::tearDown()` mereset view paginator ke Tailwind setelah tiap test untuk mencegah kebocoran state antar-test Livewire.

## Build, Seeder & Release Produksi (cPanel)

- **Lingkungan Node/npm:** `package.json` menetapkan `devEngines` Node `26.13.1` dan npm `12.2.2`, dengan bundler `vite-plus` (`npm run build` → `vp build`).
- **Seeder Produksi:** `DatabaseSeeder` menjalankan `LeaveTypeSeeder` (mengisi jenis permohonan default: `Izin`, `Sakit`, `Cuti`). Untuk data demo lokal tersedia `DemoDataSeeder`.
- **Paket Rilis cPanel:**
  ```bash
  bash scripts/build-release.sh dist/sanmal-release.zip
  ```
  Membutuhkan working tree Git bersih, `php`, `composer`, `node_modules`, dan `zip`. Menghasilkan arsip ZIP siap ekstrak (berisi `vendor/` produksi, `public/build/`, symlink `public/storage`, dan template `.env` produksi) beserta berkas `.sha256` dan `.commit`.
- **Cron Produksi (wajib di cPanel):**
  ```cron
  * * * * * /usr/local/bin/php /home/<user>/apps/sanmal/artisan schedule:run >> /dev/null 2>&1
  ```
  Scheduler ini otomatis menjalankan `overtime:refresh-states` (tiap menit), `exports:prune` (harian pukul 02:00), dan `queue:work --stop-when-empty --tries=3 --max-time=50` (tiap menit saat `QUEUE_CONNECTION != sync`).
  **Wajib di shared hosting:** tanpa cron ini, ekspor yang diantrekan (mis. lebih dari 1000 baris atau yang menyertakan foto selfie) tidak akan pernah diproses — ekspor akan menggantung berstatus `queued`/`processing` di Riwayat Export (`/ekspor`).
