<?php

use App\Enums\UserRole;
use App\Models\User;

test('admin sidebar contains notification entry with unread count', function () {
    $user = User::factory()->create();
    $user->forceFill(['role' => UserRole::Admin])->save();

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertOk()
        ->assertSee(route('notifications.index'), false)
        ->assertSee('Lihat notifikasi (0 belum dibaca)', false)
        ->assertSee('aria-hidden', false);
});

test('employee sidebar does not render admin navigation groups', function () {
    $user = User::factory()->create();
    $user->forceFill(['role' => UserRole::Employee])->save();

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertOk()
        ->assertDontSee(__('Operasional'), false)
        ->assertDontSee(__('Persetujuan'), false);
});
