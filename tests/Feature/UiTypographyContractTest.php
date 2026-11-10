<?php

it('uses_plus_jakarta_sans_for_ui_and_tabular_plex_mono_for_numeric_data', function () {
    $stylesheet = file_get_contents(resource_path('css/app.css'));

    expect($stylesheet)
        ->toContain("--font-sans: 'Plus Jakarta Sans'")
        ->toContain("--sanmal-font-body: 'Plus Jakarta Sans'")
        ->toContain("--sanmal-font-numeric: 'IBM Plex Mono'")
        ->toContain('.sanmal-numeric {')
        ->toContain('font-family: var(--sanmal-font-numeric);')
        ->toContain('font-variant-numeric: tabular-nums;');
});
