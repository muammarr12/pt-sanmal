# Plan: Audit & Redesign Halaman `admin.pengajuan` (+ Mockup)

## Goal
Audit halaman `admin.pengajuan` yang sudah ada (Livewire + Blade), hasilkan saran design dengan mockup HTML untuk halaman admin tersebut, dan siapkan rencana implementasi ulang view-nya agar konsisten dengan design system SanMal + mode Operate (impeccable) — filter, metrik, tabel sortable, tab non-pill, dan tombol "Buka detail" yang sudah benar.

## Current context / assumptions

Stack terpasang (tidak perlu ditambah dependensi): PHP 8.5, Laravel 13.40, Livewire 4, Flux 2, Tailwind 4, Blade, maatwebsite/excel untuk export.

File yang terlibat (sudah ada semua):
- `app/Livewire/Admin/AdminPengajuan.php` — component lengkap: properti `#[Url]` (tab, status, from, to, leave_type_id, sort_by, sort_direction), draft filters, `applyFilters()`, `resetFilters()`, `sortBy()`, computed `items()`, `metrics()`, `leaveTypes()`, `exportOptions()`, `activeFilterSummary()`, pagination 20, otorisasi Admin/Superadmin via `abort_unless(..., 403)`.
- `resources/views/livewire/admin/pengajuan/index.blade.php` — view index (304 baris): page-header + export button, 4 kartu metrik `x-ui.metric`, filter-panel collapsible dengan rentang tanggal + status + jenis cuti (hanya tab permohonan), tab list non-pill, kartu mobile per item, `flux:table` sortable desktop, pagination, empty state per tab.
- `resources/views/livewire/admin/pengajuan/show/{permohonan,lembur,koreksi-absensi,reset-password}.blade.php` — halaman show per type (delegasi ke controller masing-masing, sudah ada route `admin.pengajuan.show` di `routes/web.php:147`).
- `routes/web.php:144` — `Route::livewire('pengajuan', AdminPengajuan::class)->name('pengajuan')`; export di `:145`; show/decide/attachment di `:147`–`:212`.
- `tests/Feature/Admin/PengajuanLivewireTest.php` — 10 test (mount, 4 tab, status filter via URL, export button, sort arrow, setStatus, reset-password filter, sort by employee name, unknown sort fallback).
- Spec dan rencana lama: `docs/superpowers/specs/2026-11-24-admin-pengajuan-design-improvement-design.md`, `docs/superpowers/plans/2026-11-24-admin-pengajuan-design-improvement.md`.
- Tidak ada `PRODUCT.md` dan tidak ada `DESIGN.md` di root project; tidak ada direktori `.ai/rules`.

Temuan audit kode yang ada (dasar saran desain):
1. View duplikasi logika hitungan "filter aktif" (`@php` baris 25–40) padahal component sudah menyediakan `$this->activeFilterSummary()` (baris 213–230 component). → Pakai computed dari component, hapus `@php` di view.
2. Tombol filter cepat status pakai `!rounded-full` (pill) — bentrok dengan prinsip "tidak ada pill style" yang berlaku untuk tab; sebaiknya bentuk non-pill konsisten dengan tab list.
3. Data dirender dua kali dengan logika format tanggal yang duplikat: kartu mobile (`@forelse` baris 137–187) dan baris tabel `flux:table` (baris 231–295).
4. Metrik "Menunggu" menggunakan `pending_global` (di luar filter), hint-nya konsisten dengan spec ("Semua antrean, di luar filter dan periode") — biarkan, hanya periksa saat implementasi ulang.
5. Tab href già mempertahankan query string via `request()->except(['page', 'tab'])` — baik, jaga.
6. `x-admin.request-status-badge` dan `flux:table.sortable` sudah dipakai — pertahankan.

Environment catatan: `php` belum ada di PATH di session ini. Composer/PHP ada di `~/.config/herd-lite/bin/`. Implementer perlu `export PATH="$HOME/.config/herd-lite/bin:$PATH"` sebelum menjalankan perintah PHP/Pest/Pint.

