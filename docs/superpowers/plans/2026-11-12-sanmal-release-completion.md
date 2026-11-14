# SanMal Release Completion Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Menuntaskan seluruh sisa pekerjaan UI SanMal (21 rute + 20 slice), QA final, lalu rilis dan deployment produksi ke DomaiNesia Nimbus One — satu rangkaian, gerbang owner di titik yang ditentukan.

**Architecture:** Fase 0–3 murni UI/QA di branch `feature/ui-foundation-standardization` mengikuti bahasa visual yang sudah matang (shadow tanpa border, Plus Jakarta Sans, deep slate dark mode). Fase 4–6 mengeksekusi rencana deployment cPanel yang sudah disetujui (`docs/superpowers/plans/2026-11-11-nimbus-one-cpanel-deployment.md`) tanpa menulis ulang; build rilis dari `main` setelah merge owner.

**Tech Stack:** Laravel 13, Livewire 4 SFC, Blade + Flux UI, Tailwind CSS 4, Pest 5, Playwright (e2e baseline), Vite Plus, browser tooling untuk bukti visual, cPanel ZIP deployment.

**Spec:** `docs/superpowers/specs/2026-11-12-sanmal-release-completion-design.md`

## Global Constraints

- **Branch & git:** semua commit ke `feature/ui-foundation-standardization`; PR #41 tidak boleh di-merge sendiri; commit kecil & deskriptif (gaya repo: `feat(ui): ...` bahasa Indonesia).
- **Visual (nilai verbatim):** kartu/kontainer `shadow-[0_2px_12px_-4px_rgba(14,59,107,0.06),0_1px_3px_rgba(0,0,0,0.04)]`; kartu interaktif `hover:shadow-[0_8px_24px_-4px_rgba(14,59,107,0.12),0_2px_6px_rgba(0,0,0,0.06)] hover:-translate-y-0.5 transition-all duration-200`; floating/modal/dropdown `shadow-2xl rounded-2xl backdrop-blur-sm`; ritme vertikal `gap-4 sm:gap-6`. Tanpa border kartu (`border border-sanmal-border` dihapus). Dark mode proporsional; UI Bahasa Indonesia; hormati `prefers-reduced-motion: reduce`.
- **Kontrak dilindungi (dilarang mengubah):** role/permission/policy/middleware/rute Fortify; payload form, nama input backend, validasi, error handling; public properties, event listener, lifecycle hooks, query binding (`wire:model.live`) Livewire; rekaman kamera/GPS, watermark, audit trail, sesi jam kerja, approval. Hanya presentasi yang disentuh.
- **Auth shell:** halaman Auth mempertahankan shell simple (centered card) tanpa `x-ui.page`.
- **Perintah verifikasi:** test fokus `./vendor/bin/pest tests/Feature/<Test>.php`; lint `composer lint:check` (perbaiki dengan `./vendor/bin/pint --repair <file>`); build `npm run build`; e2e `npm run ui:baseline`.
- **Bukti visual:** tiap rute diperiksa via browser tooling pada lebar 360/768/1280 px × tema light/dark; bukti dicatat di `docs/ui/PAGE-ADOPTION-MATRIX.md` kolom Local evidence dengan SHA commit.
- **Server dev untuk bukti:** `npm run dev` (background) + `php artisan serve --host=127.0.0.1 --port=8000` (background); URL bukti `http://127.0.0.1:8000/...`.
- **Deployment:** tanpa SSH/Node/Composer di host; build ZIP dari `main`; vendor/`.env` di luar document root.

## Review Focus

1. **Kontrak Livewire terlanggar saat styling** — memindahkan/mengganti atribut form atau SFC bisa memutus `wire:model`/nama input; halaman wajib tetap hijau test fokusnya (di-pin: langkah test fokus di setiap task rute + `tests/Feature/UiFormControlsTest.php`).
2. **Dark mode rusak di halaman baru** — warna hardcode/light-only lolos di light; (di-pin: bukti browser 2 tema per rute, langkah 4 tiap task rute; `tests/Feature/DesignTokensTest.php`, `tests/Feature/UiTokensAndThemeTest.php` di task yang menyentuh token).
3. **Overflow 360 px pada tabel/detail/form** — konten lebar harus stack/card, bukan scroll horizontal memaksa; (di-pin: bukti browser 360 px per rute + `npm run ui:baseline` Task 19).
4. **Konflik merge filter-panel merusak kontrak filter URL/draft-apply** — resolusi hanya boleh menggabungkan visual baru dengan kontrak lama; (di-pin: Task 1 menjalankan `tests/Feature/UiAdminFilterPanelTest.php`, `tests/Feature/AdminQuickStatusFilterPresentationTest.php`, `tests/Feature/AttendanceDateFilterTest.php`).
5. **Kebocoran file privat di release ZIP** — `vendor/`/`.env`/source tidak boleh berada di bawah document root; (di-pin: `tests/Feature/Deployment/ReleasePackageTest.php` pada rencana cPanel Task 2, dieksekusi via Task 26 rencana ini).

---

## FASE 0 — Basis bersih & merge

> **Keputusan workspace:** pekerjaan dilakukan **in-place** di checkout saat ini pada branch `feature/ui-foundation-standardization`. Alasan: PR #41 memakai branch ini sebagai head, sehingga worktree linked pada branch yang sama tidak bisa dibuat (branch sudah checked out), dan AGENTS.md melarang branch baru tanpa izin. Prasyarat: tree bersih.

### Task 1: Merge `origin/feature/ui-redesign` + resolve konflik filter-panel

