# SanMal UI Redesign — F4 Admin Operasional Implementation Plan (B + A hybrid)

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Menyusun ulang halaman operasional Admin (dashboard admin, `kehadiran`, rekap harian, koreksi, approvals, reset password, audit log) dengan layout B + A hybrid: strip statistik border-box sebaris (dashboard/kehadiran/rekap), filter panel collapsible, tabel hairline padat, dan daftar kartu mobile; tanpa mengubah kontrak domain.

**Architecture:** Layouts/IA halaman direstrukturisasi per pola B + A; komponen bersama dipakai ulang dan `x-admin.filter-panel` mendapat perilaku collapse bawaan (Alpine, responsive default). Kontrak query/filter/sort/pagination/export/timestamp/koreksi/approval/audit tidak disentuh; filter diseragamkan menjadi live filter dengan perilaku submit per halaman.

**Tech Stack:** Blade + Livewire 4 SFC + Alpine + Flux UI + Tailwind v4 (token dialek di `resources/css/app.css`).

**Spec:** `docs/superpowers/specs/2026-11-08-ui-redesign-f4-admin-operational-design.md` (fase), bergantung pada `docs/superpowers/specs/2026-11-08-ui-redesign-design.md` (induk, §6 Admin).

## Global Constraints

- Kontrak terlindungi (spec induk §4) tidak diubah: authorization/role, validasi/field, Livewire property/action/event/lifecycle/binding/parameter, query/filter/sort/pagination/export, attendance session & timestamp asli vs efektif, kamera/GPS/watermark/upload, Clock In/Out, overtime dua-dimensi status, audit trail.
- Light-only; tidak ada `dark:` baru (guard `ThemeIsLightOnlyTest` tetap hijau).
- Bahasa UI Indonesia; teks ≥ 12px; kontrol sekunder admin ≥ 44px.
- Tidak ada half-skinned page: satu task = satu grup halaman selesai.
- Setiap task: test relevan dijalankan + commit fokus; Pint untuk PHP; `npm run build` jika menyentuh CSS.
- Statistik hanya pada dashboard, kehadiran, rekap harian; halaman lain tidak menambah query/agregasi baru.
- Cabang employee pada `pages/dashboard.blade.php` tidak disentuh (sudah F2).

## Review Focus

1. `kehadiran` Livewire SFC: filter name, sort columns, pagination, export, timestamp correction tetap identik — dijaga `AdminAttendancePageTest`.
2. Live filter pada halaman GET: auto-submit Alpine tidak mengubah parameter URL/test expectations — dijaga `LeaveRequestWorkflowTest`, `OvertimeWorkflowTest`, `AttendanceCorrectionWorkflowTest`, `AdminReportingTest`.
3. `x-admin.filter-panel` collapse: default responsive (desktop terbuka, mobile tertutup) tidak merusak halaman F3 (clients/projects/locations) karena prop opsional — dijaga `AdminClientLocationTest` + `AdminProjectTest`.
4. Mobile card list: tidak ada horizontal scroll pada 360 — dicek baseline.
5. Show/detail pages: hanya skin dialek, tidak ada perubahan form/aksi — dijaga workflow tests.

---

### Task 1: `x-admin.filter-panel` collapse (komponen)

**Files:**
- Modify: `resources/views/components/admin/filter-panel.blade.php`
- Test: `tests/Feature/ReportUiComponentsTest.php` (jika ada assertion terkait) / smoke test manual

**Interfaces:**
- Produces: props `collapsible` (bool, default false), `title` (default "Filter"), `open` (bool|null, default null → responsive: desktop true, mobile false). Slot tetap.

- [ ] **Step 1: Baseline.** `php artisan test --compact tests/Feature/ReportUiComponentsTest.php tests/Feature/AdminClientLocationTest.php tests/Feature/AdminProjectTest.php` → PASS.
- [ ] **Step 2: Implement collapse.** Tambah props `collapsible`, `title`, `open`. Jika `collapsible`, render header dengan tombol toggle (Alpine `x-data="{ open: ... }"`, default responsive via `window.matchMedia('(min-width: 768px)').matches` jika `open` null), konten `x-show="open"` dengan transisi. Jika tidak collapsible, perilaku lama (card wrapper) tetap. Pertahankan `padding` dan class pass-through.
- [ ] **Step 3: Verde + build.** Test Step 1 → PASS; `npm run build` → success.
- [ ] **Step 4: Commit.** `git commit -m "feat(ui-redesign): collapsible admin filter panel"`.

