<?php

use App\Enums\AttendanceFindingPriority;
use App\Enums\AttendanceFindingStatus;
use App\Enums\AttendanceType;
use App\Enums\WorkType;
use App\Models\AttendanceFinding;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Database\QueryException;

function attendanceFindingEmployee(): Employee
{
    $user = User::factory()->create();

    return Employee::query()->create(['user_id' => $user->id]);
}

function attendanceFindingSession(Employee $employee): AttendanceRecord
{
    return AttendanceRecord::query()->create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => '2026-11-08 00:00:00',
        'timezone' => 'Asia/Makassar',
        'attendance_date' => '2026-11-08',
    ]);
}

it('persists an attendance finding with its source session and typed metadata', function () {
    $employee = attendanceFindingEmployee();
    $session = attendanceFindingSession($employee);

    $finding = AttendanceFinding::query()->create([
        'employee_id' => $employee->id,
        'session_anchor_id' => $session->id,
        'rule_key' => 'open_session_too_long',
        'rule_version' => 1,
        'context_date' => '2026-11-08',
        'priority' => AttendanceFindingPriority::Normal,
        'status' => AttendanceFindingStatus::Open,
        'first_detected_at' => '2026-11-08 12:01:00',
        'last_detected_at' => '2026-11-08 12:01:00',
        'snapshot' => ['duration_minutes' => 721, 'timezone' => 'Asia/Makassar'],
    ]);

    expect($finding->employee->is($employee))->toBeTrue()
        ->and($finding->sessionAnchor->is($session))->toBeTrue()
        ->and($finding->priority)->toBe(AttendanceFindingPriority::Normal)
        ->and($finding->status)->toBe(AttendanceFindingStatus::Open)
        ->and($finding->context_date->toDateString())->toBe('2026-11-08')
        ->and($finding->snapshot)->toBe(['duration_minutes' => 721, 'timezone' => 'Asia/Makassar'])
        ->and($finding->first_detected_at->toDateTimeString())->toBe('2026-11-08 12:01:00')
        ->and($finding->last_detected_at->toDateTimeString())->toBe('2026-11-08 12:01:00');
});

it('prevents duplicate findings for the same rule and source session', function () {
    $employee = attendanceFindingEmployee();
    $session = attendanceFindingSession($employee);

    $attributes = [
        'employee_id' => $employee->id,
        'session_anchor_id' => $session->id,
        'rule_key' => 'open_session_too_long',
        'rule_version' => 1,
        'context_date' => '2026-11-08',
        'priority' => AttendanceFindingPriority::Normal,
        'status' => AttendanceFindingStatus::Open,
        'first_detected_at' => now(),
        'last_detected_at' => now(),
        'snapshot' => ['duration_minutes' => 721],
    ];

    AttendanceFinding::query()->create($attributes);

    expect(fn () => AttendanceFinding::query()->create($attributes))
        ->toThrow(QueryException::class);
});
