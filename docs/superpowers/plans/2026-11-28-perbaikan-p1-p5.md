# Perbaikan P1–P5 dan Rilis Demo ke cPanel: Implementation Plan

> **Untuk model eksekutor:** kerjakan task berurutan, satu per satu, persis seperti tertulis. Setiap langkah punya hasil yang diharapkan (**Expected**). Jika hasil nyata berbeda, atau kode tidak cocok dengan plan: **BERHENTI dan laporkan**. Jangan menebak, jangan memperbaiki hal di luar plan, jangan melemahkan assertion supaya test lulus.

**Tujuan:** (1) menutup lima temuan wajib sebelum produksi, (2) membangun paket rilis ZIP untuk cPanel tanpa SSH dan tanpa GitHub di server, (3) memberi pemilik panduan unggah dari nol, lengkap dengan database dan data demo.

**Target:** branch `feature/admin-pengajuan-design-improvement`, head `b983941` ("broadcast reverb install").

**Pembagian peran:**
- **Bagian A dan B** dikerjakan model eksekutor di salinan lokal repo.
- **Bagian C** adalah panduan untuk pemilik; model hanya menyiapkan berkasnya.

## Keputusan yang sudah diambil pemilik (jangan dibuka lagi)

| Topik | Keputusan |
|-------|-----------|
| Realtime (Reverb/Echo) | **Dimatikan.** Tidak diperbaiki. Riwayat Ekspor memakai tombol "Muat ulang". |
| Password sementara | Tetap **langsung tampil** (P5 hanya menyesuaikan test). |
| Server | cPanel, **tanpa SSH, tanpa GitHub**. Hanya File Manager, phpMyAdmin dan Cron Jobs. |
| Produksi | Web **demo**. File lama dihapus semua, database dibuat ulang kosong, lalu data demo diisi. |
| Data demo | Dari `DemoDataSeeder` (28 akun + 1 superadmin). Password akun demo: `password`. |
| Git | **Jangan push, jangan buat PR, jangan merge.** Cukup commit lokal di branch baru. |

## Aturan untuk model eksekutor

- Ikuti `AGENTS.md` dan `.ai/rules` (jika ada).
- Jangan menambah, menghapus, atau meng-upgrade dependensi composer/npm.
- Jangan menghapus file test.
- Satu commit per task. Pesan commit sudah ditentukan di tiap task.
- Setelah mengubah PHP: `vendor/bin/pint --dirty --format agent`.
- Jangan membuat berkas di dalam repo selain yang tertulis di plan. Berkas hasil rilis disimpan di `$HOME/sanmal-release/` (di luar repo).
- Jangan mencetak isi `APP_KEY`, password, atau isi `.env` ke laporan.

---

# BAGIAN A: Perbaikan kode (P1–P5)

## Spesifikasi

| ID | Masalah | Hasil yang diharapkan |
|----|---------|-----------------------|
| P1 | Syntax error `),` berlebih di `LeaveRequestController::index()` | Sudah diperbaiki di head `b983941`; cukup diverifikasi |
| P2 | Realtime tidak berfungsi dan commit terakhir menambah klien Echo | Klien tidak membuka koneksi, server tidak mem-broadcast, `routes/channels.php` dan `echo.js` dihapus |
| P3 | `timeout` job 300 dtk > `retry_after` 90 dtk, tidak ada `failed()` | Job tidak diambil dobel; kegagalan final menandai `Failed` dan memberi satu notifikasi |
| P4 | `created_at` ambigu saat urut nama + filter tanggal di tab reset password | Tidak ada error SQL, hasil terfilter benar |
| P5 | Dua test JS mengharapkan password tersembunyi | Test mengikuti perilaku "langsung tampil" |

### Task 0: Persiapan

- [ ] **Step 1:** Pastikan working tree bersih: `git status --porcelain`. Expected: tidak ada output. Jika ada output, laporkan.
- [ ] **Step 2:** `git checkout feature/admin-pengajuan-design-improvement && git log -1 --format=%h`. Expected: `b983941`. Jika berbeda, laporkan hash sebenarnya sebelum lanjut.
- [ ] **Step 3:** `git checkout -b fix/pra-produksi-demo-cpanel`
- [ ] **Step 4:** Catat versi: `php -v`, `node -v`, `composer -V`, `git --version`, `zip -v | head -2`, `unzip -v | head -1`. Expected: PHP 8.x, Node 26.x. Jika `zip` atau `unzip` tidak ada, laporkan (dibutuhkan Task 10).
- [ ] **Step 5:** `composer setup`. Perintah ini menjalankan migrasi, jadi pastikan `.env` lokal menunjuk ke database lokal, **bukan produksi**. Jika gagal karena syntax error di `LeaveRequestController`, kerjakan Task 1 dulu lalu ulangi.

