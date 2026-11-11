<?php

it('uses semantic theme tokens for shared button colors', function () {
    $stylesheet = file_get_contents(resource_path('css/app.css'));
    $buttonStyles = str($stylesheet)
        ->between('@layer components {', '/* Compatibility shim:')
        ->toString();

    expect($stylesheet)
        ->toContain('--sanmal-button-primary-foreground:')
        ->toContain('--sanmal-button-danger-foreground:')
        ->toContain('--sanmal-button-danger-background:')
        ->toContain('--sanmal-button-danger-hover:')
        ->toContain('--sanmal-button-danger-active:');

    expect($buttonStyles)
        ->toContain('color: var(--sanmal-button-primary-foreground) !important;')
        ->toContain('color: var(--sanmal-button-danger-foreground) !important;')
        ->toContain('background-color: var(--sanmal-button-danger-background) !important;')
        ->toContain('background-color: var(--sanmal-button-danger-hover) !important;')
        ->toContain('background-color: var(--sanmal-button-danger-active) !important;')
        ->not->toMatch('/#[0-9a-fA-F]{3,8}\\b/');
});
