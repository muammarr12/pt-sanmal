# SanMal UI Redesign — F2 Employee Mobile Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Rebuild halaman mobile Employee pada dialek Hangat Operasional (radius besar, Plus Jakarta Sans, latar #F2F7FB, target sentuh ≥48px) tanpa menyentuh kontrak absensi/kamera/GPS/lembur.

**Architecture:** Semua halaman employee memakai layout `layouts/app/sidebar.blade.php` yang sudah membawa `.dialect-employee` pada body (Task 4/7). F2 fokus pada markup halaman/komponen employee: card, spacing, tipografi, CTA, tabel→kartu pada 360. Kontrak Livewire dan bisnis tetap.

**Tech Stack:** Blade + Livewire 4 SFC + Flux UI + Tailwind v4 (token dialek) + Alpine.

**Spec:** `docs/superpowers/specs/2026-11-08-ui-redesign-design.md` (§8, §9 F2). Baseline: `docs/ui/redesign/F0-BASELINE-FINDINGS.md`.

## Global Constraints

- Kontrak terlindungi (spec §4) tidak diubah: absensi session/timestamp, kamera, GPS, watermark, upload, Clock In/Out, lembur dua-dimensi, query/filter/pagination/export.
- Light-only; tidak ada `dark:` baru.
- Bahasa UI Indonesia; target sentuh ≥48px untuk CTA utama employee.
- Tidak ada half-skinned page yang dianggap selesai.
- Setiap task diakhiri commit fokus + Pint (PHP) + build (jika menyentuh CSS/JS).

## Review Focus

1. Kamera/GPS lifecycle pada halaman absensi tidak boleh berubah (hanya skin).
2. Tabel riwayat/permohonan/lembur pada 360 tidak overflow horizontal.
3. CTA utama (Clock In/Out, Ajukan) tetap ≥48px.
4. Dialek hangat konsisten (radius 14–16px, Plus Jakarta Sans).
5. Kontrak Livewire property/action/event tetap.

---

### Task 1: Employee dashboard (dialek hangat)

**Files:**
- Modify: `resources/views/pages/dashboard.blade.php` (branch `isManager === false`)
- Test: `tests/Feature/DashboardTest.php`

- [ ] **Step 1: Jalankan test baseline.** `php artisan test --compact tests/Feature/DashboardTest.php` → PASS (catat).
- [ ] **Step 2: Skin branch employee.** Kartu status absensi, ringkasan bulanan, pengajuan, akses cepat memakai radius dialek, spacing 16px, CTA min-h-12; hapus utilitas V1 yang bertentangan.
- [ ] **Step 3: Run test + build.** `php artisan test --compact tests/Feature/DashboardTest.php` → PASS; `npm run build`.
- [ ] **Step 4: Commit.** `git commit -m "feat(ui-redesign): warm employee dashboard"`

### Task 2: Halaman absensi (skin di sekitar kamera)

**Files:**
- Modify: `resources/views/pages/employee/⚡attendance.blade.php`
- Test: `tests/Feature/AttendancePagesTest.php`, `tests/Feature/AttendanceIdentitySnapshotTest.php`

- [ ] **Step 1: Jalankan test baseline.** `php artisan test --compact tests/Feature/AttendancePagesTest.php tests/Feature/AttendanceIdentitySnapshotTest.php` → PASS.
- [ ] **Step 2: Skin.** Kartu status, selfie preview, form koreksi, CTA Clock In/Out min-h-12; **jangan** ubah binding kamera/GPS/watermark/upload.
- [ ] **Step 3: Run test + build.**
- [ ] **Step 4: Commit.** `feat(ui-redesign): warm employee attendance page`

### Task 3: Riwayat absensi

**Files:**
- Modify: `resources/views/pages/employee/attendance-history/index.blade.php`
- Test: `tests/Feature/AttendancePagesTest.php` (filter history)

- [ ] **Step 1: Baseline test.**
- [ ] **Step 2: Skin.** List/kartu per hari, filter tanggal, export; pada 360 ubah tabel menjadi kartu.
- [ ] **Step 3: Run test + build.**
- [ ] **Step 4: Commit.**

### Task 4: Permohonan (izin/cuti/sakit/koreksi)

**Files:**
- Modify: `resources/views/pages/employee/leave-requests/index.blade.php`, `create.blade.php`
- Modify: `resources/views/pages/employee/attendance-corrections/create.blade.php`
- Test: `tests/Feature/LeaveRequestWorkflowTest.php`, `tests/Feature/AttendanceCorrectionWorkflowTest.php`

- [ ] **Step 1: Baseline test.**
- [ ] **Step 2: Skin.** Kartu status pengajuan, form, CTA min-h-12; jangan ubah workflow.
- [ ] **Step 3: Run test + build.**
- [ ] **Step 4: Commit.**

### Task 5: Lembur

**Files:**
- Modify: `resources/views/pages/employee/overtime-requests/index.blade.php`
- Test: `tests/Feature/OvertimeWorkflowTest.php`

- [ ] **Step 1: Baseline test.**
- [ ] **Step 2: Skin.** Kartu pengajuan lembur, status, CTA; jangan ubah workflow dua-dimensi.
- [ ] **Step 3: Run test + build.**
- [ ] **Step 4: Commit.**

### Task 6: Profil pegawai

**Files:**
- Modify: `resources/views/pages/employee/⚡employee-profile.blade.php`
- Modify: `resources/views/components/employee/identity-header.blade.php`
- Test: `tests/Feature/EmployeeProfileTest.php`

- [ ] **Step 1: Baseline test.**
- [ ] **Step 2: Skin.** Header identitas, kartu profil, form; jangan ubah upload foto.
- [ ] **Step 3: Run test + build.**
- [ ] **Step 4: Commit.**

### Task 7: QA F2

**Files:**
- Create: `docs/ui/redesign/QA-F2-EMPLOYEE-MOBILE.md`

- [ ] **Step 1: Jalankan suite penuh.** `php artisan test --compact` → PASS.
- [ ] **Step 2: Build.** `npm run build`.
- [ ] **Step 3: Baseline ulang.** `npm run ui:baseline`.
- [ ] **Step 4: Tulis QA doc + commit & push.**
