<?php

use App\Enums\AttendanceType;
use App\Enums\DailyAttendanceStatus;
use App\Enums\UserRole;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceFinding;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\EmployeeAccountActivation;
use App\Models\EmployeeAccountCredential;
use App\Models\EmploymentPeriod;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\OvertimeRequest;
use App\Models\PasswordResetRequest;
use App\Models\User;
use App\Services\Employee\EmployeeActivePeriodService;
use Database\Seeders\DemoDataSeeder;

it('seeds twenty five employees, three admins, and realistic linked demo data idempotently', function () {
    $this->seed(DemoDataSeeder::class);

    $activeEmployeeIds = app(EmployeeActivePeriodService::class)->activeEmployeeIdsForDate(
        Employee::query()->get(),
        now(config('sanmal.reporting_timezone'))->addDay()->toDateString(),
    );

    expect($activeEmployeeIds)->not->toContain(
        Employee::query()->where('employee_number', 'EMP-021')->value('id'),
    )->and($activeEmployeeIds)->toContain(
        Employee::query()->where('employee_number', 'EMP-001')->value('id'),
    );

    expect(User::query()->where('role', UserRole::Employee)->count())->toBe(25)
        ->and(User::query()->where('role', UserRole::Admin)->count())->toBe(3)
        ->and(Employee::query()->count())->toBe(28)
        ->and(EmploymentPeriod::query()->count())->toBe(28)
        ->and(PasswordResetRequest::query()->count())->toBe(5)
        ->and(AttendanceFinding::query()->count())->toBe(4)
        ->and(EmployeeAccountActivation::query()->count())->toBe(1)
        ->and(EmployeeAccountCredential::query()->count())->toBe(1)
        ->and(AttendanceCorrection::query()->count())->toBe(7)
        ->and(LeaveRequest::query()->count())->toBe(14)
        ->and(OvertimeRequest::query()->count())->toBe(12);

    $clockInCount = AttendanceRecord::query()
        ->where('type', AttendanceType::ClockIn)
        ->count();
    $clockOutCount = AttendanceRecord::query()
        ->where('type', AttendanceType::ClockOut)
        ->count();

    $clockOutsWithoutSessionAnchor = AttendanceRecord::query()
        ->where('type', AttendanceType::ClockOut)
        ->whereNull('session_anchor_id')
        ->count();

    expect($clockInCount)->toBeGreaterThan(2000)
        ->and($clockOutCount)->toBeGreaterThan(2000)
        ->and($clockInCount)->toBeGreaterThanOrEqual($clockOutCount)
        ->and($clockOutsWithoutSessionAnchor)->toBe(0)
        ->and(AttendanceRecord::query()->whereDate('attendance_date', '<', '2026-08-01')->count())->toBe(0)
        ->and(AttendanceRecord::query()->whereDate('attendance_date', '>', '2026-12-04')->count())->toBe(0)
        ->and(AttendanceRecord::query()->whereDate('attendance_date', '2026-12-04')->exists())->toBeTrue();

    $recordCount = AttendanceRecord::query()->count();

    $this->seed(DemoDataSeeder::class);

    expect(User::query()->where('role', UserRole::Employee)->count())->toBe(25)
        ->and(User::query()->where('role', UserRole::Admin)->count())->toBe(3)
        ->and(AttendanceRecord::query()->count())->toBe($recordCount);
});

it('does not create demo employees outside the local environment', function () {
    app()->instance('env', 'production');

    $this->seed(DemoDataSeeder::class);

    expect(User::query()->where('role', UserRole::Employee)->count())->toBe(0);
});

it('seeds default leave types idempotently via DatabaseSeeder in production without demo users', function () {
    app()->instance('env', 'production');

    $this->artisan('db:seed', ['--force' => true])->assertSuccessful();
    $this->artisan('db:seed', ['--force' => true])->assertSuccessful();

    expect(User::query()->count())->toBe(0)
        ->and(LeaveType::query()->count())->toBe(3)
        ->and(LeaveType::query()->where('code', 'izin')->first()?->daily_status)->toBe(DailyAttendanceStatus::Permission)
        ->and(LeaveType::query()->where('code', 'sakit')->first()?->daily_status)->toBe(DailyAttendanceStatus::Sick)
        ->and(LeaveType::query()->where('code', 'cuti')->first()?->daily_status)->toBe(DailyAttendanceStatus::Leave);
});
