<?php

use App\Enums\UserRole;
use App\Models\User;

test('verify email page renders on brand panel', function () {
    $user = User::factory()->create();
    $user->forceFill(['role' => UserRole::Employee, 'is_active' => true, 'email_verified_at' => null])->save();

    $response = $this->actingAs($user)->get(route('verification.notice'));

    $response->assertOk()
        ->assertSee('Verifikasi alamat email', false)
        ->assertSee('Kirim tautan verifikasi, lalu buka tautan yang kami kirim ke email Anda.', false)
        ->assertSee('Kirim ulang tautan verifikasi', false)
        ->assertSee('Keluar', false)
        ->assertSee('bg-sanmal-brand-blue-deep', false);
});
