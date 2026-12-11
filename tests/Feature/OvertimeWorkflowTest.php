<?php

use App\Actions\Attendance\RecordAttendance;
use App\Actions\Overtime\ConfirmOvertimeStart;
use App\Actions\Overtime\CreateOvertimeRequest;
use App\Enums\AppTimezone;
use App\Enums\AttendanceCorrectionStatus;
use App\Enums\AttendanceType;
use App\Enums\GeoLocationStatus;
use App\Enums\OvertimeApprovalStatus;
use App\Enums\OvertimeFinalizationSource;
use App\Enums\OvertimeState;
use App\Enums\TimezoneSource;
use App\Enums\UserRole;
use App\Enums\WorkType;
use App\Livewire\Employee\AttendancePage;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceRecord;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\OvertimeRequest;
use App\Models\User;
use App\Notifications\OvertimeScheduleNotification;
use App\Queries\Attendance\AttendanceSessionQuery;
use App\Services\Attendance\DailyAttendanceStatusService;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

function overtimeEmployee(): Employee
{
    $user = User::factory()->create();
    $user->forceFill(['role' => UserRole::Employee, 'is_active' => true])->save();

    return Employee::create(['user_id' => $user->id]);
}

function overtimeClockIn(Employee $employee): AttendanceRecord
{
    $now = now();

    return AttendanceRecord::create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => $now,
        'timezone' => 'Asia/Makassar',
        'attendance_date' => $now->copy()->setTimezone('Asia/Makassar')->toDateString(),
    ]);
}

function overtimeRequest(Employee $employee, AttendanceRecord $clockIn, string $scheduledAt): OvertimeRequest
{
    return OvertimeRequest::create([
        'employee_id' => $employee->id,
        'session_date' => $clockIn->attendance_date->toDateString(),
        'clock_in_record_id' => $clockIn->id,
        'reason' => 'Penyelesaian pekerjaan kalibrasi.',
        'scheduled_start_at' => $scheduledAt,
        'timezone' => 'Asia/Makassar',
        'state' => OvertimeState::AwaitingPhoto,
        'approval_status' => OvertimeApprovalStatus::Pending,
    ]);
}

/** @return array{0: AttendanceRecord, 1: AttendanceRecord} */
function overtimeClosedSession(
    Employee $employee,
    CarbonInterface $clockInAt,
    CarbonInterface $clockOutAt,
): array {
    $clockIn = AttendanceRecord::create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => $clockInAt,
        'timezone' => 'Asia/Makassar',
        'attendance_date' => $clockInAt->copy()->setTimezone('Asia/Makassar')->toDateString(),
    ]);

    $clockOut = AttendanceRecord::create([
        'employee_id' => $employee->id,
        'session_anchor_id' => $clockIn->id,
        'type' => AttendanceType::ClockOut,
        'work_type' => WorkType::Office,
        'recorded_at' => $clockOutAt,
        'timezone' => 'Asia/Makassar',
        'attendance_date' => $clockIn->attendance_date,
    ]);

    return [$clockIn, $clockOut];
}

it('renders the admin overtime queue as mobile cards and a desktop table', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();
    Employee::create(['user_id' => $admin->id]);

    $employee = overtimeEmployee();
    $clockIn = overtimeClockIn($employee);
    $request = overtimeRequest($employee, $clockIn, now()->addHour()->toDateTimeString());

    $this->actingAs($admin)
        ->get(route('admin.pengajuan', ['tab' => 'lembur', 'status' => 'pending']))
        ->assertDontSee('name="status"', false)
        ->assertSee($employee->user->name)
        ->assertSee($request->reason)
        ->assertSee($request->approval_status->label())
        ->assertSee($request->state->label())
        ->assertSee(route('admin.pengajuan.show', ['type' => 'lembur', 'model' => $request]), false);
});

it('records clock out when GPS is unavailable and flags location for review', function () {
    Storage::fake('local');
    $employee = overtimeEmployee();
    overtimeClockIn($employee);

    $record = app(RecordAttendance::class)->handle(
        employee: $employee,
        type: AttendanceType::ClockOut,
        workType: null,
        latitude: null,
        longitude: null,
        accuracy: null,
        selfie: UploadedFile::fake()->image('clock-out-without-gps.jpg'),
        capturedAt: now()->subMinute(),
    );

    expect($record->captured_at)->not->toBeNull()
        ->and($record->recorded_at->greaterThan($record->captured_at))->toBeTrue()
        ->and($record->type)->toBe(AttendanceType::ClockOut)
        ->and($record->latitude)->toBeNull()
        ->and($record->longitude)->toBeNull()
        ->and($record->accuracy_m)->toBeNull()
        ->and($record->location_status)->toBe(GeoLocationStatus::Unavailable);
});

it('requires overtime start photo before clock out after the scheduled start', function () {
    Storage::fake('local');
    $employee = overtimeEmployee();
    $clockIn = overtimeClockIn($employee);
    overtimeRequest($employee, $clockIn, now()->subMinute()->toDateTimeString());

    expect(fn () => app(RecordAttendance::class)->handle(
        employee: $employee,
        type: AttendanceType::ClockOut,
        workType: null,
        latitude: -5.14,
        longitude: 119.41,
        accuracy: 25,
        selfie: UploadedFile::fake()->image('clock-out.jpg'),
    ))->toThrow(ValidationException::class);
});

it('records overtime photo confirmation without closing the work session', function () {
    Storage::fake('local');
    $employee = overtimeEmployee();
    $clockIn = overtimeClockIn($employee);
    $overtime = overtimeRequest($employee, $clockIn, now()->subMinute());

    $record = app(ConfirmOvertimeStart::class)->handle(
        employee: $employee,
        overtime: $overtime,
        latitude: -5.14,
        longitude: 119.41,
        accuracy: 25,
        addressSnapshot: 'Kassi-Kassi, Makassar',
        selfie: UploadedFile::fake()->image('overtime.jpg'),
    );

    expect($record->type)->toBe(AttendanceType::OvertimeStart)
        ->and($record->address_snapshot)->toBe('Kassi-Kassi, Makassar')
        ->and(app(AttendanceSessionQuery::class)->openSession($employee)?->id)->toBe($clockIn->id)
        ->and($overtime->fresh()->state)->toBe(OvertimeState::InProgress)
        ->and($overtime->fresh()->photo_confirmed_at)->not->toBeNull();
});

it('records overtime photo when GPS is unavailable and flags location for review', function () {
    Storage::fake('local');
    $employee = overtimeEmployee();
    $clockIn = overtimeClockIn($employee);
    $overtime = overtimeRequest($employee, $clockIn, now()->subMinute());

    $record = app(ConfirmOvertimeStart::class)->handle(
        employee: $employee,
        overtime: $overtime,
        latitude: null,
        longitude: null,
        accuracy: null,
        addressSnapshot: null,
        selfie: UploadedFile::fake()->image('overtime-without-gps.jpg'),
    );

    expect($record->latitude)->toBeNull()
        ->and($record->longitude)->toBeNull()
        ->and($record->accuracy_m)->toBeNull()
        ->and($record->address_snapshot)->toBeNull()
        ->and($record->location_status)->toBe(GeoLocationStatus::Unavailable);
});

it('completes a confirmed overtime session when the employee clocks out', function () {
    Storage::fake('local');
    $this->travelTo(now('Asia/Makassar')->setTime(18, 0));
    $employee = overtimeEmployee();
    $clockIn = overtimeClockIn($employee);
    $overtime = overtimeRequest($employee, $clockIn, now()->subMinute());

    app(ConfirmOvertimeStart::class)->handle(
        employee: $employee,
        overtime: $overtime,
        latitude: -5.14,
        longitude: 119.41,
        accuracy: 25,
        addressSnapshot: 'Kassi-Kassi, Makassar',
        selfie: UploadedFile::fake()->image('overtime.jpg'),
    );

    $this->travel(5)->minutes();

    $clockOut = app(RecordAttendance::class)->handle(
        employee: $employee,
        type: AttendanceType::ClockOut,
        workType: null,
        latitude: -5.14,
        longitude: 119.41,
        accuracy: 25,
        selfie: UploadedFile::fake()->image('clock-out.jpg'),
    );

    expect($clockOut->type)->toBe(AttendanceType::ClockOut)
        ->and($overtime->fresh()->state)->toBe(OvertimeState::Completed)
        ->and($overtime->fresh()->clock_out_record_id)->toBe($clockOut->id);
});

