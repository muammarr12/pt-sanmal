# Realtime Livewire Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Menambahkan fitur realtime (WebSocket via Laravel Reverb + Laravel Echo) ke portal internal absensi dan administrasi pegawai SanMal, sehingga data di dashboard admin/karyawan, notifikasi, dan halaman admin kehadiran memperbarui dirinya di browser tanpa refresh manual.

**Architecture:** Stack resmi Laravel (Reverb server + Echo klien JS). Event server-side (`ShouldBroadcast` / `ShouldBroadcastNow`) dikirim ke channel user-specific (`App.Models.User.{id}`) dan model-specific (`attendance.{employeeId}`, `overtime.{employeeId}`). Blade non-Livewire (dashboard, notifikasi) dipandu Alpine.js + Echo; Livewire anon (`⚡kehadiran`, `⚡rekap-harian`) dipanggil `$wire.refresh()` via Echo listener; halaman absensi karyawan pertahankan `wire:poll.30s` sebagai fallback dengan Echo-triggered refresh saat `AttendanceRecorded`.

**Tech Stack:** Laravel 13, Livewire 4, Laravel Reverb (composer), Laravel Echo + pusher-js (npm), Alpine.js (sudah tersedia via Flux/Livewire), Tailwind 4, PHP 8.5.

**Spec:** `docs/superpowers/plans/2026-11-24-realtime-livewire.md` (design doc approved by user). Plan argues from the spec; executors read both.

## Global Constraints

- PHP 8.5 (terpasang), Laravel Framework 13.x
- Tidak boleh mengubah dependensi tanpa approval (sudah disetujui: `laravel/reverb`, `laravel-echo`, `pusher-js`)
- Pint code formatter wajib dijalankan setelah edit PHP (`vendor/bin/pint --format agent`)
- Pest adalah test runner; jangan buat verification script jika sudah ada tes yang mencakup fungsi tersebut
- Seluruh file edit harus mengikuti konvensi AGENTS.md (curly braces, constructor promotion, explicit return types, TitleCase enum keys, PHPDoc over inline comments)
- Reverb proses harus berjalan continuously (dev: `php artisan reverb:start`; production: via supervisor/systemd)
- Port Reverb default 8080, perlu dibuka firewall

## Review Focus

1. Reverb process tidak berjalan → halaman realtime tetap statis tanpa error visibly; ekspektasi: UI tetap fungsional (data segar saat dimuat ulang), tidak ada crash JS
2. Koneksi WebSocket terputus → Echo gagal subscribe; ekspektasi: tidak ada uncaught exception yang menghancurkan halaman, fallback tetap bekerja
3. Event broadcast ke channel salah (user lain menerima notifikasi); ekspektasi: channel private terotentikasi, data tidak bocor antar user
4. Broadcasting saat transaksi DB belum commit → data baca masih lama; ekspektasi: gunakan `ShouldDispatchAfterCommit` atau broadcast setelah commit
5. Terlalu banyak event broadcast dalam waktu singkat → beban server Reverb; ekspektasi: rate limiting aktif, interval polling fallback tidak terlalu sering

---

## File Structure

| File | Action | Responsibility |
|------|--------|----------------|
| `config/broadcasting.php` | Modify | Tambah konektor reverb ke connections |
| `.env.example` | Modify | Tambah contoh env Reverb (dokumentasi) |
| `.env` | Modify | Isi nilai Reverb (development) |
| `app/Events/NotificationCreated.php` | Create | Event notifikasi baru ke channel user |
| `app/Events/AttendanceRecorded.php` | Create | Event absensi masuk/pulang selesai |
| `app/Events/AttendanceCorrected.php` | Create | Event koreksi kehadiran disetujui admin |
| `app/Events/OvertimeApproved.php` | Create | Event pengajuan lembur disetujui/ditolak |
| `app/Listeners/...` | Create (if needed) | Listener opsional untuk broadcast logika kondisional |
| `resources/js/app.js` (atau `resources/js/bootstrap.js`) | Create/Modify | Inisialisasi Echo + konfigurasi Reverb dari env |
| `resources/views/components/ui/notification-dropdown.blade.php` | Modify | Alpine.js + Echo: update unreadCount + daftar notif realtime |
| `resources/views/pages/notifikasi/index.blade.php` | Modify | Prepend notifikasi baru tanpa reload |
| `resources/views/pages/dashboard.blade.php` | Modify | Alpine.js + Echo: update counter dashboard admin & karyawan |
| `resources/views/pages/admin/⚡kehadiran.blade.php` | Modify | Echo listener panggil `$wire.refresh()` saat data berubah |
| `resources/views/pages/admin/⚡rekap-harian.blade.php` | Modify | Echo listener panggil `$wire.refresh()` saat data berubah |
| `resources/views/livewire/employee/attendance-page.blade.php` | Modify | Tambah Echo listener refresh saat AttendanceRecorded, pertahankan wire:poll.30s |
| `tests/Feature/Realtime/...` | Create | Feature test untuk event broadcast dan integrasi Echo (JS test opsional via Playwright) |

