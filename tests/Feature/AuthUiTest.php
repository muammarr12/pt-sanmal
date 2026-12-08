<?php

use App\Enums\UserRole;
use App\Models\PasswordResetRequest;
use App\Models\User;
use Illuminate\Support\Str;

test('login page is fully localized to indonesian and uses modern card shell', function () {
    $response = $this->get(route('login'));
    $response->assertOk();
    $response->assertSee('Masuk ke portal SanMal');
    $response->assertSee('Ingat saya');
    $response->assertSee('Masuk');
    $response->assertDontSee('Log in to your account');
    $response->assertDontSee('Enter your email and password below to log in');
});

test('forgot password request page is fully localized to indonesian and uses auth card', function () {
    $this->get(route('password-reset.request.create'))
        ->assertOk()
        ->assertSee('Ajukan reset kata sandi')
        ->assertSee('Kirim permintaan reset')
        ->assertSee('bg-sanmal-surface-card', false)
        ->assertDontSee('Forgot your password');
});

test('approved reset password page is fully localized to indonesian with live checklist', function () {
    $user = User::factory()->create(['email' => 'teknisi@sanmal.co.id']);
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
        ->assertSee('Buat kata sandi baru')
        ->assertSee('Simpan kata sandi')
        ->assertSee('Minimal 8 karakter')
        ->assertSee('te*****@sanmal.co.id')
        ->assertDontSee('Reset your password');
});

test('auth layout uses asymmetric metrology split shell with framed brand logo', function () {
    $layout = file_get_contents(resource_path('views/layouts/auth/simple.blade.php'));

    expect($layout)
        ->toContain('min-h-dvh')
        ->toContain('lg:grid-cols-[minmax(22rem,0.92fr)_minmax(0,1.08fr)]')
        ->toContain('bg-sanmal-brand-blue-deep')
        ->toContain('sanmal-metrology-dial.svg')
        ->toContain('authClock()')
        ->toContain('h-9 w-auto object-contain');
});
