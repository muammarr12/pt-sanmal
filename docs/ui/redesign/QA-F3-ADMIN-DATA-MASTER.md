# QA F3 — Admin Data Master (Redesign)

## Header

- Fase: F3 — Admin Data Master (pendekatan A "Haluskan sesuai dialek")
- Branch / commit range: `feature/ui-redesign` · `7ac9d63..af4ccd1` (+ `7c0f326` perbaikan asseri test komponen)
- Tanggal: 2026-11-09
- Penguji: agent (native inline), laporan ke owner

## Checklist viewport × role

| Viewport | Role | Halaman kunci | Status | Bukti (screenshot) |
|----------|------|---------------|--------|--------------------|
| 360 | Admin | clients, pegawai, projects, locations/create | ✅ | `e2e/baseline-shots/admin/admin-clients@360.png`, `admin-pegawai@360.png`, `admin-projects@360.png`, `admin-locations@360.png` |
| 768 | Admin | clients, pegawai, projects | ✅ | `e2e/baseline-shots/admin/*` |
| 1280 | Admin | clients, pegawai, projects | ✅ | `e2e/baseline-shots/admin/*` |
| 360 | Employee | riwayat-absensi, permohonan (regresi visual pasca perubahan komponen bersama) | ✅ | `e2e/baseline-shots/employee/riwayat-absensi@360.png`, `permohonan@360.png` |
| 768 | Employee | idem | ✅ | `e2e/baseline-shots/employee/*` |
| 1280 | Employee | idem | ✅ | `e2e/baseline-shots/employee/*` |

## Temuan F0 yang diperiksa ulang

- **Overflow horizontal 360px** (finding F0, halaman pegawai/clients admin): diperiksa programatik (`document.documentElement.scrollWidth` pada viewport 360) untuk `/admin/pegawai`, `/admin/clients`, `/admin/projects`, `/admin/locations/create` — semua `scrollWidth=360`, **tidak ada overflow**. Pola kartu ≤ `xl` + tabel `overflow-x-auto` ≥ `xl` dipertahankan.

## Aksesibilitas

- [x] Fokus keyboard terlihat (ring) pada kontrol — pola `focus-visible:ring-[var(--sanmal-focus)]` dipertahankan; tidak ada kontrol yang diubah struktur ring-nya.
- [x] Target sentuh ≥ 44px — tombol `x-ui.button` tidak diubah; density hanya pada cell tabel/cell padding (`px-3 py-2`), bukan pada kontrol interaktif.
- [x] Kontras teks — badge admin kini outlined memakai token `--sanmal-*-text` (sudah AA); neutral memakai `--sanmal-text-secondary` + border `--sanmal-border`.
- [x] Tidak ada teks < 12px — tidak mengecilkan ukuran teks apa pun.

## Kontrak terlindungi

- [x] Role/authorization tidak berubah — gate Superadmin "Tambah akun" utuh (test `AdminAuthorizationTest`, `AdminEmployeePageTest` 34/34 PASS).
- [x] Livewire property/action/event/lifecycle tidak berubah — `x-data` filter di halaman pegawai, `x-on` di create/edit tidak disentuh.
- [x] Query/filter/sort/pagination/export tidak berubah — field `q`, `status`, `client_id`, `project_type`, action GET tetap (test filter PASS).
- [x] Attendance timestamp/kamera/GPS tidak berubah — tidak ada file operasional yang disentuh.

## Perubahan komponen bersama (perlu perhatian owner)

1. `x-ui.empty-state`: prop baru `flat` (varian tanpa border/kartu, dipakai di dalam kartu); radius default di-token-kan ke `--sanmal-dialect-radius-lg`. Asseri komponen `UiFeedbackComponentsTest` disesuaikan (`7c0f326`).
2. `x-admin.filter-panel`: pass-through prop `padding` (default tak berubah); `!p-3` di halaman projects diganti `padding="p-3"`.
3. `x-ui.badge`: marker `sanmal-badge-dialect` + CSS `.dialect-admin .sanmal-badge-*` (outlined). Employee tetap pill — diverifikasi visual.
4. `--font-mono`: IBM Plex Mono global (`@theme`); Plus Jakarta Sans pada `.dialect-employee` — `font-mono` di halaman employee kini mengikuti dialek.

## Bukti otomatis

- `php artisan test --compact`: **389 tests** — 387 passed, 2 skipped (baseline pra-fase 388+2; +1 dari `AdminDataMasterDialectTest`). Seluruh suite hijau setelah perbaikan asseri `UiFeedbackComponentsTest` (radius token).
- `npm run build`: sukses (setiap task).
- `npm run ui:baseline`: 2/2 passed (admin, employee; butuh env `ADMIN_EMAIL`/`ADMIN_PASSWORD`/`EMPLOYEE_EMAIL`/`EMPLOYEE_PASSWORD`).
- `vendor/bin/pint --dirty`: bersih.

## Keterbatasan

- Screenshot `employee/dashboard-saya@360.png` memperlihatkan **404**, bukan regresi: rute `dashboard-saya` memang `abort_unless($user->isManager() …)` — akun demo `pegawai1` bukan manager. Pre-existing, akan terlihat wajar untuk akun manager.
- Sisa `!` V1 pada halaman di luar scope F3 (attendance-corrections, audit-logs) tetap ada — dibersihkan saat F4.
- Pembersihan `!` pada empty-state mengandalkan varian `flat`; halaman F4 yang memakai pola serupa akan mengadopsi prop yang sama.