**Files:**
- Modify: `resources/views/components/admin/filter-panel.blade.php` (konflik tunggal)
- Test: `tests/Feature/UiAdminFilterPanelTest.php`, `tests/Feature/AdminQuickStatusFilterPresentationTest.php`, `tests/Feature/AttendanceDateFilterTest.php`

**Interfaces:**
- Consumes: `git fetch origin feature/ui-redesign`; baseline commit `277c8979`.
- Produces: branch merge dengan `origin/feature/ui-redesign`; PR #41 `mergeable` kembali; push ke origin.

- [ ] **Step 1: Verifikasi prasyarat** — `git status --short` harus kosong; jalankan baseline `./vendor/bin/pest tests/Feature/UiAdminFilterPanelTest.php tests/Feature/AdminQuickStatusFilterPresentationTest.php tests/Feature/AttendanceDateFilterTest.php`. Expected: PASS.
- [ ] **Step 2: Merge** — `git fetch origin feature/ui-redesign && git merge origin/feature/ui-redesign`. Expected: konflik hanya di `resources/views/components/admin/filter-panel.blade.php`.
- [ ] **Step 3: Resolve konflik** — baca kedua sisi (`ours` = foundation, `theirs` = ui-redesign). Aturan keputusan: (a) kontrak `x-admin.filter-panel` sebagai adapter `x-ui.filter-toggle`/`x-ui.filter-panel` + binding URL query + kontrak draft/apply Livewire tidak boleh berubah perilaku; (b) ambil visual terbaru dari sisi foundation (tactile filters, shadow tanpa border); (c) jika `theirs` menambah fitur/kolom filter baru, masukkan fiturnya dengan visual baru; (d) tidak ada atribut Livewire yang di-rename.
- [ ] **Step 4: Verifikasi** — `git add resources/views/components/admin/filter-panel.blade.php && git commit` (merge commit); `./vendor/bin/pest tests/Feature/UiAdminFilterPanelTest.php tests/Feature/AdminQuickStatusFilterPresentationTest.php tests/Feature/AttendanceDateFilterTest.php` Expected: PASS; `composer lint:check` Expected: PASS; `npm run build` Expected: sukses.
- [ ] **Step 5: Push + minta owner merge** — `git push origin feature/ui-foundation-standardization`; laporkan ke owner bahwa PR #41 siap direview/merge (gerbang owner; pekerjaan Fase 1 berlanjut tanpa menunggu).

---

## FASE 1 — 21 rute pending (visual refinement)

> Pola umum setiap task rute: (1) setrika visual sesuai komposisi rute di bawah; (2) test fokus; (3) `composer lint:check` + `npm run build`; (4) bukti browser 360/768/1280 × light/dark + update baris matrix (`Visual/layout refinement` → `refined`, Local evidence + SHA); (5) commit.
> **Komposisi form-family (create/edit):** satu `x-ui.card` elevated `max-w-3xl`, field stack `space-y-6` dengan grouping logis per seksi (`x-ui.section` bila >1 seksi), baris aksi di bawah form (primer kanan, sekunder kiri), tanpa border.
> **Komposisi detail-family (show):** header identitas + badge status di `x-ui.page-header`, grid metadata `x-ui.metadata-item` (grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 `gap-4 sm:gap-6`), seksi konten `x-ui.section` dengan kartu elevated, aksi primer di header.

### Task 2: Clients create & edit

**Files:**
- Modify: `resources/views/pages/admin/clients/create.blade.php`, `resources/views/pages/admin/clients/edit.blade.php`

**Interfaces:**
- Consumes: komposisi form-family; `x-ui.page/page-header/card/field/input/textarea/select/button` yang ada.
- Produces: baris matrix `admin.clients.create` & `admin.clients.edit` → `refined`.

- [ ] **Step 1: Setrika visual** — hapus border kartu → shadow verbatim; konsolidasi field ke `x-ui.field` shell; grup: identitas (nama, PIC, kontak) dan alamat (`x-admin.location-address-picker`); pastikan numeric-data styling terpasang (UjiNumericTypographyAdoptionTest lulus).
- [ ] **Step 2: Test fokus** — `./vendor/bin/pest tests/Feature/AdminClientLocationTest.php tests/Feature/AdminResourcePagesTest.php tests/Feature/AdminDataMasterDialectTest.php`. Expected: PASS.
- [ ] **Step 3: Lint + build** — `composer lint:check && npm run build`. Expected: PASS/sukses.
- [ ] **Step 4: Bukti browser + matrix** — buka `/admin/clients/create` dan `/admin/clients/{id}/edit` pada 360/768/1280 × light/dark; update dua baris matrix + SHA.
- [ ] **Step 5: Commit** — `feat(ui): refine client create and edit surfaces`.

### Task 3: Clients show

**Files:**
- Modify: `resources/views/pages/admin/clients/show.blade.php`

**Interfaces:**
- Consumes: komposisi detail-family; `x-admin.location-map-link`.
- Produces: baris matrix `admin.clients.show` → `refined`.

- [ ] **Step 1: Setrika visual** — header identitas + badge status; metadata grid (kontak, alamat, lokasi terkait); seksi lokasi terkait sebagai kartu elevated + `x-admin.location-map-link`.
- [ ] **Step 2: Test fokus** — `./vendor/bin/pest tests/Feature/AdminClientLocationTest.php tests/Feature/AdminResourcePagesTest.php`. Expected: PASS.
- [ ] **Step 3: Lint + build** — `composer lint:check && npm run build`.
- [ ] **Step 4: Bukti browser + matrix** — `/admin/clients/{id}` 360/768/1280 × light/dark; update baris matrix + SHA.
- [ ] **Step 5: Commit** — `feat(ui): refine client detail surface`.

### Task 4: Locations create & edit