Mode desain (impeccable): **Operate** (halaman admin, visitor menyelesaikan tugas). Aturan mode Operate: dunia visual hanya menyumbang type, palet, densitas, dan satu signature move; navigasi dan kontrol tetap standar web (tombol, tab, input, tabel sortable).

## Architecture / proposed approach

1. Jalankan `impeccable detect` (CLI scan) pada file Blade dan component yang terkait sebagai bukti teknis audit, lalu tulis catatan revisi visual yang diusulkan (ringkas, dalam plan ini atau sebagai catatan terpisah).
2. Jalankan `impeccable concept-seed --scope surface --mode operate` untuk mencari arahan visual (world) dan bentuk halaman, simpan surface brief + direction contract di project (contoh di `.impeccable/surfaces/admin-pengajuan.md` atau diikuti sesuai output script).
3. Buat mockup HTML statis (Tailwind via CDN) yang mewujudkan arahan terpilih: header dengan aksi Ekspor, 4 kartu metrik, panel filter (rentang tanggal, status, jenis cuti), tab list non-pill, tabel sortable desktop, kartu mobile, empty state, tombol "Buka detail". Mockup divalidasi visual sebelum disalin ke Blade.
4. Implementasi ulang `resources/views/livewire/admin/pengajuan/index.blade.php` sesuai mockup + direction contract, pakai komponen yang sudah ada (`x-ui.metric`, `x-ui.export-button`, `x-admin.filter-panel`, `flux:table`, `x-admin.request-status-badge`, `x-ui.card`, `x-ui.empty-state`).
5. Tambah/perbaiki test Pest (TDD: failing → implement → pass → commit), run Pint, jalankan seluruh suite pengajuan, commit.

## Step-by-step tasks

### Task 1: Persiapkan environment dan jalankan baseline test
Buka terminal di root project (`/home/ammar/Projects/pt-sanmal`).

```bash
export PATH="$HOME/.config/herd-lite/bin:$PATH"
vendor/bin/pest tests/Feature/Admin/PengajuanLivewireTest.php --compact
```

Expected output (verifikasi): Pest melaporkan `Tests:  10 passed` (satu per blok `it()` dalam file). Jika ada yang gagal, catat nama test yang gagal sebagai risiko sebelum melanjutkan ke task berikutnya. Jika `vendor/bin/pest` tidak ditemukan, jalankan `composer install` dulu (butuh persetujuan user karena mengubah dependensi/vendor).

### Task 2: Verifikasi tampilan yang ada (audit visual)
Buka `resources/views/livewire/admin/pengajuan/index.blade.php` dan `app/Livewire/Admin/AdminPengajuan.php` secara utuh. Catat kembali:
- Apakah `activeFilterSummary()` sudah dipakai di view, atau masih ada `@php` duplikat.
- Apakah tombol status masih pakai `rounded-full` (pill).
- Apakah render mobile dan desktop duplikat logika tanggal.

Tidak ada perubahan kode di task ini — hanya catatan temuan untuk dijadikan acuan desain baru. Catat temuan di scratchpad atau komentar pada tugas berikutnya.

### Task 3: Jalankan `impeccable detect` sebagai bukti audit teknis
Di root project:

```bash
.hermes/skills/impeccable/scripts/impeccable detect --json resources/views/livewire/admin/pengajuan/index.blade.php app/Livewire/Admin/AdminPengajuan.php resources/views/livewire/admin/pengajuan/show/
```

Expected output: JSON dengan daftar findings (atau kosong / exit code 2 jika ada findings). Simpan output ke file untuk direferensi saat menulis saran desain:

```bash
.hermes/skills/impeccable/scripts/impeccable detect --json resources/views/livewire/admin/pengajuan/index.blade.php app/Livewire/Admin/AdminPengajuan.php > .hermes/cache/scratch/impeccable-detect-pengajuan.json
cat .hermes/cache/scratch/impeccable-detect-pengajuan.json
```

