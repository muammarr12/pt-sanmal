# PLAN-LOKASI-UIUX 00 — Overview: Rapihal Form Tambah/Edit Lokasi

> Perbaikan UI/UX untuk halaman `admin/lokasi/create?client_id` dan
> `admin/lokasi/edit` (karena keduanya memakai komponen yang sama).
> Fokus: **mengurangi field yang terlihat** dan **memanusiaikan teks informasi**.
>
> PRASYARAT: plan `plan-timezone/` sudah dijalankan sampai selesai di repo ini
> (blok CARI di file 02 mengasumsikan select timezone versi baru sudah ada).
> Jika belum, selesaikan plan-timezone dulu.

## 1. Untuk Operator (manusia)

Dari root repo:

```
opencode "Baca plan-lokasi-uiux/00-overview.md, lalu kerjakan
01-address-picker.md dan 02-create-edit-copy.md secara berurutan.
Patuhi semua aturan di 00-overview.md."
```

Atau satu file per sesi: `01` → `02`.

## 2. Hasil analisis: field sekarang & keputusan

Kondisi form create saat ini: **3 section + 8 field terlihat + 2 tombol alat**
(padat, ada jargon teknis). Prinsip: **kurangi yang terlihat, jangan buang
kemampuan** — semua data tetap bisa diisi, hanya ditata ulang.

| Field (terlihat) | Keputusan | Alasan |
|---|---|---|
| Jenis Lokasi (Site/Office) | **TETAP** | Sudah otomatis tersembunyi saat masuk lewat `?client_id` atau tab office — tidak perlu diubah |
| Client pemilik Site | **TETAP** | Wajib untuk Site |
| Nama Lokasi | **TETAP** | Inti form |
| Link Google Maps | **TETAP, NAIKKAN jadi jalur utama** (paling atas) | Cara paling mudah bagi admin: tempel link → koordinat terisi otomatis |
| Kotak kandidat koordinat | **TETAP** (muncul hanya saat ada hasil) | Wajib terlihat karena dipakai memilih hasil dari link |
| Alamat lengkap | **TETAP, diperingkas jadi opsional** | Server sudah mengisi otomatis dari koordinat bila kosong |
| Konversi koordinat (DMS) | **PINDAH ke bagian terlipat** "Isi koordinat secara manual" | Alat lanjutan; jargon DMS/Decimal Degrees membingungkan pemula |
| Latitude / Longitude | **PINDAH ke bagian terlipat** | Terisi otomatis dari link; manual = jalur kedua |
| Tombol "Ambil alamat dari koordinat" | **PINDAH ke bagian terlipat** | Sekadar kenyamanan jalur kedua |
| Zona waktu (select WIB/WITA/WIT) | **TETAP** | Baru saja diperbaiki di plan-timezone |
| Status Aktif (create) | **TETAP tersembunyi** | Memang sudah `hidden input` |

Efek akhir: **field yang langsung terlihat turun dari 8 → 5** (link Maps,
alamat, jenis, client, nama) + 1 select zona waktu. Semua fitur lanjutan tetap
ada di dalam bagian terlipat `<details>` (tanpa JavaScript tambahan).

## 3. Teks: sebelum → sesudah (humanis, tanpa jargon)