it('blocks clock out before a future scheduled overtime until the request is cancelled', function () {
    Storage::fake('local');
    $employee = overtimeEmployee();
    $clockIn = overtimeClockIn($employee);
    $overtime = overtimeRequest($employee, $clockIn, now()->addHour()->toDateTimeString());
    $overtime->update(['state' => OvertimeState::Scheduled]);

    expect(fn () => app(RecordAttendance::class)->handle(
        employee: $employee,
        type: AttendanceType::ClockOut,
        workType: null,
        latitude: -5.14,
        longitude: 119.41,
        accuracy: 25,
        selfie: UploadedFile::fake()->image('clock-out.jpg'),
    ))->toThrow(ValidationException::class);

    expect($overtime->fresh()->state)->toBe(OvertimeState::Scheduled)
        ->and($overtime->fresh()->cancelled_at)->toBeNull();
});

it('asks for confirmation in a modal before cancelling an overtime request', function () {
    $employee = overtimeEmployee();
    $clockIn = overtimeClockIn($employee);
    $overtime = overtimeRequest($employee, $clockIn, now()->addHour()->toDateTimeString());
    $overtime->update(['state' => OvertimeState::Scheduled]);

    Livewire::actingAs($employee->user)
        ->test('pages::employee.lembur')
        ->assertSee('Batalkan pengajuan lembur?')
        ->assertSee('Ya, batalkan')
        ->assertSee('wire:click="confirmCancel('.$overtime->id.')"', false)
        ->assertSee('data-modal="cancel-overtime"', false)
        ->assertDontSee('wire:confirm', false)
        ->call('confirmCancel', $overtime->id)
        ->call('cancel')
        ->assertHasNoErrors();

    expect($overtime->fresh()->state)->toBe(OvertimeState::Cancelled)
        ->and($overtime->fresh()->cancelled_at)->not->toBeNull();
});

it('allows clock out after cancelling a future scheduled overtime request', function () {
    Storage::fake('local');
    $employee = overtimeEmployee();
    $clockIn = overtimeClockIn($employee);
    $overtime = overtimeRequest($employee, $clockIn, now()->addHour()->toDateTimeString());
    $overtime->update(['state' => OvertimeState::Scheduled]);

    Livewire::actingAs($employee->user)
        ->test('pages::employee.lembur')
        ->call('confirmCancel', $overtime->id)
        ->call('cancel')
        ->assertHasNoErrors();

    expect($overtime->fresh()->state)->toBe(OvertimeState::Cancelled)
        ->and($overtime->fresh()->cancelled_at)->not->toBeNull();

    $clockOut = app(RecordAttendance::class)->handle(
        employee: $employee,
        type: AttendanceType::ClockOut,
        workType: null,
        latitude: -5.14,
        longitude: 119.41,
        accuracy: 25,
        selfie: UploadedFile::fake()->image('clock-out-after-cancellation.jpg'),
    );

    expect($clockOut->type)->toBe(AttendanceType::ClockOut)
        ->and($overtime->fresh()->state)->toBe(OvertimeState::Cancelled)
        ->and($overtime->fresh()->clock_out_record_id)->toBeNull();
});

it('accepts an overtime request scheduled for the current minute and allows photo confirmation', function () {
    Storage::fake('local');
    $employee = overtimeEmployee();
    $clockIn = overtimeClockIn($employee);
    $start = now('Asia/Makassar')->startOfMinute();

    $overtime = app(CreateOvertimeRequest::class)->handle(
        employee: $employee,
        reason: null,
        scheduledStartLocal: $start->format('Y-m-d\\TH:i'),
    );

    expect($overtime->state)->toBe(OvertimeState::AwaitingPhoto)
        ->and($overtime->clock_in_record_id)->toBe($clockIn->id);

    $record = app(ConfirmOvertimeStart::class)->handle(
        employee: $employee,
        overtime: $overtime,
        latitude: -5.14,
        longitude: 119.41,
        accuracy: 25,
        addressSnapshot: 'Makassar',
        selfie: UploadedFile::fake()->image('overtime-current-minute.jpg'),
    );

    expect($record->type)->toBe(AttendanceType::OvertimeStart)
        ->and($overtime->fresh()->state)->toBe(OvertimeState::InProgress);
});

it('shows scheduling business validation in the Livewire overtime form', function () {
    $employee = overtimeEmployee();
    overtimeClockIn($employee);

    Livewire::actingAs($employee->user)
        ->test(AttendancePage::class)
        ->set('overtimeStartAt', now('Asia/Makassar')->subMinutes(5)->format('Y-m-d\\TH:i'))
        ->call('requestOvertime')
        ->assertHasErrors(['overtimeStartAt'])
        ->assertSee('Waktu mulai lembur tidak boleh di masa lalu.');
});

it('keeps system notification timestamps and resolves overtime prompts when cancelled', function () {
    $employee = overtimeEmployee();
    $clockIn = overtimeClockIn($employee);
    $overtime = overtimeRequest($employee, $clockIn, now()->addMinute()->toDateTimeString());

    $employee->user->notify(new OvertimeScheduleNotification($overtime, 'reminder'));
    $employee->user->notify(new OvertimeScheduleNotification($overtime, 'due'));

    $originalNotifications = $employee->user->notifications()->orderBy('created_at')->get();
    $originalCreatedAt = $originalNotifications->mapWithKeys(fn ($notification) => [
        $notification->id => $notification->created_at->toISOString(),
    ]);

    Livewire::actingAs($employee->user)
        ->test('pages::employee.lembur')
        ->call('confirmCancel', $overtime->id)
        ->call('cancel')
        ->assertHasNoErrors();

    $resolved = $employee->user->notifications()
        ->whereIn('id', $originalNotifications->pluck('id'))
        ->get();

    expect($resolved)->toHaveCount(2);

    foreach ($resolved as $notification) {
        expect($notification->read_at)->not->toBeNull()
            ->and($notification->data['event_status'])->toBe('cancelled')
            ->and($notification->data['url'])->toBe(route('lembur.index'))
            ->and($notification->created_at->toISOString())->toBe($originalCreatedAt[$notification->id]);
    }

    expect($employee->user->notifications()->count())->toBe(3)
        ->and($employee->user->notifications()->where('data->event', 'cancelled')->exists())->toBeTrue();

    $this->actingAs($employee->user)
        ->get(route('notifikasi.index'))
        ->assertOk()
        ->assertSee('Notifikasi')
        ->assertSee('Pengajuan lembur dibatalkan');

    $cancellationNotification = $employee->user->notifications()
        ->where('data->event', 'cancelled')
        ->firstOrFail();

    $this->patch(route('notifikasi.read', $cancellationNotification))
        ->assertRedirect(route('lembur.index'));

    expect($cancellationNotification->fresh()->read_at)->not->toBeNull();
});

it('does not send scheduled overtime notifications after cancellation', function () {
    $employee = overtimeEmployee();
    $clockIn = overtimeClockIn($employee);
    $overtime = overtimeRequest($employee, $clockIn, now()->subMinute()->toDateTimeString());
    $overtime->update(['state' => OvertimeState::Cancelled, 'cancelled_at' => now()]);

    $this->artisan('overtime:refresh-states')->assertExitCode(0);

    expect($employee->user->notifications()->count())->toBe(0)
        ->and($overtime->fresh()->start_due_notified_at)->toBeNull();
});

it('allows cancellation after the scheduled start while actual start is not confirmed', function () {
    $employee = overtimeEmployee();
    $clockIn = overtimeClockIn($employee);
    $overtime = overtimeRequest($employee, $clockIn, now()->subMinute()->toDateTimeString());
    $overtime->update(['state' => OvertimeState::AwaitingPhoto]);

    Livewire::actingAs($employee->user)
        ->test('pages::employee.lembur')
        ->call('confirmCancel', $overtime->id)
        ->call('cancel')
        ->assertHasNoErrors();

    expect($overtime->fresh()->state)->toBe(OvertimeState::Cancelled)
        ->and($overtime->fresh()->cancelled_at)->not->toBeNull();
});

