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
