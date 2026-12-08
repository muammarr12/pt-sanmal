<?php

namespace App\Exports;

use App\Models\PasswordResetRequest;
use App\Support\Reporting\ReportCell;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Export Permintaan Reset Password: satu sheet lengkap tanpa duplikasi atau sheet kosong.
 */
class PasswordResetRequestExport
{
    private const HEADINGS = [
        'ID',
        'Nama Pegawai',
        'Email',
        'Status',
        'Waktu Pengajuan (WITA)',
        'Pemroses',
        'Waktu Keputusan (WITA)',
        'Catatan Peninjau',
    ];

    /** @param Collection<int, PasswordResetRequest> $rows */
    public static function workbook(Collection $rows): ReportWorkbook
    {
        $timezone = (string) config('sanmal.reporting_timezone');
        $sheetRows = [];

        foreach ($rows as $row) {
            $sheetRows[] = [
                (string) $row->id,
                ReportCell::text($row->user?->name ?? 'User #'.$row->user_id),
                ReportCell::text($row->user?->email),
                ReportCell::text($row->status->label()),
                self::dateTime($row->created_at, $timezone),
                ReportCell::text($row->reviewer?->name),
                self::dateTime($row->reviewed_at, $timezone),
                ReportCell::text($row->review_note),
            ];
        }

        return new ReportWorkbook(
            new ReportSheet('ResetPassword', self::HEADINGS, $sheetRows),
        );
    }

    private static function dateTime(mixed $value, string $timezone): string
    {
        return $value === null
            ? ReportCell::BLANK
            : Carbon::parse($value)->setTimezone($timezone)->locale('id')->translatedFormat('d F Y, H:i:s');
    }
}