**Files:**
- Modify: `resources/views/pages/admin/locations/create.blade.php`, `resources/views/pages/admin/locations/edit.blade.php`

**Interfaces:**
- Consumes: komposisi form-family; `x-admin.location-address-picker` (kontrak geocoding dipertahankan).
- Produces: baris matrix `admin.locations.create` & `admin.locations.edit` → `refined`.

- [ ] **Step 1: Setrika visual** — form card; grup: identitas lokasi, alamat + picker, koordinat; picker tidak berubah perilaku.
- [ ] **Step 2: Test fokus** — `./vendor/bin/pest tests/Feature/AdminLocationAddressPickerTest.php tests/Feature/AdminLocationRoutesTest.php tests/Feature/AdminClientLocationTest.php`. Expected: PASS.
- [ ] **Step 3: Lint + build** — `composer lint:check && npm run build`.
- [ ] **Step 4: Bukti browser + matrix** — kedua halaman 360/768/1280 × light/dark; update matrix + SHA.
- [ ] **Step 5: Commit** — `feat(ui): refine location form surfaces`.

### Task 5: Projects create & edit

**Files:**
- Modify: `resources/views/pages/admin/projects/create.blade.php`, `resources/views/pages/admin/projects/edit.blade.php`, `resources/views/pages/admin/projects/_form.blade.php` (partial bersama)

**Interfaces:**
- Consumes: komposisi form-family; partial `_form.blade.php` dipakai kedua halaman.
- Produces: baris matrix `admin.projects.create` & `admin.projects.edit` → `refined`.

- [ ] **Step 1: Setrika visual** — kerjakan di partial `_form.blade.php` agar kedua halaman konsisten; grup: identitas proyek, client terkait, jadwal/anggaran (numeric-data styling).
- [ ] **Step 2: Test fokus** — `./vendor/bin/pest tests/Feature/AdminProjectTest.php tests/Feature/AdminResourcePagesTest.php`. Expected: PASS.
- [ ] **Step 3: Lint + build** — `composer lint:check && npm run build`.
- [ ] **Step 4: Bukti browser + matrix** — kedua halaman 360/768/1280 × light/dark; update matrix + SHA.
- [ ] **Step 5: Commit** — `feat(ui): refine project form surfaces`.

### Task 6: Employees create & edit

**Files:**
- Modify: `resources/views/pages/admin/employees/create.blade.php`, `resources/views/pages/admin/employees/edit.blade.php`

**Interfaces:**
- Consumes: komposisi form-family; `x-ui.date-picker` (pilot `joined_at`, test sudah authored); edit memakai `x-ui.modal`/metadata/badge existing.
- Produces: baris matrix `admin.employees.create` & `admin.employees.edit` → `refined`.

- [ ] **Step 1: Setrika visual** — grup: identitas pegawai, penempatan (role/organisasi/proyek), tanggal bergabung (`x-ui.date-picker`), kredensial; edit: metadata identitas di atas form.
- [ ] **Step 2: Test fokus** — `./vendor/bin/pest tests/Feature/AdminEmployeePageTest.php tests/Feature/EmployeeAccountManagementTest.php tests/Feature/UiDatePickerComponentTest.php`. Expected: PASS.
- [ ] **Step 3: Lint + build** — `composer lint:check && npm run build`.
- [ ] **Step 4: Bukti browser + matrix** — kedua halaman 360/768/1280 × light/dark; update matrix + SHA.
- [ ] **Step 5: Commit** — `feat(ui): refine employee form surfaces`.

### Task 7: Koreksi-absensi show (admin)

**Files:**
- Modify: `resources/views/pages/admin/attendance-corrections/show.blade.php`

**Interfaces:**
- Consumes: komposisi detail-family; `x-ui.photo-preview` (pratinjau bukti, kontrak domain dipertahankan); Flux callout existing.
- Produces: baris matrix `admin.attendance-corrections.show` → `refined`.

- [ ] **Step 1: Setrika visual** — header identitas + badge status; metadata grid (pegawai, waktu asli vs koreksi, alasan); seksi bukti foto via `x-ui.photo-preview` dengan kartu elevated; aksi approval di header.
- [ ] **Step 2: Test fokus** — `./vendor/bin/pest tests/Feature/AttendanceCorrectionWorkflowTest.php tests/Feature/AdminResourcePagesTest.php`. Expected: PASS.
- [ ] **Step 3: Lint + build** — `composer lint:check && npm run build`.
- [ ] **Step 4: Bukti browser + matrix** — halaman 360/768/1280 × light/dark; update matrix + SHA.
- [ ] **Step 5: Commit** — `feat(ui): refine attendance correction review surface`.

### Task 8: Permohonan show & lembur show (admin)

**Files:**
- Modify: `resources/views/pages/admin/leave-requests/show.blade.php`, `resources/views/pages/admin/overtime-requests/show.blade.php`

**Interfaces:**
- Consumes: komposisi detail-family; Flux modal/callout existing; status badge adapter.
- Produces: baris matrix `admin.leave-requests.show` & `admin.overtime-requests.show` → `refined`.

- [ ] **Step 1: Setrika visual** — kedua halaman pola sama: header identitas + badge, metadata grid (pemohon, periode/durasi, catatan), seksi keputusan (form approval `select/textarea`) di kartu elevated; modal approval tanpa border → `rounded-2xl shadow-2xl`.
- [ ] **Step 2: Test fokus** — `./vendor/bin/pest tests/Feature/LeaveRequestWorkflowTest.php tests/Feature/OvertimeWorkflowTest.php tests/Feature/RequestCenterTest.php`. Expected: PASS.
- [ ] **Step 3: Lint + build** — `composer lint:check && npm run build`.
- [ ] **Step 4: Bukti browser + matrix** — kedua halaman 360/768/1280 × light/dark; update matrix + SHA.
- [ ] **Step 5: Commit** — `feat(ui): refine admin request detail surfaces`.

