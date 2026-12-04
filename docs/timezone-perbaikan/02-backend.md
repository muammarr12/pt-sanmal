# PLAN-TIMEZONE 02 — Backend: Resolver, Konstanta, Validasi, Config

> Prasyarat: `app/Enums/AppTimezone.php` sudah dibuat (file 01 lulus).
> Setiap langkah: temukan blok CARI (persis), ganti dengan blok GANTI.
> Setelah setiap file selesai: `php -l <file>`.

## Langkah 2.1 — `AttendanceTimezoneResolver`: konstanta + validasi GPS

**File:** `app/Services/Attendance/AttendanceTimezoneResolver.php`

### Edit A — import

CARI (6 baris):

```php
use Aldesrahim\TimezoneIndonesia\TimezoneIndonesia;
use App\Enums\TimezoneSource;
use App\Enums\WorkType;
use App\Support\Attendance\AttendanceLocation;
use DateTimeZone;
use Illuminate\Support\Facades\Log;
```

GANTI DENGAN:

```php
use Aldesrahim\TimezoneIndonesia\TimezoneIndonesia;
use App\Enums\AppTimezone;
use App\Enums\TimezoneSource;
use App\Enums\WorkType;
use App\Support\Attendance\AttendanceLocation;
use Illuminate\Support\Facades\Log;
```

### Edit B — konstanta perusahaan

CARI:

```php
    public const COMPANY_TIMEZONE = 'Asia/Makassar';
```

GANTI DENGAN:

```php
    public const COMPANY_TIMEZONE = AppTimezone::Wita->value;
```

### Edit C — validasi hasil GPS (tolak identifier legacy/BC)

CARI (blok `try {` di dalam `resolveClockIn`):

```php
        try {
            $timezone = $this->indonesiaTimezone->at($latitude, $longitude);

            if (
                ! is_string($timezone)
                || ! in_array($timezone, DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC), true)
            ) {
                return $this->fallback();
            }
```

GANTI DENGAN:

```php
        try {
            $timezone = $this->indonesiaTimezone->at($latitude, $longitude);

            // Sistem hanya mengizinkan WIB, WITA, atau WIT. Ini juga
            // menolak identifier legacy (BC) seperti Asia/Ujung_Pandang.
            if (
                ! is_string($timezone)
                || ($resolved = AppTimezone::tryFromString($timezone)) === null
                || $resolved === AppTimezone::Utc
            ) {
                return $this->fallback();
            }
```

Verifikasi: `php -l app/Services/Attendance/AttendanceTimezoneResolver.php`

## Langkah 2.2 — `RecordAttendance`: konstanta default

**File:** `app/Actions/Attendance/RecordAttendance.php`

### Edit A — import

CARI:

```php
use App\Enums\AttendanceType;
use App\Enums\GeoLocationStatus;
use App\Enums\OvertimeApprovalStatus;
use App\Enums\OvertimeState;
use App\Enums\SnapshotSource;
```

GANTI DENGAN:

```php
use App\Enums\AppTimezone;
use App\Enums\AttendanceType;
use App\Enums\GeoLocationStatus;
use App\Enums\OvertimeApprovalStatus;
use App\Enums\OvertimeState;
use App\Enums\SnapshotSource;
```

### Edit B — konstanta

CARI:

```php
    public const DEFAULT_TIMEZONE = 'Asia/Makassar';
```

GANTI DENGAN:

```php
    public const DEFAULT_TIMEZONE = AppTimezone::Wita->value;
```

Verifikasi: `php -l app/Actions/Attendance/RecordAttendance.php`

## Langkah 2.3 — `AdminLocationController`: validasi lokasi via enum

**File:** `app/Http/Controllers/AdminLocationController.php`

### Edit A — import (tambah enum, hapus DateTimeZone)

CARI:

```php
use App\Enums\LocationType;
use App\Models\Client;
use App\Models\Location;
use App\Services\Integrations\GoogleMapsUrlResolver;
use App\Services\Integrations\LocationAddressGeocoder;
use DateTimeZone;
use Illuminate\Http\RedirectResponse;
```

GANTI DENGAN:

```php
use App\Enums\AppTimezone;
use App\Enums\LocationType;
use App\Models\Client;
use App\Models\Location;
use App\Services\Integrations\GoogleMapsUrlResolver;
use App\Services\Integrations\LocationAddressGeocoder;
use Illuminate\Http\RedirectResponse;
```

### Edit B — aturan validasi

CARI:

```php
                'timezone' => ['required', 'string', 'max:50', Rule::in(DateTimeZone::listIdentifiers())],
```

GANTI DENGAN:

```php
                'timezone' => ['required', 'string', Rule::in(AppTimezone::indonesianValues())],
```

### Edit C — pesan error

CARI:

```php
                'timezone.required' => 'Timezone lokasi wajib diisi.',
                'timezone.in' => 'Timezone lokasi harus menggunakan identifier zona waktu IANA yang valid.',
```

GANTI DENGAN:

```php
                'timezone.required' => 'Timezone lokasi wajib dipilih.',
                'timezone.in' => 'Timezone lokasi harus dipilih dari daftar: WIB, WITA, atau WIT.',
```

Verifikasi: `php -l app/Http/Controllers/AdminLocationController.php`

## Langkah 2.4 — `AttendanceCorrectionController`: PERBAIKAN B1

**File:** `app/Http/Controllers/AttendanceCorrectionController.php`

### Edit A — import

CARI:

```php
use App\Enums\AttendanceCorrectionKind;
use App\Enums\AttendanceCorrectionStatus;
```

GANTI DENGAN:

```php
use App\Enums\AppTimezone;
use App\Enums\AttendanceCorrectionKind;
use App\Enums\AttendanceCorrectionStatus;
```

### Edit B — aturan validasi timezone (inti B1)

CARI:

```php
            'timezone' => ['nullable', 'string'],
```

GANTI DENGAN:

```php
            'timezone' => ['nullable', 'string', Rule::in(AppTimezone::indonesianValues())],
```

### Edit C — pesan wajib pilih (pengajuan lupa absen satu hari)

CARI:

```php
                    'timezone' => 'Zona waktu wajib diisi untuk pengajuan lupa absen satu hari.',
```

GANTI DENGAN:

```php
                    'timezone' => 'Zona waktu wajib dipilih untuk pengajuan lupa absen satu hari.',
```

Verifikasi: `php -l app/Http/Controllers/AttendanceCorrectionController.php`

## Langkah 2.5 — `AdminDashboardController`: label via enum

**File:** `app/Http/Controllers/AdminDashboardController.php`

### Edit A — import

CARI:

```php
use App\Enums\AttendanceCorrectionStatus;
use App\Enums\DailyAttendanceStatus;
```

GANTI DENGAN:

```php
use App\Enums\AppTimezone;
use App\Enums\AttendanceCorrectionStatus;
use App\Enums\DailyAttendanceStatus;
```

### Edit B — fallback config

CARI:

```php
        $reportingTimezone = (string) config('sanmal.reporting_timezone', 'Asia/Makassar');
```

GANTI DENGAN:

```php
        $reportingTimezone = (string) config('sanmal.reporting_timezone', AppTimezone::Wita->value);
```

### Edit C — hapus match duplikat

CARI:

```php
        $timezoneLabel = match ($reportingTimezone) {
            'Asia/Jakarta' => 'WIB',
            'Asia/Makassar' => 'WITA',
            'Asia/Jayapura' => 'WIT',
            default => $reportingTimezone,
        };
```

GANTI DENGAN:

```php
        $timezoneLabel = AppTimezone::tryFromString($reportingTimezone)?->abbreviation() ?? $reportingTimezone;
```

Verifikasi: `php -l app/Http/Controllers/AdminDashboardController.php`

## Langkah 2.6 — `EmployeeDashboardAggregationService`: label via enum

**File:** `app/Services/Employee/EmployeeDashboardAggregationService.php`

### Edit A — import

CARI:

```php
use App\Enums\AttendanceCorrectionStatus;
use App\Enums\AttendanceType;
```

GANTI DENGAN:

```php
use App\Enums\AppTimezone;
use App\Enums\AttendanceCorrectionStatus;
use App\Enums\AttendanceType;
```

