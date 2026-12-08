<?php

use App\Actions\Attendance\RecordAttendance;
use App\Enums\AppTimezone;
use App\Enums\AttendanceType;
use App\Enums\GeoLocationStatus;
use App\Enums\OvertimeApprovalStatus;
use App\Enums\OvertimeState;
use App\Enums\TimezoneSource;
use App\Enums\UserRole;
use App\Enums\WorkType;
use App\Livewire\Employee\AttendancePage;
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

function timezoneResolutionEmployee(): Employee
{
    $user = User::factory()->create(['email_verified_at' => now()]);
    $user->forceFill(['role' => UserRole::Employee, 'is_active' => true])->save();

    return Employee::query()->create([
        'user_id' => $user->id,
        'joined_at' => now()->toDateString(),
    ]);
}

function timezoneResolutionPhoto(): UploadedFile
{
    return UploadedFile::fake()->createWithContent(
        'attendance.png',
        base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/b1cAAAAASUVORK5CYII='),
    );
}

it('stores the manually chosen Indonesian timezone and Manual source on clock-in', function (
    AppTimezone $selectedTimezone,
) {
    Storage::fake(AttendanceSelfie::DISK);
    Carbon::setTestNow('2026-12-08 02:00:00 UTC');

    $employee = timezoneResolutionEmployee();

    $record = app(RecordAttendance::class)->handle(
        employee: $employee,
        type: AttendanceType::ClockIn,
        workType: WorkType::Onsite,
        latitude: -5.1477,
        longitude: 119.4327,
        accuracy: 15,
        selfie: timezoneResolutionPhoto(),
        timezone: $selectedTimezone,
    );

    expect($record->timezone)->toBe($selectedTimezone->value)
        ->and($record->timezone_source)->toBe(TimezoneSource::Manual);
})->with([
    'WIB' => [AppTimezone::Wib],
    'WITA' => [AppTimezone::Wita],
    'WIT' => [AppTimezone::Wit],
]);

it('derives attendance_date from the chosen Indonesian timezone across midnight', function () {
    Storage::fake(AttendanceSelfie::DISK);
    // 2026-12-08 16:30:00 UTC = 2026-12-08 23:30 WIB = 2026-12-09 00:30 WITA
    Carbon::setTestNow('2026-12-08 16:30:00 UTC');

    $wibEmployee = timezoneResolutionEmployee();
    $witaEmployee = timezoneResolutionEmployee();
    $action = app(RecordAttendance::class);

    $wibClockIn = $action->handle(
        employee: $wibEmployee,
        type: AttendanceType::ClockIn,
        workType: WorkType::Office,
        latitude: -6.2088,
        longitude: 106.8456,
        accuracy: 15,
        selfie: timezoneResolutionPhoto(),
        timezone: AppTimezone::Wib,
    );

    $witaClockIn = $action->handle(
        employee: $witaEmployee,
        type: AttendanceType::ClockIn,
        workType: WorkType::Office,
        latitude: -5.1477,
        longitude: 119.4327,
        accuracy: 15,
        selfie: timezoneResolutionPhoto(),
        timezone: AppTimezone::Wita,
    );

    expect($wibClockIn->timezone)->toBe('Asia/Jakarta')
        ->and($wibClockIn->timezone_source)->toBe(TimezoneSource::Manual)
        ->and($wibClockIn->attendance_date->toDateString())->toBe('2026-12-08')
        ->and($witaClockIn->timezone)->toBe('Asia/Makassar')
        ->and($witaClockIn->timezone_source)->toBe(TimezoneSource::Manual)
        ->and($witaClockIn->attendance_date->toDateString())->toBe('2026-12-09');
});