### Task 1: P1, verifikasi syntax

**File:** `app/Http/Controllers/LeaveRequestController.php`

- [ ] **Step 1:** `php -l app/Http/Controllers/LeaveRequestController.php`. Expected: `No syntax errors detected`.
- [ ] **Step 2:** Jika Expected terpenuhi: **tidak ada perubahan**, lanjut ke Task 2 (tanpa commit).
- [ ] **Step 3:** Jika `Parse error` di sekitar baris 60: hapus **satu** baris `            ),` yang berlebih tepat setelah penutup `ExportRangeOptions::make(...)`, ulangi `php -l`, jalankan `php artisan test --compact tests/Feature/LeaveRequestWorkflowTest.php`, lalu commit `fix: perbaiki syntax error di LeaveRequestController`.

### Task 2: Catat baseline test

- [ ] **Step 1:** `php artisan test --compact > /tmp/baseline-php.txt 2>&1; tail -30 /tmp/baseline-php.txt`
- [ ] **Step 2:** `npm run test:js > /tmp/baseline-js.txt 2>&1; tail -30 /tmp/baseline-js.txt`
- [ ] **Step 3:** Catat **nama test yang gagal** (tidak di-commit). Branch ini belum pernah dijalankan di CI, jadi mungkin ada kegagalan di luar P1–P5. Jangan diperbaiki, kecuali yang tercakup task di bawah. Dua kegagalan di `temporary-password-copy.test.js` sudah diperkirakan (Task 6).

### Task 3: P2, matikan realtime

**File:**
- Buat: `tests/js/realtime-disabled.test.js`
- Ubah: `resources/js/app.js`, `bootstrap/app.php`, `app/Jobs/GenerateExportJob.php`, `config/broadcasting.php`, `.env.example`, `tests/Feature/ExportSuiteEnhancementsTest.php`
- Hapus: `resources/js/echo.js`, `routes/channels.php`

Biarkan: class di `app/Events/`, paket `laravel/reverb`, `laravel-echo`, `pusher-js` di `package.json`, dan listener di Blade (semuanya sudah dijaga `window.Echo`).

- [ ] **Step 1: Test JS yang gagal.** Buat `tests/js/realtime-disabled.test.js`:

```js
import test from 'node:test';
import assert from 'node:assert/strict';
import { existsSync, readFileSync } from 'node:fs';

const root = new URL('../../', import.meta.url);

test('does not boot a realtime client while realtime is disabled', () => {
    const source = readFileSync(new URL('resources/js/app.js', root), 'utf8');

    assert.doesNotMatch(source, /laravel-echo|pusher-js|new Echo|window\.Pusher|\.\/echo/);
    assert.equal(existsSync(new URL('resources/js/echo.js', root)), false);
});
```

- [ ] **Step 2:** Di `tests/Feature/ExportSuiteEnhancementsTest.php`, ganti `Event::assertDispatched(NotificationCreated::class);` menjadi `Event::assertNotDispatched(NotificationCreated::class);`. Jika barisnya tidak ditemukan persis, cari dengan `grep -n "NotificationCreated" tests/Feature/ExportSuiteEnhancementsTest.php` dan laporkan jika hasilnya berbeda.
- [ ] **Step 3:** `npm run test:js` dan `php artisan test --compact --filter="queues async export job"`. Expected: test JS baru FAIL, test PHP yang diubah FAIL.
- [ ] **Step 4:** Di `resources/js/app.js` hapus, dan hanya ini:
  - baris `import Echo from 'laravel-echo';`
  - baris `import Pusher from 'pusher-js';`
  - baris `window.Pusher = Pusher;`
  - seluruh blok `window.Echo = new Echo({ ... });`
  - di akhir file: blok komentar `/** Echo exposes ... */` dan baris `import './echo';`

  Baris `import 'flatpickr/dist/flatpickr.css';`, import komponen, listener klik tema, dan `alpine:init` **tetap**.
