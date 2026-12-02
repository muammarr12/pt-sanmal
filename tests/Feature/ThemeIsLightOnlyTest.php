<?php

use App\Enums\UserRole;
use App\Models\Employee;
use App\Models\User;

test('employee dashboard exposes the shared dark appearance controls', function () {
    $user = User::factory()->create();
    $user->forceFill(['role' => UserRole::Employee])->save();
    Employee::create(['user_id' => $user->id]);

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertOk()
        ->assertSee('dark:bg-sanmal-', false)
        ->assertSee('sidebar-theme-toggle', false)
        ->assertSee('mobile-theme-toggle', false);
});

test('admin dashboard exposes the shared dark appearance controls', function () {
    $user = User::factory()->create();
    $user->forceFill(['role' => UserRole::Admin])->save();

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertOk()
        ->assertSee('dark:bg-sanmal-', false)
        ->assertSee('sidebar-theme-toggle', false)
        ->assertSee('mobile-theme-toggle', false);
});

test('guest authentication layout supports dark appearance', function () {
    $response = $this->get(route('login'));

    $response->assertOk()
        ->assertSee('auth-theme-toggle', false)
        ->assertSee('dark:bg-sanmal-', false);
});

test('semantic dark tokens also override employee dialect surfaces', function () {
    $css = file_get_contents(base_path('resources/css/app.css'));

    expect($css)
        ->toContain('--color-sanmal-surface-sidebar-dark: #0b1120;')
        ->toContain('--color-sanmal-surface-page-dark: #080d1a;')
        ->toContain('--color-sanmal-border-dark: #1e2e44;')
        ->toContain('.dialect-employee .bg-white { background-color: var(--color-sanmal-surface-card) !important; }')
        ->toContain('--sanmal-surface-page: var(--color-sanmal-surface-page-dark);')
        ->toContain('--sanmal-border: var(--color-sanmal-border-dark);');
});

test('semantic feedback badges retain distinct dark theme treatments', function () {
    $css = file_get_contents(base_path('resources/css/app.css'));

    foreach (['success', 'warning', 'danger', 'info', 'neutral'] as $status) {
        // Badge warna kini memakai token tema (--sanmal-*-surface / --sanmal-*-text)
        // sehingga varian gelap otomatis mengikuti nilai token dark.
        expect($css)->toContain(".sanmal-badge-{$status}");
    }

    expect($css)
        ->toContain('var(--sanmal-success-text)')
        ->toContain('var(--sanmal-warning-text)')
        ->toContain('var(--sanmal-danger-text)')
        ->toContain('var(--sanmal-info-text)')
        ->toContain('var(--sanmal-text-secondary)');
});

test('legacy neutral utilities resolve to dark surfaces in both authenticated dialects', function () {
    $css = file_get_contents(base_path('resources/css/app.css'));

    expect($css)
        ->toContain('.dark .dialect-admin .bg-white')
        ->toContain('.dark .dialect-employee .bg-white')
        ->toContain('var(--color-sanmal-surface-card-dark)')
        ->toContain('var(--color-sanmal-surface-secondary-dark)')
        ->toContain('.dark .dialect-admin .text-blue-700')
        ->toContain('color: var(--sanmal-focus) !important;');
});

test('admin attendance overview uses dark telemetry and semantic card surfaces', function () {
    $user = User::factory()->create();
    $user->forceFill(['role' => UserRole::Admin])->save();

    $this->actingAs($user)->get(route('dashboard'))
        ->assertOk()
        ->assertSee('sanmal-telemetry-band', false)
        ->assertSee('dark:bg-sanmal-surface-card-dark', false)
        ->assertSee('dark:bg-sanmal-surface-secondary-dark', false);
});

test('semantic surface utilities switch automatically with Flux dark appearance', function () {
    $css = file_get_contents(base_path('resources/css/app.css'));

    expect($css)
        ->toContain('--color-sanmal-surface-sidebar: var(--sanmal-surface-sidebar);')
        ->toContain('--color-sanmal-surface-primary: var(--sanmal-surface-primary);')
        ->toContain('--color-sanmal-surface-card: var(--sanmal-surface-card);')
        ->toContain('--color-sanmal-surface-secondary: var(--sanmal-surface-secondary);')
        ->toContain('--color-sanmal-surface-inset: var(--sanmal-surface-inset);')
        ->toContain('--sanmal-surface-card: var(--color-sanmal-surface-card-dark);')
        ->toContain('--sanmal-surface-secondary: var(--color-sanmal-surface-secondary-dark);');
});
