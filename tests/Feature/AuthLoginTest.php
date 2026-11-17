<?php

test('login page renders auth form on navy backdrop', function () {
    $response = $this->get(route('login'));

    $response->assertOk()
        ->assertSee('Masuk ke akun Anda', false)
        ->assertSee('Masukkan alamat email dan kata sandi Anda untuk melanjutkan', false)
        ->assertSee('name="email"', false)
        ->assertSee('name="password"', false)
        ->assertSee('Ajukan reset password', false)
        ->assertSee('Masuk', false);
});

test('login page has brand panel class on the auth shell', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('bg-sanmal-brand-blue-deep', false);
});
