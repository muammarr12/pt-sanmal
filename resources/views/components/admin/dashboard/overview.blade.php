@props([
    'today',
    'todayDate',
    'activeEmployees',
    'presentToday',
    'incompleteToday',
    'needsReviewToday',
    'noRecordToday',
    'onLeaveToday' => 0,
    'reportingTimezone' => null,
    'timezoneLabel' => 'WITA',
    'pendingLeave' => 0,
    'pendingOvertime' => 0,
    'pendingPasswordResets' => 0,
    'recentAttendance',
    'needsReviewItems' => null,
    'needsReviewCount' => 0,
])

@php
    use App\Support\DisplayDateTime;
    use App\Support\IndonesianDate;

    $resolvedTimezone = $reportingTimezone ?? config('sanmal.reporting_timezone', 'Asia/Makassar');
    $needsReviewCollection = $needsReviewItems ?? collect();

    // Definisi baris antrean tindakan: key harus cocok dengan key di objek
    // `metrics` (pages/dashboard.blade.php) agar hitungan tetap reaktif terhadap event Echo.
    $queueItems = collect([
        [
            'key' => 'pendingLeave',
            'label' => __('Permohonan menunggu'),
            'description' => __('Izin & cuti perlu ditinjau'),
            'emptyDescription' => __('Tidak ada antrean'),
            'href' => route('admin.pengajuan', ['tab' => 'permohonan', 'status' => 'pending']),
            'icon' => 'document-text',
            'activeSurfaceClass' => 'bg-sanmal-warning-surface text-sanmal-warning-text',
            'activeCountClass' => 'text-sanmal-warning',
            'count' => $pendingLeave,
        ],
        [
            'key' => 'pendingOvertime',
            'label' => __('Persetujuan lembur menunggu'),
            'description' => __('Pengajuan lembur menunggu'),
            'emptyDescription' => __('Tidak ada antrean'),
            'href' => route('admin.pengajuan', ['tab' => 'lembur', 'status' => 'pending']),
            'icon' => 'bolt',
            'activeSurfaceClass' => 'bg-sanmal-warning-surface text-sanmal-warning-text',
            'activeCountClass' => 'text-sanmal-warning',
            'count' => $pendingOvertime,
        ],
        [
            'key' => 'pendingPasswordResets',
            'label' => __('Reset kata sandi menunggu'),
            'description' => __('Permintaan akses akun'),
            'emptyDescription' => __('Tidak ada antrean'),
            'href' => route('admin.pengajuan', ['tab' => 'reset-password', 'status' => 'pending']),
            'icon' => 'key',
            'activeSurfaceClass' => 'bg-sanmal-info-surface text-sanmal-info-text',
            'activeCountClass' => 'text-sanmal-info-text',
            'count' => $pendingPasswordResets,
        ],
    ]);
@endphp

<x-ui.page-header :title="__('Dashboard Administrasi')" :description="$today">
    <x-ui.button
        :href="route('admin.pengajuan')"
        variant="outline"
        icon="inbox-stack"
        class="w-full justify-center sm:flex-1 md:w-auto md:flex-none"
        wire:navigate
    >
        {{ __('Pusat Pengajuan') }}
    </x-ui.button>
    <x-ui.button
        :href="route('admin.rekap-harian', ['date' => $todayDate])"
        variant="primary"
        icon="calendar"
        class="w-full justify-center sm:flex-1 md:w-auto md:flex-none"
        wire:navigate
    >
        {{ __('Lihat kehadiran hari ini') }}
    </x-ui.button>
</x-ui.page-header>

<div class="grid min-w-0 grid-cols-1 gap-4 xl:grid-cols-[minmax(0,1.25fr)_minmax(0,1fr)] xl:items-stretch">
    <x-admin.dashboard.operational-hero
        :today-date="$todayDate"
        :active-employees="$activeEmployees"
        :present-today="$presentToday"
        :incomplete-today="$incompleteToday"
        :needs-review-today="$needsReviewToday"
        :no-record-today="$noRecordToday"
        :on-leave-today="$onLeaveToday"
        :reporting-timezone="$resolvedTimezone"
        :timezone-label="$timezoneLabel"
    />

    <x-admin.dashboard.action-queue :items="$queueItems" />
