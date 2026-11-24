<?php

namespace App\Exports;

use Illuminate\Support\Collection;

/**
 * Export Permintaan Reset Password: satu baris per permintaan.
 */
class PasswordResetRequestExport
{
    private const HEADINGS = [
        'ID', 'Pegawai', 'Status', 'Reviewed By', 'Waktu Keputusan', 'Catatan',
    ];

    public static function workbook(Collection $rows): ReportWorkbook
    {
        $summary = [];
        foreach ($rows as $row) {
            $summary[] = [
                $row->id,
                $row->user?->name ?? 'User #'.$row->user_id,
                ucfirst($row->status->value),
                $row->reviewer?->name ?? '-',
                $row->reviewed_at?->copy()->setTimezone(config('sanmal.reporting_timezone'))->format('Y-m-d H:i:s') ?? '-',
                $row->review_note ?? '-',
            ];
        }

        return new ReportWorkbook(
            new ReportSheet('Permintaan Reset Password', self::HEADINGS, $summary),
            new ReportSheet('Detail', self::HEADINGS, $summary),
            new ReportSheet('Koreksi Absensi', [], []),
            new ReportSheet('IzinCuti', [], []),
        );
    }
}
