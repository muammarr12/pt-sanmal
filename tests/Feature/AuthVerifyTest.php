<?php

use App\Enums\UserRole;
use App\Models\User;

test('verify email page renders on navy backdrop', function () {
    $user = User::factory()->create();
    $user->forceFill(['role' => UserRole::Employee, 'is_active' => true, 'email_verified_at' => null])->save();

    $response = $this->actingAs($user)->get(route('verification.notice'));

    $response->assertOk()
        ->assertSee('Verify your email', false)
        ->assertSee('Please verify your email address by clicking the link we sent to your inbox.', false)
        ->assertSee('Resend verification email', false)
        ->assertSee('Log out', false)
        ->assertSee('sm:bg-sanmal-brand-blue', false);
});
