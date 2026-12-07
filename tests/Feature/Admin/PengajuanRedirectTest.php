<?php

use App\Enums\UserRole;
use App\Models\User;

it('returns 404 for removed admin.koreksi-absensi.index path', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

    $this->actingAs($admin)
        ->get('/admin/koreksi-absensi')
        ->assertNotFound();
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
