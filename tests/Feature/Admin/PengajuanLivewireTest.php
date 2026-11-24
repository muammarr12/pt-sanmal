<?php

use App\Enums\UserRole;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\User;

it('mounts with default tab permohonan and loads items', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin->value, 'is_active' => true])->save();
    $employee = Employee::create(['user_id' => $admin->id]);
    $leaveType = LeaveType::query()->create(['code' => 'CTH', 'name' => 'Cuti Tahunan', 'is_active' => true]);
    LeaveRequest::query()->create([
        'employee_id' => $employee->id,
        'leave_type_id' => $leaveType->id,
        'start_date' => now()->toDateString(),
        'end_date' => now()->toDateString(),
        'reason' => 'Keperluan pengujian',
        'status' => 'pending',
    ]);

    $response = $this->actingAs($admin)->get(route('admin.pengajuan'));

    $response->assertOk();
    $response->assertSee('Permohonan Cuti/Izin/Sakit');
});

it('renders all four tabs', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin->value, 'is_active' => true])->save();
    Employee::create(['user_id' => $admin->id]);

    $response = $this->actingAs($admin)->get(route('admin.pengajuan'));

    $response->assertOk();
    $response->assertSee('Permohonan Cuti/Izin/Sakit');
    $response->assertSee('Lembur');
    $response->assertSee('Koreksi Absensi');
    $response->assertSee('Permintaan Reset Password');
});

it('filters items by status via URL query string', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin->value, 'is_active' => true])->save();
    $employee = Employee::create(['user_id' => $admin->id]);
    $leaveType = LeaveType::query()->create(['code' => 'CTH', 'name' => 'Cuti Tahunan', 'is_active' => true]);
    LeaveRequest::query()->create([
        'employee_id' => $employee->id,
        'leave_type_id' => $leaveType->id,
        'start_date' => now()->toDateString(),
        'end_date' => now()->toDateString(),
        'reason' => 'Keperluan pengujian pending',
        'status' => 'pending',
    ]);
    $leaveType2 = LeaveType::query()->create(['code' => 'SAK', 'name' => 'Sakit', 'is_active' => true]);
    LeaveRequest::query()->create([
        'employee_id' => $employee->id,
        'leave_type_id' => $leaveType2->id,
        'start_date' => now()->toDateString(),
        'end_date' => now()->toDateString(),
        'reason' => 'Keperluan pengujian approved',
        'status' => 'approved',
    ]);

    $response = $this->actingAs($admin)->get(route('admin.pengajuan', [
        'tab' => 'permohonan',
        'status' => 'pending',
    ]));

    $response->assertOk();
    $response->assertSee('Menunggu');
    // Only 1 item should appear (the pending one)
    $response->assertSee('1–1 dari 1');
    $response->assertSee($employee->user->name);
    $response->assertSee('Cuti Tahunan');
});

it('renders export button with ExportRangeOptions in page header', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin->value, 'is_active' => true])->save();
    Employee::create(['user_id' => $admin->id]);

    $response = $this->actingAs($admin)->get(route('admin.pengajuan'));

    $response->assertOk();
    $response->assertSee('Daftar Pengajuan');
    $response->assertSee('Ekspor');
    $response->assertSee('Hari ini');
    $response->assertSee('Minggu ini');
    $response->assertSee('Bulan ini');
});

it('shows sort direction arrow on Diajukan column by default', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin->value, 'is_active' => true])->save();
    Employee::create(['user_id' => $admin->id]);

    $response = $this->actingAs($admin)->get(route('admin.pengajuan'));

    $response->assertOk();
    $response->assertSee('▼'); // Default sort is desc
});