it('keeps a future-date overtime schedule detached from the current work session', function () {
    $employee = overtimeEmployee();
    overtimeClockIn($employee);
    $start = now('Asia/Makassar')->addDays(2)->setTime(17, 0);
    $overtime = app(CreateOvertimeRequest::class)->handle(
        employee: $employee,
        reason: null,
        scheduledStartLocal: $start->format('Y-m-d\\TH:i'),
    );

    expect($overtime->clock_in_record_id)->toBeNull()
        ->and($overtime->reason)->toBeNull()
        ->and($overtime->scheduled_start_at->toISOString())->toBe($start->copy()->utc()->toISOString())
        ->and($overtime->scheduled_end_at)->toBeNull();
});

it('anchors a clock-out after midnight to the original clock-in attendance date', function () {
    Storage::fake('local');
    $employee = overtimeEmployee();
    $clockIn = overtimeClockIn($employee);
    $sessionDate = now('Asia/Makassar')->subDay()->toDateString();
    $clockIn->update([
        'recorded_at' => now()->subHours(6),
        'attendance_date' => $sessionDate,
    ]);

    $clockOut = app(RecordAttendance::class)->handle(
        employee: $employee,
        type: AttendanceType::ClockOut,
        workType: null,
        latitude: -5.14,
        longitude: 119.41,
        accuracy: 25,
        selfie: UploadedFile::fake()->image('clock-out-midnight.jpg'),
    );

    expect($clockOut->attendance_date->toDateString())->toBe($sessionDate);
});

it('groups legacy cross-midnight clock-out into the clock-in day in daily status', function () {
    $employee = overtimeEmployee();
    $start = now('Asia/Makassar')->subDay()->setTime(20, 0);
    $end = $start->copy()->addHours(8);

    AttendanceRecord::create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => $start->copy()->utc(),
        'timezone' => 'Asia/Makassar',
        'attendance_date' => $start->toDateString(),
    ]);
    AttendanceRecord::create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockOut,
        'work_type' => WorkType::Office,
        'recorded_at' => $end->copy()->utc(),
        'timezone' => 'Asia/Makassar',
        'attendance_date' => $end->toDateString(),
    ]);

    $result = app(DailyAttendanceStatusService::class)->forEmployeeDate($employee, $start->toDateString());

    expect($result['status'])->toBe('present')
        ->and($result['events'])->toHaveCount(2);
});

it('allows an overtime request without a reason through the employee form', function () {
    $employee = overtimeEmployee();
    $scheduledStart = now('Asia/Makassar')->addDay()->setTime(17, 0);

    Livewire::actingAs($employee->user)
        ->test('pages::employee.lembur')
        ->set('overtimeStartAt', $scheduledStart->format('Y-m-d\\TH:i'))
        ->call('requestOvertime')
        ->assertHasNoErrors();

    expect(OvertimeRequest::query()->where('employee_id', $employee->id)->first()?->reason)->toBeNull();
});

it('prevents an administrator from approving their own overtime request', function () {
    $employee = overtimeEmployee();
    $employee->user->forceFill(['role' => UserRole::Admin])->save();
    $clockIn = overtimeClockIn($employee);
    $overtime = overtimeRequest($employee, $clockIn, now()->addHour()->toDateTimeString());

    $response = $this->actingAs($employee->user)->post(route('admin.lembur.decide', $overtime), [
        'decision' => 'approved',
    ]);

    $response->assertForbidden();
    expect($overtime->fresh()->approval_status)->toBe(OvertimeApprovalStatus::Pending);
});

it('accepts the employee Livewire overtime form with only a start time and no reason', function () {
    $employee = overtimeEmployee();
    $scheduledStart = now('Asia/Makassar')->addDay()->setTime(17, 0);

    Livewire::actingAs($employee->user)
        ->test(AttendancePage::class)
        ->set('overtimeStartAt', $scheduledStart->format('Y-m-d\\TH:i'))
        ->set('overtimeReason', '')
        ->call('requestOvertime')
        ->assertHasNoErrors();

    $request = OvertimeRequest::query()->where('employee_id', $employee->id)->firstOrFail();

    expect($request->reason)->toBeNull()
        ->and($request->scheduled_end_at)->toBeNull();
});

it('auto-finalizes overtime with actual timestamps on clock-out even while approval is pending', function () {
    Storage::fake('local');
    $employee = overtimeEmployee();
    $clockIn = overtimeClockIn($employee);
    $start = now()->subHours(2);
    $startRecord = AttendanceRecord::create([
        'employee_id' => $employee->id,
        'session_anchor_id' => $clockIn->id,
        'type' => AttendanceType::OvertimeStart,
        'work_type' => WorkType::Office,
        'recorded_at' => $start,
        'timezone' => 'Asia/Makassar',
        'attendance_date' => $clockIn->attendance_date,
    ]);
    $correctedStart = $start->copy()->addMinutes(15)->startOfSecond();
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();
    AttendanceCorrection::create([
        'employee_id' => $employee->id,
        'attendance_record_id' => $startRecord->id,
        'session_anchor_id' => $clockIn->id,
        'requested_type' => AttendanceType::OvertimeStart,
        'requested_recorded_at' => $correctedStart,
        'attendance_date' => $clockIn->attendance_date,
        'reason' => 'Koreksi waktu mulai lembur sebelum pulang.',
        'status' => AttendanceCorrectionStatus::Approved,
        'reviewed_by' => $admin->id,
        'reviewed_at' => now(),
    ]);

    $overtime = overtimeRequest($employee, $clockIn, $start->copy()->subMinutes(5)->toDateTimeString());
    $overtime->update([
        'state' => OvertimeState::InProgress,
        'start_record_id' => $startRecord->id,
        'photo_confirmed_at' => $start,
    ]);

    $clockOut = app(RecordAttendance::class)->handle(
        employee: $employee,
        type: AttendanceType::ClockOut,
        workType: null,
        latitude: -5.14,
        longitude: 119.41,
        accuracy: 25,
        selfie: UploadedFile::fake()->image('clock-out-auto-finalize.jpg'),
    );

    $fresh = $overtime->fresh();
    expect($fresh->state)->toBe(OvertimeState::Completed)
        ->and($fresh->approval_status)->toBe(OvertimeApprovalStatus::Pending)
        ->and($fresh->finalization_source)->toBe(OvertimeFinalizationSource::Actual)
        ->and($fresh->final_start_at->toISOString())->toBe($correctedStart->toISOString())
        ->and($fresh->final_end_at->toISOString())->toBe($clockOut->recorded_at->toISOString())
        ->and($fresh->finalized_at)->not->toBeNull()
        ->and($fresh->finalized_by)->toBeNull();
});

it('flags pre-approved overtime exceeding max duration for review on clock-out and lets admin confirm actual', function () {
    Storage::fake('local');
    Notification::fake();

    $employee = overtimeEmployee();
    $clockIn = overtimeClockIn($employee);
    $start = now()->subHours(4)->subMinutes(30);
    $startRecord = AttendanceRecord::create([
        'employee_id' => $employee->id,
        'session_anchor_id' => $clockIn->id,
        'type' => AttendanceType::OvertimeStart,
        'work_type' => WorkType::Office,
        'recorded_at' => $start,
        'timezone' => 'Asia/Makassar',
        'attendance_date' => $clockIn->attendance_date,
    ]);
    $overtime = overtimeRequest($employee, $clockIn, $start->copy()->subMinutes(5)->toDateTimeString());
    $overtime->update([
        'approval_status' => OvertimeApprovalStatus::Approved,
        'state' => OvertimeState::InProgress,
        'start_record_id' => $startRecord->id,
        'photo_confirmed_at' => $start,
    ]);

    app(RecordAttendance::class)->handle(
        employee: $employee,
        type: AttendanceType::ClockOut,
        workType: null,
        latitude: -5.14,
        longitude: 119.41,
        accuracy: 25,
        selfie: UploadedFile::fake()->image('clock-out-long-overtime.jpg'),
    );

    expect($overtime->fresh()->state)->toBe(OvertimeState::NeedsReview)
        ->and($overtime->fresh()->finalization_source)->toBe(OvertimeFinalizationSource::Actual)
        ->and($overtime->fresh()->final_start_at)->not->toBeNull()
        ->and($overtime->fresh()->final_end_at)->not->toBeNull();

    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

    $this->actingAs($admin)
        ->post(route('admin.lembur.confirm-actual', $overtime))
        ->assertRedirect(route('admin.lembur.show', $overtime));

    expect($overtime->fresh()->state)->toBe(OvertimeState::Completed)
        ->and(AuditLog::query()->where('action', 'overtime.actual_confirmed')->where('auditable_id', $overtime->id)->exists())->toBeTrue();

    Notification::assertSentTo($employee->user, OvertimeScheduleNotification::class);
});