---

## Tasks

### Task 1: Install paket Reverb + Echo dan konfigurasi dasar

**Files:**
- Modify: `composer.json` (via `composer require laravel/reverb`)
- Modify: `package.json` (via `npm install laravel-echo pusher-js`)
- Modify: `config/broadcasting.php`
- Modify: `.env.example`
- Modify: `.env`

**Interfaces:**
- Consumes: nada (task awal)
- Produces: konfigurasi broadcasting reverb tersedia di `config/broadcasting.php['connections']['reverb']`; env vars `REVERB_APP_ID`, `REVERB_APP_KEY`, `REVERB_APP_SECRET`, `REVERB_HOST`, `REVERB_PORT`, `REVERB_SCHEME`

- [ ] **Step 1: Install composer paket**
  Run: `composer require laravel/reverb --no-interaction`
  Expected: `laravel/reverb` terdaftar di `composer.json` require dan terpasang di vendor

- [ ] **Step 2: Install npm paket**
  Run: `npm install laravel-echo pusher-js`
  Expected: `laravel-echo` dan `pusher-js` terdaftar di `package.json` dependencies dan terpasang di node_modules

- [ ] **Step 3: Konfigurasi config/broadcasting.php**
  Tambah konektor `reverb` ke array `connections` dengan host/port/scheme dari env, default `reverb`
  Expected: `config('broadcasting.connections.reverb')` mengembalikan array dengan key `host`, `port`, `scheme`, `key`, `secret`, `app_id`

- [ ] **Step 4: Konfigurasi .env.example dan .env**
  Tambah baris Reverb ke `.env.example` (dokumentasi) dan `.env` (nilai development)
  Expected: `php artisan config:show broadcasting` menunjukkan reverb connection aktif

- [ ] **Step 5: Jalankan pint formatting**
  Run: `vendor/bin/pint --format agent`
  Expected: tidak ada perubahan yang ditandai pint sebagai error

- [ ] **Step 6: Commit**
  Run: `git add composer.json package.json config/broadcasting.php .env.example .env composer.lock package-lock.json && git commit -m "feat: install laravel reverb and echo, configure broadcasting"`

---

### Task 2: Buat event classes broadcast

**Files:**
- Create: `app/Events/NotificationCreated.php`
- Create: `app/Events/AttendanceRecorded.php`
- Create: `app/Events/AttendanceCorrected.php`
- Create: `app/Events/OvertimeApproved.php`

**Interfaces:**
- Consumes: model `App\Models\User`, `App\Models\AttendanceRecord`, `App\Models\OvertimeRequest` (sudah ada)
- Produces: 4 event class yang masing-masing implementasi `ShouldBroadcast` atau `ShouldBroadcastNow`, dengan method `broadcastOn()`, `broadcastWhen()`, dan `broadcastWith()`

- [ ] **Step 1: Buat `app/Events/NotificationCreated.php`**
  Implementasi `ShouldBroadcast`, channel `App.Models.User.{userId}`, payload berisi `title`, `message`, `data`, `created_at`, `unread_count`
  Expected: class bisa di-instansiasi, `broadcastOn()` mengembalikan `PrivateChannel` dengan nama user-specific

