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
        ];
    }

    public function updated(string $property): void
    {
        if (! in_array($property, ['mode', 'date', 'search', 'status', 'employeeId', 'month', 'monthlyFilter'], true)) {
            return;
        }

        if ($property === 'date' && Validator::make(['date' => $this->date], ['date' => ['required', 'date_format:Y-m-d']])->passes()) {
            $this->month = CarbonImmutable::parse($this->date, self::TIMEZONE)->format('Y-m');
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
        $this->date = $date;
        $this->month = CarbonImmutable::parse($date, self::TIMEZONE)->format('Y-m');
        $this->search = '';
        $this->status = DailyAttendanceStatus::NeedsReview->value;
        $this->resetPage();
        $this->resetValidation();
        $this->clearComputedCaches();
    }

    public function toggleNeedsReviewFilter(): void
    {
        $this->status = $this->status === DailyAttendanceStatus::NeedsReview->value
            ? ''
            : DailyAttendanceStatus::NeedsReview->value;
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
            ->whereHas('user', fn ($query) => $query->where('is_active', true))
            ->get()
            ->sortBy(fn (Employee $employee): string => mb_strtolower($employee->user?->name ?? ''))
            ->values();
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
                'description' => 'Export rekap payroll satu bulan penuh untuk '.$monthCarbon->locale('id')->translatedFormat('F Y').' (seluruh pegawai).',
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
                'description' => 'Export rekap satu bulan penuh untuk '.$selected->locale('id')->translatedFormat('F Y').'; filter halaman tidak diterapkan.',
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

        $active = [];

        if (trim($this->search) !== '') {
            $active[] = __('Pencarian').': '.trim($this->search);
        }
        if ($this->status !== '') {
            $active[] = __('Status').': '.$this->status;
        }

        return $active !== []
            ? implode(' · ', $active)
            : __('Tidak ada filter tambahan (mode bulan selalu memuat seluruh pegawai).');
    }
}; ?>

