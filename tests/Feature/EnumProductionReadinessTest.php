<?php

use App\Enums\LocationType;
use App\Enums\OvertimeFinalizationSource;
use App\Enums\UserRole;
use App\Models\Client;
use App\Models\Location;
use App\Models\User;

it('restores the selected enum values on editable forms', function (): void {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();
    $client = Client::query()->create(['code' => 'ENUM-CLIENT', 'name' => 'Enum Client']);
    $location = Location::query()->create([
        'client_id' => $client->id,
        'name' => 'Enum Site',
        'type' => LocationType::Site,
        'timezone' => 'Asia/Makassar',
        'is_active' => true,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.lokasi.edit', $location))
        ->assertOk()
        ->assertSee('value="site"', false)
        ->assertSee('value="Asia/Makassar"', false)
        ->assertSee('selected', false)
        ->assertSee('WITA (Asia/Makassar)');

    expect(OvertimeFinalizationSource::Actual->value)->toBe('actual');
});
