<?php

namespace App\Exports;

use App\Models\OvertimeRequest;
use App\Support\Reporting\OvertimeActualColumns;
use App\Support\Reporting\ReportCell;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Export Lembur Admin: satu sheet lengkap tanpa duplikasi atau sheet kosong.
 */
class OvertimeRequestExport
{
    private const HEADINGS = [
        'ID',
        'Nomor Pegawai',
        'Nama Pegawai',
        'Tanggal Sesi',
        'Jadwal Mulai (WITA)',
        'Jadwal Selesai (WITA)',
        'Final Mulai (WITA)',
        'Final Selesai (WITA)',
        'Durasi Final',
        'Jam Final (Desimal)',
        'Status Persetujuan',
        'Status Operasional',
        'Alasan',
        'Pemroses',
        'Waktu Keputusan (WITA)',
        'Catatan Keputusan',
        'Sumber Finalisasi',
        'Mulai Aktual (WITA)',
        'Selesai Aktual (WITA)',
        'Dikoreksi (Ya/Tidak)',
    ];

    /** @param Collection<int, OvertimeRequest> $rows */
    public static function workbook(Collection $rows): ReportWorkbook
    {
        $reportingTimezone = (string) config('sanmal.reporting_timezone');
        $sheetRows = [];

        foreach ($rows as $row) {
            $tz = $row->timezone ?: $reportingTimezone;
            $sessionDate = $row->session_date !== null
                ? ReportCell::optionalDate($row->session_date)
                : ($row->scheduled_start_at !== null
                    ? ReportCell::optionalDate($row->scheduled_start_at->copy()->setTimezone($tz))
                    : '');

            $finalMinutes = null;
            if ($row->final_start_at !== null && $row->final_end_at !== null && $row->final_end_at->gt($row->final_start_at)) {
                $finalMinutes = (int) $row->final_start_at->diffInMinutes($row->final_end_at);
            }

            $sheetRows[] = [
                (string) $row->id,
                ReportCell::text($row->employee?->employee_number),
                ReportCell::text($row->employee?->user?->name ?? 'Pegawai #'.$row->employee_id),
                $sessionDate,
                self::timeOnly($row->scheduled_start_at, $tz),
                self::timeOnly($row->scheduled_end_at, $tz),
                self::timeOnly($row->final_start_at, $tz),
                self::timeOnly($row->final_end_at, $tz),
                ReportCell::duration($finalMinutes),
                ReportCell::optionalNumber($finalMinutes !== null ? round($finalMinutes / 60, 2) : null, '#,##0.00'),
                ReportCell::text($row->approval_status->label()),
                ReportCell::text($row->state->label()),
                ReportCell::text($row->reason),
                ReportCell::text($row->decidedBy?->name),
                self::dateTime($row->decided_at, $reportingTimezone),
                ReportCell::text($row->decision_note),
                ...OvertimeActualColumns::cells($row),
            ];
        }

        return new ReportWorkbook(
            new ReportSheet('Lembur', self::HEADINGS, $sheetRows),
        );
    }

    private static function timeOnly(mixed $value, string $timezone): string
    {
        return $value === null
            ? ReportCell::BLANK
            : Carbon::parse($value)->setTimezone($timezone)->format('H:i:s');
    }

    private static function dateTime(mixed $value, string $timezone): string
    {
        return $value === null
            ? ReportCell::BLANK
            : Carbon::parse($value)->setTimezone($timezone)->format('Y-m-d H:i:s');
    }
}