### Task 9: Permintaan-reset-password index (admin)

**Files:**
- Modify: `resources/views/pages/admin/password-reset-requests/index.blade.php`

**Interfaces:**
- Consumes: pola list yang sudah refined di index lain (filter panel + kartu elevated + empty state); `x-ui.textarea` untuk catatan approval.
- Produces: baris matrix `admin.password-reset-requests.index` → `refined`.

- [ ] **Step 1: Setrika visual** — header + filter panel konsisten `admin.leave-requests.index`; daftar kartu elevated; empty state; aksi per kartu.
- [ ] **Step 2: Test fokus** — `./vendor/bin/pest tests/Feature/AdminResourcePagesTest.php tests/Feature/AuthForgotResetTest.php`. Expected: PASS.
- [ ] **Step 3: Lint + build** — `composer lint:check && npm run build`.
- [ ] **Step 4: Bukti browser + matrix** — halaman 360/768/1280 × light/dark; update matrix + SHA.
- [ ] **Step 5: Commit** — `feat(ui): refine password reset request list`.

### Task 10: Profil pegawai & keamanan akun (SFC)

**Files:**
- Modify: `resources/views/pages/employee/⚡employee-profile.blade.php`, `resources/views/pages/settings/⚡security.blade.php`

**Interfaces:**
- Consumes: komposisi form-family; `x-ui.photo-preview` pada profil (kontrak upload foto dipertahankan); Flux heading/callout existing.
- Produces: baris matrix `profile.edit` & `security.edit` → `refined`.

- [ ] **Step 1: Setrika visual** — kedua SFC: kartu elevated `max-w-2xl`, field stack, aksi bawah; profil: seksi foto + identitas; keamanan: seksi password; tambah `pb-28` bila memakai dock pegawai mobile.
- [ ] **Step 2: Test fokus** — `./vendor/bin/pest tests/Feature/EmployeeProfileTest.php tests/Feature/Settings/ProfileUpdateTest.php tests/Feature/Settings/SecurityTest.php tests/Feature/Settings/SecurityDialectTest.php`. Expected: PASS.
- [ ] **Step 3: Lint + build** — `composer lint:check && npm run build`.
- [ ] **Step 4: Bukti browser + matrix** — `/profil` dan `/keamanan-akun` 360/768/1280 × light/dark; update matrix + SHA.
- [ ] **Step 5: Commit** — `feat(ui): refine employee profile and account security pages`.

### Task 11: Notifikasi index

**Files:**
- Modify: `resources/views/pages/notifications/index.blade.php`, `resources/views/components/ui/notification-dropdown.blade.php`, `resources/views/components/ui/notification-clear-button.blade.php`, `resources/views/layouts/app/sidebar.blade.php`, `app/View/Composers/AppSidebarComposer.php`, `app/Http/Controllers/NotificationController.php`, `routes/web.php`

**Interfaces:**
- Consumes: pola list refined; `x-ui.notification-dropdown` owner terpisah (slice D). Clear inbox is an irreversible user-scoped deletion of database notification rows only; require `x-ui.modal` confirmation and preserve underlying domain records.
- Produces: baris matrix `notifications.index` → `refined`.

- [ ] **Step 1: Setrika visual** — header + daftar kartu elevated dengan badge tipe/telah-baca; aksi tandai-sudah-dibaca; shared icon action to clear inbox with explicit destructive confirmation and full inbox count; empty state. Refine `x-ui.notification-dropdown` into a compact, viewport-bounded mobile preview with internal scrolling, close action, and the same confirmed inbox clear control.
- [ ] **Step 2: Test fokus** — `./vendor/bin/pest tests/Feature/NotificationsPageTest.php tests/Feature/NotificationDropdownTest.php tests/Feature/AdminSidebarNotificationTest.php`. Cover conditional pagination, clear-action visibility, current-user-only deletion, and popover behavior. Expected: PASS.
- [ ] **Step 3: Lint + build** — `composer lint:check && npm run build`.
- [ ] **Step 4: Bukti browser + matrix** — halaman 360/768/1280 × light/dark; update matrix + SHA.
- [ ] **Step 5: Commit** — `feat(ui): refine notifications page`.

### Task 12: Permohonan cuti create (pegawai)

**Files:**
- Modify: `resources/views/pages/employee/leave-requests/create.blade.php`

**Interfaces:**
- Consumes: komposisi form-family; Flux callout existing.
- Produces: baris matrix `leave-requests.create` → `refined`.

- [ ] **Step 1: Setrika visual** — form card `max-w-2xl`: jenis cuti (`select`), periode (date inputs kontrak backend tetap), alasan (`textarea`); callout info kuota di atas form; `pb-28` untuk dock mobile.
- [ ] **Step 2: Test fokus** — `./vendor/bin/pest tests/Feature/LeaveRequestWorkflowTest.php tests/Feature/EmployeeWorkflowPagesTest.php`. Expected: PASS.
- [ ] **Step 3: Lint + build** — `composer lint:check && npm run build`.
- [ ] **Step 4: Bukti browser + matrix** — `/permohonan/buat` 360/768/1280 × light/dark; update matrix + SHA.
- [ ] **Step 5: Commit** — `feat(ui): refine employee leave request form`.

### Task 13: Auth quartet

**Files:**
- Modify: `resources/views/pages/auth/verify-email.blade.php`, `resources/views/pages/auth/confirm-password.blade.php`, `resources/views/pages/auth/activate-account.blade.php`, `resources/views/pages/auth/first-password-change.blade.php`

