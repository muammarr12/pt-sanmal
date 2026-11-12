# Nimbus One Readiness Matrix — SanMal

**Tanggal:** 2026-11-12
**Rencana sumber kebenaran:** `docs/superpowers/plans/2026-11-11-nimbus-one-cpanel-deployment.md` (Task 1)
**Rencana induk:** `docs/superpowers/plans/2026-11-12-sanmal-release-completion.md` (Task 25)
**Kode aplikasi:** `feature/ui-foundation-standardization` @ `572917f8` (akan dibangun dari `main` setelah owner merge)

Status per baris: **verified** (terbukti dari repo/lingkungan), **blocked** (syarat tidak terpenuhi), **owner/provider confirmation required** (butuh jawaban owner atau facts dari provider Nimbus One).

> **Tidak ada langkah deployment yang diizinkan berdasarkan asumsi.** Selama masih ada baris kritis `blocked` atau `owner/provider confirmation required`, deployment tidak boleh dimulai.

---

## 1. Kebutuhan runtime aplikasi (verified dari repo)

| Item | Nilai | Sumber |
|---|---|---|
| PHP floor | `^8.3` | `composer.json` (`"php": "^8.3"`); CI memakai PHP 8.4/8.5 |
| Ekstensi wajib (dari lockfile produksi) | `ctype, date, dom, fileinfo, filter, gd, hash, iconv, json, libxml, mbstring, openssl, pcre, phar, reflection, session, simplexml, tokenizer, xml, xmlreader, xmlwriter, zip, zlib` | `composer.lock` (110 paket produksi, 52 dev) |
| Database | MySQL/MariaDB (`mariadb` driver, `config/database.php`); CI memakai MariaDB 11.8 | `.env.example`, `config/database.php` |
| Session | `database` | `config/session.php`, `.env.example` |
| Cache | `database` | `config/cache.php` |
| Queue | `database` | `config/queue.php` |
| Penyimpanan berkas | Bukti absensi & lampiran → disk `local` ( privat, `storage/app/private`); foto profil → disk `public` | `config/filesystems.php`, `app/Support/AttendanceSelfie.php` |
| Direktori writable | `storage/framework/{cache,sessions,views}`, `storage/logs`, `storage/app/{private,public}`, `bootstrap/cache` | struktur Laravel standar |
| Perintah terjadwal | `overtime:refresh-states` (setiap menit), `attendance:detect-findings` (setiap 5 menit) | `routes/console.php` |
| Batas unggah aplikasi | selfie maks **200 KB** (`jpg/jpeg/png/webp`), lampiran cuti/koreksi maks **1 MB** (`jpg/jpeg/png/pdf`) | `app/Support/AttendanceSelfie.php`, `app/Http/Controllers/LeaveRequestController.php`, `AttendanceCorrectionController.php` |
| Batas unggah PHP (lingkungan lokal saat ini) | `upload_max_filesize = 2M`, `post_max_size = 8M`, `memory_limit = 128M` | `php -i` lokal; **nilai produksi wajib dikonfirmasi provider** |
| Perintah operasional | `php artisan migrate --force`, `php artisan schedule:work` (atau cron per menit), `php artisan bootstrap:superadmin` (superadmin pertama), `php artisan storage:link` (hanya bila `public/` disimpan sebagai document root) | `app/Console/Commands/` |

## 2. Fakta provider / akun Nimbus One (owner/provider confirmation required)

