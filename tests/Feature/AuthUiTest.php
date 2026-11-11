<?php

test('login page is fully localized to indonesian and uses modern card shell', function () {
    $response = $this->get(route('login'));
    $response->assertOk();
    $response->assertSee('Masuk ke akun Anda');
    $response->assertSee('Ingat saya');
    $response->assertSee('Masuk');
    $response->assertDontSee('Log in to your account');
    $response->assertDontSee('Enter your email and password below to log in');
});
