<?php

use App\Enums\UserRole;
use App\Models\Employee;
use App\Models\EmployeeAccountActivation;
use App\Models\User;

test('activate account page renders personal identity badge and password checklist', function () {
    $user = User::factory()->create(['name' => 'Budi Kalibrasi', 'email' => 'budi@sanmal.test']);
    $user->forceFill(['role' => UserRole::Employee, 'is_active' => true, 'must_change_password' => true])->save();
    Employee::create(['user_id' => $user->id, 'employee_number' => 'EMP-09']);

    $token = 'test-activation-token-'.uniqid();
    EmployeeAccountActivation::query()->create([
        'user_id' => $user->id,
        'token_hash' => hash('sha256', $token),
        'expires_at' => now()->addHours(1),
    ]);

    $response = $this->get(route('employee-activation.show', ['token' => $token]));

    $response->assertOk()
        ->assertSee('Aktivasi akun pegawai', false)
        ->assertSee('Budi Kalibrasi')
        ->assertSee('budi@sanmal.test')
        ->assertSee('EMP-09')
        ->assertSee('Minimal 8 karakter')
        ->assertSee('name="password"', false)
        ->assertSee('name="password_confirmation"', false)
        ->assertSee('Aktifkan akun', false)
        ->assertSee('bg-sanmal-brand-blue-deep', false);
});

test('first password change page follows the shared auth shell', function () {
    $user = User::factory()->create();
    $user->forceFill(['role' => UserRole::Employee, 'is_active' => true, 'must_change_password' => true])->save();
    Employee::create(['user_id' => $user->id]);

    $response = $this->actingAs($user)->get(route('account.password.first-change'));

    $response->assertOk()
        ->assertSee('Ganti kata sandi sementara', false)
        ->assertSee('Minimal 8 karakter', false)
        ->assertSee('name="password"', false)
        ->assertSee('name="password_confirmation"', false)
        ->assertSee('Simpan kata sandi', false)
        ->assertSee('dialect-admin', false)
        ->assertSee('bg-sanmal-brand-blue-deep', false);
});