- [ ] **Step 5:** Hapus file `resources/js/echo.js` (`git rm resources/js/echo.js`).
- [ ] **Step 6:** Di `bootstrap/app.php` hapus satu baris `        channels: __DIR__.'/../routes/channels.php',`. Lalu `git rm routes/channels.php`.
- [ ] **Step 7:** Di `GenerateExportJob::notifyUser()` hapus `NotificationCreated::dispatch(...)`, variabel `$payload`, dan `use App\Events\NotificationCreated;`. Baris `$exportRequest->user->notify($notification);` **tetap**.
- [ ] **Step 8:** `config/broadcasting.php`: ubah default menjadi `env('BROADCAST_CONNECTION', 'null')`. `.env.example`: ubah menjadi `BROADCAST_CONNECTION=null` dan hapus semua baris berawalan `REVERB_` dan `VITE_REVERB_`.
- [ ] **Step 9: Cari sisa referensi.**
  `grep -rniE "channels\.php|broadcasting/auth|REVERB|window\.Echo.*new|Echo\(" app bootstrap config routes tests resources vite.config.js .env.example`
  Expected: tidak ada referensi ke `channels.php`, `broadcasting/auth`, `REVERB`, atau pembuatan `new Echo`. Pengecualian yang boleh: kode yang hanya memeriksa `window.Echo` (guard) dan `config/reverb.php` bila ada. Jika ada **test** yang menguji channel/realtime, **BERHENTI dan laporkan** (jangan hapus test).
- [ ] **Step 10:** `php artisan route:list --path=broadcasting`. Expected: tidak ada route.
- [ ] **Step 11:** Ulangi Step 3, lalu `npm run build`. Expected: dua test lulus, build sukses.
- [ ] **Step 12:** Pint, lalu commit `fix: nonaktifkan realtime sampai channel dan event siap`.

### Task 4: P3, antrean ekspor

**File:** ubah `config/queue.php`, `app/Jobs/GenerateExportJob.php`; buat `tests/Feature/GenerateExportJobTest.php` (`php artisan make:test --pest GenerateExportJobTest`).

- [ ] **Step 1: Test yang gagal.** Isi file test:

```php
<?php

use App\Enums\ExportRequestStatus;
use App\Jobs\GenerateExportJob;
use App\Models\ExportRequest;
use App\Models\User;
use App\Notifications\ExportReadyNotification;
use Illuminate\Support\Facades\Notification;

function exportRequestFor(User $user, ExportRequestStatus $status, string $type = 'audit_log'): ExportRequest
{
    return ExportRequest::query()->create([
        'user_id' => $user->id,
        'report_type' => $type,
        'title' => 'Ekspor Uji',
        'filters' => [],
        'status' => $status,
    ]);
}

it('keeps retry_after above the export job timeout', function () {
    expect(config('queue.connections.database.retry_after'))
        ->toBeGreaterThan((new GenerateExportJob(1))->timeout);
});

it('does not mark the export failed or notify on a single failed attempt', function () {
    Notification::fake();
    $export = exportRequestFor(User::factory()->create(), ExportRequestStatus::Queued, 'tidak_dikenal');

    expect(fn () => app()->call([new GenerateExportJob($export->id), 'handle']))
        ->toThrow(InvalidArgumentException::class);

    expect($export->fresh()->status)->toBe(ExportRequestStatus::Processing);
    Notification::assertNothingSent();
});

it('marks the export failed and notifies once when the job fails for good', function () {
    Notification::fake();
    $user = User::factory()->create();
    $export = exportRequestFor($user, ExportRequestStatus::Processing);

    (new GenerateExportJob($export->id))->failed(new RuntimeException('habis waktu'));

    expect($export->fresh()->status)->toBe(ExportRequestStatus::Failed)
        ->and($export->fresh()->error_message)->toBe('habis waktu');
    Notification::assertSentToTimes($user, ExportReadyNotification::class, 1);
});

it('leaves a ready export untouched when failed is called', function () {
    Notification::fake();
    $export = exportRequestFor(User::factory()->create(), ExportRequestStatus::Ready);

    (new GenerateExportJob($export->id))->failed(new RuntimeException('notifikasi gagal'));

    expect($export->fresh()->status)->toBe(ExportRequestStatus::Ready);
    Notification::assertNothingSent();
});
```

- [ ] **Step 2:** `php artisan test --compact tests/Feature/GenerateExportJobTest.php`. Expected: 4 FAIL.
- [ ] **Step 3:** `config/queue.php`, hanya koneksi `database`: ubah default `DB_QUEUE_RETRY_AFTER` dari `90` menjadi `360`.
- [ ] **Step 4:** Di `GenerateExportJob::handle()` hapus pembungkus `try { ... } catch (Throwable $exception) { ... }`. Isi blok `try` **tetap** (dipindah ke level method), seluruh isi `catch` **dihapus**, exception dibiarkan naik.
- [ ] **Step 5:** Tambahkan method berikut di class yang sama (import `Throwable` dan `Str` sudah ada):

