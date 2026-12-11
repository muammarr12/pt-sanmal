<?php

namespace App\Support;

final class FilterSummary
{
    /**
     * Susun ringkasan filter aktif menjadi satu baris.
     *
     * Menerima pasangan [label => nilai]; pasangan dengan nilai kosong dibuang, lalu
     * label dan nilai digabung dengan ' · '. Bila tidak ada filter aktif, dipakai
     * label cadangan penerjemahan agar tetap terbaca oleh pengguna.
     *
     * @param  array<string, string|int|float|null>  $pairs
     */
    public static function build(array $pairs, string $fallback = ''): string
    {
        $parts = [];

        foreach ($pairs as $label => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            $parts[] = $label.': '.$value;
        }

        return $parts === [] ? $fallback : implode(' · ', $parts);
    }
}
