# Bagian 1 — Server-Side Theme: Cookie + Class Dark di `<html>`

> Prasyarat: sudah membaca `00-overview.md`.
> Tujuan bagian ini: tema ter-resolve di SERVER sehingga `<html>` yang dikirim browser sudah membawa `class="dark"` (bila dark aktif). Ini menyembuhkan FOUC saat reload dan saat navigasi `wire:navigate` di Livewire v4.
> Estimasi perubahan: 3 file view + 0 file CSS. Tidak ada perubahan logika backend.

---

## Langkah 1.1 — Pahami mekanisme Flux yang dipertahankan

JANGAN mengubah mekanisme penyimpanan tema. Flux UI v2 tetap menyimpan pilihan
tema di `localStorage` dengan key `flux.appearance` (nilai: `'dark'` | `'light'`,
atau tidak ada = `system`). Cookie HANYA cermin (mirror) untuk server.

Validasi key `flux.appearance` dipakai di 2 tempat (jangan diubah nilainya):
- `resources/views/partials/head.blade.php` (pre-script inline)
- `resources/js/app.js`

## Langkah 1.2 — Buat partial Blade `partials/html-attributes`

Buat file baru: `resources/views/partials/html-attributes.blade.php`

Isi PERSIS seperti berikut:

```blade
{{-- Atribut <html> yang mengandung tema. Cookie sanmal-appearance ditulis
     oleh pre-script di partials/head dan oleh helper tema di app.js.
     Nilai di-whitelist agar atribut class tidak bisa diinjeksi. --}}
@php($sanmalAppearanceCookie = strtolower(trim((string) request()->cookie('sanmal-appearance'))))
@php($sanmalHtmlThemeAttributes = $sanmalAppearanceCookie === 'dark' ? 'class="dark" style="color-scheme: dark"' : '')
{!! $sanmalHtmlThemeAttributes !!}
```

Catatan penting untuk agent:
- File ini TIDAK punya tag pembuka/penutup html. Ia hanya menuliskan atribut
  (atau kosong) — dipanggil di dalam tag `<html ...>` di layout.
- Whitelist hanya `dark`. Nilai `light` atau lainnya → tanpa atribut (default
  terang). Jangan menambahkan `class="light"`.
- Bisa saja ada sisa whitespace/newline hasil kompilasi Blade di dalam tag
  pembuka `<html ... >`; itu valid HTML dan tidak masalah. JANGAN berusaha
  meniadakan whitespace dengan trik aneh — cukup pastikan substring
  `class="dark" style="color-scheme: dark"` muncul saat cookie `dark`.

## Langkah 1.3 — Terapkan di layout aplikasi (sidebar)

Buka `resources/views/layouts/app/sidebar.blade.php`.

Kondisi awal (baris 2):

```blade
<html lang="id">
```

Ubah menjadi:

```blade
<html lang="id" @include('partials.html-attributes')>
```

Hanya itu. Jangan mengubah baris lain di file ini di bagian 1.

## Langkah 1.4 — Terapkan di layout auth

Buka `resources/views/layouts/auth/simple.blade.php`.

Kondisi awal (baris 2):

```blade
<html lang="id">
```

Ubah menjadi:

```blade
<html lang="id" @include('partials.html-attributes')>
```

Info konteks: `resources/views/layouts/auth.blade.php` membungkus
`auth.simple`, jadi tidak perlu diubah. Halaman error (`errors/403`,
`errors/404`) memakai `x-layouts::app` yang berujung ke layout sidebar —
ikut otomatis. Tidak ada layout lain di proyek ini yang merender `<html>`
(sudah diverifikasi: hanya 2 file di `resources/views/layouts/`).

## Langkah 1.5 — Pre-script di head menulis cookie

Buka `resources/views/partials/head.blade.php`.

Kondisi awal blok script (baris ±15–24):

```html
<script>
    (function() {
        var d = document.documentElement;
        try { var p = localStorage.getItem('flux.appearance'); } catch(e) { var p = null; }
        if (p === 'dark' || (!p && matchMedia('(prefers-color-scheme:dark)').matches)) {
            d.classList.add('dark');
            d.style.colorScheme = 'dark';
        }
    })();
</script>
```

Ganti seluruh blok script tersebut dengan:

```html
<script>
    (function() {
        var d = document.documentElement;
        var stored = null;
        try { stored = localStorage.getItem('flux.appearance'); } catch (e) { stored = null; }
        var prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
        var isDark = stored === 'dark' || (!stored && prefersDark);
        if (isDark) {
            d.classList.add('dark');
            d.style.colorScheme = 'dark';
        }
        /* Cerminkan tema ke cookie agar server merender <html class="dark">
           pada muat berikutnya dan agar Livewire v4 (replaceHtmlAttributes)
           menyalin — bukan menghapus — class saat navigasi wire:navigate. */
        var resolved = (stored === 'dark' || stored === 'light') ? stored : (isDark ? 'dark' : 'light');
        document.cookie = 'sanmal-appearance=' + resolved + ';path=/;max-age=31536000;samesite=lax';
    })();
</script>
```

Perilaku yang DIJAMIN oleh script ini (jangan diubah):
1. Class `dark` tetap dipasang SEBELUM paint pertama (fallback untuk pengunjung pertama tanpa cookie, mis. OS gelap).
2. Cookie `sanmal-appearance` selalu berisi nilai konkret `dark`/`light` (tidak pernah `system`).
3. Pengguna lama yang temanya hanya di localStorage otomatis dimigrasi ke cookie pada muat pertama.

## Langkah 1.6 — Cek sintaks Blade

Jalankan:

```bash
php artisan view:clear
php artisan route:list --path=login | head -3
php artisan test tests/Feature/AuthLoginTest.php tests/Feature/AuthUiTest.php
```

Kriteria lulus:
- Tidak ada error "syntax error, unexpected" atau `View [partials.html-attributes] not found`.
- Kedua test lulus.

Jika `tests/Feature/AuthUiTest.php` tidak ada di repo lokal, jalankan yang ada saja; minimal `AuthLoginTest`.

## Langkah 1.7 — Cek manual cepat tanpa browser (opsional tapi disarankan)

```bash
php artisan view:cache >/dev/null 2>&1 && rg -n 'class="dark" style="color-scheme: dark"' storage/framework/views | head -3; php artisan view:clear
```

Ini hanya membuktikan atribut ter-render di hasil kompilasi view. Jika tidak
muncul, itu normal (atribut kondisional di dalam @if) — lakukan pengecekan
sesungguhnya lewat test di Bagian 3.

---

## Checklist akhir Bagian 1 (semua harus "ya")

- [ ] File `resources/views/partials/html-attributes.blade.php` dibuat, isinya persis seperti Langkah 1.2.
- [ ] Kedua layout memanggil `@include('partials.html-attributes')` di dalam tag `<html ...>`.
- [ ] Pre-script di `head.blade.php` sudah diganti versi penulis cookie (Langkah 1.5).
- [ ] `php artisan test tests/Feature/AuthLoginTest.php` hijau.
- [ ] Tidak ada file lain yang berubah (cek `git status` — harus hanya berisi 3 file view + partial baru).
- [ ] Tidak ada `TODO` / placeholder di file yang diubah.

Setelah checklist terpenuhi, lanjut ke `02-fix-js-theme-sync.md`.
