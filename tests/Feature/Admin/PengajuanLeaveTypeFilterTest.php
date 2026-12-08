<?php

use App\Enums\LeaveRequestStatus;
use App\Enums\UserRole;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\User;

it('filters permohonan tab by leave type when leave_type_id is provided', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

    $cutiType = LeaveType::create([
        'code' => 'cuti',
        'name' => 'Cuti Tahunan',
        'is_active' => true,
    ]);
    $izinType = LeaveType::create([
        'code' => 'izin',
        'name' => 'Izin',
        'is_active' => true,
    ]);

    $employeeUser = User::factory()->create();
    $employee = Employee::create(['user_id' => $employeeUser->id]);

    $employee->leaveRequests()->create([
        'leave_type_id' => $cutiType->id,
        'start_date' => '2026-11-01',
        'end_date' => '2026-11-05',
        'reason' => 'Cuti tahunan',
        'status' => LeaveRequestStatus::Pending,
    ]);

    $employee->leaveRequests()->create([
        'leave_type_id' => $izinType->id,
        'start_date' => '2026-11-10',
        'end_date' => '2026-11-10',
        'reason' => 'Izin keluarga',
        'status' => LeaveRequestStatus::Pending,
    ]);

    expect(LeaveRequest::count())->toBe(2);

    // Without filter: both requests appear
    $responseAll = $this->actingAs($admin)
        ->get(route('admin.pengajuan', ['tab' => 'permohonan']));
    $responseAll->assertStatus(200);
    $responseAll->assertSee('Cuti Tahunan');
    $responseAll->assertSee('Izin');

    // With leave_type_id filter: only cuti request appears
    $responseFiltered = $this->actingAs($admin)
        ->get(route('admin.pengajuan', [
            'tab' => 'permohonan',
            'leave_type_id' => $cutiType->id,
        ]));
    $responseFiltered->assertStatus(200);
    $responseFiltered->assertSee('Cuti Tahunan');
    $responseFiltered->assertDontSee('Izin ·');
});
