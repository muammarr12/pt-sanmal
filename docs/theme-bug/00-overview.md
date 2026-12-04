# Rencana Perbaikan Bug FOUC Dark Mode — PT SanMal (Overview)

> **Untuk:** AI agent lokal (model hemat).
> **Repositori:** pt-sanmal (Laravel + Livewire v4 + Flux UI v2 + Tailwind CSS v4).
> **Bahasa instruksi:** Indonesia. Ikuti urutan file: `00-overview.md` (baca saja) → `01-server-side-theme.md` → `02-fix-js-theme-sync.md` → `03-tests-verifikasi.md`.
> **Aturan penting:** kerjakan TEPAT SATU file rencana dalam satu waktu, selesaikan semua langkah + verifikasi di dalamnya sebelum lanjut ke file berikutnya.

---

## 1. Gejala Bug

Saat mode gelap (dark mode) aktif, sebagian komponen sesaat tampil putih/terang (FOUC — Flash of Unstyled Content), terutama:

- ketika **reload** halaman di dark mode;
- ketika **berpindah halaman** melalui link `wire:navigate`.

## 2. Akar Masalah (hasil audit codebase, JANGAN diubah kesimpulannya)

### RM-1 — Server tidak pernah merender class tema pada `<html>`

Kedua layout merender tag html tanpa class:

- `resources/views/layouts/app/sidebar.blade.php` baris 2: `<html lang="id">`
- `resources/views/layouts/auth/simple.blade.php` baris 2: `<html lang="id">`

Class `dark` hanya dipasang lewat JavaScript di `resources/views/partials/head.blade.php`
(script inline yang membaca `localStorage['flux.appearance']` atau `prefers-color-scheme`).
Akibatnya: warna halaman selama frame pertama bergantung 100% pada eksekusi JS,
dan atribut `<html>` tidak merepresentasikan tema.

### RM-2 — Livewire v4 menghapus `class`/`style` dari `<html>` saat navigasi `wire:navigate`

Terbukti di source `livewire/livewire v4.4.10` (`dist/livewire.esm.js`, fungsi
`replaceHtmlAttributes`): setelah swap halaman, Livewire menyalin SEMUA atribut
dari `<html>` hasil render server, lalu **menghapus atribut milik `<html>` lama
yang tidak ada di `<html>` baru** — termasuk `class="dark"` dan
`style="color-scheme: dark"` yang dipasang pre-script. Halaman sesaat menjadi
terang sampai listener `livewire:navigated` memasang ulang class. Ini penyebab
flash putih pada navigasi.

### RM-3 — Jaring pengaman `reapplyTheme` di `resources/js/app.js` tidak berfungsi

Terbukti di source `livewire/flux v2.22.0` (`dist/flux.min.js`, handler
`alpine:init`): flux.js **menimpa `window.Flux`** dengan objek reactive Alpine
yang TIDAK memiliki method `applyAppearance`. Kode berikut di app.js:

```js
if (window.Flux && typeof window.Flux.applyAppearance === 'function') { ... }
```

setelah hydration SELALU gagal (no-op diam-diam). Pemulihan tema hanya
mengandalkan listener internal flux.js yang berjalan belakangan → ada jeda
paint terang.

### RM-4 — Critical CSS di `head.blade.php` duplikat manual & cakupannya parsial

`resources/views/partials/head.blade.php` menduplikasi 9 token warna dark dari
`resources/css/app.css` secara hardcode. Nilainya saat ini sinkron, tetapi:
(b) rentan drift — jika token di app.css berubah, duplikat tidak ikut; dan
(b) hanya menutupi shell halaman (body/sidebar/main), bukan solusi struktural.

### RM-5 — Riwayat percobaan perbaikan (semua berbasis JS, belum menyentuh akar masalah)

- commit `19cfab4` — pindah urutan head + style background inline.
- commit `2b3c141` — listener `livewire:navigated` (kini mati karena RM-3).
- commit `cd3794a` — pre-script + critical CSS token (versi sekarang).

