<?php

namespace App\Exports;

use App\Models\AuditLog;
use App\Support\Reporting\ReportCell;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Ekspor Audit Log untuk arsip kepatuhan dan pemeriksaan administratif.
 */
class AuditLogExport
{
    private const HEADINGS = [
        'ID',
        'Waktu (WITA)',
        'Pelaku',
        'Email Pelaku',
        'Aksi',
        'Tipe Objek',
        'ID Objek',
        'IP Address',
        'Data Sebelum',
        'Data Sesudah',
    ];

    /** @param Collection<int, AuditLog> $logs */
    public static function workbook(Collection $logs): ReportWorkbook
    {
        $timezone = (string) config('sanmal.reporting_timezone');
        $rows = [];

        foreach ($logs as $log) {
            $rows[] = [
                (string) $log->id,
                $log->created_at !== null
                    ? Carbon::parse($log->created_at)->setTimezone($timezone)->locale('id')->translatedFormat('d F Y, H:i:s')
                    : ReportCell::BLANK,
                ReportCell::text($log->user?->name ?? 'Akun dihapus'),
                ReportCell::text($log->user?->email),
                ReportCell::text($log->action),
                ReportCell::text(class_basename($log->auditable_type ?? '')),
                $log->auditable_id !== null ? (string) $log->auditable_id : ReportCell::BLANK,
                ReportCell::text($log->ip_address),
                ReportCell::text($log->old_values ? json_encode($log->old_values, JSON_UNESCAPED_UNICODE) : null),
                ReportCell::text($log->new_values ? json_encode($log->new_values, JSON_UNESCAPED_UNICODE) : null),
            ];
        }

        return new ReportWorkbook(
            new ReportSheet('AuditLog', self::HEADINGS, $rows),
        );
    }
}