```php
public function failed(?Throwable $exception): void
{
    $exportRequest = ExportRequest::query()->with('user')->find($this->exportRequestId);

    if ($exportRequest === null || $exportRequest->status === ExportRequestStatus::Ready) {
        return;
    }

    $exportRequest->update([
        'status' => ExportRequestStatus::Failed,
        'error_message' => Str::limit($exception?->getMessage() ?? 'Ekspor gagal diproses.', 1000),
    ]);

    $this->notifyUser($exportRequest->fresh(), false);
}
```

- [ ] **Step 6:** `php artisan test --compact tests/Feature/GenerateExportJobTest.php tests/Feature/ExportSuiteEnhancementsTest.php`. Expected: PASS.
- [ ] **Step 7:** Pint, lalu commit `fix: cegah job ekspor berjalan dobel dan tangani kegagalan final`.

### Task 5: P4, kolom ambigu

**File:** ubah `app/Livewire/Admin/AdminPengajuan.php` (sekitar baris 419-420); test di `tests/Feature/Admin/PengajuanLivewireTest.php`.

- [ ] **Step 1: Tambahkan test** (import yang diperlukan sudah ada di file; jika `UserRole`, `PasswordResetRequest`, `Livewire`, atau `AdminPengajuan` belum di-import, tambahkan `use` yang sesuai):

```php
it('filters reset password requests by date while sorted by employee name', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin->value, 'is_active' => true])->save();
    $employee = User::factory()->create();
    $employee->forceFill(['role' => UserRole::Employee->value, 'is_active' => true])->save();
    PasswordResetRequest::query()->create(['user_id' => $employee->id, 'status' => 'pending']);

    $this->actingAs($admin);

    $component = Livewire::test(AdminPengajuan::class)
        ->set('tab', 'reset-password')
        ->call('sortBy', 'employee_name')
        ->set('from', now()->subDay()->toDateString())
        ->set('to', now()->addDay()->toDateString())
        ->assertOk();

    expect($component->instance()->items)->toHaveCount(1);
});
```

- [ ] **Step 2:** `php artisan test --compact --filter="while sorted by employee name"`. Expected: FAIL dengan `ambiguous column name: created_at` (atau setara di MariaDB). Jika lulus atau gagal karena alasan lain, laporkan.
- [ ] **Step 3:** Di `resetPasswordQuery()`, ganti kedua `whereDate('created_at', ...)` menjadi `whereDate('password_reset_requests.created_at', ...)`. Jangan ubah query lain.
- [ ] **Step 4:** `php artisan test --compact tests/Feature/Admin/PengajuanLivewireTest.php`. Expected: PASS.
- [ ] **Step 5:** Pint, lalu commit `fix: kualifikasi created_at pada filter reset password`.

### Task 6: P5, test password sementara

**File:** ubah `tests/js/temporary-password-copy.test.js` saja. Jangan ubah komponen atau Blade.

- [ ] **Step 1:** Test pertama: ganti judul menjadi `keeps the temporary password empty until it is loaded from the server`, dan `passwordVisible` diharapkan `true`. `manualPassword === ''` dan `revealed === false` tetap.
- [ ] **Step 2:** Test `retrieves the password on demand...`: baris `assert.equal(state.passwordVisible, false)` menjadi `true`. Assertion kontrak request (POST, `same-origin`, `no-store`, CSRF) jangan diubah.
- [ ] **Step 3:** Tambahkan test `hides the password again when the visibility toggle is used`: buat state seperti test lain, set `manualPassword = 'temporary-password-value'`, `await state.togglePasswordVisibility()`, assert `passwordVisible === false`; panggil sekali lagi, assert `true`.
- [ ] **Step 4:** `npm run test:js`. Expected: semua PASS.
- [ ] **Step 5:** `php artisan test --compact tests/Feature/EmployeeAccountManagementTest.php`. Expected: PASS.
- [ ] **Step 6:** Commit `test: sesuaikan test password sementara dengan tampilan langsung`.

### Task 7: Verifikasi akhir kode

- [ ] **Step 1:** `php artisan test --compact`, `npm run test:js`, `npm run build`. Bandingkan dengan baseline Task 2: **tidak boleh ada kegagalan baru**. Kegagalan lama yang sudah ada di baseline hanya dicatat.
- [ ] **Step 2:** Pint seperti CI, hanya untuk file yang berubah:
  `git diff --name-only --diff-filter=d feature/admin-pengajuan-design-improvement...HEAD -- 'app/*.php' 'tests/*.php' | xargs -r vendor/bin/pint --test`
  (Ini pengecualian dari aturan `AGENTS.md` soal `--test`, karena meniru CI.) Jika ada file gagal, jalankan Pint tanpa `--test` pada file itu dan commit terpisah `style: pint`.
