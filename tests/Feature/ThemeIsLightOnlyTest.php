<?php

use App\Enums\UserRole;
use App\Models\Employee;
use App\Models\User;

test('employee dashboard is light-only', function () {
    $user = User::factory()->create();
    $user->forceFill(['role' => UserRole::Employee])->save();
    Employee::create(['user_id' => $user->id]);

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertOk()
        ->assertDontSee('dark:bg-sanmal-', false)
        ->assertDontSee('dark:border-sanmal-', false)
        ->assertDontSee('dark:text-sanmal-', false)
        ->assertDontSee('Ganti ke tema gelap', false)
        ->assertDontSee('Ganti ke tema terang', false)
        ->assertDontSee('mobile-theme-toggle', false)
        ->assertDontSee('sidebar-theme-toggle', false)
        ->assertDontSee('auth-theme-toggle', false);
});

test('admin dashboard is light-only', function () {
    $user = User::factory()->create();
    $user->forceFill(['role' => UserRole::Admin])->save();

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertOk()
        ->assertDontSee('dark:bg-sanmal-', false)
        ->assertDontSee('dark:border-sanmal-', false)
        ->assertDontSee('dark:text-sanmal-', false)
        ->assertDontSee('Ganti ke tema gelap', false)
        ->assertDontSee('Ganti ke tema terang', false)
        ->assertDontSee('mobile-theme-toggle', false)
        ->assertDontSee('sidebar-theme-toggle', false)
        ->assertDontSee('auth-theme-toggle', false);
});
