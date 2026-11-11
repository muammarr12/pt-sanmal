# Plan Redesain UI/UX Komprehensif — SanMal (Modern Native Shell & Fluid Adaptive Workspaces)

> **Untuk Pelaksana / Junior Dev / AI Agent:** Rencana ini dirancang untuk **eksekusi Native** (langkah demi langkah secara langsung di sesi ini). Setiap task dirancang mandiri (*bite-sized*), dilengkapi target file spesifik, kode pengujian (TDD), instruksi implementasi terperinci, serta perintah verifikasi (Pest, Pint, dan Vite build). Ikuti checkbox (`- [ ]`) secara berurutan.

**Goal:** Mentransformasikan seluruh antarmuka SanMal menjadi sistem yang modern, bersih, profesional, non-template, dan ergonomis—dioptimalkan untuk pegawai mobile (Floating Dock navigasi, kartu absensi tactile, kalender absensi native tanpa Flatpickr) serta admin di laptop dan mobile (tabel responsif dengan frozen column, antrean tindakan operasional asimetris, dan dark mode yang elegan).

**Architecture:** Tailwind CSS 4 (`@theme`), Flux UI, Livewire 4 SFC/MFC, Alpine.js, dan semantic CSS tokens SanMal. Mengganti border kotak kaku 1px dengan bayangan bertingkat halus (*layered soft shadows*), palet Dark Mode *Deep Slate Navy* berlapis, dan navigasi adaptif per peran (Admin vs Employee).

**Tech Stack:** PHP 8.5 / Laravel 13, Livewire 4, Flux UI 2.20, Tailwind CSS 4, Vite Plus, Pest 5, Alpine.js.

**Spec:** [DESIGN.md](../../../DESIGN.md), [AGENTS.md](../../../AGENTS.md), [PAGE-ADOPTION-MATRIX.md](../../ui/PAGE-ADOPTION-MATRIX.md), dan [UX-CONTRACT.md](../../ui/UX-CONTRACT.md).

---

