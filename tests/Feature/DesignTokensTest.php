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

test('active controls use a high-contrast navy accent while yellow stays a decorative accent', function () {
    $css = file_get_contents(resource_path('css/app.css'));

    expect($css)->toContain('--color-accent: #0e3b6b;');
    expect($css)->not->toContain('--color-accent: #e7a007;');
    expect($css)->toContain('background-color: var(--color-sanmal-brand-blue) !important;');
    expect($css)->toContain('background-color: var(--color-sanmal-surface-primary) !important;');
    expect($css)->toContain('color: #0e3b6b !important;');
    expect($css)->toContain('--sanmal-sidebar-item-radius: .5rem;');
    expect($css)->toContain('border-radius: var(--sanmal-sidebar-item-radius);');
    expect($css)->toContain('border-left: 3px solid var(--color-sanmal-brand-yellow) !important;');
    expect($css)->toContain('.sanmal-sidebar-item:not(.sanmal-sidebar-active)[data-flux-sidebar-item]:hover');
    expect($css)->toContain('body .sanmal-sidebar-item.sanmal-sidebar-active:hover');
    expect($css)->toContain('color: #ffffff !important;');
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
    expect($css)->toContain('.dialect-employee .border-zinc-200');
});

test('employee attendance history uses shared text and surface tokens', function () {
    $view = file_get_contents(resource_path('views/pages/employee/attendance-history/index.blade.php'));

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

    expect($view)->toContain('text-[var(--sanmal-text-muted)] hover:bg-sanmal-surface-secondary');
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
