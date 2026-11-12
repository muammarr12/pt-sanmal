<?php

use App\Enums\UserRole;
use App\Models\User;

test('admin dashboard renders operational overview and triage queue', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin])->save();

    $this->actingAs($admin);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
    $response->assertSee('data-test="admin-operational-hero"', false);
    $response->assertSee(__('Antrean tindakan'));
    $response->assertSee(__('Kehadiran hari ini'));
    $response->assertSee(__('Permohonan menunggu'));
});
