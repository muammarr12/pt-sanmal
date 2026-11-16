<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Str;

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

test('notification preview clear confirmation receives the full inbox count', function () {
    $user = User::factory()->create();
    $user->forceFill(['role' => UserRole::Admin])->save();
    $user->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => 'App\\Notifications\\TestNotification',
        'data' => ['title' => 'Notifikasi uji'],
        'read_at' => null,
    ]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Hapus semua notifikasi')
        ->assertSee('Anda akan menghapus 1 notifikasi dari inbox akun ini secara permanen.', false);
});
