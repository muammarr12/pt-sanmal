<?php

use App\Enums\AttendanceType;
use App\Enums\UserRole;
use App\Enums\WorkType;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\User;

it('lets another administrator correct a clock event without changing the original timestamp', function () {
    $employeeUser = User::factory()->create();
    $employee = Employee::create(['user_id' => $employeeUser->id]);
    $originalTime = now()->subHours(3);
    $record = AttendanceRecord::create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => $originalTime,
        'timezone' => 'Asia/Makassar',
        'attendance_date' => $originalTime->copy()->setTimezone('Asia/Makassar')->toDateString(),
    ]);
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();
    $correctedLocal = $originalTime->copy()->subMinutes(15)->setTimezone('Asia/Makassar')->startOfMinute();

    $response = $this->actingAs($admin)->post(route('admin.kehadiran.correct-timestamp', $record), [
        'recorded_at_local' => $correctedLocal->format('Y-m-d\TH:i'),
        'reason' => 'Koreksi berdasarkan bukti foto dan laporan supervisor.',
    ]);

    $response->assertRedirect();
    $freshRecord = $record->fresh();
    expect($freshRecord->recorded_at->format('Y-m-d H:i:s'))->toBe($originalTime->format('Y-m-d H:i:s'))
        ->and($freshRecord->effectiveRecordedAt()->format('Y-m-d H:i:s'))->toBe($correctedLocal->copy()->utc()->format('Y-m-d H:i:s'))
        ->and($freshRecord->approvedCorrection)->not->toBeNull();
});

it('prevents an administrator from correcting their own clock event', function () {
    $user = User::factory()->create();
    $user->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();
    $employee = Employee::create(['user_id' => $user->id]);
    $recordedAt = now()->subHour();
    $record = AttendanceRecord::create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => $recordedAt,
        'timezone' => 'Asia/Makassar',
        'attendance_date' => $recordedAt->copy()->setTimezone('Asia/Makassar')->toDateString(),
    ]);

    $response = $this->actingAs($user)->post(route('admin.kehadiran.correct-timestamp', $record), [
        'recorded_at_local' => $record->recordedAtLocal()->format('Y-m-d\TH:i'),
        'reason' => 'Koreksi timestamp milik saya sendiri.',
    ]);

    $response->assertForbidden();
    expect($record->fresh()->approvedCorrection)->toBeNull();
});

it('corrects a clock-out timestamp without changing its original event time', function () {
    $employeeUser = User::factory()->create();
    $employee = Employee::create(['user_id' => $employeeUser->id]);
    $clockInTime = now()->subHours(4);
    $clockOutTime = now()->subHours(2);
    AttendanceRecord::create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => $clockInTime,
        'timezone' => 'Asia/Makassar',
        'attendance_date' => $clockInTime->copy()->setTimezone('Asia/Makassar')->toDateString(),
    ]);
    $clockOut = AttendanceRecord::create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockOut,
        'work_type' => WorkType::Office,
        'recorded_at' => $clockOutTime,
        'timezone' => 'Asia/Makassar',
        'attendance_date' => $clockOutTime->copy()->setTimezone('Asia/Makassar')->toDateString(),
    ]);
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();
    $correctedLocal = $clockOutTime->copy()->addMinutes(10)->setTimezone('Asia/Makassar')->startOfMinute();

    $response = $this->actingAs($admin)->post(route('admin.kehadiran.correct-timestamp', $clockOut), [
        'recorded_at_local' => $correctedLocal->format('Y-m-d\TH:i'),
        'reason' => 'Waktu pulang dikoreksi sesuai bukti absensi.',
    ]);

    $response->assertRedirect();
    $freshRecord = $clockOut->fresh();
    expect($freshRecord->recorded_at->format('Y-m-d H:i:s'))->toBe($clockOutTime->format('Y-m-d H:i:s'))
        ->and($freshRecord->effectiveRecordedAt()->format('Y-m-d H:i:s'))->toBe($correctedLocal->copy()->utc()->format('Y-m-d H:i:s'));
});

