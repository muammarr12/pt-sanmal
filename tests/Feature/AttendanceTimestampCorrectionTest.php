<?php

use App\Actions\Attendance\RecordAttendance;
use App\Enums\AppTimezone;
use App\Enums\AttendanceCorrectionStatus;
use App\Enums\AttendanceType;
use App\Enums\OvertimeApprovalStatus;
use App\Enums\OvertimeFinalizationSource;
use App\Enums\OvertimeState;
use App\Enums\UserRole;
use App\Enums\WorkType;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\OvertimeRequest;
use App\Models\User;
use App\Queries\Attendance\AttendanceSessionQuery;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('closes a rejected overtime without a start photo when the employee clocks out', function () {
    Storage::fake('local');
    $employee = Employee::create(['user_id' => User::factory()->create()->id]);
    $clockInAt = now()->subHours(8);
    $clockIn = AttendanceRecord::create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => $clockInAt,
        'timezone' => AppTimezone::Wita->value,
        'attendance_date' => $clockInAt->copy()->setTimezone(AppTimezone::Wita->value)->toDateString(),
    ]);
    $overtime = OvertimeRequest::create([
        'employee_id' => $employee->id,
        'clock_in_record_id' => $clockIn->id,
        'session_date' => $clockIn->attendance_date,
        'scheduled_start_at' => now()->subHours(3),
        'timezone' => AppTimezone::Wita->value,
        'state' => OvertimeState::Scheduled,
        'approval_status' => OvertimeApprovalStatus::Rejected,
        'decided_at' => now()->subHours(2),
        'decision_note' => 'Jadwal lembur ditolak.',
    ]);

    app(RecordAttendance::class)->handle(
        employee: $employee,
        type: AttendanceType::ClockOut,
        workType: WorkType::Office,
        latitude: null,
        longitude: null,
        accuracy: null,
        selfie: UploadedFile::fake()->image('clock-out.jpg'),
        timezone: AppTimezone::Wita,
    );

    expect($overtime->fresh()->state)->toBe(OvertimeState::Cancelled)
        ->and($overtime->fresh()->clock_out_record_id)->not->toBeNull();
});

it('orders attendance start events by their approved effective timestamps', function () {
    $employee = Employee::create(['user_id' => User::factory()->create()->id]);
    $clockIn = AttendanceRecord::create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => now()->subHours(8),
        'timezone' => AppTimezone::Wita->value,
        'attendance_date' => now()->setTimezone(AppTimezone::Wita->value)->toDateString(),
    ]);
    $overtimeStart = AttendanceRecord::create([
        'employee_id' => $employee->id,
        'session_anchor_id' => $clockIn->id,
        'type' => AttendanceType::OvertimeStart,
        'work_type' => WorkType::Onsite,
        'recorded_at' => now()->subHours(2),
        'timezone' => AppTimezone::Wit->value,
        'attendance_date' => $clockIn->attendance_date,
    ]);
    AttendanceCorrection::create([
        'employee_id' => $employee->id,
        'attendance_record_id' => $clockIn->id,
        'session_anchor_id' => $clockIn->id,
        'kind' => 'time_correction',
        'requested_type' => AttendanceType::ClockIn,
        'requested_recorded_at' => now()->subHour()->startOfSecond(),
        'work_type' => WorkType::Office,
        'timezone' => AppTimezone::Wib->value,
        'attendance_date' => $clockIn->attendance_date,
        'reason' => 'Koreksi waktu clock-in.',
        'status' => AttendanceCorrectionStatus::Approved,
        'reviewed_at' => now()->subMinutes(30),
    ]);

    $latest = app(AttendanceSessionQuery::class)
        ->latestStartEvent($clockIn);

    expect($latest->id)->toBe($clockIn->id)
        ->and($latest->effectiveRecordedAt()->toISOString())->toBe(now()->subHour()->startOfSecond()->toISOString())
        ->and($overtimeStart->effectiveRecordedAt()->lt($latest->effectiveRecordedAt()))->toBeTrue();
});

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