it('finalizes overtime from a manual range with a required reason', function () {
    Notification::fake();

    $employee = overtimeEmployee();
    $clockIn = overtimeClockIn($employee);
    $clockIn->forceFill(['recorded_at' => now()->subHours(8)])->save();
    $startRecord = AttendanceRecord::create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::OvertimeStart,
        'work_type' => WorkType::Office,
        'recorded_at' => now()->subHour(),
        'timezone' => 'Asia/Makassar',
        'attendance_date' => now('Asia/Makassar')->toDateString(),
    ]);
    $clockOut = AttendanceRecord::create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockOut,
        'work_type' => WorkType::Office,
        'recorded_at' => now(),
        'timezone' => 'Asia/Makassar',
        'attendance_date' => $clockIn->attendance_date,
    ]);
    $overtime = overtimeRequest($employee, $clockIn, now()->subHour()->subMinutes(5)->toDateTimeString());
    $overtime->update([
        'state' => OvertimeState::Completed,
        'start_record_id' => $startRecord->id,
        'clock_out_record_id' => $clockOut->id,
    ]);
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();
    $manualStart = now('Asia/Makassar')->subHour()->startOfMinute();
    $manualEnd = now('Asia/Makassar')->startOfMinute();

    $response = $this->actingAs($admin)->post(route('admin.lembur.finalize', $overtime), [
        'final_start_local' => $manualStart->format('Y-m-d\TH:i'),
        'final_end_local' => $manualEnd->format('Y-m-d\TH:i'),
        'finalization_reason' => 'Koreksi manual berdasarkan dokumen pekerjaan.',
    ]);

    $response->assertRedirect(route('admin.lembur.show', $overtime));
    $finalized = $overtime->fresh();
    expect($finalized->finalization_source)->toBe(OvertimeFinalizationSource::Manual)
        ->and($finalized->approval_status)->toBe(OvertimeApprovalStatus::Approved)
        ->and($finalized->state)->toBe(OvertimeState::Completed)
        ->and($finalized->final_start_at->toISOString())->toBe($manualStart->copy()->utc()->toISOString())
        ->and($finalized->final_end_at->toISOString())->toBe($manualEnd->copy()->utc()->toISOString());

    Notification::assertSentTo($employee->user, OvertimeScheduleNotification::class);
});

it('rejects manual overtime finalization that ends in the future', function () {
    Notification::fake();

    $employee = overtimeEmployee();
    [$clockIn, $clockOut] = overtimeClosedSession($employee, now()->subHours(8), now()->subMinutes(10));
    $overtime = overtimeRequest($employee, $clockIn, now()->subHours(2)->toDateTimeString());
    $overtime->update([
        'state' => OvertimeState::NeedsReview,
        'clock_out_record_id' => $clockOut->id,
    ]);

    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

    $this->actingAs($admin)
        ->post(route('admin.lembur.finalize', $overtime), [
            'final_start_local' => now('Asia/Makassar')->subHour()->format('Y-m-d\TH:i'),
            'final_end_local' => now('Asia/Makassar')->addHour()->format('Y-m-d\TH:i'),
            'finalization_reason' => 'Mencoba menetapkan waktu selesai di masa depan.',
        ])
        ->assertStatus(422);

    $unchanged = $overtime->fresh();
    expect($unchanged->state)->toBe(OvertimeState::NeedsReview)
        ->and($unchanged->final_start_at)->toBeNull()
        ->and($unchanged->final_end_at)->toBeNull()
        ->and($unchanged->finalized_at)->toBeNull()
        ->and(AuditLog::query()
            ->where('action', 'overtime.finalized')
            ->where('auditable_id', $overtime->id)
            ->exists())->toBeFalse();
});

it('rejects manual overtime finalization outside the attendance session', function () {
    Notification::fake();

    $employee = overtimeEmployee();
    [$clockIn, $clockOut] = overtimeClosedSession($employee, now()->subHours(8), now()->subHours(2));
    $overtime = overtimeRequest($employee, $clockIn, now()->subHours(3)->toDateTimeString());
    $overtime->update([
        'state' => OvertimeState::NeedsReview,
        'clock_out_record_id' => $clockOut->id,
    ]);

    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

    // Range starts before the effective Clock In.
    $this->actingAs($admin)
        ->post(route('admin.lembur.finalize', $overtime), [
            'final_start_local' => now('Asia/Makassar')->subHours(9)->format('Y-m-d\TH:i'),
            'final_end_local' => now('Asia/Makassar')->subHours(7)->format('Y-m-d\TH:i'),
            'finalization_reason' => 'Rentang dimulai sebelum clock in.',
        ])
        ->assertStatus(422);

    // Range ends after the effective Clock Out.
    $this->actingAs($admin)
        ->post(route('admin.lembur.finalize', $overtime), [
            'final_start_local' => now('Asia/Makassar')->subHours(3)->format('Y-m-d\TH:i'),
            'final_end_local' => now('Asia/Makassar')->subHour()->format('Y-m-d\TH:i'),
            'finalization_reason' => 'Rentang berakhir setelah clock out.',
        ])
        ->assertStatus(422);

    $unchanged = $overtime->fresh();
    expect($unchanged->state)->toBe(OvertimeState::NeedsReview)
        ->and($unchanged->final_start_at)->toBeNull()
        ->and($unchanged->final_end_at)->toBeNull()
        ->and(AuditLog::query()
            ->where('action', 'overtime.finalized')
            ->where('auditable_id', $overtime->id)
            ->exists())->toBeFalse();
});

it('accepts and audits a manual overtime range inside the attendance session', function () {
    Notification::fake();

    $employee = overtimeEmployee();
    [$clockIn, $clockOut] = overtimeClosedSession($employee, now()->subHours(8), now()->subMinutes(30));
    $overtime = overtimeRequest($employee, $clockIn, now()->subHours(2)->toDateTimeString());
    $overtime->update([
        'state' => OvertimeState::NeedsReview,
        'clock_out_record_id' => $clockOut->id,
    ]);

    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

    $manualStart = now('Asia/Makassar')->subHours(2)->startOfMinute();
    $manualEnd = now('Asia/Makassar')->subHour()->startOfMinute();

    $this->actingAs($admin)
        ->post(route('admin.lembur.finalize', $overtime), [
            'final_start_local' => $manualStart->format('Y-m-d\TH:i'),
            'final_end_local' => $manualEnd->format('Y-m-d\TH:i'),
            'finalization_reason' => 'Koreksi sesuai catatan pekerjaan di dalam sesi.',
        ])
        ->assertRedirect(route('admin.lembur.show', $overtime));

    $finalized = $overtime->fresh();
    expect($finalized->final_start_at->toISOString())->toBe($manualStart->copy()->utc()->toISOString())
        ->and($finalized->final_end_at->toISOString())->toBe($manualEnd->copy()->utc()->toISOString());

    $audit = AuditLog::query()
        ->where('action', 'overtime.finalized')
        ->where('auditable_id', $overtime->id)
        ->sole();

    expect($audit->new_values['final_start_at'])->toBe($manualStart->copy()->utc()->toISOString())
        ->and($audit->new_values['final_end_at'])->toBe($manualEnd->copy()->utc()->toISOString());
});

