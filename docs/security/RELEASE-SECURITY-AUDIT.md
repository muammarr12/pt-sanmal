# Release Security Audit — SanMal

**Tanggal audit:** 2026-11-12
**Cabang:** `feature/ui-foundation-standardization` (HEAD saat audit: `3cdbcd1` + perbaikan CIDefense pada commit berikutnya)
**Ruang lingkup:** otorisasi lintas peran, akses berkas privat, konfigurasi sesi/rahasia produksi.
**Batasan:** audit ini dilakukan pada kode sumber danroute yang terdaftar; tidak ada pentest eksternal, tidak ada pemindaian kerentanan dependensi, dan tidak ada verifikasi pada server produksi.

---

## 1. Otorisasi lintas peran

### 1.1 Matriks akses (hasil pemeriksaan route + controller)

| Area | Pegawai | Admin | Superadmin | Bukti |
|---|---|---|---|---|
| `/dashboard`, `/dashboard-saya`, `/profil`, `/keamanan-akun`, `/notifikasi`, `/absensi`, `/riwayat-absensi`, `/permohonan`, `/lembur`, `/koreksi-absensi/buat` | ya | ya | ya | Grup route terautentikasi `routes/web.php:57` (`auth`, `auth.session`, `EnsureUserIsActive`, `EnsurePasswordIsChanged`) |
| `/admin/*` | ditolak (403) | ya | ya | `routes/web.php:90` — `EnsureUserHasRole::using(UserRole::Admin, UserRole::Superadmin)` pada prefix `admin` |
| `POST /admin/pegawai` + `GET /admin/pegawai/create` | ditolak | ditolak | ya | `routes/web.php:120` — grup `EnsureUserHasRole::using(UserRole::Superadmin)` |
| Bukti foto absensi milik sendiri (`/riwayat-absensi/{record}/foto`) | ya (pemilik saja) | — | — | `AttendanceSelfieController::showForEmployee()` menolak bila `record->employee_id !== $employee->id` (403) |
| Bukti foto absensi admin (`/kehadiran/.../foto`, unduh) | ditolak | ya | ya | Route berada di dalam grup peran admin; `AttendanceSelfieController::show()` tidak menerima request publik |
| Rotasi password sementara, reset password approve/reject | ditolak | ya (sesuai cakupan) | ya | `routes/web.php:120-131` + pemeriksaan di action (`IssueEmployeeActivation`, `ApprovePasswordReset`) |

### 1.2 Temuan

| # | Temuan | Dampak | Status | Tindak lanjut |
|---|---|---|---|---|
| S-01 | `EnsureUserHasRole` melakukan `abort_unless(in_array($user->role->value, $roles, true), 403)` — berbasis peran, bukan per-pegawai | Superadmin dapat melakukan seluruh aksi admin | **Diterima (disain)** | Peran Superadmin memang dirancang sebagai operator penuh; tidak diubah dalam audit ini |
| S-02 | Otorisasi tidak memakai Laravel Policy secara luas — hanya `app/Policies/AttendanceFindingPolicy.php` yang ada; sisanya memakai middleware peran + pemeriksaan di dalam controller | Perilaku otorisasi tersebar, mudah terlewat saat menambah route baru | **Ditemukan, tidak diubah** | Rekomendasi (technical debt terpisah): konsolidasikan ke Policy/ Gate pada iterasi berikutnya; **tidak** mengubah policy dalam task audit ini |
| S-03 | Middleware `EnsureUserIsActive` + `EnsurePasswordIsChanged` sudah menutup akun nonaktif dan akun dengan password sementara | Tidak ada celah | Aman | — |

Tidak ditemukan celah otorisasi yang dapat dieksploitasi pada matriks di atas. PenEMUan S-02 adalah utang teknis, bukan kerentanan.

---

## 2. Akses berkas privat

| Aspek | Temuan | Status |
|---|---|---|
| Disk bukti absensi | `AttendanceSelfie::DISK = 'local'` → root `storage/app/private` (bukan `storage/app/public`) | Aman |
| Path bukti tidak dapat diakses langsung | `/storage/...` hanya menunjuk disk `public`; berkas privat tidak tersemap di sana | Aman |
| Alur unduh/streaming bukti | Hanya melalui `AttendanceSelfieController` (pemilik/admin) atau route Drive backup yang dilindungi peran | Aman |
| Unggah lampiran dan foto absensi | Disimpan ke disk privat; nama berkas dibuat server | Aman |
| Link symlink storage | `php artisan storage:link` hanya mengekspos disk `public`; Foto profil memakai disk `public` secara sengaja (avatar yang ditampilkan ke pengguna terotorisasi) | Perlu dicatat |