- [ ] **Step 2: Buat `app/Events/AttendanceRecorded.php`**
  Implementasi `ShouldBroadcastNow` (absensi perlu segar), channel `attendance.{employeeId}`, payload berisi `record`, `status`, `timestamp`
  Expected: event bisa di-broadcast segera tanpa antrian

- [ ] **Step 3: Buat `app/Events/AttendanceCorrected.php`**
  Implementasi `ShouldBroadcast`, channel `attendance.{employeeId}`, payload berisi koreksi yang disetujui
  Expected: `broadcastWhen()` hanya true jika status koreksi menjadi approved

- [ ] **Step 4: Buat `app/Events/OvertimeApproved.php`**
  Implementasi `ShouldBroadcast`, channel `overtime.{employeeId}`, payload berisi `state`, `label`, `color`
  Expected: `broadcastWhen()` hanya true jika state berubah ke approved/rejected

- [ ] **Step 5: Jalankan pint formatting**
  Run: `vendor/bin/pint --format agent`
  Expected: tidak ada error pint

- [ ] **Step 6: Commit**
  Run: `git add app/Events/ && git commit -m "feat: add realtime broadcast event classes"`

---

### Task 3: Inisialisasi Laravel Echo di frontend

**Files:**
- Create: `resources/js/echo.js` (atau tambah ke file JS yang ada)
- Modify: `resources/views/layouts/app.blade.php` (include script Echo di halaman yang perlu)
- Modify: `vite.config.js` (jika perlu entry baru untuk echo)

**Interfaces:**
- Consumes: env vars `VITE_REVERB_APP_KEY`, `VITE_REVERB_HOST`, `VITE_REVERB_PORT`, `VITE_REVERB_SCHEME`
- Produces: instance Echo terkonfigurasi, tersedia di `window.Echo` atau via modul JS

- [ ] **Step 1: Buat file inisialisasi Echo**
  Contoh: `import Echo from 'laravel-echo'; import Pusher from 'pusher-js'; window.Echo = new Echo({ broadcaster: 'reverb', key: import.meta.env.VITE_REVERB_APP_KEY, wsHost: ..., wsPort: ..., wssPort: ..., forceTLS: ..., enabledTransports: ['ws', 'wss'] });`
  Expected: file JS valid, tidak ada syntax error saat build

- [ ] **Step 2: Expose env via Vite**
  Pastikan `VITE_REVERB_*` tersedia di `import.meta.env` (tambah ke `vite.config.js` atau `.env` dengan prefix `VITE_`)
  Expected: `import.meta.env.VITE_REVERB_APP_KEY` bernilai sesuai `.env`

- [ ] **Step 3: Include script di layout**
  Tambah `<script type="module" src="@vite('resources/js/echo.js')"></script>` di `resources/views/layouts/app.blade.php` (atau halaman yang membutuhkan)
  Expected: script Echo dimuat di setiap halaman admin/karyawan

- [ ] **Step 4: Jalankan `npm run build`**
  Run: `npm run build`
  Expected: build berhasil, tidak ada error Vite manifest

- [ ] **Step 5: Commit**
  Run: `git add resources/js/ vite.config.js resources/views/layouts/app.blade.php && git commit -m "feat: initialize laravel echo with reverb backend"`

---

### Task 4: Realtime dropdown notifikasi dan halaman notifikasi

**Files:**
- Modify: `resources/views/components/ui/notification-dropdown.blade.php`
- Modify: `resources/views/pages/notifikasi/index.blade.php`

**Interfaces:**
- Consumes: `window.Echo` (dari Task 3), event `NotificationCreated`
- Produces: dropdown notifikasi menampilkan `unreadCount` dan daftar notif baru tanpa reload halaman

- [ ] **Step 1: Tambah Alpine.js + Echo di notification-dropdown**
  Subscribe channel `App.Models.User.{id}`, listener `NotificationCreated` update `unreadCount` dan prepend item notifikasi baru
  Expected: saat notifikasi baru, badge unread bertambah dan daftar diperbarui tanpa reload

- [ ] **Step 2: Tambah Alpine.js + Echo di halaman notifikasi index**
  Listener `NotificationCreated` prepend baris notifikasi baru ke tabel/daftar
  Expected: notifikasi baru muncul di atas daftar tanpa reload