it('prevents an administrator from finalizing their own overtime', function () {
    $employee = overtimeEmployee();
    $employee->user->forceFill(['role' => UserRole::Admin])->save();
    $clockIn = overtimeClockIn($employee);
    $startRecord = AttendanceRecord::create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::OvertimeStart,
        'work_type' => WorkType::Office,
        'recorded_at' => now()->subHour(),
        'timezone' => 'Asia/Makassar',
        'attendance_date' => $clockIn->attendance_date,
    ]);
    $clockOut = AttendanceRecord::create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockOut,
        'work_type' => WorkType::Office,
        'recorded_at' => now(),
        'timezone' => 'Asia/Makassar',
        'attendance_date' => $clockIn->attendance_date,
    ]);
    $overtime = overtimeRequest($employee, $clockIn, now()->subHour()->subMinutes(5)->toDateTimeString());
    $overtime->update([
        'state' => OvertimeState::Completed,
        'start_record_id' => $startRecord->id,
        'clock_out_record_id' => $clockOut->id,
    ]);

    $response = $this->actingAs($employee->user)->post(route('admin.lembur.finalize', $overtime), [
        'final_start_local' => now('Asia/Makassar')->subHour()->format('Y-m-d\TH:i'),
        'final_end_local' => now('Asia/Makassar')->format('Y-m-d\TH:i'),
        'finalization_reason' => 'Tidak boleh memproses lembur sendiri.',
    ]);

    $response->assertForbidden();
    expect($overtime->fresh()->finalized_at)->toBeNull();
});

it('allows only one overtime request for a work session even after the first request is cancelled', function () {
    $employee = overtimeEmployee();
    $clockIn = overtimeClockIn($employee);
    $first = overtimeRequest($employee, $clockIn, now()->addHour()->toDateTimeString());
    $first->update([
        'state' => OvertimeState::Cancelled,
        'cancelled_at' => now(),
    ]);

    expect(fn () => app(CreateOvertimeRequest::class)->handle(
        employee: $employee,
        reason: 'Pengajuan kedua dalam sesi yang sama.',
        scheduledStartLocal: now('Asia/Makassar')->addHours(2)->format('Y-m-d\\TH:i'),
    ))->toThrow(ValidationException::class);

    expect(OvertimeRequest::query()->where('clock_in_record_id', $clockIn->id)->count())->toBe(1);
});

it('shows a locked concise overtime confirmation action instead of clock out before the scheduled start', function () {
    $employee = overtimeEmployee();
    $clockIn = overtimeClockIn($employee);
    $overtime = overtimeRequest($employee, $clockIn, now()->addHour()->toDateTimeString());
    $overtime->update(['state' => OvertimeState::Scheduled]);

    Livewire::actingAs($employee->user)
        ->test(AttendancePage::class)
        ->assertSee('Konfirmasi Lembur')
        ->assertSee('Menunggu jadwal lembur')
        ->assertSee('Konfirmasi Lembur tersedia setelah jadwal mulai:')
        ->assertSee('Jika tidak jadi lembur, batalkan pengajuan terlebih dahulu.');
});

it('shows the overtime confirmation action when a scheduled start is due', function () {
    $employee = overtimeEmployee();
    $clockIn = overtimeClockIn($employee);
    overtimeRequest($employee, $clockIn, now()->subMinute()->toDateTimeString());

    Livewire::actingAs($employee->user)
        ->test(AttendancePage::class)
        ->assertSee('Konfirmasi Lembur')
        ->assertDontSee('Absen Pulang')
        ->assertSee('Segera konfirmasi lembur dengan foto.');
});

it('rejects a second clock-in after clock-out on the same local calendar date', function () {
    Storage::fake('local');
    $employee = overtimeEmployee();
    $clockIn = overtimeClockIn($employee);

    AttendanceRecord::create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockOut,
        'work_type' => WorkType::Office,
        'recorded_at' => now()->addMinute(),
        'timezone' => 'Asia/Makassar',
        'attendance_date' => $clockIn->attendance_date,
    ]);

    expect(fn () => app(RecordAttendance::class)->handle(
        employee: $employee,
        type: AttendanceType::ClockIn,
        workType: WorkType::Office,
        latitude: -5.14,
        longitude: 119.41,
        accuracy: 25,
        selfie: UploadedFile::fake()->image('second-clock-in.jpg'),
    ))->toThrow(ValidationException::class);

    expect(AttendanceRecord::query()
        ->where('employee_id', $employee->id)
        ->where('type', AttendanceType::ClockIn)
        ->count())->toBe(1);
});

it('keeps a closed session overtime request counted after cancellation', function () {
    $this->travelTo(now('Asia/Makassar')->setTime(10, 0));

    $employee = overtimeEmployee();
    $clockIn = overtimeClockIn($employee);
    $first = overtimeRequest($employee, $clockIn, now()->addHour()->toDateTimeString());
    $first->update([
        'state' => OvertimeState::Cancelled,
        'cancelled_at' => now(),
    ]);

    AttendanceRecord::create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockOut,
        'work_type' => WorkType::Office,
        'recorded_at' => now()->addMinute(),
        'timezone' => 'Asia/Makassar',
        'attendance_date' => $clockIn->attendance_date,
    ]);

    expect(fn () => app(CreateOvertimeRequest::class)->handle(
        employee: $employee,
        reason: 'Percobaan pengajuan ulang setelah sesi ditutup.',
        scheduledStartLocal: now('Asia/Makassar')->addHours(2)->format('Y-m-d\\TH:i'),
    ))->toThrow(ValidationException::class);

    expect(OvertimeRequest::query()
        ->where('employee_id', $employee->id)
        ->whereDate('session_date', $clockIn->attendance_date->toDateString())
        ->count())->toBe(1);
});

it('prevents duplicate detached requests for the same future session even after cancellation', function () {
    $employee = overtimeEmployee();
    $scheduledStart = now('Asia/Makassar')->addDays(2)->setTime(17, 0);

    $first = app(CreateOvertimeRequest::class)->handle(
        employee: $employee,
        reason: null,
        scheduledStartLocal: $scheduledStart->format('Y-m-d\\TH:i'),
    );
    $first->update([
        'state' => OvertimeState::Cancelled,
        'cancelled_at' => now(),
    ]);

    expect(fn () => app(CreateOvertimeRequest::class)->handle(
        employee: $employee,
        reason: 'Pengajuan kedua pada sesi terencana yang sama.',
        scheduledStartLocal: $scheduledStart->copy()->addHour()->format('Y-m-d\\TH:i'),
    ))->toThrow(ValidationException::class);

    expect(OvertimeRequest::query()->where('employee_id', $employee->id)->count())->toBe(1);
});

it('keeps a cross-midnight session open until clock-out even after 24 hours', function () {
    $employee = overtimeEmployee();
    $clockIn = overtimeClockIn($employee);
    $clockIn->update(['recorded_at' => now()->subHours(30)]);

    expect(app(AttendanceSessionQuery::class)->openSession($employee)?->id)->toBe($clockIn->id);
});

it('shows the used-session state after the employee has clocked out today', function () {
    $employee = overtimeEmployee();
    $clockIn = overtimeClockIn($employee);

    AttendanceRecord::create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockOut,
        'work_type' => WorkType::Office,
        'recorded_at' => now()->addMinute(),
        'timezone' => 'Asia/Makassar',
        'attendance_date' => $clockIn->attendance_date,
    ]);

    Livewire::actingAs($employee->user)
        ->test(AttendancePage::class)
        ->assertSee('Absensi hari ini sudah digunakan')
        ->assertSee('Sesi hari ini sudah digunakan');
});

it('flags historical duplicate attendance sessions on one date for admin review', function () {
    $employee = overtimeEmployee();
    $date = now('Asia/Makassar')->toDateString();

    foreach ([
        [AttendanceType::ClockIn, now()->subHours(4)],
        [AttendanceType::ClockOut, now()->subHours(3)],
        [AttendanceType::ClockIn, now()->subHours(2)],
        [AttendanceType::ClockOut, now()->subHour()],
    ] as [$type, $recordedAt]) {
        AttendanceRecord::create([
            'employee_id' => $employee->id,
            'type' => $type,
            'work_type' => WorkType::Office,
            'recorded_at' => $recordedAt,
            'timezone' => 'Asia/Makassar',
            'attendance_date' => $date,
        ]);
    }

    $result = app(DailyAttendanceStatusService::class)->forEmployeeDate($employee, $date);

    expect($result['status'])->toBe('needs_review')
        ->and($result['needs_review'])->toBeTrue()
        ->and($result['events'])->toHaveCount(4);
});

