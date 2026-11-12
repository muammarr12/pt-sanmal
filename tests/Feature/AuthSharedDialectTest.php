<?php

use App\Enums\UserRole;
use App\Models\Employee;
use App\Models\EmployeeAccountActivation;
use App\Models\PasswordResetRequest;
use App\Models\User;

test('login page carries admin dialect marker and navy backdrop', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('sm:bg-sanmal-brand-blue', false)
        ->assertSee('sm:dialect-admin', false);
});

test('forgot password page carries admin dialect marker and navy backdrop', function () {
    $this->get(route('password-reset.request.create'))
        ->assertOk()
        ->assertSee('sm:bg-sanmal-brand-blue', false)
        ->assertSee('sm:dialect-admin', false);
});

test('reset approved password page carries admin dialect marker and navy backdrop', function () {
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

    $this->get(route('password-reset.show', ['token' => $token]))
        ->assertOk()
        ->assertSee('sm:bg-sanmal-brand-blue', false)
        ->assertSee('sm:dialect-admin', false);
});

test('activate account page carries admin dialect marker and navy backdrop', function () {
    $user = User::factory()->create();
    $user->forceFill(['role' => UserRole::Employee, 'is_active' => true, 'must_change_password' => true])->save();
    Employee::create(['user_id' => $user->id]);

    $token = 'test-activation-token-'.uniqid();
    EmployeeAccountActivation::query()->create([
        'user_id' => $user->id,
        'token_hash' => hash('sha256', $token),
        'expires_at' => now()->addHours(1),
    ]);

    $this->get(route('employee-activation.show', ['token' => $token]))
        ->assertOk()
        ->assertSee('sm:bg-sanmal-brand-blue', false)
        ->assertSee('sm:dialect-admin', false);
});

test('verify email page carries admin dialect marker and navy backdrop', function () {
    $user = User::factory()->create();
    $user->forceFill(['role' => UserRole::Employee, 'is_active' => true, 'email_verified_at' => null])->save();

    $this->actingAs($user)->get(route('verification.notice'))
        ->assertOk()
        ->assertSee('sm:bg-sanmal-brand-blue', false)
        ->assertSee('sm:dialect-admin', false);
});
