# Arsitektur & Konvensi

Panduan orientasi untuk agent yang bekerja di SanMal. Untuk daftar endpoint lihat
[`ROUTES.md`](ROUTES.md); untuk controller/fungsi lihat
[`CONTROLLERS.md`](CONTROLLERS.md) dan [`SERVICES.md`](SERVICES.md).

## Stack

- **Laravel 13** (PHP 8.5), **Livewire 4** (Single-File Components + komponen berclass), **Flux UI**, **Tailwind CSS 4**.
- **Fortify v1.41.0** hanya untuk login/logout, verifikasi email, dan `password.confirm`.
- **MariaDB/MySQL** lokal; koneksi `.env` (`DB_*`).
- Frontend dibundel Vite (`npm run build` → `public/build`).

## Struktur yang penting

| Jalur | Isi |
|---|---|
| `routes/web.php`, `routes/settings.php`, `routes/console.php` | Semua route aplikasi + jadwal command |
| `app/Http/Controllers` | Controller HTTP (tipis, delegasi ke Action/Service) |
| `app/Livewire` | Komponen Livewire berclass |
| `app/Actions/Attendance`, `Overtime`, `Employee` | Aksi bisnis per domain; `Fortify` tetap untuk integrasi autentikasi |
| `app/Services/Attendance`, `Employee`, `Reporting`, `Integrations` | Logika domain dan integrasi yang dipakai ulang |
| `app/Queries/Attendance` | Query pembacaan sesi absensi, terpisah dari aksi pencatatan |
| `app/Enums` | Semua state tetap |
| `app/Models` | Eloquent |
| `app/Support/Attendance`, `app/Support/Reporting`, `app/Data`, `app/Filters` | Objek bantu dan filter terkelompok sesuai domain |
| `resources/views/pages/**` | View halaman Blade (anonim SFC Livewire `⚡*.blade.php`) |
| `resources/views/livewire/**` | View Blade-only untuk komponen Livewire berclass (`app/Livewire/...`) |
| `resources/views/components/ui/**` | Komponen UI reusable (`x-ui.*`) |
| `resources/views/components/admin/**` | Komponen khusus admin |
| `resources/views/vendor/pagination/tailwind.blade.php` | View paginator HTTP (default compact) |
| `tests/Feature` | Test Pest (folder `Deployment`, `Settings`, dll.) |

## Siklus request

**Halaman HTTP biasa**

```
routes/web.php → Controller → Action/Service → view pages::* → layout app
```

**Halaman Livewire**

Two pattern tersedia:

**Anonymous SFC (view `⚡`)** — state & aksi hidup di view yang sama:
```
Route::livewire('profil', 'pages::employee.employee-profile')
  → view resources/views/pages/employee/⚡employee-profile.blade.php
```

**Komponen berclass** — logika di PHP class, view Blade-only terpisah:
```
Route::livewire('absensi', \App\Livewire\Employee\AttendancePage::class)
  → view resources/views/livewire/employee/attendance-page.blade.php
  → state & aksi di app/Livewire/Employee/AttendancePage.php
```

Pilih satu pattern per halaman, jangan campur. Komponen berclass disarankan
untuk halaman dengan logika state yang kompleks (contoh: absensi dengan
kalender, overtime, selfie). Komponen berclass juga boleh dipakai untuk widget
yang dipakai ulang (contoh: `App\Livewire\Employee\LeaveRequestsList`).

## Alur autentikasi & aktivasi

1. **Login** (`POST /login`) — Fortify; middleware `guest`, throttle `login`.
2. **Session guard** — `auth` + `auth.session` menolak session bila password berubah.
3. **Aktif?** — `EnsureUserIsActive` logout jika `is_active=false`.
4. **Password awal?** — `EnsurePasswordIsChanged` redirect ke `/ganti-password-awal`
   bila `must_change_password=true`.
5. **Aktivasi akun pegawai** — Superadmin membuat pegawai → `IssueEmployeeActivation`
   mengirim email → pegawai buka `/aktivasi-akun/{token}` → `CompleteEmployeeActivation`.