| # | Fakta yang dibutuhkan | Status | Dampak |
|---|---|---|---|
| P-01 | Versi PHP yang tersedia di selector cPanel (harus ≥ 8.3) dan ekstensi aktif | **owner/provider confirmation required** | Jika PHP < 8.3 atau `ext-gd`/`ext-zip`/`ext-mbstring` tidak aktif → **blocked** |
| P-02 | Versi MySQL/MariaDB, pembuatan database + user, dan hak akses remote | **owner/provider confirmation required** | Migration dan CI produksi perlu ini |
| P-03 | Kapasitas upload/ekstraksi ZIP di File Manager | **owner/provider confirmation required** | Menentukan strategi release (upload ZIP vs unggah file) |
| P-04 | Document root domain: apakah dapat diarahkan ke `public/` atau hanya `public_html` | **owner/provider confirmation required** | Menentukan layout (lihat §3) |
| P-05 | Ketersediaan PHP CLI + cron di akun | **owner/provider confirmation required** | Tanpa CLI/cron → migration & scheduler **blocked** |
| P-06 | Perilaku symlink (`storage:link`) di hosting | **owner/provider confirmation required** | Jika symlink tidak didukung → perlu solusi storage alternatif |
| P-07 | Batas memory/disk/inode dan kuota database | **owner/provider confirmation required** | Verifikasi resource fit (§4) |
| P-08 | Fasilitas backup (snapshot/backup panel) dan restoredir | **owner/provider confirmation required** | Menentukan skenario rollback |
| P-09 | Domain produksi final + status staging | **owner/provider confirmation required** | Menentukan target build & dasar keputusan rollback |
| P-10 | Nilai `.env` produksi (APP_KEY, APP_URL, APP_DEBUG=false, SESSION_SECURE_COOKIE=true, mail SMTP, kredensial DB, APP_TIMEZONE) | **owner/provider confirmation required** | Wajib diisi owner; tidak boleh dibuat agen |

> Hanya P-01…P-10 yang boleh dijawab provider/owner. Segera setelah jawaban diterima, baris di atas berubah menjadi `verified` dan matriks dapat ditutup.

## 3. Keputusan layout & operasi (agent, dengan konfirmasi owner)

### 3.1 Layout document root — **rekomendasi: adapter `public_html` (split)**

| Opsi | Kelebihan | Kekurangan | Status |
|---|---|---|---|
| A. Document root → `public/` langsung | paling sederhana, `.htaccess` langsung dipakai | folder aplikasi berada di dalam document root (risiko file sensitif terekspos bila rewrite gagal); tidak tersedia di hosting yang mengunci document root ke `public_html` | cadangan |
| **B. `public_html` berisi hanya berkas publik + adapter `index.php`** | direktori aplikasi (`app/`, `config/`, `storage/`, `vendor/`) berada di luar document root; adapter meneruskan permintaan ke `../<app>/public/index.php`; upload ZIP tetap berupa satu arsip | perlu satu adapter yang harus di-review | **dipilih** |

Rincian adapter (isi `public_html/index.php`):

```php
<?php
// Adapter: document root cPanel -> folder aplikasi Laravel di luar public_html.
define('LARAVEL_START', microtime(true));

require __DIR__.'/../sanmal/public/index.php';
```

> Path `../sanmal/public/index.php` harus disesuaikan dengan nama folder aplikasi hasil ekstraksi di server; penentuannya terjadi pada Task 26/27 bersama owner.

Tujuan ekstraksi untuk opsi B:

```
/home/<akun>/sanmal/            ← aplikasi Laravel (public/, app/, config/, vendor/, storage/, .env)
 /home/<akun>/public_html/       ← document root: index.php (adapter) + .htaccess
```

### 3.2 Mekanisme migration — **CLI via SSH/Terminal cPanel (wajib)**

- Migration dijalankan **satu kali** setelah ekstraksi: `cd /home/<akun>/sanmal && php artisan migrate --force`.
- Jika akun tidak menyediakan SSH, jalur alternatif adalah **Terminal cPanel** (bukan endpoint publik) atau upload `artisan` via cron yang dibatasi satu kali.
- **Tidak ada endpoint migrasi publik** yang dibuat.
- Jika tidak ada CLI maupun cron yang terverifikasi → status **blocked** (P-05) dan deployment tidak dilanjutkan.

### 3.3 Cron

```
* * * * * cd /home/<akun>/sanmal && php artisan schedule:run >> /dev/null 2>&1
```

Menjalankan `overtime:refresh-states` dan `attendance:detect-findings` sesuai jadwal di `routes/console.php`.

### 3.4 Skenario rollback

| Skenario | Pemicu | Tindakan | Prasyarat |
|---|---|---|---|
| R-1 (rollback cepat, bila staging tersedia) | Ancaman kritis setelah deploy | Kembalikan domain ke staging (ubah document root/vhost), lalu perbaiki di staging sebelum deploy ulang | **staging tersedia** (P-09) |
| R-2 (rollback bila deploy langsung ke produksi) | Ancaman kritis setelah deploy | Kembalikan file aplikasi ke release ZIP sebelumnya (`release-<sha>.zip`), jalankan `php artisan migrate:rollback` bila migrasi baru, flush cache (`config:clear`, `route:clear`, `view:clear`) | backup ZIP sebelumnya tersimpan + **P-08** |
| R-3 (gagal sebagian saat deploy) | Error saat ekstraksi/migrasi | Hapus folder aplikasi, ekstrak ulang ZIP, ulangi migrate | Akses shell tersedia |

