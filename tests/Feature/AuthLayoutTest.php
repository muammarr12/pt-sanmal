<?php

test('login page renders navy brand backdrop on desktop', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('bg-sanmal-brand-blue', false);
});

test('login page supports the shared dark appearance control', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('dark:bg-sanmal-', false)
        ->assertSee('auth-theme-toggle', false)
        ->assertSee('Ganti ke tema gelap', false)
        ->assertSee('Ganti ke tema terang', false)
        ->assertSee('$flux.appearance = $flux.dark ?', false);
});