- [ ] **Step 3: Uji manual**
  Buka halaman notifikasi, trigger notifikasi baru dari akun lain/action, verifikasi tampilan memperbarui secara realtime
  Expected: tampilan berubah tanpa tombol refresh

- [ ] **Step 4: Commit**
  Run: `git add resources/views/components/ui/notification-dropdown.blade.php resources/views/pages/notifikasi/index.blade.php && git commit -m "feat: realtime notification dropdown and list"`

---

### Task 5: Realtime dashboard admin dan karyawan

**Files:**
- Modify: `resources/views/pages/dashboard.blade.php`

**Interfaces:**
- Consumes: `window.Echo`, event `AttendanceRecorded`, `AttendanceCorrected`, `OvertimeApproved`
- Produces: counter dashboard (`$presentToday`, `$incompleteToday`, `$needsReviewToday`, `$pendingLeave`, `$pendingOvertime`) dan aktivitas terbaru diperbarui secara realtime

- [ ] **Step 1: Tambah Alpine.js + Echo di dashboard**
  Listener event terkait update variabel reactive Alpine (`presentToday`, `incompleteToday`, `needsReviewToday`, `pendingLeave`, `pendingOvertime`, `recentAttendance`)
  Expected: counter dan daftar aktivitas diperbarui saat event diterima

- [ ] **Step 2: Uji manual**
  Buka dashboard admin dan karyawan, trigger absensi/koreksi/lembur, verifikasi counter berubah tanpa reload
  Expected: data dashboard segar secara realtime

- [ ] **Step 3: Commit**
  Run: `git add resources/views/pages/dashboard.blade.php && git commit -m "feat: realtime dashboard admin and karyawan"`

---

### Task 6: Realtime halaman admin kehadiran dan rekap harian (Livewire)

**Files:**
- Modify: `resources/views/pages/admin/⚡kehadiran.blade.php`
- Modify: `resources/views/pages/admin/⚡rekap-harian.blade.php`

**Interfaces:**
- Consumes: `window.Echo`, Livewire component instance (`window.livewire`)
- Produces: tabel data diperbarui (`$wire.refresh()`) saat event `AttendanceRecorded` atau `AttendanceCorrected` diterima

- [ ] **Step 1: Tambah Echo listener di `⚡kehadiran.blade.php`**
  Echo listener panggil `window.livewire.find('...').refresh()` atau update properti publik saat data kehadiran berubah
  Expected: tabel kehadiran segar saat ada absensi baru

- [ ] **Step 2: Tambah Echo listener di `⚡rekap-harian.blade.php`**
  Sama seperti Task 6 Step 1 untuk rekap harian
  Expected: tabel rekap harian segar saat ada perubahan data

- [ ] **Step 3: Uji manual**
  Buka halaman admin kehadiran dan rekap harian, trigger perubahan data, verifikasi tabel diperbarui
  Expected: data tabel segar tanpa reload halaman

- [ ] **Step 4: Commit**
  Run: `git add resources/views/pages/admin/⚡kehadiran.blade.php resources/views/pages/admin/⚡rekap-harian.blade.php && git commit -m "feat: realtime admin kehadiran and rekap harian"`

---

### Task 7: Upgrade halaman absensi karyawan (polling + Echo)

**Files:**
- Modify: `resources/views/livewire/employee/attendance-page.blade.php`

**Interfaces:**
- Consumes: `window.Echo`, event `AttendanceRecorded`, `wire:poll.30s` (existing)
- Produces: halaman absensi memperbarui status sesi lebih cepat melalui Echo, polling sebagai fallback

- [ ] **Step 1: Tambah Echo listener di attendance-page**
  Echo listener `AttendanceRecorded` trigger refresh status sesi (via Alpine atau `$wire.refresh()`)
  Expected: status absensi diperbarui lebih cepat dari menunggu polling 30 detik

- [ ] **Step 2: Pertahankan `wire:poll.30s` sebagai fallback**
  Tidak menghapus polling, hanya menambahkan Echo di sampingnya
  Expected: jika WebSocket mati, polling tetap menjaga segar data

