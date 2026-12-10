@props([
    'selectedEmployee',
    'monthlyReport',
    'employees',
    'employeeId',
    'month',
    'monthlyFilter',
    'activeMonth',
])

@php
    use App\Enums\AppTimezone;
    use App\Enums\AttendanceType;
    use App\Enums\DailyAttendanceStatus;
    use Carbon\CarbonImmutable;
    use Illuminate\Support\Str;

    $mSummary = $monthlyReport['summary'];
    $mRows = $monthlyReport['rows'];
    $monthlyHeaderClass = 'bg-sanmal-surface-secondary/40 dark:bg-sanmal-surface-secondary-dark/40 px-3 first:!ps-5 last:!pe-5 py-3 text-xs font-semibold text-sanmal-text-muted border-b border-sanmal-border dark:border-sanmal-border-dark/60';
    $loadingTargets = 'switchMode,openMonthlyFor,employeeId,month,monthlyFilter';
@endphp

<div class="space-y-4 sm:space-y-5">
    <section aria-label="{{ __('Ringkasan payroll bulanan pegawai') }}" class="grid grid-cols-2 gap-2.5 sm:grid-cols-5 sm:gap-3">
        <x-ui.metric :label="__('Hadir')" :value="number_format($mSummary['present_days']).' '.__('hari')" icon="check-circle" tone="brand" />
        <x-ui.metric :label="__('Total jam kerja')" :value="$mSummary['work_label']" icon="clock" tone="brand" />
        <x-ui.metric :label="__('Total lembur')" :value="$mSummary['overtime_label']" icon="bolt" tone="brand" />
        <button
            type="button"
            wire:click="$set('monthlyFilter', '{{ $monthlyFilter === 'needs_review' ? 'all' : 'needs_review' }}')"
            @class([
                'group cursor-pointer rounded-xl text-left transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sanmal-focus',
                'ring-2 ring-sanmal-warning/40' => $monthlyFilter === 'needs_review',
            ])
            aria-pressed="{{ $monthlyFilter === 'needs_review' ? 'true' : 'false' }}"
        >
            <x-ui.metric
                :label="__('Perlu ditinjau')"
                :value="number_format($mSummary['needs_review_days']).' '.__('hari')"
                icon="exclamation-triangle"
                :tone="$mSummary['needs_review_days'] > 0 || $monthlyFilter === 'needs_review' ? 'warning' : 'brand'"
                @class([
                    'h-full transition-colors',
                    '!border-sanmal-warning !bg-sanmal-warning-surface/75 dark:!border-sanmal-warning dark:!bg-sanmal-warning-surface/40' => $monthlyFilter === 'needs_review',
                    '!border-sanmal-warning/65 dark:!border-sanmal-warning/60 group-hover:!bg-sanmal-warning-surface/35' => $monthlyFilter !== 'needs_review' && $mSummary['needs_review_days'] > 0,
                    'group-hover:border-sanmal-warning/50 group-hover:bg-sanmal-surface-secondary/50' => $monthlyFilter !== 'needs_review' && $mSummary['needs_review_days'] === 0,
                ])
            />
        </button>
        <x-ui.metric class="col-span-2 sm:col-span-1" :label="__('Izin / Sakit / Cuti')" :value="number_format($mSummary['non_present_days']).' '.__('hari')" icon="calendar" tone="brand" />
    </section>

    {{-- Unified Filter Toolbar + Monthly Table Card (Desktop) / Filter Card (Mobile) --}}
    <x-ui.card padding="p-0" class="overflow-hidden">
        <div class="space-y-3 bg-sanmal-surface-card px-4 py-4 dark:border-sanmal-border-dark dark:bg-sanmal-surface-card-dark sm:px-5 lg:border-b lg:border-sanmal-border">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-12 sm:items-end">
                <div class="sm:col-span-7 lg:col-span-8">
                    <x-ui.select
                        name="monthly-employee"
                        :label="__('Pilih pegawai')"
                        wire:model.live="employeeId"
                    >
                        @foreach ($employees as $empOption)
                            <flux:select.option value="{{ $empOption->id }}">
                                {{ $empOption->user?->name ?? 'Pegawai #'.$empOption->id }}
                                @if (filled($empOption->employee_number))
                                    ({{ $empOption->employee_number }})
                                @endif
                            </flux:select.option>
                        @endforeach
                    </x-ui.select>
                </div>

                <div class="sm:col-span-5 lg:col-span-4">
                    <flux:field>
                        <flux:label>{{ __('Bulan') }}</flux:label>
                        <input
                            type="month"
                            name="month"
                            wire:model.live="month"
                            class="min-h-10 w-full rounded-lg border border-[var(--sanmal-control-border)] bg-[var(--color-sanmal-surface-primary)] px-3 py-2 text-sm text-[var(--sanmal-text-primary)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sanmal-focus dark:bg-[var(--color-sanmal-surface-inset-dark)]"
                        />
                        @error('month')
                            <span class="mt-1 block text-xs text-sanmal-danger-text" role="alert">{{ $message }}</span>
                        @enderror
                    </flux:field>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="{{ __('Filter tampilan tanggal bulanan') }}">
                    <span class="mr-1 hidden text-xs font-medium text-sanmal-text-muted sm:inline">{{ __('Tampilkan:') }}</span>

                    <button
                        type="button"
                        wire:click="$set('monthlyFilter', 'all')"
                        aria-pressed="{{ $monthlyFilter === 'all' ? 'true' : 'false' }}"
                        @class([
                            'inline-flex min-h-11 cursor-pointer items-center gap-1.5 rounded-lg border px-3 text-xs font-medium whitespace-nowrap transition-colors duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)] sm:min-h-9 sm:text-sm',
                            'border-sanmal-brand-blue bg-sanmal-brand-blue font-semibold text-white shadow-xs' => $monthlyFilter === 'all',
                            'border-sanmal-control-border bg-sanmal-surface-primary text-sanmal-text-secondary hover:border-sanmal-brand-blue hover:text-[var(--sanmal-text-primary)] dark:border-sanmal-control-border dark:bg-transparent' => $monthlyFilter !== 'all',
                        ])
                    >
                        {{ __('Semua tanggal') }}
                    </button>

                    <button
                        type="button"
                        wire:click="$set('monthlyFilter', 'needs_review')"
                        aria-pressed="{{ $monthlyFilter === 'needs_review' ? 'true' : 'false' }}"
                        @class([
                            'inline-flex min-h-11 cursor-pointer items-center gap-1.5 rounded-lg border px-3 text-xs font-medium whitespace-nowrap transition-colors duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)] sm:min-h-9 sm:text-sm',
                            'border-sanmal-warning bg-sanmal-warning-surface font-semibold text-sanmal-warning-text shadow-xs' => $monthlyFilter === 'needs_review',
                            'border-sanmal-control-border bg-sanmal-surface-primary text-sanmal-text-secondary hover:border-sanmal-warning/60 hover:text-[var(--sanmal-text-primary)] dark:border-sanmal-control-border dark:bg-transparent' => $monthlyFilter !== 'needs_review',
                        ])
                    >
                        <flux:icon name="exclamation-triangle" class="size-3.5 shrink-0 text-sanmal-warning-text" aria-hidden="true" />
                        <span>{{ __('Perlu ditinjau') }}</span>
                        <span class="rounded-full bg-sanmal-warning-surface px-1.5 py-0.5 text-xs font-semibold sanmal-numeric text-sanmal-warning-text dark:bg-sanmal-surface-card-dark">
                            {{ number_format($mSummary['needs_review_days']) }}
                        </span>
                    </button>

                    <button
                        type="button"
                        wire:click="$set('monthlyFilter', 'has_activity')"
                        aria-pressed="{{ $monthlyFilter === 'has_activity' ? 'true' : 'false' }}"
                        @class([
                            'inline-flex min-h-11 cursor-pointer items-center gap-1.5 rounded-lg border px-3 text-xs font-medium whitespace-nowrap transition-colors duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)] sm:min-h-9 sm:text-sm',
                            'border-sanmal-brand-blue bg-sanmal-brand-blue font-semibold text-white shadow-xs' => $monthlyFilter === 'has_activity',
                            'border-sanmal-control-border bg-sanmal-surface-primary text-sanmal-text-secondary hover:border-sanmal-brand-blue hover:text-[var(--sanmal-text-primary)] dark:border-sanmal-control-border dark:bg-transparent' => $monthlyFilter !== 'has_activity',
                        ])
                    >
                        {{ __('Ada catatan') }}
                    </button>
                </div>

                <span wire:loading.delay wire:target="{{ $loadingTargets }}" class="inline-flex items-center gap-1.5 text-xs text-sanmal-text-muted" role="status">
                    <span class="size-2 rounded-full bg-sanmal-brand-blue animate-pulse"></span>
                    {{ __('Memperbarui data...') }}
                </span>
            </div>
        </div>

        <div
            wire:loading.class="opacity-60 pointer-events-none"
            wire:target="{{ $loadingTargets }}"
            class="transition-opacity duration-150 motion-reduce:transition-none"
        >
            @if ($selectedEmployee !== null && $mRows->count() > 0)
                <div class="hidden overflow-x-auto lg:block" role="region" aria-label="{{ __('Daftar rekap bulanan pegawai') }}" tabindex="0">
                    <table aria-label="{{ __('Daftar rekap bulanan pegawai') }}" class="sanmal-table w-full min-w-0 border-collapse text-left text-sm">
                        <thead class="bg-sanmal-surface-secondary/40 dark:bg-sanmal-surface-secondary-dark/40">
                            <tr>
                                @foreach (['Tanggal', 'Status', 'Masuk', 'Pulang', 'Durasi & Lembur', 'Aksi'] as $heading)
                                    <th scope="col" class="whitespace-nowrap {{ $monthlyHeaderClass }} {{ $heading === 'Aksi' ? 'text-right' : '' }}">{{ __($heading) }}</th>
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
                            <tbody wire:key="monthly-attendance-desktop-{{ $mDesktopKey }}" x-data="{ expanded: false }" class="divide-y divide-sanmal-border/60 border-b border-sanmal-border/60 last:border-b-0 dark:divide-sanmal-border-dark/40 dark:border-sanmal-border-dark/40">
                                <tr class="align-middle transition-colors duration-150 hover:bg-sanmal-surface-secondary/60 dark:hover:bg-sanmal-surface-elevated-dark/60">
                                    <th scope="row" class="whitespace-nowrap px-3 first:!ps-5 py-3.5 font-semibold text-sanmal-text-primary">
                                        {{ $rowDateLabel }}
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
                                            <div class="font-mono text-sm tabular-nums text-sanmal-text-primary">
                                                {{ $clockIn->effectiveRecordedAtLocal()->format('H:i') }}
                                                <span class="text-xs text-sanmal-text-muted">{{ AppTimezone::abbreviationFor($clockIn->effectiveTimezone()) }}</span>
                                            </div>
                                            <p class="text-xs text-sanmal-text-muted">{{ $clockIn->effectiveWorkType()->label() }}</p>
                                        @else
                                            <span class="text-sanmal-text-muted">&mdash;</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-3.5">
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
                                    <td class="whitespace-nowrap px-3 py-3.5 font-mono text-sm font-medium tabular-nums text-sanmal-text-primary">
                                        <div>{{ $daily['duration_label'] ?? '—' }}</div>
                                        @if (($daily['overtime_minutes'] ?? 0) > 0 && filled($daily['overtime_label'] ?? null))
                                            <p class="mt-0.5 text-xs font-semibold text-sanmal-brand-blue">+ {{ __('Lembur') }} {{ $daily['overtime_label'] }}</p>
                                        @endif
                                    </td>
                                    <td class="px-3 last:!pe-5 py-3.5 text-right">
                                        <div class="flex items-center justify-end gap-1">
                                            @if ($selectedEmployee->user_id !== auth()->id())
                                                <x-admin.rekap-kehadiran.contextual-correction-modal
                                                    :employee="$selectedEmployee"
                                                    :daily="$daily"
                                                    :date="$rowDate"
                                                    variant="desktop"
                                                    :row-key="$mDesktopKey"
                                                    redirect-mode="monthly"
                                                    :redirect-month="$activeMonth"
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
                                <tr x-cloak x-show="expanded" class="bg-sanmal-surface-secondary/60 dark:bg-sanmal-surface-secondary-dark/45">
                                    <td colspan="6" class="px-5 py-4">
                                        <x-admin.rekap-kehadiran.row-detail-panel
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
                </div>
            @else
                <div class="border-t border-sanmal-border px-4 py-6 dark:border-sanmal-border-dark lg:border-t-0 sm:px-5">
                    <x-ui.empty-state dashed class="w-full">
                        {{ __('Tidak ada data tanggal yang sesuai dengan filter bulanan ini.') }}
                    </x-ui.empty-state>
                </div>
            @endif
        </div>
    </x-ui.card>

    @if ($selectedEmployee !== null && $mRows->count() > 0)
        <div
            wire:loading.class="opacity-60 pointer-events-none"
            wire:target="{{ $loadingTargets }}"
            class="grid gap-3 transition-opacity duration-150 motion-reduce:transition-none lg:hidden"
        >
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
                        <p class="mt-1 text-xs text-sanmal-text-secondary">{{ Str::limit($daily['reason'], 90) }}</p>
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
                                <x-admin.rekap-kehadiran.contextual-correction-modal
                                    :employee="$selectedEmployee"
                                    :daily="$daily"
                                    :date="$rowDate"
                                    variant="mobile"
                                    :row-key="$mMobileKey"
                                    redirect-mode="monthly"
                                    :redirect-month="$activeMonth"
                                    :redirect-employee-id="$selectedEmployee->id"
                                />
                            @else
                                <span class="px-2 text-xs text-sanmal-text-muted">{{ __('Akun sendiri') }}</span>
                            @endif
                        </div>
                    </div>

                    <div x-cloak x-show="expanded" class="mt-4 border-t border-sanmal-border pt-4">
                        <x-admin.rekap-kehadiran.row-detail-panel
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
    @endif
</div>
