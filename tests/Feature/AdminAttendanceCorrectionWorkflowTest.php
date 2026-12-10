<?php

use App\Enums\AppTimezone;
use App\Enums\AttendanceCorrectionStatus;
use App\Enums\AttendanceRecordSource;
use App\Enums\AttendanceType;
use App\Enums\DailyAttendanceStatus;
use App\Enums\GeoLocationStatus;
use App\Enums\LeaveRequestStatus;
use App\Enums\OvertimeApprovalStatus;
use App\Enums\OvertimeFinalizationSource;
use App\Enums\OvertimeState;
use App\Enums\TimezoneSource;
use App\Enums\UserRole;
use App\Enums\WorkType;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceRecord;
use App\Models\AuditLog;
use App\Models\DailyStatusCorrection;
use App\Models\Employee;
use App\Models\EmploymentPeriod;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\OvertimeRequest;
use App\Models\User;
use App\Notifications\AttendanceCorrectedNotification;
use App\Services\Attendance\DailyAttendanceStatusService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;

afterEach(function (): void {
    Carbon::setTestNow();
});

function correctionWorkflowAdmin(UserRole $role = UserRole::Admin, bool $withEmployee = false): User
{
    $user = User::factory()->create();
    $user->forceFill([
        'role' => $role,
        'is_active' => true,
        'must_change_password' => false,
    ])->save();

    if ($withEmployee) {
        Employee::create(['user_id' => $user->id]);
    }

    return $user->fresh();
}

function correctionWorkflowEmployee(string $name = 'Pegawai Koreksi'): Employee
{
    $user = User::factory()->create(['name' => $name]);
    $user->forceFill([
        'role' => UserRole::Employee,
        'is_active' => true,
        'must_change_password' => false,
    ])->save();

    return Employee::create(['user_id' => $user->id])->load('user');
}

it('records forgot full day attendance with distinct per-event timezone and work type, clears prior non-present correction, audits, and notifies', function () {
    Notification::fake();
    Carbon::setTestNow(Carbon::parse('2026-12-08 04:00:00', 'UTC'));

    $admin = correctionWorkflowAdmin();
    $employee = correctionWorkflowEmployee();

    $priorSick = DailyStatusCorrection::create([
        'employee_id' => $employee->id,
        'attendance_date' => '2026-12-05',
        'status' => DailyAttendanceStatus::Sick,
        'reason' => 'Sempat ditandai sakit sebelum verifikasi.',
        'created_by' => $admin->id,
    ]);

    $response = $this->actingAs($admin)->post(route('admin.rekap-harian.forgot-full-day'), [
        'employee_id' => $employee->id,
        'clock_in_local' => '2026-12-05T08:00',
        'clock_in_timezone' => AppTimezone::Wib->value,
        'clock_in_work_type' => WorkType::Office->value,
        'clock_out_local' => '2026-12-05T18:00',
        'clock_out_timezone' => AppTimezone::Wita->value,
        'clock_out_work_type' => WorkType::Onsite->value,
        'include_overtime' => false,
        'reason' => 'Pegawai lupa absen seharian karena ponsel mati di lapangan.',
        'redirect_mode' => 'monthly',
        'redirect_month' => '2026-12',
        'redirect_employee_id' => $employee->id,
    ]);

    $response->assertRedirect(route('admin.rekap-harian', [
        'mode' => 'monthly',
        'month' => '2026-12',
        'employeeId' => $employee->id,
    ]));

    $correction = AttendanceCorrection::query()
        ->where('employee_id', $employee->id)
        ->where('kind', 'forgot_full_day')
        ->first();

    expect($correction)->not->toBeNull()
        ->and($correction->status)->toBe(AttendanceCorrectionStatus::Approved)
        ->and($correction->attendance_date?->toDateString())->toBe('2026-12-05')
        ->and($correction->reviewed_by)->toBe($admin->id);

    $records = AttendanceRecord::query()
        ->where('attendance_correction_id', $correction->id)
        ->orderBy('recorded_at')
        ->get();

    expect($records)->toHaveCount(2);

    $clockIn = $records->firstWhere('type', AttendanceType::ClockIn);
    $clockOut = $records->firstWhere('type', AttendanceType::ClockOut);

    expect($clockIn)->not->toBeNull()
        ->and($clockIn->source)->toBe(AttendanceRecordSource::Correction)
        ->and($clockIn->timezone_source)->toBe(TimezoneSource::Correction)
        ->and($clockIn->location_status)->toBe(GeoLocationStatus::Unavailable)
        ->and($clockIn->timezone)->toBe(AppTimezone::Wib->value)
        ->and($clockIn->work_type)->toBe(WorkType::Office)
        ->and($clockIn->recorded_at->toISOString())->toBe('2026-12-05T01:00:00.000000Z')
        ->and($clockOut)->not->toBeNull()
        ->and($clockOut->source)->toBe(AttendanceRecordSource::Correction)
        ->and($clockOut->timezone_source)->toBe(TimezoneSource::Correction)
        ->and($clockOut->location_status)->toBe(GeoLocationStatus::Unavailable)
        ->and($clockOut->timezone)->toBe(AppTimezone::Wita->value)
        ->and($clockOut->work_type)->toBe(WorkType::Onsite)
        ->and($clockOut->session_anchor_id)->toBe($clockIn->id)
        ->and($clockOut->attendance_date->toDateString())->toBe('2026-12-05')
        ->and($clockOut->recorded_at->toISOString())->toBe('2026-12-05T10:00:00.000000Z');

    expect(DailyStatusCorrection::query()->find($priorSick->id))->toBeNull();

    $daily = app(DailyAttendanceStatusService::class)->forEmployeeDate($employee, '2026-12-05');
    expect($daily['status'])->toBe(DailyAttendanceStatus::Present->value);

    expect(AuditLog::query()->where('action', 'attendance.forgot_full_day_recorded')->where('auditable_id', $correction->id)->exists())->toBeTrue();
    Notification::assertSentTo($employee->user, AttendanceCorrectedNotification::class);
});