**Interfaces:**
- Consumes: Auth simple shell (centered card, dipertahankan); pola halaman login yang sudah refined (h-12 inputs, tombol submit 48px, kartu elevated).
- Produces: baris matrix `verification.notice`, `password.confirm`, `employee-activation.show`, `account.password.first-change` → `refined`.

- [ ] **Step 1: Setrika visual** — keempat halaman: kartu elevated `max-w-md` centered, input `h-12`, tombol submit `h-12` full-width, copy Bahasa Indonesia; verify-email: ikon/status + aksi kirim-ulang; confirm-password & first-password-change: form tunggal; activate-account: form set-password + catatan token.
- [ ] **Step 2: Test fokus** — `./vendor/bin/pest tests/Feature/AuthVerifyTest.php tests/Feature/Auth/PasswordConfirmationTest.php tests/Feature/AuthActivateTest.php tests/Feature/AuthUiTest.php tests/Feature/AuthLayoutTest.php tests/Feature/AuthSharedDialectTest.php`. Expected: PASS.
- [ ] **Step 3: Lint + build** — `composer lint:check && npm run build`.
- [ ] **Step 4: Bukti browser + matrix** — keempat halaman 360/768/1280 × light/dark (auth tanpa login untuk halaman publik); update 4 baris matrix + SHA.
- [ ] **Step 5: Commit** — `feat(ui): refine remaining auth pages to elevated card shell`.

---

## FASE 2 — Rekonsiliasi component-slice ledger

> Aturan: tiap slice direkonsiliasi terhadap 40 baris matrix; perubahan komponen shared diperbaiki ke SEMUA konsumennya dalam task yang sama; baris ledger diberi status + bukti (bukti `no change required` = test komponen + grep konsumen + catatan). Update `docs/ui/PAGE-ADOPTION-MATRIX.md` § Component-slice ledger.

### Task 14: Slice grup A — controls & aksi (4 slice)

**Slices:** Buttons and action links; Field shell and text controls; Date-only fields; Export actions.
**Files:** Modify (bila perlu): `resources/views/components/ui/button.blade.php`, `ui/field.blade.php`, `ui/input.blade.php`, `ui/select.blade.php`, `ui/textarea.blade.php`, `ui/checkbox.blade.php`, `ui/date-picker.blade.php`, `ui/export-button.blade.php` + konsumen yang tersisa.
**Interfaces:**
- Consumes: hasil Fase 1 (semua form sudah memakai owner ini).
- Produces: 4 baris ledger → `complete`/`no change required` + bukti.

- [ ] **Step 1: Rekonsiliasi konsumen** — grep seluruh konsumen tiap owner; bandingkan dengan 40 baris matrix; daftar konsumen yang belum memakai owner canonical (harusnya nol setelah Fase 1; jika ada, perbaiki sekarang).
- [ ] **Step 2: Verifikasi date-picker pilot** — pastikan sisa konsumen date-only memakai `x-ui.date-picker` atau owner domain yang dikecualikan eksplisit (Week Strip/calendar).
- [ ] **Step 3: Test + bukti** — `./vendor/bin/pest tests/Feature/UiButtonComponentTest.php tests/Feature/UiFormControlsTest.php tests/Feature/UiCheckboxComponentTest.php tests/Feature/UiSelectComponentTest.php tests/Feature/UiTextareaComponentTest.php tests/Feature/UiDatePickerComponentTest.php tests/Feature/DatePickerAdoptionTest.php tests/Feature/ExportRangeOptionsTest.php`; update 4 baris ledger + bukti.
- [ ] **Step 4: Commit** — `docs(ui): reconcile controls and action component slices`.

### Task 15: Slice grup B — surfaces & feedback (4 slice)

**Slices:** Cards and record surfaces; Metadata and identity display; Badges and status indicators; Empty and feedback states.
**Files:** Modify (bila perlu): `components/ui/card.blade.php`, `ui/metadata-item.blade.php`, `ui/avatar.blade.php`, `ui/badge.blade.php`, `ui/empty-state.blade.php`, `ui/flash-message.blade.php` + adapter domain (`x-admin.employee-status-badge`, `x-admin.request-status-badge`, domain status adapters).
**Interfaces:**
- Consumes: hasil Fase 1.
- Produces: 4 baris ledger → `complete`/`no change required` + bukti.

- [ ] **Step 1: Rekonsiliasi konsumen** — semua kartu memakai shadow verbatim tanpa border; badge status hanya lewat adapter domain; metadata via `x-ui.metadata-item`.
- [ ] **Step 2: Test + bukti** — `./vendor/bin/pest tests/Feature/UiCardComponentTest.php tests/Feature/UiMetadataItemComponentTest.php tests/Feature/UiBadgeComponentTest.php tests/Feature/UiFeedbackComponentsTest.php tests/Feature/UiDialectComponentsTest.php tests/Feature/UiNumericTypographyAdoptionTest.php`; update ledger + bukti.
- [ ] **Step 3: Commit** — `docs(ui): reconcile surface and feedback component slices`.

### Task 16: Slice grup C — interaksi & data (3 slice)

**Slices:** Dialogs and photo preview; Filters and disclosures; Tables, record lists, and pagination.
**Files:** Modify (bila perlu): `components/ui/modal.blade.php`, `ui/photo-preview.blade.php`, `attendance/photo-preview.blade.php`, `ui/filter-toggle.blade.php`, `ui/filter-panel.blade.php`, `admin/filter-panel.blade.php`, `resources/views/vendor/pagination/*.blade.php` + Flux table consumers.
**Interfaces:**
- Consumes: hasil Task 1 (filter-panel ter-merge).
- Produces: 3 baris ledger → `complete`/`no change required` + bukti.

