<?php

use App\Enums\UserRole;
use App\Models\User;

function quickStatusFilterAdmin(): User
{
    $user = User::factory()->create();
    $user->forceFill([
        'role' => UserRole::Admin,
        'is_active' => true,
    ])->save();

    return $user;
}

it('keeps compact status navigation visible outside collapsible and modal filter panels', function () {
    $admin = quickStatusFilterAdmin();

    $pages = [
        [
            'route' => 'admin.attendance-corrections.index',
            'label' => 'Filter cepat status',
        ],
        [
            'route' => 'admin.leave-requests.index',
            'label' => 'Filter cepat status permohonan',
        ],
        [
            'route' => 'admin.overtime-requests.index',
            'label' => 'Filter cepat status persetujuan',
        ],
    ];

    foreach ($pages as $page) {
        $this->actingAs($admin)
            ->get(route($page['route'], ['status' => 'pending']))
            ->assertOk()
            ->assertSee('role="group"', false)
            ->assertSee('aria-label="'.$page['label'].'"', false)
            ->assertSee('status=pending', false)
            ->assertSee('aria-current="page"', false)
            ->assertDontSee('x-bind:role=', false)
            ->assertDontSee('x-trap.noscroll', false);
    }
});
