<?php

it('uses_plus_jakarta_sans_for_ui_and_tabular_plex_sans_for_numeric_data', function () {
    $stylesheet = file_get_contents(resource_path('css/app.css'));
    $viteConfig = file_get_contents(base_path('vite.config.js'));

    expect($stylesheet)
        ->toContain("--font-sans: 'Plus Jakarta Sans'")
        ->toContain("--sanmal-font-body: 'Plus Jakarta Sans'")
        ->toContain("--sanmal-font-numeric: 'IBM Plex Sans'")
        ->toContain('.sanmal-numeric {')
        ->toContain('font-family: var(--sanmal-font-numeric);')
        ->toContain('font-variant-numeric: tabular-nums;');

    expect($viteConfig)
        ->toContain("bunny('Plus Jakarta Sans'")
        ->toContain("bunny('IBM Plex Sans'")
        ->toContain('weights: [400, 500, 600]')
        ->toContain('weights: [400, 500, 600, 700]');
});
