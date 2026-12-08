<?php

use App\Actions\Attendance\RecordAttendance;
use App\Actions\Overtime\ConfirmOvertimeStart;
use App\Enums\AppTimezone;
use App\Enums\AttendanceCorrectionStatus;
use App\Enums\AttendanceType;
use App\Enums\GeoLocationStatus;
use App\Enums\OvertimeApprovalStatus;
use App\Enums\OvertimeState;
use App\Enums\TimezoneSource;
use App\Enums\UserRole;
use App\Enums\WorkType;
use App\Livewire\Employee\AttendancePage;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\OvertimeRequest;
use App\Models\User;
use App\Services\Attendance\DailyAttendanceStatusService;
use App\Support\Attendance\AttendanceSelfie;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

afterEach(function (): void {
    Carbon::setTestNow();
});

function flexibleAttendanceEmployee(): Employee
{
    $user = User::factory()->create(['email_verified_at' => now()]);
    $user->forceFill(['role' => UserRole::Employee, 'is_active' => true])->save();

    return Employee::query()->create([
        'user_id' => $user->id,
        'joined_at' => now()->toDateString(),
    ]);
}

function flexibleAttendancePhoto(): UploadedFile
{
    return UploadedFile::fake()->createWithContent(
        'attendance.png',
        base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/b1cAAAAASUVORK5CYII='),
    );
}

it('allows different timezone and work type on clock-out while preserving session anchor, attendance date, and UTC duration', function () {
    Storage::fake(AttendanceSelfie::DISK);

    $employee = flexibleAttendanceEmployee();
    $action = app(RecordAttendance::class);

    // 08:00 WIB = 01:00 UTC
    Carbon::setTestNow('2026-12-08 01:00:00 UTC');
    $clockIn = $action->handle(
        employee: $employee,
        type: AttendanceType::ClockIn,
        workType: WorkType::Office,
        latitude: -6.2088,
        longitude: 106.8456,
        accuracy: 15,
        selfie: flexibleAttendancePhoto(),
        timezone: AppTimezone::Wib,
    );

    // 18:00 WITA = 10:00 UTC (9 hours = 540 minutes later)
    Carbon::setTestNow('2026-12-08 10:00:00 UTC');
    $clockOut = $action->handle(
        employee: $employee,
        type: AttendanceType::ClockOut,
        workType: WorkType::Onsite,
        latitude: -5.1477,
        longitude: 119.4327,
        accuracy: 15,
        selfie: flexibleAttendancePhoto(),
        timezone: AppTimezone::Wita,
    );

    expect($clockOut->timezone)->toBe('Asia/Makassar')
        ->and($clockOut->work_type)->toBe(WorkType::Onsite)
        ->and($clockOut->timezone_source)->toBe(TimezoneSource::Manual)
        ->and($clockOut->session_anchor_id)->toBe($clockIn->id)
        ->and($clockOut->attendance_date->toDateString())->toBe($clockIn->attendance_date->toDateString());

    $daily = app(DailyAttendanceStatusService::class)->forEmployeeDate($employee, '2026-12-08');

    expect($daily['status'])->toBe('present')
        ->and($daily['events'])->toHaveCount(2)
        ->and((int) $clockIn->effectiveRecordedAt()->diffInMinutes($clockOut->effectiveRecordedAt()))->toBe(540);
});

it('groups cross-midnight cross-timezone clock-out under the clock-in local attendance date', function () {
    Storage::fake(AttendanceSelfie::DISK);

    $employee = flexibleAttendanceEmployee();
    $action = app(RecordAttendance::class);

    // 23:30 WIB on 2026-12-08 = 16:30 UTC on 2026-12-08
    Carbon::setTestNow('2026-12-08 16:30:00 UTC');
    $clockIn = $action->handle(
        employee: $employee,
        type: AttendanceType::ClockIn,
        workType: WorkType::Office,
        latitude: -6.2088,
        longitude: 106.8456,
        accuracy: 15,
        selfie: flexibleAttendancePhoto(),
        timezone: AppTimezone::Wib,
    );

    // 02:30 WITA on 2026-12-09 = 18:30 UTC on 2026-12-08 (120 minutes later)
    Carbon::setTestNow('2026-12-08 18:30:00 UTC');
    $clockOut = $action->handle(
        employee: $employee,
        type: AttendanceType::ClockOut,
        workType: WorkType::Onsite,
        latitude: -5.1477,
        longitude: 119.4327,
        accuracy: 15,
        selfie: flexibleAttendancePhoto(),
        timezone: AppTimezone::Wita,
    );

    expect($clockIn->attendance_date->toDateString())->toBe('2026-12-08')
        ->and($clockOut->attendance_date->toDateString())->toBe('2026-12-08')
        ->and($clockOut->session_anchor_id)->toBe($clockIn->id)
        ->and($clockOut->timezone)->toBe('Asia/Makassar')
        ->and($clockOut->work_type)->toBe(WorkType::Onsite)
        ->and($clockOut->timezone_source)->toBe(TimezoneSource::Manual);

    $service = app(DailyAttendanceStatusService::class);
    $dec8 = $service->forEmployeeDate($employee, '2026-12-08');
    $dec9 = $service->forEmployeeDate($employee, '2026-12-09');

    expect($dec8['status'])->toBe('present')
        ->and($dec8['events'])->toHaveCount(2)
        ->and((int) $clockIn->effectiveRecordedAt()->diffInMinutes($clockOut->effectiveRecordedAt()))->toBe(120)
        ->and($dec9['status'])->toBe('no_record')
        ->and($dec9['events'])->toHaveCount(0);
});

