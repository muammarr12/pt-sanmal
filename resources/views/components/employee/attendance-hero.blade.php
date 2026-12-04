@props([
    'todayStatus',
    'todayStatusEnum' => null,
    'statusPresentation',
    'todayClockIn' => null,
    'todayClockOut' => null,
    'todayDurationMinutes' => null,
    'todayIsRunning' => false,
    'todayPlace' => null,
    'todayWorkType' => null,
    'timezone' => \App\Enums\AppTimezone::Wita->value,
    'timezoneLabel' => 'WITA',
    'showTimeDetails' => false,
])

@php
    $clockInIso = $todayClockIn?->effectiveRecordedAt()->toIso8601String();
    $initialDuration = $todayDurationMinutes !== null
        ? intdiv($todayDurationMinutes, 60).'j '.str_pad((string) ($todayDurationMinutes % 60), 2, '0', STR_PAD_LEFT).'m'
        : '';
    $actionHint = match ($todayStatus['status']) {
        'incomplete' => $todayIsRunning ? __('Catat absen pulang saat pekerjaan selesai') : __('Lengkapi catatan absensi hari ini'),
        'present' => __('Lihat detail bukti atau status lembur hari ini'),
        'needs_review' => __('Periksa catatan hari ini di halaman absensi'),
        default => __('Catat jam masuk kantor atau site proyek'),
    };
@endphp

<section
    aria-labelledby="today-attendance-heading"
    data-test="employee-attendance-hero"
    x-data="employeeDashboardClock({
        timezone: @js($timezone),
        clockInIso: @js($clockInIso),
        isRunning: @js($todayIsRunning),
        initialDuration: @js($initialDuration),
    })"
