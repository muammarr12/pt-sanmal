<?php

namespace App\Exports;

use App\Enums\OvertimeApprovalStatus;
use App\Models\OvertimeRequest;
use App\Support\Reporting\OvertimeActualColumns;
use App\Support\Reporting\ReportCell;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Workbook Lembur Pegawai: rincian jadwal, durasi lembur final, dan baris total jam disetujui.
 */
class EmployeeOvertimeExport
{
    private const HEADINGS = [
        'Referensi',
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
        'Catatan Admin',
        'Sumber Finalisasi',
        'Mulai Aktual (WITA)',
        'Selesai Aktual (WITA)',
        'Dikoreksi (Ya/Tidak)',
    ];

    /** @param Collection<int, OvertimeRequest> $requests */
    public static function workbook(Collection $requests): ReportWorkbook
    {
        $reportingTimezone = (string) config('sanmal.reporting_timezone');
        $rows = [];
        $totalApprovedFinalMinutes = 0;

        foreach ($requests as $item) {
            $tz = $item->timezone ?: $reportingTimezone;
            $sessionDate = $item->session_date !== null
                ? ReportCell::optionalDate($item->session_date)
                : ($item->scheduled_start_at !== null
                    ? ReportCell::optionalDate($item->scheduledStartLocal())
                    : '');

            $finalMinutes = null;
            if ($item->final_start_at !== null && $item->final_end_at !== null && $item->final_end_at->gt($item->final_start_at)) {
                $finalMinutes = (int) $item->final_start_at->diffInMinutes($item->final_end_at);

                if ($item->approval_status === OvertimeApprovalStatus::Approved) {
                    $totalApprovedFinalMinutes += $finalMinutes;
                }
            }

            $rows[] = [
                'LM-'.str_pad((string) $item->id, 5, '0', STR_PAD_LEFT),
                $sessionDate,
                self::timeOnly($item->scheduled_start_at, $tz),
                self::timeOnly($item->scheduled_end_at, $tz),
                self::timeOnly($item->final_start_at, $tz),
                self::timeOnly($item->final_end_at, $tz),
                ReportCell::duration($finalMinutes),
                ReportCell::optionalNumber($finalMinutes !== null ? round($finalMinutes / 60, 2) : null, '#,##0.00'),
                ReportCell::text($item->approval_status->label()),
                ReportCell::text($item->state->label()),
                ReportCell::text($item->reason),
                ReportCell::text($item->decidedBy?->name),
                self::dateTime($item->decided_at, $reportingTimezone),
                ReportCell::text($item->decision_note),
                ...OvertimeActualColumns::cells($item),
            ];
        }

        if ($rows !== []) {
            $rows[] = [
                'TOTAL LEMBUR FINAL (DISETUJUI)',
                '',
                '',
                '',
                '',
                '',
                ReportCell::duration($totalApprovedFinalMinutes),
                new ReportNumberCell(round($totalApprovedFinalMinutes / 60, 2), '#,##0.00'),
                '',
                '',
                '',
                '',
                '',
                '',
            ];
        }

        return new ReportWorkbook(
            new ReportSheet('LemburSaya', self::HEADINGS, $rows),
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
