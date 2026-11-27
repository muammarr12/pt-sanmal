<?php

use App\Actions\Attendance\RecordAttendance;
use App\Actions\Attendance\ReviewAttendanceFinding;
use App\Data\Attendance\AttendanceFilterData;
use App\Enums\AttendanceFindingStatus;
use App\Enums\AttendanceType;
use App\Enums\LeaveRequestStatus;
use App\Enums\ProjectStatus;
use App\Enums\WorkType;
use App\Filters\Attendance\AttendanceRecordFilter;
use App\Models\AttendanceFinding;
use App\Models\AttendanceRecord;
use App\Models\Client;
use App\Models\Employee;
use App\Models\Location;
use App\Models\Project;
use App\Models\User;
use App\Support\Attendance\AttendanceDateFilter;
use App\Support\Reporting\ExportRangeOptions;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Kehadiran Pegawai')] class extends Component
{
    use WithPagination;

    #[Url]
    public string $dateFrom = '';

    #[Url]
    public string $dateTo = '';

    public string $employeeId = '';

    public string $clientId = '';

    public string $locationId = '';

    public string $projectId = '';

    public string $search = '';

    public string $attendanceType = '';

    public string $workType = '';

    public string $filterDateFrom = '';

    public string $filterDateTo = '';

    public string $filterEmployeeId = '';

    public string $filterClientId = '';

    public string $filterLocationId = '';

    public string $filterProjectId = '';

    public string $filterSearch = '';

    public string $filterAttendanceType = '';

    public string $filterWorkType = '';

    public string $sortBy = 'recorded_at';

    public string $sortDirection = 'desc';

    public ?int $reviewingFindingId = null;

    public bool $showFindingReviewModal = false;

    public string $findingNote = '';

    public string $findingDismissReason = '';

    public function boot(): void
    {
        abort_unless(Auth::user()?->isManager(), 403);
    }

    public function mount(): void
    {
        $today = CarbonImmutable::now('Asia/Makassar')->toDateString();

        if ($this->dateFrom === '' && $this->dateTo === '') {
            $this->dateFrom = $today;
            $this->dateTo = $today;
        }

        $this->syncDraftFiltersFromApplied();
    }

    public function applyFilters(): void
    {
        $validated = Validator::make(
            [
                'dateFrom' => $this->filterDateFrom === '' ? null : $this->filterDateFrom,
                'dateTo' => $this->filterDateTo === '' ? null : $this->filterDateTo,
            ],
            [
                'dateFrom' => ['present', 'nullable', 'date_format:Y-m-d'],
                'dateTo' => ['present', 'nullable', 'date_format:Y-m-d'],
            ],
        )->validate();

        if (filled($validated['dateFrom']) !== filled($validated['dateTo'])) {
            throw ValidationException::withMessages([
                'dateFrom' => __('Tanggal awal dan akhir harus dipilih bersama.'),
                'dateTo' => __('Tanggal awal dan akhir harus dipilih bersama.'),
            ]);
        }

        if (filled($validated['dateFrom']) && $validated['dateFrom'] > $validated['dateTo']) {
            [$validated['dateFrom'], $validated['dateTo']] = [$validated['dateTo'], $validated['dateFrom']];
        }

        $this->dateFrom = $validated['dateFrom'] ?? '';
        $this->dateTo = $validated['dateTo'] ?? '';
        $this->employeeId = $this->filterEmployeeId;
        $this->clientId = $this->filterClientId;
        $this->locationId = $this->filterLocationId;
        $this->projectId = $this->filterProjectId;
        $this->search = $this->filterSearch;
        $this->attendanceType = $this->filterAttendanceType;
        $this->workType = $this->filterWorkType;

        $this->syncDraftFiltersFromApplied();
        $this->resetValidation('dateFrom');
        $this->resetValidation('dateTo');

        $this->invalidateAttendanceResults();
    }

    private function syncDraftFiltersFromApplied(): void
    {
        $this->filterDateFrom = $this->dateFrom;
        $this->filterDateTo = $this->dateTo;
        $this->filterEmployeeId = $this->employeeId;
        $this->filterClientId = $this->clientId;
        $this->filterLocationId = $this->locationId;
        $this->filterProjectId = $this->projectId;
        $this->filterSearch = $this->search;
        $this->filterAttendanceType = $this->attendanceType;
        $this->filterWorkType = $this->workType;
    }

    private function invalidateAttendanceResults(): void
    {
        unset(
            $this->records,
            $this->notYetPresent,
            $this->findingsWorkspace,
            $this->presentEmployeeCount,
            $this->filterValues,
            $this->exportOptions,
            $this->exportFilterSummary,
        );

        $this->resetPage();
        $this->resetPage('findingsPage');
    }

    public function updated(string $property): void
    {
        if ($property === 'findingNote') {
            $this->resetValidation('findingNote');

            return;
        }

        if ($property === 'findingDismissReason') {
            $this->resetValidation('findingDismissReason');

            return;
        }

        if (! in_array($property, [
            'dateFrom',
            'dateTo',
            'employeeId',
            'clientId',
            'locationId',
            'projectId',
            'search',
            'attendanceType',
            'workType',
        ], true)) {
            return;
        }

        $this->syncDraftFiltersFromApplied();
        $this->invalidateAttendanceResults();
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
        $this->syncDraftFiltersFromApplied();
        $this->reviewingFindingId = null;
        $this->showFindingReviewModal = false;
        $this->findingNote = '';
        $this->findingDismissReason = '';
        $this->resetValidation();
        $this->invalidateAttendanceResults();
    }

    /** @return Builder<AttendanceFinding> */
    private function findingBaseQuery(): Builder
    {
        [$from, $to] = $this->range();

        $query = AttendanceFinding::query()
            ->with(['employee.user', 'sessionAnchor.approvedCorrection'])
            ->whereIn('status', [
                AttendanceFindingStatus::Open->value,
                AttendanceFindingStatus::InReview->value,
            ]);

        if ($from !== '') {
            $query->whereDate('context_date', '>=', $from);
        }

        if ($to !== '') {
            $query->whereDate('context_date', '<=', $to);
        }

        if ($this->employeeId !== '' && ctype_digit($this->employeeId)) {
            $query->where('employee_id', (int) $this->employeeId);
        }

        return $query;
    }

    /**
     * Return active findings matching the shared attendance date and employee scope.
     *
     * @return array{items: LengthAwarePaginator, activeCount: int, failed: bool}
     */
    #[Computed]
    public function findingsWorkspace(): array
    {
        try {
            $query = $this->findingBaseQuery();
            $activeCount = (clone $query)->count();

            return [
                'items' => $query
                    ->orderByDesc('last_detected_at')
                    ->orderByDesc('id')
                    ->paginate(8, ['*'], 'findingsPage'),
                'activeCount' => $activeCount,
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
        $this->showFindingReviewModal = true;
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
        $this->showFindingReviewModal = false;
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
        $this->showFindingReviewModal = false;
        $this->findingNote = '';
        $this->findingDismissReason = '';
        $this->resetValidation();
        unset($this->findingsWorkspace);
        session()->flash('status', 'Temuan ditandai bukan masalah.');
    }

    public function cancelFindingReview(): void
    {
        $this->reviewingFindingId = null;
        $this->showFindingReviewModal = false;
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
    public function presentEmployeeCount(): int
    {
        $query = AttendanceRecord::query();

        (new AttendanceRecordFilter($this->attendanceFilterData()))->apply($query, 'Asia/Makassar');

        return $query->distinct()->count('attendance_records.employee_id');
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
            return null;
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
            ? implode(' · ', $active)
            : 'Tidak ada filter tambahan (seluruh pegawai dalam cakupan).';
    }
}; ?>

<section class="w-full"
    x-data="{}"
    x-init="
        if (window.Echo) {
            window.Echo.private('attendance.*')
                .listen('.AttendanceRecorded', () => {
                    $wire.refresh();
                })
                .listen('.AttendanceCorrected', () => {
                    $wire.refresh();
                });

            window.Echo.private('overtime.*')
                .listen('.OvertimeApproved', () => {
                    $wire.refresh();
                });
        }
    "
>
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

        .attendance-desktop-table thead th {
            background-color: var(--color-sanmal-surface-secondary);
            color: var(--sanmal-text-primary);
            text-align: left;
            font-weight: 600;
        }

        .attendance-desktop-table tbody td {
            text-align: left;
            vertical-align: middle;
        }

        .attendance-desktop-table thead th:first-child,
        .attendance-desktop-table tbody td:first-child {
            padding-left: 1.25rem;
        }

        .attendance-desktop-table thead th:last-child,
        .attendance-desktop-table tbody td:last-child {
            padding-right: 1.25rem;
        }

        .dark .attendance-desktop-table thead th {
            background-color: var(--color-sanmal-surface-secondary-dark);
        }

        .attendance-desktop-table thead th button {
            justify-content: flex-start;
            width: 100%;
            color: inherit;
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

        @media (max-width: 1279px) {
            .attendance-responsive-table .attendance-desktop-table { display: none; }
            .attendance-mobile-list { display: grid; }
        }

        @media (min-width: 768px) and (max-width: 1023px) {
            .attendance-mobile-list { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }

        @media (min-width: 1024px) and (max-width: 1279px) {
            .attendance-mobile-list { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        }
    </style>
    <x-ui.page>
        <x-admin.page-header
            :title="__('Kehadiran Pegawai')"
            :description="__('Pantau aktivitas absensi pegawai, periksa temuan yang memerlukan peninjauan, dan kelola koreksi waktu kehadiran.')"
        />
        @if (session('status'))
            <div role="status" class="rounded-lg border border-sanmal-success/30 bg-sanmal-success/10 px-4 py-3 text-sm text-sanmal-success">
                {{ session('status') }}
            </div>
        @endif
        @error('drive_backup')
            <div role="alert" class="rounded-lg border border-sanmal-danger/30 bg-sanmal-danger/10 px-4 py-3 text-sm text-sanmal-danger">
                {{ $message }}
            </div>
        @enderror

        <x-admin.flash-message />

        @php
            $records = $this->records;
            $notYetPresent = $this->notYetPresent;
            $employeeCount = $this->employees->count();
            $findingWorkspace = $this->findingsWorkspace;
            $findings = $findingWorkspace['items'];
            $activeFindingCount = $findingWorkspace['activeCount'];
            $presentEmployeeCount = $this->presentEmployeeCount;
            $reviewingFinding = $reviewingFindingId
                ? AttendanceFinding::query()->with(['employee.user', 'sessionAnchor.approvedCorrection'])->find($reviewingFindingId)
                : null;
        @endphp

        <section aria-label="{{ __('Ringkasan kehadiran') }}" class="grid grid-cols-2 gap-2 sm:grid-cols-4 sm:gap-3">
            <x-ui.metric :label="__('Pegawai')" :value="number_format($employeeCount)" icon="users" tone="brand" hint="{{ __('Pegawai dalam cakupan filter') }}" />
            <x-ui.metric :label="__('Hadir')" :value="number_format($presentEmployeeCount)" icon="check-circle" tone="brand" data-present-employee-count="{{ $presentEmployeeCount }}" hint="{{ __('Hadir pada tanggal terpilih') }}" />
            <x-ui.metric :label="__('Perlu ditinjau')" :value="$findingWorkspace['failed'] ? '—' : number_format($activeFindingCount)" icon="exclamation-triangle" tone="warning" data-active-findings="{{ $findingWorkspace['failed'] ? 'unknown' : $activeFindingCount }}" hint="{{ __('Temuan aktif yang perlu diperiksa') }}" />
            <x-ui.metric :label="__('Belum ada')" :value="$notYetPresent === null ? '—' : number_format($notYetPresent->count())" icon="clock" :tone="$notYetPresent === null || $notYetPresent->isEmpty() ? 'brand' : 'warning'" data-not-yet-present-count="{{ $notYetPresent === null ? 'unavailable' : $notYetPresent->count() }}" hint="{{ __('Belum ada catatan pada tanggal terpilih') }}" />
        </section>

        @php
            $activeFilterCount = collect($this->filterValues)->filter(fn ($value) => filled($value))->count();
            $activeFilterSummary = $activeFilterCount.' aktif';
        @endphp
        <x-admin.filter-panel
            :collapsible="true"
            title="Filter absensi"
            :summary="$activeFilterSummary"
            class="w-full min-w-0"
        >
            <x-slot:mobile-actions>
                <x-ui.export-button
                    :options="$this->exportOptions"
                    :summary="$this->exportFilterSummary"
                    :confirm-title="__('Konfirmasi export log kehadiran')"
                    :sheets="['Kehadiran']"
                    evidence-sheet="BuktiLapangan"
                    :sheet-note="__('Hanya memuat tanggal yang memiliki catatan absensi; hari tanpa catatan dilewati.')"
                    modal-id="attendance-export-mobile"
                    :allow-photo-toggle="true"
                    :allow-async="true"
                    :default-include-photos="false"
                    class="!w-auto shrink-0"
                />
            </x-slot:mobile-actions>
            <form wire:submit="applyFilters" class="grid min-w-0 gap-3">
                <x-admin.attendance-filters
                    :draft-date-from="$this->filterDateFrom"
                    :draft-date-to="$this->filterDateTo"
                    :filters="['date', 'client', 'location', 'project', 'employee', 'search', 'attendance_type', 'work_type']"
                    :values="$this->filterValues"
                    :options="$this->filterOptions"
                    grid-class="md:grid-cols-2 xl:grid-cols-4"
                >
                    <div class="flex flex-col-reverse justify-end gap-3 sm:flex-row">
                        <x-ui.button
                            size="sm"
                            type="button"
                            variant="outline"
                            class="w-full sm:w-auto"
                            icon="arrow-path"
                            wire:click="resetAdditionalFilters"
                            wire:loading.attr="disabled"
                            wire:target="resetAdditionalFilters,applyFilters"
                        >
                            {{ __('Reset filter') }}
                        </x-ui.button>
                        <x-ui.button
                            size="sm"
                            type="submit"
                            variant="primary"
                            class="w-full sm:w-auto"
                            wire:loading.attr="disabled"
                            wire:target="applyFilters"
                        >
                            {{ __('Terapkan Filter') }}
                        </x-ui.button>
                    </div>
                </x-admin.attendance-filters>
            </form>
        </x-admin.filter-panel>

        @if ($findingWorkspace['failed'])
            <div role="alert" class="rounded-lg border border-sanmal-danger/30 bg-sanmal-danger/10 px-4 py-3 text-sm text-sanmal-danger-text">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <p>{{ __('Temuan tidak dapat dimuat saat ini. Aktivitas absensi tetap tersedia.') }}</p>
                    <x-ui.button size="sm" variant="outline" wire:click="retryFindings" wire:loading.attr="disabled" wire:target="retryFindings">
                        {{ __('Coba lagi') }}
                    </x-ui.button>
                </div>
            </div>
        @elseif ($activeFindingCount > 0)
            <section class="grid gap-4" data-attendance-findings-section data-active-findings="{{ $activeFindingCount }}">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <flux:heading size="lg">{{ __('Perlu ditinjau') }}</flux:heading>
                            <x-ui.badge color="warning" icon="exclamation-triangle" aria-live="polite" aria-atomic="true">{{ number_format($activeFindingCount) }}</x-ui.badge>
                        </div>
                        <p class="mt-1 text-sm text-[var(--sanmal-text-secondary)]">
                            {{ __('Temuan aktif yang perlu diperiksa. Status ini bukan penilaian kebijakan kerja.') }}
                        </p>
                    </div>
                </div>

                @error('findingAction')
                    <p role="alert" class="text-xs text-sanmal-danger-text">{{ $message }}</p>
                @enderror

                <div class="attendance-finding-cards grid grid-cols-1 gap-3 md:grid-cols-2">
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
                            $ruleLabel = $finding->rule_key === 'open_session_threshold'
                                ? __('Sesi terbuka lebih dari :hours jam', ['hours' => data_get($finding->snapshot, 'threshold_hours', config('attendance.open_session_threshold_hours', 12))])
                                : $finding->rule_key;
                            $lastDetected = $finding->last_detected_at->copy()->setTimezone($timezone);
                        @endphp
                        <article wire:key="attendance-finding-card-{{ $finding->id }}" data-finding-id="{{ $finding->id }}" class="grid min-w-0 gap-3 rounded-md border border-sanmal-border bg-sanmal-surface-primary p-3 sm:p-4">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="break-words text-sm font-semibold text-[var(--sanmal-text-primary)]">{{ $finding->employee->user->name }}</p>
                                    <p class="mt-1 text-xs text-[var(--sanmal-text-muted)]">{{ $finding->context_date->format('d M Y') }}</p>
                                </div>
                                <div class="flex shrink-0 flex-col items-end gap-1">
                                    <x-ui.badge color="warning" icon="exclamation-triangle">{{ $finding->priority->label() }}</x-ui.badge>
                                    <x-ui.status-badge :status="$finding->status" />
                                </div>
                            </div>

                            <div>
                                <p class="text-sm font-medium text-[var(--sanmal-text-primary)]">{{ $ruleLabel }}</p>
                                <p class="mt-1 text-xs text-[var(--sanmal-text-secondary)]">{{ __('Clock-in efektif') }}: <span class="sanmal-numeric">{{ $effectiveClockIn->format('d M Y · H:i T') }}</span></p>
                            </div>

                            <div class="grid grid-cols-2 gap-3 border-t border-sanmal-border pt-3">
                                <div class="min-w-0">
                                    <p class="text-xs text-[var(--sanmal-text-muted)]">{{ __('Durasi berjalan') }}</p>
                                    <p class="mt-1 sanmal-numeric text-sm font-semibold text-[var(--sanmal-text-primary)]">{{ $durationLabel }}</p>
                                </div>
                                <div class="min-w-0">
                                    <p class="text-xs text-[var(--sanmal-text-muted)]">{{ __('Deteksi terakhir') }}</p>
                                    <p class="mt-1 sanmal-numeric text-xs text-[var(--sanmal-text-primary)]">{{ $lastDetected->format('d M Y · H:i T') }}</p>
                                </div>
                                <div class="col-span-2 min-w-0">
                                    <p class="text-xs text-[var(--sanmal-text-muted)]">{{ __('Konteks lembur') }}</p>
                                    <p class="mt-1 text-xs text-[var(--sanmal-text-secondary)]">
                                        {{ $overtimeStateLabel ?: __('Tidak ada konteks lembur pada saat deteksi.') }}
                                        @if ($overtimeApprovalLabel) · {{ $overtimeApprovalLabel }}@endif
                                    </p>
                                </div>
                            </div>

                            <div class="flex justify-end border-t border-sanmal-border pt-3">
                                <x-ui.button size="sm" variant="outline" wire:click="startFindingReview({{ $finding->id }})" wire:loading.attr="disabled" wire:target="startFindingReview">
                                    {{ $finding->status === \App\Enums\AttendanceFindingStatus::Open ? __('Tinjau') : __('Lanjutkan') }}
                                </x-ui.button>
                            </div>
                        </article>
                    @endforeach
                </div>

                @if ($findings->hasPages())
                    {{ $findings->links('livewire::tailwind', ['variant' => 'minimal']) }}
                @endif
            </section>
        @endif

        @if ($reviewingFinding)
            <div x-data="{ reviewOpen: $wire.entangle('showFindingReviewModal').live }">
                <x-ui.modal
                    id="attendance-finding-review"
                    :title="__('Tinjau temuan')"
                    model="reviewOpen"
                    max-width="max-w-2xl"
                >
                    <div class="grid gap-4" wire:key="attendance-finding-review-{{ $reviewingFinding->id }}">
                        <div>
                            <p class="text-sm font-semibold text-[var(--sanmal-text-primary)]">{{ $reviewingFinding->employee->user->name }}</p>
                            <p class="mt-1 text-xs text-[var(--sanmal-text-secondary)]">{{ $reviewingFinding->context_date->format('d M Y') }} · {{ __('Catatan peninjauan disimpan pada audit log dan tidak mengubah bukti absensi.') }}</p>
                            @php
                                $reviewClockIn = $reviewingFinding->sessionAnchor->effectiveRecordedAtLocal();
                                $reviewRuleLabel = $reviewingFinding->rule_key === 'open_session_threshold'
                                    ? __('Sesi terbuka lebih dari :hours jam', ['hours' => data_get($reviewingFinding->snapshot, 'threshold_hours', config('attendance.open_session_threshold_hours', 12))])
                                    : $reviewingFinding->rule_key;
                            @endphp
                            <p class="mt-2 text-sm font-medium text-[var(--sanmal-text-primary)]">{{ $reviewRuleLabel }}</p>
                            <p class="mt-1 text-xs text-[var(--sanmal-text-secondary)]">{{ __('Clock-in efektif') }}: <span class="sanmal-numeric">{{ $reviewClockIn->format('d M Y · H:i T') }}</span></p>
                        </div>

                        @error('findingAction')
                            <p role="alert" class="text-xs text-sanmal-danger-text">{{ $message }}</p>
                        @enderror

                        <div class="grid gap-3 sm:grid-cols-2">
                            <x-ui.textarea name="findingNote" label="{{ __('Catatan penyelesaian') }}" rows="3" resize="none" wire:model="findingNote" />
                            <x-ui.textarea name="findingDismissReason" label="{{ __('Alasan jika bukan masalah') }}" rows="3" resize="none" maxlength="255" wire:model="findingDismissReason" />
                        </div>
                    </div>

                    <x-slot:actions>
                        <p role="status" aria-live="polite" class="mr-auto min-h-5 text-xs text-[var(--sanmal-text-secondary)]" wire:loading wire:target="resolveFinding,dismissFinding">{{ __('Menyimpan hasil peninjauan…') }}</p>
                        <x-ui.button size="sm" variant="outline" wire:click="cancelFindingReview" wire:loading.attr="disabled" wire:target="resolveFinding,dismissFinding">{{ __('Batal') }}</x-ui.button>
                        <x-ui.button size="sm" variant="outline" wire:click="dismissFinding({{ $reviewingFinding->id }})" wire:loading.attr="disabled" wire:target="dismissFinding">{{ __('Tandai bukan masalah') }}</x-ui.button>
                        <x-ui.button size="sm" variant="primary" wire:click="resolveFinding({{ $reviewingFinding->id }})" wire:loading.attr="disabled" wire:target="resolveFinding">{{ __('Selesaikan temuan') }}</x-ui.button>
                    </x-slot:actions>
                </x-ui.modal>
            </div>
        @endif

        <x-ui.card padding="p-0" class="overflow-hidden">
            <div class="flex flex-col gap-3 border-b border-sanmal-border px-4 py-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <flux:heading size="lg" class="attendance-activity-heading text-sanmal-text-primary">{{ __('Aktivitas terbaru') }}</flux:heading>
                    <p class="mt-1 text-sm text-[var(--sanmal-text-secondary)]">
                        {{ number_format($records->total()) }} {{ __('catatan absensi') }}
                        @if ($notYetPresent?->isNotEmpty())
                            <span class="text-[var(--sanmal-text-muted)]">{{ __('dan :count pegawai belum memiliki catatan pada tanggal ini.', ['count' => number_format($notYetPresent->count())]) }}</span>
                        @endif
                    </p>
                </div>
                <x-ui.export-button
                    :options="$this->exportOptions"
                    :summary="$this->exportFilterSummary"
                    :confirm-title="__('Konfirmasi export log kehadiran')"
                    :sheets="['Kehadiran']"
                    evidence-sheet="BuktiLapangan"
                    :sheet-note="__('Hanya memuat tanggal yang memiliki catatan absensi; hari tanpa catatan dilewati.')"
                    modal-id="attendance-export-desktop"
                    :allow-photo-toggle="true"
                    :allow-async="true"
                    :default-include-photos="false"
                    class="hidden md:block"
                />
            </div>
            <div id="attendance-records" data-record-count="{{ $records->total() }}" data-test="attendance-table-container" class="attendance-responsive-table p-3 sm:p-4 [&_thead]:sticky [&_thead]:top-0 [&_thead]:z-20 [&_thead]:bg-sanmal-surface-secondary">
                <div class="attendance-mobile-list gap-3">
                    @forelse ($records as $record)
                        <x-ui.card
                            as="article"
                            wire:key="attendance-mobile-{{ $record->id }}"
                            padding="p-3 sm:p-4"
                            class="grid content-start min-w-0 gap-3 rounded-lg shadow-sanmal-card dark:shadow-none"
                        >
                            <div class="flex min-w-0 gap-3">
                                <div class="w-16 shrink-0">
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
                                            <img src="{{ route('admin.attendance.selfie', $record) }}" alt="" class="h-20 w-16 rounded-lg object-cover" />
                                        </x-ui.photo-preview>
                                    @else
                                        <div class="flex h-20 w-16 items-center justify-center rounded-lg bg-sanmal-surface-secondary text-[var(--sanmal-text-muted)]">
                                            <flux:icon name="user" class="size-6" />
                                        </div>
                                    @endif
                                </div>

                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-start gap-x-2 gap-y-1">
                                        <p class="min-w-0 flex-1 break-words text-sm font-semibold leading-5 text-[var(--sanmal-text-primary)]">{{ $record->employee->user->name }}</p>
                                        <x-ui.badge color="neutral" :icon="$record->type === AttendanceType::ClockIn ? 'arrow-right' : 'arrow-left'" size="sm">
                                            {{ $record->type->label() }}
                                        </x-ui.badge>
                                    </div>
                                    <p class="mt-1 text-xs sanmal-numeric text-[var(--sanmal-text-secondary)]">
                                        {{ $record->effectiveRecordedAtLocal()->format('d M Y · H:i T') }}
                                    </p>
                                    <p class="mt-2 text-xs font-medium text-[var(--sanmal-text-secondary)]">{{ $record->work_type->label() }}</p>
                                    @if ($record->project_name_snapshot)
                                        <p class="mt-1 line-clamp-2 break-words text-xs leading-5 text-[var(--sanmal-text-muted)]">
                                            {{ $record->project_code_snapshot ? $record->project_code_snapshot.' · ' : '' }}{{ $record->project_name_snapshot }}
                                        </p>
                                    @endif
                                </div>
                            </div>

                            <div class="grid grid-cols-2 items-start gap-2" data-test="attendance-row-actions">
                                @if (in_array($record->type, [AttendanceType::ClockIn, AttendanceType::ClockOut], true) && $record->employee->user_id !== auth()->id())
                                    <div class="col-span-2 w-full self-start">
                                        <flux:modal.trigger :name="'attendance-correction-'.$record->id">
                                            <x-ui.button size="sm" variant="outline" icon="clock" class="min-h-10 w-full justify-center whitespace-nowrap">
                                                {{ __('Koreksi waktu') }}
                                            </x-ui.button>
                                        </flux:modal.trigger>
                                    </div>
                                @endif

                                @if ($record->latitude !== null && $record->longitude !== null)
                                    <a
                                        href="https://www.google.com/maps?q={{ $record->latitude }},{{ $record->longitude }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="inline-flex min-h-10 w-full self-start items-center justify-center rounded-md border border-sanmal-border bg-sanmal-surface-primary px-2.5 text-xs font-medium text-sanmal-link transition-colors hover:bg-sanmal-surface-secondary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)]"
                                    >
                                        {{ __('Peta') }}
                                    </a>
                                @endif

                                <div class="w-full self-start {{ $record->latitude !== null && $record->longitude !== null ? '' : 'col-span-2' }}">
                                    <flux:modal.trigger :name="'attendance-detail-'.$record->id">
                                        <x-ui.button size="xs" variant="outline" icon="eye" class="min-h-10 w-full justify-center px-2.5 text-xs">
                                            {{ __('Detail') }}
                                        </x-ui.button>
                                    </flux:modal.trigger>
                                </div>
                            </div>
                        </x-ui.card>
                    @empty
                        @if ($notYetPresent === null || $notYetPresent->isEmpty())
                            <x-admin.empty-state :message="__('Tidak ada catatan pada filter ini.')" />
                        @endif
                    @endforelse

                    @foreach (($notYetPresent ?? collect()) as $employee)
                        <x-ui.card
                            as="article"
                            wire:key="attendance-mobile-not-present-{{ $employee->id }}"
                            padding="p-3 sm:p-4"
                            class="flex min-w-0 items-center gap-3 rounded-lg shadow-sanmal-card dark:shadow-none"
                        >
                            <div class="flex size-16 shrink-0 items-center justify-center rounded-lg bg-sanmal-surface-secondary text-[var(--sanmal-text-muted)]">
                                <flux:icon name="user" class="size-6" />
                            </div>
                            <div class="flex min-w-0 flex-1 flex-wrap items-center justify-between gap-2">
                                <p class="min-w-0 break-words text-sm font-semibold text-[var(--sanmal-text-primary)]">{{ $employee->user->name }}</p>
                                <x-ui.badge color="neutral" icon="calendar">{{ __('Belum absen') }}</x-ui.badge>
                            </div>
                        </x-ui.card>
                    @endforeach

                    <div class="col-span-full pt-2">
                        {{ $records->links('livewire::tailwind', ['variant' => 'minimal']) }}
                    </div>
                </div>
            <div class="attendance-desktop-table">
            <flux:table class="w-full">
                    <flux:table.columns>
                        <flux:table.column sortable :sorted="$sortBy === 'recorded_at'" :direction="$sortDirection" wire:click="sort('recorded_at')" align="start" class="attendance-table-heading bg-sanmal-surface-secondary px-3 py-3 text-left dark:bg-sanmal-surface-secondary-dark text-[var(--sanmal-text-primary)] font-semibold sm:py-2">{{ __('Waktu') }}</flux:table.column>
                        <flux:table.column sortable :sorted="$sortBy === 'employee'" :direction="$sortDirection" wire:click="sort('employee')" align="start" class="attendance-table-heading bg-sanmal-surface-secondary px-3 py-3 text-left dark:bg-sanmal-surface-secondary-dark text-[var(--sanmal-text-primary)] font-semibold sm:py-2">{{ __('Pegawai') }}</flux:table.column>
                        <flux:table.column sortable :sorted="$sortBy === 'type'" :direction="$sortDirection" wire:click="sort('type')" align="start" class="attendance-table-heading bg-sanmal-surface-secondary px-3 py-3 text-left dark:bg-sanmal-surface-secondary-dark text-[var(--sanmal-text-primary)] font-semibold sm:py-2">{{ __('Jenis') }}</flux:table.column>
                        <flux:table.column sortable :sorted="$sortBy === 'work_type'" :direction="$sortDirection" wire:click="sort('work_type')" align="start" class="attendance-table-heading bg-sanmal-surface-secondary px-3 py-3 text-left dark:bg-sanmal-surface-secondary-dark text-[var(--sanmal-text-primary)] font-semibold sm:py-2">{{ __('Kerja') }}</flux:table.column>
                        <flux:table.column align="start" class="attendance-table-heading bg-sanmal-surface-secondary px-3 py-3 text-left dark:bg-sanmal-surface-secondary-dark text-[var(--sanmal-text-primary)] font-semibold sm:py-2">{{ __('Lokasi GPS') }}</flux:table.column>
                        <flux:table.column align="start" class="attendance-table-heading bg-sanmal-surface-secondary px-3 py-3 text-left dark:bg-sanmal-surface-secondary-dark text-[var(--sanmal-text-primary)] font-semibold sm:py-2">{{ __('Foto') }}</flux:table.column>
                        <flux:table.column align="start" class="attendance-table-heading bg-sanmal-surface-secondary px-3 py-3 text-left dark:bg-sanmal-surface-secondary-dark text-[var(--sanmal-text-primary)] font-semibold sm:py-2">{{ __('Koreksi waktu') }}</flux:table.column>
                    </flux:table.columns>
                    <flux:table.rows>
                        @forelse ($records as $record)
                            <flux:table.row :key="$record->id" class="transition-colors duration-150 hover:bg-sanmal-surface-secondary/60 dark:hover:bg-sanmal-surface-elevated-dark/60">
                                <flux:table.cell data-label="Waktu" class="whitespace-normal px-3 py-3 sm:py-2">
                                    <p class="font-medium text-[var(--sanmal-text-primary)] sanmal-numeric">{{ $record->effectiveRecordedAtLocal()->format('d M Y') }}</p>
                                    <p class="text-xs text-[var(--sanmal-text-secondary)] sanmal-numeric">{{ $record->effectiveRecordedAtLocal()->format('H:i T') }}</p>
                                    @if ($record->approvedCorrection)
                                        <p class="mt-1 text-xs text-[var(--sanmal-text-muted)] sanmal-numeric">{{ __('Sebelumnya:') }} {{ $record->recordedAtLocal()->format('d M, H:i T') }}</p>
                                    @endif
                                </flux:table.cell>
                                <flux:table.cell data-label="Pegawai" class="px-3 py-3 sm:py-2" title="{{ $record->employee->user->name }}">
                                    <span class="block truncate font-medium text-[var(--sanmal-text-primary)]">{{ $record->employee->user->name }}</span>
                                </flux:table.cell>
                                <flux:table.cell data-label="Jenis" class="px-3 py-3 sm:py-2">
                                    <x-ui.badge color="neutral" :icon="$record->type === AttendanceType::ClockIn ? 'arrow-right' : 'arrow-left'">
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
                                        <a href="https://www.google.com/maps?q={{ $record->latitude }},{{ $record->longitude }}" target="_blank" rel="noopener noreferrer" class="block break-words text-sm leading-5 text-sanmal-brand-blue underline decoration-sanmal-brand-blue/30 underline-offset-2 transition hover:decoration-current focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sanmal-brand-blue">
                                            <span class="sr-only">{{ __('Alamat tersimpan:') }}</span>
                                            {{ $record->address_snapshot ?: __('Buka lokasi di peta') }}
                                        </a>
                                    @else
                                        <span class="block break-words text-sm text-[var(--sanmal-text-muted)]">{{ $record->address_snapshot ?: '—' }}</span>
                                    @endif
                                </flux:table.cell>
                                <flux:table.cell data-label="Bukti foto" class="px-3 py-3 sm:py-2" align="start">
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
                                <flux:table.cell data-label="Koreksi" class="px-3 py-3 sm:py-2" align="start">
                                    @if (in_array($record->type, [AttendanceType::ClockIn, AttendanceType::ClockOut], true) && $record->employee->user_id !== auth()->id())
                                        <flux:modal.trigger :name="'attendance-correction-'.$record->id">
                                            <x-ui.button
                                                type="button"
                                                size="sm"
                                                variant="outline"
                                                icon="clock"
                                                class="whitespace-nowrap transition-colors duration-150 hover:border-sanmal-brand-blue hover:bg-sanmal-surface-secondary/70 dark:hover:bg-sanmal-surface-elevated-dark"
                                            >
                                                {{ __('Koreksi waktu') }}
                                            </x-ui.button>
                                        </flux:modal.trigger>
                                    @else
                                        —
                                    @endif
                                </flux:table.cell>
                            </flux:table.row>
                        @empty
                            @if ($notYetPresent === null || $notYetPresent->isEmpty())
                                <flux:table.row>
                                    <flux:table.cell colspan="7" class="px-3 py-3 sm:py-2">
                                        <x-admin.empty-state :message="__('Tidak ada catatan pada filter ini.')" />
                                    </flux:table.cell>
                                </flux:table.row>
                            @endif
                        @endforelse

                        @foreach (($notYetPresent ?? collect()) as $employee)
                            <flux:table.row :key="'not-present-'.$employee->id" class="transition-colors duration-150 hover:bg-sanmal-surface-secondary/60 dark:hover:bg-sanmal-surface-elevated-dark/60">
                                <flux:table.cell data-label="Waktu" class="whitespace-nowrap px-3 py-3 sm:py-2">—</flux:table.cell>
                                <flux:table.cell data-label="Pegawai" class="px-3 py-3 sm:py-2 font-medium text-[var(--sanmal-text-primary)]">{{ $employee->user->name }}</flux:table.cell>
                                <flux:table.cell data-label="Jenis" class="px-3 py-3 sm:py-2">
                                    <x-ui.badge color="neutral" icon="calendar">{{ __('Belum absen') }}</x-ui.badge>
                                </flux:table.cell>
                                <flux:table.cell class="px-3 py-3 sm:py-2">—</flux:table.cell>
                                <flux:table.cell class="px-3 py-3 sm:py-2">—</flux:table.cell>
                                <flux:table.cell class="px-3 py-3 sm:py-2">—</flux:table.cell>
                                <flux:table.cell class="px-3 py-3 sm:py-2">—</flux:table.cell>
                            </flux:table.row>
                        @endforeach
                    </flux:table.rows>
                </flux:table>
                <div class="border-t border-sanmal-border bg-sanmal-surface-card px-4 py-3 dark:border-sanmal-border-dark/60 dark:bg-sanmal-surface-card-dark">
                    {{ $records->links('livewire::tailwind', ['variant' => 'integrated']) }}
                </div>
            </div>
            @foreach ($records as $record)
                <flux:modal :name="'attendance-detail-'.$record->id" class="max-w-lg">
                    <div class="space-y-4">
                        <div>
                            <flux:heading size="lg">{{ __('Detail absensi') }}</flux:heading>
                            <flux:text class="mt-1">{{ $record->employee->user->name }} · {{ $record->type->label() }}</flux:text>
                        </div>
                        <dl class="grid gap-3 rounded-lg bg-sanmal-surface-secondary p-4 text-sm">
                            <div>
                                <dt class="text-xs text-[var(--sanmal-text-muted)]">{{ __('Waktu tercatat') }}</dt>
                                <dd class="mt-1 font-medium sanmal-numeric text-[var(--sanmal-text-primary)]">{{ $record->effectiveRecordedAtLocal()->format('d M Y, H:i T') }}</dd>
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
                                    <a href="https://www.google.com/maps?q={{ $record->latitude }},{{ $record->longitude }}" target="_blank" rel="noopener noreferrer" class="mt-1 inline-flex text-xs font-medium text-sanmal-brand-blue underline underline-offset-2">{{ __('Buka di Google Maps') }}</a>
                                </div>
                            @endif
                            @if ($record->approvedCorrection)
                                <div>
                                    <dt class="text-xs text-[var(--sanmal-text-muted)]">{{ __('Waktu sebelumnya') }}</dt>
                                    <dd class="mt-1 font-medium sanmal-numeric text-[var(--sanmal-text-primary)]">{{ $record->recordedAtLocal()->format('d M Y, H:i T') }}</dd>
                                </div>
                            @endif
                        </dl>
                        <div class="flex justify-end">
                            <flux:modal.close><x-ui.button size="sm" variant="outline">{{ __('Tutup') }}</x-ui.button></flux:modal.close>
                        </div>
                    </div>
                </flux:modal>
                @if (in_array($record->type, [AttendanceType::ClockIn, AttendanceType::ClockOut], true) && $record->employee->user_id !== auth()->id())
                    <flux:modal :name="'attendance-correction-'.$record->id" class="max-w-lg">
                        <form method="POST" action="{{ route('admin.kehadiran.correct-timestamp', $record) }}" class="space-y-5">
                            @csrf
                            <div class="space-y-3 border-b border-sanmal-border pb-4 dark:border-sanmal-border-dark/60">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div>
                                        <flux:heading size="lg">{{ __('Ubah waktu absensi') }}</flux:heading>
                                        <p class="mt-1 text-sm text-[var(--sanmal-text-secondary)]">
                                            {{ __('Sesuaikan jam atau tanggal apabila terjadi kekeliruan pencatatan.') }}
                                        </p>
                                    </div>
                                    <x-ui.badge color="neutral" :icon="$record->type === AttendanceType::ClockIn ? 'arrow-right' : 'arrow-left'">
                                        {{ $record->type->label() }}
                                    </x-ui.badge>
                                </div>

                                <div class="grid grid-cols-1 gap-3 rounded-xl bg-sanmal-surface-secondary/70 p-3.5 text-sm dark:bg-sanmal-surface-secondary-dark/60 sm:grid-cols-2">
                                    <div>
                                        <p class="text-xs font-medium text-[var(--sanmal-text-muted)]">{{ __('Pegawai') }}</p>
                                        <p class="mt-0.5 font-semibold text-[var(--sanmal-text-primary)]">{{ $record->employee->user->name }}</p>
                                    </div>
                                    <div>
                                        <p class="text-xs font-medium text-[var(--sanmal-text-muted)]">{{ __('Waktu saat ini') }}</p>
                                        <p class="mt-0.5 font-semibold sanmal-numeric text-[var(--sanmal-text-primary)]">
                                            {{ $record->effectiveRecordedAtLocal()->format('d M Y, H:i T') }}
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <div class="space-y-4">
                                <x-ui.input
                                    type="datetime-local"
                                    name="recorded_at_local"
                                    :id="'recorded_at_local_'.$record->id"
                                    :label="__('Jam & tanggal yang benar')"
                                    :value="$record->effectiveRecordedAtLocal()->format('Y-m-d\TH:i')"
                                    required
                                />

                                <x-ui.textarea
                                    name="reason"
                                    :id="'reason_'.$record->id"
                                    :label="__('Alasan perubahan')"
                                    :placeholder="__('Contoh: Pegawai lupa melakukan absen pulang karena kendala jaringan...')"
                                    required
                                    minlength="5"
                                    maxlength="2000"
                                    rows="3"
                                />
                            </div>

                            <div class="flex items-start gap-2.5 rounded-xl border border-sanmal-warning/30 bg-sanmal-warning/10 p-3.5 text-xs leading-relaxed text-[var(--sanmal-text-secondary)]">
                                <flux:icon name="information-circle" class="mt-0.5 size-4 shrink-0 text-[var(--sanmal-warning-text)]" />
                                <p>{{ __('Waktu absensi akan langsung diperbarui setelah disimpan, sementara riwayat waktu sebelumnya tetap tercatat.') }}</p>
                            </div>

                            <div class="flex flex-col-reverse gap-2 pt-1 sm:flex-row sm:justify-end">
                                <flux:modal.close>
                                    <x-ui.button type="button" variant="outline" class="w-full sm:w-auto">{{ __('Batal') }}</x-ui.button>
                                </flux:modal.close>
                                <x-ui.button type="submit" variant="primary" class="w-full sm:w-auto">{{ __('Simpan koreksi') }}</x-ui.button>
                            </div>
                        </form>
                    </flux:modal>
                @endif
            @endforeach
            </div>
        </x-ui.card>
    </x-ui.page>
</section>
