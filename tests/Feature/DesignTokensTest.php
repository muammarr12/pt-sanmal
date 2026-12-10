<?php

use App\Enums\UserRole;
use App\Models\Employee;
use App\Models\User;

test('admin dashboard uses admin dialect root class', function () {
    $user = User::factory()->create();
    $user->forceFill(['role' => UserRole::Admin])->save();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('dialect-admin', false);
});

test('employee dashboard uses employee dialect root class', function () {
    $user = User::factory()->create();
    $user->forceFill(['role' => UserRole::Employee])->save();
    Employee::create(['user_id' => $user->id]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('dialect-employee', false);
});

test('sidebar active state uses a theme-aware soft active surface without a left accent', function () {
    $css = file_get_contents(resource_path('css/app.css'));

    expect($css)->toContain('--color-accent: #0e3b6b;');
    expect($css)->not->toContain('--color-accent: #e7a007;');
    expect($css)->toContain('--sanmal-sidebar-active-bg:');
    expect($css)->toContain('--sanmal-sidebar-active-fg:');
    expect($css)->toContain('background-color: var(--sanmal-sidebar-active-bg) !important;');
    expect($css)->toContain('color: var(--sanmal-sidebar-active-fg) !important;');
    expect($css)->toContain('--sanmal-sidebar-item-radius: .5rem;');
    expect($css)->toContain('border-radius: var(--sanmal-sidebar-item-radius) !important;');
    expect($css)->toContain('border-left: 0 !important;');
    expect($css)->not->toContain('border-left: 3px solid var(--color-sanmal-brand-yellow) !important;');
    expect($css)->toContain('.sanmal-sidebar-item:not(.sanmal-sidebar-active)[data-flux-sidebar-item]:hover');
    expect($css)->toContain('body .sanmal-sidebar-item.sanmal-sidebar-active:hover');
    expect($css)->toContain('font-weight: 600;');
});

test('text links use dedicated theme-aware semantic tokens and visible focus', function () {
    $css = file_get_contents(resource_path('css/app.css'));

    expect($css)->toContain('--sanmal-link: #0e3b6b;');
    expect($css)->toContain('--sanmal-link-hover: #092b4d;');
    expect($css)->toContain('--sanmal-link: #b4c8dc;');
    expect($css)->toContain('--sanmal-link-hover: #d5e6f7;');
    expect($css)->toContain('.sanmal-link');
    expect($css)->toContain('color: var(--sanmal-link);');
    expect($css)->toContain('.sanmal-link:hover');
    expect($css)->toContain('color: var(--sanmal-link-hover);');
    expect($css)->toContain('.sanmal-link:focus-visible');
    expect($css)->toContain('outline: 2px solid var(--sanmal-focus);');
});

test('decorative dashboard section icons use theme-aware neutral tokens', function () {
    $css = file_get_contents(resource_path('css/app.css'));
    $dashboard = file_get_contents(resource_path('views/components/admin/dashboard/overview.blade.php'))
        ."\n".file_get_contents(resource_path('views/components/employee/dashboard/overview.blade.php'));

    expect($css)->toContain('--sanmal-icon-neutral: #526579;');
    expect($css)->toContain('--sanmal-icon-surface: #eaf0f6;');
    expect($css)->toContain('--sanmal-icon-neutral: #b3c1d1;');
    expect($css)->toContain('--sanmal-icon-surface: #1a293b;');
    expect($dashboard)->toContain('text-sanmal-icon-neutral');
    expect($dashboard)->toContain('bg-sanmal-icon-surface');
});

test('date and time controls use readable SanMal text tokens', function () {
    $css = file_get_contents(resource_path('css/app.css'));

    expect($css)->toContain('color: var(--sanmal-text-primary);');
    expect($css)->toContain('input[type="date"]');
    expect($css)->toContain('input[type="datetime-local"]');
    expect($css)->toContain('color-scheme: light;');
    expect($css)->toContain('color: var(--sanmal-text-secondary) !important;');
    expect($css)->toContain('.dialect-employee .text-zinc-500');
    expect($css)->toContain('.dialect-admin .bg-zinc-50');
    expect($css)->toContain('.dialect-employee .border-zinc-200:not([data-flux-control])');
    expect($css)->toContain('.dialect-admin .border-zinc-200:not([data-flux-control])');
});

test('employee attendance history uses shared text and surface tokens', function () {
    $view = file_get_contents(resource_path('views/pages/employee/riwayat-absensi/index.blade.php'));

    expect($view)->toContain('text-sanmal-text-primary');
    expect($view)->toContain('text-sanmal-text-secondary');
    expect($view)->toContain('text-sanmal-text-muted');
    expect($view)->toContain('bg-sanmal-surface-card');
    expect($view)->toContain('bg-sanmal-surface-secondary');
    expect($view)->not->toContain('text-zinc-');
    expect($view)->not->toContain('bg-zinc-');
    expect($view)->not->toContain('bg-white');
});

test('calendar dates outside the displayed month do not reduce text opacity', function () {
    $view = file_get_contents(resource_path('views/components/attendance/calendar.blade.php'));

    expect($view)->toContain('is-outside-month');
    expect($view)->not->toContain('text-[var(--sanmal-text-muted)] opacity-60');
});

test('form controls use semantic hover placeholder and invalid-state tokens', function () {
    $css = file_get_contents(resource_path('css/app.css'));

    expect($css)->toContain(':is(input, textarea, select)[data-flux-control]:hover:not(:disabled):not([readonly])');
    expect($css)->toContain(':is(input, textarea)[data-flux-control]::placeholder');
    expect($css)->toContain('select[data-flux-select-native]:has(option.placeholder:checked)');
    expect($css)->toContain('[data-flux-checkbox][data-invalid]');
    expect($css)->toContain('var(--sanmal-text-muted)');
    expect($css)->toContain('var(--sanmal-surface-secondary)');
    expect($css)->toContain('prefers-reduced-motion: reduce');
});

test('Flux menus use semantic surfaces and a visible keyboard focus token', function () {
    $css = file_get_contents(resource_path('css/app.css'));

    expect($css)->toContain('[data-flux-menu]');
    expect($css)->toContain('[data-flux-menu-item]:focus-visible');
    expect($css)->toContain('var(--sanmal-surface-card)');
    expect($css)->toContain('var(--sanmal-border)');
    expect($css)->toContain('var(--sanmal-focus)');
});

test('shared shell actions meet touch targets and use semantic focus and toast surfaces', function () {
    $css = file_get_contents(resource_path('css/app.css'));

    expect($css)->toContain('@media (pointer: coarse)');
    expect($css)->toContain('[data-flux-pagination] :is(a, button, [aria-disabled="true"])');
    expect($css)->toContain('[data-flux-menu-item]');
    expect($css)->toContain('[data-flux-toast-dialog] ui-close button');
    expect($css)->toContain('min-width: 44px;');
    expect($css)->toContain('min-height: 44px;');
    expect($css)->toContain('[data-flux-pagination] :is(a, button):focus-visible');
    expect($css)->toContain('.sanmal-sidebar-item[data-flux-sidebar-item]:focus-visible');
    expect($css)->toContain('[data-flux-toast-dialog] > div');
    expect($css)->toContain('var(--sanmal-surface-card)');
});

test('button variants expose a distinct pressed state without enabling disabled controls', function () {
    $css = file_get_contents(resource_path('css/app.css'));

    foreach (['primary', 'secondary', 'danger', 'ghost'] as $variant) {
        expect($css)->toContain(".sanmal-button-{$variant}:active:not(:disabled, [disabled])");
    }

    expect($css)->toContain('box-shadow: inset 0 1px 2px');
});

test('informational dashboard icons use neutral tokens while status and action icons keep semantic colors', function () {
    $dashboard = file_get_contents(resource_path('views/components/admin/dashboard/overview.blade.php'))
        ."\n".file_get_contents(resource_path('views/components/employee/dashboard/overview.blade.php'));

    expect(substr_count($dashboard, 'bg-sanmal-icon-surface text-sanmal-icon-neutral'))->toBe(6);
    expect($dashboard)->toContain('bg-sanmal-warning-surface text-sanmal-warning-text');
    expect($dashboard)->toContain('text-sanmal-warning');
});

test('attendance action buttons keep readable contrast in both themes', function () {
    $attendance = file_get_contents(resource_path('views/livewire/employee/attendance-page.blade.php'));

    // Tombol aksi absensi tidak boleh memakai alpha hover yang menurunkan kontras teks.
    expect($attendance)->not->toContain('hover:bg-sanmal-success/90');
    expect($attendance)->not->toContain('hover:bg-sanmal-warning/90');
    expect($attendance)->not->toContain('hover:bg-sanmal-danger/90');

    $css = file_get_contents(resource_path('css/app.css'));

    expect($css)->toContain('--color-sanmal-warning:');

    // Token warning harus tetap mencapai rasio kontras 4.5:1 terhadap teks putih.
    preg_match('/--color-sanmal-warning:\s*#([0-9a-f]{6});/i', $css, $token);

    expect($token)->toHaveCount(2);

    $hex = $token[1];
    $channels = array_map(
        fn (string $part): float => hexdec($part) / 255,
        str_split($hex, 2)
    );

    $linear = array_map(
        fn (float $value): float => $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4,
        $channels
    );

    $luminance = 0.2126 * $linear[0] + 0.7152 * $linear[1] + 0.0722 * $linear[2];
    $contrast = 1.05 / ($luminance + 0.05);

    expect($contrast)->toBeGreaterThanOrEqual(4.5);
});

test('badges are styled as compact non-interactive pills distinct from tactile buttons', function () {
    $css = file_get_contents(resource_path('css/app.css'));

    expect($css)
        ->toContain('.sanmal-badge-dialect {')
        ->toContain('cursor: default;')
        ->toContain('border-radius: 9999px !important;')
        ->toContain('font-size: 0.75rem !important;')
        ->toContain('.dialect-admin .sanmal-badge-dialect.sanmal-badge-success')
        ->toContain('background-color: var(--sanmal-success-surface) !important;')
        ->toContain('[data-flux-button]:not(:disabled, [disabled])')
        ->toContain('cursor: pointer;');

    expect($css)->not->toContain('.dialect-admin .sanmal-badge-success { background-color: transparent !important;');
});

test('buttons keep crisp dark-mode states, tactile press, and clean desktop table proportions', function () {
    $css = file_get_contents(resource_path('css/app.css'));
    $pressedSection = str($css)->between('/* Pressed feedback uses an inset surface', '/* Filter pill status')->toString();

    expect($css)
        ->toContain(':is(table, [data-flux-table]) .sanmal-button-default')
        ->toContain('.sanmal-button-ghost-danger')
        ->toContain('.sanmal-button-outline-danger')
        ->toContain('transform: scale(0.985);')
        ->toContain('[data-flux-button][data-loading]')
        ->not->toContain('.dark .sanmal-button-secondary :where(*)');

    expect($pressedSection)
        ->not->toContain('--color-sanmal-brand-yellow-dark-hover');
});