it('accepts explicit work type and timezone on ConfirmOvertimeStart while locking anchor and updating overtime timezone', function () {
    Storage::fake(AttendanceSelfie::DISK);
    Carbon::setTestNow('2026-12-08 01:00:00 UTC');

    $employee = flexibleAttendanceEmployee();
    $clockIn = app(RecordAttendance::class)->handle(
        employee: $employee,
        type: AttendanceType::ClockIn,
        workType: WorkType::Office,
        latitude: -6.2088,
        longitude: 106.8456,
        accuracy: 15,
        selfie: flexibleAttendancePhoto(),
        timezone: AppTimezone::Wib,
    );

    $overtime = OvertimeRequest::query()->create([
        'employee_id' => $employee->id,
        'clock_in_record_id' => $clockIn->id,
        'session_date' => $clockIn->attendance_date->toDateString(),
        'scheduled_start_at' => now()->addHours(8),
        'timezone' => 'Asia/Jakarta',
        'state' => OvertimeState::Scheduled,
        'approval_status' => OvertimeApprovalStatus::Approved,
    ]);

    Carbon::setTestNow('2026-12-08 09:30:00 UTC');

    $overtimeStart = app(ConfirmOvertimeStart::class)->handle(
        employee: $employee,
        overtime: $overtime,
        latitude: -2.5916,
        longitude: 140.6690,
        accuracy: 15,
        addressSnapshot: 'Jayapura',
        selfie: flexibleAttendancePhoto(),
        workType: WorkType::Onsite,
        timezone: AppTimezone::Wit,
    );

    expect($overtimeStart->work_type)->toBe(WorkType::Onsite)
        ->and($overtimeStart->timezone)->toBe('Asia/Jayapura')
        ->and($overtimeStart->timezone_source)->toBe(TimezoneSource::Manual)
        ->and($overtimeStart->session_anchor_id)->toBe($clockIn->id)
        ->and($overtimeStart->attendance_date->toDateString())->toBe($clockIn->attendance_date->toDateString())
        ->and($overtime->fresh()->timezone)->toBe('Asia/Jayapura');
});

it('rejects non-Indonesian timezone on clock-out and overtime start with ValidationException on timezone', function () {
    Storage::fake(AttendanceSelfie::DISK);
    Carbon::setTestNow('2026-12-08 01:00:00 UTC');

    $employee = flexibleAttendanceEmployee();
    $clockIn = app(RecordAttendance::class)->handle(
        employee: $employee,
        type: AttendanceType::ClockIn,
        workType: WorkType::Office,
        latitude: -6.2088,
        longitude: 106.8456,
        accuracy: 15,
        selfie: flexibleAttendancePhoto(),
        timezone: AppTimezone::Wib,
    );

    $overtime = OvertimeRequest::query()->create([
        'employee_id' => $employee->id,
        'clock_in_record_id' => $clockIn->id,
        'session_date' => $clockIn->attendance_date->toDateString(),
        'scheduled_start_at' => now()->addHour(),
        'timezone' => 'Asia/Jakarta',
        'state' => OvertimeState::Scheduled,
        'approval_status' => OvertimeApprovalStatus::Approved,
    ]);

    Carbon::setTestNow('2026-12-08 03:00:00 UTC');

    try {
        app(ConfirmOvertimeStart::class)->handle(
            employee: $employee,
            overtime: $overtime,
            latitude: -6.2088,
            longitude: 106.8456,
            accuracy: 15,
            addressSnapshot: 'Jakarta',
            selfie: flexibleAttendancePhoto(),
            workType: WorkType::Office,
            timezone: AppTimezone::Utc,
        );
        $this->fail('Expected ValidationException for UTC on ConfirmOvertimeStart');
    } catch (ValidationException $exception) {
        expect($exception->errors())->toHaveKey('timezone');
    }

    $overtime->update([
        'state' => OvertimeState::Cancelled,
        'cancelled_at' => now(),
    ]);

    try {
        app(RecordAttendance::class)->handle(
            employee: $employee,
            type: AttendanceType::ClockOut,
            workType: WorkType::Office,
            latitude: -6.2088,
            longitude: 106.8456,
            accuracy: 15,
            selfie: flexibleAttendancePhoto(),
            timezone: AppTimezone::Utc,
        );
        $this->fail('Expected ValidationException for UTC on ClockOut');
    } catch (ValidationException $exception) {
        expect($exception->errors())->toHaveKey('timezone');
    }
});

