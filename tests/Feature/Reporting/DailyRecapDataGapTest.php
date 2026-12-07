<?php

use App\Enums\UserRole;
use App\Models\Employee;
use App\Models\EmploymentPeriod;
use App\Models\User;
use App\Services\Reporting\DailyAttendanceReportQueryService;
use Carbon\Carbon;

afterEach(function (): void {
    Carbon::setTestNow();
});

function dataGapEmployee(string $name): Employee
{
    $user = User::factory()->create(['name' => $name]);
    $user->forceFill(['role' => UserRole::Employee, 'is_active' => true])->save();

    return Employee::query()->create(['user_id' => $user->id, 'joined_at' => null]);
}

function validEmployee(string $name): Employee
{
    $user = User::factory()->create(['name' => $name]);
    $user->forceFill(['role' => UserRole::Employee, 'is_active' => true])->save();

    $employee = Employee::query()->create(['user_id' => $user->id, 'joined_at' => '2026-10-01']);
    EmploymentPeriod::create([
        'employee_id' => $employee->id,
        'started_at' => '2026-10-01',
        'ended_at' => null,
        'reason' => 'account_created',
    ]);

    return $employee;
}

it('rekap harian tidak gagal ketika satu pegawai joined_at kosong', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

    dataGapEmployee('Pegawai Data Gap');
    validEmployee('Pegawai Valid');

    Carbon::setTestNow(Carbon::parse('2026-11-10 08:00:00', 'Asia/Makassar'));

    $this->actingAs($admin);

    $report = app(DailyAttendanceReportQueryService::class)->build('2026-11-10');

    $employeeNames = collect($report['rows'])->pluck('employee.user.name')->all();

    $this->assertNotContains('Pegawai Data Gap', $employeeNames);
    $this->assertContains('Pegawai Valid', $employeeNames);
});
