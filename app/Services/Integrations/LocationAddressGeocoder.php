<?php

namespace App\Services\Integrations;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;

class LocationAddressGeocoder
{
    public function reverse(float $latitude, float $longitude): ?string
    {
        $cacheKey = 'location-address:reverse:'.sha1(
            number_format($latitude, 5, '.', '').':'.number_format($longitude, 5, '.', '')
        );

        $cached = Cache::get($cacheKey);

        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $address = $this->fromGeoapify($latitude, $longitude)
            ?? $this->fromNominatim($latitude, $longitude);

        if ($address !== null) {
            Cache::put($cacheKey, $address, now()->addDay());
        }

        return $address;
    }

    private function fromGeoapify(float $latitude, float $longitude): ?string
    {
        $apiKey = config('services.geoapify.key');

        if (! is_string($apiKey) || $apiKey === '') {
            return null;
        }

        try {
            $response = Http::acceptJson()
                ->timeout(4)
                ->get('https://api.geoapify.com/v1/geocode/reverse', [
                    'lat' => $latitude,
                    'lon' => $longitude,
                    'lang' => 'id',
                    'format' => 'json',
                    'apiKey' => $apiKey,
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
    }

    private function fromNominatim(float $latitude, float $longitude): ?string
    {
        try {
            $response = RateLimiter::attempt(
                'location-nominatim-reverse-geocode',
                1,
                fn (): Response => Http::acceptJson()
                    ->withHeaders([
                        'User-Agent' => $this->nominatimUserAgent(),
                        'Referer' => config('app.url'),
                        'Accept-Language' => 'id',
                    ])
                    ->timeout(4)
                    ->get('https://nominatim.openstreetmap.org/reverse', [
                        'format' => 'jsonv2',
                        'lat' => $latitude,
                        'lon' => $longitude,
                        'zoom' => 18,
                        'addressdetails' => 1,
                    ]),
                1,
            );

            if (! $response instanceof Response || ! $response->successful()) {
                return null;
            }

            $address = data_get($response->json(), 'display_name');

            return is_string($address) && $address !== ''
                ? mb_substr($address, 0, 500)
                : null;
        } catch (\Throwable) {
            return null;
        }
    }

    private function nominatimUserAgent(): string
    {
        $userAgent = config('app.name', 'SanMal').' Location/1.0';
        $contact = config('services.nominatim.contact');

        return is_string($contact) && $contact !== ''
            ? $userAgent.' ('.$contact.')'
            : $userAgent.' ('.config('app.url').')';
    }
}
