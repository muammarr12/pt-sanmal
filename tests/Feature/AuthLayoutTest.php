<?php

test('login page renders metrology brand panel on desktop', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('bg-sanmal-brand-blue-deep', false)
        ->assertSee('sanmal-metrology-dial.svg', false)
        ->assertSee('Portal Operasional SanMal');
});

test('login page supports the shared dark appearance control', function () {
    $response = $this->get(route('login'));

    $response->assertOk()
        ->assertSee('dark:bg-sanmal-', false)
        ->assertSee('auth-theme-toggle', false)
        ->assertSee('Ganti ke tema gelap', false)
        ->assertSee('Ganti ke tema terang', false)
        ->assertSee('data-theme-toggle', false)
        ->assertSee('focus-visible:outline-[var(--sanmal-focus)]', false);

    $themeButton = preg_match_all(
        '/<button\b(?=[^>]*data-test="auth-theme-toggle")(?=[^>]*min-h-11 min-w-11)[^>]*>/s',
        $response->getContent(),
    );

    expect($themeButton)->toBe(1);
});