### Task 4: Konfirmasi scope desain dengan user (shape discovery)
Karena ini merupakan redestain halaman yang sudah berfungsi, pastikan dua hal sebelum menulis kode desain baru (tanyakan ke user, satu kalimat masing-masing):
1. Apakah cakupan hanya halaman index (`admin.pengajuan`) atau juga keempat halaman show per type (`show/permohonan`, `show/lembur`, `show/koreksi-absensi`, `show/reset-password`)?
2. Apakah implementasi view baru dilakukan sekarang, atau hanya mockup + saran desain untuk disetujui dulu?

Jawaban ini menentukan seberapa besar Task 6–8. Tandai sebagai "open questions" di bagian bawah plan ini juga.

### Task 5: Hasilkan arahan visual via impeccable concept-seed
Mode Operate. Di root project:

```bash
.hermes/skills/impeccable/scripts/impeccable concept-seed --scope surface --mode operate
```

Expected output: script mencetak tiga struktur (world candidate), MODE RULES block (Directions + Comps), dan PRESENTATION block (build path: biasanya code-led untuk Operate). Simpan arahan yang dipilih sebagai direction contract dengan enam blok (THESIS, OWN-WORLD, STORY, FIRST VIEWPORT, FORM, FINISH) di `resources/views/livewire/admin/pengajuan/DESIGN-BRIEF.md` (catatan untuk pengembang, tidak disajikan ke browser).

Jika user belum menyetujui arahan, hentikan di sini dan tunggu konfirmasi.

### Task 6: Buat mockup HTML halaman baru
Buat file baru: `mockups/admin-pengajuan-redesign.html` (root project). Isi: satu halaman statis dengan Tailwind dari CDN (`<script src="https://cdn.tailwindcss.com"></script>`) yang meniru komponen Laravel yang ada, dengan isi berikut:

Copy-pasteable code (contoh struktur mockup):

