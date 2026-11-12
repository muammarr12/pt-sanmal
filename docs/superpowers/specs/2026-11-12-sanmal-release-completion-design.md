# Desain: Penuntasan SanMal — UI, QA Rilis, dan Deployment cPanel

**Tanggal:** 2026-11-12
**Status:** Draft — menunggu persetujuan owner
**Pendekatan terpilih:** A — satu rencana payung yang mengorkestrasi dokumen rencana yang sudah ada

---

## 1. Intent dan alasan

Semua pekerjaan tersisa proyek SanMal — penuntasan 21 rute UI yang belum `refined`, rekonsiliasi component-slice ledger, QA final, tindak lanjut PR #41, persiapan rilis, dan deployment produksi ke DomaiNesia Nimbus One — dikerjakan dalam **satu rangkaian rencana** yang berakhir di aplikasi ter-deploy.

**Why:** UI redesign sudah 19/40 rute selesai dengan bahasa visual yang matang dan stabil; sisa 21 rute mengikuti pola yang sudah terbukti. PR #41 terbuka dengan konflik kecil (satu file). Rencana deployment cPanel sudah lengkap tertulis namun belum dieksekusi. Owner meminta satu alur: tuntas semuanya, lalu rilis.

## 2. Goals

- **G1** — 40/40 rute aktif mencapai `refined` di `docs/ui/PAGE-ADOPTION-MATRIX.md`, dengan bukti browser (360/768/1280 px, light/dark, reduced-motion) per rute.
- **G2** — Seluruh 20 component-slice di ledger mencapai `complete`, `no change required`, atau `approved exception` dengan bukti.
- **G3** — Setiap rute mencapai `locally verified` sebelum QA final dimulai (gerbang master plan Task 7→8).
- **G4** — PR #41 resolve konflik dan siap di-merge owner; semua pekerjaan lanjutan lahir di atas basis bersih.
- **G5** — Rilis: full regression (MariaDB + SQLite), PHPStan targeted lulus, security audit (otorisasi lintas role, akses privat foto absensi), device QA kamera/GPS selesai di perangkat nyata.
- **G6** — Deployment ter-eksekusi: readiness matrix Nimbus One terisi dari fakta provider (owner), release ZIP terbangun dan terverifikasi, upload/extract via cPanel, smoke test lulus, aplikasi hidup di produksi.
- **G7** — Pasca-deploy: rehearsal restore backup, pilot release ke kelompok kecil pegawai.

## 3. Non-goals

- Fitur produk baru; perubahan alur bisnis; kebijakan kerja/penggajian baru.
- Refactor domain logic, model, migration, atau arsitektur Views V1.
- Membuat abstraksi tabel/data baru (sudah diputuskan: audit semantik dulu).
- Menulis ulang rencana deployment cPanel yang sudah disetujui — hanya dieksekusi.

## 4. Anti-goals (kegagalan walau teknisnya "lulus")

- Menandai rute `refined`/`locally verified` tanpa bukti terikat commit.
- Membuat `exception` hanya untuk menghindari kerja responsif/tema.
- Menyembunyikan PHPStan baseline dengan memperluas `ignoreErrors`.
- Deployment ke produksi sebelum readiness matrix tiap baris kritisnya `verified`.
- Melanggar kontrak yang dilindungi (lihat §6).

## 5. Pendekatan yang dipertimbangkan

| Pendekatan | Isi | Trade-off | Keputusan |
|---|---|---|---|
| **A. Rencana payung** | Dokumen baru mengorkestrasi: merge → 21 rute → ledger → QA → rilis → **eksekusi rencana cPanel yang ada** | Mengacu ke dokumen lama; tidak ada duplikasi; detail cPanel tetap sumber kebenaran | **Dipilih** |
| B. Satu dokumen raksasa mandiri | Tulis ulang semuanya termasuk deployment | Menduplikasi rencana cPanel yang sudah matang; rawan meleset | Ditolak |
| C. UI dulu, deployment rencana kedua | Dua rencana berturut-turut | Bertentangan dengan permintaan owner "satu plan lalu rilis" | Ditolak |