> **Keputusan akhir rollback menunggu jawaban owner soal staging (P-09).** Sampai itu, R-2/R-3 menjadi default dan R-1 tetap disiapkan sebagai jalur cepat bila staging tersedia.

## 4. Verifikasi fit resource (verified lokal, batas provider belum dikonfirmasi)

| Aspek | Nilai terukur | Batas provider | Status |
|---|---|---|---|
| Ukuran `vendor/` pengembangan (termasuk dev) | 205 MB | tidak diketahui | perlu P-03/P-07 |
| Perkiraan `vendor/` produksi (`--no-dev`) | ±120–150 MB (110 paket produksi; dependensi dev tidak ikut) | tidak diketahui | perlu P-03/P-07 |
| `node_modules/` (tidak ikut rilis) | 223 MB | — | tidak masuk arsip |
| Aset hasil build (`public/build`) | 984 KB | — | aman |
| `storage/` lokal (termasuk log & berkas uji) | 451 MB | — | **tidak ikut rilis** (hanya struktur direktori writable) |
| Batas unggah aplikasi | 200 KB (selfie) / 1 MB (lampiran) | `upload_max_filesize` produksi belum dikonfirmasi → harus ≥ 2 MB | perlu P-01 |
| Memori | `memory_limit` lokal 128 MB; build Vite & ekspor XLSX butuh headroom (`phpunit.xml` memakai 256 M) | batas akun belum dikonfirmasi | perlu P-07; konfigurasi yang disarankan: `memory_limit=256M` |
| Database | 110 paket produksi + tabel absensi, audit, temuan, notifikasi, sesi, antrean | kuota DB belum dikonfirmasi | perlu P-07 |

## 4b. Bukti paket rilis (Task 26)

| Item | Nilai |
|---|---|
| Script build | `scripts/build-release.sh <output-zip-path>` (menolak working tree kotor, membangun aset, `composer install --no-dev`, membuat adapter `public_html/`) |
| Test paket | `tests/Feature/Deployment/ReleasePackageTest.php` — 4 test (isi runtime + vendor produksi, manifest Vite, pengecualian rahasia/dev, privat di luar document root) — **4 passed** |
| Test boot/layout | `tests/Feature/Deployment/ReleaseBootTest.php` — 2 test (document root hanya berisi `index.php` + `.htaccess`; boot aplikasi staging dengan PHP saja, autoloader produksi, dan manifest Vite tanpa dev-server) — **2 passed** |
| Isi arsip | `sanmal/` (aplikasi + `vendor/` produksi + `public/build`) dan `public_html/` (`index.php` adapter + `.htaccess`) |
| Runbook | `docs/deployment/NIMBUS-ONE-CPANEL.md` |

Belum dijalankan (memerlukan akun cPanel): unggah/ekstraksi, pembuatan `.env`, migrasi, cron, smoke test, dan rollback (lihat §5 runbook dan §2 P-01…P-10).

## 4c. Kandidat rilis (Task 27, langkah 1)

