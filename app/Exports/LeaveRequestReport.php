<?php

namespace App\Exports;

use App\Models\LeaveRequest;
use App\Support\Reporting\ReportCell;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Workbook Permohonan Pegawai & Admin: satu sheet lengkap tanpa duplikasi atau sheet kosong.
 */
class LeaveRequestReport
{
    private static function timezone(): string
    {
        return (string) config('sanmal.reporting_timezone');
    }

    private const EMPLOYEE_HEADINGS = [
        'Nomor Permohonan',
        'Jenis',
        'Tanggal Pengajuan (WITA)',
        'Tanggal Mulai',
        'Tanggal Selesai',
        'Ringkasan / Alasan',
        'Status Persetujuan',
        'Status Operasional Lembur',
        'Pemroses',
        'Waktu Keputusan (WITA)',
        'Catatan Keputusan',
    ];

    private const ADMIN_HEADINGS = [
        'Nomor Permohonan',
        'Nomor Pegawai',
        'Nama Pegawai',
        'Jabatan',
        'Jenis Izin/Cuti',
        'Tanggal Pengajuan (WITA)',
        'Tanggal Mulai',
        'Tanggal Selesai',
        'Durasi (Hari)',
        'Alasan',
        'Status',
        'Pemroses',
        'Waktu Keputusan (WITA)',
        'Catatan Keputusan',
    ];

    /** @param Collection<int, object> $rows Baris dari EmployeeLeaveRequestListingService::filteredRows(). */
    public static function workbook(Collection $rows): ReportWorkbook
    {
        $sheetRows = [];

        foreach ($rows as $row) {
            $sheetRows[] = [
                ReportCell::text($row->reference),
                ReportCell::text($row->type_label),
                self::dateTime($row->submitted_at),
                ReportCell::optionalDate($row->period_start),
                ReportCell::optionalDate($row->period_end),
                ReportCell::text($row->summary),
                ReportCell::text($row->status_label),
                ReportCell::text($row->operational_status),
                ReportCell::text($row->reviewer),
                self::dateTime($row->decided_at),
                ReportCell::text($row->decision_note),
            ];
        }

        return new ReportWorkbook(
            new ReportSheet('PermohonanSaya', self::EMPLOYEE_HEADINGS, $sheetRows),
        );
    }

    /** @param Collection<int, LeaveRequest> $leaveRequests */
    public static function adminWorkbook(Collection $leaveRequests): ReportWorkbook
    {
        $rows = [];

        foreach ($leaveRequests as $item) {
            $days = ($item->start_date !== null && $item->end_date !== null)
                ? (int) $item->start_date->diffInDays($item->end_date) + 1
                : null;

            $rows[] = [
                'IZ-'.str_pad((string) $item->id, 5, '0', STR_PAD_LEFT),
                ReportCell::text($item->employee?->employee_number),
                ReportCell::text($item->employee?->user?->name ?? 'Pegawai #'.$item->employee_id),
                ReportCell::text($item->employee?->positionLabel()),
                ReportCell::text($item->leaveType?->name),
                self::dateTime($item->created_at),
                ReportCell::optionalDate($item->start_date),
                ReportCell::optionalDate($item->end_date),
                ReportCell::optionalNumber($days),
                ReportCell::text($item->reason),
                ReportCell::text($item->status->label()),
                ReportCell::text($item->decidedBy?->name),
                self::dateTime($item->decided_at),
                ReportCell::text($item->decision_note),
            ];
        }

        return new ReportWorkbook(
            new ReportSheet('Permohonan', self::ADMIN_HEADINGS, $rows),
        );
    }

    private static function dateTime(mixed $value): string
    {
        return $value === null
            ? ReportCell::BLANK
            : Carbon::parse($value)->setTimezone(self::timezone())->locale('id')->translatedFormat('d F Y, H:i:s');
    }
}
