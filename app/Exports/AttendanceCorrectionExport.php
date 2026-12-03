<?php

namespace App\Exports;

use App\Models\AttendanceCorrection;
use App\Support\Reporting\ReportCell;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Export Koreksi Absensi: satu sheet lengkap tanpa duplikasi atau sheet kosong.
 */
class AttendanceCorrectionExport
{
    private const HEADINGS = [
        'ID',
        'Nomor Pegawai',
        'Nama Pegawai',
        'Tanggal Absensi',
        'Tipe Koreksi',
        'Waktu Diminta (WITA)',
        'Status',
        'Alasan',
        'Pemroses',
        'Waktu Keputusan (WITA)',
        'Catatan Peninjau',
        'Jenis Pengajuan',
        'Waktu Asli Event (WITA)',
        'Ada Lampiran',
    ];

    /** @param Collection<int, AttendanceCorrection> $rows */
    public static function workbook(Collection $rows): ReportWorkbook
    {
        $timezone = (string) config('sanmal.reporting_timezone');
        $sheetRows = [];

        foreach ($rows as $row) {
            $dateCell = $row->attendance_date !== null
                ? ReportCell::optionalDate($row->attendance_date)
                : ($row->requested_recorded_at !== null
                    ? ReportCell::optionalDate($row->requested_recorded_at->copy()->setTimezone($timezone))
                    : '');

            $sheetRows[] = [
                (string) $row->id,
                ReportCell::text($row->employee?->employee_number),
                ReportCell::text($row->employee?->user?->name ?? 'Pegawai #'.$row->employee_id),
                $dateCell,
                ReportCell::text($row->requested_type?->label()),
                self::dateTime($row->requested_recorded_at, $timezone),
                ReportCell::text($row->status->label()),
                ReportCell::text($row->reason),
                ReportCell::text($row->reviewedBy?->name),
                self::dateTime($row->reviewed_at, $timezone),
                ReportCell::text($row->review_note),
                $row->attendance_record_id === null ? 'Lupa absen pulang' : 'Koreksi waktu event',
                self::dateTime($row->attendanceRecord?->recorded_at, $timezone),
                $row->attachment_path !== null ? 'Ya' : 'Tidak',
            ];
        }

        return new ReportWorkbook(
            new ReportSheet('KoreksiAbsensi', self::HEADINGS, $sheetRows),
        );
    }

    private static function dateTime(mixed $value, string $timezone): string
    {
        return $value === null
            ? ReportCell::BLANK
            : Carbon::parse($value)->setTimezone($timezone)->format('Y-m-d H:i:s');
    }
}
