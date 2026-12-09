<?php

use App\Enums\AppTimezone;

$rawReportingTimezone = env('APP_REPORTING_TIMEZONE', AppTimezone::Wita->value);
$reportingTimezone = is_string($rawReportingTimezone) ? AppTimezone::tryFromString($rawReportingTimezone) : null;

$trustedProxies = array_values(array_filter(
    array_map('trim', explode(',', (string) env('TRUSTED_PROXIES', ''))),
    fn (string $proxy): bool => $proxy !== '',
));

if (in_array('*', $trustedProxies, true)) {
    throw new InvalidArgumentException('TRUSTED_PROXIES tidak boleh memakai wildcard (*). Isi daftar IP proxy secara eksplisit.');
}

$rawTrustedHost = env('APP_TRUSTED_HOST');
$trustedHost = is_string($rawTrustedHost) ? trim($rawTrustedHost) : '';

if ($trustedHost === '') {
    $appUrlHost = parse_url((string) env('APP_URL', 'http://localhost'), PHP_URL_HOST);
    $trustedHost = is_string($appUrlHost) && $appUrlHost !== '' ? $appUrlHost : 'localhost';
}

// Zona waktu pelaporan hanya boleh WIB/WITA/WIT (UTC khusus untuk server).
// Nilai env yang tidak valid otomatis di-fallback ke WITA.
return [
    'reporting_timezone' => $reportingTimezone instanceof AppTimezone
        ? $reportingTimezone->value
        : AppTimezone::Wita->value,

    // Daftar IP reverse proxy yang dipercaya. Kosongkan bila aplikasi diakses langsung.
    'trusted_proxies' => $trustedProxies,

    // Pola host yang diizinkan. Laravel memperlakukan pola ini sebagai regex,
    // jadi escape dan anchor agar hanya host persis yang cocok yang diterima.
    'trusted_host_pattern' => '^'.preg_quote($trustedHost, '/').'$',

    'superadmin' => [
        'name' => env('SUPERADMIN_NAME'),
        'email' => env('SUPERADMIN_EMAIL'),
        'password' => env('SUPERADMIN_PASSWORD'),
    ],
];
