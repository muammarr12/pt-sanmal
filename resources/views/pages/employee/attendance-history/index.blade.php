<x-layouts::app :title="__('Riwayat Absensi')">
    <x-ui.page
        max-width="5xl"
        gap="5"
        x-data="{
            detailOpen: false,
            filterOpen: false,
            filterDesktopOpen: true,
            selectedEvent: null,
            lastTrigger: null,
            openEvent(event, trigger) {
                this.selectedEvent = event;
                this.lastTrigger = trigger;
                this.detailOpen = true;
                this.$nextTick(() => this.$refs.detailClose?.focus());
            },
            closeEvent() {
                this.detailOpen = false;
                this.$nextTick(() => this.lastTrigger?.focus());
            }
        }"
        x-on:keydown.escape.window="if (detailOpen) closeEvent()"
    >
        <x-ui.page-header
            :title="__('Riwayat Absensi')"
            :description="__('Lihat catatan kehadiran dan detail absensi Anda.')"
        >
        </x-ui.page-header>

        <div class="flex flex-col gap-3 sm:gap-5">
        <section aria-label="{{ __('Ringkasan kehadiran') }}" class="grid grid-cols-3 gap-2 sm:gap-3">
            <x-ui.card padding="p-3 sm:p-4" class="sanmal-metric">
                <div class="sanmal-metric-label flex min-h-8 min-w-0 items-center gap-1 text-xs leading-4 text-sanmal-text-muted sm:min-h-0 sm:gap-2 sm:whitespace-nowrap sm:text-sm sm:leading-tight">
                    <flux:icon name="calendar" class="hidden size-4 shrink-0 sm:block" />
                    {{ __('Hari hadir') }}
                </div>
                <p class="sanmal-metric-value mt-1.5 text-[1.375rem] leading-7 font-semibold sanmal-numeric text-sanmal-text-primary sm:mt-2 sm:text-2xl">{{ number_format($summary['present_days']) }}</p>
                <p class="mt-1 hidden text-xs text-sanmal-text-muted sm:block">{{ __('Termasuk penyesuaian dari admin.') }}</p>
            </x-ui.card>
            <x-ui.card padding="p-3 sm:p-4" class="sanmal-metric">
                <div class="sanmal-metric-label flex min-h-8 min-w-0 items-center gap-1 text-xs leading-4 text-sanmal-text-muted sm:min-h-0 sm:gap-2 sm:whitespace-nowrap sm:text-sm sm:leading-tight">
                    <flux:icon name="check-circle" class="hidden size-4 shrink-0 sm:block" />
                    {{ __('Absensi lengkap') }}
                </div>
                <p class="sanmal-metric-value mt-1.5 text-[1.375rem] leading-7 font-semibold sanmal-numeric text-sanmal-text-primary sm:mt-2 sm:text-2xl">{{ number_format($summary['complete_days']) }}</p>
                <p class="mt-1 hidden text-xs text-sanmal-text-muted sm:block">{{ __('Masuk dan pulang tercatat.') }}</p>
            </x-ui.card>
            <x-ui.card padding="p-3 sm:p-4" class="sanmal-metric is-warning">
                <div class="sanmal-metric-label flex min-h-8 min-w-0 items-center gap-1 text-xs leading-4 text-sanmal-text-muted sm:min-h-0 sm:gap-2 sm:whitespace-nowrap sm:text-sm sm:leading-tight">
                    <flux:icon name="exclamation-triangle" class="hidden size-4 shrink-0 sm:block" />
                    {{ __('Perlu ditinjau') }}
                </div>
                <p class="sanmal-metric-value mt-1.5 text-[1.375rem] leading-7 font-semibold sanmal-numeric text-sanmal-text-primary sm:mt-2 sm:text-2xl">{{ number_format($summary['needs_review_days']) }}</p>
                <p class="mt-1 hidden text-xs text-sanmal-text-muted sm:block">{{ __('Perlu pemeriksaan.') }}</p>
            </x-ui.card>
        </section>

        <x-ui.filter-panel
            id="attendance-history-filter-panel"
            :title="__('Filter riwayat')"
            :description="__('Atur tanggal dan urutan catatan absensi.')"
            presentation="responsive"
            desktop-model="filterDesktopOpen"
        >
            <form method="GET" action="{{ route('attendance-history.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4 lg:items-end">
                <div class="sm:col-span-2">
                    <x-ui.date-picker
                        mode="range"
                        name="from"
                        end-name="to"
                        :label="__('Rentang tanggal')"
                        :value="$filters['from']"
                        :end-value="$filters['to']"
                    />
                </div>
                <x-ui.select name="direction" label="{{ __('Urutan tanggal') }}">
                    <flux:select.option value="desc" :selected="$filters['direction'] === 'desc'">{{ __('Terbaru dahulu') }}</flux:select.option>
                    <flux:select.option value="asc" :selected="$filters['direction'] === 'asc'">{{ __('Terlama dahulu') }}</flux:select.option>
                </x-ui.select>
                <div class="flex w-full flex-col justify-end gap-2 sm:col-span-2 sm:flex-row lg:col-span-1">
                    <x-ui.button href="{{ route('attendance-history.index') }}" variant="ghost" class="w-full sm:w-auto">
                        {{ __('Reset') }}
                    </x-ui.button>
                    <x-ui.button type="submit" variant="primary" icon="funnel" class="w-full sm:w-auto">
                        {{ __('Terapkan') }}
                    </x-ui.button>
                </div>
            </form>
        </x-ui.filter-panel>

        </div>

        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <flux:heading size="lg">{{ __('Riwayat per tanggal') }}</flux:heading>
                <flux:text class="mt-1 text-sm">{{ number_format($dateGroups->total()) }} {{ __('tanggal') }}</flux:text>
            </div>
            <div class="flex w-full min-w-0 flex-row justify-end gap-2 sm:w-auto">
                <div class="w-28 shrink-0 md:hidden">
                    <x-ui.filter-toggle
                        controls="attendance-history-filter-panel"
                        :count="$activeFilterCount"
                        class="w-full whitespace-nowrap"
                    />
                </div>
                <div class="w-28 shrink-0 sm:w-auto">
                    <x-ui.export-button
                        :options="$exportOptions"
                        :confirm-title="__('Konfirmasi export riwayat absensi')"
                        :warning="__('Export memuat satu baris per tanggal yang memiliki catatan absensi. Periksa kembali rentang sebelum melanjutkan.')"
                        class="w-full whitespace-nowrap sm:w-auto"
                    />
                </div>
            </div>
        </div>

        @if ($dateGroups->isEmpty())
            <x-ui.card padding="p-5" class="text-center">
                <flux:icon.calendar-days class="mx-auto size-9 text-sanmal-brand-blue" />
                <flux:heading size="md" class="mt-3">{{ __('Belum ada riwayat') }}</flux:heading>
                <flux:text class="mt-1">{{ __('Belum ada catatan absensi pada rentang tanggal ini. Coba pilih tanggal lain.') }}</flux:text>
            </x-ui.card>
        @else
            <div class="space-y-3">
                @foreach ($dateGroups as $group)
                    @php
                        $statusColor = match ($group['status']) {
                            'present' => 'success',
                            'incomplete' => 'warning',
                            'permission' => 'info',
                            'sick' => 'warning',
                            'leave' => 'info',
                            'absent', 'needs_review' => 'danger',
                            default => 'neutral',
                        };
                    @endphp
                    <x-ui.card padding="p-0" class="overflow-hidden">
                        <article>
                        <header class="flex flex-col gap-3 border-b border-sanmal-border px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                            <div class="min-w-0">
                                <h2 class="font-semibold text-sanmal-text-primary">
                                    {{ \Illuminate\Support\Carbon::parse($group['date'])->locale('id')->translatedFormat('l, d F Y') }}
                                </h2>
                                <p class="mt-0.5 text-xs text-sanmal-text-muted">{{ $group['events']->count() }} {{ __('aktivitas') }}</p>
                            </div>
                            <x-ui.badge :color="$statusColor">{{ $group['label'] }}</x-ui.badge>
                        </header>

                        @if ($group['reason'])
                            <div class="mx-4 mt-4 rounded-[var(--sanmal-dialect-radius)] bg-sanmal-warning-surface px-3 py-2 text-sm text-sanmal-warning-text sm:mx-5">
                                <p class="font-medium">{{ __('Keterangan') }}</p>
                                <p class="mt-0.5 break-words">{{ $group['reason'] }}</p>
                            </div>
                        @endif

                        @if ($group['correction'])
                            <div class="mx-4 mt-3 rounded-[var(--sanmal-dialect-radius)] bg-sanmal-surface-secondary px-3 py-2 text-sm sm:mx-5">
                                <p class="font-medium">{{ __('Penyesuaian oleh admin') }}</p>
                                <p class="mt-0.5 break-words text-sanmal-text-secondary">{{ $group['correction']->reason }}</p>
                            </div>
                        @endif

                        @if ($group['leaveRequests']->isNotEmpty())
                            <div class="mx-4 mt-3 rounded-[var(--sanmal-dialect-radius)] bg-sanmal-surface-secondary px-3 py-2 text-sm sm:mx-5">
                                <p class="font-medium">{{ __('Izin disetujui') }}</p>
                                @foreach ($group['leaveRequests'] as $leaveRequest)
                                    <p class="mt-0.5 text-sanmal-text-secondary">{{ $leaveRequest->leaveType?->name ?? __('Permohonan') }}</p>
                                @endforeach
                            </div>
                        @endif

                        @if ($group['events']->isEmpty())
                            <div class="px-4 py-5 text-sm text-sanmal-text-muted sm:px-5">
                                <div class="flex items-center gap-2">
                                    <flux:icon name="clock" class="size-4 shrink-0" />
                                    {{ __('Belum ada catatan masuk atau pulang untuk tanggal ini.') }}
                                </div>
                            </div>
                        @else
                            <ol class="divide-y divide-sanmal-border">
                                @foreach ($group['events'] as $record)
                                    @php
                                        $hasLocationCoordinates = $record->location_status === 'captured'
                                            && is_numeric($record->latitude)
                                            && is_numeric($record->longitude)
                                            && (float) $record->latitude >= -90
                                            && (float) $record->latitude <= 90
                                            && (float) $record->longitude >= -180
                                            && (float) $record->longitude <= 180;
                                        $eventPayload = [
                                            'type' => $record->type->label(),
                                            'workType' => $record->work_type->label(),
                                            'recordedAt' => $record->recordedAtLocal()->translatedFormat('d M Y, H:i:s'),
                                            'effectiveAt' => $record->effectiveRecordedAtLocal()->translatedFormat('d M Y, H:i:s'),
                                            'hasLocationCoordinates' => $hasLocationCoordinates,
                                            'accuracy' => $record->accuracy_m,
                                            'latitude' => $record->latitude,
                                            'longitude' => $record->longitude,
                                            'location' => $record->location_name_snapshot,
                                            'client' => $record->client_name_snapshot ? trim(($record->client_code_snapshot ? $record->client_code_snapshot.' · ' : '').$record->client_name_snapshot) : null,
                                            'project' => $record->project_name_snapshot ? trim(($record->project_code_snapshot ? $record->project_code_snapshot.' · ' : '').$record->project_name_snapshot) : null,
                                            'address' => $record->address_snapshot ?: __('Alamat tidak tersedia'),
                                            'mapUrl' => $hasLocationCoordinates ? 'https://www.google.com/maps/search/?api=1&query='.urlencode($record->latitude.','.$record->longitude) : null,
                                            'photoUrl' => $record->selfie_path && ! $record->local_deleted_at ? route('attendance-history.selfie', $record) : null,
                                            'photoDownloadUrl' => $record->selfie_path ? route('attendance-history.selfie.download', $record) : null,
                                            'photoInDrive' => (bool) ($record->selfie_path && $record->local_deleted_at),
                                            'notes' => $record->notes,
                                            'hasCorrection' => $record->approvedCorrection !== null,
                                        ];
                                    @endphp
                                    <li class="flex flex-col gap-3 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                                        <div class="flex min-w-0 items-start gap-3">
                                            <span class="mt-0.5 flex size-9 shrink-0 items-center justify-center rounded-full bg-sanmal-surface-secondary text-sanmal-text-secondary">
                                                @if ($record->type->value === 'clock_in')
                                                    <flux:icon name="clock" class="size-4" />
                                                @elseif ($record->type->value === 'clock_out')
                                                    <flux:icon name="clock" class="size-4" />
                                                @else
                                                    <flux:icon name="clock" class="size-4" />
                                                @endif
                                            </span>
                                            <div class="min-w-0">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <p class="font-medium text-sanmal-text-primary">{{ $record->type->label() }}</p>
                                                    @if ($record->approvedCorrection)
                                                        <x-ui.badge color="amber">{{ __('Waktu disesuaikan') }}</x-ui.badge>
                                                    @endif
                                                </div>
                                                <p class="mt-1 text-sm sanmal-numeric text-sanmal-text-secondary">{{ $record->effectiveRecordedAtLocal()->translatedFormat('H:i') }}</p>
                                                <p class="mt-1 text-xs text-sanmal-text-muted">
                                                    {{ $record->work_type->label() }}
                                                    @if ($record->location_name_snapshot)
                                                        · {{ $record->location_name_snapshot }}
                                                    @endif
                                                </p>
                                            </div>
                                        </div>
                                        <div class="flex items-center justify-between gap-3 sm:justify-end">
                                            @if ($record->selfie_path)
                                                <span class="inline-flex items-center gap-1.5 text-xs text-sanmal-text-muted">
                                                    <flux:icon name="{{ $record->local_deleted_at ? 'cloud' : 'camera' }}" class="size-4" />
                                                    {{ $record->local_deleted_at ? __('Foto tersimpan di Drive') : __('Foto tersimpan') }}
                                                </span>
                                            @endif
                                            <button
                                                type="button"
                                                data-event="{{ base64_encode(json_encode($eventPayload, JSON_THROW_ON_ERROR)) }}"
                                                x-on:click="openEvent(JSON.parse(atob($el.dataset.event)), $el)"
                                                class="inline-flex min-h-11 items-center gap-2 rounded-[var(--sanmal-dialect-radius)] px-3 text-sm font-medium text-sanmal-link transition hover:bg-sanmal-surface-secondary focus-visible:outline-2 focus-visible:outline-sanmal-focus"
                                                aria-haspopup="dialog"
                                                aria-controls="attendance-event-detail-dialog"
                                            >
                                                {{ __('Lihat detail') }}
                                                <flux:icon name="chevron-right" class="size-4" />
                                            </button>
                                        </div>
                                    </li>
                                @endforeach
                            </ol>
                        @endif
                        </article>
                    </x-ui.card>
                @endforeach
            </div>

            @if ($dateGroups->hasPages())
                <div class="pt-2">
                    {{ $dateGroups->links('pagination::tailwind', ['compact' => true, 'label' => __('Navigasi halaman riwayat absensi')]) }}
                </div>
            @endif
        @endif

        <div
            x-show="detailOpen"
            x-cloak
            x-transition.opacity
            x-on:click.self="closeEvent()"
            x-trap.noscroll="detailOpen"
            id="attendance-event-detail-dialog"
            role="dialog"
            aria-modal="true"
            aria-labelledby="attendance-event-detail-title"
            class="fixed inset-0 z-[100] flex items-center justify-center bg-black/70 p-3 sm:p-5"
        >
            <section class="flex max-h-[calc(100dvh-1.5rem)] w-full max-w-2xl flex-col overflow-hidden rounded-[var(--sanmal-dialect-radius-lg)] bg-sanmal-surface-card shadow-2xl sm:max-h-[calc(100dvh-2.5rem)]">
                <header class="flex shrink-0 items-center justify-between gap-3 border-b border-sanmal-border px-4 py-3 sm:px-5">
                    <div class="min-w-0">
                        <h2 id="attendance-event-detail-title" class="font-semibold text-sanmal-text-primary">{{ __('Detail absensi') }}</h2>
                        <p class="text-xs text-sanmal-text-muted" x-text="selectedEvent?.type"></p>
                    </div>
                    <button
                        type="button"
                        x-ref="detailClose"
                        x-on:click="closeEvent()"
                        class="flex size-9 shrink-0 items-center justify-center rounded-[var(--sanmal-dialect-radius)] text-sanmal-text-muted hover:bg-sanmal-surface-secondary focus-visible:outline-2 focus-visible:outline-sanmal-brand-blue"
                        aria-label="{{ __('Tutup detail') }}"
                    >
                        <flux:icon name="x-mark" class="size-5" />
                    </button>
                </header>

                <div class="min-h-0 space-y-5 overflow-y-auto p-4 sm:p-5">
                    <section class="rounded-lg bg-sanmal-surface-secondary p-3 sm:p-4">
                        <h3 class="mb-2 text-sm font-semibold">{{ __('Waktu') }}</h3>
                        <dl class="grid grid-cols-1 gap-3 rounded-xl bg-sanmal-surface-card p-3 text-sm sm:grid-cols-2 dark:bg-sanmal-surface-card-dark">
                            <div>
                                <dt class="text-xs text-sanmal-text-muted">{{ __('Waktu tercatat') }}</dt>
                                <dd class="mt-1 font-medium sanmal-numeric" x-text="selectedEvent?.recordedAt"></dd>
                            </div>
                            <div x-show="selectedEvent?.hasCorrection">
                                <dt class="text-xs text-sanmal-text-muted">{{ __('Waktu setelah penyesuaian') }}</dt>
                                <dd class="mt-1 font-medium sanmal-numeric" x-text="selectedEvent?.effectiveAt"></dd>
                            </div>

                        </dl>
                        <p class="mt-2 text-xs text-sanmal-text-muted" x-show="selectedEvent?.hasCorrection">{{ __('Waktu ini sudah disesuaikan oleh admin. Waktu awal tetap tersimpan sebagai bukti.') }}</p>
                    </section>

                    <section class="rounded-lg bg-sanmal-surface-secondary p-3 sm:p-4">
                        <h3 class="mb-2 text-sm font-semibold">{{ __('Lokasi kerja') }}</h3>
                        <p class="font-medium text-sanmal-text-primary" x-text="selectedEvent?.location || '—'"></p>
                        <p class="mt-2 break-words text-sm text-sanmal-text-secondary" x-text="selectedEvent?.address"></p>
                        <a
                            x-show="selectedEvent?.mapUrl"
                            x-bind:href="selectedEvent?.mapUrl"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="sanmal-link mt-3 inline-flex items-center gap-2 text-sm font-medium"
                        >
                            <flux:icon name="map-pin" class="size-4" />
                            {{ __('Buka di Google Maps') }}
                        </a>
                    </section>

                    <section class="rounded-lg bg-sanmal-surface-secondary p-3 sm:p-4">
                        <h3 class="mb-2 text-sm font-semibold">{{ __('Bukti lokasi') }}</h3>
                        <dl class="grid grid-cols-1 gap-3 text-sm sm:grid-cols-2">
                            <div x-show="selectedEvent?.accuracy !== null && selectedEvent?.accuracy !== undefined">
                                <dt class="text-xs text-sanmal-text-muted">{{ __('Ketepatan lokasi') }}</dt>
                                <dd class="mt-1 font-medium" x-text="selectedEvent?.accuracy + ' m'"></dd>
                            </div>
                            <div x-show="selectedEvent?.hasLocationCoordinates">
                                <dt class="text-xs text-sanmal-text-muted">{{ __('Titik lokasi') }}</dt>
                                <dd class="mt-1 break-all font-medium sanmal-numeric" x-text="selectedEvent?.latitude + ', ' + selectedEvent?.longitude"></dd>
                            </div>
                        </dl>
                        <p x-show="!selectedEvent?.hasLocationCoordinates" class="mt-2 text-xs text-sanmal-text-muted">{{ __('Titik lokasi belum tersedia.') }}</p>
                    </section>

                    <section class="rounded-lg bg-sanmal-surface-secondary p-3 sm:p-4">
                        <h3 class="mb-2 text-sm font-semibold">{{ __('Pekerjaan') }}</h3>
                        <dl class="grid grid-cols-1 gap-3 text-sm sm:grid-cols-2">
                            <div x-show="selectedEvent?.client">
                                <dt class="text-xs text-sanmal-text-muted">{{ __('Klien') }}</dt>
                                <dd class="mt-1 break-words font-medium" x-text="selectedEvent?.client"></dd>
                            </div>
                            <div x-show="selectedEvent?.project">
                                <dt class="text-xs text-sanmal-text-muted">{{ __('Proyek') }}</dt>
                                <dd class="mt-1 break-words font-medium" x-text="selectedEvent?.project"></dd>
                            </div>
                        </dl>
                    </section>

                    <section x-show="selectedEvent?.notes" class="rounded-lg bg-sanmal-surface-secondary p-3 sm:p-4">
                        <h3 class="mb-2 text-sm font-semibold">{{ __('Catatan') }}</h3>
                        <p class="whitespace-pre-line break-words text-sm text-sanmal-text-secondary" x-text="selectedEvent?.notes"></p>
                    </section>

                    <section class="rounded-lg bg-sanmal-surface-secondary p-3 sm:p-4">
                        <div class="mb-2 flex items-center justify-between gap-3">
                            <h3 class="text-sm font-semibold">{{ __('Foto absensi') }}</h3>
                            <span class="text-xs text-sanmal-text-muted" x-show="selectedEvent?.photoInDrive">{{ __('Foto tersimpan di Drive') }}</span>
                        </div>
                        <template x-if="selectedEvent?.photoUrl">
                            <img x-bind:src="selectedEvent.photoUrl" alt="{{ __('Foto bukti absensi') }}" class="max-h-80 w-full rounded-[var(--sanmal-dialect-radius-lg)] bg-sanmal-surface-secondary object-contain" />
                        </template>
                        <p x-show="!selectedEvent?.photoUrl && !selectedEvent?.photoInDrive" class="text-sm text-sanmal-text-muted">{{ __('Foto belum tersedia.') }}</p>
                        <a
                            x-show="selectedEvent?.photoDownloadUrl"
                            x-bind:href="selectedEvent?.photoDownloadUrl"
                            class="mt-3 inline-flex items-center gap-2 rounded-xl bg-sanmal-surface-secondary px-3.5 py-2 text-sm font-semibold text-[var(--sanmal-text-primary)] transition hover:bg-sanmal-surface-secondary/80 focus-visible:outline-2 focus-visible:outline-sanmal-brand-blue dark:bg-sanmal-surface-secondary-dark"
                        >
                            <flux:icon name="arrow-down-tray" class="size-4" />
                            {{ __('Unduh foto') }}
                        </a>
                    </section>

                </div>
            </section>
        </div>
    </x-ui.page>
</x-layouts::app>
