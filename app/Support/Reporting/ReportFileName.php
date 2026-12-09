<?php

namespace App\Support\Reporting;

use App\Models\Employee;
use App\Support\IndonesianDate;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Nama file ekspor: rekap-{halaman}-{bulan-tahun}-{tanggal-unduh-lengkap}.xlsx.
 */
class ReportFileName
{
    private const MAX_PART_LENGTH = 40;

    public static function admin(string $report, string $period): string
    {
        return self::build($report, $period);
    }

    public static function employee(string $report, Employee $employee, string $period): string
    {
        return self::build($report, $period);
    }

    public static function period(Carbon|string $start, Carbon|string $end): string
    {
        return Carbon::parse($start)->format('Y-m-d').'-sampai-'.Carbon::parse($end)->format('Y-m-d');
    }

    private static function build(string $report, string $period): string
    {
        $page = self::part($report);

        if (str_starts_with($page, 'rekap-')) {
            $page = substr($page, strlen('rekap-'));
        }

        $downloadDate = IndonesianDate::format(
            Carbon::now((string) config('sanmal.reporting_timezone')),
            'd F Y',
        );

        return implode('-', [
            'rekap',
            $page,
            self::periodMonthYear($period),
            self::part($downloadDate),
        ]).'.xlsx';
    }

    private static function periodMonthYear(string $period): string
    {
        preg_match_all('/(?<!\d)(?:\d{4}-\d{2}-\d{2}|\d{8})(?!\d)/', $period, $matches);

        $timezone = (string) config('sanmal.reporting_timezone');
        $months = [];

        foreach ($matches[0] as $value) {
            $dateValue = str_contains($value, '-')
                ? $value
                : substr($value, 0, 4).'-'.substr($value, 4, 2).'-'.substr($value, 6, 2);

            try {
                $date = Carbon::parse($dateValue, $timezone);
            } catch (\Throwable) {
                continue;
            }

            $months[$date->format('Y-m')] = IndonesianDate::format($date, 'F Y');
        }

        if ($months === []) {
            $date = Carbon::now($timezone);
            $months[$date->format('Y-m')] = IndonesianDate::format($date, 'F Y');
        }

        ksort($months);
        $labels = array_values($months);
        $periodLabel = count($labels) === 1
            ? $labels[0]
            : $labels[0].'-sampai-'.$labels[array_key_last($labels)];

        return self::part($periodLabel);
    }

    private static function part(string $value): string
    {
        $slug = mb_substr(Str::slug($value), 0, self::MAX_PART_LENGTH);

        return $slug === '' ? 'x' : $slug;
    }
}
