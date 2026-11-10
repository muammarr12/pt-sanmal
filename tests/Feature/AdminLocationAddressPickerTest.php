<?php

use App\Enums\UserRole;
use App\Models\Client;
use App\Models\Location;
use App\Models\User;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

function locationPickerAdmin(): User
{
    $user = User::factory()->create();
    $user->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

    return $user;
}

it('returns normalized Indonesian Geoapify address suggestions to administrators', function () {
    config()->set('services.geoapify.key', 'server-only-test-key');

    Http::fake([
        'api.geoapify.com/v1/geocode/autocomplete*' => Http::response([
            'features' => [
                ['properties' => [
                    'formatted' => 'Jalan AP Pettarani, Makassar, Indonesia',
                    'lat' => -5.1612,
                    'lon' => 119.4362,
                ]],
                ['properties' => [
                    'formatted' => 'Jalan Urip Sumoharjo, Makassar, Indonesia',
                    'lat' => -5.1431,
                    'lon' => 119.4234,
                ]],
            ],
        ]),
    ]);

    $this->actingAs(locationPickerAdmin())
        ->getJson(route('admin.locations.address-autocomplete', ['query' => 'Jalan AP Pettarani']))
        ->assertOk()
        ->assertJsonPath('suggestions.0.label', 'Jalan AP Pettarani, Makassar, Indonesia')
        ->assertJsonPath('suggestions.0.latitude', -5.1612)
        ->assertJsonPath('suggestions.0.longitude', 119.4362)
        ->assertJsonCount(2, 'suggestions');

    Http::assertSent(fn (ClientRequest $request): bool => str_contains($request->url(), '/v1/geocode/autocomplete')
        && $request['apiKey'] === 'server-only-test-key'
        && $request['filter'] === 'countrycode:id'
        && $request['lang'] === 'id');
});

it('reverse geocodes a selected map point through the server-side Geoapify key', function () {
    config()->set('services.geoapify.key', 'server-only-test-key');

    Http::fake([
        'api.geoapify.com/v1/geocode/reverse*' => Http::response([
            'features' => [
                ['properties' => ['formatted' => 'Makassar, Sulawesi Selatan, Indonesia']],
            ],
        ]),
    ]);

    $this->actingAs(locationPickerAdmin())
        ->getJson(route('admin.locations.address-reverse', [
            'latitude' => '-5.147665',
            'longitude' => '119.432732',
        ]))
        ->assertOk()
        ->assertExactJson(['address' => 'Makassar, Sulawesi Selatan, Indonesia']);

    Http::assertSent(fn (ClientRequest $request): bool => str_contains($request->url(), '/v1/geocode/reverse')
        && $request['apiKey'] === 'server-only-test-key'
        && (float) $request['lat'] === -5.147665
        && (float) $request['lon'] === 119.432732);
});

it('proxies and caches Geoapify map tiles as text-safe base64', function () {
    config()->set('services.geoapify.key', 'server-only-test-key');

    $tileContents = "\x89PNG\x0D\x0A\x1A\x0A\x00\x00\x00\x0DIHDR";

    Http::fake([
        'maps.geoapify.com/v1/tile/osm-carto/12/2200/1343.png*' => Http::response($tileContents, 200, [
            'Content-Type' => 'image/png',
        ]),
    ]);

    $admin = locationPickerAdmin();

    $this->actingAs($admin)
        ->get(route('admin.locations.map-tile', ['z' => 12, 'x' => 2200, 'y' => 1343]))
        ->assertOk()
        ->assertHeader('Content-Type', 'image/png')
        ->assertContent($tileContents)
        ->assertDontSee('server-only-test-key');

    expect(Cache::get('geoapify:tiles:osm-carto:base64:v2:12:2200:1343'))
        ->toBe(base64_encode($tileContents));

    $this->actingAs($admin)
        ->get(route('admin.locations.map-tile', ['z' => 12, 'x' => 2200, 'y' => 1343]))
        ->assertOk()
        ->assertContent($tileContents);

    Http::assertSentCount(1);
});

it('does not call Geoapify when the server API key is missing', function () {
    config()->set('services.geoapify.key', null);

    $this->actingAs(locationPickerAdmin())
        ->getJson(route('admin.locations.address-autocomplete', ['query' => 'Jalan AP Pettarani']))
        ->assertStatus(503);

    Http::assertNothingSent();
});

it('validates address search and coordinate bounds before calling Geoapify', function () {
    config()->set('services.geoapify.key', 'server-only-test-key');

    $this->actingAs(locationPickerAdmin())
        ->getJson(route('admin.locations.address-autocomplete', ['query' => 'Jl']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('query');

    $this->actingAs(locationPickerAdmin())
        ->getJson(route('admin.locations.address-reverse', [
            'latitude' => 120,
            'longitude' => 200,
        ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['latitude', 'longitude']);

    Http::assertNothingSent();
});

it('keeps location address search restricted to administrators', function () {
    $employee = User::factory()->create();
    $employee->forceFill(['role' => UserRole::Employee, 'is_active' => true])->save();

    $this->actingAs($employee)
        ->getJson(route('admin.locations.address-autocomplete', ['query' => 'Jalan AP Pettarani']))
        ->assertForbidden();

    $this->actingAs($employee)
        ->get(route('admin.locations.map-tile', ['z' => 12, 'x' => 2200, 'y' => 1343]))
        ->assertForbidden();
});

it('renders the shared inline address picker on Location create and edit forms', function () {
    $admin = locationPickerAdmin();
    $client = Client::query()->create([
        'code' => 'CL-ADDRESS-PICKER',
        'name' => 'Client Address Picker',
    ]);
    $location = Location::query()->create([
        'client_id' => $client->id,
        'name' => 'Site Address Picker',
        'type' => 'site',
        'address' => 'Jalan AP Pettarani, Makassar',
        'latitude' => '-5.1612000',
        'longitude' => '119.4362000',
        'timezone' => 'Asia/Makassar',
        'is_active' => true,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.locations.create', ['client_id' => $client->id]))
        ->assertOk()
        ->assertSee('Peta pemilihan titik lokasi')
        ->assertSee('name="address"', false)
        ->assertSee('name="latitude"', false)
        ->assertSee('name="longitude"', false);

    $this->actingAs($admin)
        ->get(route('admin.locations.edit', $location))
        ->assertOk()
        ->assertSee('Peta pemilihan titik lokasi')
        ->assertSee('Jalan AP Pettarani, Makassar')
        ->assertSee('-5.1612000')
        ->assertSee('119.4362000');
});