it('prefills and submits flexible work type and timezone on AttendancePage across overtime_start and clock_out modes', function () {
    Storage::fake(AttendanceSelfie::DISK);
    Carbon::setTestNow('2026-12-08 01:00:00 UTC');

    $employee = flexibleAttendanceEmployee();
    $clockIn = app(RecordAttendance::class)->handle(
        employee: $employee,
        type: AttendanceType::ClockIn,
        workType: WorkType::Office,
        latitude: -6.2088,
        longitude: 106.8456,
        accuracy: 15,
        selfie: flexibleAttendancePhoto(),
        timezone: AppTimezone::Wib,
    );

    $overtime = OvertimeRequest::query()->create([
        'employee_id' => $employee->id,
        'clock_in_record_id' => $clockIn->id,
        'session_date' => $clockIn->attendance_date->toDateString(),
        'scheduled_start_at' => now()->addHours(8),
        'timezone' => 'Asia/Jakarta',
        'state' => OvertimeState::Scheduled,
        'approval_status' => OvertimeApprovalStatus::Approved,
    ]);

    Carbon::setTestNow('2026-12-08 09:30:00 UTC');

    Livewire::actingAs($employee->user)
        ->test(AttendancePage::class)
        ->assertSet('mode', 'overtime_start')
        ->assertSet('workType', WorkType::Office->value)
        ->assertSet('timezone', AppTimezone::Wib->value)
        ->assertSee('name="workType"', false)
        ->assertSee('name="timezone"', false)
        ->set('workType', WorkType::Onsite->value)
        ->set('timezone', AppTimezone::Wita->value)
        ->set('latitude', -5.1477)
        ->set('longitude', 119.4327)
        ->set('accuracy', 15)
        ->set('selfie', flexibleAttendancePhoto())
        ->call('confirm', 'overtime_start')
        ->assertHasNoErrors()
        ->assertSee('Onsite')
        ->assertSee('WITA')
        ->call('submit', 'overtime_start')
        ->assertHasNoErrors()
        ->assertSet('mode', 'clock_out')
        ->assertSet('workType', WorkType::Onsite->value)
        ->assertSet('timezone', AppTimezone::Wita->value);

    $overtimeStart = $employee->attendanceRecords()
        ->where('type', AttendanceType::OvertimeStart)
        ->sole();

    expect($overtimeStart->work_type)->toBe(WorkType::Onsite)
        ->and($overtimeStart->timezone)->toBe('Asia/Makassar')
        ->and($overtimeStart->timezone_source)->toBe(TimezoneSource::Manual)
        ->and($overtime->fresh()->timezone)->toBe('Asia/Makassar');

    Carbon::setTestNow('2026-12-08 11:00:00 UTC');

    Livewire::actingAs($employee->user)
        ->test(AttendancePage::class)
        ->assertSet('mode', 'clock_out')
        ->assertSet('workType', WorkType::Onsite->value)
        ->assertSet('timezone', AppTimezone::Wita->value)
        ->assertSee('name="workType"', false)
        ->assertSee('name="timezone"', false)
        ->set('workType', WorkType::Office->value)
        ->set('timezone', AppTimezone::Wit->value)
        ->set('latitude', -2.5916)
        ->set('longitude', 140.6690)
        ->set('accuracy', 15)
        ->set('selfie', flexibleAttendancePhoto())
        ->call('confirm', 'clock_out')
        ->assertHasNoErrors()
        ->assertSee('Kantor')
        ->assertSee('WIT')
        ->call('submit', 'clock_out')
        ->assertHasNoErrors()
        ->assertSet('workType', WorkType::Office->value)
        ->assertSet('timezone', AppTimezone::Wita->value);

    $clockOut = $employee->attendanceRecords()
        ->where('type', AttendanceType::ClockOut)
        ->sole();

    expect($clockOut->work_type)->toBe(WorkType::Office)
        ->and($clockOut->timezone)->toBe('Asia/Jayapura')
        ->and($clockOut->timezone_source)->toBe(TimezoneSource::Manual)
        ->and($clockOut->session_anchor_id)->toBe($clockIn->id)
        ->and($clockOut->attendance_date->toDateString())->toBe($clockIn->attendance_date->toDateString());
});

