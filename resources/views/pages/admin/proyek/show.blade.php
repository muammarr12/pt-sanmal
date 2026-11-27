<x-layouts::app :title="$project->name">
    <x-ui.page class="pb-[env(safe-area-inset-bottom,0px)] lg:pb-0">
        <header class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="min-w-0">
                <x-ui.button size="sm" variant="ghost" icon="arrow-left" href="{{ route('admin.proyek.index') }}">
                    {{ __('Kembali ke Daftar Proyek') }}
                </x-ui.button>
                <x-ui.avatar :name="$project->name" class="mt-2 shrink-0" />
                <div>
                    <p class="mt-1 sanmal-numeric text-xs font-medium tracking-wide text-sanmal-text-muted">{{ $project->code }}</p>
                    <flux:heading level="1" size="2xl" class="mt-1 text-sanmal-text-primary">{{ $project->name }}</flux:heading>
                    <flux:text class="mt-2 max-w-3xl text-sm leading-relaxed text-sanmal-text-secondary">{{ $project->description ?: __('Deskripsi proyek belum diisi.') }}</flux:text>
                </div>
            </div>
            <div class="flex w-full flex-wrap items-center gap-2 sm:w-auto">
                <x-ui.badge size="sm" color="neutral" :icon="$project->project_type === \App\Enums\ProjectType::Service ? 'briefcase' : 'academic-cap'">
                    {{ $project->project_type->label() }}
                </x-ui.badge>
                <x-ui.status-badge size="sm" :status="$project->status" class="shrink-0" />
                @php
                    $timesheetExportOptions = \App\Support\Reporting\ExportRangeOptions::make(
                        'admin.proyek.export-timesheet',
                        ['project' => $project->id],
                        subject: 'timesheet proyek '.$project->code,
                        customFallback: __('Ekspor seluruh riwayat kehadiran teknisi pada proyek ini.'),
                    );
                @endphp
                <x-ui.export-button
                    :options="$timesheetExportOptions"
                    :summary="__('Proyek').': '.$project->code.' — '.$project->name"
                    :label="__('Ekspor Timesheet')"
                    :confirm-title="__('Konfirmasi ekspor timesheet proyek')"
                    :sheets="['RekapTeknisi', 'DetailKehadiran']"
                    :sheet-note="__('RekapTeknisi merangkum Man-Days, Man-Hours, dan lembur final per teknisi; DetailKehadiran memuat log kehadiran per hari.')"
                    modal-id="project-timesheet-export-dialog"
                />
                <x-ui.button href="{{ route('admin.proyek.edit', $project) }}" variant="outline" size="sm" icon="pencil">
                    {{ __('Edit Proyek') }}
                </x-ui.button>
            </div>
        </header>

        <x-admin.flash-message />

        <section aria-labelledby="project-summary-heading" class="space-y-2">
            <flux:heading id="project-summary-heading" level="2" size="lg">{{ __('Ringkasan Proyek') }}</flux:heading>
            <dl class="grid grid-cols-2 gap-x-4 gap-y-3 sm:grid-cols-4">
                <div class="rounded-lg bg-sanmal-surface-secondary/60 p-3.5 dark:bg-sanmal-surface-elevated-dark">
                    <dt class="text-sm text-sanmal-text-muted">{{ __('Client') }}</dt>
                    <dd class="mt-1 font-semibold sanmal-numeric text-[var(--sanmal-text-primary)]">
                        <a href="{{ route('admin.klien.show', $project->client) }}" class="hover:text-sanmal-brand-blue hover:underline underline-offset-4">
                            {{ $project->client->name }}
                        </a>
                    </dd>
                </div>
                <div class="rounded-lg bg-sanmal-surface-secondary/60 p-3.5 dark:bg-sanmal-surface-elevated-dark">
                    <dt class="text-sm text-sanmal-text-muted">{{ __('Lokasi Site') }}</dt>
                    <dd class="mt-1 font-semibold sanmal-numeric text-[var(--sanmal-text-primary)]">{{ $project->location->name }}</dd>
                </div>
                <div class="rounded-lg bg-sanmal-surface-secondary/60 p-3.5 dark:bg-sanmal-surface-elevated-dark">
                    <dt class="text-sm text-sanmal-text-muted">{{ __('Rekam Absensi') }}</dt>
                    <dd class="mt-1 text-2xl font-semibold sanmal-numeric text-[var(--sanmal-text-primary)]">{{ number_format($project->attendance_records_count) }}</dd>
                </div>
                <div class="rounded-lg bg-sanmal-surface-secondary/60 p-3.5 dark:bg-sanmal-surface-elevated-dark">
                    <dt class="text-sm text-sanmal-text-muted">{{ __('Status Lokasi') }}</dt>
                    <dd class="mt-1 flex items-center gap-1.5">
                        <x-ui.badge :color="$project->location->is_active ? 'green' : 'neutral'">
                            {{ $project->location->is_active ? __('Aktif') : __('Nonaktif') }}
                        </x-ui.badge>
                    </dd>
                </div>
            </dl>
        </section>

        @php
            $resolvedLocation = $project->resolvedLocationData();
        @endphp
        <section aria-labelledby="project-location-heading" class="space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <flux:heading id="project-location-heading" level="2" size="lg">{{ __('Alamat & Navigasi Lokasi') }}</flux:heading>
                <x-ui.button href="{{ route('admin.lokasi.edit', $project->location) }}" variant="outline" size="sm" icon="map-pin">
                    {{ __('Edit Lokasi Site') }}
                </x-ui.button>
            </div>
            <x-ui.card padding="p-4 sm:p-5" class="space-y-2">
                <p class="text-sm font-semibold text-sanmal-text-primary">{{ $project->location->name }}</p>
                <div class="text-sm leading-relaxed text-sanmal-text-secondary">
                    <x-admin.location-map-link
                        :address="$resolvedLocation['address']"
                        :google-maps-url="$resolvedLocation['google_maps_url']"
                        :latitude="$resolvedLocation['latitude']"
                        :longitude="$resolvedLocation['longitude']"
                        shareable
                    />
                </div>
            </x-ui.card>
        </section>

        <section aria-labelledby="project-detail-heading" class="space-y-4">
            <flux:heading id="project-detail-heading" level="2" size="lg">{{ __('Detail Proyek') }}</flux:heading>
            <dl class="grid grid-cols-2 gap-x-4 gap-y-3 text-sm sm:grid-cols-3">
                <x-ui.metadata-item
                    :label="__('Kode proyek')"
                    label-class="text-sm text-[var(--sanmal-text-muted)]"
                    value-class="mt-1.5 break-all font-medium sanmal-numeric text-[var(--sanmal-text-primary)]"
                >{{ $project->code }}</x-ui.metadata-item>

                <x-ui.metadata-item
                    :label="__('Jenis layanan')"
                    label-class="text-sm text-[var(--sanmal-text-muted)]"
                    value-class="mt-1.5 font-medium text-[var(--sanmal-text-primary)]"
                >
                    <x-ui.badge size="sm" color="neutral" :icon="$project->project_type === \App\Enums\ProjectType::Service ? 'briefcase' : 'academic-cap'">
                        {{ $project->project_type->label() }}
                    </x-ui.badge>
                </x-ui.metadata-item>

                <x-ui.metadata-item
                    :label="__('Status proyek')"
                    label-class="text-sm text-[var(--sanmal-text-muted)]"
                    value-class="mt-1.5 font-medium text-[var(--sanmal-text-primary)]"
                >
                    <x-ui.status-badge size="sm" :status="$project->status" class="shrink-0" />
                </x-ui.metadata-item>

                <x-ui.metadata-item
                    :label="__('Periode mulai')"
                    label-class="text-sm text-[var(--sanmal-text-muted)]"
                    value-class="mt-1.5 sanmal-numeric text-[var(--sanmal-text-primary)]"
                >{{ $project->start_date?->format('d M Y') ?: __('—') }}</x-ui.metadata-item>

                <x-ui.metadata-item
                    :label="__('Periode selesai')"
                    label-class="text-sm text-[var(--sanmal-text-muted)]"
                    value-class="mt-1.5 sanmal-numeric text-[var(--sanmal-text-primary)]"
                >{{ $project->end_date?->format('d M Y') ?: __('—') }}</x-ui.metadata-item>

                <x-ui.metadata-item
                    :label="__('Dibuat pada')"
                    label-class="text-sm text-[var(--sanmal-text-muted)]"
                    value-class="mt-1.5 sanmal-numeric text-[var(--sanmal-text-primary)] text-xs sm:text-sm"
                >{{ $project->created_at?->format('d M Y H:i') }}</x-ui.metadata-item>

                <x-ui.metadata-item
                    :label="__('Diperbarui pada')"
                    label-class="text-sm text-[var(--sanmal-text-muted)]"
                    value-class="mt-1.5 sanmal-numeric text-[var(--sanmal-text-primary)] text-xs sm:text-sm"
                >{{ $project->updated_at?->format('d M Y H:i') }}</x-ui.metadata-item>
            </dl>
        </section>

        @if ($project->attendanceRecords->isNotEmpty())
            <section aria-labelledby="project-attendance-heading" class="space-y-4">
                <flux:heading id="project-attendance-heading" level="2" size="lg">{{ __('Rekam Absensi Terkini') }}</flux:heading>
                <div class="overflow-x-auto overscroll-x-contain" role="region" aria-label="{{ __('Tabel rekam absensi proyek; geser horizontal untuk melihat seluruh kolom') }}" tabindex="0">
                    <table class="sanmal-table min-w-[60rem] w-full text-sm">
                        <thead class="bg-sanmal-surface-secondary text-left">
                            <tr>
                                <th scope="col" class="px-3 py-2 text-xs text-sanmal-text-secondary uppercase">{{ __('Pegawai') }}</th>
                                <th scope="col" class="px-3 py-2 text-xs text-sanmal-text-secondary uppercase">{{ __('Tanggal') }}</th>
                                <th scope="col" class="px-3 py-2 text-xs text-sanmal-text-secondary uppercase">{{ __('Waktu') }}</th>
                                <th scope="col" class="px-3 py-2 text-xs text-sanmal-text-secondary uppercase">{{ __('Jenis') }}</th>
                                <th scope="col" class="px-3 py-2 text-xs text-sanmal-text-secondary uppercase">{{ __('Lokasi') }}</th>
                                <th scope="col" class="px-3 py-2 text-xs text-sanmal-text-secondary uppercase">{{ __('Status') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-sanmal-border dark:divide-sanmal-border-dark">
                            @foreach ($project->attendanceRecords as $record)
                                <tr>
                                    <td class="px-3 py-2 break-words text-sm text-[var(--sanmal-text-primary)]">{{ $record->employee->user->name }}</td>
                                    <td class="px-3 py-2 sanmal-numeric text-sm text-[var(--sanmal-text-muted)]">{{ $record->effectiveRecordedAtLocal()->format('d M Y') }}</td>
                                    <td class="px-3 py-2 sanmal-numeric text-sm text-[var(--sanmal-text-muted)]">{{ $record->effectiveRecordedAtLocal()->format('H:i') }}</td>
                                    <td class="px-3 py-2 text-sm text-[var(--sanmal-text-muted)]">{{ $record->type->label() }}</td>
                                    <td class="px-3 py-2 break-words text-sm text-[var(--sanmal-text-muted)]">{{ $record->location_name_snapshot ?: $record->location?->name ?: '—' }}</td>
                                    <td class="px-3 py-2 text-sm">
                                        <x-ui.badge :color="$record->location_status === \App\Enums\GeoLocationStatus::Captured ? 'green' : 'neutral'">
                                            {{ $record->location_status === \App\Enums\GeoLocationStatus::Captured ? __('Terverifikasi') : __('Belum terverifikasi') }}
                                        </x-ui.badge>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    </x-ui.page>
</x-layouts::app>
