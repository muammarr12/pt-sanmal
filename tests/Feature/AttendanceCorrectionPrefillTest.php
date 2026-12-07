<?php

use App\Enums\AttendanceCorrectionStatus;
use App\Enums\AttendanceType;
use App\Enums\UserRole;
use App\Enums\WorkType;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function prefillEmployeeUser(): array
{
    $user = User::factory()->create();
    $user->forceFill(['role' => UserRole::Employee, 'is_active' => true])->save();

    return [$user, Employee::create(['user_id' => $user->id])];
}

function prefillClockIn(Employee $employee): AttendanceRecord
{
    $recordedAt = now()->subHours(3);

    return AttendanceRecord::create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => $recordedAt,
        'timezone' => 'Asia/Makassar',
        'attendance_date' => $recordedAt->copy()->setTimezone('Asia/Makassar')->toDateString(),
    ]);
}

it('T1: pegawai kirim koreksi Clock In untuk record miliknya', function () {
    [$user, $employee] = prefillEmployeeUser();
    $record = prefillClockIn($employee);
    $requestedLocal = $record->recorded_at->copy()->setTimezone('Asia/Makassar')->subMinutes(15)->startOfMinute();

    $response = $this->actingAs($user)->post(route('koreksi-absensi.store'), [
        'requested_type' => 'clock_in',
        'attendance_record_id' => $record->id,
        'requested_recorded_at_local' => $requestedLocal->format('Y-m-d\TH:i'),
        'reason' => 'Waktu masuk sesuai bukti yang saya lampirkan.',
    ]);

    $response->assertRedirect(route('permohonan.index'));

    $correction = AttendanceCorrection::query()->firstOrFail();

    expect($correction->employee_id)->toBe($employee->id)
        ->and($correction->attendance_record_id)->toBe($record->id)
        ->and($correction->session_anchor_id)->toBe($record->id)
        ->and($correction->requested_type)->toBe(AttendanceType::ClockIn)
        ->and($correction->status)->toBe(AttendanceCorrectionStatus::Pending)
        ->and($correction->attachment_path)->toBeNull()
        ->and($correction->requested_recorded_at->equalTo($requestedLocal->copy()->utc()))->toBeTrue();

    $this->assertDatabaseHas('audit_logs', [
        'user_id' => $user->id,
        'action' => 'attendance_correction.submitted',
        'auditable_type' => AttendanceCorrection::class,
        'auditable_id' => $correction->id,
    ]);
});

it('T2: pegawai tidak dapat kirim koreksi Clock Out saat sesi masih aktif', function () {
    [$user, $employee] = prefillEmployeeUser();
    $clockIn = prefillClockIn($employee);
    $requestedLocal = now('Asia/Makassar')->subMinutes(20);

    $this->actingAs($user)->post(route('koreksi-absensi.store'), [
        'requested_type' => 'clock_out',
        'attendance_record_id' => '',
        'session_anchor_id' => $clockIn->id,
        'requested_recorded_at_local' => $requestedLocal->format('Y-m-d\TH:i'),
        'reason' => 'Saya lupa melakukan Clock Out setelah pekerjaan selesai.',
    ])->assertSessionHasErrors(['kind' => 'Sesi absen masih aktif. Silakan absen pulang normal.']);

    expect(AttendanceCorrection::query()->count())->toBe(0);

    $this->assertDatabaseMissing('attendance_records', [
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockOut->value,
    ]);
});

it('T3: pegawai kirim koreksi tipe yang salah untuk record', function () {
    [$user, $employee] = prefillEmployeeUser();
    $record = prefillClockIn($employee);
    $requestedLocal = $record->recorded_at->copy()->setTimezone('Asia/Makassar')->subMinutes(10);

    $this->actingAs($user)->post(route('koreksi-absensi.store'), [
        'requested_type' => 'clock_out',
        'attendance_record_id' => $record->id,
        'requested_recorded_at_local' => $requestedLocal->format('Y-m-d\TH:i'),
        'reason' => 'Saya ingin mengubah waktu absensi.',
    ])->assertStatus(302)
        ->assertSessionHasErrors('attendance_record_id');

    expect(AttendanceCorrection::query()->count())->toBe(0);
});

it('T4: pegawai kirim koreksi untuk record milik pegawai lain', function () {
    [$user] = prefillEmployeeUser();
    [, $otherEmployee] = prefillEmployeeUser();
    $record = prefillClockIn($otherEmployee);
    $requestedLocal = $record->recorded_at->copy()->setTimezone('Asia/Makassar')->subMinutes(10);

    $this->actingAs($user)->post(route('koreksi-absensi.store'), [
        'requested_type' => 'clock_in',
        'attendance_record_id' => $record->id,
        'requested_recorded_at_local' => $requestedLocal->format('Y-m-d\TH:i'),
        'reason' => 'Saya ingin mengubah waktu absensi.',
    ])->assertNotFound();

    expect(AttendanceCorrection::query()->count())->toBe(0);
});

