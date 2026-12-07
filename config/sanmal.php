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