</div>

<div class="grid min-w-0 grid-cols-1 gap-4 xl:grid-cols-[minmax(0,1.25fr)_minmax(0,1fr)] xl:items-stretch">
    <section aria-labelledby="recent-attendance-heading" class="min-w-0 xl:h-full">
        <x-ui.card padding="p-0" class="flex h-full flex-col overflow-hidden rounded-xl border border-sanmal-border dark:border-sanmal-border-dark">
            <div class="flex flex-col gap-2 border-b border-sanmal-border px-4 py-4 dark:border-sanmal-border-dark sm:flex-row sm:items-center sm:justify-between sm:px-5">
                <div>
                    <h2 id="recent-attendance-heading" class="text-base font-semibold tracking-tight text-[var(--sanmal-text-primary)]">{{ __('Aktivitas absensi terbaru') }}</h2>
                    <p class="mt-0.5 text-xs text-[var(--sanmal-text-muted)]">{{ __('Catatan masuk, lembur, dan pulang yang tercatat hari ini') }}</p>
                </div>
                <a href="{{ route('admin.rekap-harian', ['date' => $todayDate]) }}" wire:navigate class="sanmal-link shrink-0 text-sm font-semibold">
                    {{ __('Buka daftar') }}
                </a>
            </div>

            <div class="flex flex-1 flex-col divide-y divide-sanmal-border dark:divide-sanmal-border-dark">
                @forelse ($recentAttendance as $record)
                    @php
                        $recordIcon = match ($record->type->value) {
                            'clock_in' => 'arrow-right-start-on-rectangle',
                            'clock_out' => 'arrow-left-start-on-rectangle',
                            'overtime_start' => 'bolt',
                            default => 'clock',
                        };
                        $recordIconStyle = match ($record->type->value) {
                            'clock_in' => 'bg-sanmal-success-surface text-sanmal-success-text',
                            'overtime_start' => 'bg-sanmal-warning-surface text-sanmal-warning-text',
                            default => 'bg-sanmal-icon-surface text-sanmal-icon-neutral',
                        };
                    @endphp
                    <div class="flex min-w-0 items-center justify-between gap-3 px-4 py-3.5 sm:px-5">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="flex size-9 shrink-0 items-center justify-center rounded-full {{ $recordIconStyle }}">
                                <flux:icon :name="$recordIcon" class="size-4" aria-hidden="true" />
                            </span>
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="truncate font-semibold text-[var(--sanmal-text-primary)]">{{ $record->employee?->user?->name ?? __('Pegawai tidak ditemukan') }}</p>
                                    <x-ui.badge size="sm" class="shrink-0">{{ $record->work_type->label() }}</x-ui.badge>
                                </div>
                                <p class="mt-0.5 truncate text-xs text-[var(--sanmal-text-muted)]">
                                    {{ $record->type->label() }}
                                </p>
                            </div>
                        </div>

                        <div class="shrink-0 text-right">
                            <p class="sanmal-numeric text-base font-semibold leading-tight text-[var(--sanmal-text-primary)]">
                                <time datetime="{{ $record->effectiveRecordedAtLocal()->toIso8601String() }}" aria-label="{{ IndonesianDate::format($record->effectiveRecordedAtLocal(), 'd M Y, H:i') }}">
                                    {{ $record->effectiveRecordedAtLocal()->format('H:i') }}
                                </time>
                            </p>
                            <p class="mt-0.5 text-xs text-[var(--sanmal-text-muted)]">{{ DisplayDateTime::abbreviation($record->effectiveTimezone()) }}</p>
                        </div>
                    </div>
                @empty
                    <div class="flex flex-1 items-center justify-center">
                        <x-ui.empty-state flat icon="clock" :title="__('Belum ada catatan absensi hari ini.')" class="py-10">
                            {{ __('Catatan masuk dan pulang akan muncul di sini setelah pegawai melakukan absensi.') }}
                        </x-ui.empty-state>
                    </div>
                @endforelse
            </div>
        </x-ui.card>
    </section>

    <section aria-labelledby="needs-review-heading" class="min-w-0 xl:h-full">
        <x-ui.card padding="p-0" class="flex h-full flex-col overflow-hidden rounded-xl border border-sanmal-border dark:border-sanmal-border-dark">
            <div class="flex items-center justify-between gap-3 border-b border-sanmal-border px-4 py-4 dark:border-sanmal-border-dark sm:px-5">
                <div class="min-w-0">
                    <h2 id="needs-review-heading" class="text-base font-semibold tracking-tight text-[var(--sanmal-text-primary)]">{{ __('Perlu ditinjau (bulan ini)') }}</h2>
                    <p class="mt-0.5 text-xs text-[var(--sanmal-text-muted)]">{{ __('Anomali absensi dan lembur yang perlu tinjauan admin') }}</p>
                </div>
                <span class="shrink-0 rounded-full bg-sanmal-warning-surface px-2.5 py-0.5 text-xs font-medium sanmal-numeric text-sanmal-warning-text">
                    {{ $needsReviewCount }}
                </span>
            </div>

            <div class="flex flex-1 flex-col divide-y divide-sanmal-border dark:divide-sanmal-border-dark">
                @forelse ($needsReviewCollection as $item)
                    <a
                        href="{{ route('admin.rekap-harian', ['date' => $item['date'], 'status' => 'needs_review']) }}"
                        wire:navigate
                        class="group block min-w-0 px-4 py-3.5 transition-colors hover:bg-sanmal-surface-secondary/70 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-[var(--sanmal-focus)] motion-reduce:transition-none sm:px-5"
                    >
                        <div class="flex min-w-0 flex-wrap items-center justify-between gap-x-2 gap-y-1">
                            <p class="min-w-0 truncate text-sm font-semibold text-[var(--sanmal-text-primary)]">{{ $item['name'] }}</p>
                            <div class="flex shrink-0 items-center gap-1.5">
                                <x-ui.badge size="sm" color="warning" class="sanmal-numeric">{{ $item['dateLabel'] }}</x-ui.badge>
                                <x-ui.status-badge :status="$item['status']" size="sm" />
                            </div>
                        </div>
                        <p class="mt-0.5 truncate text-xs text-[var(--sanmal-text-muted)]">
                            {{ implode(' · ', array_filter([$item['employeeNumber'], $item['position']])) ?: __('Pegawai aktif') }}
                        </p>
                        @if (filled($item['reason'] ?? null))
                            <p class="mt-1 line-clamp-2 text-xs leading-relaxed text-[var(--sanmal-text-secondary)]">
                                {{ $item['reason'] }}
                            </p>
                        @endif
                    </a>
                @empty
                    <div class="flex flex-1 items-center justify-center">
                        <x-ui.empty-state flat icon="check-circle" :title="__('Tidak ada catatan perlu ditinjau.')" class="py-10">
                            {{ __('Semua catatan kehadiran bulan ini telah terverifikasi atau masih berjalan normal.') }}
                        </x-ui.empty-state>
                    </div>
                @endforelse
            </div>

            @if ($needsReviewCount > 0)
                <div class="flex items-center justify-between gap-2 border-t border-sanmal-border bg-sanmal-surface-primary px-4 py-3 text-xs dark:border-sanmal-border-dark dark:bg-sanmal-surface-secondary-dark/60 sm:px-5">
                    <span class="sanmal-numeric text-[var(--sanmal-text-muted)]">
                        {{ __('Menampilkan :shown dari :total catatan', ['shown' => $needsReviewCollection->count(), 'total' => $needsReviewCount]) }}
                    </span>
                    <a href="{{ route('admin.rekap-harian', ['date' => $todayDate, 'reviewScope' => 'month', 'status' => 'needs_review']) }}" wire:navigate class="sanmal-link font-semibold">
                        {{ __('Lihat rekap') }}
                    </a>
                </div>
            @endif
        </x-ui.card>
    </section>
</div>
