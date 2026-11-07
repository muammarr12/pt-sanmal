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