it('updates final_end_at on clock-out timestamp correction when finalization_source is Actual and preserves Manual final_end_at', function () {
    Storage::fake('local');

    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

    // Case 1: Actual (auto-finalized via RecordAttendance Clock-Out with finalized_by = null)
    $actualEmployee = Employee::create(['user_id' => User::factory()->create()->id]);
    $actualStartAt = now()->subHours(5)->startOfMinute();
    $actualOvertimeStartAt = now()->subHours(3)->startOfMinute();
    $actualClockOutAt = now()->subHours(2)->startOfMinute();

    $actualClockIn = AttendanceRecord::create([
        'employee_id' => $actualEmployee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => $actualStartAt,
        'timezone' => 'Asia/Makassar',
        'attendance_date' => $actualStartAt->copy()->setTimezone('Asia/Makassar')->toDateString(),
    ]);
    $actualClockIn->forceFill(['session_anchor_id' => $actualClockIn->id])->save();

    $actualOtStart = AttendanceRecord::create([
        'employee_id' => $actualEmployee->id,
        'session_anchor_id' => $actualClockIn->id,
        'type' => AttendanceType::OvertimeStart,
        'work_type' => WorkType::Office,
        'recorded_at' => $actualOvertimeStartAt,
        'timezone' => 'Asia/Makassar',
        'attendance_date' => $actualClockIn->attendance_date,
    ]);
    $actualOvertime = OvertimeRequest::create([
        'employee_id' => $actualEmployee->id,
        'session_date' => $actualClockIn->attendance_date->toDateString(),
        'clock_in_record_id' => $actualClockIn->id,
        'start_record_id' => $actualOtStart->id,
        'scheduled_start_at' => $actualOvertimeStartAt->copy()->subMinutes(5),
        'timezone' => 'Asia/Makassar',
        'state' => OvertimeState::InProgress,
        'approval_status' => OvertimeApprovalStatus::Pending,
        'photo_confirmed_at' => $actualOvertimeStartAt,
    ]);

    $this->travelTo($actualClockOutAt);
    $actualClockOut = app(RecordAttendance::class)->handle(
        employee: $actualEmployee,
        type: AttendanceType::ClockOut,
        workType: null,
        latitude: -5.14,
        longitude: 119.41,
        accuracy: 25,
        selfie: UploadedFile::fake()->image('clock-out-actual-sync.jpg'),
    );
    $this->travelBack();

    $correctedActualOutLocal = $actualClockOutAt->copy()->addMinutes(30)->setTimezone('Asia/Makassar')->startOfMinute();
    $this->actingAs($admin)->post(route('admin.kehadiran.correct-timestamp', $actualClockOut), [
        'recorded_at_local' => $correctedActualOutLocal->format('Y-m-d\TH:i'),
        'reason' => 'Koreksi waktu pulang aktual lembur.',
    ])->assertRedirect();

    expect($actualOvertime->fresh()->final_end_at?->toISOString())
        ->toBe($correctedActualOutLocal->copy()->utc()->toISOString())
        ->and($actualOvertime->fresh()->finalization_source)->toBe(OvertimeFinalizationSource::Actual);

    // Case 2: Manual
    $manualEmployee = Employee::create(['user_id' => User::factory()->create()->id]);
    $manualClockIn = AttendanceRecord::create([
        'employee_id' => $manualEmployee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => $actualStartAt,
        'timezone' => 'Asia/Makassar',
        'attendance_date' => $actualStartAt->copy()->setTimezone('Asia/Makassar')->toDateString(),
    ]);
    $manualClockIn->forceFill(['session_anchor_id' => $manualClockIn->id])->save();

    $manualOtStart = AttendanceRecord::create([
        'employee_id' => $manualEmployee->id,
        'session_anchor_id' => $manualClockIn->id,
        'type' => AttendanceType::OvertimeStart,
        'work_type' => WorkType::Office,
        'recorded_at' => $actualOvertimeStartAt,
        'timezone' => 'Asia/Makassar',
        'attendance_date' => $manualClockIn->attendance_date,
    ]);
    $manualClockOut = AttendanceRecord::create([
        'employee_id' => $manualEmployee->id,
        'session_anchor_id' => $manualClockIn->id,
        'type' => AttendanceType::ClockOut,
        'work_type' => WorkType::Office,
        'recorded_at' => $actualClockOutAt,
        'timezone' => 'Asia/Makassar',
        'attendance_date' => $manualClockIn->attendance_date,
    ]);
    $manualEnd = $actualClockOutAt->copy()->subMinutes(15)->startOfMinute();
    $manualOvertime = OvertimeRequest::create([
        'employee_id' => $manualEmployee->id,
        'session_date' => $manualClockIn->attendance_date->toDateString(),
        'clock_in_record_id' => $manualClockIn->id,
        'start_record_id' => $manualOtStart->id,
        'clock_out_record_id' => $manualClockOut->id,
        'scheduled_start_at' => $actualOvertimeStartAt->copy()->subMinutes(5),
        'timezone' => 'Asia/Makassar',
        'state' => OvertimeState::Completed,
        'approval_status' => OvertimeApprovalStatus::Approved,
        'finalization_source' => OvertimeFinalizationSource::Manual,
        'final_start_at' => $actualOvertimeStartAt,
        'final_end_at' => $manualEnd,
        'finalized_at' => $actualClockOutAt,
        'finalized_by' => $admin->id,
    ]);

    $correctedManualOutLocal = $actualClockOutAt->copy()->addMinutes(40)->setTimezone('Asia/Makassar')->startOfMinute();
    $this->actingAs($admin)->post(route('admin.kehadiran.correct-timestamp', $manualClockOut), [
        'recorded_at_local' => $correctedManualOutLocal->format('Y-m-d\TH:i'),
        'reason' => 'Koreksi waktu pulang biasa setelah lembur manual.',
    ])->assertRedirect();

    expect($manualOvertime->fresh()->final_end_at->toISOString())
        ->toBe($manualEnd->copy()->utc()->toISOString())
        ->and($manualOvertime->fresh()->finalization_source)->toBe(OvertimeFinalizationSource::Manual);
});

