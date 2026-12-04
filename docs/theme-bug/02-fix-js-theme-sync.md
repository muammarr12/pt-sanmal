# Bagian 2 — Sinkronisasi Tema di JavaScript (app.js + toggle terpusat)

> Prasyarat: Bagian 1 selesai dan checklist-nya terpenuhi.
> Tujuan bagian ini: memperbaiki RM-3 (listener mati) dan menyatukan 3 mekanisme toggle tema yang saat ini berbeda-beda, semuanya menulis cookie.
> File yang diubah: `resources/js/app.js`, `resources/views/layouts/app/sidebar.blade.php`, `resources/views/layouts/auth/simple.blade.php`, `resources/views/partials/head.blade.php` (komentar saja).

---

## Latar: mengapa kode lama harus diganti (bukan ditambal)

Fakta dari source `livewire/flux v2.22.0` (`dist/flux.min.js`):

1. Sebelum Alpine berjalan, `@fluxAppearance` membuat `window.Flux = { applyAppearance, ... }`.
2. Saat `alpine:init`, flux.js MENIMPA `window.Flux` dengan objek reactive Alpine
   (`window.Flux = e`) yang punya properti `appearance` dan getter/setter `dark`,
   tetapi **tidak punya method `applyAppearance`**.
3. Konsekuensi: setelah halaman hidup, panggilan `window.Flux.applyAppearance(...)`
   adalah no-op. Kode `reapplyTheme` di `app.js` saat ini memanggil method itu di
   balik guard `typeof window.Flux.applyAppearance === 'function'` → guard selalu
   gagal → listener `livewire:navigated` milik app.js tidak pernah melakukan apa-apa.
4. Cara yang benar untuk mengubah tema SETELAH hydration:
   `window.Flux.appearance = 'dark' | 'light' | 'system'` (properti reactive) —
   flux.js sendiri yang menerapkan + menyimpan ke localStorage lewat efek Alpine.
5. Untuk mengubah tema SEBELUM hydration (saat `window.Flux` masih objek lama):
   `window.Flux.applyAppearance(appearance)` masih valid.

## Langkah 2.1 — Ganti blok toggle + reapplyTheme di `resources/js/app.js`

Kondisi awal (baris 12–55) berisi 3 potongan:
(a) listener click `[data-theme-toggle]`,
(b) fungsi `reapplyTheme`,
(c) `window.addEventListener('livewire:navigated', reapplyTheme)`.

**Hapus seluruh ketiga potongan tersebut** dan ganti dengan kode berikut:

```js
/* === SanMal theme helper — satu pintu untuk semua toggle tema. ===
   - localStorage 'flux.appearance' tetap sumber kebenaran (kompatibel Flux v2).
   - Cookie 'sanmal-appearance' dicerminkan agar server merender
    <html class="dark"> saat reload & navigasi wire:navigate (anti-FOUC).
   - Setelah hydration window.Flux adalah objek reactive Alpine TANPA
     applyAppearance (lihat flux.min.js), jadi gunakan properti 'appearance'. */
window.sanmalTheme = {
    writeCookie(appearance) {
        try {
            document.cookie = 'sanmal-appearance=' + appearance + ';path=/;max-age=31536000;samesite=lax';
        } catch (e) {
            /* Cookie opsional; kegagalan tidak boleh memblokir pergantian tema. */
        }
    },
    set(appearance) {
        const flux = window.Flux;

        if (flux && 'appearance' in flux) {
            /* Setelah hydration: properti reactive. Efek Alpine Flux yang
               menerapkan class, menyimpan localStorage, dan mengikuti OS. */
            flux.appearance = appearance;
        } else if (flux && typeof flux.applyAppearance === 'function') {
            /* Sebelum hydration: objek dari @fluxAppearance di head. */
            flux.applyAppearance(appearance);
        } else {
            document.documentElement.classList.toggle('dark', appearance === 'dark');
            try {
                window.localStorage.setItem('flux.appearance', appearance);
            } catch (e) {
                /* Penyimpanan bisa ditolak browser; tema tetap berpindah. */
            }
        }

        this.writeCookie(appearance === 'system' ? 'light' : appearance);
    },
    toggle() {
        const dark = document.documentElement.classList.contains('dark')
            || (window.Flux && window.Flux.dark === true);
        this.set(dark ? 'light' : 'dark');
    },
};

document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element)) {
        return;
    }

    if (event.target.closest('[data-theme-toggle]')) {
        event.preventDefault();
        window.sanmalTheme.toggle();
    }
});

/* Setelah navigasi wire:navigate, class <html> datang dari server (cookie).
   Flux internal juga re-apply tema pada 'livewire:navigated' — tidak perlu
   listener duplikat di sini. */
```