**Catatan:** foto profil disimpan pada disk `public` agar dapat ditampilkan lintas halaman; file berisi wajah pegawai dan tidak bersifat rahasia seperti bukti absensi, namun tetap berada di path yang dapat ditebak. Tindak lanjut: pertimbangkan penyajian foto profil lewat route terotorisasi bila kebijakan privasi perusahaan menuntutnya — **di luar scope audit ini**.

---

## 3. Sesi, cookie, dan rahasia

| Aspek | Temuan | Status |
|---|---|---|
| `APP_DEBUG` | `config/app.php:42` → `(bool) env('APP_DEBUG', false)`; default **false**. `.env.example` memakai `true` hanya untuk pengembangan lokal | Aman |
| Cookie sesi | `config/session.php` → `secure` dari `SESSION_SECURE_COOKIE`, `http_only` default **true**, `same_site` default **lax** | Aman bila produksi menyetel `SESSION_SECURE_COOKIE=true` |
| `.env` | Tidak ada di repository (`git ls-files` hanya memuat `.env.example`); `.gitignore` memuat `.env`, `.env.backup`, `.env.production` | Aman |
| Rahasia di dalam repo | Tidak ditemukan `APP_KEY`/token produksi yang tersimpan di kode; kredensial uji hanya pada `database/seeders/DevDataSeeder.php` (`admin@sanmal.test` / `password`) — kredensial dev, bukan produksi | Perlu dicatat |
| Hash kata sandi | bcrypt/argon via `Hash`; `must_change_password` memaksa penggantian pada login pertama | Aman |

**Temuan (deploy):**

| # | Temuan | Dampak | Status | Tindak lanjut |
|---|---|---|---|---|
| S-04 | `.env.example` menyertakan `APP_DEBUG=true` dan `APP_URL=http://localhost` | Salah konfigurasi bila disalin apa adanya ke produksi dapat membocorkan stack trace | **Perhatian** | Wajib diubah saat provisioning: `APP_DEBUG=false`, `APP_URL=https://…`, `SESSION_SECURE_COOKIE=true`, `LOG_LEVEL=info` |
| S-05 | Akun dev (`admin@sanmal.test`, `pegawai1@sanmal.test`, `pegawai2@sanmal.test`) dan akun demo `@example.com` ter-seed pada lingkungan local/testing | Jika ter-seed di produksi, ada jalur masuk yang diketahui publik | **Perhatian** | `DevDataSeeder` hanya berjalan pada environment `local`/`testing` ✓ — pastikan `APP_ENV=production` saat seeding produksi dan jangan pernah menjalankan `db:seed` di sana |

---

## 4. Ringkasan

- **Celah otorisasi yang dapat dieksploitasi:** tidak ditemukan.
- **Akses berkas privat:** bukti absensi berada di disk privat dan hanya dapat diakses lewat route terotorisasi ✓.
- **Konfigurasi produksi:** `APP_DEBUG=false` (default aplikasi), `.env` tidak ada di repo ✓; dua butir perhatiandeploy (S-04, S-05) dan satu utang teknis (S-02) dicatat di atas.
- Audit ini **tidak** mengubah policy, middleware, atau kode aplikasi apa pun — seluruh temuan dilaporkan untuk keputusan owner.

Rekomendasi tindak lanjut (urutan prioritas):
1. Saat provisioning produksi: set `APP_DEBUG=false`, `APP_URL` HTTPS, `SESSION_SECURE_COOKIE=true`, `APP_ENV=production` (S-04).
2. Pastikan seeding produksi tidak pernah menjalankan `DevDataSeeder`/`EmployeeDemoSeeder` (S-05).
3. Konsolidasikan otorisasi ke Policy/Gate pada iterasi berikutnya agar mudah diaudit (S-02).
4. Evaluasi penyajian foto profil lewat route terotorisasi bila diperlukan (catatan privasi).
