<?php

namespace App\Http\Controllers;

use App\Services\LocationAddressGeocoder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminLocationGeocodingController extends Controller
{
    public function autocomplete(Request $request, LocationAddressGeocoder $geocoder): JsonResponse
    {
        $validated = $request->validate([
            'query' => ['required', 'string', 'min:3', 'max:200'],
        ]);

        if (blank(config('services.geoapify.key'))) {
            return response()->json(['message' => 'Layanan pencarian alamat belum dikonfigurasi.'], 503);
        }

        $suggestions = $geocoder->autocomplete($validated['query']);

        if ($suggestions === null) {
            return response()->json(['message' => 'Pencarian alamat sedang tidak tersedia.'], 503);
        }

        return response()->json(['suggestions' => $suggestions]);
    }

    public function resolveGoogleMapsUrl(Request $request, GoogleMapsUrlResolver $resolver): JsonResponse\n    {\n        $validated = $request->validate([\n            'url' => ['required', 'string', 'max:2048'],\n        ]);\n\n        if (! GoogleMapsUrlResolver::isAllowedUrl($validated['url'])) {\n            return response()->json(['message' => 'Gunakan URL Google Maps yang valid dan aman.'], 422);\n        }\n\n        $candidates = $resolver->resolve($validated['url']);\n\n        if ($candidates === null) {\n            return response()->json(['message' => 'URL tidak dapat diperluas. Periksa link atau masukkan koordinat secara manual.'], 502);\n        }\n\n        return response()->json(['candidates' => $candidates]);\n    }\n\n    public function reverse(Request $request, LocationAddressGeocoder $geocoder): JsonResponse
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
