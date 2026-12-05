<?php

use App\Enums\AttendanceCorrectionStatus;
use App\Enums\AttendanceType;
use App\Enums\LeaveRequestStatus;
use App\Enums\OvertimeApprovalStatus;
use App\Enums\OvertimeState;
use App\Enums\PasswordResetRequestStatus;
use App\Enums\UserRole;
use App\Models\AttendanceCorrection;
use App\Models\Employee;
use App\Models\EmploymentPeriod;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\OvertimeRequest;
use App\Models\PasswordResetRequest;
use App\Models\User;

function pengajuanExportActors(): array
{
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

    $employeeUser = User::factory()->create();
    $employeeUser->forceFill(['role' => UserRole::Employee, 'is_active' => true])->save();
    $employee = Employee::query()->create([
        'user_id' => $employeeUser->id,
        'joined_at' => '2026-01-01',
    ]);

    EmploymentPeriod::create([
        'employee_id' => $employee->id,
        'started_at' => '2026-01-01',
        'ended_at' => null,
        'reason' => 'account_created',
    ]);

    return [$admin, $employeeUser, $employee];
}

it('exports koreksi-absensi via centralized export route', function () {
    [$admin, , $employee] = pengajuanExportActors();

    AttendanceCorrection::query()->create([
        'employee_id' => $employee->id,
        'requested_type' => AttendanceType::ClockIn,
        'requested_recorded_at' => '2026-11-01 08:00:00',
        'attendance_date' => '2026-11-01',
        'reason' => 'Koreksi uji',
        'status' => AttendanceCorrectionStatus::Pending,
    ]);

    $response = $this->actingAs($admin)
        ->get(route('admin.pengajuan.export', ['type' => 'koreksi-absensi']));

    $response->assertStatus(200);
    $response->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
});

it('exports permohonan without leave_type_id filter', function () {
    [$admin, , $employee] = pengajuanExportActors();
    $leaveType = LeaveType::query()->create(['code' => 'izin', 'name' => 'Izin', 'is_active' => true]);

    LeaveRequest::query()->create([
        'employee_id' => $employee->id,
        'leave_type_id' => $leaveType->id,
        'start_date' => '2026-11-01',
        'end_date' => '2026-11-01',
        'reason' => 'Urusan keluarga',
        'status' => LeaveRequestStatus::Pending,
    ]);

    $response = $this->actingAs($admin)
        ->get(route('admin.pengajuan.export', [
            'type' => 'permohonan',
        ]));

    $response->assertStatus(200);
    $response->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
});

it('exports lembur with session_date range filter without SQL error', function () {
    [$admin, , $employee] = pengajuanExportActors();

    OvertimeRequest::query()->create([
        'employee_id' => $employee->id,
        'session_date' => '2026-11-10',
        'scheduled_start_at' => '2026-11-10 10:00:00',
        'approval_status' => OvertimeApprovalStatus::Pending,
        'state' => OvertimeState::Scheduled,
    ]);

    $response = $this->actingAs($admin)
        ->get(route('admin.pengajuan.export', [
            'type' => 'lembur',
            'from' => '2026-11-01',
            'to' => '2026-11-30',
            'status' => 'pending',
        ]));

    $response->assertStatus(200);
    $response->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
});

it('exports reset-password with status and date filters', function () {
    [$admin, $employeeUser] = pengajuanExportActors();
    $today = now(config('sanmal.reporting_timezone'));

    PasswordResetRequest::query()->create([
        'user_id' => $employeeUser->id,
        'status' => PasswordResetRequestStatus::Pending,
    ]);

    $response = $this->actingAs($admin)
        ->get(route('admin.pengajuan.export', [
            'type' => 'reset-password',
            'status' => 'pending',
            'from' => $today->copy()->startOfMonth()->toDateString(),
            'to' => $today->copy()->endOfMonth()->toDateString(),
        ]));

    $response->assertStatus(200);
    $response->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
});

it('exports permohonan via centralized export route with leave_type_id filter', function () {
    [$admin, , $employee] = pengajuanExportActors();
    $leaveType = LeaveType::query()->create(['code' => 'cuti', 'name' => 'Cuti', 'is_active' => true]);

    LeaveRequest::query()->create([
        'employee_id' => $employee->id,
        'leave_type_id' => $leaveType->id,
        'start_date' => '2026-11-02',
        'end_date' => '2026-11-03',
        'reason' => 'Cuti tahunan',
        'status' => LeaveRequestStatus::Pending,
    ]);

    $response = $this->actingAs($admin)
        ->get(route('admin.pengajuan.export', [
            'type' => 'permohonan',
            'leave_type_id' => $leaveType->id,
        ]));

    $response->assertStatus(200);
    $response->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
});

it('redirects back with warning when pengajuan export has zero matching rows', function () {
    [$admin] = pengajuanExportActors();

    $response = $this->actingAs($admin)
        ->get(route('admin.pengajuan.export', ['type' => 'koreksi-absensi']));

    $response->assertRedirect();
    $response->assertSessionHas('warning');
});
