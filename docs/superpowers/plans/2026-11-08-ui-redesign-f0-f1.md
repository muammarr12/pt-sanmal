# SanMal UI Redesign — F-set + F0 + F1 Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Menyiapkan jalur git redesain (merge PR → branch baru), membangun baseline audit visual (F0), lalu memasang fondasi light-only dua dialek + shell baru (F1: token, font, komponen `x-ui.*`, sidebar admin, header employee, hapus dark mode, rewrite aturan kerja).

**Architecture:** Satu sistem desain dengan dua dialek peran. Dialek dipilih oleh kelas root layout per halaman: `.dialect-admin` (Instrumen Presisi: paper `#FAFBFC`, garis 1px `#DFE6EC`, radius 4–6px, IBM Plex Sans/Mono) dan `.dialect-employee` (Hangat Operasional: latar `#F2F7FB`, kartu radius 14–16px, Plus Jakarta Sans). Token bersama tetap bernama `sanmal-*`. Kontrak Livewire dan bisnis tidak tersentuh.

**Tech Stack:** Laravel 12 + Blade + Native Livewire 4 SFC + Flux UI 2 + Tailwind v4 (`@theme inline`) + Alpine + Vite (font self-host via `laravel-vite-plugin/fonts`), Playwright (dev-only, F0).

**Spec:** `docs/superpowers/specs/2026-11-08-ui-redesign-design.md` (disetujui owner 8 Nov 2026). Plan ini hanya mencakup **F-set, F0, F1**; F2–F6 mendapat plan tersendiri setelah F1 dan temuan F0.

## Global Constraints

- Kontrak terlindungi (spec §4): role/authorization, field & validasi, Livewire property/action/event/lifecycle, query/filter/sort/pagination/export, attendance session & timestamp, kamera/GPS lifecycle, overtime dua dimensi status, audit trail — **tidak diubah**.
- Stack dikunci: Laravel + Blade + Livewire 4 + Flux UI + Tailwind + Alpine. Dependensi baru hanya Playwright (dev-only) di F0.
- Light-only: semua varian `dark:` dan token `*-dark` dihapus pada F1 (keputusan owner 2-a). Menu tampilan Light/Dark/System dihapus.
- Font self-host saat build (Vite `bunny`) — tidak ada request font ke domain lain saat runtime.
- Aksesibilitas: teks ≥ 4.5:1, kontrol ≥ 3:1, focus-visible, target sentuh ≥ 44px (CTA utama employee 48px). Floor ukuran teks 12px.
- Bahasa UI konsisten Indonesia.
- Setiap task berakhir commit fokus pada branch `feature/ui-redesign`; task yang menyentuh PHP diakhiri `vendor/bin/pint --dirty --format agent`.
- `AGENTS.md` tidak di-track git (gitignore) — perubahannya tetap wajib, tidak muncul di diff.
- `.superpowers/` sudah di `.gitignore`.

## Review Focus

1. **Regresi navigasi per role saat hapus dark & menu tampilan** — sidebar employee harus tetap ungrouped (Beranda, Absensi, Riwayat, Permohonan, Lembur); sidebar admin tetap berkelompok. → Task 6 & 7 (assert test per role).
2. **Teks di bawah kontras/ukuran floor di dialek baru** — label kecil boleh 12px minimum, warna teks dari token (muted `#5B6B80` di paper `#FAFBFC` ≈ 5.4:1). Jangan meniru ukuran 9.5px pada mockup. → Task 4 menetapkan token; Task 9 mencantumkan pengukuran ke template QA owner.
3. **Target sentuh employee menyusut saat shell direbuild** — header/drawer ≥ 44px; CTA utama 48px. → Task 7 (assert test `min-h-11` / `min-h-12`).
4. **Notifikasi sidebar aksesibel** — item memuat jumlah unread yang dibaca screen reader; badge visual `aria-hidden`. → Task 6 (assert test).
5. **Penyisihan dark tidak menyisakan state rusak** — pengguna yang pernah menyimpan preferensi gelap tidak lagi membaca menu tampilan (menu sudah tidak ada); `prefers-color-scheme` tidak boleh mengubah skin. → Task 3 (test negatif `ThemeIsLightOnlyTest`).
6. **Pengiriman font runtime** — font harus di-emit ke `public/build/assets`, tanpa URL CDN di CSS produksi. → Task 4 (verifikasi build artifact) dan Task 9 (grep URL asing di CSS build).