it('records forgot full day with approved actual overtime when include_overtime is enabled', function () {
    Notification::fake();
    Carbon::setTestNow(Carbon::parse('2026-12-08 04:00:00', 'UTC'));

    $admin = correctionWorkflowAdmin();
    $employee = correctionWorkflowEmployee();

    $response = $this->actingAs($admin)->post(route('admin.rekap-harian.forgot-full-day'), [
        'employee_id' => $employee->id,
        'clock_in_local' => '2026-12-05T08:00',
        'clock_in_timezone' => AppTimezone::Wita->value,
        'clock_in_work_type' => WorkType::Office->value,
        'clock_out_local' => '2026-12-05T20:30',
        'clock_out_timezone' => AppTimezone::Wit->value,
        'clock_out_work_type' => WorkType::Onsite->value,
        'include_overtime' => true,
        'overtime_start_local' => '2026-12-05T17:00',
        'overtime_start_timezone' => AppTimezone::Wita->value,
        'overtime_start_work_type' => WorkType::Onsite->value,
        'reason' => 'Input lupa absen lengkap beserta jam lembur lapangan.',
    ]);

    $response->assertRedirect(route('admin.rekap-harian', ['date' => '2026-12-05']));

    $clockIn = AttendanceRecord::query()->where('employee_id', $employee->id)->where('type', AttendanceType::ClockIn)->firstOrFail();
    $overtimeStart = AttendanceRecord::query()->where('employee_id', $employee->id)->where('type', AttendanceType::OvertimeStart)->firstOrFail();
    $clockOut = AttendanceRecord::query()->where('employee_id', $employee->id)->where('type', AttendanceType::ClockOut)->firstOrFail();

    $overtime = OvertimeRequest::query()->where('employee_id', $employee->id)->first();

    expect($overtime)->not->toBeNull()
        ->and($overtime->clock_in_record_id)->toBe($clockIn->id)
        ->and($overtime->start_record_id)->toBe($overtimeStart->id)
        ->and($overtime->clock_out_record_id)->toBe($clockOut->id)
        ->and($overtime->approval_status)->toBe(OvertimeApprovalStatus::Approved)
        ->and($overtime->state)->toBe(OvertimeState::Completed)
        ->and($overtime->finalization_source)->toBe(OvertimeFinalizationSource::Actual)
        ->and($overtime->timezone)->toBe(AppTimezone::Wita->value)
        ->and($overtime->final_start_at?->toISOString())->toBe('2026-12-05T09:00:00.000000Z')
        ->and($overtime->final_end_at?->toISOString())->toBe('2026-12-05T11:30:00.000000Z')
        ->and($overtime->finalized_by)->toBe($admin->id)
        ->and($overtime->decided_by)->toBe($admin->id);
});

it('rejects forgot full day with zero partial records for invalid utc ordering across timezones, future timestamps, same-date session, or overlap', function () {
    Notification::fake();
    Carbon::setTestNow(Carbon::parse('2026-12-08 04:00:00', 'UTC'));

    $admin = correctionWorkflowAdmin();
    $employee = correctionWorkflowEmployee();

    // 1. Wall-clock later in WIT (10:00 WIT = 01:00 UTC) than WIB (09:00 WIB = 02:00 UTC)
    $this->actingAs($admin)->post(route('admin.rekap-harian.forgot-full-day'), [
        'employee_id' => $employee->id,
        'clock_in_local' => '2026-12-05T09:00',
        'clock_in_timezone' => AppTimezone::Wib->value,
        'clock_in_work_type' => WorkType::Office->value,
        'clock_out_local' => '2026-12-05T10:00',
        'clock_out_timezone' => AppTimezone::Wit->value,
        'clock_out_work_type' => WorkType::Onsite->value,
        'reason' => 'Seharusnya ditolak karena urutan UTC terbalik.',
    ])->assertStatus(422);

    expect(AttendanceRecord::query()->count())->toBe(0)
        ->and(AttendanceCorrection::query()->count())->toBe(0);

    // 2. Future timestamp (now is 2026-12-08 04:00 UTC = 12:00 WITA; 13:00 WITA is future)
    $this->actingAs($admin)->post(route('admin.rekap-harian.forgot-full-day'), [
        'employee_id' => $employee->id,
        'clock_in_local' => '2026-12-08T08:00',
        'clock_in_timezone' => AppTimezone::Wita->value,
        'clock_in_work_type' => WorkType::Office->value,
        'clock_out_local' => '2026-12-08T13:00',
        'clock_out_timezone' => AppTimezone::Wita->value,
        'clock_out_work_type' => WorkType::Office->value,
        'reason' => 'Seharusnya ditolak karena timestamp di masa depan.',
    ])->assertStatus(422);

    expect(AttendanceRecord::query()->count())->toBe(0)
        ->and(AttendanceCorrection::query()->count())->toBe(0);

    // 3. Overtime start outside [ClockIn, ClockOut]
    $this->actingAs($admin)->post(route('admin.rekap-harian.forgot-full-day'), [
        'employee_id' => $employee->id,
        'clock_in_local' => '2026-12-05T08:00',
        'clock_in_timezone' => AppTimezone::Wita->value,
        'clock_in_work_type' => WorkType::Office->value,
        'clock_out_local' => '2026-12-05T17:00',
        'clock_out_timezone' => AppTimezone::Wita->value,
        'clock_out_work_type' => WorkType::Office->value,
        'include_overtime' => true,
        'overtime_start_local' => '2026-12-05T18:00',
        'overtime_start_timezone' => AppTimezone::Wita->value,
        'overtime_start_work_type' => WorkType::Onsite->value,
        'reason' => 'Lembur setelah clock out harus ditolak.',
    ])->assertStatus(422);

    expect(AttendanceRecord::query()->count())->toBe(0)
        ->and(OvertimeRequest::query()->count())->toBe(0);

    // 4. Existing session on attendance_date
    $existingIn = AttendanceRecord::create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => Carbon::parse('2026-12-05 00:00:00', 'UTC'),
        'timezone' => AppTimezone::Wita->value,
        'attendance_date' => '2026-12-05',
    ]);
    AttendanceRecord::create([
        'employee_id' => $employee->id,
        'session_anchor_id' => $existingIn->id,
        'type' => AttendanceType::ClockOut,
        'work_type' => WorkType::Office,
        'recorded_at' => Carbon::parse('2026-12-05 04:00:00', 'UTC'),
        'timezone' => AppTimezone::Wita->value,
        'attendance_date' => '2026-12-05',
    ]);

    $this->actingAs($admin)->post(route('admin.rekap-harian.forgot-full-day'), [
        'employee_id' => $employee->id,
        'clock_in_local' => '2026-12-05T14:00',
        'clock_in_timezone' => AppTimezone::Wita->value,
        'clock_in_work_type' => WorkType::Office->value,
        'clock_out_local' => '2026-12-05T17:00',
        'clock_out_timezone' => AppTimezone::Wita->value,
        'clock_out_work_type' => WorkType::Office->value,
        'reason' => 'Tanggal yang sama sudah memiliki sesi.',
    ])->assertStatus(422);

    // 5. Overlap across midnight with previous session (prev session 2026-12-05 22:00 WITA -> 2026-12-06 06:00 WITA)
    $nightIn = AttendanceRecord::create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => Carbon::parse('2026-12-04 14:00:00', 'UTC'), // 22:00 WITA on Dec 4
        'timezone' => AppTimezone::Wita->value,
        'attendance_date' => '2026-12-04',
    ]);
    AttendanceRecord::create([
        'employee_id' => $employee->id,
        'session_anchor_id' => $nightIn->id,
        'type' => AttendanceType::ClockOut,
        'work_type' => WorkType::Office,
        'recorded_at' => Carbon::parse('2026-12-04 22:00:00', 'UTC'), // 06:00 WITA on Dec 5
        'timezone' => AppTimezone::Wita->value,
        'attendance_date' => '2026-12-04',
    ]);

    $this->actingAs($admin)->post(route('admin.rekap-harian.forgot-full-day'), [
        'employee_id' => $employee->id,
        'clock_in_local' => '2026-12-03T08:00',
        'clock_in_timezone' => AppTimezone::Wita->value,
        'clock_in_work_type' => WorkType::Office->value,
        'clock_out_local' => '2026-12-04T23:00', // Overlaps Dec 4 22:00 WITA session
        'clock_out_timezone' => AppTimezone::Wita->value,
        'clock_out_work_type' => WorkType::Office->value,
        'reason' => 'Bertumpuk dengan sesi malam hari berikutnya.',
    ])->assertStatus(422);

    expect(AttendanceCorrection::query()->count())->toBe(0);
    Notification::assertNothingSent();
});

