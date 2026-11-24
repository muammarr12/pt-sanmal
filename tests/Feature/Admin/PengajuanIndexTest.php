<?php

use App\Enums\UserRole;
use App\Models\User;

it('shows all four tabs on admin pengajuan page', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

    $response = $this->actingAs($admin)->get(route('admin.pengajuan'));

    $response->assertStatus(200);
    $response->assertSee('Permohonan Cuti/Izin/Sakit');
    $response->assertSee('Lembur');
    $response->assertSee('Koreksi Absensi');
    $response->assertSee('Permintaan Reset Password');
});
