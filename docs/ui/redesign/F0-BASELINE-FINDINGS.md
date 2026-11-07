# F0 — Baseline Audit Findings (UI Redesign)

Tanggal: 8 November 2026. Branch: `feature/ui-redesign` (base `b0e4677`).

## Cakupan

- Screenshot baseline: 72 berkas (`e2e/baseline-shots/{admin,employee}/*`), 3 viewport (360/768/1280) × daftar route in-scope.
- Semua route yang diuji lulus HTTP < 500. Baseline dijalankan dengan akun demo lokal (`admin@sanmal.test`, `pegawai1@sanmal.test`, password `password`).
- Screenshot tidak di-commit (gitignored: `/e2e/baseline-shots/`); simpan lokal sebagai bukti sebelum/sesudah.

## A. Bug / debt nyata yang terlihat

| # | Area | Bukti | Prioritas |
|---|------|-------|-----------|
| 1 | Toggle tema gelap masih aktif di shell Admin & Employee ("Ganti ke tema gelap") | snapshot baseline admin/employee | F1 (Task 3) |
| 2 | Dark mode masih didukung penuh (token `*-dark`, varian `dark:`) | `resources/css/app.css`, 46 view | F1 (Task 3) |
| 3 | Font runtime masih Instrument Sans | `public/build/assets` + `vite.config.js` | F1 (Task 4) |
| 4 | Token permukaan/border/radius belum sesuai dialek target | tabel B | F1 (Task 4) |
| 5 | Verifikasi manual diperlukan untuk overflow horizontal tabel admin (pegawai/clients/kehadiran) pada 360 | screenshot `admin/*-clients@360`, `admin/*-pegawai@360` tersedia | F2/F3 |

Tidak ditemukan kegagalan fungsional (HTTP ≥ 500) pada route in-scope.

## B. Penyimpangan token dari dialek target

| Token saat ini | Target dialek | Catatan |
|----------------|---------------|---------|
| `--color-sanmal-surface-page: #eef2f7` | Admin `#FAFBFC`, Employee `#F2F7FB` | Latar terlalu dingin |
| `--color-sanmal-surface-sidebar: #cad6e2` | Hairline `#DFE6EC` (admin) | Sidebar terlalu solid |
| `--color-sanmal-border: #d3ddea` | Admin `#DFE6EC`, Employee `#E2EBF2` | Garis terlalu kontras |
| Radius komponen (default Tailwind) | Admin 4–6px, Employee 14–16px | Belum dialek-driven |
| Font body: Instrument Sans | Admin IBM Plex Sans, Employee Plus Jakarta Sans | Tidak sesuai dialek |
| Dark tokens (`*-dark`) masih ada | Light-only (owner 2-a) | Hapus di F1 |

## Catatan untuk F2–F6

- Gunakan screenshot baseline sebagai pembanding sebelum/sesudah.
- Daftar route di atas adalah sumber kebenaran untuk cakupan halaman.
- QA perangkat nyata (kamera/GPS) tetap milik owner setelah F2; bukan penghalang mulai F3.
