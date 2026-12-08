<?php

use App\Enums\AttendanceType;
use App\Enums\UserRole;
use App\Enums\WorkType;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\EmploymentPeriod;
use App\Models\User;
use Carbon\Carbon;

it('caps admin attendance export at 10,000 rows', function () {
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

    // Seed 10,002 clock-in records on consecutive days to exceed 10k row cap
    $from = Carbon::parse('2026-11-01');
    $to = $from->copy()->addDays(10001);
    $date = $from->copy();
    $records = [];
    for ($i = 0; $i < 10002; $i++) {
        $records[] = [
            'employee_id' => $employee->id,
            'type' => AttendanceType::ClockIn->value,
            'work_type' => WorkType::Office->value,
            'recorded_at' => $date->copy()->addDays($i)->setTime(8, 0, 0)->toDateTimeString(),
            'timezone' => 'Asia/Makassar',
            'attendance_date' => $date->copy()->addDays($i)->toDateString(),
        ];
        if (count($records) === 500) {
            AttendanceRecord::query()->insert($records);
            $records = [];
        }
    }
    if ($records) {
        AttendanceRecord::query()->insert($records);
    }

    $response = $this->actingAs($admin)
        ->get(route('admin.rekap-harian.export', [
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
        ]));

    $response->assertStatus(422);
    $response->assertSee('Export melebihi 10.000 baris');
});

it('returns Excel file download when attendance export is under 10,000 rows', function () {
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
            'from' => '2026-11-01',
            'to' => '2026-11-30',
        ]));

    $response->assertStatus(200);
    $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
});
