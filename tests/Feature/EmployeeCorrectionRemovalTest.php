<?php

use App\Enums\AttendanceCorrectionStatus;
use App\Enums\AttendanceType;
use App\Enums\UserRole;
use App\Enums\WorkType;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\User;
use App\Services\Admin\PengajuanListingService;

function removalEmployeeUser(): User
{
    $user = User::factory()->create(['email_verified_at' => now()]);
    $user->forceFill([
        'role' => UserRole::Employee,
        'is_active' => true,
        'must_change_password' => false,
    ])->save();

    Employee::query()->create([
        'user_id' => $user->id,
        'joined_at' => now()->toDateString(),
    ]);

    return $user->fresh();
}

function removalAdminUser(): User
{
    $user = User::factory()->create(['email_verified_at' => now()]);
    $user->forceFill([
        'role' => UserRole::Admin,
        'is_active' => true,
        'must_change_password' => false,
    ])->save();

    return $user->fresh();
}

test('employee attendance correction routes and admin pengajuan tab are removed', function () {
    $employee = removalEmployeeUser();
    $admin = removalAdminUser();

    $record = AttendanceRecord::query()->create([
        'employee_id' => $employee->employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => now()->subHours(3),
        'timezone' => 'Asia/Makassar',
        'attendance_date' => now('Asia/Makassar')->toDateString(),
    ]);

    $this->actingAs($employee)->get('/koreksi-absensi/buat')->assertNotFound();
    $this->actingAs($employee)->post('/koreksi-absensi', [])->assertNotFound();
    $this->actingAs($employee)->patch('/koreksi-absensi/1/batalkan')->assertNotFound();

    $this->actingAs($admin)->get('/admin/koreksi-absensi')->assertNotFound();
    $this->actingAs($admin)->get('/admin/koreksi-absensi/1')->assertNotFound();
    $this->actingAs($admin)->post('/admin/koreksi-absensi/1/keputusan', [])->assertNotFound();
    $this->actingAs($admin)->get('/admin/pengajuan/koreksi-absensi/1')->assertNotFound();
    $this->actingAs($admin)->get('/admin/pengajuan/ekspor?type=koreksi-absensi')->assertSessionHasErrors('type');

    $this->actingAs($admin)->get('/admin/pengajuan')
        ->assertOk()
        ->assertDontSee('Koreksi Absensi');

    $this->actingAs($admin)->get('/dashboard')
        ->assertOk()
        ->assertDontSee('Koreksi absensi menunggu');

    $this->actingAs($employee)->get('/permohonan')
        ->assertOk()
        ->assertDontSee('Koreksi Absensi')
        ->assertDontSee('Koreksi absensi')
        ->assertDontSee('koreksi_absensi');

    $this->actingAs($employee)->get('/permohonan?type=koreksi_absensi')->assertSessionHasErrors('type');

    $this->actingAs($employee)->get('/riwayat-absensi')
        ->assertOk()
        ->assertDontSee('Ajukan koreksi absensi')
        ->assertDontSee('Lupa absen pulang')
        ->assertDontSee('event-correction-footer');

    $this->actingAs($employee)->get('/dashboard')
        ->assertOk()
        ->assertDontSee('Koreksi');

    expect(PengajuanListingService::VALID_TABS)->toBe(['permohonan', 'lembur', 'reset-password'])
        ->and(file_exists(app_path('Http/Controllers/AttendanceCorrectionController.php')))->toBeFalse()
        ->and(file_exists(app_path('Http/Controllers/Admin/Pengajuan/AdminAttendanceCorrectionController.php')))->toBeFalse()
        ->and(file_exists(app_path('Exports/AttendanceCorrectionExport.php')))->toBeFalse()
        ->and(file_exists(app_path('Actions/Attendance/ApproveAttendanceCorrection.php')))->toBeFalse()
        ->and(file_exists(app_path('Enums/AttendanceCorrectionKind.php')))->toBeFalse()
        ->and(file_exists(app_path('Support/Attendance/ForgottenAttendanceRules.php')))->toBeFalse()
        ->and(file_exists(app_path('Policies/AttendanceCorrectionPolicy.php')))->toBeFalse();

    $correctedLocal = $record->recordedAtLocal()->subMinutes(15)->startOfMinute();
    $this->actingAs($admin)->post(route('admin.kehadiran.correct-timestamp', $record), [
        'recorded_at_local' => $correctedLocal->format('Y-m-d\TH:i'),
        'reason' => 'Koreksi langsung oleh admin setelah verifikasi log.',
    ])->assertRedirect();

    $correction = AttendanceCorrection::query()->where('attendance_record_id', $record->id)->first();
    expect($correction)->not->toBeNull()
        ->and($correction->status)->toBe(AttendanceCorrectionStatus::Approved)
        ->and($record->fresh()->effectiveRecordedAt()->format('Y-m-d H:i:s'))
        ->toBe($correctedLocal->copy()->utc()->format('Y-m-d H:i:s'));
});