---

### Task 1: Jalur git — verifikasi merge, branch baru, commit spec

**Files:**
- Modify: `.gitignore` (baris `.superpowers/`, sudah berubah di working tree)
- Create: `docs/superpowers/specs/2026-11-08-ui-redesign-design.md` (sudah ada di working tree, untracked — di-commit di task ini)

**Interfaces:**
- Produces: branch `feature/ui-redesign` berbasis `origin/main` berisi spec + `.gitignore` — prasyarat semua task berikut.

- [ ] **Step 1: Verifikasi PR `feature/ui-production-readiness` sudah merged.**
  Run: `git fetch origin main && git merge-base --is-ancestor 8da0391 origin/main && echo MERGED || echo NOT_MERGED`
  Expected: `MERGED`. Jika `NOT_MERGED`: berhenti dan minta owner me-merge PR (owner menyatakan akan merge sendiri); jangan merge mandiri tanpa konfirmasi; jalankan ulang Step 1 setelah konfirmasi.

- [ ] **Step 2: Sinkronkan main lokal dan buat branch redesain.**
  ```bash
  git checkout main && git pull origin main
  git checkout -b feature/ui-redesign
  ```

- [ ] **Step 3: Commit spec + gitignore di branch baru.**
  ```bash
  git add .gitignore docs/superpowers/specs/2026-11-08-ui-redesign-design.md
  git commit -m "docs(redesign): add approved UI redesign spec; ignore .superpowers"
  ```
  Perhatian: `.gitignore` lokal sudah mengandung entry Playwright milik owner (dari commit `8da0391`); pastikan diff hanya menambah `.superpowers/`.

- [ ] **Step 4: Push branch.** `git push -u origin feature/ui-redesign`

---

### Task 2: F0 — scaffolding Playwright, baseline screenshot, log temuan

**Files:**
- Create: `playwright.config.js`, `e2e/ui-baseline.spec.js`, `e2e/helpers/auth.js`
- Create: `docs/ui/redesign/F0-BASELINE-FINDINGS.md`
- Create: `docs/ui/redesign/QA-LOG-TEMPLATE.md`
- Modify: `package.json` (script `ui:baseline`), `.gitignore` (tambah `/e2e/baseline-shots/`)

**Interfaces:**
- Consumes: daftar route dari `php artisan route:list` dipetakan ke inventory `docs/ui/v1-archive/PAGE-INVENTORY.md`.
- Produces: `npm run ui:baseline` menghasilkan screenshot per halaman × viewport (360/768/1280) per role, dan `F0-BASELINE-FINDINGS.md` untuk dipindai task halaman F2–F6.

- [ ] **Step 1: Install Playwright dev-only.**
  Run: `npm install -D @playwright/test && npx playwright install chromium`
  Expected: exit 0.

- [ ] **Step 2: Tulis `playwright.config.js`.** `baseURL` dari env `BASE_URL` (default `http://127.0.0.1:8000`), `testDir: './e2e'`, proyek tunggal chromium; tanpa CI matrix.

- [ ] **Step 3: Tulis helper login `e2e/helpers/auth.js`.** `loginAs(page, email, password)` mengisi form login dan menunggu URL `/`. Kredensial dua akun riil lokal (1 employee, 1 admin) dibaca dari env saat pengujian; tidak dikommit.

