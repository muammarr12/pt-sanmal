<?php

use App\Enums\AttendanceCorrectionKind;
use App\Enums\AttendanceCorrectionStatus;
use App\Enums\AttendanceType;
use App\Enums\DailyAttendanceStatus;
use App\Enums\OvertimeApprovalStatus;
use App\Enums\OvertimeState;
use App\Enums\UserRole;
use App\Enums\WorkType;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\OvertimeRequest;
use App\Models\User;
use App\Services\Attendance\DailyAttendanceStatusService;

function overtimeStartCorrectionEmployeeUser(): array
{
    $user = User::factory()->create();
    $user->forceFill(['role' => UserRole::Employee, 'is_active' => true])->save();

    return [$user, Employee::create(['user_id' => $user->id])];
}

function overtimeStartCorrectionAdminUser(): User
{
    $user = User::factory()->create();
    $user->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

    return $user;
}

function overtimeStartCorrectionClockIn(Employee $employee): AttendanceRecord
{
    $recordedAt = now()->subHours(4);

    return AttendanceRecord::create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => $recordedAt,
        'timezone' => 'Asia/Makassar',
        'attendance_date' => $recordedAt->copy()->setTimezone('Asia/Makassar')->toDateString(),
    ]);
}

function overtimeStartCorrectionOvertimeStart(Employee $employee, AttendanceRecord $clockIn): AttendanceRecord
{
    return AttendanceRecord::create([
        'employee_id' => $employee->id,
        'session_anchor_id' => $clockIn->session_anchor_id ?? $clockIn->id,
        'type' => AttendanceType::OvertimeStart,
        'work_type' => WorkType::Office,
        'recorded_at' => $clockIn->recorded_at->copy()->addHours(2),
        'timezone' => 'Asia/Makassar',
        'attendance_date' => $clockIn->recorded_at->copy()->setTimezone('Asia/Makassar')->toDateString(),
    ]);
}

it('lets an employee submit a correction for their own overtime start and stores TimeCorrection kind', function () {
    [$user, $employee] = overtimeStartCorrectionEmployeeUser();
    $clockIn = overtimeStartCorrectionClockIn($employee);
    $overtimeStart = overtimeStartCorrectionOvertimeStart($employee, $clockIn);
    $requestedLocal = $overtimeStart->recorded_at->copy()->setTimezone('Asia/Makassar')->subMinutes(15)->startOfMinute();

    $response = $this->actingAs($user)->post(route('koreksi-absensi.store'), [
        'requested_type' => 'overtime_start',
        'attendance_record_id' => $overtimeStart->id,
        'requested_recorded_at_local' => $requestedLocal->format('Y-m-d\\TH:i'),
        'reason' => 'Waktu mulai lembur sesuai bukti yang saya lampirkan.',
    ]);

    $response->assertRedirect(route('permohonan.index'));

    $correction = AttendanceCorrection::query()->firstOrFail();

    expect($correction->employee_id)->toBe($employee->id)
        ->and($correction->attendance_record_id)->toBe($overtimeStart->id)
        ->and($correction->session_anchor_id)->toBe($clockIn->id)
        ->and($correction->kind)->toBe(AttendanceCorrectionKind::TimeCorrection)
        ->and($correction->requested_type)->toBe(AttendanceType::OvertimeStart)
        ->and($correction->status)->toBe(AttendanceCorrectionStatus::Pending)
        ->and($correction->requested_recorded_at->equalTo($requestedLocal->copy()->utc()))->toBeTrue();

    $this->assertDatabaseHas('audit_logs', [
        'user_id' => $user->id,
        'action' => 'attendance_correction.submitted',
        'auditable_type' => AttendanceCorrection::class,
        'auditable_id' => $correction->id,
    ]);
});

it('does not allow an employee to submit an overtime start correction for another employee event', function () {
    [$user] = overtimeStartCorrectionEmployeeUser();
    [, $otherEmployee] = overtimeStartCorrectionEmployeeUser();
    $clockIn = overtimeStartCorrectionClockIn($otherEmployee);
    $overtimeStart = overtimeStartCorrectionOvertimeStart($otherEmployee, $clockIn);
    $requestedLocal = $overtimeStart->recorded_at->copy()->setTimezone('Asia/Makassar')->subMinutes(10);

    $this->actingAs($user)->post(route('koreksi-absensi.store'), [
        'requested_type' => 'overtime_start',
        'attendance_record_id' => $overtimeStart->id,
        'requested_recorded_at_local' => $requestedLocal->format('Y-m-d\\TH:i'),
        'reason' => 'Saya ingin mengubah waktu mulai lembur.',
    ])->assertNotFound();

    expect(AttendanceCorrection::query()->count())->toBe(0);
});

it('rejects an overtime start correction before the clock-in of the same session', function () {
    [$user, $employee] = overtimeStartCorrectionEmployeeUser();
    $clockIn = overtimeStartCorrectionClockIn($employee);
    $overtimeStart = overtimeStartCorrectionOvertimeStart($employee, $clockIn);
    $requestedLocal = $clockIn->recorded_at->copy()->setTimezone('Asia/Makassar')->subMinutes(10)->startOfMinute();

    $this->actingAs($user)->post(route('koreksi-absensi.store'), [
        'requested_type' => 'overtime_start',
        'attendance_record_id' => $overtimeStart->id,
        'requested_recorded_at_local' => $requestedLocal->format('Y-m-d\\TH:i'),
        'reason' => 'Waktu mulai lembur sebelum clock in.',
    ])->assertUnprocessable();

    expect(AttendanceCorrection::query()->count())->toBe(0);
});

