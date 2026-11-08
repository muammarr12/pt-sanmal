# Audit Konsistensi Warna Teks dan Surface

- Branch: `feature/ui-redesign`
- Tanggal: 2026-11-08
- Cakupan: token runtime, komponen bersama, kalender absensi, halaman admin/pegawai yang menampilkan metadata dan timestamp, serta pola warna netral pada Blade views.

## Temuan

1. **Riwayat absensi pegawai masih memakai palet Tailwind generik.** Teks `text-zinc-*`, latar `bg-zinc-*`/ `bg-white`, border netral, dan link biru generik membuat halaman berbeda dari halaman pegawai lain yang memakai token SanMal.
2. **Tanggal di kalender bulanan di luar bulan aktif diredupkan dengan `opacity-60`.** Ini menurunkan kontras teks tanggal yang sudah memakai token muted.
3. **Native date/time inputs tidak memiliki aturan foreground eksplisit yang konsisten.** Sebagian halaman memberi class warna, sebagian bergantung pada default browser/Flux.
4. **Label Flux memakai `text-zinc-700` langsung.** Ini memutus pemakaian token semantic yang sama dengan teks sekunder SanMal.
5. **Sebagian view lama masih menggunakan utility netral Tailwind.** Memigrasikan semua file sekaligus berisiko menyentuh markup yang tidak perlu; karena itu disediakan compatibility layer terbatas di dalam root `.dialect-admin` dan `.dialect-employee`.

## Perbaikan

- `resources/css/app.css`
  - Label Flux memakai `--sanmal-text-secondary`.
  - Input `date`, `datetime-local`, `time`, dan `month` memakai `--sanmal-text-primary`, `color-scheme: light`, dan accent navy. Segmen tanggal WebKit mengikuti foreground yang sama.
  - Utility netral lama `text-zinc-900/700/600/500/400`, `bg-zinc-50/100`, `bg-white`, border/divider netral, hover surface netral, dan link biru lama dipetakan ke token SanMal di kedua dialek aplikasi. Warna status amber/emerald/red/sky/purple tidak diubah.
- `resources/views/pages/employee/attendance-history/index.blade.php`
  - Teks, metadata, timestamp, border, modal, dan inset surface dipindahkan ke token semantic SanMal.
  - Waktu event memakai elemen `<time datetime>`.
- `resources/views/components/attendance/calendar.blade.php`
  - Opacity tambahan pada tanggal di luar bulan aktif dihapus agar warna muted tidak makin kehilangan kontras.
- `tests/Feature/DesignTokensTest.php`
  - Menambahkan guard untuk date/time controls, token teks, compatibility layer, riwayat absensi, dan kalender.

## Kontrak warna yang dipertahankan

| Peran | Token |
|---|---|
| Teks utama | `--sanmal-text-primary` |
| Teks sekunder | `--sanmal-text-secondary` |
| Metadata/helper | `--sanmal-text-muted` |
| Surface halaman | `--sanmal-surface-page` |
| Surface card | `--color-sanmal-surface-card` |
| Surface inset/sekunder | `--color-sanmal-surface-secondary` / `--color-sanmal-surface-inset` |
| Border | `--color-sanmal-border` |
| Aksi/link/selected | `--color-sanmal-brand-blue` |
| Status | Token semantic `*-text` untuk teks; raw semantic color untuk fill/dot/rail |

Teks muted tetap harus memenuhi kontras terhadap surface yang digunakan. Jangan menurunkan opacity teks metadata untuk menciptakan hierarchy; gunakan token muted. Untuk teks pada surface berwarna (misalnya tombol aktif atau banner navy), gunakan foreground khusus surface tersebut.

## Batasan browser date picker

Aturan CSS mengatur warna input dan segmen tanggal yang diekspos browser. Popup kalender native sepenuhnya dikendalikan browser/OS dan tidak dapat dijamin konsisten lintas browser hanya melalui CSS. Kalender absensi custom dikontrol aplikasi dan memakai token secara langsung.

## Verifikasi yang masih diperlukan

- Jalankan `php artisan test --compact` dan `npm run build` pada checkout branch ini.
- Visual QA desktop/mobile untuk admin dan pegawai, terutama kalender bulanan, date/datetime-local inputs, timestamp pada tabel/detail, serta modal riwayat.
- Periksa popup native date picker di Chrome/Edge dan Safari secara langsung; hasil popup dapat berbeda karena kontrol platform.

