<?php

use App\Enums\AttendanceFindingStatus;
use App\Enums\AttendanceType;
use App\Enums\WorkType;
use App\Models\AttendanceFinding;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Support\Facades\Schedule;

function attendanceFindingCommandEmployee(): Employee
{
    $user = User::factory()->create();

    return Employee::query()->create(['user_id' => $user->id]);
}

it('detects open attendance sessions and remains idempotent when the command is repeated', function () {
    config(['attendance.open_session_threshold_hours' => 12]);

    $employee = attendanceFindingCommandEmployee();
    AttendanceRecord::query()->create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => now()->subHours(13),
        'timezone' => 'Asia/Makassar',
        'attendance_date' => now('Asia/Makassar')->subHours(13)->toDateString(),
    ]);

    $this->artisan('attendance:detect-findings')->assertExitCode(0);
    $this->artisan('attendance:detect-findings')->assertExitCode(0);

    expect(AttendanceFinding::query()->count())->toBe(1)
        ->and(AttendanceFinding::query()->sole()->status)->toBe(AttendanceFindingStatus::Open);
});

it('schedules attendance finding detection every five minutes without overlapping', function () {
    $event = collect(Schedule::events())->first(
        fn ($event) => str_contains((string) $event->command, 'attendance:detect-findings'),
    );

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('*/5 * * * *')
        ->and($event->withoutOverlapping)->toBeTrue();
});
