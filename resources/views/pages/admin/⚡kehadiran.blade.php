<?php

use App\Actions\RecordAttendance;
use App\Actions\ReviewAttendanceFinding;
use Illuminate\Auth\Access\AuthorizationException;
use App\Data\Attendance\AttendanceFilterData;
use App\Enums\AttendanceFindingPriority;
use App\Enums\AttendanceFindingStatus;
use App\Enums\AttendanceType;
use App\Enums\LeaveRequestStatus;
use App\Enums\ProjectStatus;
use App\Enums\WorkType;
use App\Filters\AttendanceRecordFilter;
use App\Models\AttendanceFinding;
use App\Models\AttendanceRecord;
use App\Models\Client;
use App\Models\Employee;
use App\Models\Location;
use App\Models\Project;
use App\Models\User;
use App\Support\AttendanceDateFilter;
use App\Support\ExportRangeOptions;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Kehadiran Pegawai')] class extends Component {
    use WithPagination;

    public string $dateFrom = '';
    public string $dateTo = '';
    public string $employeeId = '';
    public string $clientId = '';
    public string $locationId = '';
    public string $projectId = '';
    public string $search = '';
    public string $attendanceType = '';
    public string $workType = '';
    public string $sortBy = 'recorded_at';
    public string $sortDirection = 'desc';
    public string $findingStatus = 'active';
    public string $findingRule = '';
    public string $findingPriority = '';
    public ?int $reviewingFindingId = null;
    public string $findingNote = '';
    public string $findingDismissReason = '';

    public function boot(): void
    {
        abort_unless(Auth::user()?->isManager(), 403);
    }

    public function mount(): void
    {
        $today = CarbonImmutable::now('Asia/Makassar')->toDateString();

        $this->dateFrom = $today;
        $this->dateTo = $today;
    }

    public function updated(string $property): void
    {
        if ($property === 'findingNote') {
            $this->resetValidation('findingNote');
        }

        if ($property === 'findingDismissReason') {
            $this->resetValidation('findingDismissReason');
        }

        unset($this->records, $this->notYetPresent, $this->findingsWorkspace);
        $this->resetPage();
        $this->resetPage('findingsPage');
    }

    public function sort(string $column): void
    {
        if (! in_array($column, ['recorded_at', 'employee', 'type', 'work_type'], true)) {
            return;
        }

        if ($this->sortBy === $column) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortBy = $column;
            $this->sortDirection = $column === 'recorded_at' ? 'desc' : 'asc';
        }

        $this->resetPage();
    }

    public function resetAdditionalFilters(): void
    {
        $today = CarbonImmutable::now('Asia/Makassar')->toDateString();

        $this->dateFrom = $today;
        $this->dateTo = $today;
        $this->search = '';
        $this->attendanceType = '';
        $this->workType = '';
        $this->employeeId = '';
        $this->clientId = '';
        $this->locationId = '';
        $this->projectId = '';
        $this->findingStatus = 'active';
        $this->findingRule = '';
        $this->findingPriority = '';
        $this->reviewingFindingId = null;
        $this->findingNote = '';
        $this->findingDismissReason = '';
        $this->resetValidation();
        unset($this->records, $this->notYetPresent, $this->findingsWorkspace);
        $this->resetPage();
        $this->resetPage('findingsPage');
    }

    /** @return Builder<AttendanceFinding> */
    private function findingBaseQuery(): Builder
    {
        [$from, $to] = $this->range();

        $query = AttendanceFinding::query()
            ->with(['employee.user', 'sessionAnchor.approvedCorrection']);

        if ($from !== '') {
            $query->where('context_date', '>=', $from);
        }

        if ($to !== '') {
            $query->where('context_date', '<=', $to);
        }

        if ($this->employeeId !== '' && ctype_digit($this->employeeId)) {
            $query->where('employee_id', (int) $this->employeeId);
        }

        if ($this->findingRule !== '') {
            $query->where('rule_key', $this->findingRule);
        }

        if ($this->findingPriority !== '') {
            $query->where('priority', $this->findingPriority);
        }

        return $query;
    }

    /**
     * Keep finding-query failures separate from the attendance activity query.
     *
     * @return array{items: LengthAwarePaginator, activeCount: int, ruleOptions: array<int, array{value: string, label: string}>, priorityOptions: array<int, array{value: string, label: string}>, failed: bool}
     */
    #[Computed]
    public function findingsWorkspace(): array
    {
        $priorityOptions = array_map(
            fn (AttendanceFindingPriority $priority): array => [
                'value' => $priority->value,
                'label' => $priority->label(),
            ],
            AttendanceFindingPriority::cases(),
        );

        try {
            $baseQuery = $this->findingBaseQuery();
            $ruleOptions = AttendanceFinding::query()
                ->select('rule_key')
                ->distinct()
                ->orderBy('rule_key')
                ->pluck('rule_key')
                ->map(fn (string $ruleKey): array => [
                    'value' => $ruleKey,
                    'label' => $ruleKey === 'open_session_threshold'
                        ? __('Sesi terbuka lebih dari :hours jam', ['hours' => config('attendance.open_session_threshold_hours', 12)])
                        : Str::headline($ruleKey),
                ])
                ->all();
            $activeCount = (clone $baseQuery)
                ->whereIn('status', [
                    AttendanceFindingStatus::Open->value,
                    AttendanceFindingStatus::InReview->value,
                ])
                ->count();

            $query = clone $baseQuery;

            if ($this->findingStatus === 'active') {
                $query->whereIn('status', [
                    AttendanceFindingStatus::Open->value,
                    AttendanceFindingStatus::InReview->value,
                ]);
            } elseif ($this->findingStatus !== 'all') {
                $status = AttendanceFindingStatus::tryFrom($this->findingStatus);

                if ($status === null) {
                    $query->whereRaw('1 = 0');
                } else {
                    $query->where('status', $status->value);
                }
            }

            return [
                'items' => $query
                    ->orderByDesc('last_detected_at')
                    ->orderByDesc('id')
                    ->paginate(8, ['*'], 'findingsPage'),
                'activeCount' => $activeCount,
                'ruleOptions' => $ruleOptions,
                'priorityOptions' => $priorityOptions,
                'failed' => false,
            ];
        } catch (\Throwable $exception) {
            report($exception);

            return [
                'items' => new LengthAwarePaginator([], 0, 8, 1, [
                    'path' => request()->url(),
                    'pageName' => 'findingsPage',
                ]),
                'activeCount' => 0,
                'ruleOptions' => [],
                'priorityOptions' => $priorityOptions,
                'failed' => true,
            ];
        }
    }

    public function startFindingReview(int $findingId): void
    {
        $finding = AttendanceFinding::query()->findOrFail($findingId);

        if ($finding->status === AttendanceFindingStatus::Open) {
            $actor = Auth::user();
            abort_unless($actor instanceof User, 403);

            try {
                app(ReviewAttendanceFinding::class)->start($finding, $actor);
                session()->flash('status', 'Temuan mulai ditinjau.');
            } catch (ValidationException $exception) {
                $this->addError('findingAction', $exception->errors()['finding'][0] ?? __('Status temuan telah berubah. Muat ulang panel dan coba lagi.'));
                unset($this->findingsWorkspace);

                return;
            } catch (AuthorizationException $exception) {
                throw $exception;
            } catch (\Throwable $exception) {
                report($exception);
                $this->addError('findingAction', __('Tinjauan temuan gagal dimulai. Coba lagi.'));
                unset($this->findingsWorkspace);

                return;
            }
        } elseif ($finding->status === AttendanceFindingStatus::InReview) {
            session()->flash('status', 'Tinjauan temuan dibuka.');
        } else {
            return;
        }

        $this->reviewingFindingId = $findingId;
        $this->findingNote = '';
        $this->findingDismissReason = '';
        $this->resetValidation();
        unset($this->findingsWorkspace);
    }

    public function resolveFinding(int $findingId): void
    {
        $finding = AttendanceFinding::query()->findOrFail($findingId);
        $actor = Auth::user();
        abort_unless($actor instanceof User, 403);

        try {
            app(ReviewAttendanceFinding::class)->resolve($finding, $actor, $this->findingNote);
        } catch (ValidationException $exception) {
            $errors = $exception->errors();

            if (isset($errors['note'][0])) {
                $this->addError('findingNote', $errors['note'][0]);
            } else {
                $this->addError('findingAction', $errors['finding'][0] ?? __('Temuan tidak dapat diselesaikan. Muat ulang panel dan coba lagi.'));
            }

            return;
        } catch (AuthorizationException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            report($exception);
            $this->addError('findingAction', __('Penyelesaian temuan gagal disimpan. Coba lagi.'));
            return;
        }

        $this->reviewingFindingId = null;
        $this->findingNote = '';
        $this->findingDismissReason = '';
        $this->resetValidation();
        unset($this->findingsWorkspace);
        session()->flash('status', 'Temuan berhasil diselesaikan.');
    }

    public function dismissFinding(int $findingId): void
    {
        $finding = AttendanceFinding::query()->findOrFail($findingId);
        $actor = Auth::user();
        abort_unless($actor instanceof User, 403);

        try {
            app(ReviewAttendanceFinding::class)->dismiss($finding, $actor, $this->findingDismissReason);
        } catch (ValidationException $exception) {
            $errors = $exception->errors();

            if (isset($errors['reason'][0])) {
                $this->addError('findingDismissReason', $errors['reason'][0]);
            } else {
                $this->addError('findingAction', $errors['finding'][0] ?? __('Temuan tidak dapat ditandai bukan masalah. Muat ulang panel dan coba lagi.'));
            }

            return;
        } catch (AuthorizationException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            report($exception);
            $this->addError('findingAction', __('Perubahan status temuan gagal disimpan. Coba lagi.'));
            return;
        }

        $this->reviewingFindingId = null;
        $this->findingNote = '';
        $this->findingDismissReason = '';
        $this->resetValidation();
        unset($this->findingsWorkspace);
        session()->flash('status', 'Temuan ditandai bukan masalah.');
    }

    public function cancelFindingReview(): void
    {
        $this->reviewingFindingId = null;
        $this->findingNote = '';
        $this->findingDismissReason = '';
        $this->resetValidation();
    }

    public function retryFindings(): void
    {
        unset($this->findingsWorkspace);
    }

    private function attendanceFilterData(): AttendanceFilterData
    {
        return AttendanceFilterData::fromArray([
            'from' => $this->dateFrom,
            'to' => $this->dateTo,
            'employee_id' => $this->employeeId,
            'client_id' => $this->clientId,
            'location_id' => $this->locationId,
            'project_id' => $this->projectId,
            'search' => $this->search,
            'attendance_type' => $this->attendanceType,
            'work_type' => $this->workType,
        ]);
    }

    /** @return array{0: string, 1: string} */
    private function range(): array
    {
        $filters = $this->attendanceFilterData();

        return [$filters->from ?? '', $filters->to ?? ''];
    }

    #[Computed]
    public function employees()
    {
        return Employee::query()->with('user:id,name')->get()
            ->sortBy(fn ($employee) => $employee->user->name)
            ->values();
    }

    #[Computed]
    public function filterOptions(): array
    {
        return [
            'clients' => Client::query()
                ->whereHas('projects', fn ($query) => $query->whereHas('attendanceRecords'))
                ->orderBy('name')->get(['id', 'code', 'name'])
                ->map(fn (Client $client) => ['id' => $client->id, 'label' => $client->code.' · '.$client->name])->all(),
            'locations' => Location::query()->whereHas('attendanceRecords')->orderBy('name')
                ->get(['id', 'name', 'is_active'])
                ->map(fn (Location $location) => [
                    'id' => $location->id,
                    'label' => $location->name.(! $location->is_active ? ' (Nonaktif)' : ''),
                ])->all(),
            'projects' => Project::query()->whereHas('attendanceRecords')->with('client:id,name')->orderBy('name')
                ->get(['id', 'client_id', 'code', 'name', 'status'])
                ->map(fn (Project $project) => [
                    'id' => $project->id,
                    'label' => $project->code.' · '.$project->name.' — '.$project->client?->name
                        .($project->status !== ProjectStatus::Active ? ' (Nonaktif)' : ''),
                ])->all(),
            'employees' => $this->employees->map(fn (Employee $employee) => [
                'id' => $employee->id, 'label' => $employee->user->name,
            ])->all(),
            'attendance_types' => collect(AttendanceType::cases())->map(fn (AttendanceType $type) => [
                'value' => $type->value, 'label' => $type->label(),
            ])->all(),
            'work_types' => collect(WorkType::cases())->map(fn (WorkType $type) => [
                'value' => $type->value, 'label' => $type->label(),
            ])->all(),
        ];
    }

    #[Computed]
    public function filterValues(): array
    {
        $today = CarbonImmutable::now('Asia/Makassar')->toDateString();

        return [
            'from' => $this->dateFrom === $today ? '' : $this->dateFrom,
            'to' => $this->dateTo === $today ? '' : $this->dateTo,
            'employee_id' => $this->employeeId,
            'client_id' => $this->clientId,
            'location_id' => $this->locationId,
            'project_id' => $this->projectId,
            'search' => $this->search,
            'attendance_type' => $this->attendanceType,
            'work_type' => $this->workType,
        ];
    }

    #[Computed]
    public function records()
    {
        $sortColumns = [
            'recorded_at' => "COALESCE((SELECT ac.requested_recorded_at FROM attendance_corrections ac WHERE ac.attendance_record_id = attendance_records.id AND ac.status = 'approved' ORDER BY ac.reviewed_at DESC LIMIT 1), attendance_records.recorded_at)",
            'employee' => 'sort_users.name',
            'type' => 'attendance_records.type',
            'work_type' => 'attendance_records.work_type',
        ];

        $query = AttendanceRecord::query()
            ->select('attendance_records.*')
            ->join('employees as sort_employees', 'sort_employees.id', '=', 'attendance_records.employee_id')
            ->join('users as sort_users', 'sort_users.id', '=', 'sort_employees.user_id')
            ->with(['employee.user', 'location', 'project', 'approvedCorrection', 'sessionAnchor.approvedCorrection']);

        (new AttendanceRecordFilter($this->attendanceFilterData()))->apply($query, 'Asia/Makassar');

        return $query
            ->orderByRaw(($sortColumns[$this->sortBy] ?? $sortColumns['recorded_at']).' '.($this->sortDirection === 'asc' ? 'asc' : 'desc'))
            ->orderByDesc('attendance_records.id')
            ->paginate(30);
    }

    #[Computed]
    public function notYetPresent()
    {
        [$from, $to] = $this->range();

        if ($from === '' || $from !== $to || $this->employeeId !== '' || $this->clientId !== '' || $this->locationId !== '' || $this->projectId !== '' || trim($this->search) !== '' || $this->attendanceType !== '' || $this->workType !== '') {
            return collect();
        }

        return Employee::query()
            ->with('user:id,name')
            ->whereHas('user', fn ($query) => $query->where('is_active', true))
            ->whereDoesntHave('attendanceRecords', fn ($query) => AttendanceDateFilter::applyInTimezone($query, $from, $from, 'Asia/Makassar'))
            ->whereDoesntHave('leaveRequests', fn ($query) => $query
                ->where('status', LeaveRequestStatus::Approved)
                ->whereDate('start_date', '<=', $from)
                ->whereDate('end_date', '>=', $from)
            )
            ->whereDoesntHave('dailyStatusCorrections', fn ($query) => $query->whereDate('attendance_date', $from))
            ->get()
            ->sortBy(fn ($employee) => $employee->user->name)
            ->values();
    }
    #[Computed]
    public function exportOptions(): array
    {
        $dateRange = AttendanceFilterData::fromArray(['from' => $this->dateFrom, 'to' => $this->dateTo]);

        return ExportRangeOptions::make(
            'admin.kehadiran.export',
            [
                'employee_id' => $this->employeeId,
                'client_id' => $this->clientId,
                'location_id' => $this->locationId,
                'project_id' => $this->projectId,
                'search' => $this->search,
                'attendance_type' => $this->attendanceType,
                'work_type' => $this->workType,
            ],
            subject: 'absensi seluruh pegawai',
            customFrom: $dateRange->from,
            customTo: $dateRange->to,
            customFallback: 'Tidak ada filter tanggal. Export mencakup bulan berjalan, dari awal bulan sampai hari ini.',
        );
    }

    #[Computed]
    public function exportFilterSummary(): string
    {
        $active = [];

        if ($this->employeeId !== '') {
            $active[] = 'Pegawai: '.($this->employees->firstWhere('id', (int) $this->employeeId)?->user?->name ?? 'ID '.$this->employeeId);
        }

        foreach ([
            'Client' => ['clients', $this->clientId],
            'Location' => ['locations', $this->locationId],
            'Project' => ['projects', $this->projectId],
        ] as $label => [$group, $id]) {
            if ($id !== '') {
                $active[] = $label.': '.(collect($this->filterOptions[$group])->firstWhere('id', (int) $id)['label'] ?? 'ID '.$id);
            }
        }

        if (trim($this->search) !== '') {
            $active[] = 'Pencarian: '.trim($this->search);
        }

        if ($this->attendanceType !== '') {
            $active[] = 'Jenis absensi: '.(AttendanceType::tryFrom($this->attendanceType)?->label() ?? $this->attendanceType);
        }

        if ($this->workType !== '') {
            $active[] = 'Jenis kerja: '.(WorkType::tryFrom($this->workType)?->label() ?? $this->workType);
        }

        return $active
            ? 'Filter tambahan aktif: '.implode(' · ', $active)
            : 'Filter tambahan: tidak ada; seluruh pegawai masuk dalam cakupan laporan.';
    }

}; ?>

