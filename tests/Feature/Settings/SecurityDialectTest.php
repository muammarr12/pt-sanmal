<?php

use App\Enums\UserRole;
use App\Models\User;

test('security page renders with dialect-admin for admin users', function () {
    $user = User::factory()->create();
    $user->forceFill(['role' => UserRole::Admin, 'is_active' => true, 'must_change_password' => false])->save();

    $response = $this->actingAs($user->fresh())
        ->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('security.edit'));

    $response->assertOk()
        ->assertSee('dialect-admin', false)
        ->assertSee('gap-4', false);
});

test('security page renders with dialect-employee for employee users', function () {
    $user = User::factory()->create();
    $user->forceFill(['role' => UserRole::Employee, 'is_active' => true, 'must_change_password' => false])->save();

    $response = $this->actingAs($user->fresh())
        ->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('security.edit'));

    $response->assertOk()
        ->assertSee('dialect-employee', false)
        ->assertSee('gap-4', false);
});
