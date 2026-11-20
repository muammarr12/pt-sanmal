<?php

use App\Enums\AttendanceType;
use App\Enums\WorkType;
use App\Models\AttendanceFinding;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\User;
use App\Services\Attendance\AttendanceFindingDetector;
use Carbon\CarbonImmutable;

it('uses the session timezone and effective local date when an open session crosses midnight', function () {
    config(['attendance.open_session_threshold_hours' => 12]);

    $user = User::factory()->create();
    $employee = Employee::query()->create(['user_id' => $user->id]);
    $session = AttendanceRecord::query()->create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => '2026-11-08 13:00:00',
        'timezone' => 'Asia/Makassar',
        'attendance_date' => '2026-11-08',
    ]);

    $detector = app(AttendanceFindingDetector::class);
    $now = CarbonImmutable::parse('2026-11-09 09:01:00', 'Asia/Makassar');

    expect($detector->detectOpenSessions($now))->toBe(1);

    $finding = AttendanceFinding::query()->sole();

    expect($finding->session_anchor_id)->toBe($session->id)
        ->and($finding->context_date->toDateString())->toBe('2026-11-08')
        ->and($finding->snapshot['timezone'])->toBe('Asia/Makassar')
        ->and($finding->snapshot['duration_minutes'])->toBe(721)
        ->and($finding->snapshot['effective_clock_in_at'])->toBe('2026-11-08T21:00:00+08:00');
});
