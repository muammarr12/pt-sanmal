# Runbook Deployment cPanel — SanMal (DomaiNesia Nimbus One)

**Status:** disusun 2026-11-12 · **Sumber:** `docs/superpowers/plans/2026-11-11-nimbus-one-cpanel-deployment.md` (Task 4) dan matriks kesiapan `docs/deployment/NIMBUS-ONE-READINESS.md`.

> **Prasyarat rilis:** langkah mana pun di bawah hanya boleh dijalankan setelah baris P-01…P-10 pada matriks kesiapan berstatus `verified`, PR #41 sudah di-merge owner ke `feature/ui-redesign` lalu ke `main`, dan CI hijau pada `main`. Bila salah satu belum terpenuhi, deployment **tidak** dilanjutkan.

---

## 1. Pemeriksaan sebelum unggah (milik owner)

- [ ] Commit rilis yang akan dipakai tercatat (contoh `release-504b40ae.zip` + berkas `.commit` dan `.sha256`).
- [ ] Checksum ZIP diverifikasi: `sha256sum -c sanmal-cpanel-release.zip.sha256`.
- [ ] Backup database dibuat (ekspor `.sql` dari phpMyAdmin/cPanel) dan **teruji** bisa dipulihkan.
- [ ] Kapasitas disk dan inode cukup: Basis data saat ini ± X MB, arsip rilis ± 64 MB, hasil ekstraksi ± 200 MB → siapkan ruang ≥ 3× ukuran Basis data + 500 MB.
- [ ] Versi PHP di selector cPanel ≥ 8.3 dan ekstensi aktif: `ctype, date, dom, fileinfo, filter, gd, hash, iconv, json, libxml, mbstring, openssl, pcre, phar, reflection, session, simplexml, tokenizer, xml, xmlreader, xmlwriter, zip, zlib`.
- [ ] Nilai `.env` produksi sudah disiapkan owner (lihat §3).
- [ ] Jendela pemeliharaan (±10 menit untuk ekstraksi + migrasi + verifikasi) disepakati dengan pengguna.

## 2. Unggah dan ekstraksi

Struktur target (nama folder aplikasi dapat disesuaikan, **harus konsisten** dengan adapter):

```
/home/<akun>/sanmal/          ← aplikasi Laravel (hasil ekstraksi)
/home/<akun>/public_html/     ← document root domain
```

**A. Unggah arsip**
1. cPanel → **File Manager** → navigasi ke `/home/<akun>/`.
2. **Upload** → pilih `sanmal-cpanel-release.zip`.
3. **Ekstrak** arsip tersebut (File Manager atau Terminal `unzip`).

**B. Susun document root**
1. cPanel → **Domains** → pilih domain → **Document Root** → arahkan ke `/home/<akun>/public_html`.
2. Pastikan isi `public_html/` hanya `index.php` dan `.htaccess` (keduanya sudah ada di dalam arsip).

**C. Jika document root tidak bisa diubah (fallback)**
- Domain diarahkan ke `/home/<akun>/public_html`; adapter `public_html/index.php` meneruskan ke `../sanmal/public/index.php`.
- Isi `public_html/.htaccess` sudah menyertakan aturan rewrite berkas statis ke `../sanmal/public/`.

**D. Permissions**
- `sanmal/storage` dan `sanmal/bootstrap/cache`: **writable** oleh akun cPanel (0755 rekursif, atau 0775 bila perlu).
- Berkas lain: 0644, folder 0755.
- **Jangan pernah** menyalin isi `sanmal/` ke dalam `public_html/`.

**E. Simpan rilis sebelumnya**
- Ekstrak rilis sebelumnya ke `sanmal-prev/` (bukan `sanmal/`) agar rollback tersedia tanpa mengunduh ulang.

## 3. Lingkungan dan path writable

Buat `.env` secara manual melalui **cPanel → File Manager → Edit** (atau Terminal) di `/home/<akun>/sanmal/.env`. File ini **tidak pernah** di-commit dan tidak boleh ikut dalam arsip rilis.

```dotenv
APP_NAME=SanMal
APP_ENV=production
APP_KEY=base64:<dari `php artisan key:generate --show`>
APP_URL=https://<domain-produksi>
APP_DEBUG=false
APP_LOCALE=id
APP_TIMEZONE=Asia/Makassar

DB_CONNECTION=mariadb
DB_HOST=<localhost|host-db>
DB_PORT=3306
DB_DATABASE=<nama-db>
DB_USERNAME=<user-db>
DB_PASSWORD=<sandi-db>

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
SESSION_SAME_SITE=lax
CACHE_STORE=database
QUEUE_CONNECTION=database
FILESYSTEM_DISK=local

MAIL_MAILER=smtp
MAIL_HOST=<smtp-host>
MAIL_PORT=587
MAIL_USERNAME=<user-smtp>
MAIL_PASSWORD=<sandi-smtp>
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=<no-reply@domain>
MAIL_FROM_NAME=SanMal
```

