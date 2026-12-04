# PLAN-LOKASI-UIUX 02 — Teks Humanis di Form Create & Edit Lokasi

> Prasyarat: file 01 selesai. Edit kecil pada 2 view. Blok CARI harus ketemu
> persis SATU kali; jika tidak → BERHENTI dan laporkan.

## Langkah 2.1 — `create.blade.php`: heading & deskripsi section zona waktu

**File:** `resources/views/pages/admin/lokasi/create.blade.php`

CARI:

```blade
                        <flux:heading id="location-settings-heading" level="2" size="lg" class="text-sanmal-text-primary">{{ __('Pengaturan lokasi') }}</flux:heading>
                        <flux:text class="mt-1 text-sm leading-relaxed text-sanmal-text-secondary">{{ __('Atur zona waktu yang digunakan untuk pencatatan absensi.') }}</flux:text>
```

GANTI DENGAN:

```blade
                        <flux:heading id="location-settings-heading" level="2" size="lg" class="text-sanmal-text-primary">{{ __('Zona waktu') }}</flux:heading>
                        <flux:text class="mt-1 text-sm leading-relaxed text-sanmal-text-secondary">{{ __('Absensi di lokasi ini akan dicatat mengikuti zona waktu yang dipilih di bawah.') }}</flux:text>
```

## Langkah 2.2 — `create.blade.php`: label & deskripsi select zona waktu

**File:** sama dengan 2.1.

CARI:

```blade
                    <x-ui.select
                        name="timezone"
                        :label="__('Timezone lokasi')"
                        required
                        :description="__('Pilih zona waktu untuk pencatatan absensi di lokasi ini: WIB, WITA, atau WIT.')"
                    >
```

GANTI DENGAN:

```blade
                    <x-ui.select
                        name="timezone"
                        :label="__('Zona waktu lokasi')"
                        required
                        :description="__('Sudah terisi WITA — umum untuk Sulawesi dan Indonesia Timur. Pilih WIB untuk Sumatra/Jawa, atau WIT untuk Maluku/Papua.')"
                    >
```

## Langkah 2.3 — `edit.blade.php`: deskripsi header halaman

**File:** `resources/views/pages/admin/lokasi/edit.blade.php`

CARI:

```blade
            :description="__('Perbarui data lokasi. Perubahan timezone hanya berlaku untuk sesi yang dibuat setelah perubahan.')"
```

GANTI DENGAN:

```blade
            :description="__('Perbarui data lokasi. Perubahan zona waktu hanya berlaku untuk absensi berikutnya — riwayat lama tetap memakai zona waktu saat absensi tercatat.')"
```

## Langkah 2.4 — `edit.blade.php`: heading & deskripsi section

CARI:

```blade
                        <flux:heading id="location-settings-heading" level="2" size="lg" class="text-sanmal-text-primary">{{ __('Pengaturan lokasi') }}</flux:heading>
                        <flux:text class="mt-1 text-sm leading-relaxed text-sanmal-text-secondary">{{ __('Atur zona waktu dan status operasional lokasi.') }}</flux:text>
```

GANTI DENGAN:

```blade
                        <flux:heading id="location-settings-heading" level="2" size="lg" class="text-sanmal-text-primary">{{ __('Zona waktu & status') }}</flux:heading>
                        <flux:text class="mt-1 text-sm leading-relaxed text-sanmal-text-secondary">{{ __('Perbarui zona waktu lokasi atau aktif/nonaktif lokasi dipakai.') }}</flux:text>
```

## Langkah 2.5 — `edit.blade.php`: label & deskripsi select zona waktu

CARI:

```blade
                    <x-ui.select
                        name="timezone"
                        :label="__('Timezone lokasi')"
                        required
                        :description="__('Pilih zona waktu untuk pencatatan absensi di lokasi ini: WIB, WITA, atau WIT. Timezone baru hanya digunakan oleh sesi absensi berikutnya.')"
                    >
```

GANTI DENGAN:

```blade
                    <x-ui.select
                        name="timezone"
                        :label="__('Zona waktu lokasi')"
                        required
                        :description="__('Zona waktu tempat lokasi ini berada. Perubahan hanya berlaku untuk absensi berikutnya.')"
                    >
```

## Langkah 2.6 — `edit.blade.php`: teks info pemilik & jenis terkunci

CARI:

```blade
                            <p class="text-xs leading-relaxed text-sanmal-text-secondary">{{ __('Pemilik dan jenis lokasi dikunci karena lokasi ini sudah memiliki riwayat Project atau absensi. Data historis harus tetap terhubung dengan lokasi yang sama.') }}</p>
```

GANTI DENGAN:

```blade
                            <p class="text-xs leading-relaxed text-sanmal-text-secondary">{{ __('Pemilik dan jenis lokasi tidak bisa diubah karena sudah ada riwayat project atau absensi yang terhubung ke lokasi ini.') }}</p>
```

## Langkah 2.7 — Verifikasi akhir

```
php artisan view:cache && php artisan view:clear
rg -n "geofence|DMS|Decimal Degrees|Geoapify|OpenStreetMap|dari titik yang benar" resources/views/pages/admin/lokasi/ resources/views/components/admin/location-address-picker.blade.php
rg -n "timezone" resources/views/pages/admin/lokasi/ resources/views/components/admin/location-address-picker.blade.php
```

Hasil yang diharapkan:

1. `view:cache` lulus tanpa error.
2. Perintah `rg` pertama: TIDAK ada hasil (jargon sudah hilang).
3. Perintah `rg` kedua: hanya boleh menyisakata pada kata "timezone" di
   komentar `@php`/kode internal (mis. `$timezoneOptions`, `$location->timezone`),
   TIDAK pada teks yang tampil ke pengguna.

Lalu jalankan test terkait (backend tidak berubah, jadi harus tetap lulus):

```
./vendor/bin/pint --dirty
php artisan test --filter='AdminClientLocationTest'
php artisan test --filter='EnumProductionReadinessTest'
```

Perhatian: test `EnumProductionReadinessTest` meng-assert teks
`WITA (Asia/Makassar)` pada halaman edit — itu label opsi select dan TIDAK
diubah plan ini, jadi tetap harus lulus.

## Checklist file 02

- [ ] 6 blok CARI/GANTI sudah diterapkan di create (2) dan edit (4)
- [ ] `php artisan view:cache` lulus
- [ ] Tidak ada jargon teknis tersisa di halaman lokasi
- [ ] `pint --dirty` bersih; kedua test lulus
- [ ] `git status --short` hanya menampilkan 3 file sesuai daftar di
      `00-overview.md` bagian 4