it('allows updating timezone and work_type alongside recorded_at_local without overwriting raw columns and preserves them when omitted later', function () {
    $employeeUser = User::factory()->create();
    $employee = Employee::create(['user_id' => $employeeUser->id]);
    $originalTime = now()->subHours(4)->startOfMinute();
    $record = AttendanceRecord::create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => $originalTime,
        'timezone' => AppTimezone::Wita->value,
        'attendance_date' => $originalTime->copy()->setTimezone(AppTimezone::Wita->value)->toDateString(),
    ]);
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

    $correctedWib = $originalTime->copy()->subMinutes(20)->setTimezone(AppTimezone::Wib->value)->startOfMinute();

    $this->actingAs($admin)->post(route('admin.kehadiran.correct-timestamp', $record), [
        'recorded_at_local' => $correctedWib->format('Y-m-d\TH:i'),
        'timezone' => AppTimezone::Wib->value,
        'work_type' => WorkType::Onsite->value,
        'reason' => 'Pegawai pindah lokasi onsite di zona WIB.',
    ])->assertRedirect();

    $fresh = $record->fresh('approvedCorrection');
    expect($fresh->timezone)->toBe(AppTimezone::Wita->value)
        ->and($fresh->work_type)->toBe(WorkType::Office)
        ->and($fresh->recorded_at->format('Y-m-d H:i:s'))->toBe($originalTime->format('Y-m-d H:i:s'))
        ->and($fresh->effectiveTimezone())->toBe(AppTimezone::Wib->value)
        ->and($fresh->effectiveWorkType())->toBe(WorkType::Onsite)
        ->and($fresh->effectiveRecordedAtLocal()->format('Y-m-d H:i'))->toBe($correctedWib->format('Y-m-d H:i'));

    $followUpWib = $correctedWib->copy()->addMinutes(5);
    $this->actingAs($admin)->post(route('admin.kehadiran.correct-timestamp', $record), [
        'recorded_at_local' => $followUpWib->format('Y-m-d\TH:i'),
        'reason' => 'Penyesuaian ulang menit tanpa mengubah zona waktu dan jenis kerja.',
    ])->assertRedirect();

    $afterFollowUp = $record->fresh('approvedCorrection');
    expect($afterFollowUp->effectiveTimezone())->toBe(AppTimezone::Wib->value)
        ->and($afterFollowUp->effectiveWorkType())->toBe(WorkType::Onsite)
        ->and($afterFollowUp->effectiveRecordedAtLocal()->format('Y-m-d H:i'))->toBe($followUpWib->format('Y-m-d H:i'));
});

it('rejects non-indonesian timezone or invalid work_type on timestamp correction', function () {
    $employeeUser = User::factory()->create();
    $employee = Employee::create(['user_id' => $employeeUser->id]);
    $originalTime = now()->subHours(3)->startOfMinute();
    $record = AttendanceRecord::create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => $originalTime,
        'timezone' => AppTimezone::Wita->value,
        'attendance_date' => $originalTime->copy()->setTimezone(AppTimezone::Wita->value)->toDateString(),
    ]);
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

    $this->actingAs($admin)->post(route('admin.kehadiran.correct-timestamp', $record), [
        'recorded_at_local' => $originalTime->copy()->setTimezone(AppTimezone::Wita->value)->format('Y-m-d\TH:i'),
        'timezone' => AppTimezone::Utc->value,
        'work_type' => 'remote',
        'reason' => 'Input tidak valid seharusnya ditolak.',
    ])->assertSessionHasErrors(['timezone', 'work_type']);

    expect($record->fresh()->approvedCorrection)->toBeNull();
});
