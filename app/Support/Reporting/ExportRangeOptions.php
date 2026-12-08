<?php

namespace App\Support\Reporting;

use Illuminate\Support\Carbon;

/**
 * Opsi rentang untuk tombol Export: Hari ini, Minggu ini, Bulan ini, dan rentang sesuai filter halaman.
 * Hanya menyusun data (label, URL, deskripsi); halaman menentukan rute, filter tetap, dan teks.
 */
final class ExportRangeOptions
{
    private static function timezone(): string
    {
        return (string) config('sanmal.reporting_timezone');
    }

    /**
     * @param  array<string, mixed>  $params  Filter tetap yang ikut di setiap opsi (nilai kosong dibuang).
     * @param  string  $subject  Objek laporan untuk deskripsi, mis. "absensi seluruh pegawai".
     * @param  string  $relation  Kata penghubung deskripsi, mis. "pada" atau "yang periodenya beririsan dengan".
     * @param  ?string  $customFrom  Awal rentang filter halaman; bersama $customTo membentuk opsi kustom.
     * @param  ?string  $customFallback  Deskripsi opsi tanpa rentang; null berarti opsi kustom tidak ditampilkan.
     * @param  ?string  $customDescription  Menggantikan deskripsi bawaan opsi kustom berentang.
     * @return list<array{label: string, period: string, href: string, description: string, icon: string, divider_before?: bool}>
     */
    public static function make(
        string $route,
        array $params = [],
        string $subject = 'absensi',
        string $relation = 'pada',
        ?string $customFrom = null,
        ?string $customTo = null,
        string $customLabel = 'Sesuai filter tanggal',
        ?string $customFallback = null,
        ?string $customDescription = null,
        ?Carbon $today = null,
    ): array {
        $today = ($today ?? Carbon::now(self::timezone()))->copy()->startOfDay();
        $params = array_filter($params, fn (mixed $value): bool => $value !== '' && $value !== null);

        $ranges = [
            [__('Hari ini'), $today, $today, 'calendar-days', 'tanggal'],
            [__('Minggu ini'), $today->copy()->startOfWeek(Carbon::MONDAY), $today->copy()->endOfWeek(Carbon::SUNDAY), 'calendar-days', 'rentang'],
            [__('Bulan ini'), $today->copy()->startOfMonth(), $today->copy()->endOfMonth(), 'calendar', 'rentang'],
        ];

        $options = [];
        $seen = [];

        foreach ($ranges as [$label, $from, $to, $icon, $kind]) {
            $seen[] = $from->toDateString().'|'.$to->toDateString();
            $period = $kind === 'tanggal'
                ? $from->locale('id')->translatedFormat('d M Y')
                : $from->locale('id')->translatedFormat('d M Y').' – '.$to->locale('id')->translatedFormat('d M Y');
            $options[] = [
                'label' => $label,
                'period' => $period,
                'href' => route($route, [...$params, 'from' => $from->toDateString(), 'to' => $to->toDateString()]),
                'description' => $kind === 'tanggal'
                    ? "Laporan {$subject} {$relation} tanggal ".$from->locale('id')->translatedFormat('d M Y').'. Seluruh filter aktif tetap diterapkan.'
                    : "Laporan {$subject} {$relation} rentang ".$from->locale('id')->translatedFormat('d M Y').' sampai '.$to->locale('id')->translatedFormat('d M Y').'. Seluruh filter aktif tetap diterapkan.',
                'icon' => $icon,
            ];
        }

        if (filled($customFrom) && filled($customTo)) {
            // Rentang yang sama dengan opsi di atas tidak ditampilkan dua kali.
            if (! in_array($customFrom.'|'.$customTo, $seen, true)) {
                $customPeriod = Carbon::parse($customFrom)->locale('id')->translatedFormat('d M Y')
                    .' – '.Carbon::parse($customTo)->locale('id')->translatedFormat('d M Y');
                $options[] = [
                    'label' => $customLabel,
                    'period' => $customPeriod,
                    'href' => route($route, [...$params, 'from' => $customFrom, 'to' => $customTo]),
                    'description' => $customDescription
                        ?? 'Rentang tanggal mengikuti filter aktif: '.Carbon::parse($customFrom)->locale('id')->translatedFormat('d M Y')
                            .' sampai '.Carbon::parse($customTo)->locale('id')->translatedFormat('d M Y').'. Seluruh filter tambahan yang aktif tetap diterapkan.',
                    'icon' => 'arrow-down-tray',
                    'divider_before' => true,
                ];
            }
        } elseif ($customFallback !== null) {
            $options[] = [
                'label' => $customLabel,
                'period' => 'Semua periode',
                'href' => route($route, $params),
                'description' => $customFallback,
                'icon' => 'arrow-down-tray',
                'divider_before' => true,
            ];
        }

        return $options;
    }
}
