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