```html
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Daftar Pengajuan — Admin (mockup)</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <style>
    body { font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif; }
    .sanmal-brand { color: #2563eb; } /* biru aksi utama, sesuaikan dengan DESIGN.md SanMal */
    .tab-active { background: #2563eb; color: #ffffff; }
    .tab-inactive { border-color: #e5e7eb; color: #6b7280; }
    .tab-inactive:hover { border-color: #2563eb; color: #111827; }
    .badge { display: inline-flex; align-items: center; gap: 6px; padding: 2px 10px; border-radius: 6px; font-size: 12px; font-weight: 600; }
    .badge-pending { background: #fef3c7; color: #92400e; }
    .badge-approved { background: #d1fae5; color: #065f46; }
    .badge-rejected { background: #fee2e2; color: #991b1b; }
    .dot { width: 8px; height: 8px; border-radius: 9999px; }
    .dot-pending { background: #f59e0b; }
    .dot-approved { background: #10b981; }
    .dot-rejected { background: #ef4444; }
    .num { font-variant-numeric: tabular-nums; }
  </style>
</head>
<body class="bg-[#f3f4f6] text-[#111827]">
  <!-- Page header -->
  <header class="bg-white border-b border-[#e5e7eb] px-4 py-3">
    <div class="max-w-7xl mx-auto flex items-center justify-between">
      <div>
        <h1 class="text-lg font-semibold">Daftar Pengajuan</h1>
        <p class="text-sm text-[#6b7280]">Tinjau dan keputusan semua permohonan persetujuan dalam satu halaman.</p>
      </div>
      <div class="flex items-center gap-2">
        <button class="flex items-center gap-2 px-3 py-2 text-sm font-semibold text-white bg-[#2563eb] rounded border border-transparent hover:bg-[#1d4ed8]">Ekspor <span aria-hidden="true">⬍</span></button>
      </div>
    </div>
  </header>

  <div class="max-w-7xl mx-auto px-4 py-6">
    <!-- Flash message placeholder -->
    <div class="mb-4"></div>

    <!-- Metrik -->
    <section class="grid grid-cols-2 gap-2 sm:grid-cols-4 mb-6" aria-label="Ringkasan pengajuan">
      <div class="bg-white border border-[#e5e7eb] rounded-lg p-3">
        <p class="text-xs text-[#6b7280]">Total</p>
        <p class="text-base font-semibold text-[#111827] num" title="Semua antrean, di luar filter dan periode">124</p>
      </div>
      <div class="bg-white border border-[#e5e7eb] rounded-lg p-3">
        <p class="text-xs text-[#6b7280]">Menunggu</p>
        <p class="text-base font-semibold text-[#92400e] num" title="Semua antrean, di luar filter dan periode">18</p>
      </div>
      <div class="bg-white border border-[#e5e7eb] rounded-lg p-3">
        <p class="text-xs text-[#6b7280]">Disetujui</p>
        <p class="text-base font-semibold text-[#065f46] num" title="Jumlah sesuai filter dan periode">64</p>
      </div>
      <div class="bg-white border border-[#e5e7eb] rounded-lg p-3">
        <p class="text-xs text-[#6b7280]">Ditolak</p>
        <p class="text-base font-semibold text-[#991b1b] num" title="Jumlah sesuai filter dan periode">22</p>
      </div>
    </section>

    <!-- Panel filter (collapsible, draft + Terapkan + Reset) -->
    <div class="bg-white border border-[#e5e7eb] rounded-lg p-4 mb-6">
      <div class="flex items-center justify-between mb-3">
        <h2 class="text-sm font-semibold">Filter</h2>
        <button class="text-sm text-[#2563eb] hover:underline">1 filter aktif</button>
      </div>
      <form class="grid grid-cols-2 gap-4 sm:grid-cols-4 items-end">
        <div class="col-span-2 sm:col-span-1">
          <label class="block text-xs font-medium text-[#374151] mb-1">Rentang tanggal periode</label>
          <input type="date" class="w-full border border-[#e5e7eb] rounded-md px-3 py-2 text-sm focus:ring-2 focus:ring-[#2563eb]">
        </div>
        <div class="col-span-2 sm:col-span-1">
          <label class="block text-xs font-medium text-[#374151] mb-1">s/d</label>
          <input type="date" class="w-full border border-[#e5e7eb] rounded-md px-3 py-2 text-sm focus:ring-2 focus:ring-[#2563eb]">
        </div>
        <div class="col-span-2 sm:col-span-1">
          <label class="block text-xs font-medium text-[#374151] mb-1">Jenis cuti (hanya tab permohonan)</label>
          <select class="w-full border border-[#e5e7eb] rounded-md px-3 py-2 text-sm focus:ring-2 focus:ring-[#2563eb]">
            <option>Semua</option>
            <option>Cuti Tahunan</option>
            <option>Sakit</option>
            <option>Izin</option>
          </select>
        </div>
        <div class="col-span-2 sm:col-span-1 flex gap-2">
          <button type="button" class="flex-1 border border-[#e5e7eb] rounded-md px-3 py-2 text-sm font-medium text-[#374151] bg-white hover:bg-[#f9fafb]">Terapkan Filter</button>
          <button type="button" class="flex-1 border border-transparent rounded-md px-3 py-2 text-sm font-medium text-[#6b7280] hover:text-[#111827]">Reset filter</button>
        </div>
      </form>
      <!-- Filter cepat status, bentuk non-pill -->
      <div class="mt-4 flex flex-wrap gap-2" role="group" aria-label="Filter cepat status pengajuan">
        <button class="px-3 py-1.5 text-xs font-semibold border border-[#e5e7eb] rounded-md text-[#374151] bg-white hover:border-[#2563eb] hover:text-[#2563eb]">Semua</button>
        <button class="px-3 py-1.5 text-xs font-semibold border border-[#e5e7eb] rounded-md text-[#374151] bg-white hover:border-[#2563eb] hover:text-[#2563eb]" aria-pressed="true">Menunggu <span class="dot dot-pending" aria-hidden="true"></span></button>
        <button class="px-3 py-1.5 text-xs font-semibold border border-[#e5e7eb] rounded-md text-[#374151] bg-white hover:border-[#2563eb] hover:text-[#2563eb]">Disetujui <span class="dot dot-approved" aria-hidden="true"></span></button>
        <button class="px-3 py-1.5 text-xs font-semibold border border-[#e5e7eb] rounded-md text-[#374151] bg-white hover:border-[#2563eb] hover:text-[#2563eb]">Ditolak <span class="dot dot-rejected" aria-hidden="true"></span></button>
      </div>
    </div>

    <!-- Tab list (non-pill, sesuai design system SanMal) -->
    <div class="flex flex-wrap gap-2 mb-6" role="tablist" aria-label="Pilih jenis pengajuan">
      <a href="#" class="tab-active rounded-md px-3.5 py-2 text-sm font-semibold">Permohonan Cuti/Izin/Sakit</a>
      <a href="#" class="tab-inactive rounded-md px-3.5 py-2 text-sm font-semibold">Lembur</a>
      <a href="#" class="tab-inactive rounded-md px-3.5 py-2 text-sm font-semibold">Koreksi Absensi</a>
      <a href="#" class="tab-inactive rounded-md px-3.5 py-2 text-sm font-semibold">Permintaan Reset Password</a>
    </div>

    <!-- Desktop: tabel sortable -->
    <div class="hidden md:block overflow-hidden rounded-lg border border-[#e5e7eb] bg-white">
      <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
          <thead class="bg-[#f9fafb]">
            <tr>
              <th class="px-4 py-3 font-semibold text-[#6b7280] border-b border-[#e5e7eb]">Pegawai <span class="text-[#9ca3af]">↕</span></th>
              <th class="px-4 py-3 font-semibold text-[#6b7280] border-b border-[#e5e7eb]">Jenis / Detail</th>
              <th class="px-4 py-3 font-semibold text-[#6b7280] border-b border-[#e5e7eb] num">Periode</th>
              <th class="px-4 py-3 font-semibold text-[#6b7280] border-b border-[#e5e7eb] num">Diajukan <span class="text-[#9ca3af]">↕</span></th>
              <th class="px-4 py-3 font-semibold text-[#6b7280] border-b border-[#e5e7eb]">Status</th>
              <th class="px-4 py-3 font-semibold text-[#6b7280] border-b border-[#e5e7eb] text-right">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-[#e5e7eb]">
            <tr class="hover:bg-[#f9fafb]">
              <td class="px-4 py-3 font-medium text-[#111827"]>Andi Setiawan</td>
              <td class="px-4 py-3 text-[#6b7280]">Cuti Tahunan</td>
              <td class="px-4 py-3 text-[#6b7280] num">01/12/2026 – 05/12/2026</td>
              <td class="px-4 py-3 text-[#6b7280] num text-xs">25/11/2026 08:12</td>
              <td class="px-4 py-3"><span class="badge badge-pending"><span class="dot dot-pending" aria-hidden="true"></span>Menunggu</span></td>
              <td class="px-4 py-3 text-right"><a class="text-[#2563eb] text-sm font-medium hover:underline" href="#">Buka detail</a></td>
            </tr>
            <!-- ... lebih baris ... -->
          </tbody>
        </table>
      </div>
      <div class="border-t border-[#e5e7eb] px-4 py-3 flex items-center justify-between">
        <span class="text-xs text-[#6b7280]">1–20 dari 124</span>
        <div class="flex gap-1"></div> <!-- pagination -->
      </div>
    </div>

    <!-- Mobile: kartu per item -->
    <div class="md:hidden space-y-3">
      <article class="bg-white border border-[#e5e7eb] rounded-lg p-4">
        <div class="flex items-start justify-between gap-3">
          <div class="min-w-0">
            <h2 class="text-base font-semibold text-[#111827"]>Andi Setiawan</h2>
            <p class="mt-1 text-sm text-[#6b7280]">Cuti Tahunan</p>
            <p class="mt-0.5 text-xs text-[#6b7280] num">01/12/2026 – 05/12/2026 · Diajukan 25/11/2026</p>
          </div>
          <span class="badge badge-pending"><span class="dot dot-pending" aria-hidden="true"></span>Menunggu</span>
        </div>
        <div class="mt-3 flex justify-end">
          <a class="text-[#2563eb] text-sm font-medium hover:underline" href="#">Buka detail</a>
        </div>
      </article>
      <!-- ... lebih kartu ... -->
      <div class="pt-2"></div> <!-- pagination mobile -->
    </div>
  </div>
</body>
</html>
```

