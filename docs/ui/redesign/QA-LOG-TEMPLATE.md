# Template Log QA per Fase (Redesign)

Gunakan satu berkas per fase: `QA-F{n}-{slug}.md`.

## Header

- Fase:
- Branch / commit range:
- Tanggal:
- Penguji:

## Checklist viewport × role

| Viewport | Role | Halaman kunci | Status | Bukti (screenshot) |
|----------|------|---------------|--------|--------------------|
| 360 | Employee | Dashboard, Absensi, Riwayat, Permohonan, Lembur, Profil | ☐ | |
| 768 | Employee | … | ☐ | |
| 1280 | Employee | … | ☐ | |
| 360 | Admin | Dashboard, Kehadiran, Rekap, Data Master | ☐ | |
| 768 | Admin | … | ☐ | |
| 1280 | Admin | … | ☐ | |

## Aksesibilitas

- [ ] Fokus keyboard terlihat (ring) pada semua kontrol.
- [ ] Target sentuh ≥ 44px (employee utama 48px).
- [ ] Kontras teks ≥ 4.5:1, kontrol ≥ 3:1.
- [ ] Tidak ada teks < 12px.

## Kontrak terlindungi

- [ ] Role/authorization tidak berubah.
- [ ] Livewire property/action/event/lifecycle tidak berubah.
- [ ] Query/filter/sort/pagination/export tidak berubah.
- [ ] Attendance timestamp/kamera/GPS tidak berubah.

## Bukti otomatis

- `php artisan test --compact`: …
- `npm run build`: …
- `npm run ui:baseline`: …

## Keterbatasan

- …