it('returns approved correction timezone, work type, and local timestamp from effective accessors without mutating raw columns', function () {
    $employee = flexibleAttendanceEmployee();
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

    $rawTime = Carbon::parse('2026-12-08 01:00:00 UTC');
    $record = AttendanceRecord::query()->create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => $rawTime,
        'timezone' => AppTimezone::Wib->value,
        'timezone_source' => TimezoneSource::Manual,
        'attendance_date' => '2026-12-08',
    ]);

    expect($record->effectiveTimezone())->toBe('Asia/Jakarta')
        ->and($record->effectiveWorkType())->toBe(WorkType::Office)
        ->and($record->effectiveRecordedAtLocal()->timezoneName)->toBe('Asia/Jakarta')
        ->and($record->effectiveRecordedAtLocal()->format('Y-m-d H:i'))->toBe('2026-12-08 08:00');

    $correctedTime = Carbon::parse('2026-12-08 02:30:00 UTC');
    AttendanceCorrection::query()->create([
        'employee_id' => $employee->id,
        'attendance_record_id' => $record->id,
        'session_anchor_id' => $record->id,
        'kind' => 'time_correction',
        'requested_type' => AttendanceType::ClockIn,
        'requested_recorded_at' => $correctedTime,
        'work_type' => WorkType::Onsite,
        'timezone' => AppTimezone::Wita->value,
        'attendance_date' => '2026-12-08',
        'reason' => 'Koreksi lokasi kerja dan zona waktu dari admin.',
        'status' => AttendanceCorrectionStatus::Approved,
        'reviewed_by' => $admin->id,
        'reviewed_at' => now(),
    ]);

    $fresh = $record->fresh(['approvedCorrection']);

    expect($fresh->effectiveTimezone())->toBe('Asia/Makassar')
        ->and($fresh->effectiveWorkType())->toBe(WorkType::Onsite)
        ->and($fresh->effectiveRecordedAtLocal()->timezoneName)->toBe('Asia/Makassar')
        ->and($fresh->effectiveRecordedAtLocal()->format('Y-m-d H:i'))->toBe('2026-12-08 10:30')
        ->and($fresh->timezone)->toBe('Asia/Jakarta')
        ->and($fresh->work_type)->toBe(WorkType::Office)
        ->and($fresh->recorded_at->toIso8601String())->toBe('2026-12-08T01:00:00+00:00');
});

it('uses effectiveTimezone in DailyAttendanceStatusService when checking open session date attribution', function () {
    $employee = flexibleAttendanceEmployee();
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

    // 2026-12-08 16:30 UTC is Dec 8 in WIB, Dec 9 in WITA
    $rawTime = Carbon::parse('2026-12-08 16:30:00 UTC');
    $clockIn = AttendanceRecord::query()->create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => $rawTime,
        'timezone' => AppTimezone::Wib->value,
        'timezone_source' => TimezoneSource::Manual,
        'location_status' => GeoLocationStatus::Captured,
        'attendance_date' => '2026-12-08',
    ]);

    AttendanceCorrection::query()->create([
        'employee_id' => $employee->id,
        'attendance_record_id' => $clockIn->id,
        'session_anchor_id' => $clockIn->id,
        'kind' => 'time_correction',
        'requested_type' => AttendanceType::ClockIn,
        'requested_recorded_at' => $rawTime,
        'work_type' => WorkType::Onsite,
        'timezone' => AppTimezone::Wita->value,
        'attendance_date' => '2026-12-09',
        'reason' => 'Pegawai ternyata masuk di zona WITA.',
        'status' => AttendanceCorrectionStatus::Approved,
        'reviewed_by' => $admin->id,
        'reviewed_at' => now(),
    ]);

    // At 2026-12-08 17:00 UTC -> 00:00 WIB (Dec 9), 01:00 WITA (Dec 9)
    // Wait: check at 2026-12-08 16:45 UTC -> 23:45 WIB (Dec 8), 00:45 WITA (Dec 9)
    $result = app(DailyAttendanceStatusService::class)->resolveStatus(
        events: collect([$clockIn->fresh('approvedCorrection')]),
        leaveRequests: collect(),
        correction: null,
        date: '2026-12-09',
        asOf: '2026-12-08 16:45:00 UTC',
    );

    expect($result['status'])->toBe('incomplete')
        ->and($result['needs_review'])->toBeFalse();
});