## Batasan Global (Global Constraints)
1. **Branch & Git:** Tetap di branch `feature/ui-foundation-standardization` (Umbrella PR #41). Dilarang membuat branch/worktree baru. Commit kecil, terfokus, dan deskriptif per task.
2. **Kontrak yang Dilindungi (DILARANG Diubah):**
   - Dilarang mengubah alur autentikasi/otorisasi (role, permissions, Fortify, middleware).
   - Dilarang mengubah logika bisnis, validasi controller/request, atau payload form.
   - Dilarang mengubah state Livewire (`wire:model.live`, public properties, lifecycle hooks, event listeners).
   - Rekaman kamera/GPS, watermark, audit trail, sesi jam kerja, dan data absensi operasional harus tetap berfungsi utuh; hanya perbaiki UI dan tata letak presentasinya.
3. **Bahasa Antarmuka:** 100% konsisten dalam **Bahasa Indonesia**.
4. **Dukungan Tema:** Wajib mendukung Light dan Dark mode secara proporsional menggunakan semantic tokens (tidak ada teks abu-abu di atas abu-abu gelap).
5. **Standar Pengujian Cepat:**
   - Pest test per task: `./vendor/bin/pest <path/ke/test>`
   - Pint linting: `composer lint:check` (atau perbaiki via `./vendor/bin/pint --repair <path>`)
   - Kompilasi Vite: `npm run build`

## Fokus Review & Kunci Kualitas
1. **Ergonomi Floating Island Mobile:** Jarak dock dari tepi bawah HP adalah `bottom-[calc(12px+env(safe-area-inset-bottom))]` untuk mencegah tabrakan dengan *gesture bar* atau 3-tombol HP. Konten halaman diberi ruang bawah `pb-28` agar tidak tertutup.
2. **Koreksi Dark Mode Elegan:** Menghilangkan *muddy blue* dan border kaku tebal. Menggunakan *Deep Slate Navy* (`#080D1A` page, `#0F172A` card, `#162234` elevated) dengan micro-border semi-transparan (`border-white/[0.08]`) untuk visual yang tenang dan mewah.
3. **Standardisasi Datepicker ke Flatpickr:** Semua input tanggal bawaan browser HTML (`type="date"`) di form & filter (permohonan cuti, izin, riwayat absensi, form proyek admin) dimigrasikan menggunakan komponen shared `x-ui.date-picker` (berbasis Flatpickr) dengan mode `single` atau `range` dan lokal Indonesia. Kalender strip mingguan di halaman absensi tetap menggunakan strip native Livewire.
4. **Ukuran Touch Target:** Tombol aksi utama mobile berukuran minimal 44px–48px dengan respon sentuh tactile (`active:scale-[0.98]`).
5. **Isolasi Scroll Tabel Admin:** Tabel data lebar pada `/admin/kehadiran` dan `/admin/rekap-harian` melakukan scroll horizontal secara internal tanpa menyebabkan *overflow* pada lebar dokumen/body. Kolom identitas pegawai tetap *sticky/frozen* di kiri.
6. **Aksesibilitas & Gerak:** Semua transisi mikro menghormati `prefers-reduced-motion: reduce`.

---

## Rincian Task Eksekusi

### Task 1: Fondasi Token Visual, Palet Dark Mode Baru, Layered Shadows, & Animasi Taktil

**Files:**
- Modify: `resources/css/app.css`
- Modify: `DESIGN.md`
- Test: `tests/Feature/UiTokensAndThemeTest.php`

**Interfaces:**
- Consumes: Tailwind v4 `@theme` configuration di `resources/css/app.css`.
- Produces: CSS utility tokens `--shadow-sanmal-card`, `--shadow-sanmal-hover`, `--shadow-sanmal-dock`, palet Dark Mode Deep Slate Navy (`--color-sanmal-surface-*-dark`), kelas `.sanmal-dock`, `.sanmal-press`, dan kurva transisi mikro.

- [ ] **Step 1: Tulis tes kontraktual untuk token CSS baru**
Buat `tests/Feature/UiTokensAndThemeTest.php`:
```php
<?php

use Tests\TestCase;

test('css contains layered shadows, mobile dock tokens, and modern deep slate dark palette', function () {
    $css = file_get_contents(resource_path('css/app.css'));
    expect($css)->toContain('--shadow-sanmal-card')
        ->toContain('--shadow-sanmal-hover')
        ->toContain('--shadow-sanmal-dock')
        ->toContain('--color-sanmal-surface-page-dark: #080d1a')
        ->toContain('--color-sanmal-surface-card-dark: #0f172a');
});
```

- [ ] **Step 2: Jalankan tes untuk memastikan gagal (RED)**
```bash
./vendor/bin/pest tests/Feature/UiTokensAndThemeTest.php
```
Ekspektasi: FAIL.

- [ ] **Step 3: Tambahkan token di `resources/css/app.css` dan perbarui `DESIGN.md`**
1. Di `resources/css/app.css` bagian `@theme`:
```css
    /* Refined Deep Slate Dark Mode Palette */
    --color-sanmal-surface-page-dark: #080d1a;
    --color-sanmal-surface-sidebar-dark: #0b1120;
    --color-sanmal-surface-primary-dark: #0f172a;
    --color-sanmal-surface-card-dark: #0f172a;
    --color-sanmal-surface-secondary-dark: #162234;
    --color-sanmal-surface-inset-dark: #162234;
    --color-sanmal-surface-elevated-dark: #1c2b42;
    --color-sanmal-border-dark: #1e2e44;

    /* Layered shadows for modern non-template surfaces */
    --shadow-sanmal-card: 0 2px 14px -3px rgba(14, 59, 107, 0.07), 0 1px 3px rgba(0, 0, 0, 0.04);
    --shadow-sanmal-hover: 0 10px 28px -4px rgba(14, 59, 107, 0.12), 0 2px 8px rgba(0, 0, 0, 0.06);
    --shadow-sanmal-dock: 0 12px 36px -6px rgba(14, 59, 107, 0.18), 0 4px 12px rgba(0, 0, 0, 0.08);
```
2. Tambahkan kelas utilitas tactile dan floating dock:
```css
/* Mobile floating island dock */
.sanmal-dock {
    box-shadow: var(--shadow-sanmal-dock);
    backdrop-filter: blur(16px);
    -webkit-backdrop-filter: blur(16px);
}

/* Tactile feedback micro-interaction */
.sanmal-press {
    transition: transform 150ms cubic-bezier(0.16, 1, 0.3, 1), box-shadow 150ms ease;
}
.sanmal-press:active {
    transform: scale(0.97);
}

@media (prefers-reduced-motion: reduce) {
    .sanmal-dock,
    .sanmal-dock *,
    .sanmal-press {
        transition-duration: 0.01ms !important;
        animation-duration: 0.01ms !important;
        transform: none !important;
    }
}
```
3. Perbarui `DESIGN.md` untuk mencatat palet Deep Slate Dark Mode dan utilitas taktil.

- [ ] **Step 4: Jalankan tes untuk memastikan lulus (GREEN)**
```bash
./vendor/bin/pest tests/Feature/UiTokensAndThemeTest.php
```
Ekspektasi: PASS.

- [ ] **Step 5: Format dan Commit**
```bash
./vendor/bin/pint --repair resources/css/app.css tests/Feature/UiTokensAndThemeTest.php
npm run build
git add resources/css/app.css DESIGN.md tests/Feature/UiTokensAndThemeTest.php
git commit -m "feat(ui): add layered shadows, tactile utility, and deep slate dark mode palette"
```

---

### Task 2: Implementasi Mobile Floating Island Dock (`x-ui.mobile-nav`)

**Files:**
- Create: `resources/views/components/ui/mobile-nav.blade.php`
- Modify: `resources/views/layouts/app/sidebar.blade.php`
- Modify: `resources/views/components/ui/page.blade.php` (menambahkan padding bottom `pb-28` khusus dialect employee di mobile)
- Test: `tests/Feature/EmployeeMobileNavigationTest.php`

**Interfaces:**
- Consumes: `$sidebarUser`, `$sidebarEmployee`, `$isManager`, nama-nama rute Laravel.
- Produces: Komponen Floating Island Dock navigasi melayang untuk pegawai pada layar `< 1024px` (`lg:hidden`).

- [ ] **Step 1: Tulis tes fitur navigasi mobile pegawai**
Buat `tests/Feature/EmployeeMobileNavigationTest.php`:
```php
<?php

use App\Models\User;
use Tests\TestCase;

test('employee mobile floating dock renders for authenticated employee', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
    $response->assertSee('data-test="employee-mobile-dock"', false);
    $response->assertSee(route('attendance'), false);
    $response->assertSee(route('attendance-history.index'), false);
    $response->assertSee(route('leave-requests.index'), false);
});
```

- [ ] **Step 2: Jalankan tes untuk memastikan gagal (RED)**
```bash
./vendor/bin/pest tests/Feature/EmployeeMobileNavigationTest.php
```
Ekspektasi: FAIL.

- [ ] **Step 3: Implementasikan `resources/views/components/ui/mobile-nav.blade.php`**
Struktur komponen:
- Wadah tetap di bawah: `fixed bottom-0 left-0 right-0 z-40 pointer-events-none flex justify-center px-4 pb-[calc(12px+env(safe-area-inset-bottom,0px))] lg:hidden`.
- Bilah dock melayang: `pointer-events-auto flex items-center justify-between w-full max-w-sm h-16 px-3 rounded-full bg-white/95 dark:bg-sanmal-surface-primary-dark/95 backdrop-blur-md shadow-[var(--shadow-sanmal-dock)] border border-sanmal-border/40 dark:border-sanmal-border-dark/60`.
- 5 Item Navigasi:
  1. **Beranda**: ikon `home`, label "Beranda", link `route('dashboard')`.
  2. **Riwayat**: ikon `calendar`, label "Riwayat", link `route('attendance-history.index')`.
  3. **Absensi (Hero Action Center)**: Tombol melingkar `size-12 -mt-5 rounded-full bg-sanmal-brand-blue text-white shadow-lg flex flex-col items-center justify-center hover:scale-105 active:scale-95 transition-transform`, link `route('attendance')`.
  4. **Pengajuan**: ikon `clipboard-document-list`, label "Pengajuan", link `route('leave-requests.index')`.
  5. **Profil**: ikon `user-circle`, label "Profil", link `route('profile.edit')`.
- Integrasikan ke dalam `resources/views/layouts/app/sidebar.blade.php` sebelum tag penutup `</body>`.

- [ ] **Step 4: Jalankan tes untuk memastikan lulus (GREEN)**
```bash
./vendor/bin/pest tests/Feature/EmployeeMobileNavigationTest.php
```
Ekspektasi: PASS.

- [ ] **Step 5: Format dan Commit**
```bash
./vendor/bin/pint --repair resources/views/components/ui/mobile-nav.blade.php resources/views/layouts/app/sidebar.blade.php resources/views/components/ui/page.blade.php tests/Feature/EmployeeMobileNavigationTest.php
npm run build
git add resources/views/components/ui/mobile-nav.blade.php resources/views/layouts/app/sidebar.blade.php resources/views/components/ui/page.blade.php tests/Feature/EmployeeMobileNavigationTest.php
git commit -m "feat(ui): add mobile floating island dock for employee navigation"
```

---

### Task 3: Migrasi Seluruh Input Tanggal HTML Default ke Shared Flatpickr (`x-ui.date-picker`) & Penyempurnaan Halaman Absensi

**Files:**
- Modify: `resources/views/pages/employee/leave-requests/index.blade.php` (ganti `input type="date"` ke range `x-ui.date-picker`)
- Modify: `resources/views/pages/employee/leave-requests/create.blade.php` (ganti `input type="date"` ke `x-ui.date-picker`)
- Modify: `resources/views/pages/employee/attendance-history/index.blade.php` (ganti `input type="date"` ke range `x-ui.date-picker`)
- Modify: `resources/views/pages/admin/projects/_form.blade.php` (ganti `input type="date"` ke `x-ui.date-picker`)
- Modify: `resources/views/components/admin/date-calendar-filter.blade.php` (ganti `input type="date"` ke `x-ui.date-picker`)
- Modify: `resources/views/pages/employee/⚡attendance.blade.php` (elevasi visual layout kartu kamera & tombol absensi)
- Test: `tests/Feature/DatePickerAdoptionTest.php`

**Interfaces:**
- Consumes: Komponen canonical `x-ui.date-picker` (`single` dan `range` mode), format tanggal `Y-m-d` backend, display lokal Indonesia (`j F Y` / `sampai`).
- Produces: Seluruh input tanggal form & filter di aplikasi menggunakan Flatpickr terstandarisasi yang konsisten di Light & Dark mode (tidak ada lagi browser native `type="date"` yang kaku).

- [ ] **Step 1: Tulis tes kontraktual adopsi Flatpickr di seluruh form & filter**
Buat `tests/Feature/DatePickerAdoptionTest.php`:
```php
<?php

use App\Models\User;
use Tests\TestCase;

test('employee leave and history views use shared flatpickr datepicker instead of raw date inputs', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    // Form permohonan cuti/izin
    $responseCreate = $this->get(route('leave-requests.create'));
    $responseCreate->assertOk();
    $responseCreate->assertDontSee('type="date"');
    $responseCreate->assertSee('data-date-picker-root', false);

    // Riwayat absensi
    $responseHistory = $this->get(route('attendance-history.index'));
    $responseHistory->assertOk();
    $responseHistory->assertDontSee('type="date"');
    $responseHistory->assertSee('data-date-picker-root', false);
});
```

- [ ] **Step 2: Jalankan tes untuk memastikan gagal (RED)**
```bash
./vendor/bin/pest tests/Feature/DatePickerAdoptionTest.php
```
Ekspektasi: FAIL (karena masih ada `type="date"`).

- [ ] **Step 3: Migrasikan seluruh input tanggal HTML default ke `x-ui.date-picker`**
1. **Di `leave-requests/create.blade.php`**: Ganti dua input native `start_date` dan `end_date` dengan `<x-ui.date-picker mode="single" ...>` atau range field yang rapi.
2. **Di `leave-requests/index.blade.php`**: Ganti filter tanggal dengan `<x-ui.date-picker mode="range" name="start_date" end-name="end_date" ...>`.
3. **Di `attendance-history/index.blade.php`**: Ganti input tanggal awal & akhir menjadi satu input range Flatpickr yang ringkas.
4. **Di `admin/projects/_form.blade.php`**: Ganti field tanggal mulai & selesai proyek ke `<x-ui.date-picker>`.
5. **Di `admin/date-calendar-filter.blade.php`**: Ganti fallback native date input ke canonical `x-ui.date-picker`.
6. **Di `pages/employee/⚡attendance.blade.php`**:
   - Pertahankan kalender mingguan Livewire native (Week Date Strip).
   - Rapikan tata letak kartu kamera, status shift, dan perbesar tombol Clock In / Out (`min-h-12 w-full sm:w-auto px-8 rounded-xl font-semibold`).

- [ ] **Step 4: Jalankan tes untuk memastikan lulus (GREEN)**
```bash
./vendor/bin/pest tests/Feature/DatePickerAdoptionTest.php
```
Ekspektasi: PASS.

- [ ] **Step 5: Format dan Commit**
```bash
./vendor/bin/pint --repair resources/views/pages/employee/ resources/views/pages/admin/ resources/views/components/admin/ tests/Feature/DatePickerAdoptionTest.php
npm run build
git add resources/views/pages/employee/ resources/views/pages/admin/ resources/views/components/admin/ tests/Feature/DatePickerAdoptionTest.php
git commit -m "feat(ui): migrate all raw html date inputs to shared flatpickr datepicker"
```

---

### Task 4: Redesain Beranda Pegawai (Live Attendance Hero Card & Metrik Asimetris)

**Files:**
- Modify: `resources/views/pages/dashboard.blade.php` (bagian employee)
- Modify: `resources/views/components/employee/identity-header.blade.php`
- Modify: `resources/views/components/dashboard/action-card.blade.php`
- Test: `tests/Feature/EmployeeDashboardUiTest.php`

**Interfaces:**
- Consumes: `$employeeDashboard`, `$todayStatus`, `$statusPresentation`, `$monthly`, `$pending`.
- Produces: Kartu hero status absensi hari ini dengan tombol pintas Clock In/Out, metrik bulanan asimetris, dan rincian pengajuan yang lega.

- [ ] **Step 1: Tulis tes fitur Beranda Pegawai**
Buat `tests/Feature/EmployeeDashboardUiTest.php`:
```php
<?php

use App\Models\User;
use Tests\TestCase;

test('employee dashboard displays live attendance hero card with punch shortcut and monthly metrics', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
    $response->assertSee('data-test="employee-attendance-hero"', false);
    $response->assertSee(__('Status absensi hari ini'));
    $response->assertSee(__('Ringkasan bulan ini'));
});
```

- [ ] **Step 2: Jalankan tes untuk memastikan gagal (RED)**
```bash
./vendor/bin/pest tests/Feature/EmployeeDashboardUiTest.php
```
Ekspektasi: FAIL.

- [ ] **Step 3: Refaktor bagian pegawai pada `dashboard.blade.php`**
- **Hero Card**: Berikan tanda visual status kerja saat ini (misal titik pulsasi hijau jika sedang aktif bekerja). Tampilkan jam masuk dan jam pulang berdampingan dengan angka berukuran besar (`sanmal-numeric text-2xl sm:text-3xl font-semibold`). Tambahkan tombol pintas langsung ke halaman absensi dengan ukuran target sentuh nyaman (`min-h-12`).
- **Ringkasan Bulan Ini**: Ubah 4 kartu statistik menjadi kartu berlatar gradien halus/tint permukaan dengan ikon tematik, menggantikan garis pembagi abu-abu kaku.
- **Pengajuan Saya**: Tata letak grid kartu status pengajuan (koreksi, lembur, izin) dengan badge indikator jumlah yang menarik.

- [ ] **Step 4: Jalankan tes untuk memastikan lulus (GREEN)**
```bash
./vendor/bin/pest tests/Feature/EmployeeDashboardUiTest.php
```
Ekspektasi: PASS.

- [ ] **Step 5: Format dan Commit**
```bash
./vendor/bin/pint --repair resources/views/pages/dashboard.blade.php resources/views/components/employee/identity-header.blade.php resources/views/components/dashboard/action-card.blade.php tests/Feature/EmployeeDashboardUiTest.php
npm run build
git add resources/views/pages/dashboard.blade.php resources/views/components/employee/identity-header.blade.php resources/views/components/dashboard/action-card.blade.php tests/Feature/EmployeeDashboardUiTest.php
git commit -m "feat(ui): redesign employee dashboard with live hero card and tactile metrics"
```

---

### Task 5: Redesain Halaman Riwayat & Pengajuan Pegawai

**Files:**
- Modify: `resources/views/pages/employee/attendance-history/index.blade.php`
- Modify: `resources/views/pages/employee/leave-requests/index.blade.php`
- Modify: `resources/views/pages/employee/overtime-requests/index.blade.php`
- Modify: `resources/views/pages/employee/attendance-corrections/index.blade.php`
- Test: `tests/Feature/EmployeeWorkflowPagesTest.php`

**Interfaces:**
- Consumes: Data riwayat dan pengajuan mandiri pegawai.
- Produces: Tampilan riwayat bergaya daftar kartu mobile yang nyaman dibaca dengan status badge yang jelas.

- [ ] **Step 1: Tulis tes kontraktual halaman alur kerja pegawai**
Buat `tests/Feature/EmployeeWorkflowPagesTest.php` yang memverifikasi rute riwayat, izin, lembur, dan koreksi dapat diakses dan merender kontainer dengan benar.

- [ ] **Step 2: Jalankan tes untuk memastikan lulus/teridentifikasi**
```bash
./vendor/bin/pest tests/Feature/EmployeeWorkflowPagesTest.php
```

- [ ] **Step 3: Perbaiki komposisi visual halaman-halaman tersebut**
- Ubah tabel kaku pada mobile menjadi susunan kartu daftar catatan (`card list`) dengan hierarki teks yang jelas: tanggal tebal, jam masuk/pulang, durasi, dan badge status di kanan atas.
- Sediakan tombol filter periode yang mudah di-tap di layar ponsel.
- Pastikan jarak bawah mengakomodasi floating dock (`pb-28`).

- [ ] **Step 4: Jalankan tes untuk verifikasi**
```bash
./vendor/bin/pest tests/Feature/EmployeeWorkflowPagesTest.php
```
Ekspektasi: PASS.

- [ ] **Step 5: Format dan Commit**
```bash
./vendor/bin/pint --repair resources/views/pages/employee/ tests/Feature/EmployeeWorkflowPagesTest.php
npm run build
git add resources/views/pages/employee/ tests/Feature/EmployeeWorkflowPagesTest.php
git commit -m "feat(ui): refine employee history and request pages with responsive mobile card layouts"
```

---

### Task 6: Redesain Dashboard Admin (Ringkasan Operasional & Antrean Tindakan)

**Files:**
- Modify: `resources/views/pages/dashboard.blade.php` (bagian admin/manager)
- Modify: `resources/views/components/dashboard/stat-card.blade.php`
- Test: `tests/Feature/AdminDashboardUiTest.php`

**Interfaces:**
- Consumes: `$presentToday`, `$activeEmployees`, `$incompleteToday`, `$needsReviewToday`, `$noRecordToday`, `$pendingLeave`, `$pendingOvertime`.
- Produces: Tampilan dashboard operasional admin dengan hierarki data rasio kehadiran dan kartu antrean tindakan interaktif.

- [ ] **Step 1: Tulis tes fitur Dashboard Admin**
Buat `tests/Feature/AdminDashboardUiTest.php`:
```php
<?php

use App\Models\User;
use Tests\TestCase;

test('admin dashboard renders operational overview and triage queue', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
    $response->assertSee('data-test="admin-operational-hero"', false);
    $response->assertSee(__('Antrean tindakan'));
});
```

- [ ] **Step 2: Jalankan tes untuk memastikan gagal (RED)**
```bash
./vendor/bin/pest tests/Feature/AdminDashboardUiTest.php
```
Ekspektasi: FAIL.

- [ ] **Step 3: Implementasikan redesain bagian admin di `dashboard.blade.php`**
- Ganti `divide-x divide-sanmal-border` dengan kartu mini bersudut halus (*soft rounded chips*) untuk status "Belum lengkap" (amber), "Perlu ditinjau" (rose), dan "Belum ada catatan" (slate/neutral).
- Buat kartu "Antrean Tindakan" memiliki efek hover interaktif (`hover:shadow-sanmal-hover hover:-translate-y-0.5 transition-all`) dengan badge angka tebal dan jelas.
- Daftar aktivitas terbaru: gunakan avatar bundar yang bersih, tag arah absensi (panah masuk vs panah keluar), dan format waktu tabular.

- [ ] **Step 4: Jalankan tes untuk memastikan lulus (GREEN)**
```bash
./vendor/bin/pest tests/Feature/AdminDashboardUiTest.php
```
Ekspektasi: PASS.

- [ ] **Step 5: Format dan Commit**
```bash
./vendor/bin/pint --repair resources/views/pages/dashboard.blade.php resources/views/components/dashboard/stat-card.blade.php tests/Feature/AdminDashboardUiTest.php
npm run build
git add resources/views/pages/dashboard.blade.php resources/views/components/dashboard/stat-card.blade.php tests/Feature/AdminDashboardUiTest.php
git commit -m "feat(ui): elevate admin dashboard with operational triage and refined telemetry"
```

---

### Task 7: Redesain Tabel Admin Kehadiran & Rekap Harian (Sticky Column & Pill Filters)

**Files:**
- Modify: `resources/views/pages/admin/⚡kehadiran.blade.php`
- Modify: `resources/views/pages/admin/⚡daily-attendance.blade.php`
- Modify: `resources/views/components/admin/attendance-filters.blade.php`
- Test: `tests/Feature/AdminAttendancePageTest.php`

**Interfaces:**
- Consumes: Livewire data kehadiran, filter tanggal/proyek/klien.
- Produces: Wadah tabel responsif dengan kolom nama/foto pegawai yang tetap *sticky/frozen* saat digeser ke samping di ponsel, filter pil taktil dengan titik aktif, dan tanpa kebocoran overflow horizontal.

- [ ] **Step 1: Tulis tes fitur tabel kehadiran admin responsif**
Pastikan ada assertion untuk pembungkus tabel responsif di `tests/Feature/AdminAttendancePageTest.php`:
```php
$response->assertSee('data-test="attendance-table-container"', false);
```

- [ ] **Step 2: Jalankan tes untuk memverifikasi**
```bash
./vendor/bin/pest tests/Feature/AdminAttendancePageTest.php
```

- [ ] **Step 3: Terapkan tata letak responsif tabel dan filter**
- Bungkus tabel dalam kontainer scroll mandiri: `overflow-x-auto [scrollbar-width:thin] rounded-2xl bg-sanmal-surface-card shadow-sanmal-card`.
- Buat sel nama/foto pegawai tetap terlihat di sebelah kiri pada layar kecil (`sticky left-0 z-10 bg-inherit`).
- Rapikan tombol aksi baris tabel (*Lihat Foto*, *Detail*) agar mudah disentuh pada layar ponsel (`min-h-10 px-3`).
- Sempurnakan filter pill status cepat agar memiliki indikator visual yang jelas saat aktif.

- [ ] **Step 4: Jalankan tes untuk memastikan lulus (GREEN)**
```bash
./vendor/bin/pest tests/Feature/AdminAttendancePageTest.php
```
Ekspektasi: PASS.

- [ ] **Step 5: Format dan Commit**
```bash
./vendor/bin/pint --repair resources/views/pages/admin/⚡kehadiran.blade.php resources/views/pages/admin/⚡daily-attendance.blade.php resources/views/components/admin/attendance-filters.blade.php tests/Feature/AdminAttendancePageTest.php
npm run build
git add resources/views/pages/admin/⚡kehadiran.blade.php resources/views/pages/admin/⚡daily-attendance.blade.php resources/views/components/admin/attendance-filters.blade.php tests/Feature/AdminAttendancePageTest.php
git commit -m "feat(ui): add sticky mobile columns and tactile filters to admin attendance tables"
```

---

### Task 8: Standarisasi Tampilan Data Master Admin & Audit Log

**Files:**
- Modify: `resources/views/pages/admin/clients/index.blade.php`
- Modify: `resources/views/pages/admin/projects/index.blade.php`
- Modify: `resources/views/pages/admin/employees/index.blade.php`
- Modify: `resources/views/pages/admin/audit-logs/index.blade.php`
- Modify: `resources/views/pages/admin/leave-requests/index.blade.php`
- Modify: `resources/views/pages/admin/overtime-requests/index.blade.php`
- Modify: `resources/views/pages/admin/attendance-corrections/index.blade.php`
- Test: `tests/Feature/AdminResourcePagesTest.php`

**Interfaces:**
- Consumes: Eloquent paginators untuk klien, proyek, pegawai, audit log, permohonan.
- Produces: Halaman manajemen data yang rapi, tombol aksi nyaman, form filter adaptif, dan layout kartu/tabel yang harmonis.

- [ ] **Step 1: Tulis tes kontraktual untuk halaman-halaman master admin**
Buat `tests/Feature/AdminResourcePagesTest.php` yang memeriksa status 200 untuk seluruh rute admin data master.

- [ ] **Step 2: Jalankan tes untuk verifikasi**
```bash
./vendor/bin/pest tests/Feature/AdminResourcePagesTest.php
```

- [ ] **Step 3: Harmonisasi visual antarmuka data master**
- Standarisasi header halaman: judul tebal, deskripsi jelas, dan tombol aksi utama (misal: "Tambah Pegawai", "Tambah Klien") dengan warna Brand Blue yang konsisten.
- Hilangkan sisa-sisa border kaku pada form pencarian dan tabel daftar.
- Berikan ruang sentuh minimal 44px pada pagination dan tombol aksi (*Edit*, *Hapus*, *Detail*).

- [ ] **Step 4: Jalankan tes untuk memastikan lulus (GREEN)**
```bash
./vendor/bin/pest tests/Feature/AdminResourcePagesTest.php
```
Ekspektasi: PASS.

- [ ] **Step 5: Format dan Commit**
```bash
./vendor/bin/pint --repair resources/views/pages/admin/ tests/Feature/AdminResourcePagesTest.php
npm run build
git add resources/views/pages/admin/ tests/Feature/AdminResourcePagesTest.php
git commit -m "feat(ui): standardize admin master data and audit log surfaces"
```

---

### Task 9: Lokalisasi Penuh & Redesain Halaman Autentikasi (Login & Reset Password)

**Files:**
- Modify: `resources/views/pages/auth/login.blade.php`
- Modify: `resources/views/pages/auth/forgot-password.blade.php`
- Modify: `resources/views/pages/auth/reset-password.blade.php`
- Modify: `resources/views/components/auth-header.blade.php`
- Test: `tests/Feature/AuthUiTest.php`

**Interfaces:**
- Consumes: Fortify auth views.
- Produces: Tampilan autentikasi elegan dengan bayangan lembut, logo SanMal yang proporsional, serta teks 100% Bahasa Indonesia.

- [ ] **Step 1: Tulis tes lokalisasi Bahasa Indonesia untuk Auth**
Buat `tests/Feature/AuthUiTest.php`:
```php
<?php

use Tests\TestCase;

test('login page is fully localized to indonesian and uses modern card shell', function () {
    $response = $this->get(route('login'));
    $response->assertOk();
    $response->assertSee('Masuk ke akun Anda');
    $response->assertSee('Ingat saya');
    $response->assertSee('Masuk');
    $response->assertDontSee('Log in to your account');
    $response->assertDontSee('Enter your email and password below to log in');
});
```

- [ ] **Step 2: Jalankan tes untuk memastikan gagal (RED)**
```bash
./vendor/bin/pest tests/Feature/AuthUiTest.php
```
Ekspektasi: FAIL.

- [ ] **Step 3: Perbarui template Auth**
- Terjemahkan seluruh string antarmuka ke Bahasa Indonesia yang lugas dan profesional:
  - "Log in to your account" $\rightarrow$ "Masuk ke Akun Anda"
  - "Enter your email and password below to log in" $\rightarrow$ "Masukkan alamat email dan kata sandi Anda untuk melanjutkan"
  - "Email address" $\rightarrow$ "Alamat email"
  - "Remember me" $\rightarrow$ "Ingat saya di perangkat ini"
  - "Log in" button $\rightarrow$ "Masuk"
  - "Forgot password" $\rightarrow$ "Lupa kata sandi?"
- Bingkai form menggunakan `shadow-sanmal-dock rounded-3xl bg-sanmal-surface-card p-6 sm:p-8` dengan efek ambient lighting halus.
- Tombol input dan submit dibuat tinggi 48px (`h-12`) agar sangat nyaman diketik di ponsel.

- [ ] **Step 4: Jalankan tes untuk memastikan lulus (GREEN)**
```bash
./vendor/bin/pest tests/Feature/AuthUiTest.php
```
Ekspektasi: PASS.

- [ ] **Step 5: Format dan Commit**
```bash
./vendor/bin/pint --repair resources/views/pages/auth/ resources/views/components/auth-header.blade.php tests/Feature/AuthUiTest.php
npm run build
git add resources/views/pages/auth/ resources/views/components/auth-header.blade.php tests/Feature/AuthUiTest.php
git commit -m "feat(ui): localize auth pages to indonesian with modern elevated card shell"
```

---

### Task 10: Verifikasi Menyeluruh, Audit Browser, & Sinkronisasi Dokumentasi

**Files:**
- Inspect: Seluruh file Blade dan stylesheet yang diubah.
- Update: `docs/ui/PAGE-ADOPTION-MATRIX.md` (mengubah status Visual/layout refinement menjadi `refined` bertahap).
- Test: Seluruh suite pengujian terkait UI.

- [ ] **Step 1: Jalankan pengujian menyeluruh Pint (Formatting)**
```bash
composer lint:check
```
Ekspektasi: PASS (`{"tool":"pint","result":"passed"}`).

- [ ] **Step 2: Jalankan kompilasi final aset Vite**
```bash
npm run build
```
Ekspektasi: PASS tanpa warning CSS/JS.

- [ ] **Step 3: Jalankan seluruh suite tes fitur UI yang telah dibuat**
```bash
./vendor/bin/pest tests/Feature/UiTokensAndThemeTest.php tests/Feature/EmployeeMobileNavigationTest.php tests/Feature/DatePickerAdoptionTest.php tests/Feature/EmployeeDashboardUiTest.php tests/Feature/EmployeeWorkflowPagesTest.php tests/Feature/AdminDashboardUiTest.php tests/Feature/AdminAttendancePageTest.php tests/Feature/AdminResourcePagesTest.php tests/Feature/AuthUiTest.php
```
Ekspektasi: SEMUA LULUS (GREEN).

- [ ] **Step 4: Verifikasi visual via Browser Subagent**
- Buka dan ambil snapshot browser pada resolusi Mobile (375px/390px) dan Desktop (1280px) untuk memeriksa Floating Dock, Hero Card Absensi, dan Tabel Admin.

- [ ] **Step 5: Update ledger dokumen dan commit penutup**
Perbarui status baris di `docs/ui/PAGE-ADOPTION-MATRIX.md`.
```bash
git add docs/ui/PAGE-ADOPTION-MATRIX.md
git commit -m "docs(ui): update page adoption matrix to refined for completed routes"
```
