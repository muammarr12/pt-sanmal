<?php

use App\Enums\UserRole;
use App\Models\PasswordResetRequest;
use App\Models\User;
use Illuminate\Support\Str;

test('login page is fully localized to indonesian and uses modern card shell', function () {
    $response = $this->get(route('login'));
    $response->assertOk();
    $response->assertSee('Masuk ke akun Anda');
    $response->assertSee('Ingat saya');
    $response->assertSee('Masuk');
    $response->assertDontSee('Log in to your account');
    $response->assertDontSee('Enter your email and password below to log in');
});

test('forgot password page is fully localized to indonesian', function () {
    $this->get(route('password-reset.request.create'))
        ->assertOk()
        ->assertSee('Ajukan reset password')
        ->assertSee('Kirim permintaan')
        ->assertDontSee('Forgot your password');
});

test('approved reset password page is fully localized to indonesian', function () {
    $user = User::factory()->create();
    $user->forceFill(['role' => UserRole::Employee, 'is_active' => true])->save();

    $token = Str::random(48);
    PasswordResetRequest::create([
        'user_id' => $user->id,
        'status' => 'approved',
        'token_hash' => hash('sha256', $token),
        'expires_at' => now()->addHours(2),
    ]);

    $this->get(route('password-reset.show', $token))
        ->assertOk()
        ->assertSee('Buat password baru')
        ->assertSee('Simpan password')
        ->assertDontSee('Reset your password');
});

test('auth layout is a non-scrolling split shell with brand panel', function () {
    $layout = file_get_contents(resource_path('views/layouts/auth/simple.blade.php'));

    expect($layout)
        ->toContain('h-dvh overflow-hidden')
        ->toContain('lg:grid-cols-[minmax(0,1.05fr)_minmax(0,1fr)]')
        ->toContain('bg-sanmal-brand-blue-deep')
        ->toContain('h-10 w-auto object-contain');
});