---

### Task 2: Dashboard (cabang admin)

**Files:**
- Modify: `resources/views/pages/dashboard.blade.php` (blok `$isManager` saja)
- Test: `tests/Feature/DashboardTest.php`

**Interfaces:**
- Produces: strip statistik admin tetap border-box sebaris; filter tidak relevan.

- [ ] **Step 1: Baseline test.** `php artisan test --compact tests/Feature/DashboardTest.php` → PASS.
- [ ] **Step 2: Skin cabang admin.** Terapkan density `gap-4`; angka ringkasan `font-mono tabular-nums`; radius statik → token; strip statistik tetap border-box sebaris (bukan kartu). Hapus whitespace ganda. Jangan ubah cabang employee dan variabel/controller.
- [ ] **Step 3: Verde + build.** Test Step 1 → PASS; `npm run build` → success.
- [ ] **Step 4: Commit.** `git commit -m "feat(ui-redesign): precision dialect for admin dashboard"`.

---

### Task 3: Kehadiran pegawai (Livewire SFC)

**Files:**
- Modify: `resources/views/pages/admin/⚡kehadiran.blade.php`
- Test: `tests/Feature/AdminAttendancePageTest.php`

**Interfaces:**
- Produces: strip statistik dari `$records->total()` + `$notYetPresent->count()` + jumlah pegawai; filter panel collapsible live (wire:model tetap); tabel hairline padat; daftar kartu mobile.

- [ ] **Step 1: Baseline test.** `php artisan test --compact tests/Feature/AdminAttendancePageTest.php` → PASS.
- [ ] **Step 2: Skin.** Tambah strip statistik border-box sebaris di atas filter; bungkus filter ke `x-admin.filter-panel collapsible`; tabel cell `px-3 py-2`, `font-mono` + `tabular-nums` + `<time datetime>`; hapus override V1. Tambah daftar kartu mobile (`md:hidden`) dengan aksi Detail/Koreksi/Peta. Jangan ubah properti/action/filter name/sort/pagination/export.
- [ ] **Step 3: Verde + build.** Test Step 1 → PASS; `npm run build` → success.
- [ ] **Step 4: Commit.** `git commit -m "feat(ui-redesign): B+A layout for admin attendance page"`.

---

### Task 4: Rekap harian

**Files:**
- Modify: `resources/views/pages/admin/daily-attendance.blade.php`
- Modify: `resources/views/components/admin/attendance/daily-employee-card.blade.php`
- Test: `tests/Feature/AdminDailyAttendanceCalendarTest.php`

**Interfaces:**
- Produces: strip statistik (pegawai total dari `$rows->total()` + tanggal); filter panel collapsible; kartu pegawai presisi; daftar kartu mobile (sudah kartu).

- [ ] **Step 1: Baseline test.** `php artisan test --compact tests/Feature/AdminDailyAttendanceCalendarTest.php` → PASS.
- [ ] **Step 2: Skin.** Tambah strip statistik border-box sebaris (pegawai total + tanggal) di atas filter; bungkus `date-calendar-filter` ke panel collapsible; radius `rounded-lg` → token; event slot tetap `font-mono tabular-nums` + `<time datetime>`; empty-state `dashed`. Jangan ubah form koreksi dan route.
- [ ] **Step 3: Verde + build.** Test Step 1 → PASS; `npm run build` → success.
- [ ] **Step 4: Commit.** `git commit -m "feat(ui-redesign): B+A layout for admin daily attendance"`.

---

### Task 5: Koreksi absensi (index + show)

**Files:**
- Modify: `resources/views/pages/admin/attendance-corrections/index.blade.php`
- Modify: `resources/views/pages/admin/attendance-corrections/show.blade.php`
- Test: `tests/Feature/AttendanceCorrectionWorkflowTest.php`

