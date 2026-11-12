<?php

use App\Enums\UserRole;
use App\Models\Client;
use App\Models\Location;
use App\Models\User;

function dataMasterAdminUser(): User
{
    $user = User::factory()->create();
    $user->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

    return $user;
}

test('admin clients page emits dialect badge marker', function () {
    $admin = dataMasterAdminUser();
    $client = Client::query()->create([
        'code' => 'CL-DIALECT',
        'name' => 'Client Dialek',
    ]);
    Location::query()->create([
        'client_id' => $client->id,
        'name' => 'Site Dialek',
        'type' => 'site',
        'timezone' => 'Asia/Makassar',
        'is_active' => true,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.clients.index'))
        ->assertOk()
        ->assertSee('sanmal-badge-dialect', false);
});
