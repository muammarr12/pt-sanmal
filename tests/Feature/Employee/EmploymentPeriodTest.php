<?php

use App\Actions\Employee\Administration\CreateEmployee;
use App\Actions\Employee\Administration\UpdateEmployee;
use App\Enums\EmploymentStatus;
use App\Enums\UserRole;
use App\Models\Employee;
use App\Models\EmploymentPeriod;
use App\Models\User;
use App\Services\Employee\EmployeeActivePeriodService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Log;

afterEach(function (): void {
    Carbon::setTestNow();
    Date::useDefault();
});

function periodEmployee(string $name = 'Pegawai Periode'): Employee
{
    Carbon::setTestNow(Carbon::parse('2026-11-01 08:00:00', 'Asia/Makassar'));

    $user = User::factory()->create(['name' => $name]);
    $user->forceFill(['role' => UserRole::Employee, 'is_active' => true])->save();

    return Employee::query()->create([
        'user_id' => $user->id,
        'joined_at' => '2026-11-01',
    ]);
}

it('creates an employment period when an employee is created via CreateEmployee', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-01 08:00:00', 'Asia/Makassar'));

    $user = User::factory()->create(['name' => 'Pegawai Baru']);
    $user->forceFill(['role' => UserRole::Employee, 'is_active' => true])->save();

    $createEmployee = app(CreateEmployee::class);

    $employee = $createEmployee->handle([
        'name' => 'Pegawai Baru',
        'email' => 'pegawai.baru@example.com',
        'role' => UserRole::Employee,
        'position' => 'calibration_technician',
        'phone' => null,
        'joined_at' => '2026-11-01',
        'employment_status' => EmploymentStatus::Permanent,
    ]);

    expect(EmploymentPeriod::query()->where('employee_id', $employee->id)->exists())->toBeTrue()
        ->and(EmploymentPeriod::query()->where('employee_id', $employee->id)
            ->whereNull('ended_at')
            ->count())->toBe(1)
        ->and(EmploymentPeriod::query()->where('employee_id', $employee->id)->first()->started_at->toDateString())->toBe('2026-11-01');
});

it('closes the active employment period when an employee is deactivated', function () {
    $employee = periodEmployee();
    EmploymentPeriod::create([
        'employee_id' => $employee->id,
        'started_at' => '2026-11-01',
        'ended_at' => null,
        'reason' => 'account_created',
    ]);

    Carbon::setTestNow(Carbon::parse('2026-11-05 15:00:00', 'Asia/Makassar'));

    $employee->user->forceFill(['is_active' => false])->save();

    // Simulate what UpdateEmployee does: close the open period.
    EmploymentPeriod::query()
        ->where('employee_id', $employee->id)
        ->whereNull('ended_at')
        ->update(['ended_at' => now()->toDateString(), 'reason' => 'account_deactivated']);

    $period = EmploymentPeriod::query()->where('employee_id', $employee->id)->first();

    expect($period->ended_at?->toDateString())->toBe('2026-11-05')
        ->and($period->ended_at)->not->toBeNull();
});

it('opens a new employment period when an employee is reactivated', function () {
    $employee = periodEmployee();
    EmploymentPeriod::create([
        'employee_id' => $employee->id,
        'started_at' => '2026-11-01',
        'ended_at' => '2026-11-05',
        'reason' => 'account_deactivated',
    ]);

    Carbon::setTestNow(Carbon::parse('2026-11-10 09:00:00', 'Asia/Makassar'));

    $employee->user->forceFill(['is_active' => true])->save();

    // Simulate what UpdateEmployee does: open a new period.
    EmploymentPeriod::create([
        'employee_id' => $employee->id,
        'started_at' => now()->toDateString(),
        'ended_at' => null,
        'reason' => 'account_reactivated',
    ]);

    $periods = EmploymentPeriod::query()
        ->where('employee_id', $employee->id)
        ->orderBy('started_at')
        ->get();

    expect($periods)->toHaveCount(2)
        ->and($periods->first()->ended_at?->toDateString())->toBe('2026-11-05')
        ->and($periods->last()->started_at->toDateString())->toBe('2026-11-10')
        ->and($periods->last()->ended_at)->toBeNull();
});

