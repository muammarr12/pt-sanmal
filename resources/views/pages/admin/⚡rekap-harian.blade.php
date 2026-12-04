<?php

use App\Enums\AttendanceType;
use App\Enums\DailyAttendanceStatus;
use App\Services\Reporting\DailyAttendanceReportQueryService;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Rekap Absensi Harian')] class extends Component
{
    use WithPagination;

    private const TIMEZONE = 'Asia/Makassar';

    #[Url(except: '')]
    public string $date = '';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $status = '';

    #[Url(except: 'all')]
    public string $activity = 'all';

    public function boot(): void
    {
        abort_unless(Auth::user()?->isManager(), 403);
    }

    public function mount(): void
    {
        if ($this->date === '') {
            $this->date = CarbonImmutable::now(self::TIMEZONE)->toDateString();
        }

        $this->validate();
    }

    /** @return array<string, array<int, string|object>> */
    protected function rules(): array
    {
        return [
            'date' => ['required', 'date_format:Y-m-d'],
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(array_merge(
                [''],
                array_map(static fn (DailyAttendanceStatus $status): string => $status->value, DailyAttendanceStatus::cases()),
            ))],
            'activity' => ['required', Rule::in(['all', 'needs_attention'])],
        ];
    }

    public function updated(string $property): void
    {
        if (! in_array($property, ['date', 'search', 'status', 'activity'], true)) {
            return;
        }

        $this->resetPage();
        $this->resetValidation($property);
        $this->validateOnly($property);
        unset($this->report);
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
        $this->date = CarbonImmutable::now(self::TIMEZONE)->toDateString();
        $this->resetPage();
        $this->resetValidation('date');
        unset($this->report);
    }

    private function shiftDate(int $days): void
    {
        if (! $this->filtersAreValid()) {
            return;
        }

        $this->date = CarbonImmutable::parse($this->date, self::TIMEZONE)
            ->addDays($days)
            ->toDateString();

        $this->resetPage();
        $this->resetValidation('date');
        unset($this->report);
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->status = '';
        $this->activity = 'all';
        $this->resetPage();
        $this->resetValidation();
        unset($this->report);
    }

    private function filtersAreValid(): bool
    {
        return Validator::make([
            'date' => $this->date,
            'search' => $this->search,
            'status' => $this->status,
            'activity' => $this->activity,
        ], $this->rules())->passes();
    }

    /**
     * @return array{
     *   rows: \Illuminate\Support\Collection<int, array{employee: \App\Models\Employee, daily: array<string, mixed>, needs_attention: bool}>,
     *   metrics: array{total: int, present: int, needs_attention: int, no_record: int}
     * }
     */
    #[Computed]
    public function report(): array
    {
        if (! $this->filtersAreValid()) {
            return [
                'rows' => collect(),
                'metrics' => ['total' => 0, 'present' => 0, 'needs_attention' => 0, 'no_record' => 0],
            ];
        }

        return app(DailyAttendanceReportQueryService::class)->build(
            date: $this->date,
            search: trim($this->search) !== '' ? trim($this->search) : null,
            status: $this->status !== '' ? $this->status : null,
            activity: $this->activity,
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
        $date = Validator::make(['date' => $this->date], ['date' => ['required', 'date_format:Y-m-d']])->passes()
            ? $this->date
            : CarbonImmutable::now(self::TIMEZONE)->toDateString();
        $selected = CarbonImmutable::parse($date, self::TIMEZONE);

        return [
            [
                'label' => __('Tanggal terpilih sesuai filter'),
                'period' => $selected->translatedFormat('d M Y'),
                'href' => route('admin.rekap-harian.export', [
                    'mode' => 'day', 'date' => $date, 'search' => $this->search,
                    'status' => $this->status, 'activity' => $this->activity,
                ]),
                'description' => __('Ekspor satu baris per pegawai untuk tanggal terpilih dan mengikuti filter pencarian, status, serta aktivitas.'),
                'sheets' => ['RekapHarian'],
                'sheet_note' => __('Seluruh status pegawai pada tanggal terpilih (termasuk Tanpa Catatan) ikut diekspor.'),
                'icon' => 'calendar-days',
            ],
            [
                'label' => __('Bulan terpilih, seluruh pegawai'),
                'period' => $selected->startOfMonth()->translatedFormat('d M Y').' – '.$selected->endOfMonth()->translatedFormat('d M Y'),
                'href' => route('admin.rekap-harian.export', ['from' => $selected->startOfMonth()->toDateString(), 'to' => $selected->endOfMonth()->toDateString()]),
                'description' => 'Ekspor rekap satu bulan penuh untuk '.$selected->translatedFormat('F Y').'; filter halaman tidak diterapkan.',
                'sheets' => ['RekapPegawai', 'RekapHarian', 'Lembur', 'IzinCuti'],
                'sheet_note' => __('RekapPegawai disiapkan untuk rekapitulasi payroll bulanan bersama rincian harian, lembur, dan izin/cuti.'),
                'icon' => 'calendar',
                'divider_before' => true,
            ],
        ];
    }

    #[Computed]
    public function exportFilterSummary(): string
    {
        $active = [];

        if (trim($this->search) !== '') {
            $active[] = __('Pencarian').': '.trim($this->search);
        }
        if ($this->status !== '') {
            $active[] = __('Status').': '.$this->status;
        }
        if ($this->activity !== '') {
            $active[] = __('Aktivitas').': '.$this->activity;
        }

        return $active !== []
            ? implode(' · ', $active)
            : __('Tidak ada filter tambahan (mode bulan selalu memuat seluruh pegawai).');
    }
}; ?>

