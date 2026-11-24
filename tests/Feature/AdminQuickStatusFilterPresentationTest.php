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

it('keeps compact status navigation visible on admin filter pages', function () {
    $admin = quickStatusFilterAdmin();

    $pages = [
        [
            'route' => 'admin.pengajuan',
            'tab' => 'koreksi-absensi',
            'label' => 'Filter cepat status',
        ],
        [
            'route' => 'admin.pengajuan',
            'tab' => 'permohonan',
            'label' => 'Filter cepat status permohonan',
        ],
        [
            'route' => 'admin.pengajuan',
            'tab' => 'lembur',
            'label' => 'Filter cepat status persetujuan',
        ],
    ];

    foreach ($pages as $page) {
        $this->actingAs($admin)
            ->get(route($page['route'], array_merge(['tab' => $page['tab']], ['status' => 'pending'])))
            ->assertOk()
            ->assertSee('role="group"', false)
            ->assertSee('aria-label="'.$page['label'].'"', false)
            ->assertSee('status=pending', false)
            ->assertSee('aria-current="page"', false)
            ->assertSee('!rounded-full', false)
            ->assertSee('size-1.5 rounded-full', false);
    }
});
