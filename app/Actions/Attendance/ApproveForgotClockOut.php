<?php

namespace App\Actions\Attendance;

use App\Enums\AttendanceRecordSource;
use App\Enums\AttendanceType;
use App\Enums\GeoLocationStatus;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceRecord;
use App\Models\User;
use App\Support\Attendance\AttendanceSessionTimeline;

class ApproveForgotClockOut implements AttendanceCorrectionHandler
{
    use ResolvesCorrectionAnchor;

    public function approve(AttendanceCorrection $correction, User $reviewer): AttendanceCorrectionOutcome
    {
        $anchor = $this->resolveAnchor($correction);
        $requestedAt = $correction->requested_recorded_at;
        abort_if($requestedAt->isFuture(), 422, 'Waktu koreksi tidak boleh berada di masa depan.');

        (new AttendanceSessionTimeline)->assertClockOut($anchor, $requestedAt);
        abort_if($anchor->sessionEvents()->where('type', AttendanceType::ClockOut)->exists(), 422, 'Sesi sudah memiliki Clock Out.');

        $clockOut = AttendanceRecord::create([
            'employee_id' => $correction->employee_id,
            'session_anchor_id' => $anchor->id,
            'attendance_correction_id' => $correction->id,
            'source' => AttendanceRecordSource::Correction,
            'type' => AttendanceType::ClockOut,
            'work_type' => $anchor->work_type,
            'location_id' => $anchor->location_id,
            'project_id' => $anchor->project_id,
            ...$anchor->only([
                'client_code_snapshot', 'client_name_snapshot',
                'project_code_snapshot', 'project_name_snapshot',
                'location_name_snapshot', 'snapshot_source',
            ]),
            'recorded_at' => $requestedAt,
            'timezone' => $anchor->timezone,
            'attendance_date' => $anchor->effectiveAttendanceDate(),
            'location_status' => GeoLocationStatus::Unavailable,
            'notes' => 'Clock Out dibuat melalui persetujuan koreksi absensi #'.$correction->id,
        ]);

        return new AttendanceCorrectionOutcome(anchor: $anchor, generatedClockOut: $clockOut);
    }
}
