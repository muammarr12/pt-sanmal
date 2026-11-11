<?php

use App\Enums\UserRole;
use App\Models\User;

function adminResourceUser(): User
{
    $user = User::factory()->create();
    $user->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

    return $user;
}

test('admin can access master data and management resource pages', function (string $routeName) {
    $admin = adminResourceUser();

    $response = $this->actingAs($admin)->get(route($routeName));

    $response->assertOk();
})->with([
    'admin.clients.index',
    'admin.projects.index',
    'admin.employees.index',
    'admin.audit-logs.index',
    'admin.leave-requests.index',
    'admin.overtime-requests.index',
    'admin.attendance-corrections.index',
]);