it('lets an administrator approve an overtime start correction without mutating the original event', function () {
    [$user, $employee] = overtimeStartCorrectionEmployeeUser();
    $clockIn = overtimeStartCorrectionClockIn($employee);
    $overtimeStart = overtimeStartCorrectionOvertimeStart($employee, $clockIn);
    $originalTime = $overtimeStart->recorded_at;
    $correctedLocal = $originalTime->copy()->setTimezone('Asia/Makassar')->subMinutes(20)->startOfMinute();

    $correction = AttendanceCorrection::create([
        'employee_id' => $employee->id,
        'attendance_record_id' => $overtimeStart->id,
        'session_anchor_id' => $clockIn->id,
        'kind' => AttendanceCorrectionKind::ForgotOvertimeStart,
        'requested_type' => AttendanceType::OvertimeStart->value,
        'requested_recorded_at' => $correctedLocal->copy()->utc(),
        'attendance_date' => $correctedLocal->toDateString(),
        'reason' => 'Waktu mulai lembur perlu disesuaikan dengan bukti pendukung.',
        'status' => 'pending',
    ]);

    $admin = overtimeStartCorrectionAdminUser();

    $this->actingAs($admin)->post(route('admin.koreksi-absensi.decide', $correction), [
        'decision' => 'approved',
        'review_note' => 'Waktu diperiksa dan disetujui.',
    ])->assertRedirect(route('admin.koreksi-absensi.show', $correction));

    $freshRecord = $overtimeStart->fresh();
    expect($freshRecord->recorded_at->format('Y-m-d H:i:s'))->toBe($originalTime->format('Y-m-d H:i:s'))
        ->and($freshRecord->effectiveRecordedAt()->format('Y-m-d H:i:s'))->toBe($correctedLocal->copy()->utc()->format('Y-m-d H:i:s'))
        ->and($freshRecord->approvedCorrection)->not->toBeNull()
        ->and($correction->fresh()->status)->toBe(AttendanceCorrectionStatus::Approved);
});

it('lets an employee submit and admin approve a forgotten overtime start correction on a closed session', function () {
    [$user, $employee] = overtimeStartCorrectionEmployeeUser();
    $clockIn = overtimeStartCorrectionClockIn($employee);
    $clockOut = AttendanceRecord::create([
        'employee_id' => $employee->id,
        'session_anchor_id' => $clockIn->id,
        'type' => AttendanceType::ClockOut,
        'work_type' => WorkType::Office,
        'recorded_at' => $clockIn->recorded_at->copy()->addHours(3),
        'timezone' => 'Asia/Makassar',
        'attendance_date' => $clockIn->attendance_date->toDateString(),
    ]);

    $requestedLocal = $clockIn->recorded_at->copy()->addHours(2)->setTimezone('Asia/Makassar')->startOfMinute();

    $this->actingAs($user)->post(route('koreksi-absensi.store'), [
        'requested_type' => 'overtime_start',
        'session_anchor_id' => $clockIn->id,
        'requested_recorded_at_local' => $requestedLocal->format('Y-m-d\\TH:i'),
        'reason' => 'Lupa foto mulai lembur saat pengerjaan darurat.',
    ])->assertRedirect(route('permohonan.index'));

    $correction = AttendanceCorrection::query()->firstOrFail();

    expect($correction->kind)->toBe(AttendanceCorrectionKind::ForgotOvertimeStart)
        ->and($correction->attendance_record_id)->toBeNull()
        ->and($correction->session_anchor_id)->toBe($clockIn->id);

    $admin = overtimeStartCorrectionAdminUser();

    $this->actingAs($admin)->post(route('admin.koreksi-absensi.decide', $correction), [
        'decision' => 'approved',
        'review_note' => 'Disetujui sesuai laporan lembur.',
    ])->assertRedirect(route('admin.koreksi-absensi.show', $correction));

    $generatedOvertimeStart = AttendanceRecord::query()
        ->where('employee_id', $employee->id)
        ->where('session_anchor_id', $clockIn->id)
        ->where('type', AttendanceType::OvertimeStart)
        ->first();

    expect($generatedOvertimeStart)->not->toBeNull()
        ->and($generatedOvertimeStart->attendance_correction_id)->toBe($correction->id)
        ->and($correction->fresh()->status)->toBe(AttendanceCorrectionStatus::Approved);

    $overtime = OvertimeRequest::query()
        ->where('clock_in_record_id', $clockIn->id)
        ->first();

    expect($overtime)->not->toBeNull()
        ->and($overtime->start_record_id)->toBe($generatedOvertimeStart->id)
        ->and($overtime->clock_out_record_id)->toBe($clockOut->id)
        ->and($overtime->state)->toBe(OvertimeState::Completed)
        ->and($overtime->approval_status)->toBe(OvertimeApprovalStatus::Approved);

    $daily = app(DailyAttendanceStatusService::class)
        ->forEmployeeDate($employee, $clockIn->attendance_date->toDateString());

    expect($daily['status'])->toBe(DailyAttendanceStatus::Present->value)
        ->and($daily['needs_review'])->toBeFalse();
});