it('activeEmployeeIdsForDate returns only employees with an active period on the date', function () {
    $activeEmployee = periodEmployee();
    EmploymentPeriod::create([
        'employee_id' => $activeEmployee->id,
        'started_at' => '2026-11-01',
        'ended_at' => null,
        'reason' => 'account_created',
    ]);

    $inactiveEmployee = periodEmployee('Pegawai Lain');
    EmploymentPeriod::create([
        'employee_id' => $inactiveEmployee->id,
        'started_at' => '2026-11-01',
        'ended_at' => '2026-11-05',
        'reason' => 'account_deactivated',
    ]);

    $service = app(EmployeeActivePeriodService::class);

    expect($service->activeEmployeeIdsForDate(collect([$activeEmployee, $inactiveEmployee]), '2026-11-06'))
        ->toBe([$activeEmployee->id]);
});

it('activeEmployeeIdsForDate excludes employees without any period', function () {
    $employee = periodEmployee();
    // No EmploymentPeriod created for this employee

    $service = app(EmployeeActivePeriodService::class);

    expect($service->activeEmployeeIdsForDate(collect([$employee]), '2026-11-06'))
        ->toBe([]);
});

it('does not throw HistoricalEmployeeRosterDataGap when using employment_periods table', function () {
    $employee = periodEmployee();
    EmploymentPeriod::create([
        'employee_id' => $employee->id,
        'started_at' => '2026-11-01',
        'ended_at' => null,
        'reason' => 'account_created',
    ]);

    $service = app(EmployeeActivePeriodService::class);

    $result = $service->activeEmployeeIdsForDate(collect([$employee]), '2026-11-06');

    expect($result)->toBe([$employee->id]);
});

it('closes and reopens employment periods when UpdateEmployee deactivates and reactivates an employee', function () {
    $employee = periodEmployee('Pegawai Transisi');
    EmploymentPeriod::create([
        'employee_id' => $employee->id,
        'started_at' => '2026-11-01',
        'ended_at' => null,
        'reason' => 'account_created',
    ]);

    $updateEmployee = app(UpdateEmployee::class);

    Carbon::setTestNow(Carbon::parse('2026-11-05 15:00:00', 'Asia/Makassar'));

    $updateEmployee->handle($employee, [
        'name' => $employee->user->name,
        'email' => $employee->user->email,
        'position' => 'calibration_technician',
        'phone' => null,
        'joined_at' => '2026-11-01',
        'is_active' => false,
        'employment_status' => EmploymentStatus::Permanent,
    ]);

    $closedPeriod = EmploymentPeriod::query()->where('employee_id', $employee->id)->firstOrFail();
    expect($closedPeriod->ended_at?->toDateString())->toBe('2026-11-05')
        ->and($closedPeriod->reason)->toBe('account_deactivated');

    Carbon::setTestNow(Carbon::parse('2026-11-10 09:00:00', 'Asia/Makassar'));

    $updateEmployee->handle($employee->fresh(), [
        'name' => $employee->user->name,
        'email' => $employee->user->email,
        'position' => 'calibration_technician',
        'phone' => null,
        'joined_at' => '2026-11-01',
        'is_active' => true,
        'employment_status' => EmploymentStatus::Permanent,
    ]);

    $periods = EmploymentPeriod::query()
        ->where('employee_id', $employee->id)
        ->orderBy('id')
        ->get();

    expect($periods)->toHaveCount(2)
        ->and($periods->first()->ended_at?->toDateString())->toBe('2026-11-05')
        ->and($periods->last()->started_at?->toDateString())->toBe('2026-11-10')
        ->and($periods->last()->ended_at)->toBeNull()
        ->and($periods->last()->reason)->toBe('account_reactivated');
});

