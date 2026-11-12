<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Blade;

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

test('resource page pagination renders touch friendly controls with soft shadow styling', function () {
    $paginator = new LengthAwarePaginator(['a', 'b'], 15, 2);

    $html = Blade::render('{{ $paginator->links() }}', ['paginator' => $paginator]);

    expect($html)
        ->toContain('aria-current="page"')
        ->toContain('min-h-11')
        ->toContain('rounded-full')
        ->not->toContain('border-b border-gray-200');
});