it('rejects an overtime request created after the target date session has already closed', function () {
    $this->travelTo(now('Asia/Makassar')->setTime(10, 0));

    $employee = overtimeEmployee();
    $clockIn = overtimeClockIn($employee);

    AttendanceRecord::create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockOut,
        'work_type' => WorkType::Office,
        'recorded_at' => now()->addMinute(),
        'timezone' => 'Asia/Makassar',
        'attendance_date' => $clockIn->attendance_date,
    ]);

    expect(fn () => app(CreateOvertimeRequest::class)->handle(
        employee: $employee,
        reason: 'Pengajuan setelah sesi ditutup.',
        scheduledStartLocal: now('Asia/Makassar')->addHours(2)->format('Y-m-d\\TH:i'),
    ))->toThrow(ValidationException::class);

    expect(OvertimeRequest::query()->where('employee_id', $employee->id)->count())->toBe(0);
});

it('does not allow an overtime request rejected by admin to start', function () {
    Storage::fake('local');
    $employee = overtimeEmployee();
    $clockIn = overtimeClockIn($employee);
    $overtime = overtimeRequest($employee, $clockIn, now()->subMinute());
    $overtime->update(['approval_status' => OvertimeApprovalStatus::Rejected]);

    expect(fn () => app(ConfirmOvertimeStart::class)->handle(
        employee: $employee,
        overtime: $overtime,
        latitude: -5.14,
        longitude: 119.41,
        accuracy: 25,
        addressSnapshot: 'Makassar',
        selfie: UploadedFile::fake()->image('rejected-overtime.jpg'),
    ))->toThrow(ValidationException::class);

    expect(AttendanceRecord::query()
        ->where('employee_id', $employee->id)
        ->where('type', AttendanceType::OvertimeStart)
        ->exists())->toBeFalse();
});

it('defaults overtime confirmation to the session anchor timezone and work type with Manual source when omitted despite later GPS coordinates', function () {
    Storage::fake('local');
    $employee = overtimeEmployee();

    $clockIn = AttendanceRecord::create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Onsite,
        'recorded_at' => now(),
        'timezone' => 'Asia/Jakarta',
        'timezone_source' => 'manual',
        'attendance_date' => now('Asia/Jakarta')->toDateString(),
    ]);

    $overtime = overtimeRequest($employee, $clockIn, now()->subMinute()->toDateTimeString());
    $overtime->update(['timezone' => 'Asia/Makassar']);

    $record = app(ConfirmOvertimeStart::class)->handle(
        employee: $employee,
        overtime: $overtime,
        latitude: -2.5916,
        longitude: 140.6690,
        accuracy: 15,
        addressSnapshot: 'Jayapura',
        selfie: UploadedFile::fake()->image('overtime-different-gps-zone.jpg'),
    );

    expect($record->timezone)->toBe('Asia/Jakarta')
        ->and($record->work_type)->toBe(WorkType::Onsite)
        ->and($record->timezone_source)->toBe(TimezoneSource::Manual)
        ->and($record->attendance_date->toDateString())->toBe($clockIn->attendance_date->toDateString())
        ->and($overtime->fresh()->timezone)->toBe('Asia/Jakarta');
});

it('closes rejected overtime on clock-out and skips reminder notifications when it was rejected before starting', function () {
    Storage::fake('local');
    Notification::fake();

    $employee = overtimeEmployee();
    $clockIn = overtimeClockIn($employee);
    $overtime = overtimeRequest($employee, $clockIn, now()->addMinutes(10)->toDateTimeString());
    $overtime->update([
        'state' => OvertimeState::Scheduled,
        'approval_status' => OvertimeApprovalStatus::Rejected,
    ]);

    $this->artisan('overtime:refresh-states')->assertSuccessful();

    Notification::assertNothingSent();
    expect($overtime->fresh()->reminder_sent_at)->toBeNull()
        ->and($overtime->fresh()->state)->toBe(OvertimeState::Scheduled);

    $clockOut = app(RecordAttendance::class)->handle(
        employee: $employee,
        type: AttendanceType::ClockOut,
        workType: null,
        latitude: -5.14,
        longitude: 119.41,
        accuracy: 15,
        selfie: UploadedFile::fake()->image('clock-out-after-rejected-overtime.jpg'),
    );

    expect($clockOut->type)->toBe(AttendanceType::ClockOut)
        ->and($clockOut->session_anchor_id)->toBe($clockIn->id)
        ->and($overtime->fresh()->clock_out_record_id)->toBe($clockOut->id)
        ->and($overtime->fresh()->state)->toBe(OvertimeState::Cancelled);
});

it('throws a validation error instead of 404 when confirming overtime start before clocking in', function () {
    Storage::fake('local');

    $employee = overtimeEmployee();
    $overtime = OvertimeRequest::create([
        'employee_id' => $employee->id,
        'session_date' => now('Asia/Makassar')->toDateString(),
        'clock_in_record_id' => null,
        'reason' => 'Lembur terencana sebelum clock-in.',
        'scheduled_start_at' => now()->subMinute(),
        'timezone' => 'Asia/Makassar',
        'state' => OvertimeState::AwaitingPhoto,
        'approval_status' => OvertimeApprovalStatus::Approved,
    ]);

    expect(fn () => app(ConfirmOvertimeStart::class)->handle(
        employee: $employee,
        overtime: $overtime,
        latitude: -5.14,
        longitude: 119.41,
        accuracy: 25,
        addressSnapshot: 'Makassar',
        selfie: UploadedFile::fake()->image('pre-clock-in-overtime.jpg'),
    ))->toThrow(ValidationException::class);
});

it('syncs pre-clock-in overtime timezone to the resolved clock-in session timezone', function () {
    Storage::fake('local');

    $employee = overtimeEmployee();

    $overtime = app(CreateOvertimeRequest::class)->handle(
        employee: $employee,
        reason: 'Lembur onsite Jakarta.',
        scheduledStartLocal: now('Asia/Makassar')->addHours(2)->format('Y-m-d\\TH:i'),
    );

    expect($overtime->timezone)->toBe('Asia/Makassar');

    $clockIn = app(RecordAttendance::class)->handle(
        employee: $employee,
        type: AttendanceType::ClockIn,
        workType: WorkType::Onsite,
        latitude: -6.2088,
        longitude: 106.8456,
        accuracy: 15,
        selfie: UploadedFile::fake()->image('clock-in-jakarta.jpg'),
        timezone: AppTimezone::Wib,
    );

    expect($clockIn->timezone)->toBe('Asia/Jakarta')
        ->and($overtime->fresh()->clock_in_record_id)->toBe($clockIn->id)
        ->and($overtime->fresh()->timezone)->toBe('Asia/Jakarta');
});