- [ ] **Step 1: Rekonsiliasi konsumen** — modal/dialog: `rounded-2xl shadow-2xl backdrop-blur-sm` tanpa border; filter: kontrak URL/draft-apply utuh di semua konsumen; tabel: keputusan representasi per data (native table kronologis, Flux table interaktif, review list, card) sudah konsisten dengan §4 PROJECT-STATUS; pagination override aktif di semua halaman terpaginasi.
- [ ] **Step 2: Test + bukti** — `./vendor/bin/pest tests/Feature/UiModalComponentTest.php tests/Feature/UiPhotoPreviewComponentTest.php tests/Feature/UiAdminFilterPanelTest.php tests/Feature/AdminQuickStatusFilterPresentationTest.php tests/Feature/AttendanceDateFilterTest.php`; `npm run ui:baseline`; update ledger + bukti.
- [ ] **Step 3: Commit** — `docs(ui): reconcile interaction and data component slices`.

### Task 17: Slice grup D — shell & navigasi (4 slice)

**Slices:** Page container and gutters; Page headers and section rhythm; App shell and navigation; Notification preview/list.
**Files:** Modify (bila perlu): `components/ui/page.blade.php`, `ui/page-header.blade.php`, `ui/section.blade.php`, `admin/page-header.blade.php`, layout `resources/views/layouts/**`, `ui/notification-dropdown.blade.php`.
**Interfaces:**
- Consumes: hasil Fase 1 (semua rute memakai container/header owner).
- Produces: 4 baris ledger → `complete`/`no change required` + bukti.

- [ ] **Step 1: Rekonsiliasi konsumen** — semua rute App memakai `x-ui.page` (Auth dikecualikan via shell contract); header/rhythm konsisten `gap-4 sm:gap-6`; sidebar/user menu/dock pegawai tanpa regresi; dropdown notifikasi konsisten tema.
- [ ] **Step 2: Test + bukti** — `./vendor/bin/pest tests/Feature/UiLayoutComponentsTest.php tests/Feature/AppSidebarComposerTest.php tests/Feature/EmployeeShellTest.php tests/Feature/EmployeeMobileNavigationTest.php tests/Feature/AdminSidebarNotificationTest.php tests/Feature/NotificationDropdownTest.php`; update ledger + bukti.
- [ ] **Step 3: Commit** — `docs(ui): reconcile shell and navigation component slices`.

### Task 18: Slice grup E — komposisi domain (5 slice)

**Slices:** Admin location composition; Dashboard compositions; Auth compositions; Attendance calendar and summary; Camera, evidence, and GPS presentation.
**Files:** Verify (mayoritas `no change required`): `components/admin/location-*.blade.php`, `dashboard/*.blade.php`, `auth/*.blade.php`, `attendance/*.blade.php`, `resources/js/attendance-photo.js`.
**Interfaces:**
- Consumes: hasil Fase 1.
- Produces: 5 baris ledger → `complete`/`no change required` + bukti.

- [ ] **Step 1: Rekonsiliasi verifikasi-only** — komposisi domain ini sudah `refined` di routenya; cukup bukti: kontrak kamera/GPS/evidence TIDAK berubah perilaku (grep + test), Week Strip/calendar semantik utuh, auth shell utuh.
- [ ] **Step 2: Test + bukti** — `./vendor/bin/pest tests/Feature/AttendancePagesTest.php tests/Feature/EmployeeAttendancePageTest.php tests/Feature/AttendanceCalendarIndicatorTest.php tests/Feature/DashboardTest.php tests/Feature/EmployeeDashboardUiTest.php tests/Feature/AdminDashboardUiTest.php tests/Feature/AuthLoginTest.php tests/Feature/AuthLayoutTest.php tests/Feature/UiPhotoPreviewComponentTest.php`; update 5 baris ledger + bukti.
- [ ] **Step 3: Commit** — `docs(ui): reconcile domain composition component slices`.

---

## FASE 3 — QA final

### Task 19: Perluas e2e baseline + QA layar error

**Files:**
- Modify: `e2e/ui-baseline.spec.js`
- Document: `docs/ui/UI-FOUNDATION-QA.md`

**Interfaces:**
- Consumes: 40 rute refined.
- Produces: e2e mencakup Auth + semua create/edit/detail; catatan QA error screens.

- [ ] **Step 1: Perluas spec e2e** — tambah set Auth (login, verify, confirm-password, aktivasi, first-change, reset pages) dan set create/edit/detail yang belum tercakup (clients create/show/edit, locations create/edit, projects create/edit, employees create/edit, koreksi show, permohonan show, lembur show, reset-requests index, profil, keamanan, notifikasi, cuti create) pada lebar 360/768/1280.
- [ ] **Step 2: Jalankan** — `npm run ui:baseline`. Expected: PASS.
- [ ] **Step 3: QA layar error + zoom** — via browser: buka URL 404 (autentikasi → abort 404) dan catat tampilan fallback (keputusan §10.5: diterima sebagai-nya); cek 200% zoom pada alur kritis (absensi, form approval); catat reduced-motion.
- [ ] **Step 4: Catat + commit** — tulis hasil ke `docs/ui/UI-FOUNDATION-QA.md`; `docs(ui): extend e2e baseline to auth and form routes`.

### Task 20: Stamp `locally verified` + rekonsiliasi akhir matrix

**Files:**
- Modify: `docs/ui/PAGE-ADOPTION-MATRIX.md`

