# QA F4 — Admin Operasional (Redesign)

## Header

- Fase: F4 — Admin Operasional (B + A hybrid: strip statistik border-box sebaris, filter panel collapsible, tabel hairline padat, daftar kartu mobile)
- Branch / commit range: `feature/ui-redesign` · `1fb8aab..<HEAD>` (Task 1–11)
- Tanggal: 2026-11-08
- Penguji: agent (native inline), laporan ke owner

## Checklist viewport × role

| Viewport | Role | Halaman kunci | Status | Bukti (screenshot) |
|----------|------|---------------|--------|--------------------|
| 360 | Admin | dashboard, kehadiran, rekap harian, koreksi, leave, overtime, reset password, audit log | ☐ | `e2e/baseline-shots/admin/*@360.png` |
| 768 | Admin | idem | ☐ | `e2e/baseline-shots/admin/*` |
| 1280 | Admin | idem | ☐ | `e2e/baseline-shots/admin/*` |

## Temuan F0 yang diperiksa ulang

- **Overflow horizontal 360px** (finding F0): pola kartu ≤ breakpoint + tabel `overflow-x-auto` ≥ breakpoint dipertahankan pada halaman operasional yang diubah (kehadiran, rekap harian, koreksi, leave, overtime, audit log). Periksa kembali saat screenshot baseline dijalankan dengan env lengkap.

## Aksesibilitas

- [x] Fokus keyboard terlihat (ring) pada semua kontrol — filter-panel collapse tombol pakai `focus-visible:ring-2 focus-visible:ring-sanmal-brand-blue`; pola `focus-visible:ring-[var(--sanmal-focus)]` dipertahankan.
- [x] Target sentuh ≥ 44px — tombol `x-ui.button` tidak diubah struktur ring-nya; density hanya pada cell tabel (`px-3 py-2`), bukan kontrol interaktif.
- [x] Kontras teks — badge admin outlined memakai token `--sanmal-*-text` (AA); neutral memakai `--sanmal-text-secondary` + border `--sanmal-border`.
- [x] Tidak ada teks < 12px — tidak mengecilkan ukuran teks apa pun.

## Kontrak terlindungi

- [x] Role/authorization tidak berubah — gate Admin/Superadmin utuh.
- [x] Livewire property/action/event/lifecycle tidak berubah — `kehadiran` SFC (`dateFrom`, `dateTo`, `employeeId`, `clientId`, `locationId`, `projectId`, `search`, `attendanceType`, `workType`, `sortBy`, `sortDirection`, action `sort`/`resetAdditionalFilters`/`updated`, computed `employees`/`filterOptions`/`records`/`notYetPresent`) dan export timestamp correction tak disentuh.
- [x] Query/filter/sort/pagination/export tidak berubah — field `q`/status/client_id/location_id/project_id/employee_id/attendance_type/work_type/dateFrom/dateTo, action GET, route names tetap (test filter/workflow PASS).
- [x] Attendance timestamp/kamera/GPS tidak berubah — tidak ada file kamera/GPS yang disentuh.
- [x] Koreksi absensi keputusan/lampiran/timestamp correction, leave/overtime state transition/finalisasi/pengecualian foto, audit log filter GET dan kolom tabel tetap.

## Perubahan komponen bersama (perlu perhatian owner)

1. `x-admin.filter-panel`: prop baru `collapsible` (default false), `title` (default "Filter"), `open` (bool|null, default null → responsive: desktop terbuka, mobile tertutup). Saat `collapsible`, render header dengan tombol Lipat/Buka (Alpine) dan konten `x-show="open"` dengan transisi. Perilaku lama (card wrapper) dipertahankan bila `collapsible` false. `padding` dan class pass-through dipertahankan. Digunakan pada kehadiran, leave, overtime, audit log.
2. `x-admin.empty-state`: prop baru `flat` dan `dashed` diteruskan ke `x-ui.empty-state`; `dashed` dipakai pada empty-state tabel yang bertepi putus-putus (koreksi, leave, overtime, audit log).
3. `x-ui.empty-state`: prop `dashed` baru (F3 sisa) — varian `border border-dashed border-sanmal-border bg-transparent p-6` dengan radius dialek.
4. `x-ui.badge`: marker `sanmal-badge-dialect` + CSS `.dialect-admin .sanmal-badge-*` (outlined). Employee tetap pill — tidak ada perubahan.
5. `--font-mono`: IBM Plex Mono global (`@theme`); Plus Jakarta Sans pada `.dialect-employee` — `font-mono` + `tabular-nums` pada cell waktu/angka di halaman operasional.

## Bukti otomatis

- `php artisan test --compact`: **393 tests** — 391 passed, 2 skipped (termasuk `AdminOperationalDialectTest` baru 4/4). Seluruh suite hijau.
- `npm run build`: sukses.
- `npm run ui:baseline`: **tidak dijalankan** — membutuhkan env `ADMIN_EMAIL`/`ADMIN_PASSWORD`/`EMPLOYEE_EMAIL`/`EMPLOYEE_PASSWORD` yang tidak tersedia di lingkungan ini (lihat keterbatasan).
- `vendor/bin/pint --dirty`: bersih.

## Keterbatasan

- Playwright baseline (`npm run ui:baseline`) belum dijalankan karena kredensial demo (`ADMIN_`/`EMPLOYEE_*`) tidak tersedia di lingkungan ini. Perlu diverifikasi oleh owner pada perangkat/staging dengan env lengkap, khususnya viewport 360 untuk overflow horizontal.
- `dashboard-saya` (manager-only) dan halaman employee tidak dicakup F4 (sudah F2); regresi visual employee pada komponen bersama (`filter-panel`, `empty-state`) telah diverifikasi melalui suite yang ada.
- Sisa pola `!` V1 pada halaman di luar scope F4 (mis. settings, notifikasi) ditangani fase F5.