- [ ] **Step 4: Tulis `e2e/ui-baseline.spec.js`.** Data: `[{role:'admin', routes:[...route admin...]}, {role:'employee', routes:[...]}]`; untuk tiap kombinasi × viewport `[360, 768, 1280]`: `page.goto` → networkidle → `page.screenshot({path:'e2e/baseline-shots/<role>/<route-slug>@<vw>.png', fullPage:true})`. Assert: tidak ada route yang berakhir status HTTP ≥ 500.

- [ ] **Step 5: Script + ignore.** `package.json`: `"ui:baseline": "playwright test e2e/ui-baseline.spec.js --workers=2"`. `.gitignore`: `/e2e/baseline-shots/`.

- [ ] **Step 6: Run baseline.** Prasyarat: `php artisan serve` aktif + data demo lokal owner tersedia (minta owner seed bila kosong — jangan membuat seeder baru).
  Run: `npm run ui:baseline`
  Expected: pass; semua route inventory punya screenshot.

- [ ] **Step 7: Tulis `docs/ui/redesign/F0-BASELINE-FINDINGS.md`.** Dua tabel: (a) bug nyata terlihat di screenshot (route + viewport + deskripsi), (b) penyimpangan token dari dialek target (mis. warna melenceng). Prioritas per fase F1–F6. Ini funnel wajib untuk task halaman di plan F2+.

- [ ] **Step 8: Commit.** `git add -A && git commit -m "chore(ui-redesign): F0 baseline audit scaffolding and findings"`

---

### Task 3: Hapus dukungan dark theme (light-only)

**Files:**
- Modify: `resources/css/app.css` (hapus blok token `*-dark`, dark badge palette, semua `@media (prefers-color-scheme)`)
- Modify: semua view/komponen berisi `dark:` (±46 file di `resources/views` — hapus kelasnya, jangan ganti warna)
- Modify: `layouts/app/sidebar.blade.php` menu tampilan + `resources/views/partials/head.blade.php` (`@fluxAppearance`)
- Test: update assertion `dark:` pada `UiCardComponentTest`, `UiButtonTest`, `UiMetadataItemTest`, `DashboardTest`, `AttendancePagesTest`, `ReportUiComponentsTest` — hapus assertion tema gelap saja; assertion valid lain dipertahankan

**Interfaces:**
- Produces: CSS terang-only; komponen tanpa `dark:`; layout tanpa `@fluxAppearance`.

- [ ] **Step 1: Buat test negatif baru.** `tests/Feature/ThemeIsLightOnlyTest.php`: render employee dashboard dan admin dashboard dengan `actingAs` masing-masing role; assert response HTML **tidak** memuat substring `dark:`, tidak memuat `class="dark"`, dan tidak memuat menu tampilan (label `Light`).
  Run: `php artisan test --compact tests/Feature/ThemeIsLightOnlyTest.php`
  Expected: FAIL (sisa dark masih ada).

- [ ] **Step 2: Hapus token & aturan dark di `app.css`.** Buang blok dark; pastikan tidak ada `prefers-color-scheme` tersisa dari app.css.

- [ ] **Step 3: Hapus `dark:` di semua views.** Hapus kelas-level (regex `\bdark:[a-z0-9\[\]\/\.\-:]+`), bukan replace warna — warna terang baru dari Task 4 yang menentukan.

- [ ] **Step 4: Hapus menu tampilan & `@fluxAppearance`.** `partials/head.blade.php`: buang directive; `layouts/app/sidebar.blade.php`: buang menu Light/Dark/System beserta handler Alpine-nya. Kontrak login/role tetap.

- [ ] **Step 5: Update test yang menyasar dark** sesuai daftar di Files.

