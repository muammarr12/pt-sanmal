# SanMal UI Redesign — F5 Shared & Auth Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Menyusun ulang halaman auth (login, ajukan reset, reset disetujui, aktivasi, ganti password awal, verifikasi email, konfirmasi password) menjadi kartu terpusat di atas background brand navy (Pilihan B), serta polish dialek pada halaman notifikasi dan keamanan akun, tanpa mengubah kontrak form/validasi/route/Livewire.

**Architecture:** Halaman auth direstrukturisasi menjadi kartu terpusat di latar brand navy `#0E3B6B` (desktop) / surface ringan (mobile), kartu putih di tengah, tombol primer kuning/putih. Notifikasi dan security difinish dialek saja. Kontrak route/form/validasi/Livewire tidak berubah.

**Tech Stack:** Blade + Flux UI + Tailwind v4 (token dialek di `resources/css/app.css`).

**Spec:** `docs/superpowers/specs/2026-11-08-ui-redesign-f5-shared-auth-design.md` (fase), bergantung pada `docs/superpowers/specs/2026-11-08-ui-redesign-design.md` (induk, §7 Employee, §8 shared/auth).

## Global Constraints

- Kontrak terlindungi (spec induk §4) tidak diubah: authorization/role, validasi/field, Livewire property/action/event/lifecycle/binding/parameter, query/filter/sort/pagination/export, attendance session & timestamp, kamera/GPS/watermark/upload, Clock In/Out, overtime dua-dimensi status, audit trail.
- Khusus auth: route `login`, `password-reset.request.*`, `password-reset.*`, `account.password.first-change.*`, `aktivasi-akun.{token}`, `verification.*` tidak berubah nama/parameter; form field dan validasi tidak berubah; controller tidak disentuh.
- Khusus notifikasi: route `notifications.index`, `notifications.read`, `notifications.read-all` tidak berubah; aksi baca/baca-semua tidak berubah.
- Khusus security: route `security.edit` tidak berubah; form field/validasi tidak berubah.
- Tidak ada halaman registrasi baru.
- Light-only; tidak ada `dark:` baru (guard `ThemeIsLightOnlyTest` tetap hijau).
- Bahasa UI Indonesia konsisten; teks terkecil ≥ 12px; kontrol ≥ 44px (employee utama 48px); teks ≥ 4.5:1, kontrol ≥ 3:1; fokus-visible dipertahankan.
- Tidak ada half-skinned page: satu task = satu grup halaman selesai.
- Setiap task: test relevan dijalankan + commit fokus; Pint untuk PHP; `npm run build` jika menyentuh CSS.
- Dialect assignment: pre-auth = admin "Instrumen Presisi" (no session); security = follow user role; notifikasi = employee "Hangat Operasional".

## Review Focus

1. Auth route names/params tidak berubah (login, password.email, password.update, verification.*, employee-activation.*, account.password.first-change.*, password-reset.request.*) — dijaga workflow tests yang ada.
2. Form field & validasi (email, password, password_confirmation, token) tidak berubah — dijaga test auth yang ada.
3. Notifikasi aksi baca/baca-semua tidak berubah — dijaga NotificationDropdownTest / Notifikasi-related tests.
4. Security form field tidak berubah — dijaga EmployeeProfileTest / Settings-related tests.
5. Kontras teks putih pada navy #0E3B6B ≥ 4.5:1 — dicek visual + review.
6. Tidak ada horizontal scroll pada 360 untuk halaman auth — dicek baseline (butuh env lengkap).

---

### Task 1: `layouts/auth/simple.blade.php` — latar brand navy + kartu terpusat

**Files:**
- Modify: `resources/views/layouts/auth/simple.blade.php`
- Test: smoke (manual render login via browser), `tests/Feature/ThemeIsLightOnlyTest.php`

**Interfaces:**
- Consumes: slot (form auth), `route('home')` untuk logo link.
- Produces: halaman auth dengan latar navy desktop / surface ringan mobile, kartu putih tengah, logo di atas kartu, footer "Portal pegawai".

