<?php

use App\Enums\UserRole;
use App\Models\User;

it('redirects admin.koreksi-absensi.index to admin.pengajuan?tab=koreksi-absensi', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

    $response = $this->actingAs($admin)
        ->get(route('admin.koreksi-absensi.index', ['status' => 'pending']));

    $response->assertStatus(302);
    $response->assertRedirect(route('admin.pengajuan', ['tab' => 'koreksi-absensi', 'status' => 'pending']));
});

it('redirects admin.lembur.index to admin.pengajuan?tab=lembur', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

    $response = $this->actingAs($admin)
        ->get(route('admin.lembur.index'));

    $response->assertStatus(302);
    $response->assertRedirect(route('admin.pengajuan', ['tab' => 'lembur']));
});

it('redirects admin.permohonan.index to admin.pengajuan?tab=permohonan', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

    $response = $this->actingAs($admin)
        ->get(route('admin.permohonan.index'));

    $response->assertStatus(302);
    $response->assertRedirect(route('admin.pengajuan', ['tab' => 'permohonan']));
});

it('redirects admin.permintaan-reset-password.index to admin.pengajuan?tab=reset-password', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

    $response = $this->actingAs($admin)
        ->get(route('admin.permintaan-reset-password.index'));

    $response->assertStatus(302);
    $response->assertRedirect(route('admin.pengajuan', ['tab' => 'reset-password']));
});