Verifikasi: buka file di browser (pilih salah satu):
- `firefox mockups/admin-pengajuan-redesign.html`, atau
- `chromium mockups/admin-pengajuan-redesign.html`, atau pakai browser tool Hermes (`tab_create` → `file:///...`).

Expected: tampilan menampilkan 4 kartu metrik, panel filter, 4 tab non-pill, dan tabel (atau kartu mobile) tanpa error rendering.

### Task 7: Implementasi ulang view Blade sesuai mockup
Edit `resources/views/livewire/admin/pengajuan/index.blade.php`:
- Ganti blok `@php` hitungan filter aktif (baris 25–40) dengan `$this->activeFilterSummary()`.
- Ganti tombol status `rounded-full` (pill) dengan bentuk non-pill konsisten dengan tab (seperti mockup: `rounded-md`, border, biru saat aktif).
- Susun ulang markup agar pola metrik → filter → tab → tabel/kartu sesuai mockup, tetap pakai komponen yang ada (`x-ui.metric`, `x-admin.filter-panel`, `flux:table`, `x-ui.card`, `x-ui.empty-state`, `x-admin.request-status-badge`).
- Pertahankan semua properti URL-synced dan perilaku filter/sort/export dari component (tidak mengubah `AdminPengajuan.php` kecuali diperlukan test).