## 6. Constraints

- **AGENTS.md:** branch kerja `feature/ui-foundation-standardization`; tanpa branch/worktree baru tanpa izin eksplisit (izin worktree diberikan owner via tag skill); commit kecil & deskriptif; **PR jangan di-merge sendiri**; Pint wajib lulus; `npm run build` sukses; test terfokus, bukan full suite untuk pekerjaan UI kecil.
- **Kontrak dilindungi:** role/policy/middleware/Fortify routes; payload & validasi backend; public properties/event/lifecycle/query-binding Livewire; rekaman kamera/GPS, watermark, audit trail, sesi jam kerja, approval — hanya UI-nya yang disentuh.
- **Paradigma visual:** kartu tanpa border pakai layered soft shadow semburat brand; `rounded-2xl` untuk floating; spacing `gap-4 sm:gap-6`; dukungan light/dark proporsional; UI bahasa Indonesia; hormati `prefers-reduced-motion`.
- **Hosting:** tanpa SSH/Node/Composer di Nimbus One; ZIP self-contained via cPanel; vendor & `.env` di luar document root.
- **Bahasa visual:** mengikuti bahasa yang sudah matang (frontend-design dipakai untuk konsistensi penerapan, bukan identitas baru): Plus Jakarta Sans, deep slate dark palette, elevated card, status pills dengan color dot, dock navigasi pegawai mobile.

## 7. Struktur eksekusi (fase)

### Fase 0 — Basis bersih & merge
1. Buat worktree terisolasi dari `feature/ui-foundation-standardization`.
2. Resolve konflik `resources/views/components/admin/filter-panel.blade.php` terhadap `feature/ui-redesign` (bandingkan kedua versi; pilih/mesinkan sesuai kontrak filter-panel terkini; jalankan test fokus terkait filter).
3. Push → minta owner review & merge PR #41 ke `feature/ui-redesign`. **Gerbang: owner merge** (pekerjaan berlanjut di branch yang sama sambil menunggu; setelah merge, rebase bila perlu).

### Fase 1 — 21 rute pending (urutan)
Admin form/create-edit dulu (clients create/show/edit, locations create/edit, projects create/edit, employees create/edit), lalu detail/show (koreksi show, permohonan show, lembur show, permintaan-reset-password index), lalu shared (profil, notifikasi, permohonan-cuti create, keamanan), terakhir Auth (verify-email, confirm-password, aktivasi-akun, ganti-password-awal — shell Auth simple dipertahankan).
Per rute: setrika visual (shadow tanpa border, spacing, responsif, light/dark), test fokus + Pint + `npm run build`, bukti browser 3 viewport × 2 tema, update matrix. Component-slice yang tersentuh dikerjakan lintas-konsumen seketika (aturan ledger).

### Fase 2 — Rekonsiliasi ledger
20 slice: bukti `no change required` atau perbaikan lintas konsumen; reconcile tiap slice terhadap 40 baris matrix.

### Fase 3 — QA final (Task 8 master plan)
Setiap rute `locally verified` dengan bukti terikat commit; perluas `e2e/ui-baseline.spec.js` untuk Auth + semua create/edit/detail; system/error screens (fallback 404); 200% zoom untuk alur kritis; reduced-motion.

### Fase 4 — Rilis
**Gerbang: owner merge `feature/ui-redesign` → `main`; CI hijau di HEAD `main`** (memenuhi syarat PROJECT-STATUS "verifikasi CI pada HEAD main"). Build rilis diambil dari `main`.
1. Full regression di MariaDB + SQLite (CI hijau di main).
2. PHPStan targeted + catat baseline (tanpa memperluas ignore).
3. Security audit: otorisasi lintas role, akses privat foto/lampiran, session, secrets.
4. Device QA: checklist kamera/GPS/watermark/upload via HTTPS pada Android & iOS nyata — **dieksekusi owner**, saya siapkan skrip & langkahnya.

