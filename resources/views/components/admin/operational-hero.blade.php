@props([
    'todayDate',
    'activeEmployees' => 0,
    'presentToday' => 0,
    'incompleteToday' => 0,
    'needsReviewToday' => 0,
    'noRecordToday' => 0,
    'onLeaveToday' => 0,
    'reportingTimezone' => \App\Enums\AppTimezone::Wita->value,
    'timezoneLabel' => 'WITA',
])

@php
    $initialPercent = $activeEmployees > 0 ? min(100, (int) round(($presentToday / $activeEmployees) * 100)) : 0;
@endphp

<section
    aria-labelledby="attendance-overview-heading"
    data-test="admin-operational-hero"
    class="min-w-0 xl:h-full"
    x-data="employeeDashboardClock({ timezone: @js($reportingTimezone) })"
>
    <div class="flex h-full flex-col overflow-hidden rounded-xl border border-sanmal-border bg-sanmal-surface-card dark:border-sanmal-border-dark dark:bg-sanmal-surface-card-dark">
        {{-- Telemetry Band: Calibration Navy Operational Header --}}
        <div class="sanmal-telemetry-band relative overflow-hidden border-b border-white/12 px-5 py-5 sm:px-6">
            <div class="sanmal-telemetry-grid pointer-events-none absolute inset-0" aria-hidden="true"></div>
            <img
                src="{{ asset('images/sanmal-calibration-arc.svg') }}"
                alt=""
                aria-hidden="true"
                class="pointer-events-none absolute -right-4 -top-2 h-36 w-auto select-none opacity-75 sm:h-40"
            />

            <div class="relative z-10 flex flex-col gap-4">
                <div class="flex flex-wrap items-center justify-between gap-2.5">
                    <div class="flex items-center gap-2">
                        <span class="flex size-2 shrink-0 rounded-full bg-sanmal-brand-yellow" aria-hidden="true"></span>
                        <p class="text-sm font-semibold text-white">{{ __('Kehadiran hari ini') }}</p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-2.5 py-1 text-xs font-medium sanmal-numeric text-white">
                            <flux:icon name="clock" class="size-3.5 text-sanmal-brand-yellow" aria-hidden="true" />
                            <span x-text="time ? time + ' {{ $timezoneLabel }}' : '{{ now($reportingTimezone)->format('H:i:s') }} {{ $timezoneLabel }}'">
                                {{ now($reportingTimezone)->format('H:i:s') }} {{ $timezoneLabel }}
                            </span>
                        </span>
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-2.5 py-1 text-xs font-medium sanmal-numeric text-white">
                            <flux:icon name="users" class="size-3.5 text-sanmal-brand-blue-light" aria-hidden="true" />
                            <span>{{ __('Pegawai aktif') }}: <span x-text="activeEmployees">{{ $activeEmployees }}</span></span>
                        </span>
                    </div>
                </div>

                <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-baseline gap-3">
                            <h2 id="attendance-overview-heading" class="text-3xl font-semibold tracking-tight sanmal-numeric text-white sm:text-4xl">
                                <span x-text="presentToday">{{ $presentToday }}</span>
                                <span class="text-lg font-medium text-sanmal-brand-blue-light">/ <span x-text="activeEmployees">{{ $activeEmployees }}</span></span>
                            </h2>
                            <span class="inline-flex items-center rounded-md border border-white/15 bg-white/10 px-2 py-0.5 text-xs font-semibold sanmal-numeric text-sanmal-brand-yellow" x-text="attendancePercent() + '%'">
                                {{ $initialPercent }}%
                            </span>
                        </div>
                        <p class="mt-1 text-sm text-sanmal-brand-blue-light">{{ __('pegawai aktif telah hadir lengkap') }}</p>
                    </div>
                </div>

                <div
                    class="h-2 w-full overflow-hidden rounded-full bg-white/15"
                    role="progressbar"
                    aria-label="{{ __('Persentase kehadiran hari ini') }}"
                    aria-valuemin="0"
                    aria-valuemax="100"
                    aria-valuenow="{{ $initialPercent }}"
                    x-bind:aria-valuenow="attendancePercent()"
                >
                    <div
                        class="h-full rounded-full bg-sanmal-brand-yellow transition-[width] motion-reduce:transition-none"
                        style="width: {{ $initialPercent }}%"
                        x-bind:style="'width: ' + attendancePercent() + '%'"
                    ></div>
                </div>
            </div>
        </div>

        {{-- Operational Status Breakdown: Paired Icon + Label + Tabular Value --}}
        <dl class="grid flex-1 grid-cols-2 gap-px bg-sanmal-border dark:bg-sanmal-border-dark sm:grid-cols-4">
            <a
                href="{{ route('admin.rekap-harian', ['date' => $todayDate, 'status' => 'incomplete']) }}"
                wire:navigate
                class="flex flex-col justify-between gap-2 bg-sanmal-surface-card px-4 py-4 transition-colors hover:bg-sanmal-surface-secondary/70 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-[var(--sanmal-focus)] dark:bg-sanmal-surface-card-dark sm:px-5"
            >
                <dt class="flex items-start gap-1.5 text-xs font-semibold leading-snug text-sanmal-warning-text">
                    <flux:icon name="clock" class="mt-0.5 size-3.5 shrink-0" aria-hidden="true" />
                    <span>{{ __('Belum lengkap') }}</span>
                </dt>
                <div>
                    <dd class="text-2xl font-semibold sanmal-numeric text-sanmal-warning" x-text="incompleteToday">{{ $incompleteToday }}</dd>
                    <p class="mt-0.5 text-xs text-[var(--sanmal-text-muted)]">{{ __('Sedang bekerja') }}</p>
                </div>
            </a>

            <a
                href="{{ route('admin.rekap-harian', ['date' => $todayDate, 'status' => 'needs_review']) }}"
                wire:navigate
                class="flex flex-col justify-between gap-2 bg-sanmal-surface-card px-4 py-4 transition-colors hover:bg-sanmal-surface-secondary/70 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-[var(--sanmal-focus)] dark:bg-sanmal-surface-card-dark sm:px-5"
            >
                <dt class="flex items-start gap-1.5 text-xs font-semibold leading-snug text-sanmal-danger-text">
                    <flux:icon name="exclamation-triangle" class="mt-0.5 size-3.5 shrink-0" aria-hidden="true" />
                    <span>{{ __('Perlu ditinjau') }}</span>
                </dt>
                <div>
                    <dd class="text-2xl font-semibold sanmal-numeric text-sanmal-danger" x-text="needsReviewToday ?? {{ (int) $needsReviewToday }}">{{ $needsReviewToday }}</dd>
                    <p class="mt-0.5 text-xs text-[var(--sanmal-text-muted)]">{{ __('Perlu verifikasi') }}</p>
                </div>
            </a>

            <a
                href="{{ route('admin.rekap-harian', ['date' => $todayDate, 'status' => 'no_record']) }}"
                wire:navigate
                class="flex flex-col justify-between gap-2 bg-sanmal-surface-card px-4 py-4 transition-colors hover:bg-sanmal-surface-secondary/70 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-[var(--sanmal-focus)] dark:bg-sanmal-surface-card-dark sm:px-5"
            >
                <dt class="flex items-start gap-1.5 text-xs font-semibold leading-snug text-[var(--sanmal-text-secondary)]">
                    <flux:icon name="minus-circle" class="mt-0.5 size-3.5 shrink-0 text-[var(--sanmal-text-muted)]" aria-hidden="true" />
                    <span>{{ __('Belum ada catatan') }}</span>
                </dt>
                <div>
                    <dd class="text-2xl font-semibold sanmal-numeric text-[var(--sanmal-text-primary)]" x-text="noRecordToday">{{ $noRecordToday }}</dd>
                    <p class="mt-0.5 text-xs text-[var(--sanmal-text-muted)]">{{ __('Belum absen masuk') }}</p>
                </div>
            </a>

            <a
                href="{{ route('admin.pengajuan', ['tab' => 'permohonan', 'status' => 'approved']) }}"
                wire:navigate
                class="flex flex-col justify-between gap-2 bg-sanmal-surface-card px-4 py-4 transition-colors hover:bg-sanmal-surface-secondary/70 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-[var(--sanmal-focus)] dark:bg-sanmal-surface-card-dark sm:px-5"
            >
                <dt class="flex items-start gap-1.5 text-xs font-semibold leading-snug text-sanmal-info-text">
                    <flux:icon name="calendar" class="mt-0.5 size-3.5 shrink-0" aria-hidden="true" />
                    <span>{{ __('Izin / Cuti / Sakit') }}</span>
                </dt>
                <div>
                    <dd class="text-2xl font-semibold sanmal-numeric text-sanmal-info-text" x-text="onLeaveToday">{{ $onLeaveToday }}</dd>
                    <p class="mt-0.5 text-xs text-[var(--sanmal-text-muted)]">{{ __('Disetujui hari ini') }}</p>
                </div>
            </a>
        </dl>

        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-sanmal-border bg-sanmal-surface-primary px-5 py-3 text-xs dark:border-sanmal-border-dark dark:bg-sanmal-surface-secondary-dark/60">
            <span class="text-[var(--sanmal-text-muted)]">{{ __('Pantauan status harian seluruh pegawai aktif') }}</span>
            <div class="flex items-center gap-4">
                <a href="{{ route('admin.kehadiran') }}" wire:navigate class="sanmal-link font-semibold">{{ __('Log kehadiran') }}</a>
                <a href="{{ route('admin.rekap-harian', ['date' => $todayDate]) }}" wire:navigate class="sanmal-link font-semibold">{{ __('Rekap harian') }}</a>
            </div>
        </div>
    </div>
</section>
