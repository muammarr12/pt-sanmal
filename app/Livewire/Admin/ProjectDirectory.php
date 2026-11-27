<?php

namespace App\Livewire\Admin;

use App\Enums\LocationType;
use App\Enums\ProjectStatus;
use App\Enums\ProjectType;
use App\Models\Client;
use App\Models\Location;
use App\Models\Project;
use Flux\Flux;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class ProjectDirectory extends Component
{
    use WithPagination;

    /** @var list<string> */
    private const SORTABLE_COLUMNS = ['name', 'client', 'location', 'start_date', 'status'];

    #[Url(except: '')]
    public string $q = '';

    #[Url(except: null)]
    public ?int $client_id = null;

    #[Url(except: null)]
    public ?int $location_id = null;

    #[Url(except: '')]
    public string $project_type = '';

    #[Url(except: '')]
    public string $status = '';

    #[Url(except: false)]
    public bool $overdue = false;

    #[Url(as: 'sort', except: 'created_at')]
    public string $sortBy = 'created_at';

    #[Url(as: 'direction', except: 'desc')]
    public string $sortDirection = 'desc';

    /**
     * @var array<int, string>
     */
    public array $projectStatuses = [];

    public function boot(): void
    {
        $user = Auth::user();

        abort_unless($user?->isAdmin() || $user?->isSuperadmin(), 403);
    }

    /**
     * @param  array{q?: string, client_id?: ?int, location_id?: ?int, project_type?: string, status?: string, overdue?: bool}  $filters
     */
    public function mount(array $filters = []): void
    {
        if (array_key_exists('q', $filters) && $filters['q'] !== '') {
            $this->q = (string) $filters['q'];
        }

        if (array_key_exists('client_id', $filters) && filled($filters['client_id'])) {
            $this->client_id = (int) $filters['client_id'];
        }

        if (array_key_exists('location_id', $filters) && filled($filters['location_id'])) {
            $this->location_id = (int) $filters['location_id'];
        }

        if (array_key_exists('project_type', $filters) && $filters['project_type'] !== '') {
            $this->project_type = (string) $filters['project_type'];
        }

        if (array_key_exists('status', $filters) && $filters['status'] !== '') {
            $this->status = (string) $filters['status'];
        }

        if (array_key_exists('overdue', $filters)) {
            $this->overdue = (bool) $filters['overdue'];
        }

        $this->normalizeFilterState();
        $this->normalizeSortState();
    }

    public function updating(string $property, mixed $value): void
    {
        if ($property === 'sortBy' && ! in_array($value, self::SORTABLE_COLUMNS, true)) {
            $this->sortBy = 'created_at';
        }

        if ($property === 'sortDirection' && ! in_array($value, ['asc', 'desc'], true)) {
            $this->sortDirection = 'desc';
        }
    }

    public function updatedQ(): void
    {
        $this->refreshDirectory();
    }

    public function updatedClientId(mixed $value): void
    {
        $this->client_id = filled($value) ? (int) $value : null;

        if ($this->location_id !== null && $this->client_id !== null) {
            $belongsToClient = Location::query()
                ->whereKey($this->location_id)
                ->where('client_id', $this->client_id)
                ->where('type', LocationType::Site)
                ->exists();

            if (! $belongsToClient) {
                $this->location_id = null;
            }
        }

        unset($this->locations);
        $this->refreshDirectory();
    }

    public function updatedLocationId(mixed $value): void
    {
        $this->location_id = filled($value) ? (int) $value : null;
        $this->refreshDirectory();
    }

    public function updatedProjectType(): void
    {
        if ($this->project_type !== '' && ProjectType::tryFrom($this->project_type) === null) {
            $this->project_type = '';
        }

        $this->refreshDirectory();
    }

    public function updatedStatus(): void
    {
        if ($this->status !== '' && ProjectStatus::tryFrom($this->status) === null) {
            $this->status = '';
        }

        $this->refreshDirectory();
    }

    public function updatedOverdue(): void
    {
        $this->refreshDirectory();
    }

    public function applyFilters(): void
    {
        $this->normalizeFilterState();
        $this->refreshDirectory();
    }

    public function resetFilters(): void
    {
        $this->q = '';
        $this->client_id = null;
        $this->location_id = null;
        $this->project_type = '';
        $this->status = '';
        $this->overdue = false;

        unset($this->locations);
        $this->refreshDirectory();
    }

    public function toggleOverdue(): void
    {
        $this->overdue = ! $this->overdue;
        $this->refreshDirectory();
    }

    public function setStatusFilter(string $status): void
    {
        if ($status !== '' && ProjectStatus::tryFrom($status) === null) {
            return;
        }

        $this->status = $this->status === $status ? '' : $status;
        $this->refreshDirectory();
    }

    public function sortBy(string $column): void
    {
        if (! in_array($column, self::SORTABLE_COLUMNS, true)) {
            return;
        }

        if ($this->sortBy === $column) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortBy = $column;
            $this->sortDirection = 'asc';
        }

        unset($this->projects);
        $this->resetPage();
    }

    public function setSortOption(string $option): void
    {
        if ($option === 'created_at:desc') {
            $this->sortBy = 'created_at';
            $this->sortDirection = 'desc';
            unset($this->projects);
            $this->resetPage();

            return;
        }

        [$column, $direction] = array_pad(explode(':', $option, 2), 2, 'asc');

        if (! in_array($column, self::SORTABLE_COLUMNS, true) || ! in_array($direction, ['asc', 'desc'], true)) {
            return;
        }

        $this->sortBy = $column;
        $this->sortDirection = $direction;

        unset($this->projects);
        $this->resetPage();
    }

    public function updatedProjectStatuses(mixed $value, string $key): void
    {
        if (! ctype_digit($key)) {
            return;
        }

        $projectId = (int) $key;
        $project = Project::query()->with('location')->find($projectId);

        if ($project === null) {
            return;
        }

        $newStatus = ProjectStatus::tryFrom((string) $value);

        if ($newStatus === null) {
            $this->projectStatuses[$projectId] = $project->status->value;
            $this->addError("projectStatuses.{$projectId}", __('Status proyek tidak valid.'));
            Flux::toast(variant: 'danger', text: __('Status proyek tidak valid.'));

            return;
        }

        if ($project->status === $newStatus) {
            return;
        }

        if ($newStatus === ProjectStatus::Active && ! $project->location?->is_active) {
            $this->projectStatuses[$projectId] = $project->status->value;
            $this->addError("projectStatuses.{$projectId}", __('Proyek hanya dapat diaktifkan jika lokasi Site aktif.'));
            Flux::toast(variant: 'danger', text: __('Proyek hanya dapat diaktifkan jika lokasi Site aktif.'));

            return;
        }

        try {
            $project->update(['status' => $newStatus]);
        } catch (ValidationException $exception) {
            $message = collect($exception->errors())->flatten()->first()
                ?? __('Status proyek gagal diperbarui.');
            $this->projectStatuses[$projectId] = $project->status->value;
            $this->addError("projectStatuses.{$projectId}", (string) $message);
            Flux::toast(variant: 'danger', text: (string) $message);

            return;
        }

        $this->resetErrorBag("projectStatuses.{$projectId}");
        unset($this->projects, $this->metrics, $this->overdueCount);

        $projects = $this->projects;
        if ($projects->isEmpty() && $projects->currentPage() > 1) {
            $this->setPage(max(1, $projects->lastPage()));
            unset($this->projects);
        }

        Flux::toast(variant: 'success', text: __('Status proyek berhasil diperbarui.'));
    }

    #[Computed]
    public function projects(): LengthAwarePaginator
    {
        return $this->applySorting($this->filteredQuery())
            ->paginate(20);
    }

    /**
     * @return array{total: int, pending: int, active: int, completed: int, cancelled: int}
     */
    #[Computed]
    public function metrics(): array
    {
        $baseQuery = $this->filteredQuery()->reorder();
        $statusCounts = (clone $baseQuery)
            // select() eksplisit dipanggil lebih dulu agar kolom bawaan model
            // (projects.*) dan subquery withCount tidak ikut ter-select saat
            // GROUP BY — MariaDB ONLY_FULL_GROUP_BY menolaknya.
            ->select('status')
            ->selectRaw('count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return [
            'total' => (clone $baseQuery)->count(),
            'pending' => (int) ($statusCounts[ProjectStatus::Pending->value] ?? 0),
            'active' => (int) ($statusCounts[ProjectStatus::Active->value] ?? 0),
            'completed' => (int) ($statusCounts[ProjectStatus::Completed->value] ?? 0),
            'cancelled' => (int) ($statusCounts[ProjectStatus::Cancelled->value] ?? 0),
        ];
    }

    #[Computed]
    public function overdueCount(): int
    {
        return $this->filteredQuery(includeOverdueFilter: false)
            ->overdue()
            ->count();
    }

    /**
     * @return Collection<int, Client>
     */
    #[Computed]
    public function clients(): Collection
    {
        return Client::query()->orderBy('name')->get();
    }

    /**
     * @return Collection<int, Location>
     */
    #[Computed]
    public function locations(): Collection
    {
        return Location::query()
            ->with('client')
            ->where('type', LocationType::Site)
            ->when(
                $this->client_id !== null,
                fn (Builder $query) => $query->where('client_id', $this->client_id),
            )
            ->orderBy('name')
            ->get();
    }

    /**
     * @return list<ProjectStatus>
     */
    public function statuses(): array
    {
        return ProjectStatus::cases();
    }

    /**
     * @return list<ProjectType>
     */
    public function projectTypes(): array
    {
        return ProjectType::cases();
    }

    public function activeFilterCount(): int
    {
        return collect([
            $this->q,
            $this->client_id,
            $this->location_id,
            $this->project_type,
            $this->status,
            $this->overdue ? '1' : '',
        ])
            ->filter(fn (mixed $value): bool => filled($value))
            ->count();
    }

    public function hasActiveFilters(): bool
    {
        return $this->activeFilterCount() > 0;
    }

    public function exportFilterSummary(): string
    {
        $parts = [];

        if (trim($this->q) !== '') {
            $parts[] = __('Pencarian').': '.trim($this->q);
        }
        if ($this->client_id !== '') {
            $parts[] = __('Client dipilih');
        }
        if ($this->location_id !== '') {
            $parts[] = __('Site dipilih');
        }
        if ($this->project_type !== '') {
            $parts[] = __('Jenis').': '.$this->project_type;
        }
        if ($this->status !== '') {
            $parts[] = __('Status').': '.$this->status;
        }
        if ($this->overdue) {
            $parts[] = __('Hanya proyek terlambat');
        }

        return $parts !== []
            ? implode(' · ', $parts)
            : __('Tidak ada filter tambahan (seluruh daftar proyek).');
    }

    #[Computed]
    public function exportUrl(): string
    {
        return route('admin.proyek.export', array_filter([
            'q' => trim($this->q) !== '' ? trim($this->q) : null,
            'client_id' => $this->client_id,
            'location_id' => $this->location_id,
            'project_type' => $this->project_type !== '' ? $this->project_type : null,
            'status' => $this->status !== '' ? $this->status : null,
            'overdue' => $this->overdue ? 1 : null,
        ], fn (mixed $value): bool => $value !== null));
    }

    public function render(): View
    {
        $this->syncProjectStatuses();

        return view('livewire.admin.project-directory');
    }

    private function refreshDirectory(): void
    {
        unset($this->projects, $this->metrics, $this->overdueCount);
        $this->resetPage();
    }

    private function normalizeFilterState(): void
    {
        $this->q = trim($this->q);

        if ($this->project_type !== '' && ProjectType::tryFrom($this->project_type) === null) {
            $this->project_type = '';
        }

        if ($this->status !== '' && ProjectStatus::tryFrom($this->status) === null) {
            $this->status = '';
        }
    }

    private function normalizeSortState(): void
    {
        if (! in_array($this->sortBy, self::SORTABLE_COLUMNS, true)) {
            $this->sortBy = 'created_at';
        }

        if (! in_array($this->sortDirection, ['asc', 'desc'], true)) {
            $this->sortDirection = 'desc';
        }
    }

    private function syncProjectStatuses(): void
    {
        $synced = [];

        foreach ($this->projects as $project) {
            $synced[$project->id] = $project->status->value;
        }

        $this->projectStatuses = $synced;
    }

    private function applySorting(Builder $query): Builder
    {
        $direction = $this->sortDirection === 'asc' ? 'asc' : 'desc';

        return match ($this->sortBy) {
            'name' => $query
                ->orderBy('projects.name', $direction)
                ->orderByDesc('projects.created_at')
                ->orderByDesc('projects.id'),
            'client' => $query
                ->orderBy(
                    Client::query()
                        ->select('name')
                        ->whereColumn('clients.id', 'projects.client_id')
                        ->limit(1),
                    $direction,
                )
                ->orderByDesc('projects.created_at')
                ->orderByDesc('projects.id'),
            'location' => $query
                ->orderBy(
                    Location::query()
                        ->select('name')
                        ->whereColumn('locations.id', 'projects.location_id')
                        ->limit(1),
                    $direction,
                )
                ->orderByDesc('projects.created_at')
                ->orderByDesc('projects.id'),
            'start_date' => $query
                ->orderByRaw('projects.start_date IS NULL ASC')
                ->orderBy('projects.start_date', $direction)
                ->orderByDesc('projects.created_at')
                ->orderByDesc('projects.id'),
            'status' => $query
                ->orderBy('projects.status', $direction)
                ->orderByDesc('projects.created_at')
                ->orderByDesc('projects.id'),
            default => $query
                ->orderBy('projects.created_at', $direction)
                ->orderByDesc('projects.id'),
        };
    }

    private function filteredQuery(bool $includeOverdueFilter = true): Builder
    {
        $q = trim($this->q);
        $clientId = $this->client_id;
        $locationId = $this->location_id;
        $status = $this->status;
        $projectType = $this->project_type;

        return Project::query()
            ->with(['client', 'location'])
            ->withCount('attendanceRecords')
            ->when($q !== '', fn (Builder $query) => $query->where(function (Builder $nested) use ($q): void {
                $nested->where('code', 'like', "%{$q}%")
                    ->orWhere('name', 'like', "%{$q}%");
            }))
            ->when($clientId !== null, fn (Builder $query) => $query->where('client_id', $clientId))
            ->when($locationId !== null, fn (Builder $query) => $query->where('location_id', $locationId))
            ->when($status !== '', fn (Builder $query) => $query->where('status', $status))
            ->when($projectType !== '', fn (Builder $query) => $query->where('project_type', $projectType))
            ->when($includeOverdueFilter && $this->overdue, fn (Builder $query) => $query->overdue());
    }
}
