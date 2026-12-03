<?php

use App\Enums\AttendanceCorrectionKind;
use App\Enums\AttendanceCorrectionStatus;
use App\Enums\AttendanceRecordSource;
use App\Enums\AttendanceType;
use App\Enums\UserRole;
use App\Enums\WorkType;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\User;

it('blocks submitting a forgotten clock-out while an attendance session is active', function () {
    $user = User::factory()->create();
    $employee = Employee::create(['user_id' => $user->id]);
    $clockInAt = now('Asia/Makassar')->subHours(5)->setTime(8, 0);
    $clockIn = AttendanceRecord::create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => $clockInAt,
        'timezone' => 'Asia/Makassar',
        'attendance_date' => $clockInAt->toDateString(),
    ]);

    $this->actingAs($user)->post(route('koreksi-absensi.store'), [
        'requested_type' => AttendanceType::ClockOut->value,
        'session_anchor_id' => $clockIn->id,
        'requested_recorded_at_local' => $clockInAt->copy()->addHours(3)->format('Y-m-d\TH:i'),
        'reason' => 'Lupa melakukan Clock Out setelah menyelesaikan pekerjaan.',
    ])->assertSessionHasErrors(['kind' => 'Sesi absen masih aktif. Silakan absen pulang normal.']);

    expect(AttendanceCorrection::query()->where('employee_id', $employee->id)->count())->toBe(0);
});

it('accepts a forgotten clock-out submission when there is no active session on the requested date', function () {
    $user = User::factory()->create();
    $employee = Employee::create(['user_id' => $user->id]);
    $clockInAt = now('Asia/Makassar')->subDays(2)->setTime(8, 0);
    $requestedAt = now('Asia/Makassar')->subDay()->setTime(9, 0);
    $clockIn = AttendanceRecord::create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => $clockInAt,
        'timezone' => 'Asia/Makassar',
        'attendance_date' => $clockInAt->toDateString(),
    ]);

    $this->actingAs($user)->post(route('koreksi-absensi.store'), [
        'requested_type' => AttendanceType::ClockOut->value,
        'session_anchor_id' => $clockIn->id,
        'requested_recorded_at_local' => $requestedAt->format('Y-m-d\TH:i'),
        'reason' => 'Lupa melakukan Clock Out setelah menyelesaikan pekerjaan.',
    ])->assertRedirect(route('permohonan.index'));

    $correction = AttendanceCorrection::query()->where('employee_id', $employee->id)->firstOrFail();
    expect($correction->kind)->toBe(AttendanceCorrectionKind::ForgotClockOut)
        ->and($correction->attendance_date->toDateString())->toBe($requestedAt->toDateString())
        ->and($correction->status)->toBe(AttendanceCorrectionStatus::Pending);
});

it('blocks approval when an active session appears after the forgotten clock-out was submitted', function () {
    $user = User::factory()->create();
    $employee = Employee::create(['user_id' => $user->id]);
    $clockInAt = now('Asia/Makassar')->subDays(2)->setTime(8, 0);
    $requestedAt = now('Asia/Makassar')->subDay()->setTime(9, 0);
    $clockIn = AttendanceRecord::create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => $clockInAt,
        'timezone' => 'Asia/Makassar',
        'attendance_date' => $clockInAt->toDateString(),
    ]);

    $this->actingAs($user)->post(route('koreksi-absensi.store'), [
        'requested_type' => AttendanceType::ClockOut->value,
        'session_anchor_id' => $clockIn->id,
        'requested_recorded_at_local' => $requestedAt->format('Y-m-d\TH:i'),
        'reason' => 'Lupa melakukan Clock Out setelah menyelesaikan pekerjaan.',
    ])->assertRedirect(route('permohonan.index'));

    AttendanceRecord::create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => $requestedAt->copy()->setTime(7, 0),
        'timezone' => 'Asia/Makassar',
        'attendance_date' => $requestedAt->toDateString(),
    ]);

    $correction = AttendanceCorrection::query()->where('employee_id', $employee->id)->firstOrFail();
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

    $this->actingAs($admin)->post(route('admin.koreksi-absensi.decide', $correction), [
        'decision' => 'approved',
        'review_note' => 'Waktu diperiksa dan disetujui.',
    ])->assertSessionHasErrors(['decision' => 'Koreksi tidak dapat diproses: sesi absen masih aktif.']);

    expect($correction->fresh()->status)->toBe(AttendanceCorrectionStatus::Pending)
        ->and(AttendanceRecord::query()->where('attendance_correction_id', $correction->id)->exists())->toBeFalse();
});

