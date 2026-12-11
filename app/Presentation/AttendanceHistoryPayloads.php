<?php

namespace App\Presentation;

use App\Enums\GeoLocationStatus;
use App\Models\AttendanceRecord;
use App\Support\DisplayDateTime;

/**
 * Builds the client-side payloads for the attendance history page in one
 * server-side structure, so the blade template no longer needs to embed a
 * base64 payload on every row.
 */
final class AttendanceHistoryPayloads
{
    /**
     * @param  iterable<int, AttendanceRecord>  $records
     * @return array{events: array<int|string, array<string, mixed>>, photos: array<int|string, array<string, mixed>|null>}
     *
     * Kunci memakai int|string karena PHP mengonversi kunci numerik-string
     * (id record) menjadi int secara otomatis.
     */
    public static function build(iterable $records): array
    {
        $events = [];
        $photos = [];

        foreach ($records as $record) {
            $key = (string) $record->id;

            $hasLocationCoordinates = $record->location_status === GeoLocationStatus::Captured
                && is_numeric($record->latitude)
                && is_numeric($record->longitude)
                && (float) $record->latitude >= -90
                && (float) $record->latitude <= 90
                && (float) $record->longitude >= -180
                && (float) $record->longitude <= 180;

            $events[$key] = [
                'type' => $record->type->label(),
                'workType' => $record->work_type->label(),
                'recordedAt' => DisplayDateTime::dateTime($record->recordedAtLocal(), $record->timezone, withSeconds: true),
                'effectiveAt' => DisplayDateTime::dateTime($record->effectiveRecordedAtLocal(), $record->effectiveTimezone(), withSeconds: true),
                'hasLocationCoordinates' => $hasLocationCoordinates,
                'accuracy' => $record->accuracy_m,
                'latitude' => $record->latitude,
                'longitude' => $record->longitude,
                'address' => $record->address_snapshot ?: __('Alamat lokasi tidak tersedia'),
                'mapUrl' => $hasLocationCoordinates ? 'https://www.google.com/maps/search/?api=1&query='.urlencode($record->latitude.','.$record->longitude) : null,
                'notes' => $record->notes,
                'hasCorrection' => $record->approvedCorrection !== null,
            ];

            $photos[$key] = $record->selfie_path ? [
                'type' => $record->type->label(),
                'recordedAt' => DisplayDateTime::dateTime($record->effectiveRecordedAtLocal(), $record->effectiveTimezone()),
                'url' => route('riwayat-absensi.selfie', $record),
                'downloadUrl' => route('riwayat-absensi.selfie.download', $record),
            ] : null;
        }

        return ['events' => $events, 'photos' => $photos];
    }
}