it('rejects a direct admin clock-out correction that overlaps the next session', function () {
    $employeeUser = User::factory()->create();
    $employee = Employee::create(['user_id' => $employeeUser->id]);
    $firstClockInAt = now()->subDays(4);
    $firstClockIn = AttendanceRecord::create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => $firstClockInAt,
        'timezone' => 'Asia/Makassar',
        'attendance_date' => $firstClockInAt->copy()->setTimezone('Asia/Makassar')->toDateString(),
    ]);
    $firstClockOutAt = now()->subDays(2);
    $firstClockOut = AttendanceRecord::create([
        'employee_id' => $employee->id,
        'session_anchor_id' => $firstClockIn->id,
        'type' => AttendanceType::ClockOut,
        'work_type' => WorkType::Office,
        'recorded_at' => $firstClockOutAt,
        'timezone' => 'Asia/Makassar',
        'attendance_date' => $firstClockIn->attendance_date,
    ]);
    $secondClockInAt = now()->subDay();
    AttendanceRecord::create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => $secondClockInAt,
        'timezone' => 'Asia/Makassar',
        'attendance_date' => $secondClockInAt->copy()->setTimezone('Asia/Makassar')->toDateString(),
    ]);
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();
    $correctedLocal = now()->subHour()->setTimezone('Asia/Makassar')->startOfMinute();

    $this->actingAs($admin)->post(route('admin.kehadiran.correct-timestamp', $firstClockOut), [
        'recorded_at_local' => $correctedLocal->format('Y-m-d\\TH:i'),
        'reason' => 'Koreksi berdasarkan bukti absensi dan laporan supervisor.',
    ])->assertStatus(422);

    expect($firstClockOut->fresh()->approvedCorrection)->toBeNull();
});

it('rejects a direct admin correction when the session already has another clock-out event', function () {
    $employeeUser = User::factory()->create();
    $employee = Employee::create(['user_id' => $employeeUser->id]);
    $clockInAt = now()->subHours(6);
    $clockIn = AttendanceRecord::create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => $clockInAt,
        'timezone' => 'Asia/Makassar',
        'attendance_date' => $clockInAt->copy()->setTimezone('Asia/Makassar')->toDateString(),
    ]);
    $firstClockOutAt = now()->subHours(3);
    AttendanceRecord::create([
        'employee_id' => $employee->id,
        'session_anchor_id' => $clockIn->id,
        'type' => AttendanceType::ClockOut,
        'work_type' => WorkType::Office,
        'recorded_at' => $firstClockOutAt,
        'timezone' => 'Asia/Makassar',
        'attendance_date' => $clockIn->attendance_date,
    ]);
    $secondClockOutAt = now()->subHours(2);
    $secondClockOut = AttendanceRecord::create([
        'employee_id' => $employee->id,
        'session_anchor_id' => $clockIn->id,
        'type' => AttendanceType::ClockOut,
        'work_type' => WorkType::Office,
        'recorded_at' => $secondClockOutAt,
        'timezone' => 'Asia/Makassar',
        'attendance_date' => $clockIn->attendance_date,
    ]);
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();
    $correctedLocal = $secondClockOutAt->copy()->addMinutes(10)->setTimezone('Asia/Makassar')->startOfMinute();

    $this->actingAs($admin)->post(route('admin.kehadiran.correct-timestamp', $secondClockOut), [
        'recorded_at_local' => $correctedLocal->format('Y-m-d\\TH:i'),
        'reason' => 'Koreksi waktu pulang berdasarkan bukti.',
    ])->assertStatus(422);

    expect($secondClockOut->fresh()->approvedCorrection)->toBeNull();
});

it('rejects a direct clock-in correction that overlaps the previous session', function () {
    $employeeUser = User::factory()->create();
    $employee = Employee::create(['user_id' => $employeeUser->id]);
    $previousClockInAt = now()->subDays(5);
    $previousClockIn = AttendanceRecord::create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => $previousClockInAt,
        'timezone' => 'Asia/Makassar',
        'attendance_date' => $previousClockInAt->copy()->setTimezone('Asia/Makassar')->toDateString(),
    ]);
    $previousClockOutAt = now()->subDays(2);
    AttendanceRecord::create([
        'employee_id' => $employee->id,
        'session_anchor_id' => $previousClockIn->id,
        'type' => AttendanceType::ClockOut,
        'work_type' => WorkType::Office,
        'recorded_at' => $previousClockOutAt,
        'timezone' => 'Asia/Makassar',
        'attendance_date' => $previousClockIn->attendance_date,
    ]);
    $targetClockInAt = now()->subDay();
    $targetClockIn = AttendanceRecord::create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => $targetClockInAt,
        'timezone' => 'Asia/Makassar',
        'attendance_date' => $targetClockInAt->copy()->setTimezone('Asia/Makassar')->toDateString(),
    ]);
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();
    $correctedLocal = now()->subDays(3)->setTimezone('Asia/Makassar')->startOfMinute();

    $this->actingAs($admin)->post(route('admin.kehadiran.correct-timestamp', $targetClockIn), [
        'recorded_at_local' => $correctedLocal->format('Y-m-d\\TH:i'),
        'reason' => 'Koreksi waktu masuk berdasarkan bukti yang diverifikasi.',
    ])->assertStatus(422);

    expect($targetClockIn->fresh()->approvedCorrection)->toBeNull();
});
