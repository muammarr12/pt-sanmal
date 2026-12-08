<?php

use App\Enums\UserRole;
use App\Models\Employee;
use App\Models\PasswordResetRequest;
use App\Models\User;

test('forgot password page renders on brand panel with email input', function () {
    $response = $this->get(route('password-reset.request.create'));

    $response->assertOk()
        ->assertSee('Ajukan reset kata sandi', false)
        ->assertSee('name="email"', false)
        ->assertSee('Kirim permintaan', false)
        ->assertSee('bg-sanmal-brand-blue-deep', false);
});

test('reset approved password page renders on brand panel', function () {
    $user = User::factory()->create();
    $user->forceFill(['role' => UserRole::Employee, 'is_active' => true, 'must_change_password' => false])->save();
    Employee::create(['user_id' => $user->id]);

    $token = 'test-reset-token-'.uniqid();
    PasswordResetRequest::query()->create([
        'user_id' => $user->id,
        'token_hash' => hash('sha256', $token),
        'status' => 'approved',
        'expires_at' => now()->addHours(1),
    ]);

    $response = $this->get(route('password-reset.store', ['token' => $token]));

    $response->assertOk()
        ->assertSee('name="password"', false)
        ->assertSee('name="password_confirmation"', false)
        ->assertSee('Simpan kata sandi', false)
        ->assertSee('bg-sanmal-brand-blue-deep', false);
});