it('blocks Setujui on closed photo-exception overtime without times while allowing Tolak and manual correction', function () {
    Storage::fake('local');
    Notification::fake();

    $employee = overtimeEmployee();
    $clockIn = overtimeClockIn($employee);
    $clockIn->forceFill(['recorded_at' => now()->subHours(8)])->save();
    $overtime = overtimeRequest($employee, $clockIn, now()->subHours(2)->toDateTimeString());

    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

    $this->actingAs($admin)
        ->post(route('admin.lembur.photo-exception', $overtime), [
            'photo_exception_reason' => 'Pegawai lupa foto karena kondisi darurat di site.',
        ])
        ->assertRedirect(route('admin.lembur.show', $overtime));

    expect($overtime->fresh()->state)->toBe(OvertimeState::NeedsReview);

    $clockOut = app(RecordAttendance::class)->handle(
        employee: $employee,
        type: AttendanceType::ClockOut,
        workType: null,
        latitude: -5.14,
        longitude: 119.41,
        accuracy: 25,
        selfie: UploadedFile::fake()->image('clock-out-photo-exception.jpg'),
    );

    $freshAfterClockOut = $overtime->fresh();
    expect($freshAfterClockOut->clock_out_record_id)->toBe($clockOut->id)
        ->and($freshAfterClockOut->state)->toBe(OvertimeState::NeedsReview)
        ->and($freshAfterClockOut->final_start_at)->toBeNull()
        ->and($freshAfterClockOut->final_end_at)->toBeNull();

    // Review Focus #4: approving closed photo-exception without final times fails with 422
    $this->actingAs($admin)
        ->post(route('admin.lembur.decide', $overtime), [
            'decision' => 'approved',
        ])
        ->assertStatus(422);

    expect($overtime->fresh()->approval_status)->toBe(OvertimeApprovalStatus::Pending);

    // Detail Lembur UI hides Setujui and shows Tolak + Koreksi jam lembur
    $this->actingAs($admin)
        ->get(route('admin.lembur.show', $overtime))
        ->assertOk()
        ->assertDontSee('Setujui')
        ->assertSee('Tolak')
        ->assertSee('Koreksi jam lembur');

    // Manual correction fills final times, approves, and completes
    $manualStart = now('Asia/Makassar')->subHours(2)->startOfMinute();
    $manualEnd = now('Asia/Makassar')->startOfMinute();

    $this->actingAs($admin)
        ->post(route('admin.lembur.finalize', $overtime), [
            'final_start_local' => $manualStart->format('Y-m-d\TH:i'),
            'final_end_local' => $manualEnd->format('Y-m-d\TH:i'),
            'finalization_reason' => 'Penetapan jam lembur sesuai log pekerjaan.',
        ])
        ->assertRedirect(route('admin.lembur.show', $overtime));

    $corrected = $overtime->fresh();
    expect($corrected->approval_status)->toBe(OvertimeApprovalStatus::Approved)
        ->and($corrected->state)->toBe(OvertimeState::Completed)
        ->and($corrected->finalization_source)->toBe(OvertimeFinalizationSource::Manual)
        ->and($corrected->final_start_at->toISOString())->toBe($manualStart->copy()->utc()->toISOString())
        ->and($corrected->final_end_at->toISOString())->toBe($manualEnd->copy()->utc()->toISOString());

    // Separate photo-exception request can be rejected with a required reason
    $otherEmployee = overtimeEmployee();
    $otherClockIn = overtimeClockIn($otherEmployee);
    $otherOvertime = overtimeRequest($otherEmployee, $otherClockIn, now()->subHours(2)->toDateTimeString());
    $otherOvertime->update([
        'state' => OvertimeState::NeedsReview,
        'photo_exception_reason' => 'Lupa foto.',
    ]);
    $otherClockOut = AttendanceRecord::create([
        'employee_id' => $otherEmployee->id,
        'session_anchor_id' => $otherClockIn->id,
        'type' => AttendanceType::ClockOut,
        'work_type' => WorkType::Office,
        'recorded_at' => now(),
        'timezone' => 'Asia/Makassar',
        'attendance_date' => $otherClockIn->attendance_date,
    ]);
    $otherOvertime->update(['clock_out_record_id' => $otherClockOut->id]);

    $this->actingAs($admin)
        ->post(route('admin.lembur.decide', $otherOvertime), [
            'decision' => 'rejected',
            'decision_note' => 'Tidak ada bukti pekerjaan lembur.',
        ])
        ->assertRedirect(route('admin.lembur.show', $otherOvertime));

    expect($otherOvertime->fresh()->approval_status)->toBe(OvertimeApprovalStatus::Rejected);
});

it('rejects manual finalization when an overtime request is already rejected', function () {
    $employee = overtimeEmployee();
    $clockIn = overtimeClockIn($employee);
    $clockOut = AttendanceRecord::create([
        'employee_id' => $employee->id,
        'session_anchor_id' => $clockIn->id,
        'type' => AttendanceType::ClockOut,
        'work_type' => WorkType::Office,
        'recorded_at' => now(),
        'timezone' => 'Asia/Makassar',
        'attendance_date' => $clockIn->attendance_date,
    ]);
    $overtime = overtimeRequest($employee, $clockIn, now()->subHour()->toDateTimeString());
    $overtime->update([
        'approval_status' => OvertimeApprovalStatus::Rejected,
        'state' => OvertimeState::NeedsReview,
        'clock_out_record_id' => $clockOut->id,
    ]);

    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

    $this->actingAs($admin)
        ->post(route('admin.lembur.finalize', $overtime), [
            'final_start_local' => now('Asia/Makassar')->subHour()->format('Y-m-d\TH:i'),
            'final_end_local' => now('Asia/Makassar')->format('Y-m-d\TH:i'),
            'finalization_reason' => 'Mencoba mengoreksi lembur yang sudah ditolak.',
        ])
        ->assertStatus(422);
});

it('requires a decision note of at least five characters when rejecting overtime', function () {
    $employee = overtimeEmployee();
    $clockIn = overtimeClockIn($employee);
    $overtime = overtimeRequest($employee, $clockIn, now()->addHour()->toDateTimeString());

    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

    $this->actingAs($admin)
        ->from(route('admin.lembur.show', $overtime))
        ->post(route('admin.lembur.decide', $overtime), [
            'decision' => 'rejected',
            'decision_note' => 'abc',
        ])
        ->assertSessionHasErrors('decision_note');

    $this->actingAs($admin)
        ->from(route('admin.lembur.show', $overtime))
        ->post(route('admin.lembur.decide', $overtime), [
            'decision' => 'rejected',
            'decision_note' => '',
        ])
        ->assertSessionHasErrors('decision_note');

    expect($overtime->fresh()->approval_status)->toBe(OvertimeApprovalStatus::Pending);
});

it('transitions a pending needs_review overtime with valid final times to completed when approved', function () {
    Notification::fake();

    $employee = overtimeEmployee();
    $clockIn = overtimeClockIn($employee);
    $start = now()->subHours(5);
    $end = now();
    $startRecord = AttendanceRecord::create([
        'employee_id' => $employee->id,
        'session_anchor_id' => $clockIn->id,
        'type' => AttendanceType::OvertimeStart,
        'work_type' => WorkType::Office,
        'recorded_at' => $start,
        'timezone' => 'Asia/Makassar',
        'attendance_date' => $clockIn->attendance_date,
    ]);
    $clockOut = AttendanceRecord::create([
        'employee_id' => $employee->id,
        'session_anchor_id' => $clockIn->id,
        'type' => AttendanceType::ClockOut,
        'work_type' => WorkType::Office,
        'recorded_at' => $end,
        'timezone' => 'Asia/Makassar',
        'attendance_date' => $clockIn->attendance_date,
    ]);
    $overtime = overtimeRequest($employee, $clockIn, $start->copy()->subMinutes(5)->toDateTimeString());
    $overtime->update([
        'state' => OvertimeState::NeedsReview,
        'approval_status' => OvertimeApprovalStatus::Pending,
        'start_record_id' => $startRecord->id,
        'clock_out_record_id' => $clockOut->id,
        'final_start_at' => $start,
        'final_end_at' => $end,
        'finalization_source' => OvertimeFinalizationSource::Actual,
        'finalized_at' => $end,
    ]);

    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

    $this->actingAs($admin)
        ->post(route('admin.lembur.decide', $overtime), [
            'decision' => 'approved',
        ])
        ->assertRedirect(route('admin.lembur.show', $overtime));

    expect($overtime->fresh()->approval_status)->toBe(OvertimeApprovalStatus::Approved)
        ->and($overtime->fresh()->state)->toBe(OvertimeState::Completed);

    Notification::assertSentTo($employee->user, OvertimeScheduleNotification::class);
});

it('renders the redesigned detail lembur admin UI with summary card, primary decision triggers, and modal correction', function () {
    $employee = overtimeEmployee();
    $clockIn = overtimeClockIn($employee);
    $start = now()->subHours(2)->startOfMinute();
    $end = now()->startOfMinute();
    $startRecord = AttendanceRecord::create([
        'employee_id' => $employee->id,
        'session_anchor_id' => $clockIn->id,
        'type' => AttendanceType::OvertimeStart,
        'work_type' => WorkType::Office,
        'recorded_at' => $start,
        'timezone' => 'Asia/Makassar',
        'attendance_date' => $clockIn->attendance_date,
    ]);
    $clockOut = AttendanceRecord::create([
        'employee_id' => $employee->id,
        'session_anchor_id' => $clockIn->id,
        'type' => AttendanceType::ClockOut,
        'work_type' => WorkType::Office,
        'recorded_at' => $end,
        'timezone' => 'Asia/Makassar',
        'attendance_date' => $clockIn->attendance_date,
    ]);
    $overtime = overtimeRequest($employee, $clockIn, $start->copy()->subMinutes(5)->toDateTimeString());
    $overtime->update([
        'state' => OvertimeState::Completed,
        'approval_status' => OvertimeApprovalStatus::Pending,
        'start_record_id' => $startRecord->id,
        'clock_out_record_id' => $clockOut->id,
        'final_start_at' => $start,
        'final_end_at' => $end,
        'finalization_source' => OvertimeFinalizationSource::Actual,
        'finalized_at' => $end,
    ]);

    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

    $this->actingAs($admin)
        ->get(route('admin.lembur.show', $overtime))
        ->assertOk()
        ->assertSee('Waktu Lembur Tercatat di Rekap')
        ->assertSee('WITA')
        ->assertSee('Aksi Admin')
        ->assertSee('Setujui')
        ->assertSee('Tolak')
        ->assertSee('Koreksi jam lembur')
        ->assertDontSee('Waktu selesai terjadwal (data lama)')
        ->assertDontSee('Finalisasi rentang lembur');
});

