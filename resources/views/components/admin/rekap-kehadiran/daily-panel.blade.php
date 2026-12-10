@props([
    'report',
    'rows',
    'filterOptions',
    'reviewQueue',
    'monthlyQueueItems',
    'date',
    'search',
    'status',
    'reviewScope',
    'activeMonth',
    'timezone' => 'Asia/Makassar',
])

@php
    use App\Enums\AppTimezone;
    use App\Enums\AttendanceType;
    use App\Enums\DailyAttendanceStatus;
    use App\Support\IndonesianDate;
    use Carbon\CarbonImmutable;
    use Illuminate\Support\Str;

    $reviewCount = $reviewQueue->count();
    $activeMonthLabel = IndonesianDate::format(
        CarbonImmutable::createFromFormat('!Y-m', $activeMonth, $timezone) ?: CarbonImmutable::now($timezone),
        'F Y',
    );
    $isMonthlyReviewActive = $reviewScope === 'month';
    $dailyHeaderClass = 'bg-sanmal-surface-secondary/40 dark:bg-sanmal-surface-secondary-dark/40 px-3 first:!ps-5 last:!pe-5 py-3 text-xs font-semibold text-sanmal-text-muted border-b border-sanmal-border dark:border-sanmal-border-dark/60';
    $loadingTargets = 'switchMode,openMonthlyFor,jumpToReview,toggleMonthlyNeedsReviewFilter,previousDay,nextDay,goToToday,date,search,status,resetFilters,gotoPage,nextPage,previousPage';
@endphp