- [ ] **Step 3:** `git status --porcelain`. Expected: kosong (semua sudah di-commit). Ini syarat Task 10.

---

# BAGIAN B: Siapkan paket rilis

### Task 8: Uji jalur data demo secara lokal (usaha terbaik)

Tujuan: memastikan urutan `migrate → superadmin → seeder demo` jalan. `DemoDataSeeder` **hanya mau jalan di environment `local` atau `testing`**, sehingga di server dipanggil dengan `--env=local`.

- [ ] **Step 1:**

```bash
rm -f /tmp/sanmal-seed-check.sqlite && touch /tmp/sanmal-seed-check.sqlite
export APP_ENV=production APP_DEBUG=false DB_CONNECTION=sqlite DB_DATABASE=/tmp/sanmal-seed-check.sqlite DB_URL= CACHE_STORE=array SESSION_DRIVER=array QUEUE_CONNECTION=sync
export SUPERADMIN_NAME="Superadmin Demo" SUPERADMIN_EMAIL="super@example.test" SUPERADMIN_PASSWORD="Demo12345"
php artisan migrate --force
php artisan sanmal:bootstrap-superadmin
php artisan db:seed --class=DemoDataSeeder --env=local --force
php artisan tinker --execute 'echo App\Models\User::count().PHP_EOL;'
```

  Expected: perintah terakhir mencetak `29` (3 admin + 25 pegawai + 1 superadmin).
- [ ] **Step 2:** Bersihkan: `unset APP_ENV APP_DEBUG DB_CONNECTION DB_DATABASE DB_URL CACHE_STORE SESSION_DRIVER QUEUE_CONNECTION SUPERADMIN_NAME SUPERADMIN_EMAIL SUPERADMIN_PASSWORD; rm -f /tmp/sanmal-seed-check.sqlite`
- [ ] **Step 3:** Jika ada langkah gagal: **jangan memperbaiki kode**. Catat pesan error lengkap di laporan dan lanjut (hasil ini tidak memblokir; Bagian C punya jalur cadangan).

### Task 9: Kecualikan berkas pengembangan dari ZIP

`scripts/build-release.sh` menyalin semua berkas terlacak Git. Folder alat pengembangan tidak perlu ikut ke server.

**File:** ubah `scripts/build-release.sh`.

- [ ] **Step 1:** Di blok `git ls-files -z -- \`, tepat setelah baris `    ':!.github' \`, tambahkan:

```
    ':!.hermes' \
    ':!.codegraph' \
    ':!.impeccable' \
    ':!mockups' \
    ':!architecture-review-report.html' \
    ':!install-arch.sh' \