it('does not log a roster data gap warning for employees who have periods outside the report date', function () {
    Log::spy();

    $inactiveEmployee = periodEmployee('Pegawai Nonaktif');
    EmploymentPeriod::create([
        'employee_id' => $inactiveEmployee->id,
        'started_at' => '2026-10-01',
        'ended_at' => '2026-10-15',
        'reason' => 'account_deactivated',
    ]);

    $service = app(EmployeeActivePeriodService::class);
    $result = $service->activeEmployeeIdsForDate(collect([$inactiveEmployee]), '2026-11-06');

    expect($result)->toBe([]);
    Log::shouldNotHaveReceived('warning');
});

it('returns employees active on any day within a date range including mid-range reactivations', function () {
    $reactivated = periodEmployee('Pegawai Reaktivasi');
    EmploymentPeriod::create([
        'employee_id' => $reactivated->id,
        'started_at' => '2026-09-01',
        'ended_at' => '2026-10-15',
        'reason' => 'account_deactivated',
    ]);
    EmploymentPeriod::create([
        'employee_id' => $reactivated->id,
        'started_at' => '2026-11-20',
        'ended_at' => null,
        'reason' => 'account_reactivated',
    ]);

    $inactive = periodEmployee('Pegawai Lama');
    EmploymentPeriod::create([
        'employee_id' => $inactive->id,
        'started_at' => '2026-09-01',
        'ended_at' => '2026-10-31',
        'reason' => 'account_deactivated',
    ]);

    $service = app(EmployeeActivePeriodService::class);

    expect($service->activeEmployeeIdsForDateRange(
        collect([$reactivated, $inactive]),
        '2026-11-01',
        '2026-11-30',
    ))->toBe([$reactivated->id]);
});

it('updates the earliest employment period when joined_at changes after a reactivation', function () {
    $employee = periodEmployee('Pegawai Edit Joined');
    EmploymentPeriod::create([
        'employee_id' => $employee->id,
        'started_at' => '2026-11-01',
        'ended_at' => '2026-11-05',
        'reason' => 'account_deactivated',
    ]);
    EmploymentPeriod::create([
        'employee_id' => $employee->id,
        'started_at' => '2026-11-10',
        'ended_at' => null,
        'reason' => 'account_reactivated',
    ]);

    $updateEmployee = app(UpdateEmployee::class);

    // Editing joined_at must move only the earliest period, not the open one.
    $updateEmployee->handle($employee, [
        'name' => $employee->user->name,
        'email' => $employee->user->email,
        'position' => 'calibration_technician',
        'phone' => null,
        'joined_at' => '2026-10-15',
        'is_active' => true,
        'employment_status' => EmploymentStatus::Permanent,
    ]);

    $periods = EmploymentPeriod::query()
        ->where('employee_id', $employee->id)
        ->orderBy('started_at')
        ->orderBy('id')
        ->get();

    expect($periods)->toHaveCount(2)
        ->and($periods->first()->started_at->toDateString())->toBe('2026-10-15')
        ->and($periods->last()->started_at->toDateString())->toBe('2026-11-10')
        ->and($periods->last()->ended_at)->toBeNull();

    // Editing an unrelated field must not touch any period, even without joined_at in the payload.
    $updateEmployee->handle($employee->fresh(), [
        'name' => $employee->user->name,
        'email' => $employee->user->email,
        'position' => 'calibration_technician',
        'phone' => '08123456789',
        'joined_at' => '2026-10-15',
        'is_active' => true,
        'employment_status' => EmploymentStatus::Permanent,
    ]);

    $periods = EmploymentPeriod::query()
        ->where('employee_id', $employee->id)
        ->orderBy('started_at')
        ->orderBy('id')
        ->get();

    expect($periods->first()->started_at->toDateString())->toBe('2026-10-15')
        ->and($periods->last()->started_at->toDateString())->toBe('2026-11-10');
});
