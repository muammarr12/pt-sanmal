<?php

namespace App\Exports;

use App\Enums\AppTimezone;
use App\Enums\OvertimeApprovalStatus;
use App\Enums\OvertimeState;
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
    /** @return list<string> */
    private static function headings(): array
    {
        return [
            'ID',
            'Nomor Pegawai',
            'Nama Pegawai',
            'Tanggal Sesi',
            'Zona Waktu',
            'Jadwal Mulai',
            'Jadwal Selesai',
            'Final Mulai',
            'Final Selesai',
            'Durasi Final',
            'Jam Final (Desimal)',
            'Status Persetujuan',
            'Status Operasional',
            'Alasan',
            'Pemroses',
            'Waktu Keputusan',
            'Catatan Keputusan',
            ...OvertimeActualColumns::HEADINGS,
        ];
    }

    /** @param Collection<int, OvertimeRequest> $rows */
    public static function workbook(Collection $rows): ReportWorkbook
    {
        $reportingTimezone = (string) config('sanmal.reporting_timezone');
        $sheetRows = [];

        foreach ($rows as $row) {
            $tz = filled($row->timezone) ? $row->timezone : $reportingTimezone;
            $sessionDate = $row->session_date !== null
                ? ReportCell::optionalDate($row->session_date)
                : ($row->scheduled_start_at !== null
                    ? ReportCell::optionalDate($row->scheduled_start_at->copy()->setTimezone($tz))
                    : '');

            $isExcluded = $row->approval_status === OvertimeApprovalStatus::Rejected
                || $row->state === OvertimeState::Cancelled;

            $finalMinutes = null;
            if (! $isExcluded
                && $row->final_start_at !== null
                && $row->final_end_at !== null
                && $row->final_end_at->gt($row->final_start_at)) {
                $finalMinutes = (int) $row->final_start_at->diffInMinutes($row->final_end_at);
            }

            $sheetRows[] = [
                (string) $row->id,
                ReportCell::text($row->employee?->employee_number),
                ReportCell::text($row->employee?->user?->name ?? 'Pegawai #'.$row->employee_id),
                $sessionDate,
                AppTimezone::abbreviationFor($tz),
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
                self::dateTime($row->decided_at, $tz),
                ReportCell::text($row->decision_note),
                ...OvertimeActualColumns::cells($row),
            ];
        }

        return new ReportWorkbook(
            new ReportSheet('Lembur', self::headings(), $sheetRows),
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
            : Carbon::parse($value)->setTimezone($timezone)->locale('id')->translatedFormat('d F Y, H:i:s');
    }
}
