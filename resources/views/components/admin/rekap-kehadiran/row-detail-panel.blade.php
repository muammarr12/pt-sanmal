@props([
    'employee',
    'daily',
    'activity',
    'date',
    'modalName',
    'variant' => 'desktop',
    'showMonthlyShortcut' => false,
])

@php
    use App\Enums\AppTimezone;
    use App\Enums\AttendanceRecordSource;
    use App\Enums\GeoLocationStatus;

    $employeeName = $employee->user?->name ?? 'Pegawai #'.$employee->id;
    /** @var \Illuminate\Support\Collection<int, \App\Models\AttendanceRecord> $events */
    $events = $daily['events'] ?? collect();
    $activityItems = array_values(array_filter(
        $activity['items'] ?? [],
        static fn (array $item): bool => ($item['kind'] ?? null) !== 'attendance',
    ));
@endphp

<section
    aria-label="{{ __('Aktivitas pada tanggal ini untuk :name', ['name' => $employeeName]) }}"
    class="space-y-4 rounded-[var(--sanmal-dialect-radius)] border border-sanmal-border bg-sanmal-surface-card p-4"
>
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h3 class="text-sm font-semibold text-sanmal-text-primary">{{ __('Bukti absensi & aktivitas pada tanggal ini') }}</h3>
        @if ($showMonthlyShortcut)
            <x-ui.button
                type="button"
                variant="outline"
                size="sm"
                icon="calendar-days"
                icon-trailing="arrow-right"
                wire:click="openMonthlyFor({{ $employee->id }})"
            >
                {{ __('Lihat rekap 1 bulan pegawai ini') }}
            </x-ui.button>
        @endif
    </div>

    {{-- Timeline Event Absensi (Bukti Selfie, Jam + Zona Waktu, Jenis Kerja, GPS & Alamat) --}}
    @if ($events->isNotEmpty())
        <div class="space-y-2.5">
            @foreach ($events as $event)
                @php
                    $effectiveLocal = $event->effectiveRecordedAtLocal();
                    $effectiveTz = AppTimezone::abbreviationFor($event->effectiveTimezone());
                    $effectiveWork = $event->effectiveWorkType()->label();
                    $isCrossDay = $effectiveLocal->toDateString() !== $date;
                    $hasCorrection = $event->approvedCorrection !== null;
                    $originalLocal = $event->recordedAtLocal();
                    $originalTz = AppTimezone::abbreviationFor($event->timezone);
                    $isAdminCreated = $event->source === AttendanceRecordSource::Correction;
                    $lightboxName = 'selfie-lightbox-'.$variant.'-'.$event->id;
                    $gpsLabel = $isAdminCreated
                        ? __('Input Admin')
                        : ($event->location_status === GeoLocationStatus::Captured ? __('Terverifikasi') : __('Tidak tersedia'));
                @endphp

                <div class="flex flex-col justify-between gap-3 rounded-[var(--sanmal-dialect-radius)] border border-sanmal-border bg-sanmal-surface-secondary/40 p-3 sm:flex-row sm:items-center">
                    <div class="flex min-w-0 items-start gap-3">
                        @if (filled($event->selfie_path))
                            <flux:modal.trigger :name="$lightboxName">
                                <button
                                    type="button"
                                    class="group relative block shrink-0 cursor-pointer overflow-hidden rounded-lg border border-sanmal-border bg-sanmal-surface-card focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sanmal-focus"
                                    aria-label="{{ __('Perbesar foto :type :name', ['type' => $event->type->label(), 'name' => $employeeName]) }}"
                                >
                                    <img
                                        src="{{ route('admin.attendance.selfie', $event) }}"
                                        alt="{{ __('Foto :type', ['type' => $event->type->label()]) }}"
                                        class="block h-20 w-20 object-cover transition group-hover:scale-105 sm:h-24 sm:w-24"
                                        loading="lazy"
                                    />
                                </button>
                            </flux:modal.trigger>

                            <x-admin.rekap-kehadiran.selfie-lightbox-modal
                                :record="$event"
                                :employee-name="$employeeName"
                                :modal-name="$lightboxName"
                            />
                        @else
                            <div class="flex h-20 w-20 shrink-0 items-center justify-center rounded-lg border border-dashed border-sanmal-border bg-sanmal-surface-secondary text-sanmal-text-muted sm:h-24 sm:w-24">
                                <flux:icon name="camera" variant="micro" />
                            </div>
                        @endif

                        <div class="min-w-0 space-y-1 text-xs">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="text-sm font-semibold text-sanmal-text-primary">{{ $event->type->label() }}</span>
                                <span class="font-mono text-sm font-semibold tabular-nums text-sanmal-text-primary">
                                    {{ $effectiveLocal->format('H:i') }} {{ $effectiveTz }}
                                </span>
                                @if ($isCrossDay)
                                    <x-ui.badge size="sm" color="warning">(+1 hari)</x-ui.badge>
                                @endif
                                <x-ui.badge size="sm" color="neutral">{{ $effectiveWork }}</x-ui.badge>
                                @if ($isAdminCreated || $hasCorrection)
                                    <x-ui.badge size="sm" color="warning">{{ __('Koreksi Admin') }}</x-ui.badge>
                                @endif
                            </div>

                            @if ($hasCorrection)
                                <p class="text-sanmal-text-muted">
                                    {{ __('Bukti asli:') }}
                                    <span class="font-mono tabular-nums">{{ $originalLocal->locale('id')->translatedFormat('d M Y, H:i') }} {{ $originalTz }}</span>
                                    ({{ $event->work_type->label() }})
                                </p>
                            @endif

                            <p class="text-sanmal-text-secondary">
                                {{ __('GPS:') }}
                                <strong class="{{ $event->location_status === GeoLocationStatus::Captured ? 'text-sanmal-success-text' : 'text-sanmal-warning-text' }}">
                                    {{ $gpsLabel }}
                                </strong>
                                @if (filled($event->address_snapshot))
                                    <span aria-hidden="true">·</span>
                                    <span>{{ $event->address_snapshot }}</span>
                                @elseif ($event->latitude !== null && $event->longitude !== null)
                                    <span aria-hidden="true">·</span>
                                    <span class="font-mono tabular-nums">{{ $event->latitude }}, {{ $event->longitude }}</span>
                                @endif
                            </p>

                            @if (filled($event->notes))
                                <p class="text-sanmal-text-muted">{{ $event->notes }}</p>
                            @endif
                        </div>
                    </div>

                    @if ($employee->user_id !== auth()->id())
                        <div class="flex shrink-0 items-center gap-2 self-end sm:self-center">
                            <x-ui.button
                                type="button"
                                variant="outline"
                                size="sm"
                                x-on:click="$dispatch('open-contextual-correction', { modal: {{ \Illuminate\Support\Js::from($modalName) }}, tab: 'edit_event', recordId: {{ $event->id }} })"
                            >
                                {{ __('Edit event ini') }}
                            </x-ui.button>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    @else
        <p class="text-xs text-sanmal-text-secondary">{{ __('Belum ada event absensi tercatat pada tanggal ini.') }}</p>
    @endif

    {{-- Aktivitas & Riwayat Terkait (Izin/Cuti, Lembur, Koreksi Admin) --}}
    @if (count($activityItems) > 0)
        <div class="border-t border-sanmal-border pt-3">
            <h4 class="text-xs font-semibold uppercase tracking-wide text-sanmal-text-muted">{{ __('Aktivitas pada tanggal ini') }}</h4>
            <ol class="mt-3 space-y-3">
                @foreach ($activityItems as $item)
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
                                        default => __('Aktivitas pegawai'),
                                    } }}
                                    <span aria-hidden="true">·</span>
                                    {{ $item['status'] }}
                                </p>
                            </div>
                            <time class="shrink-0 font-mono text-xs tabular-nums text-sanmal-text-secondary" datetime="{{ $item['occurred_at']->toIso8601String() }}">
                                {{ \App\Support\DisplayDateTime::timeOnly($item['occurred_at']) }}
                            </time>
                        </div>
                        @if (filled($item['description']))
                            <p class="mt-1.5 text-xs leading-relaxed text-sanmal-text-secondary">{{ $item['description'] }}</p>
                        @endif
                        @if ($item['action_url'])
                            <a href="{{ $item['action_url'] }}" class="sanmal-link mt-1.5 inline-flex text-xs font-medium">
                                {{ $item['kind'] === 'attendance' ? __('Lihat bukti absensi') : __('Lihat detail') }}
                            </a>
                        @endif
                    </li>
                @endforeach
            </ol>
        </div>
    @endif
</section>
