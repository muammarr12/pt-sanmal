<?php

test('login page renders navy brand backdrop on desktop', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('bg-sanmal-brand-blue', false);
});

test('login page supports the shared dark appearance control', function () {
    $response = $this->get(route('login'));

    $response->assertOk()
        ->assertSee('dark:bg-sanmal-', false)
        ->assertSee('auth-theme-toggle', false)
        ->assertSee('Ganti ke tema gelap', false)
        ->assertSee('Ganti ke tema terang', false)
        ->assertSee('$flux.appearance = $flux.dark ?', false)
        ->assertSee('focus-visible:outline-[var(--sanmal-focus)]', false);

    $themeButton = preg_match_all(
        '/<button\\b(?=[^>]*data-test="auth-theme-toggle")(?=[^>]*min-h-11 min-w-11)[^>]*>/s',
        $response->getContent(),
    );

    expect($themeButton)->toBe(1);
});
