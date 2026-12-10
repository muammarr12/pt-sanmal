<?php

use App\Enums\AttendanceType;
use App\Enums\UserRole;
use App\Enums\WorkType;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\User;
use Carbon\Carbon;

it('returns Excel file download for employee attendance history export under 10,000 rows', function () {
    $user = User::factory()->create();
    $user->forceFill(['role' => UserRole::Employee, 'is_active' => true])->save();

    $employee = Employee::query()->create([
        'user_id' => $user->id,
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

    $response = $this->actingAs($user)
        ->get(route('riwayat-absensi.export', [
            'from' => '2026-11-01',
            'to' => '2026-11-30',
        ]));

    $response->assertStatus(200);
    $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
});

it('rejects employee attendance history export when the range exceeds 366 days', function () {
    $user = User::factory()->create();
    $user->forceFill(['role' => UserRole::Employee, 'is_active' => true])->save();

    $employee = Employee::query()->create([
        'user_id' => $user->id,
        'joined_at' => '2026-10-01',
    ]);

    $from = Carbon::parse('2026-11-01');
    $to = $from->copy()->addDays(400);

    AttendanceRecord::query()->create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => $from->toDateTimeString(),
        'timezone' => 'Asia/Makassar',
        'attendance_date' => $from->toDateString(),
    ]);

    $response = $this->actingAs($user)
        ->get(route('riwayat-absensi.export', [
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
        ]));

    $response->assertStatus(422);
    $response->assertSee('Rentang ekspor maksimal 366 hari');
});

it('rejects employee attendance history export when the auto-filled range exceeds 366 days', function () {
    $user = User::factory()->create();
    $user->forceFill(['role' => UserRole::Employee, 'is_active' => true])->save();

    $employee = Employee::query()->create([
        'user_id' => $user->id,
        'joined_at' => Carbon::now()->subDays(500)->toDateString(),
    ]);

    // Oldest record far enough in the past that the auto-filled range
    // (earliest record -> today) exceeds 366 days.
    $earliest = Carbon::now()->subDays(400)->toDateString();

    AttendanceRecord::query()->create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => $earliest.' 08:00:00',
        'timezone' => 'Asia/Makassar',
        'attendance_date' => $earliest,
    ]);

    // Hanya `to` yang diisi => `from` diisi otomatis oleh completeHistoryRange
    // dari tanggal data terlama, yang membuat rentang melebihi 366 hari.
    $response = $this->actingAs($user)
        ->get(route('riwayat-absensi.export', ['to' => Carbon::now()->toDateString()]));

    $response->assertStatus(422);
    $response->assertSee('Rentang ekspor maksimal 366 hari');
});
