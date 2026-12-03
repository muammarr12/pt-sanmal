<?php

use App\Enums\AttendanceType;
use App\Enums\UserRole;
use App\Enums\WorkType;
use App\Models\AttendanceRecord;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\EmploymentPeriod;
use App\Models\User;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

it('returns Excel file download for daily attendance export under 10,000 rows', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

    $employee = Employee::query()->create([
        'user_id' => User::factory()->create()->id,
        'joined_at' => '2026-10-01',
    ]);

    EmploymentPeriod::create([
        'employee_id' => $employee->id,
        'started_at' => '2026-10-01',
        'ended_at' => null,
        'reason' => 'account_created',
    ]);

    AttendanceRecord::query()->create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => '2026-11-02 08:00:00',
        'timezone' => 'Asia/Makassar',
        'attendance_date' => '2026-11-02',
    ]);

    $response = $this->actingAs($admin)
        ->get(route('admin.rekap-harian.export', [
            'mode' => 'day',
            'date' => '2026-11-02',
        ]));

    $response->assertStatus(200);
    $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
});

it('caps daily attendance export at 10,000 rows', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

    // Create 334 employees, each with attendance records for all 30 days of November 2026
    // → 334 × 30 = 10,020 detail rows > 10,000 cap
    $employees = [];
    for ($e = 0; $e < 334; $e++) {
        $employee = Employee::query()->create([
            'user_id' => User::factory()->create()->id,
            'joined_at' => '2026-10-01',
        ]);
        EmploymentPeriod::create([
            'employee_id' => $employee->id,
            'started_at' => '2026-10-01',
            'ended_at' => null,
            'reason' => 'account_created',
        ]);
        $employees[] = $employee;
    }

    $date = Carbon::parse('2026-11-01');
    for ($day = 0; $day < 30; $day++) {
        $records = [];
        foreach ($employees as $employee) {
            $records[] = [
                'employee_id' => $employee->id,
                'type' => AttendanceType::ClockIn->value,
                'work_type' => WorkType::Office->value,
                'recorded_at' => $date->copy()->addDays($day)->setTime(8, 0, 0)->toDateTimeString(),
                'timezone' => 'Asia/Makassar',
                'attendance_date' => $date->copy()->addDays($day)->toDateString(),
            ];
        }
        AttendanceRecord::query()->insert($records);
    }

    $response = $this->actingAs($admin)
        ->get(route('admin.rekap-harian.export', [
            'mode' => 'month',
            'month' => '2026-11',
        ]));

    $response->assertStatus(422);
    $response->assertSee('Ekspor melebihi 10.000 baris');
});

it('excludes inactive employees from monthly daily recap export', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-01 08:00:00', 'Asia/Makassar'));

    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

    // Active employee — should appear in export
    $activeUser = User::factory()->create(['name' => 'Pegawai Aktif']);
    $activeUser->forceFill(['role' => UserRole::Employee, 'is_active' => true])->save();
    $activeEmployee = Employee::query()->create([
        'user_id' => $activeUser->id,
        'employee_number' => 'SM-0001',
        'joined_at' => '2026-10-01',
    ]);
    EmploymentPeriod::create([
        'employee_id' => $activeEmployee->id,
        'started_at' => '2026-10-01',
        'ended_at' => null,
        'reason' => 'account_created',
    ]);

    // Inactive employee — deactivated before the period, should NOT appear
    $inactiveUser = User::factory()->create(['name' => 'Pegawai Nonaktif']);
    $inactiveUser->forceFill(['role' => UserRole::Employee, 'is_active' => false])->save();
    $inactiveEmployee = Employee::query()->create([
        'user_id' => $inactiveUser->id,
        'employee_number' => 'SM-0002',
        'joined_at' => '2026-10-01',
    ]);
    EmploymentPeriod::create([
        'employee_id' => $inactiveEmployee->id,
        'started_at' => '2026-10-01',
        'ended_at' => '2026-10-15',
        'reason' => 'account_deactivated',
    ]);

    Carbon::setTestNow(Carbon::parse('2026-10-15 10:00:00', 'Asia/Makassar'));
    AuditLog::record(
        auditable: $inactiveUser,
        action: 'employee.updated',
        oldValues: ['is_active' => true],
        newValues: ['is_active' => false],
    );
    $inactiveUser->forceFill(['is_active' => false])->save();

    // Attendance records for both employees during the period
    AttendanceRecord::query()->create([
        'employee_id' => $activeEmployee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => '2026-11-02 08:00:00',
        'timezone' => 'Asia/Makassar',
        'attendance_date' => '2026-11-02',
    ]);
    AttendanceRecord::query()->create([
        'employee_id' => $inactiveEmployee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => '2026-11-02 08:00:00',
        'timezone' => 'Asia/Makassar',
        'attendance_date' => '2026-11-02',
    ]);

    Carbon::setTestNow();

    $response = $this->actingAs($admin)
        ->get(route('admin.rekap-harian.export', [
            'mode' => 'month',
            'month' => '2026-11',
        ]));

    $response->assertStatus(200);

    /** @var BinaryFileResponse $base */
    $base = $response->baseResponse;
    $spreadsheet = IOFactory::load($base->getFile()->getPathname());
    $payroll = $spreadsheet->getSheetByName('RekapPegawai');

    // Only header row + 1 active employee (inactive employee excluded)
    expect($payroll->getHighestRow())->toBe(2)
        ->and($payroll->getCell('B2')->getValue())->toBe($activeEmployee->employee_number);
});
