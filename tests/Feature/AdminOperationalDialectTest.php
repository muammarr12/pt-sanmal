<?php

use App\Enums\AttendanceType;
use App\Enums\LeaveRequestStatus;
use App\Enums\OvertimeApprovalStatus;
use App\Enums\OvertimeState;
use App\Enums\UserRole;
use App\Enums\WorkType;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\EmploymentPeriod;
use App\Models\LeaveType;
use App\Models\OvertimeRequest;
use App\Models\PasswordResetRequest;
use App\Models\User;
use Livewire\Livewire;

// Catatan cakupan: guard ini mencakup halaman operasional yang merender <x-ui.badge>
// dengan data (badge otomatis muncul): leave, koreksi, overtime, reset-password,
// rekap harian, dan kehadiran. Halaman dashboard admin (angka polos, tidak ada badge)
// dan audit-log (teks, tidak ada badge) sengaja tidak termasuk — keduanya tidak
// memakai x-ui.badge, oleh karena marker sanmal-badge-dialect tidak relevan di sana.

function opCreateUserWithRole(UserRole $role): User
{
    $user = User::factory()->create();
    $user->forceFill(['role' => $role, 'is_active' => true])->save();

    return $user;
}

function opCreateEmployeeFor(User $user): Employee
{
    return Employee::create(['user_id' => $user->id]);
}

test('admin leave requests index emits dialect badge marker', function () {
    $admin = opCreateUserWithRole(UserRole::Admin);
    opCreateEmployeeFor($admin);

    $employeeUser = opCreateUserWithRole(UserRole::Employee);
    $employee = opCreateEmployeeFor($employeeUser);
    $type = LeaveType::create(['code' => 'izin-op', 'name' => 'Izin OP', 'is_active' => true]);

    $employee->leaveRequests()->create([
        'leave_type_id' => $type->id,
        'start_date' => '2026-11-06',
        'end_date' => '2026-11-07',
        'reason' => 'Keperluan keluarga.',
        'status' => LeaveRequestStatus::Pending,
    ]);

    $response = $this->actingAs($admin)
        ->get(route('admin.pengajuan', ['tab' => 'permohonan']))
        ->assertOk();

    $response->assertSee('sanmal-badge-dialect');
});

test('admin attendance corrections index emits dialect badge marker', function () {
    $admin = opCreateUserWithRole(UserRole::Admin);
    $employee = opCreateEmployeeFor(opCreateUserWithRole(UserRole::Employee));

    AttendanceCorrection::query()->create([
        'employee_id' => $employee->id,
        'requested_type' => 'clock_in',
        'requested_recorded_at' => now('Asia/Makassar'),
        'attendance_date' => '2026-11-06',
        'reason' => 'Perlu koreksi.',
        'status' => 'pending',
    ]);

    $response = $this->actingAs($admin)
        ->get(route('admin.pengajuan', ['tab' => 'koreksi-absensi']))
        ->assertOk();

    $response->assertSee('sanmal-badge-dialect');
});

test('admin overtime requests index emits dialect badge marker', function () {
    $admin = opCreateUserWithRole(UserRole::Admin);
    $employee = opCreateEmployeeFor(opCreateUserWithRole(UserRole::Employee));

    OvertimeRequest::query()->create([
        'employee_id' => $employee->id,
        'session_date' => now('Asia/Makassar')->toDateString(),
        'scheduled_start_at' => now('Asia/Makassar'),
        'state' => OvertimeState::Scheduled,
        'approval_status' => OvertimeApprovalStatus::Pending,
        'timezone' => 'Asia/Makassar',
        'reason' => 'Lembur uji coba.',
    ]);

    $response = $this->actingAs($admin)
        ->get(route('admin.pengajuan', ['tab' => 'lembur']))
        ->assertOk();

    $response->assertSee('sanmal-badge-dialect');
});

test('admin password reset requests index emits dialect badge marker', function () {
    $admin = opCreateUserWithRole(UserRole::Admin);
    $user = opCreateUserWithRole(UserRole::Employee);

    PasswordResetRequest::query()->create([
        'user_id' => $user->id,
        'status' => 'pending',
    ]);

    $response = $this->actingAs($admin)
        ->get(route('admin.pengajuan', ['tab' => 'reset-password']))
        ->assertOk();

    $response->assertSee('sanmal-badge-dialect');
});

test('admin daily attendance (rekap harian) emits dialect badge marker', function () {
    $admin = opCreateUserWithRole(UserRole::Admin);
    $employee = opCreateEmployeeFor($admin);
    EmploymentPeriod::create([
        'employee_id' => $employee->id,
        'started_at' => now('Asia/Makassar')->subDay()->toDateString(),
        'ended_at' => null,
        'reason' => 'account_created',
    ]);

    $response = $this->actingAs($admin)
        ->get(route('admin.rekap-harian', ['date' => now('Asia/Makassar')->toDateString()]))
        ->assertOk();

    $response->assertSee('sanmal-badge-dialect');
});

test('admin kehadiran page emits dialect badge marker', function () {
    $admin = opCreateUserWithRole(UserRole::Admin);
    $employee = opCreateEmployeeFor(opCreateUserWithRole(UserRole::Employee));

    AttendanceRecord::query()->create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => now('Asia/Makassar'),
        'attendance_date' => now('Asia/Makassar')->toDateString(),
        'timezone' => 'Asia/Makassar',
        'location_id' => null,
        'project_id' => null,
    ]);

    Livewire::actingAs($admin)
        ->test('pages::admin.kehadiran')
        ->set('dateFrom', now('Asia/Makassar')->toDateString())
        ->set('dateTo', now('Asia/Makassar')->toDateString())
        ->assertSee('sanmal-badge-dialect');
});
