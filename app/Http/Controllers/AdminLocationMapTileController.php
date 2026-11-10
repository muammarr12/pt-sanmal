<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class AdminLocationMapTileController extends Controller
{
    public function __invoke(int $z, int $x, int $y): Response
    {
        abort_if($z < 0 || $z > 20 || $x < 0 || $y < 0 || $x >= (2 ** $z) || $y >= (2 ** $z), 404);

        $apiKey = config('services.geoapify.key');

        abort_if(! is_string($apiKey) || $apiKey === '', 503, 'Layanan peta belum dikonfigurasi.');

        $cacheKey = "geoapify:tiles:osm-carto:base64:v2:{$z}:{$x}:{$y}";

        $tile = Cache::remember($cacheKey, now()->addDays(7), function () use ($z, $x, $y, $apiKey): ?string {
            try {
                $response = Http::timeout(8)->get(
                    "https://maps.geoapify.com/v1/tile/osm-carto/{$z}/{$x}/{$y}.png",
                    ['apiKey' => $apiKey],
                );

                if (! $response->successful() || ! str_starts_with((string) $response->header('Content-Type'), 'image/png')) {
                    Log::warning('Geoapify map tile request failed.', [
                        'status' => $response->status(),
                        'content_type' => $response->header('Content-Type'),
                        'zoom' => $z,
                    ]);

                    return null;
                }

                return base64_encode($response->body());
            } catch (\Throwable $exception) {
                Log::warning('Geoapify map tile request threw an exception.', [
                    'exception' => $exception::class,
                    'zoom' => $z,
                ]);

                return null;
            }
        });

        abort_if(! is_string($tile) || $tile === '', 502, 'Tile peta tidak tersedia.');

        $tileContents = base64_decode($tile, true);

        abort_if($tileContents === false, 502, 'Tile peta tidak valid.');

        return response($tileContents, 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'private, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
