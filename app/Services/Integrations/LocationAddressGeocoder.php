<?php

namespace App\Services\Integrations;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class LocationAddressGeocoder
{
    public function reverse(float $latitude, float $longitude): ?string
    {
        $cacheKey = 'location-address:reverse:'.sha1(
            number_format($latitude, 5, '.', '').':'.number_format($longitude, 5, '.', '')
        );

        return Cache::remember($cacheKey, now()->addDay(), function () use ($latitude, $longitude): ?string {
            try {
                $response = Http::acceptJson()
                    ->timeout(6)
                    ->get('https://api.geoapify.com/v1/geocode/reverse', [
                        'lat' => $latitude,
                        'lon' => $longitude,
                        'lang' => 'id',
                        'format' => 'json',
                        'apiKey' => config('services.geoapify.key'),
                    ]);

                if (! $response->successful()) {
                    return null;
                }

                $payload = $response->json();
                $address = data_get($payload, 'results.0.formatted', data_get($payload, 'features.0.properties.formatted'));

                return is_string($address) && $address !== ''
                    ? mb_substr($address, 0, 500)
                    : null;
            } catch (\Throwable) {
                return null;
            }
        });
    }
}
