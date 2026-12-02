<?php

use App\Enums\UserRole;
use App\Models\Client;
use App\Models\Location;
use App\Models\User;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;

function locationAddressAdmin(): User
{
    $user = User::factory()->create();
    $user->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

    return $user;
}

it('extracts named place coordinates and map center from a long Google Maps URL', function () {
    $longUrl = 'https://www.google.com/maps/place/PT+SANMAL+CALIBRATION+LABORATORY/@-5.2134724,119.5581911,18.51z/data=!4m16!1m9!3m8!1s0x2dbee6805619ab53:0x1a769fd63d709f0b!2sPenjahit+Sinar+Wahyu!8m2!3d-5.2124759!4d119.5552975!9m1!1b1!16s%2Fg%2F11gg999bhg!3m5!1s0x2dbee71504f232cf:0xd664d2faf285b4e0!2sPT+SANMAL+CALIBRATION+LABORATORY!8m2!3d-5.2130806!4d119.55769!16s%2Fg%2F11mrtyy4ff?entry=ttu';

    Http::fake([
        'www.google.com/maps/*' => Http::response('', 200),
    ]);

    $this->actingAs(locationAddressAdmin())
        ->getJson(route('admin.lokasi.google-maps.resolve', ['url' => $longUrl]))
        ->assertOk()
        ->assertJsonPath('candidates.0.label', 'Penjahit Sinar Wahyu')
        ->assertJsonPath('candidates.0.latitude', -5.2124759)
        ->assertJsonPath('candidates.0.longitude', 119.5552975)
        ->assertJsonPath('candidates.1.label', 'PT SANMAL CALIBRATION LABORATORY')
        ->assertJsonPath('candidates.1.latitude', -5.2130806)
        ->assertJsonPath('candidates.1.longitude', 119.55769)
        ->assertJsonPath('candidates.2.source_label', 'Pusat tampilan peta')
        ->assertJsonPath('candidates.2.latitude', -5.2134724)
        ->assertJsonPath('candidates.2.longitude', 119.5581911);

    Http::assertNothingSent();
});

it('expands a Google Maps short URL before extracting coordinates', function () {
    $expandedUrl = 'https://www.google.com/maps/place/PT+SANMAL/@-5.2130806,119.55769,18z/data=!3d-5.2130806!4d119.55769';

    Http::fake([
        'maps.app.goo.gl/*' => Http::response('', 302, ['Location' => $expandedUrl]),
        'www.google.com/maps/*' => Http::response('', 200),
    ]);

    $this->actingAs(locationAddressAdmin())
        ->getJson(route('admin.lokasi.google-maps.resolve', [
            'url' => 'https://maps.app.goo.gl/5hBQQPrUEbqBeLgRA',
        ]))
        ->assertOk()
        ->assertJsonPath('candidates.0.latitude', -5.2130806)
        ->assertJsonPath('candidates.0.longitude', 119.55769);

    Http::assertSentCount(2);
});

it('rejects non-Google URLs before making an outbound request', function () {
    Http::fake();

    $this->actingAs(locationAddressAdmin())
        ->getJson(route('admin.lokasi.google-maps.resolve', ['url' => 'https://example.com/location']))
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Gunakan URL Google Maps yang valid dan aman.');

    Http::assertNothingSent();
});

it('reverse geocodes coordinates through the server-side Geoapify key', function () {
    Cache::flush();
    config()->set('services.geoapify.key', 'server-only-test-key');

    Http::fake([
        'api.geoapify.com/v1/geocode/reverse*' => Http::response([
            'results' => [
                ['formatted' => 'Makassar, Sulawesi Selatan, Indonesia'],
            ],
        ]),
    ]);

    $this->actingAs(locationAddressAdmin())
        ->getJson(route('admin.lokasi.address-reverse', [
            'latitude' => '-5.147665',
            'longitude' => '119.432732',
        ]))
        ->assertOk()
        ->assertExactJson(['address' => 'Makassar, Sulawesi Selatan, Indonesia']);

    Http::assertSent(function (ClientRequest $request): bool {
        parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

        return str_contains($request->url(), '/v1/geocode/reverse')
            && ($query['apiKey'] ?? null) === 'server-only-test-key'
            && (float) ($query['lat'] ?? 0) === -5.147665
            && (float) ($query['lon'] ?? 0) === 119.432732;
    });
});

