# Bagian 3 — Test Otomatis + Verifikasi Menyeluruh

> Prasyarat: Bagian 1 dan 2 selesai.
> Tujuan: mengunci perbaikan dengan test feature, lalu verifikasi penuh (semua test + build + checklist manual).

---

## Langkah 3.1 — Buat test feature baru

Buat file baru: `tests/Feature/ThemeAppearanceCookieTest.php`

Gunakan gaya Pest yang sudah dipakai repo (lihat referensi:
`tests/Feature/ThemeIsLightOnlyTest.php`). Isi PERSIS:

```php
<?php

use App\Models\User;

test('html element renders the dark class when the appearance cookie is dark', function () {
    $response = $this->withUnencryptedCookie('sanmal-appearance', 'dark')
        ->get(route('login'));

    $response->assertOk()
        ->assertSee('<html lang="id"', false)
        ->assertSee('class="dark" style="color-scheme: dark"', false);
});

test('html element stays light-themed for unknown or light cookie values', function () {
    foreach (['light', 'diabolical-injection', ''] as $value) {
        $response = $this->withUnencryptedCookie('sanmal-appearance', $value)
            ->get(route('login'));

        $response->assertOk()
            ->assertSee('<html lang="id"', false)
            ->assertDontSee('class="dark"', false);
    }
});

/* Catatan: assertion memakai substring, bukan tag utuh, karena kompilasi Blade
   bisa menyisakan whitespace di dalam tag pembuka <html ... > (valid HTML). */

test('authenticated shell also renders the dark class from the cookie', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->withUnencryptedCookie('sanmal-appearance', 'dark')
        ->get(route('dashboard'));

    $response->assertOk()
        ->assertSee('class="dark" style="color-scheme: dark"', false);
});

test('head partial mirrors the resolved appearance into the cookie', function () {
    $response = $this->get(route('login'));

    $response->assertOk()
        ->assertSee("document.cookie = 'sanmal-appearance='", false);
});
```

Catatan untuk agent:
- Jika nama rute berbeda di repo lokal (cek `routes/`), sesuaikan `route('login')` / `route('dashboard')` — jangan mengubah rute.
- Jika `withUnencryptedCookie` tidak tersedia di versi framework lokal, ganti dengan `$this->withCookies([...])` atau header Cookie manual `->withHeader('Cookie', 'sanmal-appearance=dark')`.
- JANGAN mengubah test lama lainnya.

## Langkah 3.2 — Jalankan test baru

```bash
php artisan test tests/Feature/ThemeAppearanceCookieTest.php
```

Kriteria: 4 test hijau. Jika `assertSee` html gagal karena whitespace,
periksa output nyata dengan:

```bash
php artisan route:list --path=login
# lalu buat tinker/curl sederhana bila perlu:
php artisan tinker --execute="app('router')"
```

Aturan debugging: perbaiki test ke REALITAS output Blade (mis. spasi
berbeda), JANGAN mengubah partial html-attributes agar lulus test secara
paksa — atribut yang dihasilkan harus tetap `class="dark" style="color-scheme: dark"`.

## Langkah 3.3 — Jalankan seluruh suite PHP

```bash
php artisan test
```

Kriteria: SEMUA hijau. Test lama yang paling mungkin terdampak dan harus
tetap hijau tanpa diubah:
- `tests/Feature/ThemeIsLightOnlyTest.php`
- `tests/Feature/AuthLayoutTest.php`
- `tests/Feature/UiTokensAndThemeTest.php`
- `tests/Feature/DesignTokensTest.php`
- `tests/Feature/EmployeeShellTest.php`

Jika ada yang merah: perbaiki kode perbaikan (bukan test lama), kecuali test
lama secara eksplisit menegaskan urutan/konten head yang memang sengaja kita
ubah — dalam kasus itu pantulkan ke laporan akhir dengan alasan, JANGAN
menghapus test.

## Langkah 3.4 — Pastikan tidak ada kode mati tersisa

```bash
rg -n "reapplyTheme" resources/ tests/ e2e/ && echo "MASIH ADA — harus dihapus"
rg -n "applyAppearance" resources/js/app.js
rg -c "sanmal-appearance" resources/views/partials/head.blade.php resources/js/app.js resources/views/partials/html-attributes.blade.php
```

Ekspektasi:
- Baris 1: tidak ada hasil (keluar dari `&&` tanpa pesan MASIH ADA).
- Baris 2: maksimal 1 kemunculan di komentar/branch sebelum-hydration (`flux.applyAppearance` pada jalur fallback) — wajar.
- Baris 3: minimal 1 kemunculan per file (3 file).

## Langkah 3.5 — Build aset (jika node tersedia)

```bash
npm run build
```

Kriteria: build sukses tanpa error Vite/Tailwind. Abaikan warning ukuran aset.

Jika perintah gagal karena lingkungan tidak punya dependensi (`node_modules`
kosong), jalankan `npm ci` dulu; jika tetap gagal karena jaringan, catat di
laporan dan lewati langkah ini.

## Langkah 3.6 — Verifikasi manual (wajib dicatat hasilnya)

Jalankan dua proses di terminal terpisah:

```bash
php artisan serve
npm run dev
```

Lalu di browser (Chrome/Firefox, DevTools terbuka):

1. Buka `http://127.0.0.1:8000/login`. Di Console ketik:
   `localStorage.setItem('flux.appearance','dark')` lalu hard-reload (Ctrl+Shift+R).
   - **Lulus bila:** halaman gelap sejak frame pertama, tidak ada kilatan putih.
2. Cek `<html>` di Elements: harus ada `class="dark" style="color-scheme: dark"`.
3. Cek cookie `sanmal-appearance` (Application → Cookies): harus `dark`.
4. Login, lalu klik 3–4 link sidebar berbeda (dashboard → rekap → pegawai → kembali).
   - **Lulus bila:** tidak ada flash terang di antara halaman; class `dark`
     tetap ada di `<html>` setelah setiap pindah halaman.
5. Klik toggle tema (sidebar) → halaman terang; reload → tetap terang tanpa
   flash gelap; cookie berubah menjadi `light`.
6. Toggle lagi ke gelap; tutup tab, buka tab baru → tetap gelap (localStorage
   + cookie konsisten).
7. (Opsional) Emulasi OS terang + hapus localStorage → halaman terang, tidak ada
   error console.

## Langkah 3.7 — Ringkasan akhir yang harus dikembalikan agent

Setelah semua langkah, agent menulis ringkasan berisi:

1. Daftar file yang berubah (`git status --short` + `git diff --stat`).
2. Hasil `php artisan test` (jumlah lulus/gagal).
3. Hasil langkah manual 3.6 (lulus/tidak per langkah).
4. Keterangan bahwa `reapplyTheme` dihapus dan alasannya (window.Flux ditimpa flux.js).
5. Bila ada langkah yang dilewati, tuliskan alasan.

---

## Checklist akhir Bagian 3

- [ ] `tests/Feature/ThemeAppearanceCookieTest.php` dibuat dan hijau.
- [ ] `php artisan test` seluruhnya hijau.
- [ ] `rg reapplyTheme` kosong.
- [ ] `npm run build` sukses (atau alasan tertulis bila dilewati).
- [ ] Verifikasi manual 3.6 selesai tanpa flash putih.
- [ ] Ringkasan akhir ditulis.
- [ ] Tidak ada `TODO` / placeholder di seluruh file yang berubah.