6. **Lupa password** — pegawai ajukan (`/ajukan-reset-password`) → admin setujui
   (`/admin/permintaan-reset-password/.../setujui`) → token dikirim → pegawai reset
   (`/reset-password-disetujui/{token}`).
7. **Keamanan akun** — `/keamanan-akun` di balik `password.confirm`.

## Konvensi UI

- Pakai komponen yang sudah ada: `<x-ui.*>` (button, badge, card, input, select,
  modal, filter-panel, page-header, dsb.) sebelum membuat komponen baru.
- `x-ui.filter-panel` punya dua `presentation`: `modal` (default) dan
  `responsive` (desktop menempel, mobile jadi dialog).
- **Paginator default compact** (`$compact ?? true` di
  `resources/views/vendor/pagination/tailwind.blade.php`). Halaman HTTP memakai
  `{{ $paginator->links() }}`; halaman Livewire memakai `WithPagination`
  (view `livewire::tailwind`, berisi `wire:click`).
- Warna/tipografi memakai token `sanmal-*` (mis. `bg-sanmal-surface-card`,
  `text-sanmal-text-primary`) + varibel CSS; dukungan dark mode via `dark:`.
- Target sentuh minimal 44px (`min-h-11 min-w-11`), fokus keyboard terlihat
  (`focus-visible:ring-[var(--sanmal-focus)]`).
- Copy UI berbahasa Indonesia; label enum memakai `->label()`.

## Validasi & otorisasi

- Tidak ada `FormRequest`; validasi inline `validator()` / `$request->validate()`.
- Otorisasi: `EnsureUserHasRole` di route untuk role; pemeriksaan kasus per kasus
  (mis. pegawai hanya boleh mengakses data dirinya) di controller/action.
- Jangan mematikan middleware grup; tambahkan pengecualian hanya jika diperlukan.

## Zona waktu

- DB: **UTC** (`config/app.php`).
- Pelaporan: `config('sanmal.reporting_timezone')` (default `Asia/Makassar`).
- Tanggal absensi mengikuti zona kejadian (lihat `AttendanceTimezoneResolver`).
- Detail dan jebakan: [`SERVICES.md#aturan-zona-waktu`](SERVICES.md).

## Testing

- **Pest** (`tests/Feature`, `tests/Pest.php`). Semua test memakai `RefreshDatabase`.
- Buat test dengan `php artisan make:test --pest {Name}`; nama tanpa prefiks folder.
- Test basi harus disegarkan ke markup sekarang, bukan menghapus pengecekan.
- `Tests\TestCase::tearDown()` me-reset view paginator ke Tailwind setelah tiap
  test — jangan dihapus, ini mencegah kebocoran view Livewire antar-test.
- Perintah: `./vendor/bin/pest --compact` (semua) atau sebutkan path file / `--filter=nama`.

## Menambahkan fitur (checklist)

1. Route di `routes/web.php` (nama Indonesia, middleware grup yang sesuai).
2. Controller tipis **atau** halaman Livewire (anonim SFC `⚡` **atau** komponen berclass di `app/Livewire/`) (jika interaktif).
3. Logika bisnis di `app/Actions/{Attendance,Overtime,Employee}` (satu aksi), `app/Services/{Attendance,Employee,Reporting,Integrations}` (dipakai ulang), atau `app/Queries` untuk query pembacaan.
4. State tetap di `app/Enums` + `label()`.
5. View memakai `x-ui.*` dan token `sanmal-*`; copy Indonesia.
6. Test Pest yang membuktikan perilaku (bukan sekadar class ada).
7. Jalankan `./vendor/bin/pest --compact` (file terkait) dan `npm run build` bila
   ada perubahan frontend.

## Build & release

- Build aset: `npm run build`. Repo menuntut **npm 11.21.2** (`devEngines`):
  ```bash
  npm install npm@11.21.2 --prefix /tmp/npm11
  node /tmp/npm11/node_modules/npm/bin/npm-cli.js run build
  ```
- Paket rilis: `bash scripts/build-release.sh <output.zip>` (butuh working tree
  bersih, `php`, `composer`, `npm`, dan `zip`). Menghasilkan ZIP + `.sha256` +
  `.commit`.
