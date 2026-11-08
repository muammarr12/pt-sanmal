# SanMal UI Redesign — F3 Admin Data Master Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Menyempurnakan halaman data master Admin (pegawai, clients, locations, projects) ke dialek "Instrumen Presisi" penuh tanpa mengubah struktur informasi halaman (pendekatan A, disetujui owner).

**Architecture:** Layouts/IA halaman tetap; pekerjaan lewat komponen bersama (`x-ui.badge` dialect-aware, font mono dialek) lalu pembersihan per halaman: density tabel `px-3 py-2`, `tabular-nums` + `<time datetime>` untuk angka/tanggal, hapus sisa utilitas V1 (`!` overrides, radius statik). Kontrak query/filter/route tidak disentuh.

**Tech Stack:** Blade + Flux UI + Tailwind v4 (token dialek di `resources/css/app.css`).

**Spec:** `docs/superpowers/specs/2026-11-08-ui-redesign-f3-admin-data-master-design.md` (fase) yang bergantung pada `docs/superpowers/specs/2026-11-08-ui-redesign-design.md` (induk, §6 Admin).

## Global Constraints

- Kontrak terlindungi (spec induk §4) tidak diubah: authorization/role, validasi/field, query/filter/sort/pagination/export, audit trail.
- Light-only; tidak ada `dark:` baru (guard: `ThemeIsLightOnlyTest` tetap hijau).
- Bahasa UI Indonesia; teks ≥ 12px; kontrol sekunder admin ≥ 44px.
- Tidak ada half-skinned page: satu task = satu grup halaman selesai.
- Setiap task: test relevan dijalankan + commit fokus; Pint untuk PHP; `npm run build` jika menyentuh CSS.

## Review Focus

1. Badge outlined `.dialect-admin` tidak bocor ke halaman employee (F2) — dalam uji feature tak terlihat karena gaya di CSS; reviewer memeriksa scoping selektor di `app.css` dan QA visual Task 6 mewartakan badge employee tetap pill soft.
2. Overflow horizontal 360px (finding F0: pegawai/clients) — pola kartu ≤ breakpoint + tabel `overflow-x-auto` ≥ breakpoint; dicek visual pada Task 6 baseline `admin/*-pegawai@360`, `admin/*-clients@360`.
3. Nama field filter (q, status, client_id, project_type) dan action GET tidak berubah — dijaga oleh test filter yang ada per task.
4. Gate Superadmin ("Tambah akun", password sementara) tetap — dijaga `AdminAuthorizationTest` + asseri `AdminEmployeePageTest` pada Task 5.
5. `<time datetime>` ditambahkan tanpa mengubah teks tampilan yang di-`assertSee` test.

---

### Task 1: Komponen bersama — badge dialect-aware + font mono dialek

**Files:**
- Modify: `resources/views/components/ui/badge.blade.php` (tambah class marker)
- Modify: `resources/css/app.css` (override badge `.dialect-admin`, `--font-mono` dialek)
- Test: `tests/Feature/AdminDataMasterDialectTest.php` (baru)

**Interfaces:**
- Produces: class marker `sanmal-badge-dialect` di semua `x-ui.badge`; CSS `.dialect-admin .sanmal-badge-*` (outlined semantic); `--font-mono: 'IBM Plex Mono', …` pada `@theme` dan `.dialect-employee { --font-mono: 'Plus Jakarta Sans', … }`.

- [ ] **Step 1: Tulis test gagal.** Buat file test dengan assertion marker:

```php
test('admin clients page emits dialect badge marker', function () {
    $user = User::factory()->create();
    $user->forceFill(['role' => UserRole::Admin])->save();

    $this->actingAs($user)
        ->get(route('admin.clients.index'))
        ->assertOk()
        ->assertSee('sanmal-badge-dialect', false);
});
```

(seed: buat minimal 1 Client + Location agar badge Aktif nonaktif tampil; ikuti pola setup `AdminClientLocationTest`)

- [ ] **Step 2: Jalankan, pastikan gagal.** `php artisan test --compact tests/Feature/AdminDataMasterDialectTest.php`
  Expected: FAIL — `sanmal-badge-dialect` tidak ada di markup.
- [ ] **Step 3: Implementasi.** Badge component: tambah `'sanmal-badge-dialect'` ke `$attributes->class([...])`. Di `app.css` setelah blok `.sanmal-badge-*` yang ada: enam rule `.dialect-admin .sanmal-badge-{success,warning,danger,info,neutral}` → `background-color: transparent !important; border: 1px solid var(--sanmal-*-text) !important; color: var(--sanmal-*-text) !important; border-radius: .25rem;`. Di `@theme` tambah `--font-mono: 'IBM Plex Mono', ui-monospace, monospace;`; di `.dialect-employee` tambah `--font-mono: 'Plus Jakarta Sans', ui-sans-serif, sans-serif;`.
- [ ] **Step 4: Verde.** Test di Step 1 → PASS; jalankan juga `php artisan test --compact tests/Feature/ThemeIsLightOnlyTest.php tests/Feature/DesignTokensTest.php` → PASS (badge/pill employee tak berubah perilaku markup).
- [ ] **Step 5: Pint + build + commit.** `vendor/bin/pint --dirty --format agent`; `npm run build`; `git commit -m "feat(ui-redesign): dialect-aware badges and mono font wiring"`.