Command verifikasi setelah edit:
```bash
vendor/bin/pest tests/Feature/Admin/PengajuanLivewireTest.php --compact
```
Expected: `Tests:  10 passed` (test yang ada masih lolos; view baru tetap menampilkan teks yang diassert: "Daftar Pengajuan", "Ekspor", "Hari ini", "Minggu ini", "Bulan ini", "Permohonan Cuti/Izin/Sakit", "Lembur", "Koreksi Absensi", "Permintaan Reset Password", "Diajukan", `data-flux-table-sortable`).

### Task 8: Tambah test baru (TDD) untuk perilaku baru
Tambahkan ke `tests/Feature/Admin/PengajuanLivewireTest.php`:

1. Test empty state per tab:
```php
it('shows empty state when a tab has no items', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin->value, 'is_active' => true])->save();
    Employee::create(['user_id' => $admin->id]);

    $response = $this->actingAs($admin)->get(route('admin.pengajuan', ['tab' => 'lembur']));

    $response->assertOk();
    $response->assertSee('Tidak ada pengajuan pada filter ini.');
});
```

2. Test filter jenis cuti hanya berlaku pada tab permohonan (tidak membuang data lembur):
```php
it('leave type filter applies only to the permohonan tab', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin->value, 'is_active' => true])->save();
    $employee = Employee::create(['user_id' => $admin->id]);
    $leaveType = LeaveType::query()->create(['code' => 'CTH', 'name' => 'Cuti Tahunan', 'is_active' => true]);
    LeaveRequest::query()->create([
        'employee_id' => $employee->id, 'leave_type_id' => $leaveType->id,
        'start_date' => now()->toDateString(), 'end_date' => now()->toDateString(),
        'reason' => 'Keperluan pengujian', 'status' => 'pending',
    ]);

    $component = Livewire::test(AdminPengajuan::class, ['tab' => 'lembur', 'leave_type_id' => $leaveType->id])
        ->actingAs($admin);

    expect($component->instance()->items)->toHaveCount(0);
});
```

