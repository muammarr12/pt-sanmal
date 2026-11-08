<?php

use App\Enums\LeaveRequestStatus;
use App\Enums\OvertimeApprovalStatus;
use App\Enums\OvertimeState;
use App\Enums\UserRole;
use App\Models\AttendanceCorrection;
use App\Models\Employee;
use App\Models\LeaveType;
use App\Models\OvertimeRequest;
use App\Models\PasswordResetRequest;
use App\Models\User;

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
        ->get(route('admin.leave-requests.index'))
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
        ->get(route('admin.attendance-corrections.index'))
        ->assertOk();

    $response->assertSee('sanmal-badge-dialect');
});

test('admin overtime requests index emits dialect badge marker', function () {
    $admin = opCreateUserWithRole(UserRole::Admin);
    $employee = opCreateEmployeeFor(opCreateUserWithRole(UserRole::Employee));

    OvertimeRequest::query()->create([
        'employee_id' => $employee->id,
        'scheduled_start_at' => now('Asia/Makassar'),
        'state' => OvertimeState::Scheduled,
        'approval_status' => OvertimeApprovalStatus::Pending,
        'timezone' => 'Asia/Makassar',
        'reason' => 'Lembur uji coba.',
    ]);

    $response = $this->actingAs($admin)
        ->get(route('admin.overtime-requests.index'))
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
        ->get(route('admin.password-reset-requests.index'))
        ->assertOk();

    $response->assertSee('sanmal-badge-dialect');
});