it('completes clock out on an open anchor, clears non-present status, auto-finalizes overtime, audits, and notifies', function () {
    Notification::fake();
    Carbon::setTestNow(Carbon::parse('2026-12-08 04:00:00', 'UTC'));

    $admin = correctionWorkflowAdmin();
    $employee = correctionWorkflowEmployee();

    $clockIn = AttendanceRecord::create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => Carbon::parse('2026-12-06 00:00:00', 'UTC'), // 08:00 WITA
        'timezone' => AppTimezone::Wita->value,
        'attendance_date' => '2026-12-06',
    ]);
    $overtimeStart = AttendanceRecord::create([
        'employee_id' => $employee->id,
        'session_anchor_id' => $clockIn->id,
        'type' => AttendanceType::OvertimeStart,
        'work_type' => WorkType::Onsite,
        'recorded_at' => Carbon::parse('2026-12-06 09:00:00', 'UTC'), // 17:00 WITA
        'timezone' => AppTimezone::Wita->value,
        'attendance_date' => '2026-12-06',
    ]);
    $overtime = OvertimeRequest::create([
        'employee_id' => $employee->id,
        'session_date' => '2026-12-06',
        'clock_in_record_id' => $clockIn->id,
        'start_record_id' => $overtimeStart->id,
        'scheduled_start_at' => Carbon::parse('2026-12-06 08:50:00', 'UTC'),
        'timezone' => AppTimezone::Wita->value,
        'state' => OvertimeState::InProgress,
        'approval_status' => OvertimeApprovalStatus::Approved,
        'decided_by' => $admin->id,
        'decided_at' => now()->subDay(),
        'photo_confirmed_at' => Carbon::parse('2026-12-06 09:00:00', 'UTC'),
    ]);

    DailyStatusCorrection::create([
        'employee_id' => $employee->id,
        'attendance_date' => '2026-12-06',
        'status' => DailyAttendanceStatus::Sick,
        'reason' => 'Sempat ditandai sakit sementara.',
        'created_by' => $admin->id,
    ]);

    // 5 hours of overtime (> 4h threshold => NeedsReview)
    $response = $this->actingAs($admin)->post(route('admin.rekap-harian.complete-clock-out'), [
        'employee_id' => $employee->id,
        'session_anchor_id' => $clockIn->id,
        'clock_out_local' => '2026-12-06T23:00',
        'clock_out_timezone' => AppTimezone::Wit->value, // 23:00 WIT = 14:00 UTC => 5h after 09:00 UTC
        'clock_out_work_type' => WorkType::Onsite->value,
        'reason' => 'Pegawai lupa clock out setelah menyelesaikan lembur onsite.',
    ]);

    $response->assertRedirect(route('admin.rekap-harian', ['date' => '2026-12-06']));

    $clockOut = AttendanceRecord::query()
        ->where('session_anchor_id', $clockIn->id)
        ->where('type', AttendanceType::ClockOut)
        ->first();

    expect($clockOut)->not->toBeNull()
        ->and($clockOut->source)->toBe(AttendanceRecordSource::Correction)
        ->and($clockOut->timezone_source)->toBe(TimezoneSource::Correction)
        ->and($clockOut->timezone)->toBe(AppTimezone::Wit->value)
        ->and($clockOut->work_type)->toBe(WorkType::Onsite)
        ->and($clockOut->recorded_at->toISOString())->toBe('2026-12-06T14:00:00.000000Z')
        ->and($clockOut->attendance_date->toDateString())->toBe('2026-12-06');

    expect(DailyStatusCorrection::query()->where('employee_id', $employee->id)->whereDate('attendance_date', '2026-12-06')->exists())->toBeFalse();

    $freshOvertime = $overtime->fresh();
    expect($freshOvertime->clock_out_record_id)->toBe($clockOut->id)
        ->and($freshOvertime->finalization_source)->toBe(OvertimeFinalizationSource::Actual)
        ->and($freshOvertime->final_start_at?->toISOString())->toBe('2026-12-06T09:00:00.000000Z')
        ->and($freshOvertime->final_end_at?->toISOString())->toBe('2026-12-06T14:00:00.000000Z')
        ->and($freshOvertime->state)->toBe(OvertimeState::NeedsReview);

    expect(AuditLog::query()->where('action', 'attendance.clock_out_completed')->exists())->toBeTrue();
    Notification::assertSentTo($employee->user, AttendanceCorrectedNotification::class);
});