it('renders confirm-actual action on detail lembur when approved overtime exceeds max duration', function () {
    $employee = overtimeEmployee();
    $clockIn = overtimeClockIn($employee);
    $start = now()->subHours(5)->startOfMinute();
    $end = now()->startOfMinute();
    $startRecord = AttendanceRecord::create([
        'employee_id' => $employee->id,
        'session_anchor_id' => $clockIn->id,
        'type' => AttendanceType::OvertimeStart,
        'work_type' => WorkType::Office,
        'recorded_at' => $start,
        'timezone' => 'Asia/Makassar',
        'attendance_date' => $clockIn->attendance_date,
    ]);
    $clockOut = AttendanceRecord::create([
        'employee_id' => $employee->id,
        'session_anchor_id' => $clockIn->id,
        'type' => AttendanceType::ClockOut,
        'work_type' => WorkType::Office,
        'recorded_at' => $end,
        'timezone' => 'Asia/Makassar',
        'attendance_date' => $clockIn->attendance_date,
    ]);
    $overtime = overtimeRequest($employee, $clockIn, $start->copy()->subMinutes(5)->toDateTimeString());
    $overtime->update([
        'state' => OvertimeState::NeedsReview,
        'approval_status' => OvertimeApprovalStatus::Approved,
        'start_record_id' => $startRecord->id,
        'clock_out_record_id' => $clockOut->id,
        'final_start_at' => $start,
        'final_end_at' => $end,
        'finalization_source' => OvertimeFinalizationSource::Actual,
        'finalized_at' => $end,
    ]);

    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

    $this->actingAs($admin)
        ->get(route('admin.lembur.show', $overtime))
        ->assertOk()
        ->assertSee('Konfirmasi sesuai aktual')
        ->assertSee('Koreksi jam lembur')
        ->assertDontSee('Setujui')
        ->assertDontSee('Tolak');
});

it('enforces self-approval and lifecycle guards on confirmActual and finalize', function () {
    $employee = overtimeEmployee();
    $employee->user->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();
    $clockIn = overtimeClockIn($employee);
    $start = now()->subHours(5)->startOfMinute();
    $end = now()->startOfMinute();

    $overtime = overtimeRequest($employee, $clockIn, $start->toDateTimeString());
    $overtime->update([
        'state' => OvertimeState::NeedsReview,
        'approval_status' => OvertimeApprovalStatus::Approved,
        'final_start_at' => $start,
        'final_end_at' => $end,
        'finalization_source' => OvertimeFinalizationSource::Actual,
        'finalized_at' => $end,
    ]);

    // Non-self guard on confirmActual
    $this->actingAs($employee->user)
        ->post(route('admin.lembur.confirm-actual', $overtime))
        ->assertForbidden();

    $otherAdmin = User::factory()->create();
    $otherAdmin->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

    // Unclosed session cannot be manually corrected via finalize
    $this->actingAs($otherAdmin)
        ->post(route('admin.lembur.finalize', $overtime), [
            'final_start_local' => $start->copy()->setTimezone('Asia/Makassar')->format('Y-m-d\TH:i'),
            'final_end_local' => $end->copy()->setTimezone('Asia/Makassar')->format('Y-m-d\TH:i'),
            'finalization_reason' => 'Percobaan koreksi sebelum sesi absensi ditutup.',
        ])
        ->assertStatus(422);

    // Cancelled overtime cannot be confirmed actual or manually corrected
    $clockOut = AttendanceRecord::create([
        'employee_id' => $employee->id,
        'session_anchor_id' => $clockIn->id,
        'type' => AttendanceType::ClockOut,
        'work_type' => WorkType::Office,
        'recorded_at' => $end,
        'timezone' => 'Asia/Makassar',
        'attendance_date' => $clockIn->attendance_date,
    ]);
    $overtime->update([
        'state' => OvertimeState::Cancelled,
        'clock_out_record_id' => $clockOut->id,
    ]);

    $this->actingAs($otherAdmin)
        ->post(route('admin.lembur.confirm-actual', $overtime))
        ->assertStatus(422);

    $this->actingAs($otherAdmin)
        ->post(route('admin.lembur.finalize', $overtime), [
            'final_start_local' => $start->copy()->setTimezone('Asia/Makassar')->format('Y-m-d\TH:i'),
            'final_end_local' => $end->copy()->setTimezone('Asia/Makassar')->format('Y-m-d\TH:i'),
            'finalization_reason' => 'Percobaan koreksi lembur dibatalkan.',
        ])
        ->assertStatus(422);
});

it('flags zero-minute overtime pairs on clock-out for review without finalizing times', function () {
    Storage::fake('local');

    $frozenNow = now()->startOfSecond();
    $this->travelTo($frozenNow);

    $employee = overtimeEmployee();
    $clockIn = AttendanceRecord::create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => $frozenNow->copy()->subHours(8),
        'timezone' => 'Asia/Makassar',
        'attendance_date' => $frozenNow->copy()->subHours(8)->setTimezone('Asia/Makassar')->toDateString(),
    ]);
    $startRecord = AttendanceRecord::create([
        'employee_id' => $employee->id,
        'session_anchor_id' => $clockIn->id,
        'type' => AttendanceType::OvertimeStart,
        'work_type' => WorkType::Office,
        'recorded_at' => $frozenNow,
        'timezone' => 'Asia/Makassar',
        'attendance_date' => $clockIn->attendance_date,
    ]);

    $overtime = overtimeRequest($employee, $clockIn, $frozenNow->copy()->subMinutes(5)->toDateTimeString());
    $overtime->update([
        'approval_status' => OvertimeApprovalStatus::Approved,
        'state' => OvertimeState::InProgress,
        'start_record_id' => $startRecord->id,
        'photo_confirmed_at' => $frozenNow,
    ]);

    app(RecordAttendance::class)->handle(
        employee: $employee,
        type: AttendanceType::ClockOut,
        workType: null,
        latitude: -5.14,
        longitude: 119.41,
        accuracy: 25,
        selfie: UploadedFile::fake()->image('clock-out-zero-minute.jpg'),
    );

    $fresh = $overtime->fresh();
    expect($fresh->state)->toBe(OvertimeState::NeedsReview)
        ->and($fresh->final_start_at)->toBeNull()
        ->and($fresh->final_end_at)->toBeNull()
        ->and($fresh->finalization_source)->toBeNull()
        ->and($fresh->finalized_at)->toBeNull();

    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

    $this->actingAs($admin)
        ->get(route('admin.lembur.show', $fresh))
        ->assertOk()
        ->assertDontSee('Konfirmasi sesuai aktual')
        ->assertDontSee('Setujui')
        ->assertSee('Koreksi jam lembur');
});

it('keeps the scheduled local date when overtime is more than 24 hours after an early-morning clock in', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-10 02:00:00', 'Asia/Makassar'));

    try {
        $employee = overtimeEmployee();
        $clockIn = overtimeClockIn($employee);

        // 25 jam setelah clock in dini hari: di luar jendela tautan 24 jam,
        // sehingga sesi terjadwal mengikuti tanggal lokal jadwalnya.
        $overtime = app(CreateOvertimeRequest::class)->handle(
            employee: $employee,
            reason: 'Lembur susulan',
            scheduledStartLocal: '2026-12-11T03:00',
        );

        expect($overtime->clock_in_record_id)->toBeNull()
            ->and($overtime->session_date->toDateString())->toBe('2026-12-11')
            ->and($overtime->scheduled_start_at->toIso8601String())->toBe('2026-12-10T19:00:00+00:00');
    } finally {
        Carbon::setTestNow();
    }
});