it('falls back to Nominatim when the Geoapify API key is missing or unavailable', function () {
    Cache::flush();
    RateLimiter::clear('location-nominatim-reverse-geocode');
    config()->set('services.geoapify.key', null);

    Http::fake([
        'nominatim.openstreetmap.org/reverse*' => Http::response([
            'display_name' => 'Jl. AP Pettarani, Makassar, Sulawesi Selatan',
        ]),
    ]);

    $this->actingAs(locationAddressAdmin())
        ->getJson(route('admin.lokasi.address-reverse', [
            'latitude' => '-5.147665',
            'longitude' => '119.432732',
        ]))
        ->assertOk()
        ->assertExactJson(['address' => 'Jl. AP Pettarani, Makassar, Sulawesi Selatan']);

    Http::assertSent(fn (ClientRequest $request): bool => str_contains($request->url(), 'nominatim.openstreetmap.org/reverse')
        && $request->hasHeader('User-Agent'));
});

it('validates reverse-geocoding coordinate bounds before calling Geoapify', function () {
    config()->set('services.geoapify.key', 'server-only-test-key');

    $this->actingAs(locationAddressAdmin())
        ->getJson(route('admin.lokasi.address-reverse', [
            'latitude' => 120,
            'longitude' => 200,
        ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['latitude', 'longitude']);

    Http::assertNothingSent();
});

it('persists the exact Google Maps URL while allowing coordinates to remain optional', function () {
    $admin = locationAddressAdmin();
    $client = Client::query()->create([
        'code' => 'CL-MAPS-URL',
        'name' => 'Client Maps URL',
    ]);

    $this->actingAs($admin)
        ->post(route('admin.lokasi.store'), [
            'client_id' => $client->id,
            'name' => 'Site Maps URL',
            'type' => 'site',
            'address' => 'Jl. Contoh, Makassar',
            'google_maps_url' => 'https://maps.app.goo.gl/5hBQQPrUEbqBeLgRA',
            'latitude' => '',
            'longitude' => '',
            'timezone' => 'Asia/Makassar',
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.klien.show', $client));

    $this->assertDatabaseHas('locations', [
        'client_id' => $client->id,
        'name' => 'Site Maps URL',
        'google_maps_url' => 'https://maps.app.goo.gl/5hBQQPrUEbqBeLgRA',
        'latitude' => null,
        'longitude' => null,
    ]);
});

it('rejects an external URL when saving Location navigation data', function () {
    $admin = locationAddressAdmin();
    $client = Client::query()->create([
        'code' => 'CL-MAPS-INVALID',
        'name' => 'Client Maps Invalid',
    ]);

    $this->actingAs($admin)
        ->from(route('admin.lokasi.create', ['client_id' => $client->id]))
        ->post(route('admin.lokasi.store'), [
            'client_id' => $client->id,
            'name' => 'Site Invalid Maps URL',
            'type' => 'site',
            'address' => 'Jl. Contoh, Makassar',
            'google_maps_url' => 'https://example.com/not-google-maps',
            'latitude' => '',
            'longitude' => '',
            'timezone' => 'Asia/Makassar',
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.lokasi.create', ['client_id' => $client->id]))
        ->assertSessionHasErrors('google_maps_url');

    $this->assertDatabaseMissing('locations', ['name' => 'Site Invalid Maps URL']);
});

it('renders the text-based Location address and coordinate fields without a map', function () {
    $admin = locationAddressAdmin();
    $client = Client::query()->create([
        'code' => 'CL-ADDRESS-FORM',
        'name' => 'Client Address Form',
    ]);
    $location = Location::query()->create([
        'client_id' => $client->id,
        'name' => 'Site Address Form',
        'type' => 'site',
        'address' => 'Jl. Contoh, Makassar',
        'google_maps_url' => 'https://maps.app.goo.gl/5hBQQPrUEbqBeLgRA',
        'latitude' => '-5.2130806',
        'longitude' => '119.5576900',
        'timezone' => 'Asia/Makassar',
        'is_active' => true,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.lokasi.create', ['client_id' => $client->id]))
        ->assertOk()
        ->assertSee('name="address"', false)
        ->assertSee('name="google_maps_url"', false)
        ->assertSee('id="location-coordinate-input"', false)
        ->assertSee('name="latitude"', false)
        ->assertSee('name="longitude"', false)
        ->assertDontSee('Peta pemilihan titik lokasi')
        ->assertDontSee('location-address-picker__map');

    $this->actingAs($admin)
        ->get(route('admin.lokasi.edit', $location))
        ->assertOk()
        ->assertSee('Jl. Contoh, Makassar')
        ->assertSee('maps.app.goo.gl/5hBQQPrUEbqBeLgRA')
        ->assertSee('-5.2130806')
        ->assertSee('119.5576900')
        ->assertDontSee('Peta pemilihan titik lokasi');
});