it('rejects complete clock out if anchor already has clock out, or clock out <= clock in, or clock out <= overtime start', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-08 04:00:00', 'UTC'));

    $admin = correctionWorkflowAdmin();
    $employee = correctionWorkflowEmployee();

    $openAnchor = AttendanceRecord::create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => Carbon::parse('2026-12-06 00:00:00', 'UTC'), // 08:00 WITA
        'timezone' => AppTimezone::Wita->value,
        'attendance_date' => '2026-12-06',
    ]);
    AttendanceRecord::create([
        'employee_id' => $employee->id,
        'session_anchor_id' => $openAnchor->id,
        'type' => AttendanceType::OvertimeStart,
        'work_type' => WorkType::Office,
        'recorded_at' => Carbon::parse('2026-12-06 09:00:00', 'UTC'), // 17:00 WITA
        'timezone' => AppTimezone::Wita->value,
        'attendance_date' => '2026-12-06',
    ]);

    // Clock Out <= Clock In
    $this->actingAs($admin)->post(route('admin.rekap-harian.complete-clock-out'), [
        'employee_id' => $employee->id,
        'session_anchor_id' => $openAnchor->id,
        'clock_out_local' => '2026-12-06T07:30',
        'clock_out_timezone' => AppTimezone::Wita->value,
        'clock_out_work_type' => WorkType::Office->value,
        'reason' => 'Clock out sebelum clock in harus gagal.',
    ])->assertStatus(422);

    // Clock Out <= OvertimeStart
    $this->actingAs($admin)->post(route('admin.rekap-harian.complete-clock-out'), [
        'employee_id' => $employee->id,
        'session_anchor_id' => $openAnchor->id,
        'clock_out_local' => '2026-12-06T16:30',
        'clock_out_timezone' => AppTimezone::Wita->value,
        'clock_out_work_type' => WorkType::Office->value,
        'reason' => 'Clock out sebelum mulai lembur harus gagal.',
    ])->assertStatus(422);

    // Valid Clock Out first
    $this->actingAs($admin)->post(route('admin.rekap-harian.complete-clock-out'), [
        'employee_id' => $employee->id,
        'session_anchor_id' => $openAnchor->id,
        'clock_out_local' => '2026-12-06T19:00',
        'clock_out_timezone' => AppTimezone::Wita->value,
        'clock_out_work_type' => WorkType::Office->value,
        'reason' => 'Clock out sah untuk menutup sesi terbuka.',
    ])->assertRedirect();

    // Anchor already has Clock Out
    $this->actingAs($admin)->post(route('admin.rekap-harian.complete-clock-out'), [
        'employee_id' => $employee->id,
        'session_anchor_id' => $openAnchor->id,
        'clock_out_local' => '2026-12-06T20:00',
        'clock_out_timezone' => AppTimezone::Wita->value,
        'clock_out_work_type' => WorkType::Office->value,
        'reason' => 'Mencoba menambah clock out kedua pada sesi yang sama.',
    ])->assertStatus(422);
});

it('edits event timezone and work type without overwriting raw record, syncs overtime state across 4h boundary, and manages daily status corrections', function () {
    Notification::fake();
    Carbon::setTestNow(Carbon::parse('2026-12-08 04:00:00', 'UTC'));

    $admin = correctionWorkflowAdmin();
    $employee = correctionWorkflowEmployee();

    $clockIn = AttendanceRecord::create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => Carbon::parse('2026-12-05 00:00:00', 'UTC'), // 08:00 WITA
        'timezone' => AppTimezone::Wita->value,
        'attendance_date' => '2026-12-05',
    ]);
    $otStart = AttendanceRecord::create([
        'employee_id' => $employee->id,
        'session_anchor_id' => $clockIn->id,
        'type' => AttendanceType::OvertimeStart,
        'work_type' => WorkType::Office,
        'recorded_at' => Carbon::parse('2026-12-05 09:00:00', 'UTC'), // 17:00 WITA
        'timezone' => AppTimezone::Wita->value,
        'attendance_date' => '2026-12-05',
    ]);
    $clockOut = AttendanceRecord::create([
        'employee_id' => $employee->id,
        'session_anchor_id' => $clockIn->id,
        'type' => AttendanceType::ClockOut,
        'work_type' => WorkType::Office,
        'recorded_at' => Carbon::parse('2026-12-05 12:00:00', 'UTC'), // 20:00 WITA (3h OT)
        'timezone' => AppTimezone::Wita->value,
        'attendance_date' => '2026-12-05',
    ]);
    $overtime = OvertimeRequest::create([
        'employee_id' => $employee->id,
        'session_date' => '2026-12-05',
        'clock_in_record_id' => $clockIn->id,
        'start_record_id' => $otStart->id,
        'clock_out_record_id' => $clockOut->id,
        'scheduled_start_at' => Carbon::parse('2026-12-05 08:50:00', 'UTC'),
        'timezone' => AppTimezone::Wita->value,
        'state' => OvertimeState::Completed,
        'approval_status' => OvertimeApprovalStatus::Approved,
        'finalization_source' => OvertimeFinalizationSource::Actual,
        'final_start_at' => Carbon::parse('2026-12-05 09:00:00', 'UTC'),
        'final_end_at' => Carbon::parse('2026-12-05 12:00:00', 'UTC'),
        'finalized_at' => Carbon::parse('2026-12-05 12:00:00', 'UTC'),
    ]);

    $priorSickCorrection = DailyStatusCorrection::create([
        'employee_id' => $employee->id,
        'attendance_date' => '2026-12-05',
        'status' => DailyAttendanceStatus::Sick,
        'reason' => 'Ditandai sakit sebelumnya.',
        'created_by' => $admin->id,
    ]);

    // Step 1: Edit ClockOut to 22:00 WIB (15:00 UTC => 6h OT > 4h => NeedsReview), Onsite, WIB; removes prior non-present correction
    $this->actingAs($admin)->post(route('admin.kehadiran.correct-timestamp', $clockOut), [
        'recorded_at_local' => '2026-12-05T22:00',
        'timezone' => AppTimezone::Wib->value,
        'work_type' => WorkType::Onsite->value,
        'reason' => 'Pegawai pulang dari site Jakarta pukul 22:00 WIB.',
    ])->assertRedirect(route('admin.rekap-harian', ['date' => '2026-12-05']));

    $freshClockOut = $clockOut->fresh('approvedCorrection');
    expect($freshClockOut->recorded_at->toISOString())->toBe('2026-12-05T12:00:00.000000Z')
        ->and($freshClockOut->timezone)->toBe(AppTimezone::Wita->value)
        ->and($freshClockOut->work_type)->toBe(WorkType::Office)
        ->and($freshClockOut->effectiveTimezone())->toBe(AppTimezone::Wib->value)
        ->and($freshClockOut->effectiveWorkType())->toBe(WorkType::Onsite)
        ->and($freshClockOut->effectiveRecordedAtLocal()->format('Y-m-d H:i'))->toBe('2026-12-05 22:00')
        ->and($overtime->fresh()->state)->toBe(OvertimeState::NeedsReview)
        ->and(DailyStatusCorrection::query()->find($priorSickCorrection->id))->toBeNull();

    // Step 2: Edit ClockOut back to 19:30 WIB (12:30 UTC => 3h 30m OT <= 4h => Completed again)
    $presentCorrection = DailyStatusCorrection::create([
        'employee_id' => $employee->id,
        'attendance_date' => '2026-12-05',
        'status' => DailyAttendanceStatus::Present,
        'reason' => 'Konfirmasi hadir admin tetap harus dipertahankan.',
        'created_by' => $admin->id,
    ]);

    $this->actingAs($admin)->post(route('admin.kehadiran.correct-timestamp', $clockOut), [
        'recorded_at_local' => '2026-12-05T19:30',
        'timezone' => AppTimezone::Wib->value,
        'work_type' => WorkType::Onsite->value,
        'reason' => 'Perbaikan jam pulang menjadi 19:30 WIB setelah cek bukti.',
    ])->assertRedirect();

    expect($overtime->fresh()->state)->toBe(OvertimeState::Completed)
        ->and($overtime->fresh()->final_end_at?->toISOString())->toBe('2026-12-05T12:30:00.000000Z')
        ->and(DailyStatusCorrection::query()->find($presentCorrection->id))->not->toBeNull();
});

