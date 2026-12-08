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
 * Workbook Lembur Pegawai: rincian jadwal, durasi lembur final, dan baris total jam tercatat.
 */
class EmployeeOvertimeExport
{
    /** @return list<string> */
    private static function headings(): array
    {
        return [
            'Referensi',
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
            'Catatan Admin',
            ...OvertimeActualColumns::HEADINGS,
        ];
    }

    /** @param Collection<int, OvertimeRequest> $requests */
    public static function workbook(Collection $requests): ReportWorkbook
    {
        $reportingTimezone = (string) config('sanmal.reporting_timezone');
        $rows = [];
        $totalRecordedFinalMinutes = 0;

        foreach ($requests as $item) {
            $tz = filled($item->timezone) ? $item->timezone : $reportingTimezone;
            $sessionDate = $item->session_date !== null
                ? ReportCell::optionalDate($item->session_date)
                : ($item->scheduled_start_at !== null
                    ? ReportCell::optionalDate($item->scheduled_start_at->copy()->setTimezone($tz))
                    : '');

            $isExcluded = $item->approval_status === OvertimeApprovalStatus::Rejected
                || $item->state === OvertimeState::Cancelled;

            $finalMinutes = null;
            if (! $isExcluded
                && $item->final_start_at !== null
                && $item->final_end_at !== null
                && $item->final_end_at->gt($item->final_start_at)) {
                $finalMinutes = (int) $item->final_start_at->diffInMinutes($item->final_end_at);
                $totalRecordedFinalMinutes += $finalMinutes;
            }

            $rows[] = [
                'LM-'.str_pad((string) $item->id, 5, '0', STR_PAD_LEFT),
                $sessionDate,
                AppTimezone::abbreviationFor($tz),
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
                self::dateTime($item->decided_at, $tz),
                ReportCell::text($item->decision_note),
                ...OvertimeActualColumns::cells($item),
            ];
        }

        if ($rows !== []) {
            $rows[] = [
                'TOTAL LEMBUR TERCATAT',
                '',
                '',
                '',
                '',
                '',
                '',
                ReportCell::duration($totalRecordedFinalMinutes),
                new ReportNumberCell(round($totalRecordedFinalMinutes / 60, 2), '#,##0.00'),
                ...array_fill(0, 10, ''),
            ];
        }

        return new ReportWorkbook(
            new ReportSheet('LemburSaya', self::headings(), $rows),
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
