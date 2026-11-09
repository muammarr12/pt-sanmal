<?php

use App\Enums\DailyAttendanceStatus;
use App\Services\DailyAttendanceReportQueryService;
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

new #[Title('Rekap Absensi Harian')] class extends Component {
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

    public function resetFilters(): void
    {
        $this->date = CarbonImmutable::now(self::TIMEZONE)->toDateString();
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
}; ?>

<x-layouts::app :title="__('Rekap Absensi Harian')">
    <x-ui.page gap="4">
        <x-admin.page-header
            :title="__('Rekap Absensi Harian')"
            :description="__('Tanggal rekap mengikuti kalender perusahaan (WITA). Status cuti, sakit, dan izin dihitung dari permohonan yang disetujui tanpa membuat event absensi sintetis.')"
        >
            <x-ui.button
                href="{{ route('admin.daily-attendance.export', ['month' => substr($date, 0, 7)]) }}"
                variant="outline"
                icon="arrow-down-tray"
            >
                {{ __('Ekspor Excel') }}
            </x-ui.button>
        </x-admin.page-header>

        <x-admin.flash-message />

        <div class="grid grid-cols-2 gap-px overflow-hidden rounded-[var(--sanmal-dialect-radius)] border border-sanmal-border bg-sanmal-border md:grid-cols-4">
            @foreach ([
                ['label' => 'Pegawai', 'value' => $this->report['metrics']['total']],
                ['label' => 'Hadir', 'value' => $this->report['metrics']['present']],
                ['label' => 'Perlu perhatian', 'value' => $this->report['metrics']['needs_attention']],
                ['label' => 'Belum ada data', 'value' => $this->report['metrics']['no_record']],
            ] as $metric)
                <div class="min-w-0 bg-sanmal-surface-card p-3 sm:p-4">
                    <p class="text-xs leading-4 text-[var(--sanmal-text-secondary)] sm:text-sm">{{ __($metric['label']) }}</p>
                    <p class="mt-1 text-xl font-semibold tabular-nums font-mono text-[var(--sanmal-text-primary)] sm:text-2xl">{{ number_format($metric['value']) }}</p>
                </div>
            @endforeach
        </div>

        <x-admin.filter-panel collapsible class="w-full min-w-0">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
                <label class="grid gap-1 text-sm font-medium text-sanmal-text-primary">
                    {{ __('Tanggal') }}
                    <input type="date" wire:model.live="date" class="min-h-11 rounded-[var(--sanmal-dialect-radius)] border border-sanmal-border bg-sanmal-surface-card px-3 text-sm text-sanmal-text-primary">
                    @error('date') <span class="text-xs text-sanmal-danger-text">{{ $message }}</span> @enderror
                </label>

                <label class="grid gap-1 text-sm font-medium text-sanmal-text-primary">
                    {{ __('Cari pegawai') }}
                    <input type="search" wire:model.live.debounce.300ms="search" maxlength="100" placeholder="{{ __('Nama pegawai...') }}" class="min-h-11 rounded-[var(--sanmal-dialect-radius)] border border-sanmal-border bg-sanmal-surface-card px-3 text-sm text-sanmal-text-primary">
                    @error('search') <span class="text-xs text-sanmal-danger-text">{{ $message }}</span> @enderror
                </label>

                <label class="grid gap-1 text-sm font-medium text-sanmal-text-primary">
                    {{ __('Status kehadiran') }}
                    <select wire:model.live="status" class="min-h-11 rounded-[var(--sanmal-dialect-radius)] border border-sanmal-border bg-sanmal-surface-card px-3 text-sm text-sanmal-text-primary">
                        <option value="">{{ __('Semua status') }}</option>
                        @foreach ($this->filterOptions as $option)
                            <option value="{{ $option['value'] }}">{{ $option['label'] }}</option>
                        @endforeach
                    </select>
                    @error('status') <span class="text-xs text-sanmal-danger-text">{{ $message }}</span> @enderror
                </label>

                <label class="grid gap-1 text-sm font-medium text-sanmal-text-primary">
                    {{ __('Aktivitas') }}
                    <select wire:model.live="activity" class="min-h-11 rounded-[var(--sanmal-dialect-radius)] border border-sanmal-border bg-sanmal-surface-card px-3 text-sm text-sanmal-text-primary">
                        <option value="all">{{ __('Semua aktivitas') }}</option>
                        <option value="needs_attention">{{ __('Perlu perhatian') }}</option>
                    </select>
                    @error('activity') <span class="text-xs text-sanmal-danger-text">{{ $message }}</span> @enderror
                </label>
            </div>

            <div class="mt-3 flex justify-end">
                <x-ui.button type="button" variant="ghost" wire:click="resetFilters">
                    {{ __('Reset filter') }}
                </x-ui.button>
            </div>
        </x-admin.filter-panel>

        <div wire:loading.delay class="min-h-24 rounded-[var(--sanmal-dialect-radius)] border border-sanmal-border bg-sanmal-surface-card p-6 text-sm text-sanmal-text-secondary" role="status">
            {{ __('Memuat rekap absensi...') }}
        </div>

        <div wire:loading.remove class="grid grid-cols-1 items-stretch gap-4 md:auto-rows-fr md:grid-cols-2 xl:grid-cols-3">
            @forelse ($this->rows as $row)
                <x-admin.attendance.daily-employee-card :row="$row" :date="$date" />
            @empty
                <x-ui.empty-state class="col-span-full">
                    @if ($search !== '' || $status !== '' || $activity !== 'all')
                        {{ __('Tidak ada pegawai yang sesuai dengan filter.') }}
                    @else
                        {{ __('Belum ada data pegawai pada tanggal ini.') }}
                    @endif
                </x-ui.empty-state>
            @endforelse
        </div>

        {{ $this->rows->links() }}
    </x-ui.page>
</x-layouts::app>