it('confirms present on needs_review pairs, leave conflicts, and mistaken non-present corrections', function () {
    Notification::fake();
    Carbon::setTestNow(Carbon::parse('2026-12-08 04:00:00', 'UTC'));

    $admin = correctionWorkflowAdmin();
    $employee = correctionWorkflowEmployee();

    $leaveType = LeaveType::create(['code' => 'cuti', 'name' => 'Cuti', 'is_active' => true]);
    LeaveRequest::create([
        'employee_id' => $employee->id,
        'leave_type_id' => $leaveType->id,
        'start_date' => '2026-12-05',
        'end_date' => '2026-12-05',
        'reason' => 'Cuti yang dibatalkan secara informal namun masih disetujui.',
        'status' => LeaveRequestStatus::Approved,
    ]);

    $clockIn = AttendanceRecord::create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => Carbon::parse('2026-12-05 00:00:00', 'UTC'),
        'timezone' => AppTimezone::Wita->value,
        'timezone_source' => TimezoneSource::Manual,
        'location_status' => GeoLocationStatus::Unavailable, // triggers NeedsReview
        'attendance_date' => '2026-12-05',
    ]);
    AttendanceRecord::create([
        'employee_id' => $employee->id,
        'session_anchor_id' => $clockIn->id,
        'type' => AttendanceType::ClockOut,
        'work_type' => WorkType::Office,
        'recorded_at' => Carbon::parse('2026-12-05 11:30:00', 'UTC'), // > 10h triggers NeedsReview
        'timezone' => AppTimezone::Wita->value,
        'timezone_source' => TimezoneSource::Manual,
        'location_status' => GeoLocationStatus::Captured,
        'attendance_date' => '2026-12-05',
    ]);

    DailyStatusCorrection::create([
        'employee_id' => $employee->id,
        'attendance_date' => '2026-12-05',
        'status' => DailyAttendanceStatus::Sick,
        'reason' => 'Salah klik status non-kehadiran oleh admin.',
        'created_by' => $admin->id,
    ]);

    $this->actingAs($admin)->post(route('admin.rekap-harian.confirm-present'), [
        'employee_id' => $employee->id,
        'attendance_date' => '2026-12-05',
        'reason' => 'Pegawai hadir penuh sesuai konfirmasi atasan langsung.',
        'redirect_mode' => 'monthly',
        'redirect_month' => '2026-12',
        'redirect_employee_id' => $employee->id,
    ])->assertRedirect(route('admin.rekap-harian', [
        'mode' => 'monthly',
        'month' => '2026-12',
        'employeeId' => $employee->id,
    ]));

    $daily = app(DailyAttendanceStatusService::class)->forEmployeeDate($employee, '2026-12-05');
    expect($daily['status'])->toBe(DailyAttendanceStatus::Present->value)
        ->and($daily['needs_review'])->toBeFalse()
        ->and($daily['correction']?->status)->toBe(DailyAttendanceStatus::Present);

    expect(AuditLog::query()->where('action', 'attendance.daily_status_confirmed_present')->exists())->toBeTrue();
    Notification::assertSentTo($employee->user, AttendanceCorrectedNotification::class);
});

it('rejects confirm present when no valid clock-in and clock-out pair exists or when pending or needs_review overtime exists', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-08 04:00:00', 'UTC'));

    $admin = correctionWorkflowAdmin();
    $employee = correctionWorkflowEmployee();

    // 1. Empty day
    $this->actingAs($admin)->post(route('admin.rekap-harian.confirm-present'), [
        'employee_id' => $employee->id,
        'attendance_date' => '2026-12-04',
        'reason' => 'Tidak ada event absensi.',
    ])->assertStatus(422);

    // 2. Open session (ClockIn without ClockOut)
    $openIn = AttendanceRecord::create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => Carbon::parse('2026-12-05 00:00:00', 'UTC'),
        'timezone' => AppTimezone::Wita->value,
        'attendance_date' => '2026-12-05',
    ]);

    $this->actingAs($admin)->post(route('admin.rekap-harian.confirm-present'), [
        'employee_id' => $employee->id,
        'attendance_date' => '2026-12-05',
        'reason' => 'Sesi masih terbuka tanpa clock out.',
    ])->assertStatus(422);

    // Complete ClockOut so pair exists, then add Pending Overtime
    $otStart = AttendanceRecord::create([
        'employee_id' => $employee->id,
        'session_anchor_id' => $openIn->id,
        'type' => AttendanceType::OvertimeStart,
        'work_type' => WorkType::Office,
        'recorded_at' => Carbon::parse('2026-12-05 09:00:00', 'UTC'),
        'timezone' => AppTimezone::Wita->value,
        'attendance_date' => '2026-12-05',
    ]);
    $clockOut = AttendanceRecord::create([
        'employee_id' => $employee->id,
        'session_anchor_id' => $openIn->id,
        'type' => AttendanceType::ClockOut,
        'work_type' => WorkType::Office,
        'recorded_at' => Carbon::parse('2026-12-05 11:00:00', 'UTC'),
        'timezone' => AppTimezone::Wita->value,
        'attendance_date' => '2026-12-05',
    ]);
    $overtime = OvertimeRequest::create([
        'employee_id' => $employee->id,
        'session_date' => '2026-12-05',
        'clock_in_record_id' => $openIn->id,
        'start_record_id' => $otStart->id,
        'clock_out_record_id' => $clockOut->id,
        'scheduled_start_at' => Carbon::parse('2026-12-05 08:50:00', 'UTC'),
        'timezone' => AppTimezone::Wita->value,
        'state' => OvertimeState::Completed,
        'approval_status' => OvertimeApprovalStatus::Pending,
    ]);

    $response = $this->actingAs($admin)->post(route('admin.rekap-harian.confirm-present'), [
        'employee_id' => $employee->id,
        'attendance_date' => '2026-12-05',
        'reason' => 'Mencoba konfirmasi hadir saat lembur masih pending.',
    ]);
    $response->assertStatus(422);
    expect($response->exception?->getMessage() ?? '')->toContain('Detail Lembur');

    // Approved but state = NeedsReview must also reject
    $overtime->update([
        'approval_status' => OvertimeApprovalStatus::Approved,
        'state' => OvertimeState::NeedsReview,
    ]);

    $this->actingAs($admin)->post(route('admin.rekap-harian.confirm-present'), [
        'employee_id' => $employee->id,
        'attendance_date' => '2026-12-05',
        'reason' => 'Mencoba konfirmasi hadir saat lembur masih perlu ditinjau.',
    ])->assertStatus(422);
});