### Task 2: Clients (index, create, edit, show)

**Files:**
- Modify: `resources/views/pages/admin/clients/index.blade.php`, `create.blade.php`, `edit.blade.php`, `show.blade.php`
- Test: `tests/Feature/AdminClientLocationTest.php`

- [ ] **Step 1: Baseline test.** `php artisan test --compact tests/Feature/AdminClientLocationTest.php` → PASS (catat).
- [ ] **Step 2: Skin.** Pada 4 file: density tabel/daftar → cell `px-3 py-2`, section spacing `gap-4`; kode client `font-mono text-xs tabular-nums`; jumlah Location/Project/record absensi → `tabular-nums`; tanggal → `<time datetime="{{ $date->toIso8601String() }}">{{ $date->format('d M Y') }}</time>`; hapus utilitas V1: `!border-dashed !p-8`, `!rounded-none`, `!gap-5` (ganti `gap-4`), `rounded-lg` statik dalam card → `rounded-[var(--sanmal-dialect-radius)]`; hapus class kosong/whitespace berlebih. Jangan ubah nama field `q`, action GET, route, dan data (`$clients`, `locations_count`, dsb).
- [ ] **Step 3: Verde + build.** Test Step 1 → PASS; `npm run build` → success.
- [ ] **Step 4: Commit.** `git commit -m "feat(ui-redesign): precision dialect for admin clients pages"`.

### Task 3: Locations (create, edit)

**Files:**
- Modify: `resources/views/pages/admin/locations/create.blade.php`, `edit.blade.php`
- Test: `tests/Feature/AdminClientLocationTest.php`

- [ ] **Step 1: Baseline test.** → PASS.
- [ ] **Step 2: Skin.** Aturan Task 2 (density, token radius, hapus `!` V1). Validasi/field form (name, address, timezone, is_active, client_id) tidak berubah.
- [ ] **Step 3: Verde + build.**
- [ ] **Step 4: Commit.** `feat(ui-redesign): precision dialect for admin location forms`.

### Task 4: Projects (index, create, edit, _form)

**Files:**
- Modify: `resources/views/pages/admin/projects/index.blade.php`, `create.blade.php`, `edit.blade.php`, `_form.blade.php`
- Test: `tests/Feature/AdminProjectTest.php`

- [ ] **Step 1: Baseline test.** `php artisan test --compact tests/Feature/AdminProjectTest.php` → PASS.
- [ ] **Step 2: Skin.** Aturan Task 2 pada 4 file; jumlah record absensi `tabular-nums`; kode proyek `font-mono tabular-nums`; pattern `<details>` dipertahankan (marker `group-open:rotate-180` tetap). Field filter `q`, `client_id`, `project_type`, `status` tidak berubah.
- [ ] **Step 3: Verde + build.**
- [ ] **Step 4: Commit.** `feat(ui-redesign): precision dialect for admin projects pages`.

### Task 5: Employees (index, create, edit)

**Files:**
- Modify: `resources/views/pages/admin/employees/index.blade.php`, `create.blade.php`, `edit.blade.php`
- Test: `tests/Feature/AdminEmployeePageTest.php`, `tests/Feature/EmployeeAccountManagementTest.php`, `tests/Feature/AdminAuthorizationTest.php`

- [ ] **Step 1: Baseline test.** `php artisan test --compact tests/Feature/AdminEmployeePageTest.php tests/Feature/EmployeeAccountManagementTest.php tests/Feature/AdminAuthorizationTest.php` → PASS.
- [ ] **Step 2: Skin.** Aturan Task 2 pada 3 file; nomor pegawai `font-mono tabular-nums`; pola kartu ≤ breakpoint + tabel ≥ breakpoint **dipertahankan** (overflow 360 — Review Focus 2); filter `q`, `status` tidak berubah; gate Superadmin jalur create tidak disentuh.
- [ ] **Step 3: Verde + build.**
- [ ] **Step 4: Commit.** `feat(ui-redesign): precision dialect for admin employees pages`.

### Task 6: QA F3

**Files:**
- Create: `docs/ui/redesign/QA-F3-ADMIN-DATA-MASTER.md`

- [ ] **Step 1: Suite penuh.** `php artisan test --compact` → PASS (perbandingan: 388 passed, 2 skipped sebelum fase).
- [ ] **Step 2: Build.** `npm run build`.
- [ ] **Step 3: Baseline ulang.** `npm run ui:baseline`; cek screenshot `admin/*-clients@360`, `admin/*-pegawai@360` — tidak ada overflow horizontal (catat di QA doc; jika masih overflow, perbaiki dan ulang langkah ini).
- [ ] **Step 4: Tulis QA doc + commit + push.** `docs/ui/redesign/QA-F3-ADMIN-DATA-MASTER.md` dari template; `git commit`; `git push`.