## 3. Solusi Target

**Prinsip: tema harus diketahui server sebelum HTML dikirim, bukan hanya oleh JS.**

1. Simpan preferensi tema ke **cookie `sanmal-appearance`** (nilai: `dark` | `light`), ditulis oleh JS setiap kali tema di-resolve atau diganti.
2. Render `<html ... class="dark" style="color-scheme: dark">` **dari server** berdasarkan cookie, di kedua layout.
3. Pertahankan pre-script di `head.blade.php` sebagai fallback (pengunjung pertama tanpa cookie) dan sebagai penulis cookie.
4. Rapikan sinkronisasi tema di `resources/js/app.js`: hapus `reapplyTheme` yang mati, satukan mekanisme toggle, tulis cookie di setiap perubahan tema.
5. Tambahkan test feature: render html class sesuai cookie, dan sinkronisasi cookie saat toggle.

Dengan class dark ter-render server, reload tidak membutuhkan JS untuk warna
pertama, dan `replaceHtmlAttributes` Livewire v4 ikut **menyalin** (bukan
menghapus) class `dark` saat navigasi — RM-1, RM-2, RM-3 tertangani sekaligus.

## 4. File yang DILARANG diubah

Agar perbaikan tidak merusak hal lain, agent **tidak boleh mengubah** file
berikut kecuali disuruh eksplisit di rencana:

- `resources/css/app.css` (token tema — hanya boleh dibaca)
- `vendor/**` (jangan pernah disentuh)
- `config/livewire.php` (tidak ada; jangan dibuat)
- varian dark: `@custom-variant dark (&:where(.dark, .dark *))` di app.css baris 9 — JANGAN diubah ke strategi media query.

## 5. Daftar file yang AKAN diubah (seluruh rencana)

| File | Aksi | Ada di rencana |
|---|---|---|
| `resources/views/layouts/app/sidebar.blade.php` | render class dark dari cookie | 01 |
| `resources/views/layouts/auth/simple.blade.php` | render class dark dari cookie | 01 |
| `resources/views/partials/head.blade.php` | pre-script menulis cookie; perbaiki komentar | 01, 02 |
| `resources/js/app.js` | hapus `reapplyTheme` mati, helper tema terpusat + tulis cookie | 02 |
| `resources/views/layouts/app/sidebar.blade.php` | toggle pakai helper terpusat | 02 |
| `resources/views/layouts/auth/simple.blade.php` | toggle pakai helper terpusat | 02 |
| `tests/Feature/ThemeAppearanceCookieTest.php` | test baru | 03 |

## 6. Perintah verifikasi yang wajib dipakai agent

Jalankan dari root repositori:

```bash
# Test feature terkait tema + layout (cepat, tanpa browser)
php artisan test tests/Feature/ThemeAppearanceCookieTest.php tests/Feature/ThemeIsLightOnlyTest.php tests/Feature/AuthLayoutTest.php

# Semua test (akhir rangkaian)
php artisan test

# Pastikan build aset tidak rusak (jika node tersedia)
npm run build
```

Verifikasi manual (untuk laporan akhir agent, jalankan bila memungkinkan):
`php artisan serve` + `npm run dev`, lalu set `localStorage['flux.appearance']='dark'`
di browser, reload → tidak boleh ada frame putih; klik 2–3 link sidebar
(wire:navigate) → tidak boleh ada flash terang.

## 7. Definisi Selesai (acceptance criteria keseluruhan)

1. `<html>` dari server berisi `class="dark"` + `style="color-scheme: dark"` ketika cookie `sanmal-appearance=dark`.
2. Pre-script tetap ada dan kini juga menulis cookie (migrasi pengguna lama yang theme-nya hanya ada di localStorage).
3. `reapplyTheme` yang tidak berfungsi sudah dihapus dari `app.js`; mekanisme toggle tema terpusat di satu helper.
4. Semua test lama tetap hijau; test baru hijau.
5. Tidak ada teks `TODO`, `XXX`, atau placeholder tersisa di file yang diubah.
