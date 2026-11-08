<?php

test('login page renders auth form on navy backdrop', function () {
    $response = $this->get(route('login'));

    $response->assertOk()
        ->assertSee('Log in to your account', false)
        ->assertSee('Enter your email and password below to log in', false)
        ->assertSee('name="email"', false)
        ->assertSee('name="password"', false)
        ->assertSee('Ajukan reset password', false)
        ->assertSee('Log in', false);
});

test('login page has navy backdrop class on body', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('sm:bg-sanmal-brand-blue', false);
});
