# Perbaikan P1–P5 Sebelum Produksi: Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Menutup lima temuan wajib dari review branch `feature/admin-pengajuan-design-improvement` (commit `7d30224`).

**Architecture:** Lima perbaikan kecil yang berdiri sendiri, satu commit per task. Realtime **dimatikan** (bukan diperbaiki). Password sementara **tetap langsung tampil**.

**Tech Stack:** Laravel 13, Livewire 4, Pest 5, PHP 8.5, Node 26.13.1 (`node --test`), SQLite in-memory untuk test lokal, MariaDB 11 di CI.

**Spec:** bagian "Spesifikasi" di bawah.

## Spesifikasi

| ID | Masalah | Hasil yang diharapkan |
|----|---------|-----------------------|
| P1 | `),` berlebih di `LeaveRequestController::index()` (baris 60) | Halaman dan aksi permohonan pegawai berjalan |
| P2 | Realtime tidak berfungsi, otorisasi channel salah | Klien tidak membuka koneksi, server tidak mem-broadcast, `routes/channels.php` dihapus |
| P3 | `timeout` job 300 dtk > `retry_after` 90 dtk, tidak ada `failed()` | Job tidak diambil dobel; kegagalan final menandai `Failed` dan memberi satu notifikasi |
| P4 | `created_at` ambigu saat urut nama + filter tanggal di tab reset password | Tidak ada error SQL, hasil terfilter benar |
| P5 | Dua test JS mengharapkan password tersembunyi | Test mengikuti perilaku "langsung tampil" |

## Global Constraints

- Ikuti `AGENTS.md` dan `.ai/rules` (jika ada).
- Jangan menambah, menghapus, atau meng-upgrade dependensi composer/npm.
- Jangan menghapus file test.
- Kerjakan di branch baru `fix/pra-produksi-p1-p5` dari `feature/admin-pengajuan-design-improvement`. **Jangan push, jangan buat PR, jangan merge** tanpa izin pemilik.
- Setelah mengubah PHP: `vendor/bin/pint --dirty --format agent`.
- Di luar P1–P5 jangan diubah. Temuan lain cukup dilaporkan.
- Jika kode tidak cocok dengan plan, atau test gagal dengan alasan di luar perkiraan: berhenti dan laporkan. Jangan melemahkan assertion supaya lulus.

## Review Focus

- `.env` server masih `BROADCAST_CONNECTION=reverb`: aplikasi tetap normal karena tidak ada lagi yang di-dispatch (Task 3).
- `.env` server mengisi `DB_QUEUE_RETRY_AFTER=90`: ini menimpa default baru. Harus dinaikkan ke 360 atau dihapus (catatan deploy).
- Ekspor sudah `Ready` tetapi pengiriman notifikasi gagal: status tidak boleh berubah jadi `Failed` (Task 4).
- Percobaan pertama job gagal, percobaan kedua berhasil: pengguna tidak boleh menerima notifikasi gagal (Task 4).
- Tanpa Echo, halaman Riwayat Ekspor tidak memuat ulang otomatis: tombol "Muat ulang" yang sudah ada menjadi caranya (cek manual, Task 7).

---

### Task 0: Persiapan

- [ ] **Step 1:** `git checkout feature/admin-pengajuan-design-improvement && git checkout -b fix/pra-produksi-p1-p5`. Pastikan `git log -1 --format=%h` = `7d30224`. Jika berbeda, laporkan sebelum lanjut.
- [ ] **Step 2:** Pastikan `php -v` = 8.5 dan `node -v` = 26.x, lalu `composer setup`. Jika `composer setup` gagal karena syntax error P1, kerjakan Task 1 dulu lalu ulangi. `composer setup` menjalankan migrasi, jadi pastikan `.env` menunjuk ke database lokal, **bukan produksi**.

### Task 1: P1, syntax error

**Files:** Modify `app/Http/Controllers/LeaveRequestController.php:51-61`. Test: `tests/Feature/LeaveRequestWorkflowTest.php` (sudah ada).

- [ ] **Step 1:** `php -l app/Http/Controllers/LeaveRequestController.php`. Expected: `Parse error ... line 60`.
- [ ] **Step 2:** Hapus **satu** baris `            ),` yang berlebih (baris 60), tepat setelah penutup `ExportRangeOptions::make(...)`.
- [ ] **Step 3:** `php -l` pada file itu. Expected: `No syntax errors detected`.
- [ ] **Step 4:** `php artisan test --compact tests/Feature/LeaveRequestWorkflowTest.php`. Expected: PASS.
- [ ] **Step 5:** Commit `fix: perbaiki syntax error di LeaveRequestController`.

