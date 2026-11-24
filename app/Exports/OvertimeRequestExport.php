<?php

namespace App\Exports;

use Illuminate\Support\Collection;

/**
 * Export Lembur: satu baris per pengajuan lembur.
 */
class OvertimeRequestExport
{
    private const HEADINGS = [
        'ID', 'Pegawai', 'Tanggal Mulai', 'Tanggal Selesai', 'Status Persetujuan',
        'Status Operasional', 'Reviewed By', 'Waktu Keputusan',
    ];

    public static function workbook(Collection $rows): ReportWorkbook
    {
        $summary = [];
        foreach ($rows as $row) {
            $summary[] = [
                $row->id,
                $row->employee?->user?->name ?? 'Pegawai #'.$row->employee_id,
                $row->start_date?->format('Y-m-d') ?? '-',
                $row->end_date?->format('Y-m-d') ?? '-',
                ucfirst($row->approval_status->value),
                ucfirst($row->state->value),
                $row->decidedBy?->name ?? '-',
                $row->decided_at?->copy()->setTimezone(config('sanmal.reporting_timezone'))->format('Y-m-d H:i:s') ?? '-',
            ];
        }

        return new ReportWorkbook(
            new ReportSheet('Lembur', self::HEADINGS, $summary),
            new ReportSheet('Detail', self::HEADINGS, $summary),
            new ReportSheet('Koreksi Absensi', [], []),
            new ReportSheet('IzinCuti', [], []),
        );
    }
}