- [ ] **Step 6: Run + build.**
  Run: `php artisan test --compact tests/Feature/ThemeIsLightOnlyTest.php tests/Feature/UiCardComponentTest.php tests/Feature/UiButtonTest.php tests/Feature/DashboardTest.php tests/Feature/AttendancePagesTest.php` dan `vendor/bin/pint --dirty --format agent`
  Expected: PASS. `npm run build`: success.

- [ ] **Step 7: Commit.** `git add -A && git commit -m "refactor(ui-redesign): remove dark theme support (light-only, owner decision 2-a)"`

---

### Task 4: Token bersama + token dialek + font keluarga baru

**Files:**
- Modify: `resources/css/app.css` — `:root` (token bersama + default dialek admin) dan blok `.dialect-employee` (override permukaan/radius/font); `@theme inline` diperluas untuk token baru.
- Modify: `vite.config.js` — font: `bunny('IBM Plex Sans', {weights:[400,500,600]})`, `bunny('IBM Plex Mono', {weights:[400,500]})`, `bunny('Plus Jakarta Sans', {weights:[400,500,600,700]})`; hapus Instrument Sans.
- Modify: `resources/views/layouts/app.blade.php` + layout employee — root kelas `dialect-admin` / `dialect-employee`.
- Test: `tests/Feature/DesignTokensTest.php` (baru)

**Interfaces:**
- Produces (dipakai Task 5–7) — nama var final:
  - bersama: `--sanmal-brand-blue:#0E3B6B`, `--sanmal-brand-yellow:#E7A007`, semantic `success/warning/danger/info` (dipertahankan dari V1),
  - admin default: `--sanmal-surface-page:#FAFBFC`, `--sanmal-border:#DFE6EC`, `--sanmal-dialect-radius:.375rem`, `--sanmal-dialect-radius-lg:.5rem`, body `'IBM Plex Sans'`, numeric `'IBM Plex Mono'`,
  - `.dialect-employee`: `--sanmal-surface-page:#F2F7FB`, `--sanmal-border:#E2EBF2`, `--sanmal-dialect-radius:.875rem`, `--sanmal-dialect-radius-lg:1rem`, body `'Plus Jakarta Sans'`.

- [ ] **Step 1: Tulis test fondasi.** `tests/Feature/DesignTokensTest.php`: admin dashboard → root memuat `.dialect-admin`; employee dashboard → root memuat `.dialect-employee`; keduanya tidak memuat `Instrument Sans` dan tidak memuat `dark:`.
  Run: `php artisan test --compact tests/Feature/DesignTokensTest.php`
  Expected: FAIL.

- [ ] **Step 2: Implementasi token & font & root class.** Nilai persis di Interfaces. Font ditambah mengikuti pola `bunny` yang sudah ada di `vite.config.js`.

- [ ] **Step 3: Run test + build artifact check.**
  Run: `php artisan test --compact tests/Feature/DesignTokensTest.php` → PASS.
  Run: `npm run build` → success; verifikasi `public/build/assets` berisi woff2 IBM Plex Sans, IBM Plex Mono, Plus Jakarta Sans dan `fonts-manifest.json` tidak lagi memuat Instrument Sans.

- [ ] **Step 4: Commit.** `git add -A && git commit -m "feat(ui-redesign): two-dialect token foundation and new font families"`

---

### Task 5: Skin dialek pada komponen `x-ui.*`

**Files:**
- Modify: `resources/views/components/ui/{card,button,badge,field,input,select,checkbox,textarea,page,page-header,section,metadata-item,modal,flash-message,empty-state,filter-panel}.blade.php` — radius/border membaca token `$--` dialek; card tanpa shadow statis (shadow hanya elemen melayang: modal/dropdown/popover); badge default outlined.
- Test: `tests/Feature/UiDialectComponentsTest.php` (baru)

**Interfaces:**
- Consumes: token dari Task 4.
- Produces: API `x-ui.*` tanpa perubahan nama prop (kontrak V1 dipertahankan — skinning via CSS, bukan prop baru).

