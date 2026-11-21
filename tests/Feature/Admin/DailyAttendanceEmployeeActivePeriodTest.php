<?php

use App\Enums\UserRole;
use App\Exceptions\HistoricalEmployeeRosterDataGap;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\User;
use App\Services\Employee\EmployeeActivePeriodService;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;

afterEach(function (): void {
    Carbon::setTestNow();
    Date::useDefault();
});

function historicalRosterEmployee(string $name = 'Pegawai Historis', UserRole $role = UserRole::Employee): Employee
{
    Carbon::setTestNow(Carbon::parse('2026-11-01 08:00:00', 'Asia/Makassar'));

    $user = User::factory()->create(['name' => $name]);
    $user->forceFill(['role' => $role, 'is_active' => true])->save();

    return Employee::query()->create([
        'user_id' => $user->id,
        'joined_at' => '2026-11-01',
    ]);
}

function recordActiveTransition(User $user, bool $old, bool $new, string $at): void
{
    Carbon::setTestNow(Carbon::parse($at, 'Asia/Makassar'));

    AuditLog::record(
        auditable: $user,
        action: $user->role === UserRole::Admin ? 'admin.updated' : 'employee.updated',
        oldValues: ['is_active' => $old],
        newValues: ['is_active' => $new],
    );

    $user->forceFill(['is_active' => $new])->save();
}

it('includes an employee on the deactivation date but excludes them from the following day', function () {
    $employee = historicalRosterEmployee();

    recordActiveTransition($employee->user, true, false, '2026-11-05 15:00:00');

    $service = app(EmployeeActivePeriodService::class);

    expect($service->activeEmployeeIdsForDate(collect([$employee]), '2026-11-05'))->toBe([$employee->id])
        ->and($service->activeEmployeeIdsForDate(collect([$employee]), '2026-11-06'))->toBe([]);
});

it('includes an employee again starting on the reactivation date', function () {
    $employee = historicalRosterEmployee();

    recordActiveTransition($employee->user, true, false, '2026-11-05 15:00:00');
    recordActiveTransition($employee->user, false, true, '2026-11-10 09:00:00');

    $service = app(EmployeeActivePeriodService::class);

    expect($service->activeEmployeeIdsForDate(collect([$employee]), '2026-11-09'))->toBe([])
        ->and($service->activeEmployeeIdsForDate(collect([$employee]), '2026-11-10'))->toBe([$employee->id]);
});

it('supports multiple active and inactive periods for one employee', function () {
    $employee = historicalRosterEmployee();

    recordActiveTransition($employee->user, true, false, '2026-11-05 15:00:00');
    recordActiveTransition($employee->user, false, true, '2026-11-10 09:00:00');
    recordActiveTransition($employee->user, true, false, '2026-11-15 17:00:00');

    $service = app(EmployeeActivePeriodService::class);
    $employees = collect([$employee]);

    expect($service->activeEmployeeIdsForDate($employees, '2026-11-04'))->toBe([$employee->id])
        ->and($service->activeEmployeeIdsForDate($employees, '2026-11-07'))->toBe([])
        ->and($service->activeEmployeeIdsForDate($employees, '2026-11-12'))->toBe([$employee->id])
        ->and($service->activeEmployeeIdsForDate($employees, '2026-11-16'))->toBe([]);
});

it('ignores profile audit entries when the active state did not change', function () {
    $employee = historicalRosterEmployee();

    Carbon::setTestNow(Carbon::parse('2026-11-05 15:00:00', 'Asia/Makassar'));
    AuditLog::record(
        auditable: $employee->user,
        action: 'employee.updated',
        oldValues: ['is_active' => true, 'name' => 'Nama Lama'],
        newValues: ['is_active' => true, 'name' => 'Nama Baru'],
    );

    $service = app(EmployeeActivePeriodService::class);

    expect($service->activeEmployeeIdsForDate(collect([$employee]), '2026-11-06'))->toBe([$employee->id]);
});

