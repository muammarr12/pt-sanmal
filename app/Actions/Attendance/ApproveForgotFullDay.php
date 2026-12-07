<?php

namespace App\Actions\Attendance;

use App\Enums\AttendanceRecordSource;
use App\Enums\AttendanceType;
use App\Enums\GeoLocationStatus;
use App\Enums\TimezoneSource;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\User;
use App\Support\Attendance\ForgottenAttendanceRules;

class ApproveForgotFullDay implements AttendanceCorrectionHandler
{
    public function __construct(private readonly ForgottenAttendanceRules $rules) {}

    public function approve(AttendanceCorrection $correction, User $reviewer): AttendanceCorrectionOutcome
    {
        $employee = Employee::query()->whereKey($correction->employee_id)->firstOrFail();
        $requestedIn = $correction->requested_recorded_at;
        $requestedOut = $correction->requested_clock_out_at;
        $timezone = $correction->timezone;

        abort_if($requestedIn === null || $requestedOut === null || $timezone === null || $correction->work_type === null, 422, 'Data pengajuan lupa absen satu hari tidak lengkap.');

        $this->rules->assertFullDay($employee, $requestedIn, $requestedOut, $timezone, $correction->id);

        $attendanceDate = $requestedIn->copy()->setTimezone($timezone)->toDateString();

        $clockIn = AttendanceRecord::create([
            'employee_id' => $correction->employee_id,
            'session_anchor_id' => null,
            'attendance_correction_id' => $correction->id,
            'source' => AttendanceRecordSource::Correction,
            'type' => AttendanceType::ClockIn,
            'work_type' => $correction->work_type,
            'recorded_at' => $requestedIn,
            'captured_at' => null,
            'timezone' => $timezone,
            'timezone_source' => TimezoneSource::Correction,
            'attendance_date' => $attendanceDate,
            'latitude' => null,
            'longitude' => null,
            'accuracy_m' => null,
            'location_status' => GeoLocationStatus::Unavailable,
            'address_snapshot' => null,
            'selfie_path' => null,
            'notes' => 'Clock In dibuat melalui persetujuan koreksi absensi #'.$correction->id,
        ]);

        $clockIn->refresh();

        $clockOut = AttendanceRecord::create([
            'employee_id' => $correction->employee_id,
            'session_anchor_id' => $clockIn->id,
            'attendance_correction_id' => $correction->id,
            'source' => AttendanceRecordSource::Correction,
            'type' => AttendanceType::ClockOut,
            'work_type' => $clockIn->work_type,
            'recorded_at' => $requestedOut,
            'captured_at' => null,
            'timezone' => $timezone,
            'timezone_source' => TimezoneSource::Correction,
            'attendance_date' => $attendanceDate,
            'latitude' => null,
            'longitude' => null,
            'accuracy_m' => null,
            'location_status' => GeoLocationStatus::Unavailable,
            'address_snapshot' => null,
            'selfie_path' => null,
            'notes' => 'Clock Out dibuat melalui persetujuan koreksi absensi #'.$correction->id,
        ]);

        return new AttendanceCorrectionOutcome(anchor: $clockIn, generatedClockOut: $clockOut);
    }
}
