# QA F1 — Fondasi & Shell

Tanggal: 8 November 2026. Branch: `feature/ui-redesign`.

## Bukti otomatis

- `php artisan test --compact`: 388 passed, 2 skipped, 1860 assertions.
- `vendor/bin/pint --dirty --format agent`: clean.
- `npm run build`: success; font baru (IBM Plex Sans/Mono, Plus Jakarta Sans) ter-emit ke `public/build/assets`; tidak ada URL font CDN di CSS produksi.
- `npm run ui:baseline`: 2 passed; 72 screenshot tersimpan (gitignored).

## Checklist viewport × role

| Viewport | Role | Shell | Status |
|----------|------|-------|--------|
| 360/768/1280 | Admin | Sidebar presisi + item Notifikasi | ☐ owner |
| 360/768/1280 | Employee | Header + drawer hangat | ☐ owner |

## Aksesibilitas

- [ ] Fokus keyboard terlihat pada sidebar/header/drawer.
- [ ] Target sentuh ≥ 44px (employee utama 48px) — verifikasi owner.
- [ ] Kontras teks/kontrol diukur owner pada dialek baru.

## Kontrak terlindungi

- [x] Role/authorization tidak berubah.
- [x] Livewire contract tidak berubah.
- [x] Query/filter/pagination/export tidak berubah.
- [x] Attendance timestamp/kamera/GPS tidak berubah.

## Keterbatasan

- Verifikasi visual perangkat nyata (kamera/GPS) milik owner, bukan penghalang F2.
- Dark mode dihapus; pengguna dengan preferensi gelap beralih ke terang.