<section class="w-full">
    <x-ui.page gap="4"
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
        <x-admin.page-header
            :title="__('Rekap Harian')"
            :description="__('Pemantauan kehadiran dan aktivitas pegawai pada tanggal terpilih.')"
        >
            <div class="ml-auto w-fit">
                <x-ui.export-button
                    :options="$this->exportOptions"
                    :summary="$this->exportFilterSummary"
                    :confirm-title="__('Konfirmasi export rekap harian')"
                    :sheets="['RekapHarian']"
                    modal-id="admin-daily-attendance-export-dialog"
                    :label="__('Export')"
                    :allow-photo-toggle="false"
                    :allow-async="true"
                />
            </div>
        </x-admin.page-header>

        <x-admin.flash-message />

        <section aria-label="{{ __('Ringkasan kehadiran') }}" class="grid grid-cols-2 gap-2 sm:grid-cols-4 sm:gap-3">
            @foreach ([
                ['label' => 'Total pegawai', 'value' => $this->report['metrics']['total'], 'tone' => 'brand', 'icon' => 'users'],
                ['label' => 'Hadir', 'value' => $this->report['metrics']['present'], 'tone' => 'brand', 'icon' => 'check-circle'],
                ['label' => 'Perlu perhatian', 'value' => $this->report['metrics']['needs_attention'], 'tone' => 'warning', 'icon' => 'exclamation-triangle'],
                ['label' => 'Belum hadir', 'value' => $this->report['metrics']['no_record'], 'tone' => $this->report['metrics']['no_record'] > 0 ? 'warning' : 'brand', 'icon' => 'clock'],
            ] as $metric)
                <x-ui.metric :label="__($metric['label'])" :value="number_format($metric['value'])" :icon="$metric['icon']" :tone="$metric['tone']" />
            @endforeach
        </section>

        @php
            $activeFilterCount = (int) ($search !== '') + (int) ($status !== '') + (int) ($activity !== 'all');
            $activeFilterSummary = $activeFilterCount.' aktif';
        @endphp

        <x-admin.filter-panel
            :collapsible="true"
            :summary="$activeFilterSummary"
            class="daily-attendance-filter-panel w-full min-w-0 [&>div:first-child]:justify-end"
        >
            <div class="grid min-w-0 grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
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

                <x-ui.select
                    name="daily-attendance-activity"
                    label="{{ __('Aktivitas') }}"
                    wire:model.live="activity"
                >
                    <flux:select.option value="all">{{ __('Semua aktivitas') }}</flux:select.option>
                    <flux:select.option value="needs_attention">{{ __('Perlu perhatian') }}</flux:select.option>
                </x-ui.select>
            </div>

            @if ($search !== '' || $status !== '' || $activity !== 'all')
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
                                    @if ($daily['needs_review'] ?? false)
                                        <p role="note" class="mt-1 text-xs text-sanmal-warning-text">
                                            {{ __('Perlu koreksi eksplisit oleh admin untuk menyelesaikan konflik.') }}
                                        </p>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 font-mono tabular-nums text-sanmal-text-primary">
                                    @if ($clockIn)
                                        <time datetime="{{ $clockIn->effectiveRecordedAtLocal()->format('c') }}">{{ $clockIn->effectiveRecordedAtLocal()->format('H:i') }}</time>
                                    @else
                                        <span class="text-sanmal-text-muted">&mdash;</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 font-mono tabular-nums text-sanmal-text-primary">
                                    @if ($clockOut)
                                        <time datetime="{{ $clockOut->effectiveRecordedAtLocal()->format('c') }}">{{ $clockOut->effectiveRecordedAtLocal()->format('H:i') }}</time>
                                    @else
                                        <span class="text-sanmal-text-muted">&mdash;</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 font-mono text-sm font-medium tabular-nums text-sanmal-text-primary">
                                    @if ($daily['duration_label'] !== null)
                                        {{ $daily['duration_label'] }}
                                    @else
                                        <span class="text-sanmal-text-muted" title="{{ __('Belum ada pasangan Clock In dan Clock Out yang valid.') }}">&mdash;</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    @if ($row['needs_attention'])
                                        <x-ui.badge color="warning" icon="exclamation-triangle">{{ number_format($row['activity']['actionable_count']) }} {{ __('perlu perhatian') }}</x-ui.badge>
                                    @else
                                        <span class="text-sanmal-text-muted">&mdash;</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="flex items-center justify-end gap-1">
                                        <x-admin.attendance.daily-correction-modal :employee="$employee" :daily="$daily" :date="$date" variant="desktop" />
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
                                    <section aria-label="{{ __('Aktivitas pada tanggal ini untuk :name', ['name' => $employeeName]) }}" class="rounded-[var(--sanmal-dialect-radius)] border border-sanmal-border bg-sanmal-surface-card p-4">
                                        <h3 class="text-sm font-semibold text-sanmal-text-primary">{{ __('Aktivitas pada tanggal ini') }}</h3>
                                        @if (count($row['activity']['items']) > 0)
                                            <ol class="mt-4 space-y-4">
                                                @foreach ($row['activity']['items'] as $item)
                                                    <li class="relative border-l border-sanmal-border pl-4">
                                                        <div class="flex flex-wrap items-start justify-between gap-x-4 gap-y-1">
                                                            <div class="min-w-0">
                                                                <p class="text-sm font-semibold text-sanmal-text-primary">{{ $item['label'] }}</p>
                                                                <p class="mt-0.5 text-xs text-sanmal-text-secondary">
                                                                    {{ match ($item['kind']) {
                                                                        'attendance' => __('Absensi'),
                                                                        'daily_status_correction' => __('Koreksi status harian'),
                                                                        'leave_request' => __('Permohonan izin/cuti'),
                                                                        'overtime' => __('Permohonan lembur'),
                                                                        'attendance_correction' => __('Koreksi absensi'),
                                                                        'attendance_finding' => __('Temuan absensi'),
                                                                        default => __('Aktivitas pegawai'),
                                                                    } }}
                                                                    <span aria-hidden="true">·</span>
                                                                    {{ $item['status'] }}
                                                                </p>
                                                            </div>
                                                            <time class="shrink-0 font-mono text-xs tabular-nums text-sanmal-text-secondary" datetime="{{ $item['occurred_at']->toIso8601String() }}">
                                                                {{ $item['occurred_at']->format('H:i') }} WITA
                                                            </time>
                                                        </div>
                                                        @if (filled($item['description']))
                                                            <p class="mt-2 text-sm leading-relaxed text-sanmal-text-secondary">{{ $item['description'] }}</p>
                                                        @endif
                                                        @if ($item['action_url'])
                                                            <a href="{{ $item['action_url'] }}" class="sanmal-link mt-2 inline-flex text-sm font-medium">
                                                                {{ $item['kind'] === 'attendance' ? __('Lihat bukti absensi') : __('Lihat detail') }}
                                                            </a>
                                                        @endif
                                                    </li>
                                                @endforeach
                                            </ol>
                                        @else
                                            <p class="mt-3 text-sm text-sanmal-text-secondary">{{ __('Belum ada aktivitas tambahan pada tanggal ini.') }}</p>
                                        @endif
                                    </section>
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
                                @if ($row['needs_attention'])
                                    <x-ui.badge size="sm" color="warning" icon="exclamation-triangle" data-testid="daily-attendance-mobile-attention">
                                        {{ number_format($row['activity']['actionable_count']) }} {{ __('perlu perhatian') }}
                                    </x-ui.badge>
                                @endif
                            </div>
                        </div>
                        @if (filled($daily['reason'] ?? null))
                            <p class="mt-1 max-w-xs text-xs text-sanmal-text-secondary" title="{{ $daily['reason'] }}">
                                {{ \Illuminate\Support\Str::limit($daily['reason'], 90) }}
                            </p>
                        @endif
                        @if ($daily['needs_review'] ?? false)
                            <p role="note" class="mt-1 text-xs text-sanmal-warning-text">
                                {{ __('Perlu koreksi eksplisit oleh admin untuk menyelesaikan konflik.') }}
                            </p>
                        @endif

                        <dl class="mt-4 grid grid-cols-2 gap-3">
                            <div class="min-w-0 rounded-[var(--sanmal-dialect-radius)] bg-sanmal-surface-secondary px-3 py-2">
                                <dt class="text-xs text-sanmal-text-secondary">{{ __('Masuk') }}</dt>
                                <dd class="mt-1 font-mono text-sm font-semibold tabular-nums text-sanmal-text-primary">
                                    {{ $clockIn ? $clockIn->effectiveRecordedAtLocal()->format('H:i') : '—' }}
                                </dd>
                            </div>
                            <div class="min-w-0 rounded-[var(--sanmal-dialect-radius)] bg-sanmal-surface-secondary px-3 py-2">
                                <dt class="text-xs text-sanmal-text-secondary">{{ __('Pulang') }}</dt>
                                <dd class="mt-1 font-mono text-sm font-semibold tabular-nums text-sanmal-text-primary">
                                    {{ $clockOut ? $clockOut->effectiveRecordedAtLocal()->format('H:i') : '—' }}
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
                                <x-admin.attendance.daily-correction-modal :employee="$employee" :daily="$daily" :date="$date" variant="mobile" />
                            </div>
                        </div>

                        <section
                            id="daily-attendance-mobile-detail-{{ $employee->id }}"
                            x-cloak
                            x-show="expanded"
                            aria-label="{{ __('Aktivitas pada tanggal ini untuk :name', ['name' => $employeeName]) }}"
                            class="mt-4 border-t border-sanmal-border pt-4"
                        >
                            <h3 class="text-sm font-semibold text-sanmal-text-primary">{{ __('Aktivitas pada tanggal ini') }}</h3>
                            @if (count($row['activity']['items']) > 0)
                                <ol class="mt-4 space-y-4">
                                    @foreach ($row['activity']['items'] as $item)
                                        <li class="relative border-l border-sanmal-border pl-4">
                                            <div class="flex flex-wrap items-start justify-between gap-x-3 gap-y-1">
                                                <div class="min-w-0">
                                                    <p class="text-sm font-semibold text-sanmal-text-primary">{{ $item['label'] }}</p>
                                                    <p class="mt-0.5 text-xs text-sanmal-text-secondary">
                                                        {{ match ($item['kind']) {
                                                            'attendance' => __('Absensi'),
                                                            'daily_status_correction' => __('Koreksi status harian'),
                                                            'leave_request' => __('Permohonan izin/cuti'),
                                                            'overtime' => __('Permohonan lembur'),
                                                            'attendance_correction' => __('Koreksi absensi'),
                                                            'attendance_finding' => __('Temuan absensi'),
                                                            default => __('Aktivitas pegawai'),
                                                        } }}
                                                        <span aria-hidden="true">·</span>
                                                        {{ $item['status'] }}
                                                    </p>
                                                </div>
                                                <time class="shrink-0 font-mono text-xs tabular-nums text-sanmal-text-secondary" datetime="{{ $item['occurred_at']->toIso8601String() }}">
                                                    {{ $item['occurred_at']->format('H:i') }} WITA
                                                </time>
                                            </div>
                                            @if (filled($item['description']))
                                                <p class="mt-2 text-sm leading-relaxed text-sanmal-text-secondary">{{ $item['description'] }}</p>
                                            @endif
                                            @if ($item['action_url'])
                                                <a href="{{ $item['action_url'] }}" class="sanmal-link mt-2 inline-flex text-sm font-medium">
                                                    {{ $item['kind'] === 'attendance' ? __('Lihat bukti absensi') : __('Lihat detail') }}
                                                </a>
                                            @endif
                                        </li>
                                    @endforeach
                                </ol>
                            @else
                                <p class="mt-3 text-sm text-sanmal-text-secondary">{{ __('Belum ada aktivitas tambahan pada tanggal ini.') }}</p>
                            @endif
                        </section>
                    </x-ui.card>
                @endforeach

                <div class="pt-2">
                    {{ $this->rows->links('livewire::tailwind', ['variant' => 'minimal']) }}
                </div>
            </div>
        @else
            <div wire:loading.remove>
                <x-ui.empty-state class="w-full">
                    @if ($search !== '' || $status !== '' || $activity !== 'all')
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
    </x-ui.page>
</section>
