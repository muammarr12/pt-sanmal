<?php

use App\Enums\AttendanceType;
use App\Enums\UserRole;
use App\Enums\WorkType;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\User;
use Carbon\Carbon;

it('returns Excel file download for daily attendance export under 10,000 rows', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

    $employee = Employee::query()->create([
        'user_id' => User::factory()->create()->id,
        'joined_at' => '2026-10-01',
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
        $employees[] = Employee::query()->create([
            'user_id' => User::factory()->create()->id,
            'joined_at' => '2026-10-01',
        ]);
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