| Item | Nilai |
|---|---|
| Perintah | `bash scripts/build-release.sh ../release-artifacts/sanmal-cpanel-release.zip` |
<<<<<<< HEAD
| Source commit | `a7b49710` (head cabang `feature/ui-foundation-standardization`; `main` belum memuat pekerjaan ini karena merge masih milik owner) |
| Ukuran arsip | 18 MB (sebelum perbaikan higiene arsip: 59 MB — 41 MB artefak dev ikut terbawa) |
| SHA256 | `c87f8e82cc6180cd026e4ce0485e9f06a3001635d38a6fe480bba224f7e9c728` |
| Berkas pendamping | `sanmal-cpanel-release.commit`, `sanmal-cpanel-release.sha256` |
| Isi | `sanmal/` (aplikasi + `vendor/` produksi + `public/build`) dan `public_html/` (`index.php` adapter + `.htaccess`) |
=======
| Source commit | `130bc908` (head cabang `feature/ui-foundation-standardization`; `main` belum memuat pekerjaan ini karena merge masih milik owner) |
| Ukuran arsip | 18 MB (sebelum perbaikan higiene arsip: 59 MB — 41 MB artefak dev ikut terbawa) |
| SHA256 | `08282fc439bab799fdc90adde97ae850b4bed70a4e6ffc589daba642fa6df814` |
| Berkas pendamping | `sanmal-cpanel-release.commit`, `sanmal-cpanel-release.sha256` |
| Isi | `sanmal/` (aplikasi + `vendor/` produksi + `public/build`) dan `public_html/` (`index.php` adapter + `.htaccess`); hanya berkas terlacak Git yang disalin, `.env`/`.env.example` tidak disertakan |
>>>>>>> feature/ui-foundation-standardization
| Verifikasi | `tests/Feature/Deployment` → 7 passed; suite penuh → dijalankan ulang setelah perbaikan (lihat catatan review di bawah) |

Arsip sengaja **tidak** disimpan di dalam repository (artefak.binary); simpan di luar repo atau di penyimpanan artefak CI.

## 4d. Hasil review akhir cabang dan perbaikannya

Reviewer independen menemukan 1 Critical dan 3 Important; semuanya diperbaiki dalam satu pass dengan test RED→GREEN:

| Temuan | Perbaikan | Bukti |
|---|---|---|
| **Critical** — adapter `public_html/index.php` mendefinisikan `LARAVEL_START` yang juga didefinisikan `public/index.php` → warning "Constant already defined" pada setiap request produksi | Adapter tidak lagi mendefinisikan konstanta; `ReleaseBootTest` mengeksekusi adapter sungguhan dan memastikan tidak ada warning | `tests/Feature/Deployment/ReleaseBootTest.php` |
| **Important** — arsip memuat artefak dev (cache PhpSpreadsheet 28 MB, cache laravel-excel 11 MB, `storage/framework/testing`, `.agents/`, `.superpowers/`) | Exclude baru pada build script + assertion "writable framework directories kosong"; arsip turun 59 MB → **18 MB** | `tests/Feature/Deployment/ReleasePackageTest.php` |
| **Important** — id DOM duplikat pada modal koreksi absensi (`recorded_at_local`, `reason` berulang per record) | Id dibuat unik per record (`recorded_at_local_{id}`, `reason_{id}`); nama field/payload tidak berubah | `tests/Feature/AdminAttendancePageTest.php` |
| **Important** — kontras tombol aksi absensi turun (warning + teks putih ≈ 4,45:1, hover alpha menurunkan kontras) | Token warning digelapkan ke `#a35c08` (≥ 4,5:1), hover diganti `brightness-95` + `active:brightness-90` (tanpa alpha), test kontras di `DesignTokensTest` | `tests/Feature/DesignTokensTest.php` |

Minor yang sengaja ditunda (tercatat di ledger, menunggu keputusan owner): target sentuh tombol disclosure filter 32 px, whitelist prop `as` pada `x-ui.card`, ritme `space-y` antar form, `aria-describedby` pada select lokasi proyek, query notifikasi ganda, shell halaman ganti-password awal, dan ketergantungan test paket pada toolchain Node.

## 5. Go / no-go

**Status: NO-GO untuk deploy produksi** sampai:

1. P-01…P-10 terkonfirmasi owner/provider dan baris matriks berubah menjadi `verified`.
2. Owner merge PR #41 → `feature/ui-redesign` → `main`, dan CI hijau pada `main`.
3. Release ZIP dibangun dari `main` (Task 26) dan diverifikasi isinya.
4. Ekstraksi cPanel + migration + cron diuji pada staging/hosting sesuai layout §3.1.
5. Checklist device QA (kamera/GPS) owner dijalankan pada perangkat nyata.

Yang **sudah** selesai dan tidak perlu diulang: matriks 40 rute `locally verified`, audit keamanan rilis (`docs/security/RELEASE-SECURITY-AUDIT.md`), checklist device QA (`docs/deployment/DEVICE-QA-CHECKLIST.md`), serta baseline lokal yang hijau (683 test, 681 passed, 2 skipped) dengan CI hijau pada head cabang (`504b40ae`, run `43213934106`).