it('restricts correctDailyStatus to non-present statuses and rejects Present with 422', function () {
    $admin = correctionWorkflowAdmin();
    $employee = correctionWorkflowEmployee();

    expect(DailyAttendanceStatus::correctionOptions())->toBe([
        DailyAttendanceStatus::Permission,
        DailyAttendanceStatus::Sick,
        DailyAttendanceStatus::Leave,
    ]);

    $this->actingAs($admin)->post(route('admin.rekap-harian.correct'), [
        'employee_id' => $employee->id,
        'attendance_date' => '2026-12-05',
        'status' => DailyAttendanceStatus::Present->value,
        'reason' => 'Tidak boleh menandai hadir tanpa event absensi.',
    ])->assertSessionHasErrors('status');

    foreach ([
        [DailyAttendanceStatus::Permission, 'izin'],
        [DailyAttendanceStatus::Sick, 'sakit'],
        [DailyAttendanceStatus::Leave, 'cuti'],
    ] as [$leaveStatus, $code]) {
        $leaveType = LeaveType::create([
            'code' => $code.'-status-options',
            'name' => $code,
            'daily_status' => $leaveStatus,
            'is_active' => true,
        ]);
        $employee->leaveRequests()->create([
            'leave_type_id' => $leaveType->id,
            'start_date' => '2026-12-05',
            'end_date' => '2026-12-05',
            'reason' => 'Permohonan dengan bukti lampiran yang sudah disetujui.',
            'attachment_path' => 'leave-attachments/'.$code.'.pdf',
            'status' => LeaveRequestStatus::Approved,
        ]);
    }

    foreach (DailyAttendanceStatus::correctionOptions() as $allowedStatus) {
        $this->actingAs($admin)->post(route('admin.rekap-harian.correct'), [
            'employee_id' => $employee->id,
            'attendance_date' => '2026-12-05',
            'status' => $allowedStatus->value,
            'reason' => 'Koreksi non-kehadiran valid untuk '.$allowedStatus->label().'.',
        ])->assertRedirect(route('admin.rekap-harian', ['date' => '2026-12-05']));
    }
});

it('enforces auth and self-correction 403 guards across all five correction endpoints', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-08 04:00:00', 'UTC'));

    $adminWithProfile = correctionWorkflowAdmin(UserRole::Admin, withEmployee: true);
    $selfEmployee = $adminWithProfile->employee;
    $regularEmployeeUser = correctionWorkflowEmployee('Pegawai Biasa')->user;
    $targetEmployee = correctionWorkflowEmployee('Pegawai Target');

    $selfOpenAnchor = AttendanceRecord::create([
        'employee_id' => $selfEmployee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => Carbon::parse('2026-12-05 00:00:00', 'UTC'),
        'timezone' => AppTimezone::Wita->value,
        'attendance_date' => '2026-12-05',
    ]);

    $targetOpenAnchor = AttendanceRecord::create([
        'employee_id' => $targetEmployee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => Carbon::parse('2026-12-05 00:00:00', 'UTC'),
        'timezone' => AppTimezone::Wita->value,
        'attendance_date' => '2026-12-05',
    ]);

    // 1. Admin targeting self -> HTTP 403 on all 5 endpoints
    $this->actingAs($adminWithProfile)->post(route('admin.rekap-harian.forgot-full-day'), [
        'employee_id' => $selfEmployee->id,
        'clock_in_local' => '2026-12-04T08:00',
        'clock_in_timezone' => AppTimezone::Wita->value,
        'clock_in_work_type' => WorkType::Office->value,
        'clock_out_local' => '2026-12-04T17:00',
        'clock_out_timezone' => AppTimezone::Wita->value,
        'clock_out_work_type' => WorkType::Office->value,
        'reason' => 'Self correction attempt.',
    ])->assertForbidden();

    $this->actingAs($adminWithProfile)->post(route('admin.rekap-harian.complete-clock-out'), [
        'employee_id' => $selfEmployee->id,
        'session_anchor_id' => $selfOpenAnchor->id,
        'clock_out_local' => '2026-12-05T17:00',
        'clock_out_timezone' => AppTimezone::Wita->value,
        'clock_out_work_type' => WorkType::Office->value,
        'reason' => 'Self complete clock out attempt.',
    ])->assertForbidden();

    $this->actingAs($adminWithProfile)->post(route('admin.kehadiran.correct-timestamp', $selfOpenAnchor), [
        'recorded_at_local' => '2026-12-05T08:15',
        'timezone' => AppTimezone::Wita->value,
        'work_type' => WorkType::Office->value,
        'reason' => 'Self edit event attempt.',
    ])->assertForbidden();

    $this->actingAs($adminWithProfile)->post(route('admin.rekap-harian.confirm-present'), [
        'employee_id' => $selfEmployee->id,
        'attendance_date' => '2026-12-05',
        'reason' => 'Self confirm present attempt.',
    ])->assertForbidden();

    $this->actingAs($adminWithProfile)->post(route('admin.rekap-harian.correct'), [
        'employee_id' => $selfEmployee->id,
        'attendance_date' => '2026-12-04',
        'status' => DailyAttendanceStatus::Sick->value,
        'reason' => 'Self non-present correction attempt.',
    ])->assertForbidden();

    // 2. Regular employee -> HTTP 403 on all 5 endpoints
    $this->actingAs($regularEmployeeUser)->post(route('admin.rekap-harian.forgot-full-day'), [
        'employee_id' => $targetEmployee->id,
        'clock_in_local' => '2026-12-04T08:00',
        'clock_in_timezone' => AppTimezone::Wita->value,
        'clock_in_work_type' => WorkType::Office->value,
        'clock_out_local' => '2026-12-04T17:00',
        'clock_out_timezone' => AppTimezone::Wita->value,
        'clock_out_work_type' => WorkType::Office->value,
        'reason' => 'Unauthorized employee attempt.',
    ])->assertForbidden();

    $this->actingAs($regularEmployeeUser)->post(route('admin.rekap-harian.complete-clock-out'), [
        'employee_id' => $targetEmployee->id,
        'session_anchor_id' => $targetOpenAnchor->id,
        'clock_out_local' => '2026-12-05T17:00',
        'clock_out_timezone' => AppTimezone::Wita->value,
        'clock_out_work_type' => WorkType::Office->value,
        'reason' => 'Unauthorized employee attempt.',
    ])->assertForbidden();

    $this->actingAs($regularEmployeeUser)->post(route('admin.kehadiran.correct-timestamp', $targetOpenAnchor), [
        'recorded_at_local' => '2026-12-05T08:15',
        'timezone' => AppTimezone::Wita->value,
        'work_type' => WorkType::Office->value,
        'reason' => 'Unauthorized employee attempt.',
    ])->assertForbidden();

    $this->actingAs($regularEmployeeUser)->post(route('admin.rekap-harian.confirm-present'), [
        'employee_id' => $targetEmployee->id,
        'attendance_date' => '2026-12-05',
        'reason' => 'Unauthorized employee attempt.',
    ])->assertForbidden();

    $this->actingAs($regularEmployeeUser)->post(route('admin.rekap-harian.correct'), [
        'employee_id' => $targetEmployee->id,
        'attendance_date' => '2026-12-04',
        'status' => DailyAttendanceStatus::Sick->value,
        'reason' => 'Unauthorized employee attempt.',
    ])->assertForbidden();
});