### Task 2: Catat baseline test

- [ ] **Step 1:** Jalankan `php artisan test --compact` dan `npm run test:js`.
- [ ] **Step 2:** Catat semua nama test yang gagal (untuk laporan akhir, tidak di-commit). Branch ini belum pernah dijalankan di CI, jadi mungkin ada kegagalan di luar P1–P5. Jangan diperbaiki, kecuali yang tercakup task di bawah. Dua kegagalan di `temporary-password-copy.test.js` sudah diperkirakan (Task 6).

### Task 3: P2, matikan realtime

**Files:**
- Create: `tests/js/realtime-disabled.test.js`
- Modify: `resources/js/app.js:1-15`, `app/Jobs/GenerateExportJob.php`, `config/broadcasting.php:18`, `.env.example`, `tests/Feature/ExportSuiteEnhancementsTest.php:502`
- Delete: `routes/channels.php`

**Interfaces:** Produces: `window.Echo` tidak pernah didefinisikan; `GenerateExportJob` tidak lagi memakai `NotificationCreated`.

Biarkan: class di `app/Events/`, paket `laravel/reverb`, `laravel-echo`, `pusher-js`, dan listener di Blade (semuanya sudah dijaga `window.Echo`).

- [ ] **Step 1: Test JS yang gagal**

```js
import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

test('does not boot a realtime client while realtime is disabled', () => {
    const source = readFileSync(new URL('../../resources/js/app.js', import.meta.url), 'utf8');

    assert.doesNotMatch(source, /laravel-echo|pusher-js|new Echo|window\.Pusher/);
});
```

- [ ] **Step 2:** Di `tests/Feature/ExportSuiteEnhancementsTest.php`, ganti `Event::assertDispatched(NotificationCreated::class);` menjadi `Event::assertNotDispatched(NotificationCreated::class);`.
- [ ] **Step 3:** `npm run test:js` dan `php artisan test --compact --filter="queues async export job"`. Expected: kedua test baru/ubahan FAIL.
- [ ] **Step 4:** Di `app.js` hapus import `Echo` dan `Pusher`, `window.Pusher = Pusher;`, dan blok `window.Echo = new Echo({...});`.
- [ ] **Step 5:** Di `GenerateExportJob::notifyUser()` hapus `NotificationCreated::dispatch(...)`, variabel `$payload`, dan `use App\Events\NotificationCreated;`. Notifikasi database (`$user->notify(...)`) **tetap**.
- [ ] **Step 6:** `config/broadcasting.php`: default menjadi `env('BROADCAST_CONNECTION', 'log')`. `.env.example`: `BROADCAST_CONNECTION=log`, hapus semua baris `REVERB_*` dan `VITE_REVERB_*`. Hapus `routes/channels.php`.
- [ ] **Step 7:** `grep -rn "channels.php\|::dispatch" app bootstrap routes | grep -i "channel\|Notification\|Attendance\|Overtime"`. Expected: tidak ada referensi ke `channels.php` maupun dispatch event broadcast (`GenerateExportJob::dispatch` boleh muncul).
- [ ] **Step 8:** Ulangi perintah Step 3, lalu `npm run build`. Expected: test ubahan PASS, build sukses.
- [ ] **Step 9:** Pint, lalu commit `fix: nonaktifkan realtime sampai channel dan event siap`.

### Task 4: P3, antrean ekspor

**Files:**
- Modify: `config/queue.php:43`, `app/Jobs/GenerateExportJob.php`
- Create: `tests/Feature/GenerateExportJobTest.php` (`php artisan make:test --pest GenerateExportJobTest`)

**Interfaces:** Produces: `public function failed(?\Throwable $exception): void` pada `GenerateExportJob`.

- [ ] **Step 1: Test yang gagal**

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
- [ ] **Step 3:** `config/queue.php`, hanya koneksi `database`: default `DB_QUEUE_RETRY_AFTER` dari `90` menjadi `360`.
- [ ] **Step 4:** Di job, hapus `try/catch` dari `handle()` (isi blok `try` tetap, exception dibiarkan naik).
- [ ] **Step 5:** Tambahkan `failed(?\Throwable $exception): void`. Muat `ExportRequest` dengan relasi `user`; keluar jika `null` atau status sudah `Ready`; set `status = Failed` dan `error_message = Str::limit($exception?->getMessage() ?? 'Ekspor gagal diproses.', 1000)`; panggil `notifyUser($exportRequest, false)`.
- [ ] **Step 6:** `php artisan test --compact tests/Feature/GenerateExportJobTest.php tests/Feature/ExportSuiteEnhancementsTest.php`. Expected: PASS.
- [ ] **Step 7:** Pint, lalu commit `fix: cegah job ekspor berjalan dobel dan tangani kegagalan final`.