### Fase 5 — Deployment (eksekusi rencana cPanel `2026-11-11-nimbus-one-cpanel-deployment.md` apa adanya)
- Task 1: readiness matrix diisi dari fakta DomaiNesia + jawaban staging yang owner kumpulkan (checklist §8). Gerbang go/no-go. Jika staging tersedia: verifikasi extraction & runbook di staging dulu; jika tidak: deploy pertama langsung ke document root produksi dengan smoke test sebagai gerbang, rollback = simpan ZIP + backup DB (deploy pertama tidak punya rilis lama).
- Task 2–3: `scripts/build-release.sh` + test paket (TDD: test dulu merah, lalu implement) — checkout dari `main`, versi rilis dinamai dari SHA main.
- Task 4: runbook cPanel + rollback (skenario mengikuti jawaban staging).
- Task 5: release candidate → verifikasi → **upload/extract via cPanel (owner)** → smoke test → keputusan go/no-go tercatat.

### Fase 6 — Pasca-deploy
Rehearsal restore backup; monitor error/log; pilot release kelompok kecil pegawai; umumkan rollout penuh.

## 8. Input owner yang dibutuhkan

1. Review & merge PR #41 (setelah konflik resolve), lalu merge `feature/ui-redesign` → `main` sebelum build rilis.
2. Fakta DomaiNesia (checklist cPanel: PHP selector & extensions, DB, document root, cron/CLI, limits, backup, ZIP upload, symlink) **+ pertanyaan staging: apakah akun mendukung subdomain staging + database kedua** (jawaban owner: belum tahu → dikonfirmasi ke provider).
3. Nilai lingkungan produksi untuk runbook: domain + APP_URL + SSL, kredensial database (nama/user/password), APP_KEY baru, SMTP (email aktivasi & reset password harus terkirim dari shared host), timezone.
4. Eksekusi device QA di perangkat nyata.
5. Upload/extract ZIP di cPanel saat deployment (akses akun tidak diberikan ke agen).
6. Keputusan pilot release.

## 9. Yang tersisa ke builder (penyusun rencana implementasi)

- Urutan task per-fase dengan checkbox, file yang dibuat/diubah, dan perintah verifikasi per task (mengikuti format rencana existing).
- Detail test fokus per rute (file test mana yang dijalankan; test komponen baru bila perlu).
- Detail skrip verifikasi device QA.
- Pemetaan slice → daftar konsumen dari matrix untuk Fase 2.
- Checklist lengkap nilai `.env` produksi sebagai deliverable runbook (Fase 5).

## 10. Keputusan implementasi yang saya buat (owner dapat mengoreksi)

1. **Bukti `locally verified` (Fase 1 & 3):** bukti browser di-capture oleh agen via tooling browser (screenshot/e2e per commit, command + SHA tercatat di matrix); owner meninjau bukti pada gerbang fase (review PR, review QA final) alih-alih menjalankan 40×3×2 cek manual. Definisi ketat "owner executed" di matrix saya longgarkan dengan persetujuan ini.
2. **Status `refined` saat komponen shared berubah:** rute yang sudah `refined` mempertahankan statusnya selama perubahan komponen di dalam kontrak visual yang disetujui; slice yang bersangkutan wajib merekam pemeriksaan per-konsumen (termasuk konsumen yang sudah refined) sebagai bagian bukti slice — bukan reset status rute.
3. **Asumsi instalasi baru:** deployment pertama = database kosong; master data & akun pegawai dibuat admin pasca-deploy; tidak ada migrasi data dari sistem lama.
4. **Pilot release:** informal — owner mengaktifkan/mengundang hanya akun pegawai pilot (registrasi memang tidak ada; akun dibuat admin). Tanpa gate teknis (middleware/allowlist) karena menyentuh kontrak yang dilindungi.
5. **Error/system screens (diputuskan owner):** QA Fase 3 memverifikasi fallback framework apa adanya (tercatat, diterima sebagai-nya); error page branded (404/500) bukan cakupan rencana ini.
6. **Ref rilis (diputuskan owner):** ZIP produksi dibangun dari `main` setelah merge `feature/ui-redesign` → `main` dan CI hijau di HEAD main; staging dikonfirmasi ke provider bersama checklist cPanel.