it('approves a forgotten clock-out and generates the missing clock-out when no session is active', function () {
    $user = User::factory()->create();
    $employee = Employee::create(['user_id' => $user->id]);
    $clockInAt = now('Asia/Makassar')->subDays(2)->setTime(8, 0);
    $requestedAt = now('Asia/Makassar')->subDay()->setTime(9, 0);
    $clockIn = AttendanceRecord::create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => $clockInAt,
        'timezone' => 'Asia/Makassar',
        'attendance_date' => $clockInAt->toDateString(),
    ]);

    $this->actingAs($user)->post(route('koreksi-absensi.store'), [
        'requested_type' => AttendanceType::ClockOut->value,
        'session_anchor_id' => $clockIn->id,
        'requested_recorded_at_local' => $requestedAt->format('Y-m-d\TH:i'),
        'reason' => 'Lupa melakukan Clock Out setelah menyelesaikan pekerjaan.',
    ])->assertRedirect(route('permohonan.index'));

    $correction = AttendanceCorrection::query()->where('employee_id', $employee->id)->firstOrFail();
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

    $this->actingAs($admin)->post(route('admin.koreksi-absensi.decide', $correction), [
        'decision' => 'approved',
        'review_note' => 'Waktu diperiksa dan disetujui.',
    ])->assertRedirect(route('admin.koreksi-absensi.show', $correction));

    $generated = AttendanceRecord::query()->where('attendance_correction_id', $correction->id)->firstOrFail();
    expect($generated->type)->toBe(AttendanceType::ClockOut)
        ->and($generated->source)->toBe(AttendanceRecordSource::Correction)
        ->and($generated->session_anchor_id)->toBe($clockIn->id)
        ->and($correction->fresh()->status)->toBe(AttendanceCorrectionStatus::Approved);
});

it('still displays historical forgotten clock-out corrections without errors', function () {
    $user = User::factory()->create();
    $employee = Employee::create(['user_id' => $user->id]);
    $date = now('Asia/Makassar')->subDays(3);
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

    $clockIn = AttendanceRecord::create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => $date->copy()->setTime(8, 0),
        'timezone' => 'Asia/Makassar',
        'attendance_date' => $date->toDateString(),
    ]);
    AttendanceRecord::create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockOut,
        'work_type' => WorkType::Office,
        'recorded_at' => $date->copy()->setTime(17, 0),
        'timezone' => 'Asia/Makassar',
        'attendance_date' => $date->toDateString(),
        'session_anchor_id' => $clockIn->id,
    ]);

    $correction = AttendanceCorrection::create([
        'employee_id' => $employee->id,
        'session_anchor_id' => $clockIn->id,
        'kind' => AttendanceCorrectionKind::ForgotClockOut,
        'requested_type' => AttendanceType::ClockOut->value,
        'requested_recorded_at' => $date->copy()->setTime(17, 0),
        'attendance_date' => $date->toDateString(),
        'reason' => 'Lupa melakukan Clock Out setelah menyelesaikan pekerjaan.',
        'status' => AttendanceCorrectionStatus::Approved,
        'reviewed_by' => $admin->id,
        'reviewed_at' => now(),
    ]);
    AttendanceRecord::create([
        'employee_id' => $employee->id,
        'attendance_correction_id' => $correction->id,
        'session_anchor_id' => $clockIn->id,
        'type' => AttendanceType::ClockOut,
        'source' => AttendanceRecordSource::Correction,
        'work_type' => WorkType::Office,
        'recorded_at' => $date->copy()->setTime(17, 0),
        'timezone' => 'Asia/Makassar',
        'attendance_date' => $date->toDateString(),
    ]);

    $this->actingAs($user)->get(route('riwayat-absensi.index'))->assertOk();
    $this->actingAs($admin)->get(route('admin.koreksi-absensi.show', $correction))->assertOk();
});

it('hides the forgotten clock-out option and explains why while a session is active', function () {
    $user = User::factory()->create();
    $employee = Employee::create(['user_id' => $user->id]);
    $clockInAt = now('Asia/Makassar')->subHours(5)->setTime(8, 0);
    $clockIn = AttendanceRecord::create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => $clockInAt,
        'timezone' => 'Asia/Makassar',
        'attendance_date' => $clockInAt->toDateString(),
    ]);

    $response = $this->actingAs($user)->get(route('riwayat-absensi.index'))
        ->assertOk()
        ->assertDontSee('Sesi absen masih aktif, silakan absen pulang normal.');

    preg_match('/data-event="([^"]+)"/', $response->getContent(), $matches);
    expect($matches)->toHaveKey(1);
    $payload = json_decode(base64_decode($matches[1]), true, flags: JSON_THROW_ON_ERROR);
    expect($payload['forgotClockOutUrl'])->toBeNull()
        ->and($payload)->not->toHaveKey('forgotClockOutBlocked');
});
