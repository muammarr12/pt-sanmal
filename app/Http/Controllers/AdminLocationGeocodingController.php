<?php

namespace App\\Http\\Controllers;

use App\\Services\\LocationAddressGeocoder;
use Illuminate\\Http\\JsonResponse;
use Illuminate\\Http\\Request;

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
