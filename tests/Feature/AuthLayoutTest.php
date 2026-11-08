<?php

test('login page renders navy brand backdrop on desktop', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('bg-sanmal-brand-blue', false);
});

test('login page is light-only (no dark mode UI)', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertDontSee('dark:bg-sanmal-', false)
        ->assertDontSee('dark:border-sanmal-', false)
        ->assertDontSee('dark:text-sanmal-', false)
        ->assertDontSee('Ganti ke tema gelap', false)
        ->assertDontSee('Ganti ke tema terang', false)
        ->assertDontSee('mobile-theme-toggle', false)
        ->assertDontSee('sidebar-theme-toggle', false)
        ->assertDontSee('auth-theme-toggle', false);
});