it('uses the WITA calendar date for UTC audit timestamps', function () {
    $employee = historicalRosterEmployee();

    recordActiveTransition($employee->user, true, false, '2026-11-05 16:30:00 UTC');

    $service = app(EmployeeActivePeriodService::class);

    expect($service->activeEmployeeIdsForDate(collect([$employee]), '2026-11-05'))->toBe([$employee->id])
        ->and($service->activeEmployeeIdsForDate(collect([$employee]), '2026-11-06'))->toBe([$employee->id])
        ->and($service->activeEmployeeIdsForDate(collect([$employee]), '2026-11-07'))->toBe([]);
});

it('does not include an employee before the joined date', function () {
    $employee = historicalRosterEmployee();

    $service = app(EmployeeActivePeriodService::class);

    expect($service->activeEmployeeIdsForDate(collect([$employee]), '2026-10-31'))->toBe([]);
});

it('uses the joined date when the account was created later', function () {
    $employee = historicalRosterEmployee();
    $employee->update(['joined_at' => '2026-10-20']);

    $service = app(EmployeeActivePeriodService::class);

    expect($service->activeEmployeeIdsForDate(collect([$employee]), '2026-10-25'))
        ->toBe([$employee->id]);
});

it('does not use email verification as an employee roster condition', function () {
    $employee = historicalRosterEmployee();
    $employee->user->forceFill(['email_verified_at' => null])->save();

    $service = app(EmployeeActivePeriodService::class);

    expect($service->activeEmployeeIdsForDate(collect([$employee]), '2026-11-06'))->toBe([$employee->id]);
});

it('does not introduce a role filter for employee records linked to admin accounts', function () {
    $employee = historicalRosterEmployee('Staf Administrasi', UserRole::Admin);

    $service = app(EmployeeActivePeriodService::class);

    expect($service->activeEmployeeIdsForDate(collect([$employee]), '2026-11-06'))->toBe([$employee->id]);
});

it('accepts immutable Eloquent creation timestamps when reconstructing the historical roster', function () {
    $employee = historicalRosterEmployee();

    Date::use(CarbonImmutable::class);

    expect($employee->user->fresh()->created_at)->toBeInstanceOf(CarbonImmutable::class);

    $service = app(EmployeeActivePeriodService::class);

    expect($service->activeEmployeeIdsForDate(collect([$employee]), '2026-11-06'))
        ->toBe([$employee->id]);
});

it('accepts immutable audit timestamps when reconstructing the historical roster', function () {
    $employee = historicalRosterEmployee();

    Date::use(CarbonImmutable::class);
    recordActiveTransition($employee->user, true, false, '2026-11-05 15:00:00');

    expect(AuditLog::query()->firstOrFail()->created_at)->toBeInstanceOf(CarbonImmutable::class);

    $service = app(EmployeeActivePeriodService::class);

    expect($service->activeEmployeeIdsForDate(collect([$employee]), '2026-11-05'))->toBe([$employee->id])
        ->and($service->activeEmployeeIdsForDate(collect([$employee]), '2026-11-06'))->toBe([]);
});

it('reports a data gap for an inactive account without transition history', function () {
    $employee = historicalRosterEmployee();
    $employee->user->forceFill(['is_active' => false])->save();

    $service = app(EmployeeActivePeriodService::class);

    expect(fn () => $service->activeEmployeeIdsForDate(collect([$employee]), '2026-11-06'))
        ->toThrow(HistoricalEmployeeRosterDataGap::class);
});

it('does not modify audit history while resolving an employee roster', function () {
    $employee = historicalRosterEmployee();

    recordActiveTransition($employee->user, true, false, '2026-11-05 15:00:00');
    $auditCount = AuditLog::query()->count();
    $audit = AuditLog::query()->firstOrFail()->toArray();

    app(EmployeeActivePeriodService::class)->activeEmployeeIdsForDate(collect([$employee]), '2026-11-05');

    expect(AuditLog::query()->count())->toBe($auditCount)
        ->and(AuditLog::query()->firstOrFail()->toArray())->toBe($audit);
});
