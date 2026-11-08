# F3 — Admin Data Master: Desain Fase (pendekatan A "Haluskan sesuai dialek")

Tanggal: 2026-11-08 · Status: disetujui owner (pendekatan A) · Induk spec: `docs/superpowers/specs/2026-11-08-ui-redesign-design.md` (§6 dialek Admin, §8 scope halaman, §9 phasing)

## Intent

Fase F3 menyempurnakan halaman data master Admin (pegawai, clients, locations, projects) ke dialek "Instrumen Presisi" penuh tanpa mengganti struktur informasi halaman. Fondasi token sudah benar (F1); F3 menyelesaikan detail dialek yang belum konsisten: density, tipografi data, badge, dan sisa utilitas V1.

## Pendekatan (sudah dipilih)

- **A — Haluskan sesuai dialek (dipilih):** pertahankan layouts/IA tiap halaman; pekerjaan lewat komponen bersama + pembersihan per halaman. Sedikit churn, kontrak test terjaga.
- B — Restrukturisasi list menjadi tabel hairline full (ditolak owner): radikal, mengubah pola visual stabil, verifikasi ulang besar. Bisa jadi iterasi visual terpisah setelah A.

## Ruang kerja

13 file view: `pages/admin/employees/{index,create,edit}`, `pages/admin/clients/{index,create,edit,show}`, `pages/admin/locations/{create,edit}`, `pages/admin/projects/{index,create,edit,_form}` + komponen bersama `x-ui.badge`.

## Desain (aturan konkret diterapkan per halaman)

1. **Badge outlined dialek admin.** `x-ui.badge` menjadi dialect-aware: pada `.dialect-admin` badge berupa kotak outlined berwarna semantik (`border 1px` warna semantik, teks `*-text` AA, latar transparan/putih, radius dialek 2–3px); pada `.dialect-employee` tetap pill soft-fill seperti sekarang. Implementasi ditambahkan di `app.css` dengan opsi `data-dialect` atau selektor turunan `.dialect-admin`.
2. **Density tabel presisi.** Cell tabel memakai `px-3 py-2`; section spacing `gap-4`; tabel hairline `divide-y divide-sanmal-border`.
3. **Tipografi data.** Nomor pegawai, kode client/location/project, jumlah record, jam/tanggal memakai `font-numeric` (IBM Plex Mono via `--sanmal-font-numeric`) + `tabular-nums`; tanggal diapit `<time datetime>` untuk nilai semantik. Label dan kalimat tetap IBM Plex Sans.
4. **Pembersihan sisa V1.** Hapus `!important` overrides kosmetik (`!border-dashed !p-8`, `!rounded-none`, dsb) di data master; ganti radius statik (`rounded-lg` dalam card) dengan token dialek; rapikan class kosong/whitespace ganda.
5. **Overflow 360 (finding F0).** Tabel admin pegawai: pastikan pola kartu ≤ breakpoint + tabel `overflow-x-auto` ≥ breakpoint tetap berfungs; tidak ada overflow horizontal pada 360px.

## Constraints

- Kontrak terlindungi spec §4 tidak berubah: authorization/role, validasi/field, query/filter/sort/pagination/export, audit trail, route names.
- Light-only; tidak ada `dark:` baru.
- Target sentuh tetap memenuhi aksesibilitas (secondary admin ≥ 44px).
- Bahasa UI tetap Indonesia; teks terkecil ≥ 12px.
- Setiap halaman selesai sebagai paket (no half-skinned page).

## Non-goals

- Tidak mengubah IA/struktur kartu-tabel halaman (pendekatan B ditunda).
- Tidak menyentuh halaman di luar data master (monitoring, operasional, notifikasi — fase F4/F5).
- Tidak mengubah controller/model/migration/test bisnis.

## Yang tersisa untuk builder (call builder)

- Detail selektor CSS badge dialect-aware di `app.css` (meminimalkan risiko terhadap halaman F2 yang telah selesai — wajib diverifikasi visual pada halaman employee tetap pill).
- Angka pasti ukuran badge (radius 2–3px, padding `px-2 py-0.5`).
- Pembagian commit per halaman vs per komponen (disarankan: commit komponen badge terpisah, lalu commit per grup halaman).
