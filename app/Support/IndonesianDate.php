<?php

namespace App\Support;

use Carbon\CarbonInterface;

final class IndonesianDate
{
    /**
     * Format tanggal/waktu dengan nama bulan & hari berbahasa Indonesia tanpa mengubah instans asal.
     */
    public static function format(CarbonInterface $date, string $format): string
    {
        return $date->copy()->locale('id')->translatedFormat($format);
    }
}
