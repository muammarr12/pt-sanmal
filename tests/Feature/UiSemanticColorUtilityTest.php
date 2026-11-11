<?php

it('uses semantic color utilities for audited shared and workflow views', function () {
    $paths = [
        'resources/views/components/auth-session-status.blade.php',
        'resources/views/components/dashboard/stat-card.blade.php',
        'resources/views/components/ui/metadata-item.blade.php',
        'resources/views/components/ui/photo-preview.blade.php',
        'resources/views/components/attendance/camera.blade.php',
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
            ->not->toMatch('/\\b(?:text|bg|border|ring|outline)-(?:red|green|amber|yellow|blue|sky|purple|zinc)-(?:50|100|200|300|400|500|600|700|800|900|950)\\b/', $path);
    }
});

it('exposes theme-aware semantic feedback surfaces as Tailwind utilities', function () {
    $stylesheet = file_get_contents(resource_path('css/app.css'));
    $theme = str($stylesheet)->between('@theme inline {', '}')->toString();

    expect($theme)
        ->toContain('--color-sanmal-success-surface: var(--sanmal-success-surface);')
        ->toContain('--color-sanmal-warning-surface: var(--sanmal-warning-surface);')
        ->toContain('--color-sanmal-danger-surface: var(--sanmal-danger-surface);')
        ->toContain('--color-sanmal-info-surface: var(--sanmal-info-surface);')
        ->toContain('--color-sanmal-neutral-surface: var(--sanmal-neutral-surface);');
});