<div class="space-y-4 sm:space-y-5">
    <section aria-label="{{ __('Ringkasan kehadiran') }}" class="grid grid-cols-2 gap-2.5 sm:grid-cols-4 sm:gap-3">
        <x-ui.metric :label="__('Total pegawai')" :value="number_format($report['metrics']['total'])" icon="users" tone="brand" />
        <x-ui.metric :label="__('Hadir')" :value="number_format($report['metrics']['present'])" icon="check-circle" tone="brand" />
        <button
            type="button"
            x-on:click="$wire.toggleMonthlyNeedsReviewFilter()"
            title="{{ __('Klik untuk menampilkan semua perlu ditinjau sepanjang :month', ['month' => $activeMonthLabel]) }}"
            @class([
                'group cursor-pointer rounded-xl text-left transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sanmal-focus',
                'ring-2 ring-sanmal-warning/40' => $isMonthlyReviewActive,
            ])
            aria-pressed="{{ $isMonthlyReviewActive ? 'true' : 'false' }}"
        >
            <x-ui.metric
                :label="__('Perlu ditinjau bulan ini')"
                :value="number_format($reviewCount)"
                icon="exclamation-triangle"
                :tone="$reviewCount > 0 || $isMonthlyReviewActive ? 'warning' : 'brand'"
                @class([
                    'h-full transition-colors',
                    '!border-sanmal-warning !bg-sanmal-warning-surface/75 dark:!border-sanmal-warning dark:!bg-sanmal-warning-surface/40' => $isMonthlyReviewActive,
                    '!border-sanmal-warning/65 dark:!border-sanmal-warning/60 group-hover:!bg-sanmal-warning-surface/35' => ! $isMonthlyReviewActive && $reviewCount > 0,
                    'group-hover:border-sanmal-warning/50 group-hover:bg-sanmal-surface-secondary/50' => ! $isMonthlyReviewActive && $reviewCount === 0,
                ])
            />
        </button>
        <x-ui.metric
            :label="__('Belum absen')"
            :value="number_format($report['metrics']['no_record'])"
            icon="clock"
            :tone="$report['metrics']['no_record'] > 0 ? 'warning' : 'brand'"
        />
    </section>

    {{-- Unified Filter Toolbar + Table Card (Desktop) / Filter Card (Mobile) --}}
    <x-ui.card padding="p-0" class="overflow-hidden">
        <div class="daily-attendance-filter-panel space-y-3 bg-sanmal-surface-card px-4 py-4 dark:border-sanmal-border-dark dark:bg-sanmal-surface-card-dark sm:px-5 lg:border-b lg:border-sanmal-border">
            <div class="grid min-w-0 grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-12 lg:items-end">
                <div class="min-w-0 sm:col-span-2 lg:col-span-5">
                    <div class="grid min-w-0 grid-cols-1 items-end gap-2 sm:grid-cols-[minmax(0,1fr)_auto]">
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

                        <div class="flex min-w-0 items-center gap-1.5">
                            <x-ui.button type="button" variant="outline" square icon="chevron-left" :aria-label="__('Hari sebelumnya')" wire:click="previousDay" />
                            <x-ui.button type="button" variant="outline" square icon="chevron-right" :aria-label="__('Hari berikutnya')" wire:click="nextDay" />
                            <x-ui.button type="button" variant="ghost" class="ml-auto sm:ml-0" wire:click="goToToday">
                                {{ __('Hari ini') }}
                            </x-ui.button>
                        </div>
                    </div>
                </div>

                <div class="min-w-0 sm:col-span-1 lg:col-span-4">
                    <x-ui.input
                        name="daily-attendance-search"
                        label="{{ __('Cari pegawai') }}"
                        type="search"
                        wire:model.live.debounce.300ms="search"
                        maxlength="100"
                        placeholder="{{ __('Cari nama pegawai...') }}"
                    />
                    @error('search') <p class="mt-1 text-xs text-sanmal-danger-text" role="alert">{{ $message }}</p> @enderror
                </div>

                <div class="min-w-0 sm:col-span-1 lg:col-span-3">
                    <x-ui.select
                        name="daily-attendance-status"
                        label="{{ __('Status kehadiran') }}"
                        wire:model.live="status"
                    >
                        <flux:select.option value="">{{ __('Semua status') }}</flux:select.option>
                        @foreach ($filterOptions as $option)
                            <flux:select.option value="{{ $option['value'] }}">{{ $option['label'] }}</flux:select.option>
                        @endforeach
                    </x-ui.select>
                </div>
            </div>

            @if ($search !== '' || $status !== '' || $reviewScope !== '')
                <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                    <span wire:loading.delay wire:target="{{ $loadingTargets }}" class="inline-flex items-center gap-1.5 text-xs text-sanmal-text-muted" role="status">
                        <span class="size-2 rounded-full bg-sanmal-brand-blue animate-pulse"></span>
                        {{ __('Memperbarui data...') }}
                    </span>
                    <x-ui.button type="button" variant="ghost" size="sm" class="ml-auto" wire:click="resetFilters">
                        {{ __('Reset filter') }}
                    </x-ui.button>
                </div>
            @else
                <div wire:loading.delay wire:target="{{ $loadingTargets }}" class="flex items-center gap-1.5 pt-1 text-xs text-sanmal-text-muted" role="status">
                    <span class="size-2 rounded-full bg-sanmal-brand-blue animate-pulse"></span>
                    {{ __('Memperbarui data...') }}
                </div>
            @endif
        </div>

        <div
            wire:loading.class="opacity-60 pointer-events-none"
            wire:target="{{ $loadingTargets }}"
            class="transition-opacity duration-150 motion-reduce:transition-none"
        >
            @if ($isMonthlyReviewActive)
                <x-admin.rekap-kehadiran.daily-review-queue
                    :items="$monthlyQueueItems"
                    :active-month-label="$activeMonthLabel"
                    :search="$search"
                    :header-class="$dailyHeaderClass"
                    variant="desktop"
                />
            @elseif ($rows->count() > 0)
                <div class="hidden overflow-x-auto lg:block" role="region" aria-label="{{ __('Daftar rekap absensi harian') }}" tabindex="0">
                    <table aria-label="{{ __('Daftar rekap absensi harian') }}" class="sanmal-table w-full min-w-0 border-collapse text-left text-sm">
                        <thead class="bg-sanmal-surface-secondary/40 dark:bg-sanmal-surface-secondary-dark/40">
                            <tr>
                                @foreach (['Pegawai', 'Status', 'Masuk', 'Pulang', 'Durasi', 'Aktivitas', 'Detail'] as $heading)
                                    <th scope="col" class="whitespace-nowrap {{ $dailyHeaderClass }} {{ $heading === 'Detail' ? 'text-right' : '' }}">{{ __($heading) }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        @foreach ($rows as $row)
                            @php
                                $employee = $row['employee'];
                                $daily = $row['daily'];
                                $dailyStatus = DailyAttendanceStatus::tryFrom($daily['status']);
                                $clockIn = $daily['events']->first(fn ($event) => $event->type === AttendanceType::ClockIn);
                                $clockOut = $daily['events']->first(fn ($event) => $event->type === AttendanceType::ClockOut);
                                $employeeName = $employee->user?->name ?? 'Pegawai #'.$employee->id;
                                $desktopModalName = 'daily-correction-desktop-'.$employee->id;
                            @endphp
                            <tbody wire:key="daily-attendance-desktop-{{ $employee->id }}" x-data="{ expanded: false }" class="divide-y divide-sanmal-border/60 border-b border-sanmal-border/60 last:border-b-0 dark:divide-sanmal-border-dark/40 dark:border-sanmal-border-dark/40">
                                <tr class="align-middle transition-colors duration-150 hover:bg-sanmal-surface-secondary/60 dark:hover:bg-sanmal-surface-elevated-dark/60">
                                    <th scope="row" class="px-3 first:!ps-5 py-3.5 font-medium">
                                        <div class="flex min-w-0 items-center gap-3">
                                            <x-ui.avatar :name="$employeeName" size="sm" />
                                            <div class="min-w-0">
                                                <p class="truncate text-sm font-semibold text-sanmal-text-primary">{{ $employeeName }}</p>
                                                <p class="text-xs text-sanmal-text-muted">{{ __('ID Pegawai:') }} <span class="tabular-nums">{{ $employee->employee_number ?? $employee->id }}</span></p>
                                            </div>
                                        </div>
                                    </th>
                                    <td class="px-3 py-3.5">
                                        <x-ui.status-badge :status="$dailyStatus" fallback-label="{{ $daily['label'] }}" />
                                        @if (filled($daily['reason'] ?? null))
                                            <p class="mt-1 max-w-xs text-xs text-sanmal-text-secondary" title="{{ $daily['reason'] }}">
                                                {{ Str::limit($daily['reason'], 90) }}
                                            </p>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-3.5">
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
                                    <td class="whitespace-nowrap px-3 py-3.5">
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
                                    <td class="whitespace-nowrap px-3 py-3.5 font-mono text-sm font-medium tabular-nums text-sanmal-text-primary">
                                        @if ($daily['duration_label'] !== null)
                                            <div>{{ $daily['duration_label'] }}</div>
                                        @else
                                            <span class="text-sanmal-text-muted" title="{{ __('Belum ada pasangan Clock In dan Clock Out yang valid.') }}">&mdash;</span>
                                        @endif
                                        @if (($daily['overtime_minutes'] ?? 0) > 0 && filled($daily['overtime_label'] ?? null))
                                            <p class="mt-0.5 text-xs font-semibold text-sanmal-brand-blue">+ {{ __('Lembur') }} {{ $daily['overtime_label'] }}</p>
                                        @endif
                                    </td>
                                    <td class="px-3 py-3.5">
                                        @if ($row['activity']['activity_count'] > 0)
                                            <x-ui.badge color="neutral">{{ number_format($row['activity']['activity_count']) }} {{ __('aktivitas') }}</x-ui.badge>
                                        @else
                                            <span class="text-sanmal-text-muted">&mdash;</span>
                                        @endif
                                    </td>
                                    <td class="px-3 last:!pe-5 py-3.5 text-right">
                                        <div class="flex items-center justify-end gap-1">
                                            @if ($employee->user_id !== auth()->id())
                                                <x-admin.rekap-kehadiran.contextual-correction-modal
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
                                    class="bg-sanmal-surface-secondary/60 dark:bg-sanmal-surface-secondary-dark/45"
                                >
                                    <td colspan="7" class="px-5 py-4">
                                        <x-admin.rekap-kehadiran.row-detail-panel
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
                </div>
                <div class="hidden border-t border-sanmal-border bg-sanmal-surface-card px-5 py-3 dark:border-sanmal-border-dark/60 dark:bg-sanmal-surface-card-dark lg:block">
                    {{ $rows->links('livewire::tailwind', ['variant' => 'integrated']) }}
                </div>
            @else
                <div class="border-t border-sanmal-border px-4 py-6 dark:border-sanmal-border-dark lg:border-t-0 sm:px-5">
                    <x-ui.empty-state dashed class="w-full">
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
        </div>
    </x-ui.card>

    <div
        wire:loading.class="opacity-60 pointer-events-none"
        wire:target="{{ $loadingTargets }}"
        class="transition-opacity duration-150 motion-reduce:transition-none lg:hidden"
    >
        @if ($isMonthlyReviewActive)
            <x-admin.rekap-kehadiran.daily-review-queue
                :items="$monthlyQueueItems"
                :active-month-label="$activeMonthLabel"
                :search="$search"
                variant="mobile"
            />
        @elseif ($rows->count() > 0)
            <div class="daily-attendance-mobile-list grid gap-3">
                @foreach ($rows as $row)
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
                                {{ Str::limit($daily['reason'], 90) }}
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
                                    <x-admin.rekap-kehadiran.contextual-correction-modal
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
                            <x-admin.rekap-kehadiran.row-detail-panel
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
                    {{ $rows->links('livewire::tailwind', ['variant' => 'minimal']) }}
                </div>
            </div>
        @endif
    </div>
</div>