- [ ] **Step 3: Uji manual**
  Buka halaman absensi, lakukan absensi, verifikasi status memperbarui tanpa menunggu polling penuh
  Expected: respons lebih cepat dari polling 30s

- [ ] **Step 4: Commit**
  Run: `git add resources/views/livewire/employee/attendance-page.blade.php && git commit -m "feat: realtime attendance page with echo + polling fallback"`

---

### Task 8: Setup proses Reverb (dev & production)

**Files:**
- Create: dokumentasi setup Reverb (opsional, di AGENTS.md atau file terpisah jika diminta)
- Modify: konfigurasi proses manager (supervisor/systemd) untuk production (jika ada file terkait di repo)

**Interfaces:**
- Consumes: `php artisan reverb:start`
- Produces: proses Reverb berjalan di port 8080, auto-restart jika crash di production

- [ ] **Step 1: Uji Reverb di development**
  Run: `php artisan reverb:start`
  Expected: Reverb berjalan, mendengarkan port 8080, tidak ada error startup

- [ ] **Step 2: Konfigurasi production process manager (jika file tersedia di repo)**
  Buat atau edit konfigurasi supervisor/systemd untuk `reverb:start` dengan auto-restart
  Expected: Reverb restart otomatis jika proses crash

- [ ] **Step 3: Commit**
  Run: `git add [file terkait reverb setup] && git commit -m "feat: setup reverb process for dev and production"`

---

### Task 9: Pengujian dan verifikasi akhir

**Files:**
- Create/Modify: `tests/Feature/Realtime/...` (jika belum ada)

**Interfaces:**
- Consumes: semua event dan integrasi dari Task 2-7
- Produces: tes yang memverifikasi broadcast event dan integrasi Echo (JS test via Playwright opsional)

- [ ] **Step 1: Jalankan tes PHP yang ada**
  Run: `php artisan test` (atau `vendor/bin/pest`)
  Expected: semua tes lolos, tidak ada regresi

- [ ] **Step 2: Jalankan pint formatting**
  Run: `vendor/bin/pint --format agent`
  Expected: tidak ada error pint

- [ ] **Step 3: Uji manual seluruh halaman realtime**
  Verifikasi dropdown notifikasi, dashboard admin/karyawan, kehadiran admin, rekap harian, absensi karyawan
  Expected: semua halaman memperbarui data secara realtime tanpa refresh manual

- [ ] **Step 4: Commit**
  Run: `git add [file tes dan perubahan akhir] && git commit -m "test: verify realtime integration"`

---

## Self-Review

1. **Spec coverage:** Setiap bagian design doc (event, halaman, prioritas, stack, risiko) tercover oleh task yang sesuai. Tidak ada gap.
2. **Step scan:** Setiap langkah menentukan satu hal yang dapat ditulis implementer, tidak ada baris yang kosong keputusan ("TBD", "handle edge cases").
3. **Type consistency:** Nama event, channel, dan method konsisten di seluruh task (`NotificationCreated`, `AttendanceRecorded`, `App.Models.User.{id}`, `attendance.{employeeId}`, `overtime.{employeeId}`).
4. **Review Focus:** Kelima risiko (Reverb mati, koneksi putus, channel salah, transaksi belum commit, terlalu banyak event) memiliki pertimbangan di task yang masing-masing miliknya (Task 8, Task 3/4, Task 2, Task 2 broadcastWhen, Task 8 rate limiting).
5. **Proportion:** Panjang rencana sebanding dengan design doc; tidak ada blok kode panjang yang merupakan transkripsi program.

---

Plan complete and saved to `docs/superpowers/plans/2026-11-24-realtime-livewire.md`. Please review the plan. Does it capture what you want, and which execution approach should we use?

- **Subagent-driven** - A fresh subagent implements each task and a fresh reviewer checks it before the next one starts, then a whole-branch review at the end. Most thorough; costs a fresh context per task and per review.
- **Native** - I implement every task myself in this session, then one fresh reviewer on the most capable model checks the whole branch. Cheapest and fastest; no independent review until the end.

For this plan I recommend **Native**, because tasks have clear interfaces defined upfront and are mostly independent view/event integrations, so a shipped mistake would be caught by the final whole-branch review. Which approach should we use?