### Task 5: P4, kolom ambigu

**Files:** Modify `app/Livewire/Admin/AdminPengajuan.php:419-420`. Test: `tests/Feature/Admin/PengajuanLivewireTest.php`.

- [ ] **Step 1: Tambahkan test (import yang diperlukan sudah ada di file)**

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

- [ ] **Step 2:** `php artisan test --compact --filter="while sorted by employee name"`. Expected: FAIL, `ambiguous column name: created_at`.
- [ ] **Step 3:** Di `resetPasswordQuery()`, ganti kedua `whereDate('created_at', ...)` menjadi `whereDate('password_reset_requests.created_at', ...)`. Jangan ubah query lain.
- [ ] **Step 4:** `php artisan test --compact tests/Feature/Admin/PengajuanLivewireTest.php`. Expected: PASS.
- [ ] **Step 5:** Pint, lalu commit `fix: kualifikasi created_at pada filter reset password`.

### Task 6: P5, test password sementara

**Files:** Modify `tests/js/temporary-password-copy.test.js` saja. Jangan ubah komponen atau Blade.

- [ ] **Step 1:** Test pertama: ganti judul menjadi `keeps the temporary password empty until it is loaded from the server`, dan `passwordVisible` diharapkan `true`. `manualPassword === ''` dan `revealed === false` tetap.
- [ ] **Step 2:** Test `retrieves the password on demand...`: baris `assert.equal(state.passwordVisible, false)` menjadi `true`. Assertion kontrak request (POST, `same-origin`, `no-store`, CSRF) jangan diubah.
- [ ] **Step 3:** Tambahkan test `hides the password again when the visibility toggle is used`: buat state, set `manualPassword = 'temporary-password-value'`, `await state.togglePasswordVisibility()`, assert `passwordVisible === false`; panggil sekali lagi, assert `true`.
- [ ] **Step 4:** `npm run test:js`. Expected: semua PASS.
- [ ] **Step 5:** `php artisan test --compact tests/Feature/EmployeeAccountManagementTest.php`. Expected: PASS.
- [ ] **Step 6:** Commit `test: sesuaikan test password sementara dengan tampilan langsung`.

### Task 7: Verifikasi akhir

- [ ] **Step 1:** `php artisan test --compact`, `npm run test:js`, `npm run build`. Bandingkan dengan baseline Task 2: tidak boleh ada kegagalan baru.
- [ ] **Step 2:** `vendor/bin/pint --test $(git diff --name-only --diff-filter=d origin/main...HEAD -- 'app/*.php' 'tests/*.php')`. Perintah ini meniru cek CI; ini pengecualian dari aturan `AGENTS.md` soal `--test`. Jika ada file gagal, jalankan Pint tanpa `--test` pada file itu dan commit terpisah.
- [ ] **Step 3:** Cek manual dengan `composer run dev`: halaman permohonan pegawai terbuka; konsol browser tanpa error di dashboard, absensi, dan Riwayat Ekspor; satu ekspor latar belakang selesai dan muncul setelah "Muat ulang".
- [ ] **Step 4:** Laporkan: daftar commit, hasil ketiga perintah Step 1, kegagalan baseline yang tersisa, hal yang tidak bisa diverifikasi, dan catatan deploy di bawah. Jangan push.

## Catatan deploy (untuk pemilik)

- `.env` produksi: set `BROADCAST_CONNECTION=log`; hapus `DB_QUEUE_RETRY_AFTER` atau set `360`.
- Queue worker (`queue:restart` setelah deploy) dan scheduler harus berjalan. Server Reverb tidak diperlukan.
- Cek apakah database produksi sudah punya kolom `titles.code` (migrasi lamanya dihapus di branch ini).

## Di luar cakupan

Batas baris dan audit log untuk ekspor pengajuan, pesan error mentah di Riwayat Ekspor, filter tanggal UTC vs WITA, otorisasi ulang Livewire, file `.hermes/` dan `mockups/`, constraint `laravel/reverb: "*"`, serta mengaktifkan kembali realtime.
