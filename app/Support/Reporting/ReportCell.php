<?php

namespace App\Support\Reporting;

use App\Exports\ReportDateCell;
use App\Exports\ReportNumberCell;
use App\Support\IndonesianDate;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Pemformat sel laporan XLSX: nilai kosong, perlindungan formula, durasi, tanggal, angka, dan koordinat.
 */
class ReportCell
{
    public const BLANK = '-';

    public static function text(mixed $value): string
    {
        $value = trim((string) ($value ?? ''));

        if ($value === '') {
            return self::BLANK;
        }

        // Teks pengguna yang diawali karakter formula tidak boleh dieksekusi sebagai formula.
        return preg_match('/^[\s\x00-\x1F]*[=+\-@]/u', $value) === 1 ? "'".$value : $value;
    }

    /**
     * Nomor telepon: pola nomor valid (mis. +62 812-3456-7890) ditampilkan apa adanya,
     * sisanya tetap lewat text() agar formula berbahaya tetap diproteksi.
     */
    public static function phone(mixed $value): string
    {
        $value = trim((string) ($value ?? ''));

        if ($value === '') {
            return self::BLANK;
        }

        if (preg_match('/^\+[0-9\s\-()]{6,30}$/', $value) === 1) {
            return $value;
        }

        return self::text($value);
    }

    /** @param iterable<mixed> $values */
    public static function joined(iterable $values, string $separator = '; '): string
    {
        $items = collect($values)
            ->map(fn (mixed $value): string => trim($value instanceof \BackedEnum ? (string) $value->value : (string) $value))
            ->filter(fn (string $value): bool => $value !== '')
            ->unique()
            ->values();

        return $items->isEmpty() ? self::BLANK : self::text($items->implode($separator));
    }

    public static function duration(?int $minutes): string
    {
        return $minutes === null ? self::BLANK : intdiv($minutes, 60).'j '.($minutes % 60).'m';
    }

    /** Angka murni (mis. koordinat negatif) sudah divalidasi numerik sehingga tidak diberi awalan proteksi formula. */
    public static function number(mixed $value, int $decimals): string
    {
        return is_numeric($value) ? number_format((float) $value, $decimals, '.', '') : self::BLANK;
    }

    /**
     * Sel angka numerik Excel. Mengembalikan string kosong '' jika null (tanpa placeholder '-')
     * agar rumus Excel (=SUM, +, Pivot) tidak rusak.
     */
    public static function optionalNumber(int|float|null $value, string $format = '#,##0', int|float|null $fallback = null): ReportNumberCell|string
    {
        $resolved = $value ?? $fallback;

        return $resolved === null ? '' : new ReportNumberCell($resolved, $format);
    }

    /**
     * Sel tanggal numerik Excel. Mengembalikan string kosong '' jika null (tanpa placeholder '-')
     * agar pengurutan (sorting) kolom tanggal di Excel tetap akurat.
     */
    public static function optionalDate(mixed $date, string $format = ReportDateCell::LONG_DATE_FORMAT): ReportDateCell|string
    {
        if ($date === null || $date === '') {
            return '';
        }

        $carbon = $date instanceof CarbonInterface ? $date : Carbon::parse($date);

        return new ReportDateCell($carbon, $format);
    }

    /**
     * Teks tanggal & waktu berlokalisasi Indonesia pada zona waktu tertentu; '-' jika kosong.
     */
    public static function localizedDateTime(mixed $value, string $timezone, string $format = 'd F Y, H:i:s'): string
    {
        if ($value === null || $value === '') {
            return self::BLANK;
        }

        $date = Carbon::parse($value)->setTimezone($timezone);

        return IndonesianDate::format($date, $format);
    }

    public static function mapUrl(mixed $latitude, mixed $longitude): ?string
    {
        if (! is_numeric($latitude) || ! is_numeric($longitude)) {
            return null;
        }

        $lat = (float) $latitude;
        $lng = (float) $longitude;

        if (abs($lat) > 90 || abs($lng) > 180) {
            return null;
        }

        return 'https://www.google.com/maps?q='.number_format($lat, 7, '.', '').','.number_format($lng, 7, '.', '');
    }
}
