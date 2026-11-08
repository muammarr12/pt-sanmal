<?php

use App\Actions\RecordAttendance;
use App\Enums\AttendanceFindingStatus;
use App\Enums\AttendanceType;
use App\Enums\OvertimeApprovalStatus;
use App\Enums\OvertimeState;
use App\Enums\WorkType;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceFinding;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\OvertimeRequest;
use App\Models\User;
use App\Services\AttendanceFindingDetector;
use Carbon\CarbonImmutable;

function detectorEmployee(): Employee
{
    $user = User::factory()->create();

    return Employee::query()->create(['user_id' => $user->id]);
}

function detectorOpenSession(Employee $employee, string $recordedAt = '2026-11-08 00:00:00'): AttendanceRecord
{
    return AttendanceRecord::query()->create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => $recordedAt,
        'timezone' => 'Asia/Makassar',
        'attendance_date' => '2026-11-08',
    ]);
}

beforeEach(function () {
    config(['attendance.open_session_threshold_hours' => 12]);
});

it('does not flag an open session before the configured threshold', function () {
    $employee = detectorEmployee();
    detectorOpenSession($employee);

    $detector = app(AttendanceFindingDetector::class);
    $now = CarbonImmutable::parse('2026-11-08 19:59:00', 'Asia/Makassar');

    expect($detector->detectOpenSessions($now))->toBe(0)
        ->and(AttendanceFinding::query()->count())->toBe(0);
});

it('does not flag a session at exactly the configured threshold', function () {
    $employee = detectorEmployee();
    detectorOpenSession($employee);

    $detector = app(AttendanceFindingDetector::class);
    $now = CarbonImmutable::parse('2026-11-08 20:00:00', 'Asia/Makassar');

    expect($detector->detectOpenSessions($now))->toBe(0)
        ->and(AttendanceFinding::query()->count())->toBe(0);
});

it('creates one finding for an open session beyond the threshold and preserves review state on repeat detection', function () {
    $employee = detectorEmployee();
    $session = detectorOpenSession($employee);
    $detector = app(AttendanceFindingDetector::class);
    $now = CarbonImmutable::parse('2026-11-08 20:01:00', 'Asia/Makassar');

    expect($detector->detectOpenSessions($now))->toBe(1);

    $finding = AttendanceFinding::query()->sole();
    expect($finding->status)->toBe(AttendanceFindingStatus::Open)
        ->and($finding->session_anchor_id)->toBe($session->id)
        ->and($finding->snapshot['duration_minutes'])->toBe(721);

    $finding->update(['status' => AttendanceFindingStatus::InReview]);

    expect($detector->detectOpenSessions($now->addMinute()))->toBe(1)
        ->and(AttendanceFinding::query()->count())->toBe(1)
        ->and($finding->fresh()->status)->toBe(AttendanceFindingStatus::InReview)
        ->and($finding->fresh()->first_detected_at->equalTo($finding->first_detected_at))->toBeTrue();
});

it('uses the approved effective clock-in time without changing the original attendance evidence', function () {
    $employee = detectorEmployee();
    $session = detectorOpenSession($employee);
    AttendanceCorrection::query()->create([
        'employee_id' => $employee->id,
        'attendance_record_id' => $session->id,
        'session_anchor_id' => $session->id,
        'requested_type' => 'clock_in',
        'requested_recorded_at' => '2026-11-08 01:00:00',
        'attendance_date' => '2026-11-08',
        'reason' => 'Koreksi waktu masuk',
        'status' => 'approved',
        'reviewed_at' => '2026-11-08 01:05:00',
    ]);

    $originalRecordedAt = $session->fresh()->recorded_at->toDateTimeString();
    $detector = app(AttendanceFindingDetector::class);
    $now = CarbonImmutable::parse('2026-11-08 21:01:00', 'Asia/Makassar');

    expect($detector->detectOpenSessions($now))->toBe(1)
        ->and(AttendanceFinding::query()->sole()->snapshot['duration_minutes'])->toBe(721)
        ->and($session->fresh()->recorded_at->toDateTimeString())->toBe($originalRecordedAt);
});

it('includes the existing overtime approval and lifecycle state as context without suppressing the finding', function () {
    $employee = detectorEmployee();
    $session = detectorOpenSession($employee);

    OvertimeRequest::query()->create([
        'employee_id' => $employee->id,
        'session_date' => '2026-11-08',
        'clock_in_record_id' => $session->id,
        'reason' => 'Penyelesaian pekerjaan',
        'scheduled_start_at' => '2026-11-08 12:00:00',
        'scheduled_end_at' => '2026-11-08 14:00:00',
        'timezone' => 'Asia/Makassar',
        'state' => OvertimeState::Scheduled,
        'approval_status' => OvertimeApprovalStatus::Pending,
    ]);

    $detector = app(AttendanceFindingDetector::class);
    $now = CarbonImmutable::parse('2026-11-08 20:01:00', 'Asia/Makassar');

    expect($detector->detectOpenSessions($now))->toBe(1)
        ->and(AttendanceFinding::query()->sole()->snapshot['overtime']['state'])->toBe(OvertimeState::Scheduled->value)
        ->and(AttendanceFinding::query()->sole()->snapshot['overtime']['approval_status'])->toBe(OvertimeApprovalStatus::Pending->value);
});

it('does not detect a session that already has a clock-out event', function () {
    $employee = detectorEmployee();
    $session = detectorOpenSession($employee);

    AttendanceRecord::query()->create([
        'employee_id' => $employee->id,
        'session_anchor_id' => $session->id,
        'type' => AttendanceType::ClockOut,
        'work_type' => WorkType::Office,
        'recorded_at' => '2026-11-08 13:00:00',
        'timezone' => 'Asia/Makassar',
        'attendance_date' => '2026-11-08',
    ]);

    $detector = app(AttendanceFindingDetector::class);
    $now = CarbonImmutable::parse('2026-11-08 20:01:00', 'Asia/Makassar');

    expect($detector->detectOpenSessions($now))->toBe(0)
        ->and(AttendanceFinding::query()->count())->toBe(0);
});