**Interfaces:**
- Produces: filter panel collapsible live (status pills auto-submit); daftar kartu mobile; detail skin dialek.

- [ ] **Step 1: Baseline test.** `php artisan test --compact tests/Feature/AttendanceCorrectionWorkflowTest.php` → PASS.
- [ ] **Step 2: Skin index.** Bungkus status pills ke `x-admin.filter-panel collapsible` dengan auto-submit Alpine; hapus `!max-w-* !gap-*`; empty-state `flat`/`dashed`; radius token; `font-mono` waktu. Tambah daftar kartu mobile. Jangan ubah query params.
- [ ] **Step 3: Skin show.** Hanya skin dialek: hapus `!max-w-3xl gap-5`, radius token, snapshot card tetap. Jangan ubah form keputusan dan route attachment.
- [ ] **Step 4: Verde + build.** Test Step 1 → PASS; `npm run build` → success.
- [ ] **Step 5: Commit.** `git commit -m "feat(ui-redesign): B+A layout for admin attendance corrections"`.

---

### Task 6: Permohonan leave (index + show)

**Files:**
- Modify: `resources/views/pages/admin/leave-requests/index.blade.php`
- Modify: `resources/views/pages/admin/leave-requests/show.blade.php`
- Test: `tests/Feature/LeaveRequestWorkflowTest.php`

**Interfaces:**
- Produces: filter panel collapsible live; tabel hairline padat; daftar kartu mobile (sudah ada, disesuaikan); detail skin.

- [ ] **Step 1: Baseline test.** `php artisan test --compact tests/Feature/LeaveRequestWorkflowTest.php` → PASS.
- [ ] **Step 2: Skin index.** Bungkus status pills ke panel collapsible live; density `px-3 py-2`; `font-mono tabular-nums`; radius token; daftar kartu mobile dipertahankan. Jangan ubah params/route.
- [ ] **Step 3: Skin show.** Hanya skin dialek: hapus `!max-w-3xl gap-5`, radius token, metadata tetap; form keputusan/modal tidak berubah.
- [ ] **Step 4: Verde + build.** Test Step 1 → PASS; `npm run build` → success.
- [ ] **Step 5: Commit.** `git commit -m "feat(ui-redesign): B+A layout for admin leave requests"`.

---

### Task 7: Lembur (index + show)

**Files:**
- Modify: `resources/views/pages/admin/overtime-requests/index.blade.php`
- Modify: `resources/views/pages/admin/overtime-requests/show.blade.php`
- Test: `tests/Feature/OvertimeWorkflowTest.php`

**Interfaces:**
- Produces: filter panel collapsible live; tabel hairline padat; daftar kartu mobile; detail skin.

- [ ] **Step 1: Baseline test.** `php artisan test --compact tests/Feature/OvertimeWorkflowTest.php` → PASS.
- [ ] **Step 2: Skin index.** Bungkus status pills ke panel collapsible live; density `px-3 py-2`; `font-mono tabular-nums`; badge tetap; empty-state `dashed`; daftar kartu mobile dipertahankan.
- [ ] **Step 3: Skin show.** Hanya skin dialek: hapus `!max-w-3xl gap-6`, radius token; panel amber/emerald tetap; form finalisasi/keputusan/pengecualian foto tidak berubah.
- [ ] **Step 4: Verde + build.** Test Step 1 → PASS; `npm run build` → success.
- [ ] **Step 5: Commit.** `git commit -m "feat(ui-redesign): B+A layout for admin overtime requests"`.

---

### Task 8: Permintaan reset password

**Files:**
- Modify: `resources/views/pages/admin/password-reset-requests/index.blade.php`
- Test: `tests/Feature/EmployeeAccountManagementTest.php`

**Interfaces:**
- Produces: filter panel collapsible (jika ada filter; saat ini tidak ada filter selain list) + daftar kartu mobile + skin dialek.