>
    <div class="overflow-hidden rounded-2xl border border-sanmal-border bg-sanmal-surface-card dark:border-sanmal-border-dark dark:bg-sanmal-surface-card-dark">
        {{-- Telemetry Band: Calibration Laboratory Navy Header --}}
        <div class="sanmal-telemetry-band relative overflow-hidden border-b border-white/12 px-5 py-5 sm:px-6 sm:py-6">
            <div class="sanmal-telemetry-grid pointer-events-none absolute inset-0" aria-hidden="true"></div>
            <img
                src="{{ asset('images/sanmal-calibration-arc.svg') }}"
                alt=""
                aria-hidden="true"
                class="pointer-events-none absolute -right-4 -top-2 h-36 w-auto select-none opacity-75 sm:h-44"
            />

            <div class="relative z-10 flex flex-col gap-4">
                <div class="flex flex-wrap items-center justify-between gap-2.5">
                    <div class="flex items-center gap-2.5">
                        @if ($todayIsRunning)
                            <span class="relative flex size-2.5 shrink-0" aria-hidden="true">
                                <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-sanmal-brand-yellow opacity-75 motion-reduce:animate-none"></span>
                                <span class="relative inline-flex size-2.5 rounded-full bg-sanmal-brand-yellow"></span>
                            </span>
                        @else
                            <span class="flex size-2.5 shrink-0 rounded-full bg-sanmal-brand-blue-light/60" aria-hidden="true"></span>
                        @endif
                        <h2 id="today-attendance-heading" class="text-sm font-semibold tracking-tight text-white">
                            {{ __('Absensi hari ini') }}
                        </h2>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-2.5 py-1 text-xs font-medium sanmal-numeric text-white">
                            <flux:icon name="clock" class="size-3.5 text-sanmal-brand-yellow" aria-hidden="true" />
                            <span x-text="time ? time + ' {{ $timezoneLabel }}' : '{{ now($timezone)->format('H:i:s') }} {{ $timezoneLabel }}'">
                                {{ now($timezone)->format('H:i:s') }} {{ $timezoneLabel }}
                            </span>
                        </span>

                        <x-ui.status-badge
                            :status="$todayStatusEnum"
                            :fallback-label="$todayStatus['label']"
                            class="shrink-0 dark:ring-1 dark:ring-white/15"
                        />
                    </div>
                </div>

                <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                    <div class="min-w-0 flex-1">
                        <h3 class="text-xl font-bold leading-snug tracking-tight text-white sm:text-2xl">
                            {{ $statusPresentation['headline'] }}
                        </h3>
                        <p class="mt-1 max-w-2xl text-sm leading-relaxed text-sanmal-brand-blue-light">
                            {{ $statusPresentation['message'] }}
                        </p>

                        @if ($todayWorkType || $todayPlace)
                            <div class="mt-3 flex flex-wrap items-center gap-2 text-xs text-sanmal-brand-blue-light">
                                @if ($todayWorkType)
                                    <span class="inline-flex items-center gap-1.5 rounded-md border border-white/15 bg-white/8 px-2.5 py-1 font-medium text-white">
                                        <flux:icon name="briefcase" class="size-3.5 text-sanmal-brand-yellow" aria-hidden="true" />
                                        <span>{{ $todayWorkType->label() }}</span>
                                    </span>
                                @endif
                                @if ($todayPlace)
                                    <span class="inline-flex max-w-full items-center gap-1.5 rounded-md border border-white/15 bg-white/8 px-2.5 py-1 font-medium text-white">
                                        <flux:icon name="map-pin" class="size-3.5 shrink-0 text-sanmal-brand-blue-light" aria-hidden="true" />
                                        <span class="truncate">{{ $todayPlace }}</span>
                                    </span>
                                @endif
                            </div>
                        @endif
                    </div>

                    @if ($todayIsRunning && $initialDuration !== '')
                        <div class="shrink-0 rounded-xl border border-white/15 bg-white/8 px-4 py-2.5 text-left sm:text-right">
                            <p class="text-xs font-medium text-sanmal-brand-blue-light">{{ __('Sesi berjalan') }}</p>
                            <p class="mt-0.5 text-2xl font-semibold tracking-tight sanmal-numeric text-white" x-text="elapsed || '{{ $initialDuration }}'">
                                {{ $initialDuration }}
                            </p>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Action & Time Ledger Zone: Clean Surface for Blue Action Rule --}}
        <div class="space-y-4 px-4 py-4 sm:px-6 sm:py-5">
            @if ($showTimeDetails)
                <x-attendance.time-summary
                    :embedded="true"
                    :live-duration-binding="$todayIsRunning"
                    :clock-in-time="$todayClockIn?->effectiveRecordedAtLocal()->format('H:i') ?? '—:—'"
                    :clock-out-time="$todayClockOut?->effectiveRecordedAtLocal()->format('H:i') ?? '—:—'"
                    :worked-minutes="$todayDurationMinutes"
                    :clock-in-datetime="$todayClockIn?->effectiveRecordedAtLocal()->toIso8601String()"
                    :clock-out-datetime="$todayClockOut?->effectiveRecordedAtLocal()->toIso8601String()"
                    :clock-in-label="__('Jam masuk')"
                    :clock-out-label="__('Jam pulang')"
                    :worked-label="__('Durasi')"
                    :clock-in-caption="$todayClockIn ? __('Tercatat') : __('Belum tercatat')"
                    :clock-out-caption="$todayClockOut ? __('Tercatat') : __('Belum tercatat')"
                    :worked-caption="$todayIsRunning ? __('Berjalan') : __('Selesai')"
                    :show-duration="$todayDurationMinutes !== null && $todayStatus['status'] !== 'needs_review'"
                />
            @endif

            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-sm text-[var(--sanmal-text-secondary)]">
                    {{ $actionHint }}
                </p>

                <div class="flex flex-wrap items-center gap-2.5">
                    @if ($todayStatus['status'] === 'no_record')
                        <x-ui.button
                            :href="route('permohonan.create')"
                            variant="outline"
                            icon="document-plus"
                            wire:navigate
                            class="min-h-11 flex-1 justify-center sm:flex-initial"
                        >
                            {{ __('Ajukan izin/cuti') }}
                        </x-ui.button>
                    @endif

                    <x-ui.button
                        :href="route('absensi')"
                        variant="primary"
                        icon="clock"
                        wire:navigate
                        class="min-h-12 flex-1 justify-center px-6 text-sm sm:flex-initial"
                    >
                        {{ __('Buka Absensi') }}
                    </x-ui.button>
                </div>
            </div>
        </div>
    </div>
</section>
