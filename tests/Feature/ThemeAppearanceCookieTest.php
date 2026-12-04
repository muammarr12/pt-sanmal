<?php

use App\Models\User;

test('html element renders the dark class when the appearance cookie is dark', function () {
    $response = $this->withUnencryptedCookie('sanmal-appearance', 'dark')
        ->get(route('login'));

    $response->assertOk()
        ->assertSee('<html lang="id"', false)
        ->assertSee('class="dark" style="color-scheme: dark"', false);
});

test('html element stays light-themed for unknown or light cookie values', function () {
    foreach (['light', 'diabolical-injection', ''] as $value) {
        $response = $this->withUnencryptedCookie('sanmal-appearance', $value)
            ->get(route('login'));

        $response->assertOk()
            ->assertSee('<html lang="id"', false)
            ->assertDontSee('class="dark" style="color-scheme: dark"', false);
    }
});

/* Catatan: assertion memakai substring, bukan tag utuh, karena kompilasi Blade
   bisa menyisakan whitespace di dalam tag pembuka <html ... > (valid HTML). */

test('authenticated shell also renders the dark class from the cookie', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->withUnencryptedCookie('sanmal-appearance', 'dark')
        ->get(route('dashboard'));

    $response->assertOk()
        ->assertSee('class="dark" style="color-scheme: dark"', false);
});

test('head partial mirrors the resolved appearance into the cookie', function () {
    $response = $this->get(route('login'));

    $response->assertOk()
        ->assertSee("document.cookie = 'sanmal-appearance='", false);
});