Catatan untuk agent:
- JANGAN menghapus atau mengubah blok `document.addEventListener('alpine:init', ...)` yang mendaftarkan komponen (`attendanceCamera`, `datePicker`, dll.) di bawahnya.
- JANGAN mengubah `import` apa pun di baris atas file.
- Komentar berbahasa Indonesia dipertahankan agar konsisten dengan gaya repo.

## Langkah 2.2 — Toggle sidebar & header mobile memakai helper terpusat

Buka `resources/views/layouts/app/sidebar.blade.php`.

**Tombol 1 (sidebar desktop)** — kondisi awal (baris ±26):

```blade
x-on:click="$flux.appearance = $flux.dark ? 'light' : 'dark'"
```

Ubah menjadi:

```blade
x-on:click="window.sanmalTheme ? window.sanmalTheme.toggle() : ($flux.appearance = $flux.dark ? 'light' : 'dark')"
```

**Tombol 2 (header mobile)** — kondisi awal (baris ±146): string yang sama persis
dengan tombol 1 (`$flux.appearance = $flux.dark ? 'light' : 'dark'`) pada tombol
`data-test="mobile-theme-toggle"`. Ubah dengan cara yang sama.

Alasan fallback `$flux.appearance = ...` dipertahankan: jika app.js gagal
dimuat, toggle tetap bekerja (hanya cookie yang tidak tercetak).

## Langkah 2.3 — Toggle halaman auth memakai helper yang sama

Buka `resources/views/layouts/auth/simple.blade.php`.

Tombol `data-theme-toggle` + `data-test="auth-theme-toggle"` (baris ±124–137)
tidak perlu diubah markup-nya — listener click `[data-theme-toggle]` di app.js
(Langkah 2.1) sudah menangani. **Pastikan hanya** atribut berikut tetap ada:

```blade
data-theme-toggle
data-test="auth-theme-toggle"
```

Tidak ada perubahan lain pada tombol ini. (`x-bind:aria-label="$flux.dark ..."`
boleh tetap.)

## Langkah 2.4 — Perbarui komentar di `head.blade.php`

Di `resources/views/partials/head.blade.php`, blok komentar Blade sebelum
`<script>` (baris ±12–14) saat ini:

```
{{-- Prevent dark-mode FOUC: apply appearance class + critical dark tokens before any paint.
     In Vite dev mode CSS is injected via JS (non-blocking), so without these inline
     rules the browser paints light-coloured surfaces for a single frame on first visit. --}}
```

Ganti dengan:

```
{{-- Prevent dark-mode FOUC: apply appearance class + critical dark tokens before any paint.
     Primary mechanism: server renders <html class="dark"> from the sanmal-appearance
     cookie (see partials/html-attributes). This inline script is the fallback for the
     very first visit (no cookie yet) and mirrors the resolved theme into the cookie.
     In Vite dev mode CSS is injected via JS (non-blocking), hence the critical tokens. --}}
```

## Langkah 2.5 — Verifikasi cepat perilaku JS

Jalankan:

```bash
npx vitest run tests/js 2>/dev/null || npm test -- --run tests/js 2>/dev/null || echo "cek package.json untuk perintah test js"
php artisan test tests/Feature/AuthUiTest.php tests/Feature/ThemeIsLightOnlyTest.php
```

Kriteria:
- Semua test JS lama lulus (tidak ada yang mengimpor `reapplyTheme` — diverifikasi `rg -n "reapplyTheme" resources/ tests/` harus kosong).
- Test feature tema tetap hijau.

Jalankan juga:

```bash
rg -n "reapplyTheme" resources/ tests/ e2e/
rg -n "window.sanmalTheme" resources/js/app.js
rg -n "sanmalTheme.toggle" resources/views/
```

Ekspektasi:
- Baris 1: TIDAK ADA hasil (kode mati sudah terhapus).
- Baris 2: ada definisi `window.sanmalTheme = {` di app.js.
- Baris 3: ada 2 pemanggilan `sanmalTheme.toggle()` di `sidebar.blade.php`.

---

## Checklist akhir Bagian 2 (semua harus "ya")

- [ ] `reapplyTheme` dan listener lamanya terhapus; `rg reapplyTheme` kosong.
- [ ] `window.sanmalTheme` didefinisikan dengan `set`, `toggle`, `writeCookie`.
- [ ] Listener `[data-theme-toggle]` memanggil `window.sanmalTheme.toggle()`.
- [ ] 2 toggle di sidebar (desktop + mobile) memanggil helper dengan fallback `$flux.appearance`.
- [ ] Tombol auth masih memiliki `data-theme-toggle` dan `data-test="auth-theme-toggle"`.
- [ ] Komentar head.blade.php sudah diperbarui.
- [ ] Test JS dan test feature terkait lulus.
- [ ] `git status` hanya menunjukkan 4 file yang diizinkan pada bagian ini.
- [ ] Tidak ada `TODO` / placeholder.

Setelah checklist terpenuhi, lanjut ke `03-tests-verifikasi.md`.
