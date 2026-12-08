<?php

namespace App\Support\Reporting;

use Illuminate\Http\RedirectResponse;

/**
 * Mencegah pengunduhan file XLSX kosong ketika hasil filter/periode memiliki 0 baris data.
 */
final class EmptyExportGuard
{
    public static function redirectIfEmpty(int $rowCount, ?string $message = null): ?RedirectResponse
    {
        if ($rowCount > 0) {
            return null;
        }

        return back()->with(
            'warning',
            $message ?? 'Belum ada data yang sesuai filter atau periode untuk diexport.',
        );
    }
}