```

- [ ] **Step 2:** `bash -n scripts/build-release.sh`. Expected: tidak ada output (sintaks valid).
- [ ] **Step 3:** Commit `chore: kecualikan berkas pengembangan dari ZIP rilis`.

### Task 10: Bangun ZIP rilis

- [ ] **Step 1:** `git status --porcelain --untracked-files=no`. Expected: kosong. Jika `node_modules` tidak ada: `npm ci`.
- [ ] **Step 2:**

```bash
mkdir -p "$HOME/sanmal-release"
bash scripts/build-release.sh "$HOME/sanmal-release/sanmal-demo.zip"
```

  Expected: akhir log menampilkan `Arsip siap`, ukuran, SHA256, dan `Source commit`.
- [ ] **Step 4:** Periksa isi ZIP:

```bash
OUT="$HOME/sanmal-release/sanmal-demo.zip"
unzip -l "$OUT" | grep -E "sanmal/vendor/autoload.php|sanmal/public/build/manifest.json|public_html/index.php|public_html/.htaccess"
unzip -l "$OUT" | grep -E "\.env$|/tests/|node_modules/|\.git/|\.hermes|\.codegraph|\.impeccable|mockups|public/hot"
```

  Expected: perintah pertama menampilkan **empat** baris; perintah kedua **tidak menampilkan apa pun**. Jika tidak sesuai, laporkan.
- [ ] **Step 5:** `php artisan test --compact tests/Feature/Deployment/ReleaseBootTest.php`. Expected: PASS. Jika gagal karena lingkungan (bukan assertion), laporkan pesannya, jangan diubah.
- [ ] **Step 6:** Catat syarat server dari lock file: `composer check-platform-reqs --no-dev --lock 2>&1 | tee "$HOME/sanmal-release/platform-reqs.txt"`. Dari hasil ini, tulis di laporan: (a) versi PHP minimum tertinggi yang diminta paket, (b) daftar `ext-*` yang diperlukan.

### Task 11: Siapkan berkas `.env` produksi

- [ ] **Step 1:** Salin template di **Lampiran A** ke `$HOME/sanmal-release/env-produksi.txt`.
- [ ] **Step 2:** Isi `APP_KEY` dengan keluaran `php artisan key:generate --show` (satu baris, diawali `base64:`). Jangan mencetaknya di laporan.
- [ ] **Step 3:** Biarkan semua nilai berawalan `GANTI_` apa adanya (diisi pemilik di server).
- [ ] **Step 4:** Berkas ini **jangan** di-commit dan **jangan** ada di dalam repo.

### Task 12: Laporan akhir

Jangan push. Laporkan (tanpa rahasia):
1. Daftar commit (`git log --oneline feature/admin-pengajuan-design-improvement..HEAD`).
2. Hasil Task 7 dibanding baseline, dan kegagalan lama yang tersisa.
3. Hasil Task 8 (angka `29` atau pesan error).
4. Path, ukuran, dan SHA256 ZIP; hasil Task 10 Step 4 dan 5.
5. Versi PHP minimum dan daftar ekstensi (Task 10 Step 6).
6. Hal yang tidak bisa diverifikasi dari lokal (semua yang menyangkut server cPanel).
7. Pesan: "Lanjutkan dengan Bagian C. File yang diunggah: `sanmal-demo.zip` dan `env-produksi.txt`."

---

# BAGIAN C: Panduan unggah untuk pemilik (cPanel, tanpa SSH)

Istilah: `<USER>` = nama pengguna cPanel Anda (lihat di kanan atas cPanel atau di path File Manager, `/home/<USER>`). `<PHP>` = jalur program PHP, ditemukan di langkah C5.

## C0. Sebelum mulai

- [ ] Domain demo sudah punya **SSL aktif** (https). Tanpa itu login bisa gagal karena cookie aman.
- [ ] Folder web domain demo adalah `public_html` di `/home/<USER>/`. Jika demo ada di subfolder (misalnya `public_html/demo`) atau domain tambahan dengan folder lain, **berhenti dan beri tahu model**: jalur `../sanmal` di berkas rilis harus disesuaikan.
- [ ] Jika `public_html` juga dipakai situs lain, **jangan hapus isinya**; hapus hanya berkas SanMal.
- [ ] Siapkan dua berkas dari model: `sanmal-demo.zip` dan `env-produksi.txt`.

## C1. Pilih versi PHP

cPanel → **MultiPHP Manager** → pilih domain demo → pilih versi PHP yang diminta laporan model (Task 12 butir 5; minimal 8.3, idealnya 8.5). Lalu cPanel → **Select PHP Version → Extensions**: centang ekstensi dari daftar `ext-*` laporan model. Pada umumnya: `mbstring`, `xml`, `dom`, `simplexml`, `xmlreader`, `xmlwriter`, `zip`, `gd`, `fileinfo`, `curl`, `openssl`, `pdo_mysql`, `mysqlnd`, `tokenizer`, `ctype`, `bcmath`, `intl`.

## C2. Hapus yang lama

1. **Cron Jobs:** hapus semua cron lama milik SanMal.
2. **File Manager** (Settings → centang *Show Hidden Files*):
   - hapus folder `/home/<USER>/sanmal` (dan folder rilis lama lain bila ada),
   - buka `/home/<USER>/public_html` → pilih semua → Delete (termasuk `.htaccess`).
3. **Database:** cPanel → **phpMyAdmin** → pilih database SanMal → tab *Structure* → *Check all* → pilih **Drop** → konfirmasi. Database dan pengguna tetap dipakai ulang.
   - Jika database belum ada: cPanel → **Manage My Databases** → buat database, buat pengguna, lalu *Add User To Database* dengan **ALL PRIVILEGES**.

## C3. Unggah dan ekstrak

1. File Manager → buka `/home/<USER>/` (bukan `public_html`) → **Upload** `sanmal-demo.zip`.
2. Klik kanan ZIP → **Extract** ke `/home/<USER>/`.
3. Hasilnya harus ada: `/home/<USER>/sanmal/` dan `/home/<USER>/public_html/` (berisi hanya `index.php` dan `.htaccess`).
4. Hapus `sanmal-demo.zip` setelah berhasil.
5. Jika unggahan ditolak karena ukuran, pakai **FTP** (cPanel → FTP Accounts, lalu FileZilla). FTP bukan SSH dan bisa dipakai.

## C4. Pasang `.env`

1. Buka `env-produksi.txt` di komputer, isi semua nilai `GANTI_...`: `APP_URL`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `SUPERADMIN_*`, `MAIL_FROM_ADDRESS`. Isi `GEOAPIFY_API_KEY` bila punya (opsional).
   - Nama database dan pengguna di cPanel biasanya berawalan `<USER>_`, misalnya `<USER>_sanmal`.
   - `SUPERADMIN_PASSWORD`: minimal 8 karakter, memuat huruf dan angka.
2. Unggah ke `/home/<USER>/sanmal/` lalu **Rename** menjadi `.env` (nama persis, diawali titik).

## C5. Temukan jalur PHP untuk cron

1. cPanel → **Cron Jobs** → *Common Settings*: **Once Per Minute**. Isi *Command*:

```
ls /opt/cpanel | grep ea-php > /home/<USER>/diag-php.txt 2>&1
```

2. Tunggu 2 menit, buka `/home/<USER>/diag-php.txt` di File Manager. Cari versi yang Anda pilih di C1, misalnya `ea-php85`. Maka `<PHP>` = `/opt/cpanel/ea-php85/root/usr/bin/php`.
3. **Hapus cron ini**, lalu hapus `diag-php.txt`.
4. Uji `<PHP>`: buat cron baru berisi (ganti `<PHP>` dan `<USER>`):

```
cd /home/<USER>/sanmal && <PHP> artisan db:show > /home/<USER>/diag-db.txt 2>&1
```

   Tunggu 2 menit dan buka `diag-db.txt`. Harus tampil versi database dan nama database Anda. Jika tampil error koneksi, periksa `DB_*` di `.env`. Hapus cron ini setelah selesai.

## C6. Cron sekali jalan: buat tabel, superadmin, data demo

1. Tambahkan cron **Once Per Minute** dengan command berikut (satu baris, ganti `<PHP>` dan `<USER>`):

```
cd /home/<USER>/sanmal && [ ! -f storage/app/.first-run-done ] && ( <PHP> artisan migrate --force && <PHP> artisan sanmal:bootstrap-superadmin && <PHP> artisan db:seed --class=DemoDataSeeder --env=local --force && touch storage/app/.first-run-done ) > storage/logs/first-run.log 2>&1
```

   Penjelasan: berkas `.first-run-done` mencegah jalan berulang. `--env=local` dibutuhkan karena seeder demo menolak jalan di environment produksi.
2. Tunggu 3–5 menit (pengisian data demo agak lama). Buka `/home/<USER>/sanmal/storage/logs/first-run.log`.
   - **Berhasil** bila ada tulisan `Database seeding completed successfully` dan ada berkas `storage/app/.first-run-done`.
   - **Gagal** bila ada tulisan error. Kirim isi log ke model; **jangan** ulangi dari awal tanpa membaca error.
3. **Hapus cron ini** setelah berhasil.

## C7. Cron permanen (jadwal dan antrean ekspor)

Tambahkan dua cron **Once Per Minute**:

```
cd /home/<USER>/sanmal && <PHP> artisan schedule:run >> /dev/null 2>&1
```

```
cd /home/<USER>/sanmal && <PHP> artisan queue:work --stop-when-empty --max-time=50 >> /dev/null 2>&1
```

Cron kedua yang membuat ekspor selesai (tanpa itu ekspor macet di status "Antre"). Jika hosting membatasi cron minimal 5 menit, pakai 5 menit; ekspor akan lebih lambat selesai.

## C8. Uji asap

Buka `https://<domain-demo>` dan periksa:

- [ ] Halaman login tampil **dengan gaya** (CSS dan font termuat, tidak polos).
- [ ] `https://<domain-demo>/up` tampil normal (status 200).
- [ ] Login superadmin (email dan password dari `.env`).
- [ ] Login `admin1@sanmal.test` / `password`: halaman **Pengajuan** terbuka; coba tab, filter status, filter tanggal, dan urut kolom tanpa error.
- [ ] Login `pegawai1@sanmal.test` / `password`: halaman **Permohonan** terbuka; Absensi terbuka.
- [ ] Minta satu **ekspor** dari akun admin, tunggu 1–2 menit, klik **Muat ulang** di Riwayat Ekspor: statusnya menjadi selesai dan file bisa diunduh.
- [ ] Coba **absen masuk** dari akun pegawai (kamera dan lokasi perlu https dan izin browser).
- [ ] Buka log `/home/<USER>/sanmal/storage/logs/laravel.log` (bila ada): tidak ada error berulang.

> **Catatan keamanan:** semua akun demo memakai password `password`. Jangan menyebarkan URL demo secara luas, atau minta model mengganti password demo sebelum dipublikasikan.

## C9. Jika bermasalah

| Gejala | Tindakan |
|--------|----------|
| Halaman 500 / kosong | Buka `sanmal/storage/logs/laravel.log`, kirim 30 baris terakhir ke model. |
| Tertulis `could not find driver` | Aktifkan ekstensi `pdo_mysql` di C1. |
| Error versi PHP / `Composer detected issues` | Versi PHP domain di C1 kurang dari yang diminta; naikkan. |
| Halaman tampil polos (CSS/JS 404) | Salin folder `/home/<USER>/sanmal/public/build` ke `/home/<USER>/public_html/build`, lalu muat ulang. Jika masih 404, kirim kabar ke model (kemungkinan perlu mengubah `.htaccess`). |
| Login terus kembali ke halaman login | SSL belum aktif atau `APP_URL` bukan `https://`. Perbaiki `.env`, lalu coba lagi di jendela privat. |
| Koneksi database ditolak | Periksa `DB_HOST` (coba `localhost` atau `127.0.0.1`), nama database dan pengguna berawalan `<USER>_`, dan pengguna sudah ditambahkan ke database. |
| Error di `mariadb` driver | Ganti `DB_CONNECTION=mariadb` menjadi `DB_CONNECTION=mysql` di `.env`, ulangi dari C2 poin 3 dan C6. |
| Seeder gagal di tengah | Kosongkan database lagi (C2 poin 3), hapus `sanmal/storage/app/.first-run-done` bila ada, ulangi C6. |
| Ingin ulang dari nol | Ulangi C2 sampai C7. Aman karena ini data demo. |

