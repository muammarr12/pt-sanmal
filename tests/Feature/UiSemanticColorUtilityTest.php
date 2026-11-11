<?php

it('uses semantic color utilities for audited shared and workflow views', function () {
    $paths = [
        'resources/views/components/auth-session-status.blade.php',
        'resources/views/components/dashboard/stat-card.blade.php',
        'resources/views/components/ui/metadata-item.blade.php',
        'resources/views/components/ui/photo-preview.blade.php',
        'resources/views/pages/auth/forgot-password.blade.php',
        'resources/views/layouts/app/sidebar.blade.php',
        'resources/views/layouts/app.blade.php',
        'resources/views/pages/admin/attendance-corrections/index.blade.php',
        'resources/views/pages/admin/leave-requests/index.blade.php',
        'resources/views/pages/admin/overtime-requests/index.blade.php',
        'resources/views/pages/admin/overtime-requests/show.blade.php',
        'resources/views/pages/employee/attendance-history/index.blade.php',
        'resources/views/pages/employee/leave-requests/index.blade.php',
        'resources/views/pages/employee/overtime-requests/index.blade.php',
        'resources/views/pages/employee/⚡attendance.blade.php',
        'resources/views/pages/settings/⚡security.blade.php',
    ];

    foreach ($paths as $path) {
        $source = file_get_contents(base_path($path));

        expect($source)
            ->not->toMatch('/\\b(?:text|bg|border|ring|outline)-(?:red|blue|green|yellow|orange|amber|lime|emerald|teal|cyan|sky|indigo|violet|purple|pink|rose|zinc|gray|slate|stone|neutral)-(?:50|100|200|300|400|500|600|700|800|900|950)\\b/');
    }

    $activeFilterPaths = [
        'resources/views/pages/admin/attendance-corrections/index.blade.php',
        'resources/views/pages/admin/leave-requests/index.blade.php',
        'resources/views/pages/admin/overtime-requests/index.blade.php',
        'resources/views/pages/employee/leave-requests/index.blade.php',
    ];

    foreach ($activeFilterPaths as $path) {
        $source = file_get_contents(base_path($path));

        expect($source)
            ->not->toContain('text-white')
            ->not->toContain('bg-white ');
    }

    $camera = file_get_contents(base_path('resources/views/components/attendance/camera.blade.php'));

    expect($camera)
        ->not->toContain('bg-red-950/90')
        ->not->toContain('text-red-300')
        ->not->toContain('bg-zinc-100')
        ->not->toContain('text-zinc-700')
        ->not->toContain('text-zinc-600')
        ->not->toContain('text-red-600')
        ->not->toContain('text-green-600')
        ->not->toContain('text-red-500');
});

it('exposes theme-aware semantic feedback surfaces as Tailwind utilities', function () {
    $stylesheet = file_get_contents(resource_path('css/app.css'));
    $theme = str($stylesheet)->between('@theme inline {', '}')->toString();

    expect($theme)
        ->toContain('--color-sanmal-success-surface: var(--sanmal-success-surface);')
        ->toContain('--color-sanmal-warning-surface: var(--sanmal-warning-surface);')
        ->toContain('--color-sanmal-danger-surface: var(--sanmal-danger-surface);')
        ->toContain('--color-sanmal-info-surface: var(--sanmal-info-surface);')
        ->toContain('--color-sanmal-neutral-surface: var(--sanmal-neutral-surface);')
        ->toContain('--color-sanmal-focus: var(--sanmal-focus);')
        ->toContain('--color-sanmal-link: var(--sanmal-link);')
        ->toContain('--color-sanmal-link-hover: var(--sanmal-link-hover);')
        ->toContain('--color-sanmal-brand-blue-foreground: var(--sanmal-brand-blue-foreground);');

    expect($stylesheet)
        ->toContain('--sanmal-brand-blue-foreground: #ffffff;');
});
