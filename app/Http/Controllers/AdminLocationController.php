<?php

namespace App\Http\Controllers;

use App\Enums\LocationType;
use App\Models\Client;
use App\Models\Location;
use App\Services\Integrations\GoogleMapsUrlResolver;
use App\Services\Integrations\LocationAddressGeocoder;
use DateTimeZone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Illuminate\View\View;

class AdminLocationController extends Controller
{
    public function index(Request $request): RedirectResponse
    {
        return redirect()->route('admin.klien.index', $request->query());
    }

    public function create(Request $request): View
    {
        $selectedClient = $request->filled('client_id')
            ? Client::query()->findOrFail($request->integer('client_id'))
            : null;
        $officeMode = $request->input('type') === LocationType::Office->value;

        abort_if($selectedClient !== null && $officeMode, 422, 'Site milik Client tidak dapat dibuat sebagai Office.');

        return view('pages::admin.lokasi.create', [
            'clients' => Client::query()->orderBy('name')->get(),
            'selectedClient' => $selectedClient,
            'officeMode' => $officeMode,
        ]);
    }

    public function store(Request $request, LocationAddressGeocoder $geocoder): RedirectResponse
    {
        $data = $this->validatedData($request, $geocoder);
        $location = Location::create($data);

        $destination = $location->client_id !== null
            ? route('admin.klien.show', $location->client_id)
            : route('admin.klien.index', ['tab' => 'office']);

        return redirect($destination)->with('status', 'Lokasi berhasil ditambahkan.');
    }

    public function edit(Location $location): View
    {
        $location->loadMissing('client');
        $hasHistory = $location->projects()->exists() || $location->attendanceRecords()->exists();

        return view('pages::admin.lokasi.edit', [
            'location' => $location,
            'clients' => Client::query()->orderBy('name')->get(),
            'hasHistory' => $hasHistory,
        ]);
    }

    public function update(Request $request, Location $location, LocationAddressGeocoder $geocoder): RedirectResponse
    {
        $data = $this->validatedData($request, $geocoder);
        $location->update($data);

        $destination = $location->client_id !== null
            ? route('admin.klien.show', $location->client_id)
            : route('admin.klien.index', ['tab' => 'office']);

        return redirect($destination)->with('status', 'Data lokasi berhasil diperbarui.');
    }

    /**
     * @return array{client_id:int|null,name:string,type:string,address:?string,google_maps_url:?string,latitude:?string,longitude:?string,timezone:string,is_active:bool}
     */
    private function validatedData(Request $request, LocationAddressGeocoder $geocoder): array
    {
        $validator = validator(
            $request->all(),
            [
                'client_id' => ['nullable', 'integer', 'exists:clients,id'],
                'name' => ['required', 'string', 'max:255'],
                'type' => ['required', Rule::enum(LocationType::class)],
                'address' => ['nullable', 'string', 'max:2000'],
                'google_maps_url' => ['nullable', 'string', 'max:2048', 'url'],
                'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
                'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
                'timezone' => ['required', 'string', 'max:50', Rule::in(DateTimeZone::listIdentifiers())],
                'is_active' => ['required', 'boolean'],
            ],
            [
                'name.required' => 'Nama lokasi wajib diisi.',
                'name.max' => 'Nama lokasi maksimal 255 karakter.',
                'type.required' => 'Jenis lokasi wajib dipilih.',
                'google_maps_url.url' => 'URL Google Maps harus berupa tautan yang valid.',
                'google_maps_url.max' => 'URL Google Maps maksimal 2048 karakter.',
                'latitude.numeric' => 'Latitude harus berupa angka desimal yang valid.',
                'latitude.between' => 'Latitude harus berada di antara -90 dan 90.',
                'latitude.required_with' => 'Latitude dan longitude harus diisi berpasangan.',
                'longitude.numeric' => 'Longitude harus berupa angka desimal yang valid.',
                'longitude.between' => 'Longitude harus berada di antara -180 dan 180.',
                'longitude.required_with' => 'Latitude dan longitude harus diisi berpasangan.',
                'timezone.required' => 'Timezone lokasi wajib diisi.',
                'timezone.in' => 'Timezone lokasi harus menggunakan identifier zona waktu IANA yang valid.',
            ],
        );

        $validator->after(function (Validator $validator) use ($request): void {
            $googleMapsUrl = trim((string) $request->input('google_maps_url', ''));

            if ($googleMapsUrl !== '' && ! GoogleMapsUrlResolver::isAllowedUrl($googleMapsUrl)) {
                $validator->errors()->add('google_maps_url', 'Gunakan URL Google Maps HTTPS yang valid.');
            }

            if ($request->filled('latitude') xor $request->filled('longitude')) {
                $validator->errors()->add('latitude', 'Koordinat latitude dan longitude harus diisi berpasangan.');
            }

            $type = $request->input('type');
            $clientId = $request->input('client_id');

            if ($type === LocationType::Office->value && filled($clientId)) {
                $validator->errors()->add('client_id', 'Lokasi Office internal tidak boleh memiliki Client.');
            }

            if ($type === LocationType::Site->value && blank($clientId)) {
                $validator->errors()->add('client_id', 'Lokasi Site wajib dimiliki oleh Client.');
            }
        });

        $data = $validator->validate();
        $data['client_id'] = filled($data['client_id'] ?? null) ? (int) $data['client_id'] : null;
        $data['address'] = filled($data['address'] ?? null) ? trim((string) $data['address']) : null;
        $data['google_maps_url'] = filled($data['google_maps_url'] ?? null) ? trim($data['google_maps_url']) : null;
        $data['latitude'] = $data['latitude'] ?? null;
        $data['longitude'] = $data['longitude'] ?? null;
        $data['is_active'] = (bool) $data['is_active'];

        if ($data['address'] === null && $data['latitude'] !== null && $data['longitude'] !== null) {
            $data['address'] = $geocoder->reverse((float) $data['latitude'], (float) $data['longitude']);
        }

        return $data;
    }
}