### Edit B — method timezoneLabel

CARI:

```php
    private function timezoneLabel(string $timezone): string
    {
        return match ($timezone) {
            'Asia/Jakarta' => 'WIB',
            'Asia/Makassar' => 'WITA',
            'Asia/Jayapura' => 'WIT',
            default => $timezone,
        };
    }
```

GANTI DENGAN:

```php
    private function timezoneLabel(string $timezone): string
    {
        return AppTimezone::tryFromString($timezone)?->abbreviation() ?? $timezone;
    }
```

### Edit C — fallback config di `attendanceTimezone`

CARI:

```php
        return $timezone ?: config('sanmal.reporting_timezone', 'Asia/Makassar');
```

GANTI DENGAN:

```php
        return $timezone ?: config('sanmal.reporting_timezone', AppTimezone::Wita->value);
```

Verifikasi: `php -l app/Services/Employee/EmployeeDashboardAggregationService.php`

## Langkah 2.7 — `DailyAttendanceStatusService`: fallback config

**File:** `app/Services/Attendance/DailyAttendanceStatusService.php`

### Edit A — import

CARI:

```php
use App\Enums\DailyAttendanceStatus;
```

GANTI DENGAN:

```php
use App\Enums\AppTimezone;
use App\Enums\DailyAttendanceStatus;
```

### Edit B — fallback config

CARI:

```php
            $reportingTimezone = config('sanmal.reporting_timezone', 'Asia/Makassar');
```

GANTI DENGAN:

```php
            $reportingTimezone = config('sanmal.reporting_timezone', AppTimezone::Wita->value);
```

Verifikasi: `php -l app/Services/Attendance/DailyAttendanceStatusService.php`

## Langkah 2.8 — `AttendanceFindingDetector`: fallback config

**File:** `app/Services/Attendance/AttendanceFindingDetector.php`

### Edit A — import

CARI:

```php
use App\Enums\AttendanceFindingPriority;
```

GANTI DENGAN:

```php
use App\Enums\AppTimezone;
use App\Enums\AttendanceFindingPriority;
```

### Edit B — fallback config

CARI:

```php
                        $timezone = $anchor->timezone ?: config('sanmal.reporting_timezone', 'Asia/Makassar');
```

GANTI DENGAN:

```php
                        $timezone = $anchor->timezone ?: config('sanmal.reporting_timezone', AppTimezone::Wita->value);
```

Verifikasi: `php -l app/Services/Attendance/AttendanceFindingDetector.php`

## Langkah 2.9 — `config/sanmal.php`: normalisasi via enum

**File:** `config/sanmal.php` — GANTI SELURUH ISI file dengan:

```php
<?php

use App\Enums\AppTimezone;

// Zona waktu pelaporan hanya boleh WIB/WITA/WIT (UTC khusus untuk server).
// Nilai env yang tidak valid otomatis di-fallback ke WITA.
return [
    'reporting_timezone' => AppTimezone::tryFromString(
        env('APP_REPORTING_TIMEZONE', AppTimezone::Wita->value),
    )?->value ?? AppTimezone::Wita->value,

    'superadmin' => [
        'name' => env('SUPERADMIN_NAME'),
        'email' => env('SUPERADMIN_EMAIL'),
        'password' => env('SUPERADMIN_PASSWORD'),
    ],
];
```

Verifikasi:

```
php -l config/sanmal.php
php artisan config:clear && php artisan config:show sanmal.reporting_timezone
```

Hasil yang diharapkan: `Asia/Makassar`.

## Checklist file 02

- [ ] Semua 9 file backend sudah diedit sesuai langkah 2.1–2.9
- [ ] `php -l` bersih untuk semua file PHP di atas
- [ ] `rg -n "'Asia/Makassar'" app/ config/` hanya menampilkan
      `app/Enums/AppTimezone.php:16` (satu baris deklarasi case Wita)
- [ ] `rg -n "listIdentifiers" app/` tidak menghasilkan apa pun
- [ ] `rg -n "DateTimeZone" app/` tidak menghasilkan apa pun di
      AdminLocationController & AttendanceTimezoneResolver

**Lanjut ke `03-ui.md`.**