it('evaluates hasClockInToday and todayDate using the selected Indonesian timezone across midnight', function () {
    Storage::fake(AttendanceSelfie::DISK);
    // Employee clocked in and out earlier on 2026-12-08 WIB
    Carbon::setTestNow('2026-12-08 01:00:00 UTC');
    $employee = timezoneResolutionEmployee();
    $action = app(RecordAttendance::class);

    $action->handle(
        employee: $employee,
        type: AttendanceType::ClockIn,
        workType: WorkType::Office,
        latitude: -6.2088,
        longitude: 106.8456,
        accuracy: 15,
        selfie: timezoneResolutionPhoto(),
        timezone: AppTimezone::Wib,
    );

    Carbon::setTestNow('2026-12-08 10:00:00 UTC');
    $action->handle(
        employee: $employee,
        type: AttendanceType::ClockOut,
        workType: null,
        latitude: -6.2088,
        longitude: 106.8456,
        accuracy: 15,
        selfie: timezoneResolutionPhoto(),
    );

    // At 23:30 WIB on Dec 8 (= 00:30 WITA on Dec 9)
    Carbon::setTestNow('2026-12-08 16:30:00 UTC');

    Livewire::actingAs($employee->user)
        ->test(AttendancePage::class)
        ->assertSet('timezone', AppTimezone::Wita->value)
        ->assertSet('todayDate', '2026-12-09')
        ->assertSet('hasClockInToday', false)
        ->assertSet('mode', 'clock_in')
        ->set('timezone', AppTimezone::Wib->value)
        ->assertSet('todayDate', '2026-12-08')
        ->assertSet('selectedDate', '2026-12-08')
        ->assertSet('hasClockInToday', true)
        ->assertSet('mode', 'clock_in_blocked');
});

it('rejects UTC or non-Indonesian timezone tampering on RecordAttendance and AttendancePage', function () {
    Storage::fake(AttendanceSelfie::DISK);
    $employee = timezoneResolutionEmployee();

    expect(fn () => app(RecordAttendance::class)->handle(
        employee: $employee,
        type: AttendanceType::ClockIn,
        workType: WorkType::Office,
        latitude: -5.1477,
        longitude: 119.4327,
        accuracy: 15,
        selfie: timezoneResolutionPhoto(),
        timezone: AppTimezone::Utc,
    ))->toThrow(ValidationException::class);

    foreach (['UTC', 'America/New_York'] as $tamperedTimezone) {
        Livewire::actingAs($employee->user)
            ->test(AttendancePage::class)
            ->set('workType', 'office')
            ->set('timezone', $tamperedTimezone)
            ->set('latitude', -5.1477)
            ->set('longitude', 119.4327)
            ->set('accuracy', 15)
            ->set('selfie', timezoneResolutionPhoto())
            ->call('submit', 'clock_in')
            ->assertHasErrors(['timezone']);
    }
});