it('defaults complete clock out timezone and work type from latest session event and keeps rejected overtime in needs_review', function () {
    Notification::fake();
    Carbon::setTestNow(Carbon::parse('2026-12-08 04:00:00', 'UTC'));

    $admin = correctionWorkflowAdmin();
    $employee = correctionWorkflowEmployee();

    $clockIn = AttendanceRecord::create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => Carbon::parse('2026-12-06 00:00:00', 'UTC'), // 08:00 WITA
        'timezone' => AppTimezone::Wita->value,
        'attendance_date' => '2026-12-06',
    ]);
    $otStart = AttendanceRecord::create([
        'employee_id' => $employee->id,
        'session_anchor_id' => $clockIn->id,
        'type' => AttendanceType::OvertimeStart,
        'work_type' => WorkType::Onsite,
        'recorded_at' => Carbon::parse('2026-12-06 10:00:00', 'UTC'), // 17:00 WIB
        'timezone' => AppTimezone::Wib->value,
        'attendance_date' => '2026-12-06',
    ]);
    $overtime = OvertimeRequest::create([
        'employee_id' => $employee->id,
        'session_date' => '2026-12-06',
        'clock_in_record_id' => $clockIn->id,
        'start_record_id' => $otStart->id,
        'scheduled_start_at' => Carbon::parse('2026-12-06 09:50:00', 'UTC'),
        'timezone' => AppTimezone::Wib->value,
        'state' => OvertimeState::NeedsReview,
        'approval_status' => OvertimeApprovalStatus::Rejected,
        'decided_by' => $admin->id,
        'decided_at' => now()->subDay(),
        'decision_note' => 'Lembur ditolak.',
        'photo_confirmed_at' => Carbon::parse('2026-12-06 10:00:00', 'UTC'),
    ]);

    // Omit clock_out_timezone and clock_out_work_type -> inherit WIB + Onsite from OvertimeStart
    $this->actingAs($admin)->post(route('admin.rekap-harian.complete-clock-out'), [
        'employee_id' => $employee->id,
        'session_anchor_id' => $clockIn->id,
        'clock_out_local' => '2026-12-06T19:00', // 19:00 WIB = 12:00 UTC (2h <= 4h, but Rejected => NeedsReview)
        'reason' => 'Melengkapi clock out dengan fallback zona waktu event terakhir.',
    ])->assertRedirect();

    $clockOut = AttendanceRecord::query()
        ->where('session_anchor_id', $clockIn->id)
        ->where('type', AttendanceType::ClockOut)
        ->firstOrFail();

    expect($clockOut->timezone)->toBe(AppTimezone::Wib->value)
        ->and($clockOut->work_type)->toBe(WorkType::Onsite)
        ->and($clockOut->recorded_at->toISOString())->toBe('2026-12-06T12:00:00.000000Z')
        ->and($overtime->fresh()->state)->toBe(OvertimeState::NeedsReview);

    // Edit ClockOut while Rejected -> must remain NeedsReview
    $this->actingAs($admin)->post(route('admin.kehadiran.correct-timestamp', $clockOut), [
        'recorded_at_local' => '2026-12-06T18:30',
        'timezone' => AppTimezone::Wib->value,
        'work_type' => WorkType::Onsite->value,
        'reason' => 'Revisi jam pulang walaupun lembur ditolak.',
    ])->assertRedirect();

    expect($overtime->fresh()->state)->toBe(OvertimeState::NeedsReview)
        ->and($overtime->fresh()->final_end_at?->toISOString())->toBe('2026-12-06T11:30:00.000000Z');
});

it('rejects non-present status corrections outside the employee employment dates or in the future', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-10 04:00:00', 'UTC'));

    $employeeUser = correctionWorkflowAdmin(UserRole::Employee);
    $employee = Employee::create(['user_id' => $employeeUser->id, 'joined_at' => '2026-01-10']);
    EmploymentPeriod::create([
        'employee_id' => $employee->id,
        'started_at' => '2026-01-10',
        'ended_at' => '2026-11-30',
        'reason' => 'test',
    ]);
    $admin = correctionWorkflowAdmin();

    foreach (['2026-01-09', '2026-12-11', '2026-12-01'] as $date) {
        $this->actingAs($admin)->post(route('admin.rekap-harian.correct'), [
            'employee_id' => $employee->id,
            'attendance_date' => $date,
            'status' => DailyAttendanceStatus::Sick->value,
            'reason' => 'Pegawai tidak hadir pada tanggal ini.',
        ])->assertSessionHasErrors();
    }

    expect(DailyStatusCorrection::query()->where('employee_id', $employee->id)->count())->toBe(0);
});

