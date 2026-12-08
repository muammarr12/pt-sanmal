<?php

namespace App\Support\Reporting;

use App\Enums\AttendanceRecordSource;
use App\Models\AttendanceRecord;
use App\Models\OvertimeRequest;
use Illuminate\Support\Carbon;

/**
 * Empat kolom bersama untuk semua export lembur: sumber finalisasi, jam aktual, dan penanda koreksi.
 * Pemanggil wajib eager load: startRecord.approvedCorrection dan clockOutRecord.approvedCorrection.
 */
final class OvertimeActualColumns
{
    public const HEADINGS = [
        'Sumber Finalisasi',
        'Mulai Aktual',
        'Selesai Aktual',
        'Dikoreksi (Ya/Tidak)',
    ];

    /** @return list<string> */
    public static function cells(OvertimeRequest $overtime): array
    {
        $timezone = filled($overtime->timezone)
            ? $overtime->timezone
            : (string) config('sanmal.reporting_timezone');

        return [
            ReportCell::text($overtime->finalization_source?->label()),
            self::dateTime($overtime->startRecord?->effectiveRecordedAt(), $timezone),
            self::dateTime($overtime->clockOutRecord?->effectiveRecordedAt(), $timezone),
            self::isCorrected($overtime->startRecord) || self::isCorrected($overtime->clockOutRecord) ? 'Ya' : 'Tidak',
        ];
    }

    private static function isCorrected(?AttendanceRecord $record): bool
    {
        return $record !== null
            && ($record->approvedCorrection !== null || $record->source === AttendanceRecordSource::Correction);
    }

    private static function dateTime(mixed $value, string $timezone): string
    {
        return $value === null
            ? ReportCell::BLANK
            : Carbon::parse($value)->setTimezone($timezone)->locale('id')->translatedFormat('d F Y, H:i:s');
    }
}
