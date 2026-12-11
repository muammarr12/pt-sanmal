<?php

use App\Enums\AppTimezone;
use App\Enums\AttendanceType;
use App\Enums\DailyAttendanceStatus;
use App\Models\Employee;
use App\Services\Reporting\DailyAttendanceReportQueryService;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Rekap Kehadiran')] class extends Component
{
    use WithPagination;

    private const TIMEZONE = 'Asia/Makassar';

    #[Url(except: 'daily')]
    public string $mode = 'daily';

    #[Url(except: '')]
    public string $date = '';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $status = '';

    #[Url(except: '')]
    public string $employeeId = '';

    #[Url(except: '')]
    public string $month = '';

    #[Url(except: 'all')]
    public string $monthlyFilter = 'all';

    #[Url(except: '')]
    public string $reviewScope = '';

    public function boot(): void
    {
        abort_unless(Auth::user()?->isManager(), 403);
    }

    public function mount(): void
    {
        $now = CarbonImmutable::now(self::TIMEZONE);

        if (! in_array($this->mode, ['daily', 'monthly'], true)) {
            $this->mode = 'daily';
        }

        if ($this->date === '') {
            $this->date = $now->toDateString();
        }

        if ($this->month === '') {
            $this->month = Validator::make(['date' => $this->date], ['date' => ['required', 'date_format:Y-m-d']])->passes()
                ? CarbonImmutable::parse($this->date, self::TIMEZONE)->format('Y-m')
                : $now->format('Y-m');
        }

        if (! in_array($this->monthlyFilter, ['all', 'needs_review', 'has_activity'], true)) {
            $this->monthlyFilter = 'all';
        }

        if (! in_array($this->reviewScope, ['', 'month'], true)) {
            $this->reviewScope = '';
        }

        if ($this->reviewScope === 'month') {
            $this->status = DailyAttendanceStatus::NeedsReview->value;
        }

        if ($this->mode === 'monthly' && $this->employeeId === '') {
            $firstEmployee = $this->employees->first();
            if ($firstEmployee !== null) {
                $this->employeeId = (string) $firstEmployee->id;
            }
        }

        $this->validate();
    }

    /** @return array<string, array<int, string|object>> */
    protected function rules(): array
    {
        return [
            'mode' => ['required', Rule::in(['daily', 'monthly'])],
            'date' => ['required', 'date_format:Y-m-d'],
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(array_merge(
                [''],
                array_map(static fn (DailyAttendanceStatus $status): string => $status->value, DailyAttendanceStatus::cases()),
            ))],
            'month' => ['required', 'date_format:Y-m'],
            'employeeId' => ['nullable', 'string', 'max:20'],
            'monthlyFilter' => ['required', Rule::in(['all', 'needs_review', 'has_activity'])],
            'reviewScope' => ['nullable', Rule::in(['', 'month'])],
        ];
    }

    public function updated(string $property): void
    {
        if (! in_array($property, ['mode', 'date', 'search', 'status', 'employeeId', 'month', 'monthlyFilter', 'reviewScope'], true)) {
            return;
        }

        if ($property === 'date') {
            $this->reviewScope = '';

            if (Validator::make(['date' => $this->date], ['date' => ['required', 'date_format:Y-m-d']])->passes()) {
                $this->month = CarbonImmutable::parse($this->date, self::TIMEZONE)->format('Y-m');
            }
        }

        if ($property === 'status' && $this->status !== DailyAttendanceStatus::NeedsReview->value) {
            $this->reviewScope = '';
        }

        $this->resetPage();
        $this->resetValidation($property);
        $this->validateOnly($property);
        $this->clearComputedCaches();
    }

    public function switchMode(string $mode): void
    {
        if (! in_array($mode, ['daily', 'monthly'], true)) {
            return;
        }

        $this->mode = $mode;

        if ($mode === 'monthly') {
            $this->reviewScope = '';

            if ($this->month === '' || ! Validator::make(['month' => $this->month], ['month' => ['required', 'date_format:Y-m']])->passes()) {
                $this->month = $this->activeMonth();
            }

            if ($this->employeeId === '' || $this->selectedMonthlyEmployee === null) {
                $firstEmployee = $this->employees->first();
                if ($firstEmployee !== null) {
                    $this->employeeId = (string) $firstEmployee->id;
                }
            }
        }

        $this->resetPage();
        $this->clearComputedCaches();
    }

    public function openMonthlyFor(int $employeeId): void
    {
        $this->mode = 'monthly';
        $this->reviewScope = '';
        $this->employeeId = (string) $employeeId;
        $this->month = Validator::make(['date' => $this->date], ['date' => ['required', 'date_format:Y-m-d']])->passes()
            ? CarbonImmutable::parse($this->date, self::TIMEZONE)->format('Y-m')
            : CarbonImmutable::now(self::TIMEZONE)->format('Y-m');
        $this->monthlyFilter = 'all';
        $this->resetPage();
        $this->clearComputedCaches();
    }

    public function jumpToReview(string $date): void
    {
        if (! Validator::make(['date' => $date], ['date' => ['required', 'date_format:Y-m-d']])->passes()) {
            return;
        }

        $this->mode = 'daily';
        $this->reviewScope = '';
        $this->date = $date;
        $this->month = CarbonImmutable::parse($date, self::TIMEZONE)->format('Y-m');
        $this->search = '';
        $this->status = DailyAttendanceStatus::NeedsReview->value;
        $this->resetPage();
        $this->resetValidation();
        $this->clearComputedCaches();
    }

    public function toggleMonthlyNeedsReviewFilter(): void
    {
        if ($this->reviewScope === 'month') {
            $this->reviewScope = '';
            $this->status = '';
        } else {
            $this->reviewScope = 'month';
            $this->status = DailyAttendanceStatus::NeedsReview->value;
        }

        $this->resetPage();
        $this->clearComputedCaches();
    }

    public function previousDay(): void
    {
        $this->shiftDate(-1);
    }

    public function nextDay(): void
    {
        $this->shiftDate(1);
    }

    public function goToToday(): void
    {
        $today = CarbonImmutable::now(self::TIMEZONE);
        $this->reviewScope = '';
        $this->date = $today->toDateString();
        $this->month = $today->format('Y-m');
        $this->resetPage();
        $this->resetValidation('date');
        $this->clearComputedCaches();
    }

    private function shiftDate(int $days): void
    {
        if (! $this->filtersAreValid()) {
            return;
        }

        $shifted = CarbonImmutable::parse($this->date, self::TIMEZONE)->addDays($days);
        $this->reviewScope = '';
        $this->date = $shifted->toDateString();
        $this->month = $shifted->format('Y-m');

        $this->resetPage();
        $this->resetValidation('date');
        $this->clearComputedCaches();
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->status = '';
        $this->reviewScope = '';
        $this->resetPage();
        $this->resetValidation();
        $this->clearComputedCaches();
    }

    private function clearComputedCaches(): void
    {
        unset(
            $this->report,
            $this->rows,
            $this->monthlyReport,
            $this->monthlyReviewQueue,
            $this->filteredMonthlyReviewQueue,
            $this->selectedMonthlyEmployee,
            $this->exportOptions,
            $this->exportFilterSummary,
        );
    }

    private function filtersAreValid(): bool
    {
        return Validator::make([
            'date' => $this->date,
            'search' => $this->search,
            'status' => $this->status,
        ], [
            'date' => ['required', 'date_format:Y-m-d'],
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(array_merge(
                [''],
                array_map(static fn (DailyAttendanceStatus $status): string => $status->value, DailyAttendanceStatus::cases()),
            ))],
        ])->passes();
    }

    #[Computed]
    public function activeMonth(): string
    {
        if ($this->mode === 'monthly' && Validator::make(['month' => $this->month], ['month' => ['required', 'date_format:Y-m']])->passes()) {
            return $this->month;
        }

        if (Validator::make(['date' => $this->date], ['date' => ['required', 'date_format:Y-m-d']])->passes()) {
            return CarbonImmutable::parse($this->date, self::TIMEZONE)->format('Y-m');
        }

        return CarbonImmutable::now(self::TIMEZONE)->format('Y-m');
    }

    /** @return Collection<int, Employee> */
    #[Computed]
    public function employees(): Collection
    {
        return Employee::query()
            ->with('user')
            ->join('users', 'users.id', '=', 'employees.user_id')
            ->where('users.is_active', true)
            ->orderByRaw('lower(users.name) asc')
            ->orderBy('employees.id')
            ->get(['employees.*']);
    }

    #[Computed]
    public function selectedMonthlyEmployee(): ?Employee
    {
        if ($this->employeeId !== '' && ctype_digit($this->employeeId)) {
            $matched = $this->employees->firstWhere('id', (int) $this->employeeId);
            if ($matched !== null) {
                return $matched;
            }
        }

        return $this->employees->first();
    }

    /**
     * @return Collection<int, array{employee: Employee, date: string, reason: ?string}>
     */
    #[Computed]
    public function monthlyReviewQueue(): Collection
    {
        return app(DailyAttendanceReportQueryService::class)->monthlyNeedsReviewQueue($this->activeMonth);
    }

    /**
     * @return Collection<int, array{employee: Employee, date: string, reason: ?string}>
     */
    #[Computed]
    public function filteredMonthlyReviewQueue(): Collection
    {
        $needle = mb_strtolower(trim($this->search));

        if ($needle === '') {
            return $this->monthlyReviewQueue;
        }

        return $this->monthlyReviewQueue
            ->filter(function (array $item) use ($needle): bool {
                $name = mb_strtolower((string) ($item['employee']->user?->name ?? ''));
                $number = mb_strtolower((string) ($item['employee']->employee_number ?? ''));

                return str_contains($name, $needle) || str_contains($number, $needle);
            })
            ->values();
    }

    /**
     * @return array{
     *   rows: Collection<int, array{employee: Employee, daily: array<string, mixed>, activity: array{items: list<array<string, mixed>>, activity_count: int, actionable_count: int}}>,
     *   metrics: array{total: int, present: int, needs_review: int, no_record: int}
     * }
     */
    #[Computed]
    public function report(): array
    {
        if (! $this->filtersAreValid()) {
            return [
                'rows' => collect(),
                'metrics' => ['total' => 0, 'present' => 0, 'needs_review' => 0, 'no_record' => 0],
            ];
        }

        return app(DailyAttendanceReportQueryService::class)->build(
            date: $this->date,
            search: trim($this->search) !== '' ? trim($this->search) : null,
            status: $this->status !== '' ? $this->status : null,
        );
    }

    #[Computed]
    public function rows(): LengthAwarePaginator
    {
        $rows = $this->report['rows'];
        $perPage = 50;
        $page = $this->getPage();

        return new LengthAwarePaginator(
            $rows->forPage($page, $perPage)->values(),
            $rows->count(),
            $perPage,
            $page,
            [
                'path' => request()->url(),
                'query' => request()->query(),
                'pageName' => 'page',
            ],
        );
    }

    /**
     * @return array{
     *   rows: Collection<int, array{date: string, daily: array<string, mixed>, activity: array{items: list<array<string, mixed>>, activity_count: int, actionable_count: int}}>,
     *   summary: array{present_days: int, work_minutes: int, work_label: string, overtime_minutes: int, overtime_label: string, needs_review_days: int, non_present_days: int}
     * }
     */
    #[Computed]
    public function monthlyReport(): array
    {
        $employee = $this->selectedMonthlyEmployee;

        if ($employee === null) {
            return [
                'rows' => collect(),
                'summary' => [
                    'present_days' => 0,
                    'work_minutes' => 0,
                    'work_label' => '0m',
                    'overtime_minutes' => 0,
                    'overtime_label' => '0m',
                    'needs_review_days' => 0,
                    'non_present_days' => 0,
                ],
            ];
        }

        return app(DailyAttendanceReportQueryService::class)->buildMonthlyForEmployee(
            employee: $employee,
            month: $this->activeMonth,
            filter: $this->monthlyFilter,
        );
    }

    #[Computed]
    public function filterOptions(): array
    {
        return collect(DailyAttendanceStatus::cases())
            ->map(fn (DailyAttendanceStatus $status): array => [
                'value' => $status->value,
                'label' => $status->label(),
            ])
            ->all();
    }

    #[Computed]
    public function exportOptions(): array
    {
        $monthCarbon = CarbonImmutable::createFromFormat('!Y-m', $this->activeMonth, self::TIMEZONE)
            ?: CarbonImmutable::now(self::TIMEZONE)->startOfMonth();
        $monthPeriod = $monthCarbon->startOfMonth()->locale('id')->translatedFormat('d M Y').' – '.$monthCarbon->endOfMonth()->locale('id')->translatedFormat('d M Y');

        if ($this->mode === 'monthly') {
            $employee = $this->selectedMonthlyEmployee;
            $options = [];

            if ($employee !== null) {
                $empName = $employee->user?->name ?? 'Pegawai #'.$employee->id;
                $options[] = [
                    'label' => __('Bulan terpilih — :name saja', ['name' => $empName]),
                    'period' => $monthPeriod,
                    'href' => route('admin.rekap-harian.export', [
                        'mode' => 'month',
                        'month' => $this->activeMonth,
                        'employee_id' => $employee->id,
                    ]),
                    'description' => __('Export workbook payroll satu bulan penuh khusus untuk :name.', ['name' => $empName]),
                    'estimated_rows' => $monthCarbon->daysInMonth,
                    'sheets' => ['Ringkasan', 'Detail', 'Lembur', 'Izin'],
                    'sheet_note' => __('Jika foto selfie disertakan, thumbnail ditanamkan langsung di sheet Detail.'),
                    'icon' => 'user',
                ];
            }

            $options[] = [
                'label' => __('Bulan terpilih, seluruh pegawai (Payroll)'),
                'period' => $monthPeriod,
                'href' => route('admin.rekap-harian.export', [
                    'mode' => 'month',
                    'month' => $this->activeMonth,
                ]),
                'description' => __('Export rekap payroll satu bulan penuh untuk :periode (seluruh pegawai).', ['periode' => $monthCarbon->locale('id')->translatedFormat('F Y')]),
                'estimated_rows' => $this->employees->count() * $monthCarbon->daysInMonth,
                'sheets' => ['Ringkasan', 'Detail', 'Lembur', 'Izin'],
                'sheet_note' => __('Ringkasan menampilkan total jam bulat untuk payroll; foto selfie opsional langsung di sheet Detail.'),
                'icon' => 'calendar',
                'divider_before' => $employee !== null,
            ];

            return $options;
        }

        $date = Validator::make(['date' => $this->date], ['date' => ['required', 'date_format:Y-m-d']])->passes()
            ? $this->date
            : CarbonImmutable::now(self::TIMEZONE)->toDateString();
        $selected = CarbonImmutable::parse($date, self::TIMEZONE);

        return [
            [
                'label' => __('Tanggal terpilih sesuai filter'),
                'period' => $selected->locale('id')->translatedFormat('d M Y'),
                'href' => route('admin.rekap-harian.export', [
                    'mode' => 'day',
                    'date' => $date,
                    'search' => $this->search,
                    'status' => $this->status,
                ]),
                'description' => __('Export satu baris per pegawai untuk tanggal terpilih dan mengikuti filter pencarian serta status.'),
                'estimated_rows' => $this->report['rows']->count(),
                'sheets' => ['Detail'],
                'sheet_note' => __('Seluruh status pegawai pada tanggal terpilih ikut diekspor; foto selfie opsional ditanamkan langsung di sheet Detail.'),
                'icon' => 'calendar-days',
            ],
            [
                'label' => __('Bulan terpilih, seluruh pegawai (Payroll)'),
                'period' => $monthPeriod,
                'href' => route('admin.rekap-harian.export', [
                    'from' => $selected->startOfMonth()->toDateString(),
                    'to' => $selected->endOfMonth()->toDateString(),
                ]),
                'description' => __('Export rekap satu bulan penuh untuk :periode; filter halaman tidak diterapkan.', ['periode' => $selected->locale('id')->translatedFormat('F Y')]),
                'estimated_rows' => $this->employees->count() * $selected->daysInMonth,
                'sheets' => ['Ringkasan', 'Detail', 'Lembur', 'Izin'],
                'sheet_note' => __('Ringkasan disiapkan untuk payroll bulanan bersama rincian Detail, Lembur, dan Izin.'),
                'icon' => 'calendar',
                'divider_before' => true,
            ],
        ];
    }

    #[Computed]
    public function exportFilterSummary(): string
    {
        if ($this->mode === 'monthly') {
            $employee = $this->selectedMonthlyEmployee;

            return $employee !== null
                ? __('Mode Bulanan · Pegawai: :name · Bulan: :month', ['name' => $employee->user?->name ?? '#'.$employee->id, 'month' => $this->activeMonth])
                : __('Mode Bulanan · Bulan: :month', ['month' => $this->activeMonth]);
        }

        return \App\Support\FilterSummary::build([
            __('Pencarian') => trim($this->search) !== '' ? trim($this->search) : null,
            __('Status') => $this->status !== '' ? $this->status : null,
        ], __('Tidak ada filter tambahan (mode bulan selalu memuat seluruh pegawai).'));
    }
}; ?>