it('rejects forgot full day before joined_at or outside the employment period', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-10 04:00:00', 'UTC'));

    $admin = correctionWorkflowAdmin();
    $employeeUser = correctionWorkflowAdmin(UserRole::Employee);
    $employee = Employee::create(['user_id' => $employeeUser->id, 'joined_at' => '2026-01-10']);
    EmploymentPeriod::create([
        'employee_id' => $employee->id,
        'started_at' => '2026-01-10',
        'ended_at' => '2026-11-30',
        'reason' => 'test',
    ]);

    foreach (['2026-01-09', '2026-12-01'] as $date) {
        $this->actingAs($admin)->post(route('admin.rekap-harian.forgot-full-day'), [
            'employee_id' => $employee->id,
            'clock_in_local' => $date.'T08:00',
            'clock_in_timezone' => AppTimezone::Wita->value,
            'clock_in_work_type' => WorkType::Office->value,
            'clock_out_local' => $date.'T17:00',
            'clock_out_timezone' => AppTimezone::Wita->value,
            'clock_out_work_type' => WorkType::Office->value,
            'reason' => 'Tanggal di luar masa kerja pegawai.',
        ])->assertSessionHasErrors('clock_in_local');
    }

    expect(AttendanceRecord::query()->where('employee_id', $employee->id)->count())->toBe(0)
        ->and(AttendanceCorrection::query()->where('employee_id', $employee->id)->count())->toBe(0);
});

it('requires an approved leave request with its required attachment for sick status corrections', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-10 04:00:00', 'UTC'));

    $employeeUser = correctionWorkflowAdmin(UserRole::Employee);
    $employee = Employee::create(['user_id' => $employeeUser->id, 'joined_at' => '2026-01-10']);
    EmploymentPeriod::create([
        'employee_id' => $employee->id,
        'started_at' => '2026-01-10',
        'reason' => 'test',
    ]);
    $admin = correctionWorkflowAdmin();

    $this->actingAs($admin)->post(route('admin.rekap-harian.correct'), [
        'employee_id' => $employee->id,
        'attendance_date' => '2026-12-08',
        'status' => DailyAttendanceStatus::Sick->value,
        'reason' => 'Pegawai sakit dan sudah menyerahkan bukti.',
    ])->assertSessionHasErrors();

    $type = LeaveType::create([
        'code' => 'sakit-correction-test',
        'name' => 'Sakit',
        'daily_status' => DailyAttendanceStatus::Sick,
        'is_active' => true,
    ]);
    $employee->leaveRequests()->create([
        'leave_type_id' => $type->id,
        'start_date' => '2026-12-08',
        'end_date' => '2026-12-09',
        'reason' => 'Pegawai sakit.',
        'attachment_path' => 'leave-attachments/medical.pdf',
        'status' => LeaveRequestStatus::Approved,
    ]);

    $this->actingAs($admin)->post(route('admin.rekap-harian.correct'), [
        'employee_id' => $employee->id,
        'attendance_date' => '2026-12-08',
        'status' => DailyAttendanceStatus::Sick->value,
        'reason' => 'Pegawai sakit dan sudah menyerahkan bukti.',
    ])->assertRedirect(route('admin.rekap-harian', ['date' => '2026-12-08']));

    expect(DailyStatusCorrection::query()->where('employee_id', $employee->id)->firstOrFail()->status)
        ->toBe(DailyAttendanceStatus::Sick);
});

it('preserves the original creator when an administrator updates a daily status correction', function () {
    $employee = correctionWorkflowEmployee();
    $creator = correctionWorkflowAdmin();
    $editor = correctionWorkflowAdmin();

    $leaveType = LeaveType::create([
        'code' => 'sakit-koreksi-kedua',
        'name' => 'Sakit',
        'daily_status' => DailyAttendanceStatus::Sick,
        'is_active' => true,
    ]);
    $employee->leaveRequests()->create([
        'leave_type_id' => $leaveType->id,
        'start_date' => '2026-12-08',
        'end_date' => '2026-12-08',
        'reason' => 'Bukti sakit untuk koreksi.',
        'attachment_path' => 'leave-attachments/sakit-2026-12-08.pdf',
        'status' => LeaveRequestStatus::Approved,
    ]);

    $correction = DailyStatusCorrection::create([
        'employee_id' => $employee->id,
        'attendance_date' => '2026-12-08',
        'status' => DailyAttendanceStatus::Sick,
        'reason' => 'Koreksi awal oleh admin pertama.',
        'created_by' => $creator->id,
    ]);

    $this->actingAs($editor)->post(route('admin.rekap-harian.correct'), [
        'employee_id' => $employee->id,
        'attendance_date' => '2026-12-08',
        'status' => DailyAttendanceStatus::Sick->value,
        'reason' => 'Keterangan koreksi diperbarui oleh admin kedua.',
    ])->assertRedirect(route('admin.rekap-harian', ['date' => '2026-12-08']));

    expect($correction->fresh()->created_by)->toBe($creator->id);
});

it('does not replace a rejected overtime request while recording forgotten full-day overtime', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-08 04:00:00', 'UTC'));
    Notification::fake();

    $admin = correctionWorkflowAdmin();
    $employee = correctionWorkflowEmployee();
    $rejected = OvertimeRequest::create([
        'employee_id' => $employee->id,
        'session_date' => '2026-12-05',
        'scheduled_start_at' => Carbon::parse('2026-12-05 09:00:00', 'UTC'),
        'scheduled_end_at' => Carbon::parse('2026-12-05 12:00:00', 'UTC'),
        'timezone' => AppTimezone::Wita->value,
        'state' => OvertimeState::Scheduled,
        'approval_status' => OvertimeApprovalStatus::Rejected,
        'decision_note' => 'Jadwal tidak disetujui.',
    ]);

    $this->actingAs($admin)->post(route('admin.rekap-harian.forgot-full-day'), [
        'employee_id' => $employee->id,
        'clock_in_local' => '2026-12-05T08:00',
        'clock_in_timezone' => AppTimezone::Wita->value,
        'clock_in_work_type' => WorkType::Office->value,
        'clock_out_local' => '2026-12-05T18:00',
        'clock_out_timezone' => AppTimezone::Wita->value,
        'clock_out_work_type' => WorkType::Office->value,
        'include_overtime' => true,
        'overtime_start_local' => '2026-12-05T17:00',
        'overtime_start_timezone' => AppTimezone::Wita->value,
        'overtime_start_work_type' => WorkType::Office->value,
        'reason' => 'Pegawai lupa absen seharian termasuk jam lembur.',
    ])->assertSessionHasErrors();

    expect($rejected->fresh()->approval_status)->toBe(OvertimeApprovalStatus::Rejected)
        ->and(AttendanceRecord::query()->where('employee_id', $employee->id)->count())->toBe(0);
});
