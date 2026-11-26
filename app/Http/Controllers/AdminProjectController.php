<?php

namespace App\Http\Controllers;

use App\Enums\LocationType;
use App\Enums\ProjectStatus;
use App\Enums\ProjectType;
use App\Models\Client;
use App\Models\Location;
use App\Models\Project;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Illuminate\View\View;

class AdminProjectController extends Controller
{
    public function index(Request $request): View
    {
        $query = Project::query()
            ->with(['client', 'location'])
            ->withCount('attendanceRecords')
            ->when($request->filled('q'), fn ($query) => $query->where(function ($nested) use ($request): void {
                $term = $request->string('q')->toString();
                $nested->where('code', 'like', "%{$term}%")
                    ->orWhere('name', 'like', "%{$term}%");
            }))
            ->when($request->filled('client_id'), fn ($query) => $query->where('client_id', $request->integer('client_id')))
            ->when($request->filled('location_id'), fn ($query) => $query->where('location_id', $request->integer('location_id')))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')->toString()))
            ->when($request->filled('project_type'), fn ($query) => $query->where('project_type', $request->string('project_type')->toString()));

        $baseQuery = (clone $query)->reorder();
        $statusCounts = (clone $baseQuery)
            // select() eksplisit dipanggil lebih dulu agar kolom bawaan model
            // (projects.*) dan subquery withCount tidak ikut ter-select saat
            // GROUP BY — MariaDB ONLY_FULL_GROUP_BY menolaknya.
            ->select('status')
            ->selectRaw('count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $metrics = [
            'total' => (clone $baseQuery)->count(),
            'pending' => (int) ($statusCounts[ProjectStatus::Pending->value] ?? 0),
            'active' => (int) ($statusCounts[ProjectStatus::Active->value] ?? 0),
            'completed' => (int) ($statusCounts[ProjectStatus::Completed->value] ?? 0),
            'cancelled' => (int) ($statusCounts[ProjectStatus::Cancelled->value] ?? 0),
        ];

        $projects = $query
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString();

        return view('pages::admin.proyek.index', [
            'projects' => $projects,
            'metrics' => $metrics,
            'clients' => Client::query()->orderBy('name')->get(),
            'locations' => Location::query()
                ->with('client')
                ->where('type', LocationType::Site)
                ->when($request->filled('client_id'), fn ($query) => $query->where('client_id', $request->integer('client_id')))
                ->orderBy('name')
                ->get(),
            'statuses' => ProjectStatus::cases(),
            'projectTypes' => ProjectType::cases(),
        ]);
    }