- [ ] **Step 1: Baseline.** Render halaman login di browser, catat tampilan saat ini.
- [ ] **Step 2: Implement.** Ganti `min-h-dvh bg-sanmal-surface-page` menjadi latar navy desktop (`bg-sanmal-brand-blue`) + surface ringan mobile (`sm:bg-sanmal-surface-page` atau inline style via class). Kartu `rounded-xl border ... p-5 sm:p-8` → `rounded-[var(--sanmal-dialect-radius-lg)] border border-sanmal-border bg-sanmal-surface-card p-6 sm:p-8`. Logo link dipertahankan. Footer "Portal pegawai" dipertahankan.
- [ ] **Step 3: Verifikasi.** Render login, pastikan latar navy pada desktop dan kartu putih di tengah; tidak ada horizontal scroll.
- [ ] **Step 4: Commit.** `git commit -m "feat(ui-redesign): auth layout navy backdrop + centered card"`.

---

### Task 2: Login page

**Files:**
- Modify: `resources/views/pages/auth/login.blade.php`
- Test: smoke render login; existing auth tests

**Interfaces:**
- Consumes: route `login.store`, session status.
- Produces: kartu auth dengan latar navy, judul "Masuk ke akun Anda", input email + sandi, tombol primer kuning, tautan "Lupa sandi?".

- [ ] **Step 1: Baseline.** Render login, catat tampilan.
- [ ] **Step 2: Implement.** Susun ulang menjadi kartu terpusat: `x-auth-header` judul + deskripsi, form email/sandi, tombol primer variant primary (kuning), tautan lupa sandi. Hapus `gap-6` arbitrary, ganti dengan spacing terstruktur. Input `viewable` dipertahankan.
- [ ] **Step 3: Verifikasi.** Render login, pastikan kartu putih di atas navy, tombol kuning, tidak ada form field yang berubah.
- [ ] **Step 4: Commit.** `git commit -m "feat(ui-redesign): B layout for login page"`.

---

### Task 3: Forgot password (ajukan reset) + Reset approved password

**Files:**
- Modify: `resources/views/pages/auth/forgot-password.blade.php`
- Modify: `resources/views/pages/auth/reset-approved-password.blade.php`
- Test: smoke render

**Interfaces:**
- Consumes: route `password.email`, `password-reset.store`.
- Produces: kartu auth konsisten dengan login.

- [ ] **Step 1: Baseline.** Render keduanya.
- [ ] **Step 2: Implement.** Keduanya kartu terpusat di latar navy: `x-auth-header`, input email / password baru + konfirmasi, tombol primer kuning, tautan kembali ke login.
- [ ] **Step 3: Verifikasi.** Render keduanya, konsisten dengan login.
- [ ] **Step 4: Commit.** `git commit -m "feat(ui-redesign): B layout for forgot-password and reset-approved-password"`.

---

### Task 4: Reset password (Fortify) + Confirm password

**Files:**
- Modify: `resources/views/pages/auth/reset-password.blade.php`
- Modify: `resources/views/pages/auth/confirm-password.blade.php`
- Test: smoke render

**Interfaces:**
- Consumes: route `password.update`, `password.confirm.store`, token.
- Produces: kartu auth konsisten.

- [ ] **Step 1: Baseline.** Render keduanya.
- [ ] **Step 2: Implement.** Keduanya kartu terpusat: input email (readonly/dari request), password, konfirmasi, tombol primer kuning. Token hidden dipertahankan.
- [ ] **Step 3: Verifikasi.** Render keduanya, konsisten.
- [ ] **Step 4: Commit.** `git commit -m "feat(ui-redesign): B layout for reset-password and confirm-password"`.

---

### Task 5: Aktivasi akun + Ganti password awal

**Files:**
- Modify: `resources/views/pages/auth/activate-account.blade.php`
- Modify: `resources/views/pages/auth/first-password-change.blade.php`
- Test: smoke render

**Interfaces:**
- Consumes: route `employee-activation.store`, `account.password.first-change.store`, token.
- Produces: kartu auth konsisten. `first-password-change` masih pakai `x-ui.page` admin (post-auth, follow role dialect).

