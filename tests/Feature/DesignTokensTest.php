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