<section class="w-full" wire:poll.visible.60s>
    <x-ui.page gap="4">
        <x-admin.page-header
            :title="__('Rekap Kehadiran')"
            :description="__('Rekap kehadiran, bukti absensi, dan koreksi admin untuk keperluan payroll.')"
        >
            <div class="ml-auto flex flex-wrap items-center gap-2">
                <div class="inline-flex rounded-lg border border-sanmal-border bg-sanmal-surface-card p-1 text-xs" role="tablist" aria-label="{{ __('Mode tampilan rekap kehadiran') }}">
                    <button
                        type="button"
                        role="tab"
                        aria-selected="{{ $mode === 'daily' ? 'true' : 'false' }}"
                        wire:click="switchMode('daily')"
                        @class([
                            'cursor-pointer rounded-md px-3 py-1.5 font-semibold transition',
                            'bg-sanmal-brand-blue text-sanmal-brand-blue-foreground shadow-xs' => $mode === 'daily',
                            'text-sanmal-text-secondary hover:text-sanmal-text-primary' => $mode !== 'daily',
                        ])
                    >
                        {{ __('Mode Harian') }}
                    </button>
                    <button
                        type="button"
                        role="tab"
                        aria-selected="{{ $mode === 'monthly' ? 'true' : 'false' }}"
                        wire:click="switchMode('monthly')"
                        @class([
                            'cursor-pointer rounded-md px-3 py-1.5 font-semibold transition',
                            'bg-sanmal-brand-blue text-sanmal-brand-blue-foreground shadow-xs' => $mode === 'monthly',
                            'text-sanmal-text-secondary hover:text-sanmal-text-primary' => $mode !== 'monthly',
                        ])
                    >
                        {{ __('Bulanan per Pegawai') }}
                    </button>
                </div>

                <div class="w-fit">
                    <x-ui.export-button
                        :options="$this->exportOptions"
                        :summary="$this->exportFilterSummary"
                        :confirm-title="__('Konfirmasi export rekap kehadiran')"
                        :sheets="$mode === 'monthly' ? ['Ringkasan', 'Detail', 'Lembur', 'Izin'] : ['Detail']"
                        modal-id="admin-daily-attendance-export-dialog"
                        :label="__('Export')"
                        :allow-photo-toggle="true"
                        :allow-async="true"
                    />
                </div>
            </div>
        </x-admin.page-header>

        <x-admin.flash-message />

        {{-- Banner Pintasan Perlu Ditinjau Bulan Ini --}}
        @php
            $reviewQueue = $this->monthlyReviewQueue;
            $reviewCount = $reviewQueue->count();
            $activeMonthLabel = CarbonImmutable::createFromFormat('!Y-m', $this->activeMonth, 'Asia/Makassar')?->locale('id')->translatedFormat('F Y') ?? $this->activeMonth;
        @endphp
        @if ($reviewCount > 0)
            <section
                x-data="{ open: false }"
                aria-label="{{ __('Antrean perlu ditinjau bulan ini') }}"
                class="rounded-[var(--sanmal-dialect-radius)] border border-sanmal-warning-border bg-sanmal-surface-card p-3.5"
            >
                <div class="flex flex-col justify-between gap-2 sm:flex-row sm:items-center">
                    <div class="flex items-start gap-2.5">
                        <flux:icon name="exclamation-triangle" class="mt-0.5 size-5 shrink-0 text-sanmal-warning-text" />
                        <div class="text-xs">
                            <p class="font-semibold text-sanmal-text-primary">
                                {{ __('Perlu ditinjau bulan ini') }} ({{ $activeMonthLabel }}):
                                <strong class="tabular-nums text-sanmal-warning-text">{{ number_format($reviewCount) }}</strong>
                            </p>
                            <p class="mt-0.5 text-sanmal-text-secondary">
                                {{ __('Selesaikan anomali sebelum tutup buku payroll.') }}
                            </p>
                        </div>
                    </div>
                    <x-ui.button
                        type="button"
                        variant="outline"
                        size="sm"
                        x-on:click="open = ! open"
                        x-bind:aria-expanded="open"
                    >
                        <span x-show="! open">{{ __('Lihat daftar bulan ini') }}</span>
                        <span x-cloak x-show="open">{{ __('Tutup daftar') }}</span>
                    </x-ui.button>
                </div>

                <div x-show="open" x-cloak class="mt-3 grid grid-cols-1 gap-2 border-t border-sanmal-border pt-3 sm:grid-cols-2">
                    @foreach ($reviewQueue as $reviewItem)
                        @php
                            $qEmployee = $reviewItem['employee'];
                            $qName = $qEmployee->user?->name ?? 'Pegawai #'.$qEmployee->id;
                            $qDateLabel = CarbonImmutable::parse($reviewItem['date'])->locale('id')->translatedFormat('d M Y');
                        @endphp
                        <div class="flex items-center justify-between gap-2 rounded-lg border border-sanmal-border bg-sanmal-surface-secondary/40 px-3 py-2 text-xs">
                            <div class="min-w-0">
                                <p class="truncate font-semibold text-sanmal-text-primary">
                                    {{ $qName }}
                                    <span class="font-normal text-sanmal-text-muted">· {{ $qDateLabel }}</span>
                                </p>
                                @if (filled($reviewItem['reason']))
                                    <p class="mt-0.5 truncate text-sanmal-text-secondary" title="{{ $reviewItem['reason'] }}">
                                        {{ \Illuminate\Support\Str::limit($reviewItem['reason'], 80) }}
                                    </p>
                                @endif
                            </div>
                            <x-ui.button
                                type="button"
                                variant="primary"
                                size="sm"
                                wire:click="jumpToReview('{{ $reviewItem['date'] }}')"
                            >
                                {{ __('Tinjau') }}
                            </x-ui.button>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        @if ($mode === 'daily')
            {{-- ===================================================== --}}
            {{-- MODE HARIAN                                           --}}
            {{-- ===================================================== --}}
            <section aria-label="{{ __('Ringkasan kehadiran') }}" class="grid grid-cols-2 gap-2 sm:grid-cols-4 sm:gap-3">
                <x-ui.metric :label="__('Total pegawai')" :value="number_format($this->report['metrics']['total'])" icon="users" tone="brand" />
                <x-ui.metric :label="__('Hadir')" :value="number_format($this->report['metrics']['present'])" icon="check-circle" tone="brand" />
                <button
                    type="button"
                    x-on:click="$wire.toggleNeedsReviewFilter()"
                    class="cursor-pointer rounded-[var(--sanmal-dialect-radius)] text-left focus-visible:outline-2 focus-visible:outline-sanmal-focus"
                    aria-pressed="{{ $status === DailyAttendanceStatus::NeedsReview->value ? 'true' : 'false' }}"
                >
                    <x-ui.metric :label="__('Perlu ditinjau')" :value="number_format($this->report['metrics']['needs_review'])" icon="exclamation-triangle" tone="warning" />
                </button>
                <x-ui.metric
                    :label="__('Belum absen')"
                    :value="number_format($this->report['metrics']['no_record'])"
                    icon="clock"
                    :tone="$this->report['metrics']['no_record'] > 0 ? 'warning' : 'brand'"
                />
            </section>

            @php
                $activeFilterCount = (int) ($search !== '') + (int) ($status !== '');
                $activeFilterSummary = $activeFilterCount.' aktif';
            @endphp

            <x-admin.filter-panel
                :collapsible="true"
                :summary="$activeFilterSummary"
                class="daily-attendance-filter-panel w-full min-w-0 [&>div:first-child]:justify-end"
            >
                <div class="grid min-w-0 grid-cols-1 gap-4 md:grid-cols-2">
                    <div class="col-span-full grid min-w-0 grid-cols-1 items-end gap-3 sm:grid-cols-[minmax(14rem,1fr)_auto]">
                        <div class="min-w-0">
                            <x-ui.date-picker
                                mode="single"
                                name="date"
                                :label="__('Tanggal rekap')"
                                start-model="date"
                                :value="$date"
                                :clearable="false"
                                class="w-full"
                            />
                            @error('date')
                                <span class="mt-1 block text-xs text-sanmal-danger-text" role="alert">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="flex min-w-0 items-center gap-2">
                            <x-ui.button type="button" variant="outline" square icon="chevron-left" :aria-label="__('Hari sebelumnya')" wire:click="previousDay" />
                            <x-ui.button type="button" variant="outline" square icon="chevron-right" :aria-label="__('Hari berikutnya')" wire:click="nextDay" />
                            <x-ui.button type="button" variant="ghost" wire:click="goToToday">
                                {{ __('Hari ini') }}
                            </x-ui.button>
                        </div>
                    </div>

                    <div class="min-w-0">
                        <x-ui.input
                            name="daily-attendance-search"
                            label="{{ __('Cari pegawai') }}"
                            type="search"
                            wire:model.live.debounce.300ms="search"
                            maxlength="100"
                            placeholder="{{ __('Cari nama pegawai...') }}"
                        />
                        @if ($search !== '')
                            <div class="mt-1 flex justify-end">
                                <x-ui.button type="button" variant="ghost" size="sm" icon="x-mark" wire:click="$set('search', '')" :aria-label="__('Hapus pencarian')">
                                    {{ __('Hapus') }}
                                </x-ui.button>
                            </div>
                        @endif
                        @error('search') <p class="mt-1 text-xs text-sanmal-danger-text" role="alert">{{ $message }}</p> @enderror
                    </div>

                    <x-ui.select
                        name="daily-attendance-status"
                        label="{{ __('Status kehadiran') }}"
                        wire:model.live="status"
                    >
                        <flux:select.option value="">{{ __('Semua status') }}</flux:select.option>
                        @foreach ($this->filterOptions as $option)
                            <flux:select.option value="{{ $option['value'] }}">{{ $option['label'] }}</flux:select.option>
                        @endforeach
                    </x-ui.select>
                </div>

                @if ($search !== '' || $status !== '')
                    <div class="mt-4 flex justify-end">
                        <x-ui.button type="button" variant="ghost" wire:click="resetFilters">
                            {{ __('Reset filter') }}
                        </x-ui.button>
                    </div>
                @endif
            </x-admin.filter-panel>

            <x-ui.card wire:loading.delay padding="p-6" class="min-h-24 text-sm text-sanmal-text-secondary" role="status">
                {{ __('Memuat rekap absensi...') }}
            </x-ui.card>

            @if ($this->rows->count() > 0)
                <x-ui.card wire:loading.remove padding="p-0" class="hidden overflow-hidden lg:block">
                    <table aria-label="{{ __('Daftar rekap absensi harian') }}" class="sanmal-table w-full min-w-0 border-collapse text-left text-sm">
                        <thead class="bg-sanmal-surface-secondary text-xs font-semibold text-sanmal-text-secondary">
                            <tr>
                                @foreach (['Pegawai', 'Status', 'Masuk', 'Pulang', 'Durasi', 'Aktivitas', 'Detail'] as $heading)
                                    <th scope="col" class="whitespace-nowrap px-4 py-3 {{ $heading === 'Detail' ? 'text-right' : '' }}">{{ __($heading) }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        @foreach ($this->rows as $row)
                            @php
                                $employee = $row['employee'];
                                $daily = $row['daily'];
                                $dailyStatus = DailyAttendanceStatus::tryFrom($daily['status']);
                                $clockIn = $daily['events']->first(fn ($event) => $event->type === AttendanceType::ClockIn);
                                $clockOut = $daily['events']->first(fn ($event) => $event->type === AttendanceType::ClockOut);
                                $employeeName = $employee->user?->name ?? 'Pegawai #'.$employee->id;
                                $desktopModalName = 'daily-correction-desktop-'.$employee->id;
                            @endphp
                            <tbody wire:key="daily-attendance-desktop-{{ $employee->id }}" x-data="{ expanded: false }" class="divide-y divide-sanmal-border">
                                <tr class="align-middle">
                                    <th scope="row" class="px-4 py-3 font-medium">
                                        <div class="flex min-w-0 items-center gap-3">
                                            <x-ui.avatar :name="$employeeName" size="sm" />
                                            <div class="min-w-0">
                                                <p class="truncate text-sm font-semibold text-sanmal-text-primary">{{ $employeeName }}</p>
                                                <p class="text-xs text-sanmal-text-muted">{{ __('ID Pegawai:') }} <span class="tabular-nums">{{ $employee->employee_number ?? $employee->id }}</span></p>
                                            </div>
                                        </div>
                                    </th>
                                    <td class="px-4 py-3">
                                        <x-ui.status-badge :status="$dailyStatus" fallback-label="{{ $daily['label'] }}" />
                                        @if (filled($daily['reason'] ?? null))
                                            <p class="mt-1 max-w-xs text-xs text-sanmal-text-secondary" title="{{ $daily['reason'] }}">
                                                {{ \Illuminate\Support\Str::limit($daily['reason'], 90) }}
                                            </p>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3">
                                        @if ($clockIn)
                                            @php
                                                $inLocal = $clockIn->effectiveRecordedAtLocal();
                                                $inTz = AppTimezone::abbreviationFor($clockIn->effectiveTimezone());
                                            @endphp
                                            <div class="font-mono text-sm tabular-nums text-sanmal-text-primary">
                                                <time datetime="{{ $inLocal->format('c') }}">{{ $inLocal->format('H:i') }}</time>
                                                <span class="text-xs text-sanmal-text-muted">{{ $inTz }}</span>
                                            </div>
                                            <p class="text-xs text-sanmal-text-muted">{{ $clockIn->effectiveWorkType()->label() }}</p>
                                        @else
                                            <span class="text-sanmal-text-muted">&mdash;</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3">
                                        @if ($clockOut)
                                            @php
                                                $outLocal = $clockOut->effectiveRecordedAtLocal();
                                                $outTz = AppTimezone::abbreviationFor($clockOut->effectiveTimezone());
                                                $outCrossDay = $outLocal->toDateString() !== $date;
                                            @endphp
                                            <div class="font-mono text-sm tabular-nums text-sanmal-text-primary">
                                                <time datetime="{{ $outLocal->format('c') }}">{{ $outLocal->format('H:i') }}</time>
                                                <span class="text-xs text-sanmal-text-muted">{{ $outTz }}</span>
                                                @if ($outCrossDay)
                                                    <span class="text-xs font-semibold text-sanmal-warning-text">(+1h)</span>
                                                @endif
                                            </div>
                                            <p class="text-xs text-sanmal-text-muted">{{ $clockOut->effectiveWorkType()->label() }}</p>
                                        @else
                                            <span class="text-sanmal-text-muted">&mdash;</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 font-mono text-sm font-medium tabular-nums text-sanmal-text-primary">
                                        @if ($daily['duration_label'] !== null)
                                            <div>{{ $daily['duration_label'] }}</div>
                                        @else
                                            <span class="text-sanmal-text-muted" title="{{ __('Belum ada pasangan Clock In dan Clock Out yang valid.') }}">&mdash;</span>
                                        @endif
                                        @if (($daily['overtime_minutes'] ?? 0) > 0 && filled($daily['overtime_label'] ?? null))
                                            <p class="mt-0.5 text-xs font-semibold text-sanmal-brand-blue">+ {{ __('Lembur') }} {{ $daily['overtime_label'] }}</p>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        @if ($row['activity']['activity_count'] > 0)
                                            <x-ui.badge color="neutral">{{ number_format($row['activity']['activity_count']) }} {{ __('aktivitas') }}</x-ui.badge>
                                        @else
                                            <span class="text-sanmal-text-muted">&mdash;</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <div class="flex items-center justify-end gap-1">
                                            @if ($employee->user_id !== auth()->id())
                                                <x-admin.attendance.contextual-correction-modal
                                                    :employee="$employee"
                                                    :daily="$daily"
                                                    :date="$date"
                                                    variant="desktop"
                                                    :row-key="$employee->id"
                                                    redirect-mode="daily"
                                                />
                                            @else
                                                <span class="px-2 text-xs text-sanmal-text-muted">{{ __('Akun sendiri') }}</span>
                                            @endif
                                            <x-ui.button
                                                type="button"
                                                variant="ghost"
                                                square
                                                size="sm"
                                                icon="chevron-down"
                                                class="[&_svg]:transition-transform [&_svg]:duration-200 motion-reduce:[&_svg]:transition-none"
                                                x-bind:class="expanded ? '[&_svg]:rotate-180' : ''"
                                                :aria-label="__('Lihat aktivitas :name', ['name' => $employeeName])"
                                                x-on:click="expanded = ! expanded"
                                                x-bind:aria-expanded="expanded"
                                                x-bind:aria-label="expanded ? '{{ __('Tutup aktivitas :name', ['name' => $employeeName]) }}' : '{{ __('Lihat aktivitas :name', ['name' => $employeeName]) }}'"
                                                aria-controls="daily-attendance-detail-{{ $employee->id }}"
                                            />
                                        </div>
                                    </td>
                                </tr>
                                <tr
                                    id="daily-attendance-detail-{{ $employee->id }}"
                                    x-cloak
                                    x-show="expanded"
                                    class="bg-sanmal-surface-secondary"
                                >
                                    <td colspan="7" class="px-4 py-4">
                                        <x-admin.attendance.row-detail-panel
                                            :employee="$employee"
                                            :daily="$daily"
                                            :activity="$row['activity']"
                                            :date="$date"
                                            :modal-name="$desktopModalName"
                                            variant="desktop"
                                            :show-monthly-shortcut="true"
                                        />
                                    </td>
                                </tr>
                            </tbody>
                        @endforeach
                    </table>
                    <div class="border-t border-sanmal-border bg-sanmal-surface-card px-4 py-3 dark:border-sanmal-border-dark/60 dark:bg-sanmal-surface-card-dark">
                        {{ $this->rows->links('livewire::tailwind', ['variant' => 'integrated']) }}
                    </div>
                </x-ui.card>

                <div class="daily-attendance-mobile-list grid gap-3 lg:hidden" wire:loading.remove>
                    @foreach ($this->rows as $row)
                        @php
                            $employee = $row['employee'];
                            $daily = $row['daily'];
                            $dailyStatus = DailyAttendanceStatus::tryFrom($daily['status']);
                            $clockIn = $daily['events']->first(fn ($event) => $event->type === AttendanceType::ClockIn);
                            $clockOut = $daily['events']->first(fn ($event) => $event->type === AttendanceType::ClockOut);
                            $employeeName = $employee->user?->name ?? 'Pegawai #'.$employee->id;
                            $mobileModalName = 'daily-correction-mobile-'.$employee->id;
                        @endphp
                        <x-ui.card as="article" wire:key="daily-attendance-mobile-{{ $employee->id }}" padding="p-4" class="min-w-0" x-data="{ expanded: false }">
                            <div class="flex min-w-0 items-start justify-between gap-3">
                                <div class="flex min-w-0 items-center gap-3">
                                    <x-ui.avatar :name="$employeeName" size="sm" />
                                    <div class="min-w-0">
                                        <h2 class="truncate text-sm font-semibold text-sanmal-text-primary">{{ $employeeName }}</h2>
                                        <p class="text-xs text-sanmal-text-muted">{{ __('ID Pegawai:') }} <span class="tabular-nums">{{ $employee->employee_number ?? $employee->id }}</span></p>
                                    </div>
                                </div>
                                <div data-testid="daily-attendance-mobile-statuses" class="flex max-w-[52%] shrink-0 flex-wrap justify-end gap-1">
                                    <x-ui.status-badge size="sm" :status="$dailyStatus" fallback-label="{{ $daily['label'] }}" />
                                </div>
                            </div>
                            @if (filled($daily['reason'] ?? null))
                                <p class="mt-1 max-w-xs text-xs text-sanmal-text-secondary" title="{{ $daily['reason'] }}">
                                    {{ \Illuminate\Support\Str::limit($daily['reason'], 90) }}
                                </p>
                            @endif

                            <dl class="mt-4 grid grid-cols-2 gap-3">
                                <div class="min-w-0 rounded-[var(--sanmal-dialect-radius)] bg-sanmal-surface-secondary px-3 py-2">
                                    <dt class="text-xs text-sanmal-text-secondary">{{ __('Masuk') }}</dt>
                                    <dd class="mt-1 font-mono text-sm font-semibold tabular-nums text-sanmal-text-primary">
                                        @if ($clockIn)
                                            {{ $clockIn->effectiveRecordedAtLocal()->format('H:i') }}
                                            <span class="text-xs font-normal text-sanmal-text-muted">{{ AppTimezone::abbreviationFor($clockIn->effectiveTimezone()) }}</span>
                                            <span class="block font-sans text-xs font-normal text-sanmal-text-muted">{{ $clockIn->effectiveWorkType()->label() }}</span>
                                        @else
                                            &mdash;
                                        @endif
                                    </dd>
                                </div>
                                <div class="min-w-0 rounded-[var(--sanmal-dialect-radius)] bg-sanmal-surface-secondary px-3 py-2">
                                    <dt class="text-xs text-sanmal-text-secondary">{{ __('Pulang') }}</dt>
                                    <dd class="mt-1 font-mono text-sm font-semibold tabular-nums text-sanmal-text-primary">
                                        @if ($clockOut)
                                            {{ $clockOut->effectiveRecordedAtLocal()->format('H:i') }}
                                            <span class="text-xs font-normal text-sanmal-text-muted">{{ AppTimezone::abbreviationFor($clockOut->effectiveTimezone()) }}</span>
                                            <span class="block font-sans text-xs font-normal text-sanmal-text-muted">{{ $clockOut->effectiveWorkType()->label() }}</span>
                                        @else
                                            &mdash;
                                        @endif
                                    </dd>
                                </div>
                            </dl>

                            <div class="mt-3 flex min-w-0 flex-wrap items-center justify-between gap-2 border-t border-sanmal-border pt-3">
                                <div class="flex min-w-0 flex-wrap items-center gap-2 text-xs text-sanmal-text-secondary">
                                    <span>
                                        {{ __('Durasi:') }}
                                        <strong class="font-semibold tabular-nums text-sanmal-text-primary">
                                            {{ $daily['duration_label'] ?? '—' }}
                                        </strong>
                                    </span>
                                    @if (($daily['overtime_minutes'] ?? 0) > 0 && filled($daily['overtime_label'] ?? null))
                                        <span class="font-mono font-semibold text-sanmal-brand-blue">+ {{ $daily['overtime_label'] }}</span>
                                    @endif
                                </div>
                                <div class="flex items-center gap-1">
                                    <x-ui.button
                                        type="button"
                                        variant="ghost"
                                        size="sm"
                                        icon-trailing="chevron-down"
                                        :aria-label="__('Lihat aktivitas :name', ['name' => $employeeName])"
                                        x-on:click="expanded = ! expanded"
                                        x-bind:aria-expanded="expanded"
                                        x-bind:aria-label="expanded ? '{{ __('Tutup aktivitas :name', ['name' => $employeeName]) }}' : '{{ __('Lihat aktivitas :name', ['name' => $employeeName]) }}'"
                                        aria-controls="daily-attendance-mobile-detail-{{ $employee->id }}"
                                    >
                                        <span x-show="! expanded">{{ __('Lihat aktivitas') }}</span>
                                        <span x-cloak x-show="expanded">{{ __('Tutup aktivitas') }}</span>
                                    </x-ui.button>
                                    @if ($employee->user_id !== auth()->id())
                                        <x-admin.attendance.contextual-correction-modal
                                            :employee="$employee"
                                            :daily="$daily"
                                            :date="$date"
                                            variant="mobile"
                                            :row-key="$employee->id"
                                            redirect-mode="daily"
                                        />
                                    @else
                                        <span class="px-2 text-xs text-sanmal-text-muted">{{ __('Akun sendiri') }}</span>
                                    @endif
                                </div>
                            </div>

                            <div
                                id="daily-attendance-mobile-detail-{{ $employee->id }}"
                                x-cloak
                                x-show="expanded"
                                class="mt-4 border-t border-sanmal-border pt-4"
                            >
                                <x-admin.attendance.row-detail-panel
                                    :employee="$employee"
                                    :daily="$daily"
                                    :activity="$row['activity']"
                                    :date="$date"
                                    :modal-name="$mobileModalName"
                                    variant="mobile"
                                    :show-monthly-shortcut="true"
                                />
                            </div>
                        </x-ui.card>
                    @endforeach

                    <div class="pt-2">
                        {{ $this->rows->links('livewire::tailwind', ['variant' => 'minimal']) }}
                    </div>
                </div>
            @else
                <div wire:loading.remove>
                    <x-ui.empty-state class="w-full">
                        @if ($search !== '' || $status !== '')
                            {{ __('Tidak ada pegawai yang sesuai dengan filter.') }}
                            <x-slot:action>
                                <x-ui.button type="button" variant="outline" wire:click="resetFilters">{{ __('Reset filter') }}</x-ui.button>
                            </x-slot:action>
                        @else
                            {{ __('Belum ada data pegawai pada tanggal ini.') }}
                        @endif
                    </x-ui.empty-state>
                </div>
            @endif
        @else
            {{-- ===================================================== --}}
            {{-- MODE BULANAN PER PEGAWAI                              --}}
            {{-- ===================================================== --}}
            @php
                $selectedEmployee = $this->selectedMonthlyEmployee;
                $monthly = $this->monthlyReport;
                $mSummary = $monthly['summary'];
                $mRows = $monthly['rows'];
            @endphp

            <x-ui.card padding="p-4">
                <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                    <div class="md:col-span-5">
                        <x-ui.select
                            name="monthly-employee"
                            :label="__('Pilih pegawai')"
                            wire:model.live="employeeId"
                        >
                            @foreach ($this->employees as $empOption)
                                <flux:select.option value="{{ $empOption->id }}">
                                    {{ $empOption->user?->name ?? 'Pegawai #'.$empOption->id }}
                                    @if (filled($empOption->employee_number))
                                        ({{ $empOption->employee_number }})
                                    @endif
                                </flux:select.option>
                            @endforeach
                        </x-ui.select>
                    </div>

                    <div class="md:col-span-3">
                        <flux:field>
                            <flux:label>{{ __('Bulan') }}</flux:label>
                            <input
                                type="month"
                                name="month"
                                wire:model.live="month"
                                class="w-full rounded-lg border border-sanmal-border bg-sanmal-surface-card px-3 py-2 text-sm text-sanmal-text-primary"
                            />
                            @error('month')
                                <span class="mt-1 block text-xs text-sanmal-danger-text" role="alert">{{ $message }}</span>
                            @enderror
                        </flux:field>
                    </div>

                    <div class="md:col-span-4">
                        <x-ui.select
                            name="monthly-filter"
                            :label="__('Tampilkan tanggal')"
                            wire:model.live="monthlyFilter"
                        >
                            <flux:select.option value="all">{{ __('Semua tanggal') }}</flux:select.option>
                            <flux:select.option value="needs_review">{{ __('Hanya Perlu Ditinjau') }}</flux:select.option>
                            <flux:select.option value="has_activity">{{ __('Hanya yang ada catatan') }}</flux:select.option>
                        </x-ui.select>
                    </div>
                </div>
            </x-ui.card>

            <section aria-label="{{ __('Ringkasan payroll bulanan pegawai') }}" class="grid grid-cols-2 gap-2 sm:grid-cols-5 sm:gap-3">
                <x-ui.metric :label="__('Hadir')" :value="number_format($mSummary['present_days']).' '.__('hari')" icon="check-circle" tone="brand" />
                <x-ui.metric :label="__('Total jam kerja')" :value="$mSummary['work_label']" icon="clock" tone="brand" />
                <x-ui.metric :label="__('Total lembur')" :value="$mSummary['overtime_label']" icon="bolt" tone="brand" />
                <x-ui.metric :label="__('Perlu ditinjau')" :value="number_format($mSummary['needs_review_days']).' '.__('hari')" icon="exclamation-triangle" :tone="$mSummary['needs_review_days'] > 0 ? 'warning' : 'brand'" />
                <x-ui.metric :label="__('Izin / Sakit / Cuti / Alpa')" :value="number_format($mSummary['non_present_days']).' '.__('hari')" icon="calendar" tone="brand" />
            </section>

            @if ($selectedEmployee !== null && $mRows->count() > 0)
                <x-ui.card padding="p-0" class="hidden overflow-hidden lg:block">
                    <table aria-label="{{ __('Daftar rekap bulanan pegawai') }}" class="sanmal-table w-full min-w-0 border-collapse text-left text-sm">
                        <thead class="bg-sanmal-surface-secondary text-xs font-semibold text-sanmal-text-secondary">
                            <tr>
                                @foreach (['Tanggal', 'Status', 'Masuk', 'Pulang', 'Durasi & Lembur', 'Aksi'] as $heading)
                                    <th scope="col" class="whitespace-nowrap px-4 py-3 {{ $heading === 'Aksi' ? 'text-right' : '' }}">{{ __($heading) }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        @foreach ($mRows as $mRow)
                            @php
                                $rowDate = $mRow['date'];
                                $daily = $mRow['daily'];
                                $dailyStatus = DailyAttendanceStatus::tryFrom($daily['status']);
                                $clockIn = $daily['events']->first(fn ($event) => $event->type === AttendanceType::ClockIn);
                                $clockOut = $daily['events']->first(fn ($event) => $event->type === AttendanceType::ClockOut);
                                $rowDateLabel = CarbonImmutable::parse($rowDate)->locale('id')->translatedFormat('d M Y');
                                $mDesktopKey = $selectedEmployee->id.'-'.$rowDate;
                                $mDesktopModalName = 'daily-correction-desktop-'.$mDesktopKey;
                            @endphp
                            <tbody wire:key="monthly-attendance-desktop-{{ $mDesktopKey }}" x-data="{ expanded: false }" class="divide-y divide-sanmal-border">
                                <tr class="align-middle">
                                    <th scope="row" class="whitespace-nowrap px-4 py-3 font-semibold text-sanmal-text-primary">
                                        {{ $rowDateLabel }}
                                    </th>
                                    <td class="px-4 py-3">
                                        <x-ui.status-badge :status="$dailyStatus" fallback-label="{{ $daily['label'] }}" />
                                        @if (filled($daily['reason'] ?? null))
                                            <p class="mt-1 max-w-xs text-xs text-sanmal-text-secondary" title="{{ $daily['reason'] }}">
                                                {{ \Illuminate\Support\Str::limit($daily['reason'], 90) }}
                                            </p>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3">
                                        @if ($clockIn)
                                            <div class="font-mono text-sm tabular-nums text-sanmal-text-primary">
                                                {{ $clockIn->effectiveRecordedAtLocal()->format('H:i') }}
                                                <span class="text-xs text-sanmal-text-muted">{{ AppTimezone::abbreviationFor($clockIn->effectiveTimezone()) }}</span>
                                            </div>
                                            <p class="text-xs text-sanmal-text-muted">{{ $clockIn->effectiveWorkType()->label() }}</p>
                                        @else
                                            <span class="text-sanmal-text-muted">&mdash;</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3">
                                        @if ($clockOut)
                                            @php
                                                $mOutLocal = $clockOut->effectiveRecordedAtLocal();
                                            @endphp
                                            <div class="font-mono text-sm tabular-nums text-sanmal-text-primary">
                                                {{ $mOutLocal->format('H:i') }}
                                                <span class="text-xs text-sanmal-text-muted">{{ AppTimezone::abbreviationFor($clockOut->effectiveTimezone()) }}</span>
                                                @if ($mOutLocal->toDateString() !== $rowDate)
                                                    <span class="text-xs font-semibold text-sanmal-warning-text">(+1h)</span>
                                                @endif
                                            </div>
                                            <p class="text-xs text-sanmal-text-muted">{{ $clockOut->effectiveWorkType()->label() }}</p>
                                        @else
                                            <span class="text-sanmal-text-muted">&mdash;</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 font-mono text-sm font-medium tabular-nums text-sanmal-text-primary">
                                        <div>{{ $daily['duration_label'] ?? '—' }}</div>
                                        @if (($daily['overtime_minutes'] ?? 0) > 0 && filled($daily['overtime_label'] ?? null))
                                            <p class="mt-0.5 text-xs font-semibold text-sanmal-brand-blue">+ {{ __('Lembur') }} {{ $daily['overtime_label'] }}</p>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <div class="flex items-center justify-end gap-1">
                                            @if ($selectedEmployee->user_id !== auth()->id())
                                                <x-admin.attendance.contextual-correction-modal
                                                    :employee="$selectedEmployee"
                                                    :daily="$daily"
                                                    :date="$rowDate"
                                                    variant="desktop"
                                                    :row-key="$mDesktopKey"
                                                    redirect-mode="monthly"
                                                    :redirect-month="$this->activeMonth"
                                                    :redirect-employee-id="$selectedEmployee->id"
                                                />
                                            @else
                                                <span class="px-2 text-xs text-sanmal-text-muted">{{ __('Akun sendiri') }}</span>
                                            @endif
                                            <x-ui.button
                                                type="button"
                                                variant="ghost"
                                                square
                                                size="sm"
                                                icon="chevron-down"
                                                class="[&_svg]:transition-transform [&_svg]:duration-200 motion-reduce:[&_svg]:transition-none"
                                                x-bind:class="expanded ? '[&_svg]:rotate-180' : ''"
                                                :aria-label="__('Lihat detail :date', ['date' => $rowDateLabel])"
                                                x-on:click="expanded = ! expanded"
                                                x-bind:aria-expanded="expanded"
                                            />
                                        </div>
                                    </td>
                                </tr>
                                <tr x-cloak x-show="expanded" class="bg-sanmal-surface-secondary">
                                    <td colspan="6" class="px-4 py-4">
                                        <x-admin.attendance.row-detail-panel
                                            :employee="$selectedEmployee"
                                            :daily="$daily"
                                            :activity="$mRow['activity']"
                                            :date="$rowDate"
                                            :modal-name="$mDesktopModalName"
                                            variant="monthly-desktop"
                                            :show-monthly-shortcut="false"
                                        />
                                    </td>
                                </tr>
                            </tbody>
                        @endforeach
                    </table>
                </x-ui.card>

                <div class="grid gap-3 lg:hidden">
                    @foreach ($mRows as $mRow)
                        @php
                            $rowDate = $mRow['date'];
                            $daily = $mRow['daily'];
                            $dailyStatus = DailyAttendanceStatus::tryFrom($daily['status']);
                            $clockIn = $daily['events']->first(fn ($event) => $event->type === AttendanceType::ClockIn);
                            $clockOut = $daily['events']->first(fn ($event) => $event->type === AttendanceType::ClockOut);
                            $rowDateLabel = CarbonImmutable::parse($rowDate)->locale('id')->translatedFormat('d M Y');
                            $mMobileKey = $selectedEmployee->id.'-'.$rowDate;
                            $mMobileModalName = 'daily-correction-mobile-'.$mMobileKey;
                        @endphp
                        <x-ui.card as="article" wire:key="monthly-attendance-mobile-{{ $mMobileKey }}" padding="p-4" class="min-w-0" x-data="{ expanded: false }">
                            <div class="flex items-start justify-between gap-2">
                                <h2 class="text-sm font-semibold text-sanmal-text-primary">{{ $rowDateLabel }}</h2>
                                <x-ui.status-badge size="sm" :status="$dailyStatus" fallback-label="{{ $daily['label'] }}" />
                            </div>
                            @if (filled($daily['reason'] ?? null))
                                <p class="mt-1 text-xs text-sanmal-text-secondary">{{ \Illuminate\Support\Str::limit($daily['reason'], 90) }}</p>
                            @endif

                            <dl class="mt-3 grid grid-cols-2 gap-3">
                                <div class="rounded-[var(--sanmal-dialect-radius)] bg-sanmal-surface-secondary px-3 py-2">
                                    <dt class="text-xs text-sanmal-text-secondary">{{ __('Masuk') }}</dt>
                                    <dd class="mt-1 font-mono text-sm font-semibold text-sanmal-text-primary">
                                        {{ $clockIn ? $clockIn->effectiveRecordedAtLocal()->format('H:i').' '.AppTimezone::abbreviationFor($clockIn->effectiveTimezone()) : '—' }}
                                    </dd>
                                </div>
                                <div class="rounded-[var(--sanmal-dialect-radius)] bg-sanmal-surface-secondary px-3 py-2">
                                    <dt class="text-xs text-sanmal-text-secondary">{{ __('Pulang') }}</dt>
                                    <dd class="mt-1 font-mono text-sm font-semibold text-sanmal-text-primary">
                                        {{ $clockOut ? $clockOut->effectiveRecordedAtLocal()->format('H:i').' '.AppTimezone::abbreviationFor($clockOut->effectiveTimezone()) : '—' }}
                                    </dd>
                                </div>
                            </dl>

                            <div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-sanmal-border pt-3">
                                <div class="text-xs text-sanmal-text-secondary">
                                    {{ __('Durasi:') }} <strong class="font-mono text-sanmal-text-primary">{{ $daily['duration_label'] ?? '—' }}</strong>
                                    @if (($daily['overtime_minutes'] ?? 0) > 0 && filled($daily['overtime_label'] ?? null))
                                        <span class="ml-1 font-mono font-semibold text-sanmal-brand-blue">+ {{ $daily['overtime_label'] }}</span>
                                    @endif
                                </div>
                                <div class="flex items-center gap-1">
                                    <x-ui.button type="button" variant="ghost" size="sm" icon-trailing="chevron-down" x-on:click="expanded = ! expanded" x-bind:aria-expanded="expanded">
                                        <span x-show="! expanded">{{ __('Lihat detail') }}</span>
                                        <span x-cloak x-show="expanded">{{ __('Tutup detail') }}</span>
                                    </x-ui.button>
                                    @if ($selectedEmployee->user_id !== auth()->id())
                                        <x-admin.attendance.contextual-correction-modal
                                            :employee="$selectedEmployee"
                                            :daily="$daily"
                                            :date="$rowDate"
                                            variant="mobile"
                                            :row-key="$mMobileKey"
                                            redirect-mode="monthly"
                                            :redirect-month="$this->activeMonth"
                                            :redirect-employee-id="$selectedEmployee->id"
                                        />
                                    @else
                                        <span class="px-2 text-xs text-sanmal-text-muted">{{ __('Akun sendiri') }}</span>
                                    @endif
                                </div>
                            </div>

                            <div x-cloak x-show="expanded" class="mt-4 border-t border-sanmal-border pt-4">
                                <x-admin.attendance.row-detail-panel
                                    :employee="$selectedEmployee"
                                    :daily="$daily"
                                    :activity="$mRow['activity']"
                                    :date="$rowDate"
                                    :modal-name="$mMobileModalName"
                                    variant="monthly-mobile"
                                    :show-monthly-shortcut="false"
                                />
                            </div>
                        </x-ui.card>
                    @endforeach
                </div>
            @else
                <x-ui.empty-state class="w-full">
                    {{ __('Tidak ada data tanggal yang sesuai dengan filter bulanan ini.') }}
                </x-ui.empty-state>
            @endif
        @endif
    </x-ui.page>
</section>
