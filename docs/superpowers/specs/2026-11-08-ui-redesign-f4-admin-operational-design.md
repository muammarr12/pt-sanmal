# F4 — Admin Operasional: Desain Fase (B + A hybrid)

Tanggal: 2026-11-08 · Status: menunggu persetujuan owner · Induk spec: `docs/superpowers/specs/2026-11-08-ui-redesign-design.md` (§6 dialek Admin, §8 scope, §9 F4) · Fase sebelumnya: F3 (commit `e869d68`).

## Intent

Menyempurnakan halaman operasional Admin (dashboard admin, monitoring kehadiran, rekap harian, koreksi absensi, antrean permohonan/lembur, permintaan reset password, audit log) ke dialek "Instrumen Presisi" **termasuk layout baru** (B + A hybrid) tanpa mengubah kontrak domain. Fondasi token dan komponen bersama sudah benar (F1/F3); F4 menyusun ulang hierarki visual: statistik di atas, filter collapsible di bawahnya, tabel hairline padat untuk detail. Kontrak domain (filter/sort/pagination/export/timestamp/koreksi) tetap tidak berubah.

## Pendekatan (sudah dipilih owner)

- **B + A hybrid (dipilih):** strip statistik border-box sebaris di bagian atas (hanya dashboard, kehadiran, rekap harian); tabel hairline padat (`px-3 py-2`) di bawah untuk detail; filter panel **collapsible** (default terbuka di desktop, tertutup di mobile) ditempatkan **di bawah statistik**. Pendekatan ini memberi konteks cepat (statistik) tanpa mengorbankan filtering.
- **A murni (fallback):** hanya pembersihan dialek tanpa restrukturisasi layout; bisa dipakai bila implementasi B + A terlalu besar.
- **C (ditolak untuk fase ini):** restrukturisasi penuh semua halaman operasional; risiko tinggi.

## Layout yang disepakati (dari mockup visual companion)

1. **Urutan vertikal (halaman list dengan statistik):** Page header → strip statistik border-box sebaris (hanya dashboard, kehadiran, rekap harian) → filter panel collapsible → tabel hairline padat → pagination. Halaman lain (koreksi, leave, overtime, reset password, audit log) tidak memakai strip statistik; cukup menampilkan jumlah item dari pagination bila perlu.
2. **Filter panel:** collapsible dengan default terbuka desktop / tertutup mobile; semua filter diseragamkan menjadi live filter (auto-submit saat berubah), dengan tombol Reset; status filter tetap pill cepat di dalam panel; filter lanjutan di grid 2–3 kolom. Perilaku submit disesuaikan per halaman (kehadiran tetap wire:model; halaman GET memakai auto-submit Alpine tanpa mengubah controller).
3. **Tabel:** header sticky, cell `px-3 py-2`, `font-mono` + `tabular-nums` untuk waktu/angka, badge outlined admin.
4. **Mobile (≤768px):** filter tertutup default, daftar kartu operasional (bukan tabel lebar) untuk mengurangi horizontal scroll.
5. **Halaman detail (show):** hanya skin dialek + perbaikan penggunaan komponen, tanpa restrukturisasi layout B + A.
6. **Stats presentation:** strip angka dalam border-box sebaris (bukan kartu berkontak), sesuai spec induk §6.

## Komponen

- `x-admin.filter-panel` mendapat perilaku collapse bawaan (Alpine, responsive default) + slot/konten filter; live filter memakai auto-submit. Rekomendasi: komponen-level agar tidak duplikasi.
- `x-ui.badge`, `x-ui.empty-state`, `x-ui.card`, `x-ui.page` dipakai ulang; tidak ada komponen baru selain penambahan prop collapse pada filter-panel.

## Ruang kerja

9 file view (cabang admin pada `pages/dashboard.blade.php` disentuh hanya bagian admin; cabang employee dibiarkan):
- `pages/dashboard.blade.php` (cabang `$isManager`)
- `pages/admin/⚡kehadiran.blade.php`
- `pages/admin/daily-attendance.blade.php`
- `pages/admin/attendance-corrections/index.blade.php`, `show.blade.php`
- `pages/admin/leave-requests/index.blade.php`, `show.blade.php`
- `pages/admin/overtime-requests/index.blade.php`, `show.blade.php`
- `pages/admin/password-reset-requests/index.blade.php`
- `pages/admin/audit-logs/index.blade.php`

Komponen: `x-admin.filter-panel` (collapse), `x-admin.attendance.daily-employee-card` (mobile card), dan komponen bersama lainnya dipakai ulang.

## Desain (aturan konkret diterapkan per halaman)