**Interfaces:**
- Consumes: bukti Task 2–19.
- Produces: 40 baris → `locally verified` (kecuali exception; tidak ada yang diminta); rule rekonsiliasi §Reconciliation rule terpenuhi.

- [ ] **Step 1: Stamp per rute** — tiap baris: `locally verified` + bukti (SHA commit, viewport, tema, hasil) dari langkah-langkah Fase 1/2/3; jalankan ulang rekonsiliasi (setiap rute ↔ satu baris; setiap baris ↔ rute nyata).
- [ ] **Step 2: Gerbang Task 8 master plan** — konfirmasi syarat "setiap baris `locally verified` atau exception sebelum final QA" terpenuhi; update catatan ledger di bagian bawah matrix.
- [ ] **Step 3: Commit** — `docs(ui): record locally verified evidence for all active routes`.

---

## FASE 4 — Rilis

### Task 21: Gerbang merge ke main + verifikasi CI (owner + agen)

**Files:** — (operasi git/CI saja)
**Interfaces:**
- Consumes: seluruh Fase 1–3 di-merge owner ke `feature/ui-redesign` (PR #41), lalu owner merge `feature/ui-redesign` → `main`.
- Produces: CI hijau di HEAD `main`; `gh` run ID tercatat.

- [ ] **Step 1: Konfirmasi kedua merge owner** — PR #41 merged; `feature/ui-redesign` → `main` merged (owner).
- [ ] **Step 2: Verifikasi CI** — `gh run list --branch main --limit 3` → run terbaru di HEAD main sukses (Pint, PHPStan targeted, MariaDB, SQLite). Expected: hijau; catat run ID di progress doc.
- [ ] **Step 3: Full regression lokal** — `./vendor/bin/pest` penuh (MariaDB) + suite SQLite (`php artisan test` konfigurasi CI sqlite bila tersedia). Expected: hijau; baseline failures yang pre-existing dicatat terpisah, tidak disembunyikan.

### Task 22: PHPStan targeted + catatan baseline

**Files:**
- Document: `docs/superpowers/progress/2026-11-12-release-completion.md`

**Interfaces:**
- Consumes: HEAD main.
- Produces: status PHPStan tercatat tanpa memperluas `ignoreErrors`.

- [ ] **Step 1: Jalankan** — `composer types:check`. Expected: baseline issue yang sama seperti CI (continue-on-error); JANGAN memperluas ignoreErrors.
- [ ] **Step 2: Catat** — jumlah issue, daftar file teratas, dan tindak lanjut (technical debt terpisah, sesuai PROJECT-STATUS §6); commit `docs: record phpstan baseline status for release`.

### Task 23: Security audit rilis

**Files:**
- Create: `docs/security/RELEASE-SECURITY-AUDIT.md`

**Interfaces:**
- Consumes: HEAD main; policy/policy-middleware existing.
- Produces: audit tercatat dengan temuan + status.

- [ ] **Step 1: Audit otorisasi lintas role** — matriks endpoint admin/employee/superadmin vs policy; tulis test cepat bila celah ditemukan (jangan ubah policy di task ini — temuan dilaporkan ke owner dulu).
- [ ] **Step 2: Audit akses file privat** — pastikan storage bukti absensi privat: request langsung ke path storage harus ditolak; akses hanya lewat route ter-otorisasi.
- [ ] **Step 3: Audit session/secrets** — `APP_DEBUG=false` produksi, cookie secure, `.env` tidak ter-commit, secrets tidak di repo.
- [ ] **Step 4: Tulis + commit** — `docs/security/RELEASE-SECURITY-AUDIT.md` (temuan, status, tindak lanjut); `docs: record release security audit`.

### Task 24: Checklist device QA (kamera/GPS) untuk owner

**Files:**
- Create: `docs/deployment/DEVICE-QA-CHECKLIST.md`

**Interfaces:**
- Consumes: alur absensi kamera/GPS/watermark/upload existing.
- Produces: checklist perangkat nyata siap dieksekusi owner.

- [ ] **Step 1: Tulis checklist** — per perangkat (Android Chrome, iOS Safari): HTTPS aktif, izin kamera & lokasi (grant/deny), orientasi potret/landscape, timeout GPS, watermark muncul, upload sukses/jaringan lambat, modal & Livewire state tidak hilang; skenario koreksi & riwayat.
- [ ] **Step 2: Commit** — `docs: add device qa checklist for attendance workflows`; serahkan ke owner untuk dieksekusi saat aplikasi sudah di-deploy (atau via tunnel HTTPS lokal lebih awal — opsional).

---

## FASE 5 — Deployment (eksekusi rencana cPanel existing)

> Sumber kebenaran: `docs/superpowers/plans/2026-11-11-nimbus-one-cpanel-deployment.md` — jalankan checkbox-nya apa adanya via executing-plans/subagent-driven. Rencana ini hanya menjembatani input & keputusan.

### Task 25: Readiness matrix Nimbus One (input owner) — cPanel plan Task 1

**Files:**
- Create: `docs/deployment/NIMBUS-ONE-READINESS.md` (sesuai rencana cPanel)

**Interfaces:**
- Consumes: fakta provider dari owner (checklist 8 butir + jawaban staging + nilai `.env` §8 desain).
- Produces: readiness matrix `verified`/`blocked`/`owner-provider confirmation required`; keputusan layout document root; keputusan mekanisme migration/cron; keputusan skenario rollback (staging vs langsung produksi).

- [ ] **Step 1: Rekam kebutuhan runtime aplikasi** — versi PHP floor, extensions dari composer.lock, writable dirs, session/cache/queue drivers, storage, scheduled commands (langkah 1 rencana cPanel).
- [ ] **Step 2: Isi fakta provider** — dari jawaban owner; baris belum terkonfirmasi → `blocked`, deployment tidak lanjut.
- [ ] **Step 3: Putuskan layout & operasi** — document root (`public/` langsung vs adapter `public_html`), mekanisme migration yang aman, skenario rollback sesuai jawaban staging.
- [ ] **Step 4: Verifikasi fit resource** — ukuran ZIP representative, memory/disk/upload vs limit aktual.
- [ ] **Step 5: Commit + go/no-go** — `docs(deployment): record nimbus one readiness matrix`; laporkan keputusan ke owner.

### Task 26: Build & verifikasi release package + runbook — cPanel plan Task 2–4

**Files:**
- Create: `scripts/build-release.sh`, `tests/Feature/Deployment/ReleasePackageTest.php`, `tests/Feature/Deployment/ReleaseBootTest.php`, `docs/deployment/NIMBUS-ONE-CPANEL.md`
- Checkout: **`main`** (clean checkout untuk build)

**Interfaces:**
- Consumes: readiness matrix Task 25; langkah Task 2–4 rencana cPanel (TDD: test paket dulu merah → implement → hijau).
- Produces: release ZIP terverifikasi + runbook cPanel + rollback.

- [ ] **Step 1–N: Eksekusi checkbox Task 2, 3, 4 rencana cPanel** secara berurutan (detail lengkap ada di dokumen itu; jangan duplikasi di sini): build script + package test (TDD), extraction/boot test, runbook upload/extract/env/DB/rollback. Setiap commit mengikuti pesan yang diresepkan rencana cPanel.
- [ ] **Step final: Verifikasi gabungan** — `php artisan test tests/Feature/Deployment`, `./vendor/bin/pest` penuh, `npm run build`; commit evidence.

### Task 27: Release candidate + deploy produksi — cPanel plan Task 5

**Files:**
- Update: `docs/deployment/NIMBUS-ONE-READINESS.md`, `docs/deployment/NIMBUS-ONE-CPANEL.md`

**Interfaces:**
- Consumes: ZIP + runbook Task 26; owner melakukan upload/extract di cPanel.
- Produces: aplikasi hidup di produksi; go/no-go tercatat.

- [ ] **Step 1: Build dari main** — `bash scripts/build-release.sh ../release-artifacts/sanmal-cpanel-release.zip`; catat SHA, ukuran, checksum.
- [ ] **Step 2: Owner upload/extract via cPanel** — ikuti runbook; konfigurasi `.env` produksi (nilai §8 desain: APP_URL+SSL, DB, APP_KEY, SMTP, timezone) via cPanel, bukan commit.
- [ ] **Step 3: Smoke test produksi** — login, role authorization, path read Admin/Employee representatif, akses file privat, mail (email aktivasi/reset terkirim), logs.
- [ ] **Step 4: Verifikasi security boundary** — request langsung ke `.env`, `vendor/`, `app/`, `storage/` → tidak ter-serve publik.
- [ ] **Step 5: Catat go/no-go + commit evidence** — update kedua doc deployment; commit `docs: record release candidate verification and go-no-go`.

---

## FASE 6 — Pasca-deploy

### Task 28: Restore rehearsal + pilot + device QA (owner, dipandu agen)

**Files:**
- Update: `docs/deployment/NIMBUS-ONE-CPANEL.md`, `docs/deployment/DEVICE-QA-CHECKLIST.md`, `docs/PROJECT-STATUS.md`

**Interfaces:**
- Consumes: aplikasi produksi hidup; checklist Task 24.
- Produces: bukti restore, hasil device QA, pilot berjalan; PROJECT-STATUS diperbarui.

- [ ] **Step 1: Device QA di perangkat nyata** — owner eksekusi checklist Task 24 via HTTPS produksi (atau tunnel); temuan dicatat & diperbaiki bila ada (bug baru = rencana tindak lanjut kecil, bukan tambalan di task ini).
- [ ] **Step 2: Backup restore rehearsal** — backup DB+file via cPanel → restore ke tempat terpisah → verifikasi data; catat di runbook.
- [ ] **Step 3: Pilot release** — owner membuat/mengaktifkan akun pegawai pilot (informal, tanpa gate teknis); pantau error/log 1–2 hari; keputusan rollout penuh.
- [ ] **Step 4: Update PROJECT-STATUS.md** — status deployment, bukti CI, hasil device QA, keputusan pilot; commit `docs: update project status after production release`.

---

## Self-review

1. **Spec coverage:** G1 (Task 2–13 + 20), G2 (Task 14–18), G3 (Task 20), G4 (Task 1 + gerbang 21), G5 (Task 21–24), G6 (Task 25–27), G7 (Task 28) — semua terpetakan. §8 inputs: merge owner (T1/T21), fakta provider (T25), `.env` (T27), device QA (T24/T28), pilot (T28), upload cPanel (T27). ✓
2. **Step scan:** tiap langkah satu aksi beresultat checkable; pola rute direferensikan dari header Fase 1, bukan ditranskrip per rute. ✓
3. **Type consistency:** nama file test diambil dari `ls tests/Feature/` aktual; perintah konsisten (`./vendor/bin/pest`, `composer lint:check`, `npm run build`, `npm run ui:baseline`); path view konsisten dengan matrix. ✓
4. **Review Focus:** 5 failure mode → Task 1 (filter kontrak), setiap task rute (Livewire test + bukti dark/360), Task 16 & 19 (ui:baseline), Task 26 (ReleasePackageTest). ✓
5. **Proporsi:** rencana mengatur 28 task; detail per-rute disatukan lewat komposisi bersama; deployment tidak ditulis ulang (referensi). ✓
