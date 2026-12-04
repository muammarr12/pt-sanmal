# PLAN-TIMEZONE 01 — Buat Enum AppTimezone

> Prasyarat: `00-overview.md` sudah dibaca, branch sudah dicek.

## Langkah 1.1 — Buat file enum baru

**File:** `app/Enums/AppTimezone.php` (FILE BARU — buat dari nol)

Isi file **PERSIS** seperti di bawah ini (seluruh isi, tidak boleh diubah):

```php
<?php

namespace App\Enums;

/**
 * Zona waktu resmi yang diizinkan di seluruh sistem.
 *
 * Server menyimpan timestamp dalam UTC, sedangkan waktu operasional
 * (lokasi, sesi absensi, pelaporan) hanya boleh menggunakan zona
 * waktu Indonesia: WIB, WITA, atau WIT.
 */
enum AppTimezone: string
{
    case Utc = 'UTC';
    case Wib = 'Asia/Jakarta';
    case Wita = 'Asia/Makassar';
    case Wit = 'Asia/Jayapura';

    /**
     * Zona waktu yang boleh dipilih untuk entitas operasional (lokasi,
     * sesi absensi, pengajuan). UTC khusus untuk server dan tidak
     * muncul di pilihan UI.
     *
     * @return array<int, self>
     */
    public static function indonesian(): array
    {
        return [self::Wib, self::Wita, self::Wit];
    }

    /**
     * Nilai IANA zona waktu Indonesia untuk validasi input.
     *
     * @return list<string>
     */
    public static function indonesianValues(): array
    {
        return array_map(fn (self $timezone) => $timezone->value, self::indonesian());
    }

    /**
     * Opsi untuk select pada UI (value => label), zona waktu Indonesia saja.
     *
     * @return array<string, string>
     */
    public static function selectOptions(): array
    {
        $options = [];

        foreach (self::indonesian() as $timezone) {
            $options[$timezone->value] = $timezone->label();
        }

        return $options;
    }

    /**
     * Ubah string zona waktu menjadi enum; null jika tidak valid
     * atau bukan zona waktu yang diizinkan sistem.
     */
    public static function tryFromString(?string $value): ?self
    {
        if ($value === null) {
            return null;
        }

        $value = trim($value);

        if ($value === '') {
            return null;
        }

        return self::tryFrom($value);
    }

    /**
     * Label singkat zona waktu, misalnya "WIB" atau "WITA".
     */
    public function abbreviation(): string
    {
        return match ($this) {
            self::Utc => 'UTC',
            self::Wib => 'WIB',
            self::Wita => 'WITA',
            self::Wit => 'WIT',
        };
    }

    /**
     * Label lengkap untuk UI, misalnya "WITA (Asia/Makassar)".
     */
    public function label(): string
    {
        return match ($this) {
            self::Utc => 'UTC',
            self::Wib => 'WIB (Asia/Jakarta)',
            self::Wita => 'WITA (Asia/Makassar)',
            self::Wit => 'WIT (Asia/Jayapura)',
        };
    }

    /**
     * Singkatan untuk data yang sudah tersimpan: kembalikan singkatan
     * zona waktu resmi, atau nilai aslinya bila di luar enum
     * (misalnya data legacy).
     */
    public static function abbreviationFor(?string $value): string
    {
        $timezone = self::tryFromString($value);

        if ($timezone !== null) {
            return $timezone->abbreviation();
        }

        return (string) $value;
    }

    /**
     * Label untuk data yang sudah tersimpan: kembalikan singkatan
     * zona waktu resmi, atau nilai aslinya bila di luar enum
     * (misalnya data legacy).
     */
    public static function labelFor(?string $value): string
    {
        $timezone = self::tryFromString($value);

        if ($timezone !== null) {
            return $timezone->label();
        }

        return (string) $value;
    }
}
```

## Langkah 1.2 — Verifikasi

Jalankan:

```
php -l app/Enums/AppTimezone.php
```

Hasil yang diharapkan: `No syntax errors detected in app/Enums/AppTimezone.php`.

Verifikasi perilaku cepat (opsional tapi disarankan):

```
php artisan tinker --execute 'var_dump(App\Enums\AppTimezone::indonesianValues());'
```

Hasil yang diharapkan:

```
array(3) {
  [0]=> string(13) "Asia/Jakarta"
  [1]=> string(14) "Asia/Makassar"
  [2]=> string(14) "Asia/Jayapura"
}
```

## Checklist file 01

- [ ] `app/Enums/AppTimezone.php` ada dan isinya persis seperti di atas
- [ ] `php -l` bersih
- [ ] Tidak ada file lain yang berubah (`git status --short` hanya menunjukkan
      `?? app/Enums/AppTimezone.php`)

**Lanjut ke `02-backend.md`.**
