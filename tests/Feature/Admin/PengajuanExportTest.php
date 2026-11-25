<?php

use App\Enums\UserRole;
use App\Models\User;

it('exports koreksi-absensi via centralized export route', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

    $response = $this->actingAs($admin)
        ->get(route('admin.pengajuan.export', ['type' => 'koreksi-absensi']));

    $response->assertStatus(200);
    $response->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
});

it('exports permohonan without leave_type_id filter', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

    $response = $this->actingAs($admin)
        ->get(route('admin.pengajuan.export', [
            'type' => 'permohonan',
        ]));

    $response->assertStatus(200);
    $response->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
});

it('exports lembur with session_date range filter without SQL error', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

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
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

    $response = $this->actingAs($admin)
        ->get(route('admin.pengajuan.export', [
            'type' => 'reset-password',
            'status' => 'pending',
            'from' => '2026-11-01',
            'to' => '2026-11-30',
        ]));

    $response->assertStatus(200);
    $response->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
});

it('exports permohonan via centralized export route with leave_type_id filter', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

    $response = $this->actingAs($admin)
        ->get(route('admin.pengajuan.export', [
            'type' => 'permohonan',
            'leave_type_id' => 1,
        ]));

    $response->assertStatus(200);
    $response->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
});