---

# LAMPIRAN A: Template `env-produksi.txt`

Salin persis, lalu isi `APP_KEY` (Task 11). Nilai berawalan `GANTI_` diisi pemilik.

```dotenv
APP_NAME=SanMal
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=GANTI_https://domain-demo-anda

APP_REPORTING_TIMEZONE=Asia/Makassar
APP_LOCALE=id
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=id_ID

APP_MAINTENANCE_DRIVER=file
BCRYPT_ROUNDS=12

LOG_CHANNEL=stack
LOG_STACK=single
LOG_DEPRECATIONS_CHANNEL=null
LOG_LEVEL=warning

DB_CONNECTION=mariadb
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=GANTI_nama_database
DB_USERNAME=GANTI_nama_pengguna_db
DB_PASSWORD=GANTI_password_db

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=false
SESSION_PATH=/
SESSION_DOMAIN=null
SESSION_SECURE_COOKIE=true

BROADCAST_CONNECTION=null
FILESYSTEM_DISK=local
QUEUE_CONNECTION=database
DB_QUEUE_RETRY_AFTER=360
CACHE_STORE=database

MAIL_MAILER=log
MAIL_FROM_ADDRESS="GANTI_no-reply@domain-demo-anda"
MAIL_FROM_NAME="${APP_NAME}"

SUPERADMIN_NAME="GANTI_Nama Superadmin"
SUPERADMIN_EMAIL=GANTI_email_superadmin
SUPERADMIN_PASSWORD=GANTI_password_min8_huruf_dan_angka

GEOAPIFY_API_KEY=
NOMINATIM_CONTACT_EMAIL=

GOOGLE_DRIVE_CLIENT_ID=
GOOGLE_DRIVE_CLIENT_SECRET=
GOOGLE_DRIVE_REFRESH_TOKEN=
GOOGLE_DRIVE_ATTENDANCE_FOLDER_ID=
```

Catatan: sengaja tidak ada `REVERB_*`, `VITE_REVERB_*`, `AWS_*`, atau `REDIS_*` (tidak dipakai). Cadangan Google Drive dikosongkan untuk demo; jika absen masuk memunculkan error terkait Google Drive pada uji asap, laporkan ke model.

# Di luar cakupan

Batas baris dan audit log untuk ekspor pengajuan, pesan error mentah di Riwayat Ekspor, filter tanggal UTC vs WITA, otorisasi ulang Livewire, constraint `laravel/reverb: "*"`, mengaktifkan kembali realtime, caching `config:cache`/`route:cache` di server, dan penggantian password demo.