it('prefills latest session timezone and honors manual Indonesian timezone changes on overtime start and clock-out while keeping session anchor date', function () {
    Storage::fake(AttendanceSelfie::DISK);
    Carbon::setTestNow('2026-12-08 01:00:00 UTC');

    $employee = timezoneResolutionEmployee();

    $clockIn = app(RecordAttendance::class)->handle(
        employee: $employee,
        type: AttendanceType::ClockIn,
        workType: WorkType::Onsite,
        latitude: -6.2088,
        longitude: 106.8456,
        accuracy: 15,
        selfie: timezoneResolutionPhoto(),
        timezone: AppTimezone::Wib,
    );

    expect($clockIn->timezone)->toBe('Asia/Jakarta')
        ->and($clockIn->timezone_source)->toBe(TimezoneSource::Manual);

    $overtime = OvertimeRequest::query()->create([
        'employee_id' => $employee->id,
        'clock_in_record_id' => $clockIn->id,
        'session_date' => $clockIn->attendance_date->toDateString(),
        'scheduled_start_at' => now()->addHour(),
        'timezone' => 'Asia/Jakarta',
        'state' => OvertimeState::Scheduled,
        'approval_status' => OvertimeApprovalStatus::Approved,
    ]);

    Carbon::setTestNow('2026-12-08 02:30:00 UTC');

    Livewire::actingAs($employee->user)
        ->test(AttendancePage::class)
        ->assertSet('timezone', AppTimezone::Wib->value)
        ->set('timezone', AppTimezone::Wit->value)
        ->set('latitude', -2.5916)
        ->set('longitude', 140.6690)
        ->set('accuracy', 15)
        ->set('selfie', timezoneResolutionPhoto())
        ->call('submit', 'overtime_start')
        ->assertHasNoErrors();

    $overtimeStart = $employee->attendanceRecords()
        ->where('type', AttendanceType::OvertimeStart)
        ->sole();

    expect($overtimeStart->timezone)->toBe('Asia/Jayapura')
        ->and($overtimeStart->timezone_source)->toBe(TimezoneSource::Manual)
        ->and($overtimeStart->session_anchor_id)->toBe($clockIn->id)
        ->and($overtimeStart->attendance_date->toDateString())->toBe($clockIn->attendance_date->toDateString())
        ->and($overtime->fresh()->timezone)->toBe('Asia/Jayapura');

    Carbon::setTestNow('2026-12-08 10:00:00 UTC');

    Livewire::actingAs($employee->user)
        ->test(AttendancePage::class)
        ->assertSet('timezone', AppTimezone::Wit->value)
        ->set('timezone', AppTimezone::Wita->value)
        ->set('latitude', -5.1477)
        ->set('longitude', 119.4327)
        ->set('accuracy', 15)
        ->set('selfie', timezoneResolutionPhoto())
        ->call('submit', 'clock_out')
        ->assertHasNoErrors();

    $clockOut = $employee->attendanceRecords()
        ->where('type', AttendanceType::ClockOut)
        ->sole();

    expect($clockOut->timezone)->toBe('Asia/Makassar')
        ->and($clockOut->timezone_source)->toBe(TimezoneSource::Manual)
        ->and($clockOut->session_anchor_id)->toBe($clockIn->id)
        ->and($clockOut->attendance_date->toDateString())->toBe($clockIn->attendance_date->toDateString());
});

it('renders Indonesian timezone selector defaulting to WITA on clock-in and shows selected abbreviation in confirm modal', function () {
    Storage::fake(AttendanceSelfie::DISK);
    $employee = timezoneResolutionEmployee();

    Livewire::actingAs($employee->user)
        ->test(AttendancePage::class)
        ->assertSet('timezone', AppTimezone::Wita->value)
        ->assertSee('name="timezone"', false)
        ->assertSee('WIB (Asia/Jakarta)')
        ->assertSee('WITA (Asia/Makassar)')
        ->assertSee('WIT (Asia/Jayapura)')
        ->assertDontSee('UTC')
        ->assertSee('WITA')
        ->set('timezone', AppTimezone::Wib->value)
        ->set('selfie', timezoneResolutionPhoto())
        ->call('confirm', 'clock_in')
        ->assertHasNoErrors()
        ->assertSee('Zona waktu')
        ->assertSee('WIB');
});

it('still flags manual timezone sessions for review when GPS evidence is unavailable', function () {
    Storage::fake(AttendanceSelfie::DISK);

    $employee = timezoneResolutionEmployee();

    $record = app(RecordAttendance::class)->handle(
        employee: $employee,
        type: AttendanceType::ClockIn,
        workType: WorkType::Office,
        latitude: null,
        longitude: null,
        accuracy: null,
        selfie: timezoneResolutionPhoto(),
        timezone: AppTimezone::Wita,
    );

    $status = app(DailyAttendanceStatusService::class)->forEmployeeDate(
        $employee,
        $record->attendance_date->toDateString(),
    );

    expect($record->timezone)->toBe('Asia/Makassar')
        ->and($record->timezone_source)->toBe(TimezoneSource::Manual)
        ->and($record->location_status)->toBe(GeoLocationStatus::Unavailable)
        ->and($status['status'])->toBe('needs_review')
        ->and($status['reason'])->toContain('Bukti GPS');
});
