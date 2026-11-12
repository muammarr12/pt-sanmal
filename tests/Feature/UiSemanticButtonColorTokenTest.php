<?php

it('uses semantic theme tokens for shared button colors', function () {
    $stylesheet = file_get_contents(resource_path('css/app.css'));
    $buttonStyles = str($stylesheet)
        ->between('@layer components {', '/* Compatibility shim:')
        ->toString();

    expect($stylesheet)
        ->toContain('--sanmal-button-primary-foreground: #ffffff;')
        ->toContain('--sanmal-button-primary-foreground: #172033;')
        ->toContain('--sanmal-button-danger-foreground: #ffffff;')
        ->toContain('--sanmal-button-danger-background: #b91c1c;')
        ->toContain('--sanmal-button-danger-background: #dc2626;')
        ->toContain('--sanmal-button-danger-hover: #991b1b;')
        ->toContain('--sanmal-button-danger-hover: #b91c1c;')
        ->toContain('--sanmal-button-danger-active: #7f1d1d;')
        ->toContain('--sanmal-button-danger-active: #991b1b;');

    $employeeDialect = str($stylesheet)
        ->between('.dialect-employee {', '}')
        ->toString();

    expect($stylesheet)
        ->toContain('--sanmal-employee-surface-page-light: #F2F7FB;')
        ->toContain('--sanmal-employee-border-light: #E2EBF2;');

    expect($employeeDialect)
        ->toContain('--sanmal-surface-page: var(--sanmal-employee-surface-page-light);')
        ->toContain('--sanmal-border: var(--sanmal-employee-border-light);')
        ->not->toMatch('/--sanmal-(?:surface-page|border):\\s*#[0-9a-fA-F]{3,8}/');

    expect($buttonStyles)
        ->toContain('color: var(--sanmal-button-primary-foreground) !important;')
        ->toContain('color: var(--sanmal-button-danger-foreground) !important;')
        ->toContain('background-color: var(--sanmal-button-danger-background) !important;')
        ->toContain('background-color: var(--sanmal-button-danger-hover) !important;')
        ->toContain('background-color: var(--sanmal-button-danger-active) !important;')
        ->not->toMatch('/#[0-9a-fA-F]{3,8}/');
});
