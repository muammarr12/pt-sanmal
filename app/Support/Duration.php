<?php

namespace App\Support;

final class Duration
{
    /**
     * Ringkas durasi (detik) menjadi format "Xj Ym" tanpa zero-padding.
     */
    public static function compact(int $seconds): string
    {
        return self::format($seconds, false);
    }

    /**
     * Ringkas durasi (menit) menjadi format "Xj YYm" dengan menit dua digit.
     */
    public static function compactMinutes(int $minutes): string
    {
        return self::format($minutes * 60, true);
    }

    private static function format(int $seconds, bool $padMinutes): string
    {
        $total = max(0, $seconds);
        $hours = intdiv($total, 3600);
        $minutes = intdiv($total % 3600, 60);

        if ($padMinutes) {
            return $hours.'j '.str_pad((string) $minutes, 2, '0', STR_PAD_LEFT).'m';
        }

        return $hours.'j '.$minutes.'m';
    }
}