<section class="w-full">
    <x-ui.page gap="4">
        <x-admin.shared.page-header
            :title="__('Rekap Kehadiran')"
            :description="__('Rekap kehadiran, bukti absensi, dan koreksi admin untuk keperluan payroll.')"
            :mobile-actions-inline="true"
        >
            <div class="w-fit">
                <x-ui.export-button
                    :options="$this->exportOptions"
                    :summary="$this->exportFilterSummary"
                    :confirm-title="__('Konfirmasi export rekap kehadiran')"
                    :sheets="$mode === 'monthly' ? ['Ringkasan', 'Detail', 'Lembur', 'Izin'] : ['Detail']"
                    modal-id="admin-daily-attendance-export-dialog"
                    :label="__('Export')"
                    :allow-photo-toggle="true"
                />
            </div>
        </x-admin.shared.page-header>

        <x-admin.shared.flash-message />

        {{-- Mode Switcher Segmented Tabs (v2) --}}
        <x-ui.segmented-tabs
            :nav-label="__('Navigasi mode rekap kehadiran')"
            :tablist-label="__('Mode tampilan rekap kehadiran')"
            :active-tab="$mode"
            :tabs="[
                [
                    'key' => 'daily',
                    'id' => 'rekap-tab-daily',
                    'label' => __('Mode Harian'),
                    'icon' => 'calendar-days',
                    'wireClick' => 'switchMode(\'daily\')',
                ],
                [
                    'key' => 'monthly',
                    'id' => 'rekap-tab-monthly',
                    'label' => __('Bulanan per Pegawai'),
                    'icon' => 'user',
                    'wireClick' => 'switchMode(\'monthly\')',
                ],
            ]"
        />

        {{-- Polling hanya untuk mode harian: mode bulanan tidak perlu refresh otomatis. --}}
        <div
            wire:key="rekap-mode-{{ $mode }}"
            @if ($mode === 'daily') wire:poll.visible.60s @endif
            wire:loading.class="opacity-75"
            wire:target="switchMode,openMonthlyFor,jumpToReview"
            class="sanmal-panel-enter transition-opacity duration-150 motion-reduce:transition-none"
        >
            @if ($mode === 'daily')
                <x-admin.rekap-kehadiran.daily-panel
                    :report="$this->report"
                    :rows="$this->rows"
                    :filter-options="$this->filterOptions"
                    :review-queue="$this->monthlyReviewQueue"
                    :monthly-queue-items="$this->filteredMonthlyReviewQueue"
                    :date="$date"
                    :search="$search"
                    :status="$status"
                    :review-scope="$reviewScope"
                    :active-month="$this->activeMonth"
                    :timezone="self::TIMEZONE"
                />
            @else
                <x-admin.rekap-kehadiran.monthly-panel
                    :selected-employee="$this->selectedMonthlyEmployee"
                    :monthly-report="$this->monthlyReport"
                    :employees="$this->employees"
                    :employee-id="$employeeId"
                    :month="$month"
                    :monthly-filter="$monthlyFilter"
                    :active-month="$this->activeMonth"
                />
            @endif
        </div>
    </x-ui.page>
</section>
