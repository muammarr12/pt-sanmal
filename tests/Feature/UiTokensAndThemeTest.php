<?php

test('css contains layered shadows, mobile dock tokens, and modern deep slate dark palette', function () {
    $css = file_get_contents(resource_path('css/app.css'));
    expect($css)->toContain('--shadow-sanmal-card')
        ->toContain('--shadow-sanmal-hover')
        ->toContain('--shadow-sanmal-dock')
        ->toContain('--color-sanmal-surface-page-dark: #080d1a')
        ->toContain('--color-sanmal-surface-card-dark: #0f172a');
});