- [ ] **Step 1: Tulis test.** `UiDialectComponentsTest`: render `x-ui.card` dari render target admin → markup TIDAK memuat `shadow-sm`; render `x-ui.button` default (tanpa prop) → tetap merender via kontrak lama (assert prop `size="sm"` default merender class yang sama seperti sebelumnya, tanpa `shadow-*`); test komponen dengan prop lama (`variant="outline"`, dsb.) tetap lulus.
  Run: `php artisan test --compact tests/Feature/UiDialectComponentsTest.php`
  Expected: FAIL.

- [ ] **Step 2: Skin utama.** Radius elemen membaca `var(--sanmal-dialect-*)`; hapus shadow statis; card pakai `border` token; kontrol pakai `control-border`.

- [ ] **Step 3: Run test komponen UI.**
  Run: `vendor/bin/pint --dirty --format agent && php artisan test --compact tests/Feature/ --filter=Ui`
  Expected: PASS; assertion markup lama yang terpengaruh di-update (ubah, jangan hapus test).

- [ ] **Step 4: Commit.** `git add -A && git commit -m "feat(ui-redesign): dialect-driven skinning for shared x-ui primitives"`

---

### Task 6: Shell Admin — sidebar presisi + item notifikasi desktop

**Files:**
- Modify: `resources/views/layouts/app/sidebar.blade.php` (root `dialect-admin`, skin presisi, item Notifikasi dengan badge unread, hapus sisa menu tampilan dari Task 3)
- Modify: `app/View/Composers/AppSidebarComposer.php` (data `unreadNotificationCount` — agregasi nama relasi yang sudah ada; bukan query baru)
- Test: baru `tests/Feature/AdminSidebarNotificationTest.php`; update `AppSidebarComposerTest`

**Interfaces:**
- Consumes: token & komponen Task 4–5.
- Produces: sidebar Admin presisi dengan item nav "Notifikasi": link `route('notifications')` (cek nama route aktif), label `Lihat notifikasi (<n> belum dibaca)`, badge `aria-hidden`.

- [ ] **Step 1: Tulis test.** Admin login → sidebar memuat link notifikasi + angka unread di `aria-label`; badge `aria-hidden`; employee login → item "Notifikasi" tidak boleh datang dari grup Admin. Run composer test: `php artisan test --compact tests/Feature/AppSidebarComposerTest.php` tetap PASS setelah penambahan data.
  Expected FAIL dulu.

- [ ] **Step 2: Implementasi composer.** Tambah `unreadNotifications(): int` (relasi yang sudah ada) dan pas pada dataset.

- [ ] **Step 3: Rebuild skin sidebar.** Hairline border 1px, heading grup presisi kecil, item aktif minimal (navy), item "Notifikasi" pada panel atas; collapsed state = rail ikon (separator, tanpa heading).

- [ ] **Step 4: Run test + build.**
  Run: `vendor/bin/pint --dirty --format agent && php artisan test --compact tests/Feature/AdminSidebarNotificationTest.php tests/Feature/AppSidebarComposerTest.php && npm run build`
  Expected: PASS / SUCCESS.

- [ ] **Step 5: Commit.** `git add -A && git commit -m "feat(ui-redesign): precision admin shell with desktop sidebar notification entry"`

---

### Task 7: Shell Employee — header + drawer hangat

**Files:**
- Modify: layout employee — temukan via `grep -rl "app.layout\|x-layouts" resources/views/pages/employee` dan lewat `route:list`; mobile header + drawer memakai `dialect-employee`, target sentuh `min-h-11`, CTA utama `min-h-12`.
- Test: baru `tests/Feature/EmployeeShellTest.php`

**Interfaces:**
- Consumes: token & komponen Task 4–5.
- Produces: header/drawer employee hangat; daftar nav tetap: Beranda, Absensi, Riwayat, Permohonan, Lembur (ungrouped).