- [ ] **Step 1: Baseline.** Render keduanya.
- [ ] **Step 2: Implement.** `activate-account` → kartu terpusat di latar navy. `first-password-change` → polish dialek admin (radius token, density, tidak ubah layout `x-ui.page`).
- [ ] **Step 3: Verifikasi.** Render keduanya.
- [ ] **Step 4: Commit.** `git commit -m "feat(ui-redesign): B layout for activate-account and first-password-change"`.

---

### Task 6: Verifikasi email

**Files:**
- Modify: `resources/views/pages/auth/verify-email.blade.php`
- Test: smoke render

**Interfaces:**
- Consumes: route `verification.send`, `logout`.
- Produces: kartu auth konsisten dengan callout success/info.

- [ ] **Step 1: Baseline.** Render verify-email.
- [ ] **Step 2: Implement.** Kartu terpusat di latar navy: `x-auth-header`, callout variant success/info, tombol "Kirim ulang verifikasi email" primer kuning, tombol logout ghost.
- [ ] **Step 3: Verifikasi.** Render, konsisten.
- [ ] **Step 4: Commit.** `git commit -m "feat(ui-redesign): B layout for verify-email"`.

---

### Task 7: Notifikasi (employee Hangat)

**Files:**
- Modify: `resources/views/pages/notifications/index.blade.php`
- Test: smoke render + NotificationDropdownTest / notifikasi-related

**Interfaces:**
- Consumes: `$notifications`, route `notifications.read-all`, `notifications.read`.
- Produces: daftar notifikasi kartu radius besar, badge "Baru" soft pill, `<time datetime>`, tombol "Tandai semua dibaca" outline, empty state bel.

- [ ] **Step 1: Baseline.** Render notifikasi.
- [ ] **Step 2: Implement.** Polish dialek employee: radius `rounded-[var(--sanmal-dialect-radius-lg)]`, badge baru soft, tombol outline, `<time datetime>` WITA, empty state konsisten. Form/aksi tidak berubah.
- [ ] **Step 3: Verifikasi.** Render, konsisten dengan dialek employee.
- [ ] **Step 4: Commit.** `git commit -m "feat(ui-redesign): dialect polish for notifications page"`.

---

### Task 8: Keamanan akun (security)

**Files:**
- Modify: `resources/views/pages/settings/⚡security.blade.php`
- Test: smoke render + EmployeeProfileTest / settings-related

**Interfaces:**
- Consumes: user data, form ganti sandi/foto.
- Produces: halaman security dialek sesuai role (admin presisi / employee hangat), radius token, font-mono untuk kode/token, tombol 44px+.

- [ ] **Step 1: Baseline.** Render security.
- [ ] **Step 2: Implement.** Polish dialek: radius token, density `gap-4`, font-mono untuk nilai data, badge sesuai dialek, tombol primer sesuai dialect halaman. Form field/validasi tidak berubah.
- [ ] **Step 3: Verifikasi.** Render sebagai admin dan employee, dialek berbeda sesuai role.
- [ ] **Step 4: Commit.** `git commit -m "feat(ui-redesign): dialect polish for security page"`.

---

### Task 9: QA F5

**Files:**
- Create: `tests/Feature/AuthSharedDialectTest.php`
- Create: `docs/ui/redesign/QA-F5-SHARED-AUTH.md`

**Interfaces:**
- Produces: test guard marker `sanmal-badge-dialect` + latar brand pada halaman auth, dan bukti QA fase.

- [ ] **Step 1: Tulis test guard.** Buat `AuthSharedDialectTest.php` dengan assertion `sanmal-badge-dialect` pada halaman auth utama (login, forgot-password, reset-password, activate-account, verify-email) mengikuti pola `AdminDataMasterDialectTest`.
- [ ] **Step 2: Jalankan guard.** `php artisan test --compact tests/Feature/AuthSharedDialectTest.php` → PASS.
- [ ] **Step 3: Suite penuh.** `php artisan test --compact` → PASS.
- [ ] **Step 4: Build.** `npm run build` → success.
- [ ] **Step 5: Baseline ulang.** `npm run ui:baseline`; cek screenshot auth pada 360 — tidak ada overflow horizontal (butuh env).
- [ ] **Step 6: Tulis QA doc + commit + push.** `docs/ui/redesign/QA-F5-SHARED-AUTH.md` dari template; `git commit`; `git push origin feature/ui-redesign`.