    public function create(Request $request): View
    {
        $selectedLocationId = $request->filled('location_id') ? $request->integer('location_id') : null;
        $selectedLocation = $selectedLocationId !== null
            ? Location::query()->where('type', LocationType::Site)->find($selectedLocationId)
            : null;
        $selectedClientId = $selectedLocation?->client_id
            ?? ($request->filled('client_id') ? $request->integer('client_id') : null);

        return view('pages::admin.proyek.create', $this->formOptions() + [
            'selectedClientId' => $selectedClientId,
            'selectedLocationId' => $selectedLocation?->id,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Project::query()->create($this->validatedData($request));

        return redirect()->route('admin.proyek.index')->with('status', 'Proyek berhasil ditambahkan.');
    }

    public function edit(Project $project): View
    {
        return view('pages::admin.proyek.edit', $this->formOptions($project) + [
            'project' => $project->load(['client', 'location']),
        ]);
    }

    public function show(Project $project): View
    {
        $project->load(['client', 'location', 'attendanceRecords' => fn ($query) => $query->latest('recorded_at')->limit(10)])
            ->loadCount('attendanceRecords');

        return view('pages::admin.proyek.show', [
            'project' => $project,
        ]);
    }

    public function update(Request $request, Project $project): RedirectResponse
    {
        $project->update($this->validatedData($request, $project));

        return redirect()->route('admin.proyek.index')->with('status', 'Data proyek berhasil diperbarui.');
    }

    /**
     * @return array{
     *     clients: Collection<int, Client>,
     *     locations: Collection<int, Location>,
     *     siteOptions: list<array{id:int,client_id:int|null,client_name:string,name:string,address:?string,maps_url:?string,has_coordinates:bool,is_active:bool,edit_url:string}>,
     *     statuses: list<ProjectStatus>,
     *     projectTypes: list<ProjectType>
     * }
     */
    private function formOptions(?Project $project = null): array
    {
        $locations = Location::query()
            ->with('client')
            ->where('type', LocationType::Site)
            ->when($project !== null, fn ($query) => $query->where('client_id', $project->client_id))
            ->where(function ($query) use ($project): void {
                $query->where('is_active', true);

                if ($project !== null) {
                    $query->orWhereKey($project->location_id);
                }
            })
            ->orderBy('name')
            ->get();

        $siteOptions = $locations
            ->map(fn (Location $location): array => [
                'id' => $location->id,
                'client_id' => $location->client_id,
                'client_name' => $location->client?->name ?? '',
                'name' => $location->name,
                'address' => $location->address ?: $location->client?->address,
                'maps_url' => $location->mapsUrl(),
                'has_coordinates' => $location->latitude !== null && $location->longitude !== null,
                'is_active' => (bool) $location->is_active,
                'edit_url' => route('admin.lokasi.edit', $location),
            ])
            ->values()
            ->all();

        return [
            'clients' => Client::query()->orderBy('name')->get(),
            'locations' => $locations,
            'siteOptions' => $siteOptions,
            'statuses' => ProjectStatus::cases(),
            'projectTypes' => ProjectType::cases(),
        ];
    }

    /**
     * @return array{client_id:int,code:string,name:string,project_type:ProjectType,location_id:int,description:?string,start_date:?string,end_date:?string,status:ProjectStatus}
     */
    private function validatedData(Request $request, ?Project $project = null): array
    {
        $payload = $request->all();
        $payload['code'] = trim((string) ($payload['code'] ?? ''));
        $payload['name'] = Str::squish((string) ($payload['name'] ?? ''));

        if ($project === null && blank($payload['client_id'] ?? null) && filled($payload['location_id'] ?? null)) {
            $derivedClientId = Location::query()
                ->whereKey((int) $payload['location_id'])
                ->where('type', LocationType::Site)
                ->value('client_id');

            if ($derivedClientId !== null) {
                $payload['client_id'] = $derivedClientId;
            }
        }

        $request->merge($payload);

        $validator = validator(
            $payload,
            [
                'client_id' => ['required', 'integer', 'exists:clients,id'],
                'code' => ['required', 'string', 'max:50', Rule::unique('projects', 'code')->ignore($project?->id)],
                'name' => ['required', 'string', 'max:255'],
                'project_type' => ['required', Rule::enum(ProjectType::class)],
                'location_id' => ['required', 'integer', 'exists:locations,id'],
                'description' => ['nullable', 'string', 'max:5000'],
                'start_date' => ['nullable', 'date'],
                'end_date' => ['nullable', 'date', Rule::when($request->filled('start_date'), ['after_or_equal:start_date'])],
                'status' => ['required', Rule::enum(ProjectStatus::class)],
            ],
            [
                'client_id.required' => 'Client pemilik Site wajib dipilih.',
                'client_id.exists' => 'Client yang dipilih tidak ditemukan.',
                'code.required' => 'Kode proyek wajib diisi.',
                'code.max' => 'Kode proyek maksimal 50 karakter.',
                'code.unique' => 'Kode proyek sudah digunakan oleh proyek lain.',
                'name.required' => 'Nama proyek wajib diisi.',
                'name.max' => 'Nama proyek maksimal 255 karakter.',
                'project_type.required' => 'Jenis layanan wajib dipilih.',
                'location_id.required' => 'Lokasi Site wajib dipilih.',
                'location_id.exists' => 'Lokasi Site yang dipilih tidak ditemukan.',
                'end_date.after_or_equal' => 'Tanggal selesai harus sama dengan atau setelah tanggal mulai.',
                'status.required' => 'Status proyek wajib dipilih.',
            ],
            [
                'client_id' => 'client',
                'code' => 'kode proyek',
                'name' => 'nama proyek',
                'project_type' => 'jenis layanan',
                'location_id' => 'lokasi Site',
                'start_date' => 'tanggal mulai',
                'end_date' => 'tanggal selesai',
                'status' => 'status proyek',
            ],
        );

        $validator->after(function (Validator $validator) use ($payload, $project): void {
            $location = Location::query()->find((int) ($payload['location_id'] ?? 0));

            if ($location === null) {
                return;
            }

            $clientId = (int) ($payload['client_id'] ?? 0);
            $sameLocation = $project !== null && $project->location_id === $location->id;

            if ($location->type !== LocationType::Site || $location->client_id !== $clientId) {
                $validator->errors()->add('location_id', 'Lokasi harus berupa Site yang dimiliki Client yang dipilih.');
            }

            if (! $location->is_active && ! $sameLocation) {
                $validator->errors()->add('location_id', 'Lokasi Site nonaktif tidak dapat dipilih untuk proyek baru atau pemindahan proyek.');
            }

            if (
                ($payload['status'] ?? null) === ProjectStatus::Active->value
                && ! $location->is_active
                && ($project === null || $project->status !== ProjectStatus::Active)
            ) {
                $validator->errors()->add('status', 'Proyek hanya dapat diaktifkan jika lokasi Site aktif.');
            }

            if ($project !== null && $project->client_id !== $clientId) {
                $validator->errors()->add('client_id', 'Client proyek tidak dapat diganti setelah proyek dibuat.');
            }
        });

        $data = $validator->validate();

        return [
            'client_id' => (int) $data['client_id'],
            'code' => $data['code'],
            'name' => $data['name'],
            'project_type' => ProjectType::from($data['project_type']),
            'location_id' => (int) $data['location_id'],
            'description' => filled($data['description'] ?? null) ? trim((string) $data['description']) : null,
            'start_date' => $data['start_date'] ?? null,
            'end_date' => $data['end_date'] ?? null,
            'status' => ProjectStatus::from($data['status']),
        ];
    }
}
