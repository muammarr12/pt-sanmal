<?php

use App\Enums\UserRole;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\OvertimeRequest;
use App\Models\PasswordResetRequest;
use App\Models\User;

it('routes admin.pengajuan.show to AdminLeaveRequestController', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

    $user = User::factory()->create();
    $employee = Employee::create(['user_id' => $user->id]);
    $leaveType = LeaveType::create(['code' => 'cuti', 'name' => 'Cuti', 'is_active' => true]);
    $request = $employee->leaveRequests()->create([
        'leave_type_id' => $leaveType->id,
        'start_date' => '2026-11-01',
        'end_date' => '2026-11-05',
        'reason' => 'Test',
        'status' => 'pending',
    ]);

    $response = $this->actingAs($admin)
        ->get(route('admin.pengajuan.show', ['type' => 'permohonan', 'model' => $request]));

    $response->assertStatus(200);
});

it('routes admin.pengajuan.show to AdminOvertimeRequestController', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

    $user = User::factory()->create();
    $employee = Employee::create(['user_id' => $user->id]);
    $request = OvertimeRequest::create([
        'employee_id' => $employee->id,
        'approval_status' => 'pending',
        'start_date' => '2026-11-01',
        'end_date' => '2026-11-01',
        'state' => 'scheduled',
        'start_record_id' => null,
        'scheduled_start_at' => '2026-11-01 08:00:00',
    ]);

    $response = $this->actingAs($admin)
        ->get(route('admin.pengajuan.show', ['type' => 'lembur', 'model' => $request]));

    $response->assertStatus(200);
});