- [ ] **Step 1: Tulis test.** Employee login: header mobile memuat toggle drawer dengan `aria-label` dan class `min-h-11`; drawer memuat 5 item nav di atas, ungrouped; root layout memuat `dialect-employee`; admin tidak melihat drawer employee.
  Run: `php artisan test --compact tests/Feature/EmployeeShellTest.php`
  Expected: FAIL.

- [ ] **Step 2: Skin header/drawer.** Warm skin: radius besar, kartu drawer putih, item sentuh kenangan; ikon Lucide 24px.

- [ ] **Step 3: Run test.** PASS. `npm run build` success. `vendor/bin/pint --dirty --format agent`.

- [ ] **Step 4: Commit.** `git add -A && git commit -m "feat(ui-redesign): warm employee shell with touch-first header and drawer"`

---

### Task 8: Rewrite aturan kerja (AGENTS.md + handoff) + arsip V1

**Files:**
- Modify: `AGENTS.md` (lokal, gitignored) — §2 diganti mode "program redesain" (perubahan layout/komponen luas diizinkan di dalam scope fase; daftar kontrak terlindungi tetap); §7 di-update ke "satu branch + satu PR: `feature/ui-redesign`", hapus aturan melarang PR UI redesain.
- Create: `docs/ui/redesign/HANDOFF.md` — panduan lanjutan F2–F6 (tautan spec + F0 findings + kontrak QA per fase).
- Move: `git mv docs/ui/{DESIGN-FOUNDATION.md,PAGE-INVENTORY.md,DEVELOPMENT-HANDOFF.md,REUSABLE-BLADE-COMPONENTS.md,COMPONENT-CATALOG.md,EMPLOYEE-*.md,progress} docs/ui/v1-archive/` (arsip); sertakan spesifikasi `ADOPTED-EMPLOYEE-*` bila masih ada di root untuk arsip.

**Interfaces:**
- Produces: `docs/ui/redesign/HANDOFF.md` + `AGENTS.md` baru — sumber resmi eksekusi F2+.

- [ ] **Step 1: Update `AGENTS.md`.** Mode redesain; nyatakan arsip V1; daftar kontrak terlindungi tetap satu blok utuh.

- [ ] **Step 2: Tulis `docs/ui/redesign/HANDOFF.md`.** "Mulai dari sini": spec, F0 findings, sisa fase, aturan bukti QA (log per fase).

- [ ] **Step 3: Arsip via `git mv`** + commit.

- [ ] **Step 4: Commit.** `git add -A && git commit -m "docs(ui-redesign): replace V1 governance with redesign-mode rules; archive V1 docs"`

---

### Task 9: Verifikasi akhir F1 (test penuh + build + template QA owner)

**Files:**
- Create: `docs/ui/redesign/QA-F1-SHELL.md` (checklist QA owner + bukti run otomatis)

- [ ] **Step 1: Jalankan suite penuh.**
  Run: `php artisan test --compact`
  Expected: semua PASS; catat jumlah & skip.
- [ ] **Step 2: Pint terakhir.** `vendor/bin/pint --dirty --format agent`. Expected: clean.
- [ ] **Step 3: Build + audit font runtime.**
  Run: `npm run build && grep -oE 'https?://[^")]*' public/build/assets/*.css | sort -u`
  Expected: tidak memuat URL font CDN (bunny dsb.).
- [ ] **Step 4: Baseline ulang.** `npm run ui:baseline` (server owner aktif). Expected: pass, nothing ≥ 500.
- [ ] **Step 5: Tulis `QA-F1-SHELL.md`.** Checklist owner: viewport 360/768/1280 × role admin/employee, light only, per telaah shell (sidebar notifikasi, drawer employee, fokus keyboard). Cantumkan: exact run test/build + keterbatasan.
- [ ] **Step 6: Commit & push.** `git add -A && git commit -m "docs(ui-redesign): F1 QA evidence template and final verification" && git push`
