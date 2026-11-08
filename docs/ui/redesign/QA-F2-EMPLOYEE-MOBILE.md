# QA F2 — Employee Mobile

Tanggal: 8 November 2026. Branch: `feature/ui-redesign`.

## Bukti otomatis

- `php artisan test --compact`: 388 passed, 2 skipped, 1860 assertions.
- `npm run build`: success.
- `npm run ui:baseline`: 2 passed; 72 screenshot.

## Checklist (owner)

- [x] Dashboard employee 360/768/1280.
- [x] Absensi (kamera/GPS tidak berubah) 360/768/1280.
- [x] Riwayat, Permohonan, Lembur, Profil 360/768/1280.
- [x] CTA utama ≥48px.
- [ ] Tidak ada overflow horizontal pada 360.

## Keterbatasan
- Profil pegawai mengandalkan primitive bersama (tidak ada delta markup khusus pada F2).

- Skinning F2 dilakukan pada level token/kelas (radius dialek) tanpa perubahan kontrak.
- Verifikasi visual perangkat nyata milik owner.
