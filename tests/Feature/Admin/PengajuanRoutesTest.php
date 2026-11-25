<?php

use App\Enums\PasswordResetRequestStatus;
use App\Enums\UserRole;
use App\Models\Employee;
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

it('forbids admin from viewing reset-password request of another admin', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

    $otherAdmin = User::factory()->create();
    $otherAdmin->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

    $resetRequest = PasswordResetRequest::query()->create([
        'user_id' => $otherAdmin->id,
        'status' => 'pending',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.pengajuan.show', ['type' => 'reset-password', 'model' => $resetRequest]))
        ->assertForbidden();
});

it('routes admin.pengajuan.decide for reset-password without BadMethodCallException', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

    $employee = User::factory()->create();
    $employee->forceFill(['role' => UserRole::Employee, 'is_active' => true])->save();

    $resetRequest = PasswordResetRequest::query()->create([
        'user_id' => $employee->id,
        'status' => 'pending',
    ]);

    $this->actingAs($admin)
        ->post(route('admin.pengajuan.decide', ['type' => 'reset-password', 'model' => $resetRequest]), [
            'decision' => 'rejected',
            'review_note' => 'Tidak sesuai data pegawai.',
        ])
        ->assertRedirect();

    expect($resetRequest->fresh()->status)->toBe(PasswordResetRequestStatus::Rejected);
});

it('returns 404 when requesting attachment on pengajuan types without attachments', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

    $employee = User::factory()->create();
    $employee->forceFill(['role' => UserRole::Employee, 'is_active' => true])->save();

    $resetRequest = PasswordResetRequest::query()->create([
        'user_id' => $employee->id,
        'status' => 'pending',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.pengajuan.attachment', ['type' => 'reset-password', 'model' => $resetRequest]))
        ->assertNotFound();
});