Langkah lanjutan:
1. Pastikan tabel `sessions`, `cache`, `jobs` ada (migrasi Laravel sudah menyediakannya).
2. `chmod -R 775 sanmal/storage sanmal/bootstrap/cache` (atau set permission cPanel “ writable”).
3. **Tidak** menjalankan `storage:link` bila domain memakai adapter: foto profil disajikan lewat route terotorisasi (`/profil/{user}/foto`), bukan lewat symlink publik. Bila kebijakan hosting mewajibkan symlink, jalankan `php artisan storage:link` **hanya setelah** memverifikasi symlink didukung (P-06).
4. Clear cache konfigurasi agar `.env` terbaca: `php artisan config:clear && php artisan route:clear && php artisan view:clear`.

## 4. Database dan pekerjaan terjadwal

**Migrasi (satu kali, wajib lewat CLI/Terminal cPanel — bukan endpoint publik):**

```bash
cd /home/<akun>/sanmal
php artisan migrate --force
```

- Jika akun **tidak** menyediakan Terminal/SSH, gunakan Terminal cPanel. Bila keduanya tidak tersedia → **blocked**, jangan membuat endpoint migrasi publik.
- Verifikasi hasil: `php artisan migrate:status` dan `php artisan db:show` (PHP 8.3+).

**Scheduler (cron):**

```cron
* * * * * cd /home/<akun>/sanmal && php artisan schedule:run >> /dev/null 2>&1
```

Menjalankan `overtime:refresh-states` (per menit) dan `attendance:detect-findings` (per 5 menit).

**Queue:** driver `database`. Bila worker queue tidak tersedia di akun, pilih `QUEUE_CONNECTION=sync` (proses antrean berjalan pada request) — aplikasi SanMal saat ini tidak mengirim job berat, namun pilihan ini harus dikonfirmasi owner dan dicatat.

**Superadmin pertama** (hanya bila tabel `users` masih kosong):
```bash
php artisan bootstrap:superadmin --email=<email> --name=<nama>
```

## 5. Smoke test dan rollback

### 5.1 Smoke test setelah deploy

1. Buka `https://<domain>/login` → halaman auth tampil benar (logo, kartu elevated, toggle tema).
2. Masuk sebagai Superadmin → dashboard admin terbuka; sidebar menampilkan modul yang sesuai.
3. Cek otorisasi: masuk sebagai pegawai → `/admin/*` harus 403; employees → `/admin/pegawai` boleh.
4. Baca path representatif: `/admin/kehadiran`, `/admin/permohonan`, `/admin/koreksi-absensi`, `/dashboard-saya`, `/absensi`, `/riwayat-absensi`, `/notifikasi`, `/profil`, `/keamanan-akun`.
5. Cek aset: `/build/manifest.json` dan berkas JS/CSS hasil build harus dapat diakses (bukan 404) — ini memvalidasi aturan rewrite `.htaccess`.
6. Cek bukti privat: minta `/storage/...`, `/.env`, `/vendor/autoload.php`, `/app/Http/Controllers/AdminEmployeeController.php` → semuanya harus 404/403, tidak boleh terunduh.
7. Cek email: jalankan satu uji absensi/permohonan dan pastikan notifikasi email terkirim (tergantung konfigurasi SMTP).
8. Cek log: `sanmal/storage/logs/laravel.log` tidak boleh menunjukkan error berulang.

### 5.2 Rollback

| Skenario | Pemicu | Tindakan | Prasyarat |
|---|---|---|---|
| R-1 (rollback cepat ke staging) | Ancaman kritis setelah deploy | Arahkan document root/konfigurasi vhost kembali ke staging, perbaiki di staging, deploy ulang | Staging tersedia (P-09) |
| R-2 (rollback ke rilis sebelumnya) | Ancaman kritis, deploy langsung ke produksi | Ekstrak `sanmal-prev/` ke `sanmal/`, jalankan `php artisan migrate:rollback` bila ada migrasi baru, `php artisan config:clear && route:clear && view:clear`, ganti `.env` bila perlu | ZIP rilis sebelumnya tersimpan + backup DB (P-08) |
| R-3 (gagal saat ekstraksi/migrasi) | Error sebelum aplikasi berjalan | Hapus `sanmal/`, ekstrak ulang ZIP, ulangi migrasi | Akses shell tersedia |

Pemulihan basis data dilakukan **hanya** bila migrasi baru merusak data; langkahnya: unggah ulang `.sql` hasil backup lewat phpMyAdmin, lalu `php artisan config:clear`.

### 5.3 Prosedur yang belum terverifikasi (blocker, bukan langkah selesai)

- Terminal/SSH cPanel: **belum dikonfirmasi** (P-05).
- Cron: **belum dikonfirmasi** (P-05).
- ekstraksi ZIP File Manager: **belum dikonfirmasi** (P-03).
- Perilaku symlink: **belum dikonfirmasi** (P-06).

Langkah-langkah di atas harus dijalankan ulang pada akun cPanel non-produksi (staging) sebelum dianggap terverifikasi.
