<?php

namespace App\Http\Controllers;

use App\Enums\LocationType;
use App\Models\Client;
use App\Models\Location;
use App\Services\Integrations\GoogleMapsUrlResolver;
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

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedData($request);
        $location = Location::create($data);

        $destination = $location->client_id !== null
            ? route('admin.klien.show', $location->client_id)
            : route('admin.klien.index');

        return redirect($destination)->with('status', 'Location berhasil ditambahkan.');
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

    public function update(Request $request, Location $location): RedirectResponse
    {
        $data = $this->validatedData($request);
        $location->update($data);

        $destination = $location->client_id !== null
            ? route('admin.klien.show', $location->client_id)
            : route('admin.klien.index');

        return redirect($destination)->with('status', 'Data Location berhasil diperbarui.');
    }

    /**
     * @return array{client_id:int|null,name:string,type:string,address:?string,google_maps_url:?string,latitude:?string,longitude:?string,timezone:string,is_active:bool}
     */
    private function validatedData(Request $request): array
    {
        $validator = validator($request->all(), [
            'client_id' => ['nullable', 'integer', 'exists:clients,id'],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::enum(LocationType::class)],
            'address' => ['nullable', 'string', 'max:2000'],
            'google_maps_url' => ['nullable', 'string', 'max:2048', 'url'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'timezone' => ['required', 'string', 'max:50', Rule::in(DateTimeZone::listIdentifiers())],
            'is_active' => ['required', 'boolean'],
        ]);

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
        $data['google_maps_url'] = filled($data['google_maps_url'] ?? null) ? trim($data['google_maps_url']) : null;
        $data['latitude'] = $data['latitude'] ?? null;
        $data['longitude'] = $data['longitude'] ?? null;

        return $data;
    }
}
