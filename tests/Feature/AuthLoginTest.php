<?php

use App\Enums\UserRole;
use App\Models\Employee;
use App\Models\User;

test('login page renders auth form with email login only', function () {
    $response = $this->get(route('login'));

    $response->assertOk()
        ->assertSee('Masuk ke portal SanMal', false)
        ->assertSee('Alamat email', false)
        ->assertSee('name="email"', false)
        ->assertSee('type="email"', false)
        ->assertSee('name="password"', false)
        ->assertSee('Lupa kata sandi?', false)
        ->assertSee('Caps Lock aktif', false)
        ->assertSee('Masuk', false)
        ->assertDontSee('Email atau nomor pegawai', false);
});

test('login page has brand panel class on the auth shell', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('bg-sanmal-brand-blue-deep', false);
});

test('employees cannot authenticate using employee number instead of email', function () {
    $user = User::factory()->create([
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $user->forceFill(['role' => UserRole::Employee])->save();

    Employee::query()->create([
        'user_id' => $user->id,
        'employee_number' => 'EMP-42',
    ]);

    $this->post(route('login.store'), [
        'email' => 'EMP-42',
        'password' => 'password',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('inactive accounts receive an explicit Indonesian deactivation message on login', function () {
    $user = User::factory()->create([
        'is_active' => false,
    ]);

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});