- [ ] **Step 1: Baseline test.** `php artisan test --compact tests/Feature/EmployeeAccountManagementTest.php` → PASS.
- [ ] **Step 2: Skin.** Radius `rounded-lg` → token; density `px-3 py-2` bila list; `font-mono` tanggal/waktu; badge tetap; empty-state `dashed`; tambah daftar kartu mobile untuk mengurangi scroll. Jangan ubah form setujui/tolak.
- [ ] **Step 3: Verde + build.** Test Step 1 → PASS; `npm run build` → success.
- [ ] **Step 4: Commit.** `git commit -m "feat(ui-redesign): B+A layout for admin password reset requests"`.

---

### Task 9: Audit log

**Files:**
- Modify: `resources/views/pages/admin/audit-logs/index.blade.php`
- Test: `tests/Feature/AdminReportingTest.php`

**Interfaces:**
- Produces: filter panel collapsible live (GET action/from/to); tabel hairline padat; daftar kartu mobile.

- [ ] **Step 1: Baseline test.** `php artisan test --compact tests/Feature/AdminReportingTest.php` → PASS.
- [ ] **Step 2: Skin.** Bungkus form filter ke `x-admin.filter-panel collapsible` dengan auto-submit; density `px-3 py-2`; `font-mono` aksi/waktu; radius token; tabel `overflow-x-auto` dipertahankan; tambah daftar kartu mobile. Jangan ubah filter GET dan kolom.
- [ ] **Step 3: Verde + build.** Test Step 1 → PASS; `npm run build` → success.
- [ ] **Step 4: Commit.** `git commit -m "feat(ui-redesign): B+A layout for admin audit logs"`.

---

### Task 10: Show/detail pages (skin dialek + komponen)

**Files:**
- Modify: `resources/views/pages/admin/attendance-corrections/show.blade.php`
- Modify: `resources/views/pages/admin/leave-requests/show.blade.php`
- Modify: `resources/views/pages/admin/overtime-requests/show.blade.php`
- Test: `tests/Feature/AttendanceCorrectionWorkflowTest.php`, `tests/Feature/LeaveRequestWorkflowTest.php`, `tests/Feature/OvertimeWorkflowTest.php`

**Interfaces:**
- Produces: detail pages hanya skin dialek (radius token, density, badge outlined) tanpa restrukturisasi layout.

- [ ] **Step 1: Baseline tests.** `php artisan test --compact tests/Feature/AttendanceCorrectionWorkflowTest.php tests/Feature/LeaveRequestWorkflowTest.php tests/Feature/OvertimeWorkflowTest.php` → PASS.
- [ ] **Step 2: Skin.** Hapus `!max-w-*`/`gap-*` V1; radius `rounded-lg` → token; badge tetap `x-ui.badge`; form/aksi/modal/finalisasi/pengecualian foto tidak berubah.
- [ ] **Step 3: Verde + build.** Tests Step 1 → PASS; `npm run build` → success.
- [ ] **Step 4: Commit.** `git commit -m "feat(ui-redesign): dialect skin for admin detail pages"`.

---

### Task 11: QA F4

**Files:**
- Create: `tests/Feature/AdminOperationalDialectTest.php`
- Create: `docs/ui/redesign/QA-F4-ADMIN-OPERATIONAL.md`

**Interfaces:**
- Produces: test guard marker `sanmal-badge-dialect` pada halaman operasional utama dan bukti QA fase.

- [ ] **Step 1: Tulis test guard.** Buat `AdminOperationalDialectTest.php` dengan assertion `sanmal-badge-dialect` pada halaman operasional utama (dashboard admin, `kehadiran`, rekap harian, koreksi index, leave index, overtime index, reset password, audit log) mengikuti pola `AdminDataMasterDialectTest`.
- [ ] **Step 2: Jalankan guard.** `php artisan test --compact tests/Feature/AdminOperationalDialectTest.php` → PASS.
- [ ] **Step 3: Suite penuh.** `php artisan test --compact` → PASS.
- [ ] **Step 4: Build.** `npm run build` → success.
- [ ] **Step 5: Baseline ulang.** `npm run ui:baseline`; cek screenshot admin operasional pada 360 — tidak ada overflow horizontal.
- [ ] **Step 6: Tulis QA doc + commit + push.** `docs/ui/redesign/QA-F4-ADMIN-OPERATIONAL.md` dari template; `git commit`; `git push origin feature/ui-redesign`.