<section class="w-full">
    <style>
        .attendance-mobile-list { display: none; }

        .attendance-desktop-table,
        .attendance-desktop-table [data-flux-table] {
            width: 100%;
            max-width: none;
        }

        .attendance-desktop-table table {
            width: 100%;
            table-layout: auto;
        }

        .attendance-desktop-table thead th:nth-child(1),
        .attendance-desktop-table tbody td:nth-child(1) { width: 13%; }
        .attendance-desktop-table thead th:nth-child(2),
        .attendance-desktop-table tbody td:nth-child(2) { width: 14%; }
        .attendance-desktop-table thead th:nth-child(3),
        .attendance-desktop-table tbody td:nth-child(3) { width: 11%; }
        .attendance-desktop-table thead th:nth-child(4),
        .attendance-desktop-table tbody td:nth-child(4) { width: 19%; }
        .attendance-desktop-table thead th:nth-child(5),
        .attendance-desktop-table tbody td:nth-child(5) { width: 27%; }
        .attendance-desktop-table thead th:nth-child(6),
        .attendance-desktop-table tbody td:nth-child(6) { width: 7%; }
        .attendance-desktop-table thead th:nth-child(7),
        .attendance-desktop-table tbody td:nth-child(7) { width: 9%; }

        @media (max-width: 767px) {
            .attendance-responsive-table .attendance-desktop-table { display: none; }
            .attendance-mobile-list { display: grid; }
        }
    </style>
    <x-ui.page>
        <x-admin.page-header :title="__('Kehadiran Pegawai')" />
        @if (session('status'))
            <div role="status" class="rounded-lg border border-sanmal-success/30 bg-sanmal-success/10 px-4 py-3 text-sm text-sanmal-success  ">
                {{ session('status') }}
            </div>
        @endif
        @error('drive_backup')
            <div role="alert" class="rounded-lg border border-sanmal-danger/30 bg-sanmal-danger/10 px-4 py-3 text-sm text-sanmal-danger  ">
                {{ $message }}
            </div>
        @enderror

        @php
            $records = $this->records;
            $notYetPresent = $this->notYetPresent;
            $employeeCount = $this->employees->count();
            $findingWorkspace = $this->findingsWorkspace;
            $findings = $findingWorkspace['items'];
            $activeFindingCount = $findingWorkspace['activeCount'];
            $shouldOpenFindingsPanel = $activeFindingCount > 0 || $findings->isNotEmpty() || $findingWorkspace['failed'];
            $reviewingFinding = $findings->getCollection()->firstWhere('id', $reviewingFindingId);
        @endphp

        <div class="grid grid-cols-3 gap-px overflow-hidden rounded-[var(--sanmal-dialect-radius)] border border-sanmal-border bg-sanmal-border">
            <div class="min-w-0 bg-sanmal-surface-card p-3 sm:p-4">
                <p class="text-xs leading-4 text-[var(--sanmal-text-secondary)] sm:text-sm">{{ __('Catatan') }}</p>
                <p class="mt-1 text-xl font-semibold tabular-nums font-mono text-[var(--sanmal-text-primary)] sm:text-2xl">{{ number_format($records->total()) }}</p>
            </div>
            <div class="min-w-0 bg-sanmal-surface-card p-3 sm:p-4">
                <p class="text-xs leading-4 text-[var(--sanmal-text-secondary)] sm:text-sm">{{ __('Belum hadir') }}</p>
                <p class="mt-1 text-xl font-semibold tabular-nums font-mono text-sanmal-warning sm:text-2xl">{{ number_format($notYetPresent->count()) }}</p>
            </div>
            <div class="min-w-0 bg-sanmal-surface-card p-3 sm:p-4">
                <p class="text-xs leading-4 text-[var(--sanmal-text-secondary)] sm:text-sm">{{ __('Pegawai aktif') }}</p>
                <p class="mt-1 text-xl font-semibold tabular-nums font-mono text-[var(--sanmal-text-primary)] sm:text-2xl">{{ number_format($employeeCount) }}</p>
            </div>
        </div>

        <x-admin.filter-panel collapsible padding="p-0" class="overflow-hidden">
            <div class="p-4 sm:p-5">
                <x-admin.attendance-filters
                    :filters="['date', 'client', 'location', 'project', 'employee', 'search', 'attendance_type', 'work_type']"
                    :values="$this->filterValues"
                    :options="$this->filterOptions"
                />

                <div class="mt-3 flex justify-end border-t border-sanmal-border pt-3 ">
                    <x-ui.button
                        size="sm"
                        type="button"
                        variant="outline"
                        class="w-full sm:w-auto"
                        icon="arrow-path"
                        wire:click="resetAdditionalFilters"
                    >
                        {{ __('Reset filter') }}
                    </x-ui.button>
                </div>
            </div>
        </x-admin.filter-panel>


        <x-ui.card padding="p-0" class="overflow-hidden" data-active-findings="{{ $findingWorkspace['failed'] ? 'unknown' : $activeFindingCount }}">
            <div x-data="{ open: {{ $shouldOpenFindingsPanel ? 'true' : 'false' }} }" wire:key="attendance-findings-panel-{{ $shouldOpenFindingsPanel ? 'active' : 'empty' }}">
                <div class="flex flex-col gap-3 border-b border-sanmal-border px-4 py-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <flux:heading size="lg">{{ __('Perlu Perhatian') }}</flux:heading>
                        <x-ui.badge color="amber" aria-live="polite" aria-atomic="true">{{ $findingWorkspace['failed'] ? '—' : number_format($activeFindingCount).' aktif' }}</x-ui.badge>
                    </div>
                    <p class="mt-1 text-sm text-[var(--sanmal-text-secondary)]">
                        {{ __('Temuan berbasis data absensi yang perlu diperiksa. Status ini bukan penilaian kebijakan kerja.') }}
                    </p>
                </div>

                    <button
                        type="button"
                        class="inline-flex min-h-9 items-center gap-2 rounded-md border border-sanmal-border px-3 text-sm font-medium text-[var(--sanmal-text-secondary)] transition-colors motion-reduce:transition-none hover:bg-sanmal-surface-secondary hover:text-[var(--sanmal-text-primary)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sanmal-brand-blue"
                        x-on:click="open = !open"
                        :aria-expanded="open.toString()"
                        aria-controls="attendance-findings-content"
                    >
                        <span x-text="open ? '{{ __('Lipat') }}' : '{{ __('Buka') }}'"></span>
                        <flux:icon name="chevron-down" class="size-4 transition-transform motion-reduce:transition-none" ::class="{ 'rotate-180': open }" />
                    </button>
                </div>

                <div id="attendance-findings-content" x-show="open" x-cloak class="mt-3">
                        <div class="grid gap-4 border-t border-sanmal-border bg-sanmal-surface-card px-4 py-4 sm:px-5">
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                <x-ui.select label="{{ __('Status temuan') }}" name="findingStatus" wire:model.live="findingStatus">
                                    <option value="active">{{ __('Aktif') }}</option>
                                    <option value="open">{{ __('Perlu ditinjau') }}</option>
                                    <option value="in_review">{{ __('Sedang ditinjau') }}</option>
                                    <option value="resolved">{{ __('Selesai') }}</option>
                                    <option value="dismissed">{{ __('Bukan masalah') }}</option>
                                    <option value="all">{{ __('Semua status') }}</option>
                                </x-ui.select>
                                <x-ui.select label="{{ __('Jenis temuan') }}" name="findingRule" wire:model.live="findingRule">
                                    <option value="">{{ __('Semua jenis') }}</option>
                                    @foreach ($findingWorkspace['ruleOptions'] as $ruleOption)
                                        <option value="{{ $ruleOption['value'] }}">{{ $ruleOption['label'] }}</option>
                                    @endforeach
                                </x-ui.select>
                                <x-ui.select label="{{ __('Prioritas') }}" name="findingPriority" wire:model.live="findingPriority">
                                    <option value="">{{ __('Semua prioritas') }}</option>
                                    @foreach ($findingWorkspace['priorityOptions'] as $priorityOption)
                                        <option value="{{ $priorityOption['value'] }}">{{ $priorityOption['label'] }}</option>
                                    @endforeach
                                </x-ui.select>
                            </div>

                            @error('findingAction')
                                <p role="alert" class="text-xs text-sanmal-danger-text">{{ $message }}</p>
                            @enderror

                            @if ($findingWorkspace['failed'])
                                <div role="alert" class="rounded-md border border-sanmal-danger/30 bg-sanmal-danger/10 px-3 py-3 text-sm text-sanmal-danger-text">
                                    <div class="flex flex-wrap items-center justify-between gap-3">
                                        <p>{{ __('Temuan tidak dapat dimuat saat ini. Aktivitas absensi tetap tersedia.') }}</p>
                                        <x-ui.button size="sm" variant="outline" wire:click="retryFindings" wire:loading.attr="disabled" wire:target="retryFindings">
                                            {{ __('Coba lagi') }}
                                        </x-ui.button>
                                    </div>
                                </div>
                            @elseif ($findings->isEmpty())
                                <div class="rounded-md border border-sanmal-border bg-sanmal-surface-primary px-4 py-5 text-center">
                                    <p class="text-sm font-medium text-[var(--sanmal-text-primary)]">
                                        {{ $findingStatus === 'active' ? __('Tidak ada temuan yang perlu ditinjau.') : __('Tidak ada temuan pada filter ini.') }}
                                    </p>
                                    <p class="mt-1 text-xs text-[var(--sanmal-text-muted)]">
                                        {{ __('Rentang tanggal dan pegawai mengikuti filter absensi di atas.') }}
                                    </p>
                                </div>
                            @else
                                <div class="attendance-finding-desktop hidden overflow-x-auto md:block">
                                    <table class="w-full border-collapse text-left text-sm">
                                        <thead class="border-b border-sanmal-border bg-sanmal-surface-secondary text-xs text-[var(--sanmal-text-secondary)]">
                                            <tr>
                                                <th scope="col" class="px-3 py-2 font-medium">{{ __('Pegawai') }}</th>
                                                <th scope="col" class="px-3 py-2 font-medium">{{ __('Temuan') }}</th>
                                                <th scope="col" class="px-3 py-2 font-medium">{{ __('Konteks sesi') }}</th>
                                                <th scope="col" class="px-3 py-2 font-medium">{{ __('Status') }}</th>
                                                <th scope="col" class="px-3 py-2 font-medium">{{ __('Deteksi terakhir') }}</th>
                                                <th scope="col" class="px-3 py-2 font-medium">{{ __('Aksi') }}</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-sanmal-border">
                                            @foreach ($findings as $finding)
                                                @php
                                                    $timezone = $finding->sessionAnchor->timezone ?: 'Asia/Makassar';
                                                    $effectiveClockIn = $finding->sessionAnchor->effectiveRecordedAtLocal();
                                                    $durationMinutes = max(0, intdiv(CarbonImmutable::now($timezone)->getTimestamp() - $effectiveClockIn->getTimestamp(), 60));
                                                    $durationLabel = intdiv($durationMinutes, 60).'j '.str_pad((string) ($durationMinutes % 60), 2, '0', STR_PAD_LEFT).'m';
                                                    $overtimeState = data_get($finding->snapshot, 'overtime.state');
                                                    $overtimeApproval = data_get($finding->snapshot, 'overtime.approval_status');
                                                    $overtimeStateLabel = $overtimeState ? (\App\Enums\OvertimeState::tryFrom($overtimeState)?->label() ?? $overtimeState) : null;
                                                    $overtimeApprovalLabel = $overtimeApproval ? (\App\Enums\OvertimeApprovalStatus::tryFrom($overtimeApproval)?->label() ?? $overtimeApproval) : null;
                                                    $statusColor = match ($finding->status) {
                                                        \App\Enums\AttendanceFindingStatus::Open => 'amber',
                                                        \App\Enums\AttendanceFindingStatus::InReview => 'blue',
                                                        \App\Enums\AttendanceFindingStatus::Resolved => 'green',
                                                        \App\Enums\AttendanceFindingStatus::Dismissed => 'zinc',
                                                    };
                                                    $ruleLabel = $finding->rule_key === 'open_session_threshold'
                                                        ? __('Sesi terbuka lebih dari :hours jam', ['hours' => data_get($finding->snapshot, 'threshold_hours', config('attendance.open_session_threshold_hours', 12))])
                                                        : $finding->rule_key;
                                                    $lastDetected = $finding->last_detected_at->copy()->setTimezone($timezone);
                                                @endphp
                                                <tr wire:key="attendance-finding-desktop-{{ $finding->id }}" data-finding-id="{{ $finding->id }}">
                                                    <td class="px-3 py-3 align-top">
                                                        <p class="font-medium text-[var(--sanmal-text-primary)]">{{ $finding->employee->user->name }}</p>
                                                        <p class="mt-1 text-xs text-[var(--sanmal-text-muted)]">{{ $finding->context_date->format('d M Y') }}</p>
                                                    </td>
                                                    <td class="px-3 py-3 align-top">
                                                        <p class="font-medium text-[var(--sanmal-text-primary)]">{{ $ruleLabel }}</p>
                                                        <x-ui.badge color="amber" class="mt-1">{{ $finding->priority->label() }}</x-ui.badge>
                                                    </td>
                                                    <td class="px-3 py-3 align-top">
                                                        <p class="text-xs text-[var(--sanmal-text-secondary)]">{{ __('Clock-in efektif') }}</p>
                                                        <p class="font-mono text-xs tabular-nums text-[var(--sanmal-text-primary)]">{{ $effectiveClockIn->format('d M Y · H:i T') }}</p>
                                                        <p class="mt-1 text-xs text-[var(--sanmal-text-secondary)]">{{ __('Durasi berjalan') }}: <span class="font-mono tabular-nums text-[var(--sanmal-text-primary)]">{{ $durationLabel }}</span></p>
                                                        @if ($overtimeStateLabel)
                                                            <p class="mt-1 text-xs text-[var(--sanmal-text-secondary)]">{{ __('Konteks lembur') }}: {{ $overtimeStateLabel }}@if ($overtimeApprovalLabel) · {{ $overtimeApprovalLabel }}@endif</p>
                                                        @else
                                                            <p class="mt-1 text-xs text-[var(--sanmal-text-muted)]">{{ __('Tidak ada konteks lembur pada saat deteksi.') }}</p>
                                                        @endif
                                                    </td>
                                                    <td class="px-3 py-3 align-top">
                                                        <x-ui.badge :color="$statusColor">{{ $finding->status->label() }}</x-ui.badge>
                                                    </td>
                                                    <td class="px-3 py-3 align-top">
                                                        <span class="font-mono text-xs tabular-nums">{{ $lastDetected->format('d M Y · H:i T') }}</span>
                                                    </td>
                                                    <td class="px-3 py-3 align-top">
                                                        @if (in_array($finding->status, [\App\Enums\AttendanceFindingStatus::Open, \App\Enums\AttendanceFindingStatus::InReview], true))
                                                            <x-ui.button size="xs" variant="outline" wire:click="startFindingReview({{ $finding->id }})" wire:loading.attr="disabled" wire:target="startFindingReview">
                                                                {{ $finding->status === \App\Enums\AttendanceFindingStatus::Open ? __('Tinjau') : __('Lanjutkan') }}
                                                            </x-ui.button>
                                                        @else
                                                            <span class="text-xs text-[var(--sanmal-text-muted)]">—</span>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>

                                <div class="attendance-finding-mobile-list grid gap-3 md:hidden">
                                    @foreach ($findings as $finding)
                                        @php
                                            $timezone = $finding->sessionAnchor->timezone ?: 'Asia/Makassar';
                                            $effectiveClockIn = $finding->sessionAnchor->effectiveRecordedAtLocal();
                                            $durationMinutes = max(0, intdiv(CarbonImmutable::now($timezone)->getTimestamp() - $effectiveClockIn->getTimestamp(), 60));
                                            $durationLabel = intdiv($durationMinutes, 60).'j '.str_pad((string) ($durationMinutes % 60), 2, '0', STR_PAD_LEFT).'m';
                                            $overtimeState = data_get($finding->snapshot, 'overtime.state');
                                            $overtimeApproval = data_get($finding->snapshot, 'overtime.approval_status');
                                            $overtimeStateLabel = $overtimeState ? (\App\Enums\OvertimeState::tryFrom($overtimeState)?->label() ?? $overtimeState) : null;
                                            $overtimeApprovalLabel = $overtimeApproval ? (\App\Enums\OvertimeApprovalStatus::tryFrom($overtimeApproval)?->label() ?? $overtimeApproval) : null;
                                            $statusColor = match ($finding->status) {
                                                \App\Enums\AttendanceFindingStatus::Open => 'amber',
                                                \App\Enums\AttendanceFindingStatus::InReview => 'blue',
                                                \App\Enums\AttendanceFindingStatus::Resolved => 'green',
                                                \App\Enums\AttendanceFindingStatus::Dismissed => 'zinc',
                                            };
                                            $ruleLabel = $finding->rule_key === 'open_session_threshold'
                                                ? __('Sesi terbuka lebih dari :hours jam', ['hours' => data_get($finding->snapshot, 'threshold_hours', config('attendance.open_session_threshold_hours', 12))])
                                                : $finding->rule_key;
                                            $lastDetected = $finding->last_detected_at->copy()->setTimezone($timezone);
                                        @endphp
                                        <article wire:key="attendance-finding-mobile-{{ $finding->id }}" data-finding-id="{{ $finding->id }}" class="grid gap-3 rounded-md border border-sanmal-border bg-sanmal-surface-primary p-3">
                                            <div class="flex items-start justify-between gap-3">
                                                <div class="min-w-0">
                                                    <p class="truncate text-sm font-semibold text-[var(--sanmal-text-primary)]">{{ $finding->employee->user->name }}</p>
                                                    <p class="mt-1 text-xs text-[var(--sanmal-text-muted)]">{{ $ruleLabel }} · {{ $finding->context_date->format('d M Y') }}</p>
                                                </div>
                                                <div class="flex shrink-0 flex-col items-end gap-1">
                                                    <x-ui.badge color="amber">{{ $finding->priority->label() }}</x-ui.badge>
                                                    <x-ui.badge :color="$statusColor">{{ $finding->status->label() }}</x-ui.badge>
                                                </div>
                                            </div>
                                            <div class="grid grid-cols-2 gap-3">
                                                <div>
                                                    <p class="text-xs text-[var(--sanmal-text-muted)]">{{ __('Clock-in efektif') }}</p>
                                                    <p class="mt-1 font-mono text-xs tabular-nums">{{ $effectiveClockIn->format('d M · H:i T') }}</p>
                                                </div>
                                                <div>
                                                    <p class="text-xs text-[var(--sanmal-text-muted)]">{{ __('Durasi berjalan') }}</p>
                                                    <p class="mt-1 font-mono text-xs font-semibold tabular-nums">{{ $durationLabel }}</p>
                                                </div>
                                            </div>
                                            <div class="text-xs text-[var(--sanmal-text-secondary)]">
                                                {{ __('Konteks lembur') }}:
                                                {{ $overtimeStateLabel ?: __('Tidak ditemukan saat deteksi') }}
                                                @if ($overtimeApprovalLabel) · {{ $overtimeApprovalLabel }}@endif
                                            </div>
                                            <div class="flex items-center justify-between gap-2 border-t border-sanmal-border pt-2">
                                                <span class="text-xs text-[var(--sanmal-text-muted)]">{{ __('Deteksi terakhir') }}: {{ $lastDetected->format('d M · H:i T') }}</span>
                                                @if (in_array($finding->status, [\App\Enums\AttendanceFindingStatus::Open, \App\Enums\AttendanceFindingStatus::InReview], true))
                                                    <x-ui.button size="xs" variant="outline" wire:click="startFindingReview({{ $finding->id }})" wire:loading.attr="disabled" wire:target="startFindingReview">
                                                        {{ $finding->status === \App\Enums\AttendanceFindingStatus::Open ? __('Tinjau') : __('Lanjutkan') }}
                                                    </x-ui.button>
                                                @endif
                                            </div>
                                        </article>
                                    @endforeach
                                </div>

                                @error('findingAction')
                                    <p role="alert" class="text-xs text-sanmal-danger-text">{{ $message }}</p>
                                @enderror

                                @if ($reviewingFinding)
                                    <div class="grid gap-3 rounded-md border border-sanmal-border bg-sanmal-surface-secondary p-4" wire:key="attendance-finding-review-{{ $reviewingFinding->id }}" wire:loading.attr="aria-busy" wire:target="resolveFinding,dismissFinding">
                                        <div>
                                            <p class="text-sm font-semibold text-[var(--sanmal-text-primary)]">{{ __('Tinjau temuan') }} · {{ $reviewingFinding->employee->user->name }}</p>
                                            <p class="mt-1 text-xs text-[var(--sanmal-text-secondary)]">{{ __('Catatan peninjauan disimpan pada audit log dan tidak mengubah bukti absensi.') }}</p>
                                        </div>
                                        <div class="grid gap-3 sm:grid-cols-2">
                                            <x-ui.textarea name="findingNote" label="{{ __('Catatan penyelesaian') }}" rows="3" resize="none" wire:model="findingNote" />
                                            <x-ui.textarea name="findingDismissReason" label="{{ __('Alasan jika bukan masalah') }}" rows="3" resize="none" wire:model="findingDismissReason" />
                                        </div>
                                        <div class="flex flex-wrap items-center justify-end gap-2">
                                            <p role="status" aria-live="polite" class="mr-auto min-h-5 text-xs text-[var(--sanmal-text-secondary)]" wire:loading wire:target="resolveFinding,dismissFinding">{{ __('Menyimpan hasil peninjauan…') }}</p>
                                            <x-ui.button size="sm" variant="outline" wire:click="cancelFindingReview" wire:loading.attr="disabled" wire:target="resolveFinding,dismissFinding">{{ __('Batal') }}</x-ui.button>
                                            <x-ui.button size="sm" variant="outline" wire:click="dismissFinding({{ $reviewingFinding->id }})" wire:loading.attr="disabled" wire:target="dismissFinding">{{ __('Tandai bukan masalah') }}</x-ui.button>
                                            <x-ui.button size="sm" variant="primary" wire:click="resolveFinding({{ $reviewingFinding->id }})" wire:loading.attr="disabled" wire:target="resolveFinding">{{ __('Selesaikan temuan') }}</x-ui.button>
                                        </div>
                                    </div>
                                @endif

                                <div class="border-t border-sanmal-border pt-3">
                                    {{ $findings->links() }}
                                </div>
                            @endif
                        </div>
                    </div>
            </div>
        </x-ui.card>

        <x-ui.card padding="p-0" class="overflow-hidden">
            <div class="flex flex-col gap-3 border-b border-sanmal-border px-4 py-4 sm:flex-row sm:items-center sm:justify-between ">
                <div>
                    <flux:heading size="lg">{{ __('Aktivitas terbaru') }}</flux:heading>
                    <p class="mt-1 text-sm text-[var(--sanmal-text-secondary)]">
                        {{ number_format($records->total()) }} {{ __('catatan absensi') }}
                        @if ($notYetPresent->isNotEmpty())
                            <span class="text-[var(--sanmal-text-muted)]">{{ __('dan :count pegawai belum memiliki catatan pada tanggal ini.', ['count' => number_format($notYetPresent->count())]) }}</span>
                        @endif
                    </p>
                </div>
                <x-ui.export-button
                    :options="$this->exportOptions"
                    :summary="$this->exportFilterSummary"
                    :confirm-title="__('Konfirmasi export rekap absensi')"
                    :warning="__('Export menggunakan satu baris per pegawai per tanggal. Tanggal tanpa event absensi tetap disertakan. Periksa kembali cakupan sebelum melanjutkan.')"
                />
            </div>
            <div id="attendance-records" data-record-count="{{ $records->total() }}" class="attendance-responsive-table p-3 sm:p-4 [&_thead]:sticky [&_thead]:top-0 [&_thead]:z-20 [&_thead]:bg-sanmal-surface-secondary">
                <div class="attendance-mobile-list gap-3">
                @forelse ($records as $record)
                    <article wire:key="attendance-mobile-{{ $record->id }}" class="flex gap-3 rounded-xl border border-sanmal-border bg-sanmal-surface-primary p-3 shadow-sm  ">
                        <div class="w-20 shrink-0">
                            @if ($record->selfie_path)
                                <x-ui.photo-preview
                                    :src="route('admin.attendance.selfie', $record)"
                                    :alt="__('Foto absensi :name', ['name' => $record->employee->user->name])"
                                    :title="__('Foto absensi')"
                                    :trigger-label="__('Buka foto absensi :name', ['name' => $record->employee->user->name])"
                                    :download-url="route('admin.attendance.selfie.download', $record)"
                                    :download-name="'absensi-'.$record->id.'.jpg'"
                                    class="block w-full"
                                >
                                    <img src="{{ route('admin.attendance.selfie', $record) }}" alt="" class="h-24 w-20 rounded-lg object-cover" />
                                </x-ui.photo-preview>
                            @else
                                <div class="flex h-24 w-20 items-center justify-center rounded-lg bg-sanmal-surface-secondary text-[var(--sanmal-text-muted)] ">
                                    <flux:icon name="user" class="size-7" />
                                </div>
                            @endif
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-[var(--sanmal-text-primary)]">{{ $record->employee->user->name }}</p>
                                    <p class="mt-1 text-xs tabular-nums text-[var(--sanmal-text-secondary)]">{{ $record->effectiveRecordedAtLocal()->format('d M Y · H:i T') }}</p>
                                </div>
                                <x-ui.badge :color="$record->type === AttendanceType::ClockIn ? 'green' : 'blue'">{{ $record->type->label() }}</x-ui.badge>
                            </div>
                            <p class="mt-2 text-xs text-[var(--sanmal-text-secondary)]">{{ $record->work_type->label() }}</p>
                            @if ($record->project_name_snapshot)
                                <p class="mt-1 truncate text-xs text-[var(--sanmal-text-muted)]">{{ $record->project_code_snapshot ? $record->project_code_snapshot.' · ' : '' }}{{ $record->project_name_snapshot }}</p>
                            @endif
                            <div class="mt-3 flex flex-wrap items-center justify-end gap-1.5">
                                @if (in_array($record->type, [AttendanceType::ClockIn, AttendanceType::ClockOut], true) && $record->employee->user_id !== auth()->id())
                                    <flux:modal.trigger :name="'attendance-correction-'.$record->id">
                                        <x-ui.button size="xs" variant="outline">{{ __('Koreksi') }}</x-ui.button>
                                    </flux:modal.trigger>
                                @endif
                                @if ($record->latitude !== null && $record->longitude !== null)
                                    <a href="https://www.google.com/maps?q={{ $record->latitude }},{{ $record->longitude }}" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-7 items-center justify-center rounded-md border border-sanmal-border px-2 text-xs font-medium text-sanmal-brand-blue  ">{{ __('Peta') }}</a>
                                @endif
                                <flux:modal.trigger :name="'attendance-detail-'.$record->id">
                                    <x-ui.button size="xs" variant="outline" icon="eye">{{ __('Detail') }}</x-ui.button>
                                </flux:modal.trigger>
                            </div>
                        </div>
                    </article>
                @empty
                    @if ($notYetPresent->isEmpty())
                        <x-admin.empty-state :message="__('Tidak ada catatan pada filter ini.')" />
                    @endif
                @endforelse
                @foreach ($notYetPresent as $employee)
                    <article wire:key="attendance-mobile-not-present-{{ $employee->id }}" class="flex gap-3 rounded-xl border border-sanmal-border bg-sanmal-surface-primary p-3  ">
                        <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-lg bg-sanmal-surface-secondary text-[var(--sanmal-text-muted)] ">
                            <flux:icon name="user" class="size-6" />
                        </div>
                        <div class="flex min-w-0 flex-1 items-center justify-between gap-2">
                            <p class="truncate text-sm font-semibold">{{ $employee->user->name }}</p>
                            <x-ui.badge color="amber">{{ __('Belum ada absensi') }}</x-ui.badge>
                        </div>
                    </article>
                @endforeach
                <div class="pt-1">{{ $records->links() }}</div>
            </div>
            <div class="attendance-desktop-table">
            <flux:table class="w-full" :paginate="$records" pagination:scroll-to="#attendance-records">
                    <flux:table.columns>
                        <flux:table.column sortable :sorted="$sortBy === 'recorded_at'" :direction="$sortDirection" wire:click="sort('recorded_at')" class="px-3 py-3 sm:py-2">{{ __('Waktu') }}</flux:table.column>
                        <flux:table.column sortable :sorted="$sortBy === 'employee'" :direction="$sortDirection" wire:click="sort('employee')" class="px-3 py-3 sm:py-2">{{ __('Pegawai') }}</flux:table.column>
                        <flux:table.column sortable :sorted="$sortBy === 'type'" :direction="$sortDirection" wire:click="sort('type')" class="px-3 py-3 sm:py-2">{{ __('Jenis') }}</flux:table.column>
                        <flux:table.column sortable :sorted="$sortBy === 'work_type'" :direction="$sortDirection" wire:click="sort('work_type')" class="px-3 py-3 sm:py-2">{{ __('Kerja') }}</flux:table.column>
                        <flux:table.column class="px-3 py-3 sm:py-2">{{ __('Lokasi GPS') }}</flux:table.column>
                        <flux:table.column class="px-3 py-3 sm:py-2" align="center">{{ __('Foto') }}</flux:table.column>
                        <flux:table.column class="px-3 py-3 sm:py-2">{{ __('Koreksi') }}</flux:table.column>
                    </flux:table.columns>
                    <flux:table.rows>
                        @forelse ($records as $record)
                            <flux:table.row :key="$record->id">
                                <flux:table.cell data-label="Waktu" class="whitespace-normal px-3 py-3 sm:py-2">
                                    <p class="font-medium text-[var(--sanmal-text-primary)]">{{ $record->effectiveRecordedAtLocal()->format('d M Y') }}</p>
                                    <p class="text-xs text-[var(--sanmal-text-secondary)]">{{ $record->effectiveRecordedAtLocal()->format('H:i T') }}</p>
                                    @if ($record->approvedCorrection)
                                        <p class="mt-1 text-xs text-[var(--sanmal-text-muted)]">{{ __('Asli:') }} {{ $record->recordedAtLocal()->format('d M, H:i T') }}</p>
                                    @endif
                                </flux:table.cell>
                                <flux:table.cell data-label="Pegawai" class="px-3 py-3 sm:py-2" title="{{ $record->employee->user->name }}">
                                    <span class="block truncate font-medium text-[var(--sanmal-text-primary)]">{{ $record->employee->user->name }}</span>
                                </flux:table.cell>
                                <flux:table.cell data-label="Jenis" class="px-3 py-3 sm:py-2">
                                    <x-ui.badge :color="$record->type === AttendanceType::ClockIn ? 'green' : 'blue'">
                                        {{ $record->type->label() }}
                                    </x-ui.badge>
                                </flux:table.cell>
                                <flux:table.cell data-label="Jenis kerja / Project" class="whitespace-normal px-3 py-3 sm:py-2">
                                    <p class="text-sm text-[var(--sanmal-text-primary)]">{{ $record->work_type->label() }}</p>
                                    @if ($record->project_name_snapshot)
                                        <div class="mt-1 max-w-full">
                                            <x-admin.attendance.project-snapshot-modal
                                                :modal-name="'attendance-project-'.$record->id"
                                                :project-code="$record->project_code_snapshot"
                                                :project-name="$record->project_name_snapshot"
                                                :client-code="$record->client_code_snapshot"
                                                :client-name="$record->client_name_snapshot"
                                                :location-name="$record->location_name_snapshot"
                                            />
                                        </div>
                                    @endif
                                </flux:table.cell>
                                <flux:table.cell data-label="Lokasi GPS" class="whitespace-normal px-3 py-3 sm:py-2">
                                    @if ($record->latitude !== null && $record->longitude !== null)
                                        <a href="https://www.google.com/maps?q={{ $record->latitude }},{{ $record->longitude }}" target="_blank" rel="noopener noreferrer" class="block break-words text-sm leading-5 text-sanmal-brand-blue underline decoration-sanmal-brand-blue/30 underline-offset-2 transition hover:decoration-current focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sanmal-brand-blue   ">
                                            <span class="sr-only">{{ __('Alamat tersimpan:') }}</span>
                                            {{ $record->address_snapshot ?: __('Buka lokasi di peta') }}
                                        </a>
                                    @else
                                        <span class="block break-words text-sm text-[var(--sanmal-text-muted)]">{{ $record->address_snapshot ?: '—' }}</span>
                                    @endif
                                </flux:table.cell>
                                <flux:table.cell data-label="Bukti foto" class="px-3 py-3 sm:py-2" align="center">
                                    @if ($record->selfie_path)
                                        <x-ui.photo-preview
                                            :src="route('admin.attendance.selfie', $record)"
                                            :alt="__('Foto absensi :name', ['name' => $record->employee->user->name])"
                                            :title="__('Foto absensi')"
                                            :trigger-label="__('Buka foto absensi :name', ['name' => $record->employee->user->name])"
                                            :download-url="route('admin.attendance.selfie.download', $record)"
                                            :download-name="'absensi-'.$record->id.'.jpg'"
                                            class="rounded-md"
                                        >
                                            <img src="{{ route('admin.attendance.selfie', $record) }}" alt="" class="size-10 rounded-md object-cover" />
                                        </x-ui.photo-preview>
                                    @else
                                        —
                                    @endif
                                </flux:table.cell>
                                <flux:table.cell data-label="Koreksi" class="px-3 py-3 sm:py-2">
                                    @if (in_array($record->type, [AttendanceType::ClockIn, AttendanceType::ClockOut], true) && $record->employee->user_id !== auth()->id())
                                        <flux:modal.trigger :name="'attendance-correction-'.$record->id">
                                            <x-ui.button type="button" size="sm" variant="outline">{{ __('Koreksi') }}</x-ui.button>
                                        </flux:modal.trigger>
                                    @else
                                        —
                                    @endif
                                </flux:table.cell>
                            </flux:table.row>
                        @empty
                            @if ($notYetPresent->isEmpty())
                                <flux:table.row>
                                    <flux:table.cell colspan="7" class="px-3 py-3 sm:py-2">
                                        <x-admin.empty-state :message="__('Tidak ada catatan pada filter ini.')" />
                                    </flux:table.cell>
                                </flux:table.row>
                            @endif
                        @endforelse

                        @foreach ($notYetPresent as $employee)
                            <flux:table.row :key="'not-present-'.$employee->id">
                                <flux:table.cell data-label="Waktu" class="whitespace-nowrap px-3 py-3 sm:py-2">—</flux:table.cell>
                                <flux:table.cell data-label="Pegawai" class="px-3 py-3 sm:py-2">{{ $employee->user->name }}</flux:table.cell>
                                <flux:table.cell data-label="Jenis" class="px-3 py-3 sm:py-2">
                                    <x-ui.badge color="amber">{{ __('Belum ada absensi') }}</x-ui.badge>
                                </flux:table.cell>
                                <flux:table.cell class="px-3 py-3 sm:py-2">—</flux:table.cell>
                                <flux:table.cell class="px-3 py-3 sm:py-2">—</flux:table.cell>
                                <flux:table.cell class="px-3 py-3 sm:py-2">—</flux:table.cell>
                                <flux:table.cell class="px-3 py-3 sm:py-2">—</flux:table.cell>
                            </flux:table.row>
                        @endforeach
                    </flux:table.rows>
                </flux:table>
            </div>
            @foreach ($records as $record)
                <flux:modal :name="'attendance-detail-'.$record->id" class="max-w-lg">
                    <div class="space-y-4">
                        <div>
                            <flux:heading size="lg">{{ __('Detail absensi') }}</flux:heading>
                            <flux:text class="mt-1">{{ $record->employee->user->name }} · {{ $record->type->label() }}</flux:text>
                        </div>
                        <dl class="grid gap-3 rounded-lg bg-sanmal-surface-secondary p-4 text-sm ">
                            <div>
                                <dt class="text-xs text-[var(--sanmal-text-muted)]">{{ __('Waktu efektif') }}</dt>
                                <dd class="mt-1 font-medium text-[var(--sanmal-text-primary)]">{{ $record->effectiveRecordedAtLocal()->format('d M Y · H:i T') }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-[var(--sanmal-text-muted)]">{{ __('Jenis kerja') }}</dt>
                                <dd class="mt-1 font-medium text-[var(--sanmal-text-primary)]">{{ $record->work_type->label() }}</dd>
                            </div>
                            @if ($record->project_name_snapshot)
                                <div>
                                    <dt class="text-xs text-[var(--sanmal-text-muted)]">{{ __('Proyek') }}</dt>
                                    <dd class="mt-1 font-medium text-[var(--sanmal-text-primary)]">{{ $record->project_code_snapshot ? $record->project_code_snapshot.' · ' : '' }}{{ $record->project_name_snapshot }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs text-[var(--sanmal-text-muted)]">{{ __('Client') }}</dt>
                                    <dd class="mt-1 font-medium text-[var(--sanmal-text-primary)]">{{ $record->client_code_snapshot ? $record->client_code_snapshot.' · ' : '' }}{{ $record->client_name_snapshot ?: '—' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs text-[var(--sanmal-text-muted)]">{{ __('Lokasi kerja') }}</dt>
                                    <dd class="mt-1 font-medium text-[var(--sanmal-text-primary)]">{{ $record->location_name_snapshot ?: '—' }}</dd>
                                </div>
                            @endif
                            <div>
                                <dt class="text-xs text-[var(--sanmal-text-muted)]">{{ __('Alamat GPS') }}</dt>
                                <dd class="mt-1 break-words font-medium text-[var(--sanmal-text-primary)]">{{ $record->address_snapshot ?: '—' }}</dd>
                            </div>
                            @if ($record->latitude !== null && $record->longitude !== null)
                                <div>
                                    <dt class="text-xs text-[var(--sanmal-text-muted)]">{{ __('Koordinat GPS') }}</dt>
                                    <dd class="mt-1 font-medium text-[var(--sanmal-text-primary)]">{{ $record->latitude }}, {{ $record->longitude }}</dd>
                                    <a href="https://www.google.com/maps?q={{ $record->latitude }},{{ $record->longitude }}" target="_blank" rel="noopener noreferrer" class="mt-1 inline-flex text-xs font-medium text-sanmal-brand-blue underline underline-offset-2 ">{{ __('Buka di Google Maps') }}</a>
                                </div>
                            @endif
                            @if ($record->approvedCorrection)
                                <div>
                                    <dt class="text-xs text-[var(--sanmal-text-muted)]">{{ __('Waktu asli') }}</dt>
                                    <dd class="mt-1 font-medium text-[var(--sanmal-text-primary)]">{{ $record->recordedAtLocal()->format('d M Y · H:i T') }}</dd>
                                </div>
                            @endif
                        </dl>
                        <div class="flex justify-end">
                            <flux:modal.close><x-ui.button size="sm" variant="outline">{{ __('Tutup') }}</x-ui.button></flux:modal.close>
                        </div>
                    </div>
                </flux:modal>
                @if (in_array($record->type, [AttendanceType::ClockIn, AttendanceType::ClockOut], true) && $record->employee->user_id !== auth()->id())
                    <flux:modal :name="'attendance-correction-'.$record->id" class="max-w-md">
                        <form method="POST" action="{{ route('admin.kehadiran.correct-timestamp', $record) }}" class="grid gap-4">
                            @csrf
                            <div>
                                <flux:heading size="lg">{{ __('Koreksi timestamp') }}</flux:heading>
                                <flux:text class="mt-1">{{ $record->employee->user->name }} · {{ $record->type->label() }}</flux:text>
                            </div>
                            <label class="grid gap-1 text-sm">
                                <span class="font-medium">{{ __('Waktu efektif') }}</span>
                                <input type="datetime-local" name="recorded_at_local" required value="{{ $record->effectiveRecordedAtLocal()->format('Y-m-d\\TH:i') }}" class="rounded-md border-sanmal-border bg-sanmal-surface-primary text-sm  ">
                            </label>
                            <label class="grid gap-1 text-sm">
                                <span class="font-medium">{{ __('Alasan wajib') }}</span>
                                <textarea name="reason" required minlength="5" maxlength="2000" rows="3" class="rounded-md border-sanmal-border bg-sanmal-surface-primary text-sm  "></textarea>
                            </label>
                            <p class="text-xs text-[var(--sanmal-text-muted)]">{{ __('Timestamp bukti asli tidak diubah; perubahan dicatat di audit log.') }}</p>
                            <div class="flex justify-end gap-2">
                                <flux:modal.close><x-ui.button type="button" variant="outline">{{ __('Batal') }}</x-ui.button></flux:modal.close>
                                <x-ui.button type="submit" variant="primary">{{ __('Simpan koreksi') }}</x-ui.button>
                            </div>
                        </form>
                    </flux:modal>
                @endif
            @endforeach
            </div>
        </x-ui.card>
    </x-ui.page>
</section>