| Sebelum (teknis) | Sesudah (humanis) |
|---|---|
| "Simpan alamat yang mudah dikenali dan koordinat untuk kebutuhan geofence absensi." | "Cara paling mudah: tempel link Google Maps di bawah, lalu klik tombol \"Isi otomatis dari link\". Alamat dan koordinat hanya data referensi lokasi — link-nya tersimpan dan bisa dibuka kembali di Google Maps kapan saja." |
| "Alamat dapat diisi manual atau diambil otomatis dari koordinat (Geoapify / OpenStreetMap). Periksa kembali hasilnya sebelum menyimpan." | "Boleh dikosongkan — alamat bisa diisi otomatis dari koordinat. Periksa kembali hasilnya sebelum menyimpan." |
| "Tempel link Google Maps biasa atau link singkat maps.app.goo.gl. Link disimpan untuk navigasi; koordinat akan dibaca terpisah jika tersedia." | "Tempel tautan lokasi dari Google Maps — link panjang atau link singkat (maps.app.goo.gl) sama-sama didukung. Link tersimpan agar bisa dibuka kembali nanti." |
| "Mendukung DMS dari Google Maps dan Decimal Degrees. Contoh DMS: … Koordinat tersimpan sebagai Decimal Degrees." | "Tempel atau tulis koordinat dari Google Maps — format biasa maupun derajat-menit-detik diterima. Contoh: … atau -5.2130806, 119.5576900." |
| "Koordinat boleh kosong, tetapi latitude dan longitude harus diisi berpasangan untuk geofence absensi." | "Koordinat boleh dikosongkan, tetapi jika diisi wajib lengkap keduanya. Tersimpan sebagai data lokasi — bisa dicek lewat tombol \"Cek lokasi di Google Maps\"." |
| Tombol "Baca koordinat dari URL" / "Memeriksa URL…" | "Isi otomatis dari link" / "Sedang membaca link…" |
| Tombol "Konversi koordinat" | "Terapkan koordinat" |
| Tombol "Ambil alamat dari koordinat" / "Mencari alamat…" | "Isi alamat otomatis dari koordinat" / "Sedang mencari alamat…" |
| "Pilih koordinat yang sesuai dengan lokasi" | "Ada beberapa kemungkinan — pilih yang paling sesuai:" |
| "Google Maps URL" | "Link Google Maps" |
| Heading "Koordinat GPS" (selalu tampil) | "Isi koordinat secara manual (opsional)" (terlipat) |
| Heading "Alamat dan titik lokasi" | "Alamat & titik lokasi" (makna sama, dipakai ulang sebagai judul section alamat) |
| (create) "Pengaturan lokasi" + "Atur zona waktu yang digunakan untuk pencatatan absensi." | "Zona waktu" + "Absensi di lokasi ini akan dicatat mengikuti zona waktu yang dipilih di bawah." |
| (create) Label "Timezone lokasi" + "Pilih zona waktu untuk pencatatan absensi di lokasi ini: WIB, WITA, atau WIT." | "Zona waktu lokasi" + "Sudah terisi WITA — umum untuk Sulawesi dan Indonesia Timur. Pilih WIB untuk Sumatra/Jawa, atau WIT untuk Maluku/Papua." |
| (edit) "Perbarui data lokasi. Perubahan timezone hanya berlaku untuk sesi yang dibuat setelah perubahan." | "Perbarui data lokasi. Perubahan zona waktu hanya berlaku untuk absensi berikutnya — riwayat lama tetap memakai zona waktu saat absensi tercatat." |
| (edit) "Pengaturan lokasi" + "Atur zona waktu dan status operasional lokasi." | "Zona waktu & status" + "Perbarui zona waktu lokasi atau aktif/nonaktif lokasi dipakai." |
| (edit) "Pilih zona waktu untuk pencatatan absensi di lokasi ini: WIB, WITA, atau WIT. Timezone baru hanya digunakan oleh sesi absensi berikutnya." | "Zona waktu tempat lokasi ini berada. Perubahan hanya berlaku untuk absensi berikutnya." |
| (edit) "Pemilik dan jenis lokasi dikunci karena lokasi ini sudah memiliki riwayat Project atau absensi. Data historis harus tetap terhubung dengan lokasi yang sama." | "Pemilik dan jenis lokasi tidak bisa diubah karena sudah ada riwayat project atau absensi yang terhubung ke lokasi ini." |

Teks yang SENGAJA TIDAK diubah (sudah manusiawi): "Tentukan pemilik dan nama
lokasi yang akan dikelola.", "Site wajib memiliki Client.", judul halaman,
tombol "Simpan Lokasi"/"Batal", pesan sukses "Lokasi berhasil ditambahkan.",
ringkasan error "Periksa kembali isian berikut sebelum menyimpan:", label
"Latitude"/"Longitude", "Cek lokasi di Google Maps", "Salin Link Maps".

## 4. Daftar file yang diubah (3)

1. `resources/views/components/admin/location-address-picker.blade.php`
   — GANTI SELURUH ISI file (ditata ulang + teks baru). Komponen ini dipakai
   create & edit sekaligus, jadi kedua halaman ikut berubah.
2. `resources/views/pages/admin/lokasi/create.blade.php` — 2 edit kecil teks.
3. `resources/views/pages/admin/lokasi/edit.blade.php` — 4 edit kecil teks.

**Tidak diubah:** controller, validasi, JS `location-address-picker.js`, test.
Semua `name=`, `id=`, binding Alpine (`x-model`, `x-on:...`), dan class
di-layout ulang TANPA mengubah perilaku — hanya urutan + teks.

## 5. ATURAN KERAS untuk agent

1. Kerjakan berurutan: `01` → `02`.
2. File 01 = penggantian SELURUH isi komponen. Salin persis dari plan.
3. Blok CARI harus ketemu persis SATU kali; jika tidak → BERHENTI & laporkan.
4. Jangan mengubah file lain, jangan jalankan composer/npm/migrate.
5. Setelah selesai semua: `php artisan view:cache` lalu `php artisan view:clear`
   (wajib lulus tanpa error), `./vendor/bin/pint --dirty`, dan
   `php artisan test --filter='AdminClientLocationTest'` harus lulus.
6. Jangan commit otomatis — laporkan hasil & minta konfirmasi operator.

## 6. Definition of Done

- [ ] Form create: yang langsung terlihat hanya — jenis/client, nama, link
      Google Maps + tombol, alamat, zona waktu. Koordinat manual ada di
      dalam `<details>` terlipat.
- [ ] Tidak ada lagi kata "geofence", "DMS", "Decimal Degrees", "Geoapify",
      "OpenStreetMap", "timezone" (diganti "zona waktu") di halaman lokasi,
      dan tidak ada klaim "absensi hanya bisa dilakukan dari titik yang benar"
      (koordinat & alamat hanyalah data master + link Google Maps).
- [ ] Alur utama berfungsi: tempel link → "Isi otomatis dari link" →
      kandidat muncul (di luar bagian terlipat) → pilih → alamat otomatis.
- [ ] `php artisan view:cache` lulus; test lokasi lulus.
