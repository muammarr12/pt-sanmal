# Release Completion Progress — SanMal UI Redesign

**Plan:** `docs/superpowers/plans/2026-11-12-sanmal-release-completion.md`
**Design:** `docs/superpowers/specs/2026-11-12-sanmal-release-completion-design.md`
**Branch:** `feature/ui-foundation-standardization` (head of PR #41 → `feature/ui-redesign`)
**Ledger:** `.superpowers/sdd/2026-11-12-sanmal-release-completion/progress.md`
**Date:** 2026-11-12

---

## 1. Fase 1 — 21 rute pending (visual refinement)

Selesai. 21 rute disetrika satu per satu (Task 2–13), tiap task punya bukti browser 360/768/1280 Light+Dark, commit tersendiri, dan baris matrix yang diperbarui.

| Rute | Commit | Rute | Commit |
|---|---|---|---|
| clients create | `f8178fe4` | employees create | `d3bd772b` |
| clients edit | `f8178fe4` | employees edit | `d3bd772b` |
| clients show | `00d93c49` | koreksi absensi show | `cff1ef2` |
| locations create | `edf43df1` | permohonan show | `4d9ff9d` |
| locations edit | `edf43df1` | lembur show | `4d9ff9d` |
| projects create/edit | `3fd7e113` | permintaan reset password | `ae808cd` |
| | | notifikasi | `c710fd3` |
| | | cuti create | `4be047a` |
| | | auth quartet | `adbe12a` |

Ringkasan perubahan visual yang berulang: kartu elevated tanpa border (shadow berlapis), pembatas seksi diganti ritme whitespace, grid yang lebih lapang (`gap-4 sm:gap-5`), aksi bertumpuk di layar kecil, dan hierarki heading yang konsisten.

## 2. Fase 2 — Rekonsiliasi component-slice (Task 14–18)

| Slice | Status | Catatan |
|---|---|---|
| Buttons and action links | no change required | Sisa `<button>` adalah trigger teks domain (kamera, kalender, picker alamat) dengan token fokus sendiri |
| Field shell and text controls | complete | 2 konsumen diperbaiki (modal koreksi absensi → `x-ui.input`/`x-ui.textarea`; field password sementara diselaraskan ke token owner) |
| Date-only fields | no change required | Semua konsumen date-only memakai `x-ui.date-picker` |
| Export actions | no change required | 6 konsumen memakai `x-ui.export-button` |
| Cards and record surfaces | complete | 8 kartu tiruan dimigrasikan ke `x-ui.card`; komponen mendapat prop `as` agar `<article>` tetap semantik |
| Metadata and identity display | no change required | 86 permukaan memakai `x-ui.metadata-item`; sisanya pola baris definisi horizontal |
| Badges and status indicators | no change required | Status domain lewat adapter, status generik lewat `x-ui.badge` |
| Empty and feedback states | complete | Semua `@forelse` punya `@empty` dengan `x-ui.empty-state`; assertion usang diperbaiki |
| Dialogs and photo preview | complete | Dialog Flux diberi override CSS agar mengikuti spesifikasi floating SanMal |
| Filters and disclosures | no change required | Kontrak URL/draft-apply tiap owner tetap utuh |
| Tables, record lists, and pagination | complete | Pagination Flux (English + border atas) diganti paginator SanMal bersama |
| Page container and gutters | complete | Semua 34 rute App memakai `x-ui.page`; skala gap dirapikan |
| Page headers and section rhythm | no change required | 60 pemakaian header lewat owner |
| App shell and navigation | no change required | Sidebar/menu/dock tanpa regresi |
| Notification preview/list | complete | Halaman notifikasi disetrika; dropdown konsisten tema |
| Admin location composition | no change required | Komponen picker peta/GPS tidak disentuh |
| Dashboard compositions | complete | Assertion usang diperbaiki ke komposisi pasca-merge |
| Auth compositions | complete | Empat halaman auth disetrika dalam simple shell |
| Attendance calendar and summary | complete | Semantik Week Strip dipertahankan; assertion usang diperbarui |
| Camera, evidence, and GPS presentation | no change required | `resources/js/` tidak berubah sama sekali dalam cabang ini |

## 3. Fase 3 — QA final (Task 19–20)

- `npm run ui:baseline` (spec diperluas): **3 passed** — admin 29 rute, employee 10 rute, auth 2 rute, masing-masing pada 360/768/1280 px dalam Light **dan** Dark (artifak di `e2e/baseline-shots/`).
- Layar error: 404 (terautentikasi & publik) dan 403 diverifikasi; fallback framework diterima sesuai keputusan owner §10.5.
- Zoom 200 % (640 CSS px) pada `/absensi` dan `/admin/permohonan/{id}`: tanpa overflow horizontal.
- `prefers-reduced-motion: reduce` diemulasikan di Chromium: transisi menyusut ke 1e-05s.
- Matriks: keempatpuluh baris rute kini berstatus `locally verified` dengan bukti per rute.

## 4. Fase 4 — Gerbang rilis (Task 21–24)

### 4.1 Task 21 — merge & CI

| Item | Status |
|---|---|
| Branch `feature/ui-foundation-standardization` dipush | ✅ `504b40ae` |
| PR #41 | **OPEN (draft)**, base `feature/ui-redesign`, mergeable ✅ — **merge adalah aksi owner** |
| Merge `feature/ui-redesign` → `main` | ⛔ **Aksi owner** (belum terjadi) |
| CI pada head cabang | run `43213934106` (menunggu/berjalan) |
| Regresi lokal penuh | ✅ `./vendor/bin/pest` → **683 test, 681 passed, 2 skipped, 0 failed** (SQLite in-memory) |
| CI MariaDB | dijalankan GitHub Actions pada PR (run di atas) |

Catatan: `AGENTS.md` melarang agen menutup/menjadikan PR merged sendiri, sehingga dua merge pada tabel di atas tetap menjadi tugas owner. Rilis ke produksi (Task 26–27) hanya boleh berjalan setelah `main` berisi `504b40ae` dan CI hijau pada `main`.

### 4.2 Task 22 — PHPStan baseline

- Perintah: `composer types:check` → `phpstan analyse` (level 7, path `app/`, `bootstrap/app.php`, `config/`, `database/`, `routes/`).
- Hasil lokal: **221 error** pada baseline yang sudah ada sebelum cabang ini (branch ini tidak menyentuh satu pun file PHP aplikasi).
- CI menjalankan perintah yang sama dengan `continue-on-error: true` (langkah "Run repository-wide static analysis (existing baseline debt)") **plus 6 pemeriksaan PHPStan terarah** yang harus hijau.
- Catatan lingkungan lokal: ekstensi turbo PHPStan tidak dapat dimuat pada build PHP 8.5 NTS mesin ini (`Dynamic loading not supported`) dan worker paralel tumbang pada batas memori 128 M; analisis tetap dapat dijalankan dengan `--memory-limit=1G`.
- **Tidak ada `ignoreErrors` yang ditambah atau diperluas.** Utang teknis ini ditangani terpisah sesuai `docs/PROJECT-STATUS.md` §6.
- Distribusi error teratas yang teramati: `app/Exports/LeaveRequestReport.php` (akses properti `object::$…` dari exporter), `app/Actions/ApproveAttendanceCorrection.php`, `app/Http/Controllers/AdminAttendanceCorrectionController.php`, `app/Actions/CreateOvertimeRequest.php`, `app/Data/Attendance/AttendanceFilterData.php`, `app/Actions/CompleteEmployeeActivation.php`, `app/Actions/CompleteEmployeePasswordReset.php`, `app/Filters/AttendanceRecordFilter.php`, `app/Console/Commands/BootstrapSuperadmin.php` — didominasi identifier `method.nonObject`, `property.notFound`, `argument.type`, `missingType.*`.

### 4.3 Task 23 — Audit keamanan rilis

Dokumen: `docs/security/RELEASE-SECURITY-AUDIT.md`.

Ringkasan: tidak ditemukan celah otorisasi yang dapat dieksploitasi; bukti absensi berada di disk privat dan hanya dapat diakses lewat route terotorisasi; `.env` tidak ada di repository dan `APP_DEBUG` default `false`. Tiga butir dicatat sebagai perhatian/tindak lanjut: (S-02) konsolidasi otorisasi ke Policy/Gate, (S-04) konfigurasi `.env` produksi wajib `APP_DEBUG=false` + `SESSION_SECURE_COOKIE=true`, (S-05) jangan pernah menjalankan seeder dev di produksi.

### 4.4 Task 24 — Checklist device QA

Dokumen: `docs/deployment/DEVICE-QA-CHECKLIST.md` — checklist kamera/GPS/watermark/upload/koreksi untuk Android Chrome dan iOS Safari, untuk dieksekusi owner pada perangkat nyata setelah deploy (atau lewat tunnel HTTPS lokal).

## 5. Gerbang yang tersisa sebelum produksi

1. Owner merge PR #41 → `feature/ui-redesign`, lalu `feature/ui-redesign` → `main`.
2. CI hijau pada `main` (Pint, PHPStan terarah, MariaDB, SQLite).
3. Owner konfirmasi fakta DomaiNesia Nimbus One (domain, akun cPanel, versi PHP, staging) — Task 25.
4. Owner menjalankan checklist device QA — Task 28.

Rencana deployment yang menjadi sumber kebenaran: `docs/superpowers/plans/2026-11-11-nimbus-one-cpanel-deployment.md`.
