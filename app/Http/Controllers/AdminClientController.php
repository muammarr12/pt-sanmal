<?php

namespace App\Http\Controllers;

use App\Enums\LocationType;
use App\Exports\ClientDirectoryExport;
use App\Models\Client;
use App\Models\Location;
use App\Support\Reporting\EmptyExportGuard;
use App\Support\Reporting\ReportFileName;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AdminClientController extends Controller
{
    public function index(Request $request): View
    {
        $term = trim($request->string('q')->toString());
        $requestedTab = $request->string('tab')->toString();
        $tab = in_array($requestedTab, ['client', 'office'], true) ? $requestedTab : 'client';

        $clients = Client::query()
            ->with(['locations' => fn ($query) => $query
                ->select(['id', 'client_id', 'name', 'address', 'google_maps_url', 'latitude', 'longitude', 'is_active'])
                ->orderByDesc('is_active')
                ->orderBy('name')])
            ->withCount([
                'locations',
                'locations as active_locations_count' => fn ($query) => $query->where('is_active', true),
                'locations as inactive_locations_count' => fn ($query) => $query->where('is_active', false),
                'projects',
            ])
            ->when($term !== '', fn ($query) => $query->where(function ($nested) use ($term): void {
                $nested->where('code', 'like', "%{$term}%")
                    ->orWhere('name', 'like', "%{$term}%")
                    ->orWhere('phone', 'like', "%{$term}%")
                    ->orWhere('address', 'like', "%{$term}%")
                    ->orWhereHas('locations', fn ($locations) => $locations
                        ->where('name', 'like', "%{$term}%")
                        ->orWhere('address', 'like', "%{$term}%"));
            }))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        $offices = Location::query()
            ->where('type', LocationType::Office)
            ->withCount(['projects', 'attendanceRecords'])
            ->when($term !== '', fn ($query) => $query->where(function ($nested) use ($term): void {
                $nested->where('name', 'like', "%{$term}%")
                    ->orWhere('address', 'like', "%{$term}%");
            }))
            ->orderBy('name')
            ->paginate(10, ['*'], 'office_page')
            ->withQueryString();

        $siteCount = Location::query()
            ->where('type', LocationType::Site)
            ->when($term !== '', fn ($query) => $query->where(function ($nested) use ($term): void {
                $nested->where('name', 'like', "%{$term}%")
                    ->orWhere('address', 'like', "%{$term}%");
            }))
            ->count();

        $exportLocationCount = Location::query()
            ->when($term !== '', fn ($query) => $query->where(function ($nested) use ($term): void {
                $nested->where('name', 'like', "%{$term}%")
                    ->orWhere('address', 'like', "%{$term}%");
            }))
            ->count();

        $exportRowCount = $clients->total() + $exportLocationCount;

        return view('pages::admin.klien.index', [
            'clients' => $clients,
            'offices' => $offices,
            'metrics' => [
                'clients' => $clients->total(),
                'sites' => $siteCount,
                'offices' => $offices->total(),
            ],
            'term' => $term,
            'tab' => $tab,
            'exportRowCount' => $exportRowCount,
        ]);
    }

    public function export(Request $request): BinaryFileResponse|RedirectResponse
    {
        $term = trim($request->string('q')->toString());

        $clients = Client::query()
            ->withCount([
                'locations',
                'locations as active_locations_count' => fn ($query) => $query->where('is_active', true),
                'locations as inactive_locations_count' => fn ($query) => $query->where('is_active', false),
                'projects',
            ])
            ->when($term !== '', fn ($query) => $query->where(function ($nested) use ($term): void {
                $nested->where('code', 'like', "%{$term}%")
                    ->orWhere('name', 'like', "%{$term}%")
                    ->orWhere('phone', 'like', "%{$term}%")
                    ->orWhere('address', 'like', "%{$term}%")
                    ->orWhereHas('locations', fn ($locations) => $locations
                        ->where('name', 'like', "%{$term}%")
                        ->orWhere('address', 'like', "%{$term}%"));
            }))
            ->orderBy('name')
            ->get();

        $locations = Location::query()
            ->with('client')
            ->withCount('attendanceRecords')
            ->when($term !== '', fn ($query) => $query->where(function ($nested) use ($term): void {
                $nested->where('name', 'like', "%{$term}%")
                    ->orWhere('address', 'like', "%{$term}%")
                    ->orWhereHas('client', fn ($client) => $client
                        ->where('code', 'like', "%{$term}%")
                        ->orWhere('name', 'like', "%{$term}%"));
            }))
            ->orderBy('type')
            ->orderBy('name')
            ->get();

        if ($emptyRedirect = EmptyExportGuard::redirectIfEmpty($clients->count() + $locations->count())) {
            return $emptyRedirect;
        }

        $response = Excel::download(
            ClientDirectoryExport::workbook($clients, $locations),
            ReportFileName::admin('daftar-klien-lokasi', 'terkini'),
        );
        $response->headers->set('Cache-Control', 'private, no-store, no-cache, must-revalidate');

        return $response;
    }

    public function show(Client $client): View
    {
        $client->load(['locations' => fn ($query) => $query
            ->withCount(['projects', 'attendanceRecords'])
            ->with(['projects' => fn ($projects) => $projects->orderBy('name')->limit(3)])
            ->orderBy('name')])->loadCount('projects');

        return view('pages::admin.klien.show', compact('client'));
    }

    public function create(): View
    {
        return view('pages::admin.klien.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $client = Client::create($this->validatedData($request));

        return redirect()->route('admin.klien.show', $client)->with('status', 'Client berhasil ditambahkan.');
    }

    public function edit(Client $client): View
    {
        $client->loadCount(['locations', 'projects']);

        return view('pages::admin.klien.edit', compact('client'));
    }

    public function update(Request $request, Client $client): RedirectResponse
    {
        $client->update($this->validatedData($request, $client));

        return redirect()->route('admin.klien.show', $client)->with('status', 'Data client berhasil diperbarui.');
    }

    /**
     * Normalize and validate client payload for store and update actions.
     *
     * @return array{code:string,name:string,address:?string,phone:?string}
     */
    private function validatedData(Request $request, ?Client $client = null): array
    {
        $rawPhone = trim((string) $request->input('phone', ''));
        $rawAddress = trim((string) $request->input('address', ''));

        $normalized = [
            'code' => Str::upper(trim((string) $request->input('code', ''))),
            'name' => Str::squish((string) $request->input('name', '')),
            'phone' => $rawPhone !== '' ? $rawPhone : null,
            'address' => $rawAddress !== '' ? $rawAddress : null,
        ];

        $request->merge($normalized);

        $validator = Validator::make(
            $normalized,
            [
                'code' => ['required', 'string', 'max:50', Rule::unique('clients', 'code')->ignore($client?->id)],
                'name' => ['required', 'string', 'max:255'],
                'address' => ['nullable', 'string', 'max:2000'],
                'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s().]+$/'],
            ],
            [
                'code.required' => 'Kode client wajib diisi.',
                'code.string' => 'Kode client harus berupa teks yang valid.',
                'code.max' => 'Kode client maksimal 50 karakter.',
                'code.unique' => 'Kode client sudah digunakan oleh client lain.',
                'name.required' => 'Nama client wajib diisi.',
                'name.string' => 'Nama client harus berupa teks yang valid.',
                'name.max' => 'Nama client maksimal 255 karakter.',
                'address.string' => 'Alamat harus berupa teks yang valid.',
                'address.max' => 'Alamat maksimal 2000 karakter.',
                'phone.string' => 'Nomor telepon harus berupa teks yang valid.',
                'phone.max' => 'Nomor telepon maksimal 30 karakter.',
                'phone.regex' => 'Nomor telepon hanya boleh berisi angka, spasi, tanda +, tanda kurung, atau tanda hubung.',
            ],
            [
                'code' => 'kode client',
                'name' => 'nama client',
                'address' => 'alamat',
                'phone' => 'nomor telepon',
            ],
        );

        return $validator->validate();
    }
}