Siklus TDD per test:
```bash
vendor/bin/pest tests/Feature/Admin/PengajuanLivewireTest.php --filter="empty state" -v
```
Expected: FAIL (test baru belum ada / assertion belum terpenuhi).
Implementasikan minimum di view/component bila diperlukan, lalu:
```bash
vendor/bin/pest tests/Feature/Admin/PengajuanLivewireTest.php --filter="empty state" -v
```
Expected: PASS.
Ulangi untuk tiap test baru.

### Task 9: Pint, full test suite, dan commit
```bash
vendor/bin/pint --format agent
vendor/bin/pest tests/Feature/Admin/PengajuanLivewireTest.php --compact
```
Expected: Pint tidak mencetak perubahan (atau memperbaiki formatting), kemudian semua test pengajuan lolos.

Jika seluruhnya hijau:
```bash
git add mockups/admin-pengajuan-redesign.html resources/views/livewire/admin/pengajuan/index.blade.php tests/Feature/Admin/PengajuanLivewireTest.php resources/views/livewire/admin/pengajuan/DESIGN-BRIEF.md
git commit -m "feat: redesign admin.pengajuan view per new design direction (mockup + Blade)"
```

## Tests / validation
Ringkaian verifikasi akhir (semua dijalankan di root project dengan `PATH` yang sudah di-export):

```bash
vendor/bin/pest tests/Feature/Admin/PengajuanLivewireTest.php --compact
```
Expected: 10 passed + test baru dari Task 8, 0 failed.

```bash
vendor/bin/pest --filter="Pengajuan" --compact
```
Expected: semua test yang nama-nya mengandung "Pengajuan" lolos (termasuk export, redirect, routes kalau ada file tersendiri).

Jika ada tes lain di project yang bisa terpengaruh oleh perubahan view (misalnya tes halaman admin lainnya yang reuse komponen), jalankan `vendor/bin/pest` secara penuh dan bandingkan dengan baseline sebelum perubahan.

Mockup divalidasi visual: buka `mockups/admin-pengajuan-redesign.html` di browser, konfirmasi 4 tab terlihat non-pill, tabel sortable ada indikator urut, dan tombol "Buka detail" mengarah ke `#` (diganti route Blade saat implementasi).

## Risks, tradeoffs, and open questions

Risks:
- `php` tidak ada di PATH default session ini; harus `export PATH="$HOME/.config/herd-lite/bin:$PATH"` sebelum setiap perintah PHP/Pest/Pint.
- Komponen Blade (`x-ui.*`, `x-admin.*`, `flux:*`) diasumsikan sudah terdefinisi dengan prop yang dipakai view; jika ada prop yang hilang, view akan error saat render — tangani saat Task 7.
- Export pakai `Excel::download` secara sinkron dengan cap 10.000 baris (tidak diubah di rencana ini).
- Tidak ada `PRODUCT.md`/`DESIGN.md` di root, jadi direction contract disimpan secara lokal di `resources/views/livewire/admin/pengajuan/DESIGN-BRIEF.md` dan belum ditafsirkan ke `DESIGN.md` project-wide.

Tradeoffs:
- Mockup HTML statis (Tailwind CDN) bukan halaman Blade yang langsung jalan; perlu disalin ke view di Task 7. Keuntungannya: validasi visual cepat tanpa nyalakan server Laravel.
- Hanya view yang dirancang ulang; logika component (`AdminPengajuan.php`) dianggap sudah cukup dan tidak diubah kecuali test menuntutnya (YAGNI).

Open questions (perlu jawab user sebelum Task 6–7 dilanjutkan):
1. Cakupan redestain: hanya `index.blade.php`, atau juga keempat view `show/*.blade.php`?
2. Apakah lanjut langsung ke implementasi view baru, atau hanya mockup + saran desain untuk disetujui dulu?

Jika user menyetujui rencana ini, eksekusi dapat dimulai dari Task 1 (tanpa perubahan file project kecuali file plan ini, yang sudah disimpan di `.hermes/plans/2026-11-25_152207-audit-redesign-admin-pengajuan.md`).