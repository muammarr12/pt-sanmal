<?php

namespace App\Http\Controllers;

use App\Services\Integrations\GoogleMapsUrlResolver;
use App\Services\Integrations\LocationAddressGeocoder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminLocationGeocodingController extends Controller
{
    public function resolveGoogleMapsUrl(Request $request, GoogleMapsUrlResolver $resolver): JsonResponse
    {
        $validated = $request->validate([
            'url' => ['required', 'string', 'max:2048'],
        ]);

        if (! GoogleMapsUrlResolver::isAllowedUrl($validated['url'])) {
            return response()->json(['message' => 'Gunakan URL Google Maps yang valid dan aman.'], 422);
        }

        $candidates = $resolver->resolve($validated['url']);

        if ($candidates === null) {
            return response()->json(['message' => 'URL tidak dapat diperluas. Periksa link atau masukkan koordinat secara manual.'], 502);
        }

        return response()->json(['candidates' => $candidates]);
    }

    public function reverse(Request $request, LocationAddressGeocoder $geocoder): JsonResponse
    {
        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

        if (blank(config('services.geoapify.key'))) {
            return response()->json(['message' => 'Layanan pencarian alamat belum dikonfigurasi.'], 503);
        }

        $address = $geocoder->reverse(
            (float) $validated['latitude'],
            (float) $validated['longitude'],
        );

        if ($address === null) {
            return response()->json(['message' => 'Alamat untuk titik ini tidak ditemukan.'], 404);
        }

        return response()->json(['address' => $address]);
    }
}
