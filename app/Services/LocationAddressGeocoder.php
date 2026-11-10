<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class LocationAddressGeocoder
{
    /**
     * @return list<array{label:string,latitude:float,longitude:float}>|null
     */
    public function autocomplete(string $query): ?array
    {
        $cacheKey = 'location-address:autocomplete:'.sha1(mb_strtolower(trim($query)));

        return Cache::remember($cacheKey, now()->addMinutes(5), function () use ($query): ?array {
            try {
                $response = Http::acceptJson()
                    ->timeout(6)
                    ->get('https://api.geoapify.com/v1/geocode/autocomplete', [
                        'text' => $query,
                        'filter' => 'countrycode:id',
                        'lang' => 'id',
                        'limit' => 6,
                        'format' => 'json',
                        'apiKey' => config('services.geoapify.key'),
                    ]);

                if (! $response->successful()) {
                    return null;
                }

                $features = data_get($response->json(), 'results', data_get($response->json(), 'features', []));

                return collect($features)
                    ->map(function (array $feature): ?array {
                        $properties = $feature['properties'] ?? [];
                        $label = $properties['formatted'] ?? null;
                        $latitude = $properties['lat'] ?? null;
                        $longitude = $properties['lon'] ?? null;

                        if (! is_string($label) || ! is_numeric($latitude) || ! is_numeric($longitude)) {
                            return null;
                        }

                        return [
                            'label' => mb_substr($label, 0, 500),
                            'latitude' => (float) $latitude,
                            'longitude' => (float) $longitude,
                        ];
                    })
                    ->filter()
                    ->values()
                    ->all();
            } catch (\Throwable $exception) {
                return null;
            }
        });
    }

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
            } catch (\Throwable $exception) {
                return null;
            }
        });
    }
}