1. **Badge outlined dialek admin** (sudah ada dari F3). Semua status memakai `x-ui.badge`; pada `.dialect-admin` otomatis outlined semantic.
2. **Density tabel presisi.** Cell tabel memakai `px-3 py-2`; section spacing `gap-4`; tabel hairline `divide-y divide-sanmal-border`; tabel lebar memakai `overflow-x-auto` dengan `min-w` yang sesuai.
3. **Tipografi data.** Nomor pegawai, kode client/location/project, jumlah record, jam/tanggal memakai `font-mono` (IBM Plex Mono) + `tabular-nums`; tanggal/waktu diapit `<time datetime>` untuk nilai semantik. Label dan kalimat tetap IBM Plex Sans.
4. **Pembersihan sisa V1.** Hapus utilitas override kosmetik (`!max-w-*`, `!gap-*`, `!rounded-none`, `!border-0`, `!bg-transparent`, `!p-8`); ganti radius statik (`rounded-lg` dalam card) dengan token dialek (`rounded-[var(--sanmal-dialect-radius)]` atau `rounded-[var(--sanmal-dialect-radius-lg)]`); rapikan class kosong/whitespace ganda. Empty-state bertepi putus-putus memakai prop `dashed`.
5. **Mobile card list.** Halaman list memakai daftar kartu operasional pada ≤768px untuk mengurangi horizontal scroll; tabel tetap untuk desktop.
6. **Overflow 360 (finding F0).** Tabel admin operasional: pastikan pola kartu ≤ breakpoint + tabel `overflow-x-auto` ≥ breakpoint tetap berfungsi; tidak ada overflow horizontal pada 360px.
7. **Touch target & aksesibilitas.** Kontrol sekunder admin tetap ≥ 44px; teks terkecil ≥ 12px; teks ≥ 4.5:1, kontrol ≥ 3:1; fokus-visible dipertahankan.

## Constraints

- Kontrak terlindungi spec induk §4 tidak berubah: authorization/role, validasi/field, Livewire property/action/event/lifecycle/binding/parameter, query/filter/sort/pagination/export, attendance session & timestamp asli vs efektif, kamera/GPS/watermark/upload, Clock In/Out, overtime dua-dimensi status, audit trail.
- Khusus `kehadiran` (Livewire SFC): properti publik (`dateFrom`, `dateTo`, `employeeId`, `clientId`, `locationId`, `projectId`, `search`, `attendanceType`, `workType`, `sortBy`, `sortDirection`), action (`sort`, `resetAdditionalFilters`, `updated`), computed (`employees`, `filterOptions`, `records`, `notYetPresent`), dan export timestamp correction tidak boleh berubah. Hanya markup/class yang disentuh.
- Khusus koreksi absensi: aksi keputusan, lampiran, dan timestamp correction tidak berubah.
- Khusus approvals leave/overtime: state transition, lampiran, finalisasi, pengecualian foto tidak berubah.
- Khusus audit log: filter GET dan kolom tabel tidak berubah (meski UI filter jadi collapsible/live).
- Light-only; tidak ada `dark:` baru (guard `ThemeIsLightOnlyTest` tetap hijau).
- Bahasa UI tetap Indonesia; teks terkecil ≥ 12px.
- Setiap halaman selesai sebagai paket (no half-skinned page).
- Dashboard employee branch tidak disentuh di fase ini (sudah F2); hanya cabang admin pada file yang sama.
- Statistik hanya ditambahkan pada dashboard, kehadiran, rekap harian (data yang sudah tersedia); halaman lain tidak menambah query/agregasi baru.

## Non-goals

- Tidak menyentuh halaman di luar operasional admin (notifikasi, profil, keamanan, auth — fase F5).
- Tidak mengubah controller/model/migration/test bisnis; assertion yang mengunci markup lama diperbarui hanya dalam fase yang sama jika diperlukan.
- Tidak menambah fitur produk baru.
- Tidak mengubah kontrak query/filter/sort/pagination/export/timestamp/koreksi/approval/audit.

## Yang tersisa untuk builder (call builder)

- Detail pemetaan class V1 ke token dialek per halaman (mis. `rounded-lg` → token mana) — diserahkan builder, dengan review visual.
- Angka pasti `min-w` tabel operasional agar tidak overflow 360 namun tetap terbaca.
- Pembagian commit per halaman vs per komponen (disarankan: satu commit per grup halaman, plus test guard).
- Test guard baru `AdminOperationalDialectTest` yang memeriksa marker `sanmal-badge-dialect` pada halaman operasional utama.
- Detail implementasi live filter pada halaman GET (auto-submit Alpine) tanpa mengubah controller.

## QA yang diharapkan di akhir fase

- Suite penuh `php artisan test --compact` hijau.
- `npm run build` sukses.
- `npm run ui:baseline` tanpa overflow horizontal pada 360 untuk halaman operasional yang diubah.
- QA doc `docs/ui/redesign/QA-F4-ADMIN-OPERATIONAL.md` dari template.