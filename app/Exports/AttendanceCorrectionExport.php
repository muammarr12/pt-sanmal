<?php

namespace App\Exports;

use Illuminate\Support\Collection;

/**
 * Export Koreksi Absensi: satu baris per koreksi.
 */
class AttendanceCorrectionExport
{
    private const HEADINGS = [
        'ID', 'Pegawai', 'Tanggal', 'Tipe', 'Status', 'Alasan', 'Reviewed By', 'Waktu Keputusan',
    ];

    public static function workbook(Collection $rows): ReportWorkbook
    {
        $summary = [];
        foreach ($rows as $row) {
            $summary[] = [
                $row->id,
                $row->employee?->user?->name ?? 'Pegawai #'.$row->employee_id,
                $row->requested_recorded_at?->format('Y-m-d') ?? '-',
                ucfirst($row->requested_type?->value ?? '-'),
                ucfirst($row->status->value),
                $row->reason ?? '-',
                $row->reviewedBy?->name ?? '-',
                $row->reviewed_at?->copy()->setTimezone(config('sanmal.reporting_timezone'))->format('Y-m-d H:i:s') ?? '-',
            ];
        }

        return new ReportWorkbook(
            new ReportSheet('Koreksi Absensi', self::HEADINGS, $summary),
            new ReportSheet('Detail', self::HEADINGS, $summary),
            new ReportSheet('Lembur', [], []),
            new ReportSheet('IzinCuti', [], []),
        );
    }
}