it('T5: pegawai kirim koreksi dengan lampiran', function () {
    [$user, $employee] = prefillEmployeeUser();
    $record = prefillClockIn($employee);
    $requestedLocal = $record->recorded_at->copy()->setTimezone('Asia/Makassar')->subMinutes(10);

    Storage::fake('local');

    $this->actingAs($user)->post(route('koreksi-absensi.store'), [
        'requested_type' => 'clock_in',
        'attendance_record_id' => $record->id,
        'requested_recorded_at_local' => $requestedLocal->format('Y-m-d\TH:i'),
        'reason' => 'Waktu masuk sesuai dokumen pendukung.',
        'attachment' => UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
    ])->assertRedirect(route('permohonan.index'));

    $correction = AttendanceCorrection::query()->firstOrFail();

    expect($correction->attachment_path)->not->toBeNull();
    Storage::disk('local')->assertExists($correction->attachment_path);
});

it('T6: pegawai kirim koreksi tanpa lampiran', function () {
    [$user, $employee] = prefillEmployeeUser();
    $record = prefillClockIn($employee);
    $requestedLocal = $record->recorded_at->copy()->setTimezone('Asia/Makassar')->subMinutes(10);

    $this->actingAs($user)->post(route('koreksi-absensi.store'), [
        'requested_type' => 'clock_in',
        'attendance_record_id' => $record->id,
        'requested_recorded_at_local' => $requestedLocal->format('Y-m-d\TH:i'),
        'reason' => 'Waktu masuk perlu disesuaikan.',
    ])->assertRedirect(route('permohonan.index'));

    $correction = AttendanceCorrection::query()->firstOrFail();

    expect($correction->attachment_path)->toBeNull();
});

it('T7: payload Clock In dari riwayat diisi ke form create', function () {
    [$user, $employee] = prefillEmployeeUser();
    $record = prefillClockIn($employee);

    $this->actingAs($user)->get(route('koreksi-absensi.create', ['record' => $record->id]))
        ->assertOk()
        ->assertViewHas('selectedRecord', fn ($selected) => $selected->id === $record->id)
        ->assertSee('type="file"', false)
        ->assertSee('data-flux-input-file', false)
        ->assertSee('pointer-events-none', false)
        ->assertSee('data-flux-button', false);
});

it('T8: payload Clock Out dari riwayat diisi ke form create', function () {
    [$user, $employee] = prefillEmployeeUser();
    $clockIn = prefillClockIn($employee);
    $clockOut = AttendanceRecord::create([
        'employee_id' => $employee->id,
        'session_anchor_id' => $clockIn->id,
        'type' => AttendanceType::ClockOut,
        'work_type' => WorkType::Office,
        'recorded_at' => $clockIn->recorded_at->copy()->addHours(2),
        'timezone' => 'Asia/Makassar',
        'attendance_date' => $clockIn->recorded_at->copy()->setTimezone('Asia/Makassar')->toDateString(),
    ]);

    $this->actingAs($user)->get(route('koreksi-absensi.create', ['record' => $clockOut->id]))
        ->assertOk()
        ->assertViewHas('selectedRecord', fn ($selected) => $selected->id === $clockOut->id);
});

it('T9: event overtime_start boleh diakses dari form create', function () {
    [$user, $employee] = prefillEmployeeUser();
    $overtime = AttendanceRecord::create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::OvertimeStart,
        'work_type' => WorkType::Office,
        'recorded_at' => now()->subHours(1),
        'timezone' => 'Asia/Makassar',
        'attendance_date' => now()->setTimezone('Asia/Makassar')->toDateString(),
    ]);

    $this->actingAs($user)->get(route('koreksi-absensi.create', ['record' => $overtime->id]))
        ->assertOk()
        ->assertSee('data-testid="correction-target"', false);
});

it('T10: pegawai tidak dapat kirim koreksi Clock Out untuk sesi yang sudah ada Clock Out', function () {
    [$user, $employee] = prefillEmployeeUser();
    $clockIn = prefillClockIn($employee);
    $clockOut = AttendanceRecord::create([
        'employee_id' => $employee->id,
        'session_anchor_id' => $clockIn->id,
        'type' => AttendanceType::ClockOut,
        'work_type' => WorkType::Office,
        'recorded_at' => $clockIn->recorded_at->copy()->addHours(2),
        'timezone' => 'Asia/Makassar',
        'attendance_date' => $clockIn->recorded_at->copy()->setTimezone('Asia/Makassar')->toDateString(),
    ]);
    $requestedLocal = $clockOut->recorded_at->copy()->setTimezone('Asia/Makassar')->subMinutes(30);

    $this->actingAs($user)->post(route('koreksi-absensi.store'), [
        'requested_type' => 'clock_out',
        'attendance_record_id' => $clockOut->id,
        'requested_recorded_at_local' => $requestedLocal->format('Y-m-d\TH:i'),
        'reason' => 'Saya ingin mengubah waktu keluar.',
    ])->assertRedirect(route('permohonan.index'));

    expect(AttendanceCorrection::query()->count())->toBe(1);
});
