<x-layouts::app :title="$project->name">
    @php
        $resolvedLocation = $project->resolvedLocationData();
        $hasCoordinates = $project->location->latitude !== null && $project->location->longitude !== null;
        $isOverdue = $project->isOverdue();
        $durationDays = ($project->start_date !== null && $project->end_date !== null)
            ? $project->start_date->diffInDays($project->end_date) + 1
            : null;
        $projectTypeIcon = $project->project_type === \App\Enums\ProjectType::Service ? 'briefcase' : 'academic-cap';
        $timesheetExportOptions = \App\Support\Reporting\ExportRangeOptions::make(
            'admin.proyek.export-timesheet',
            ['project' => $project->id],
            subject: 'timesheet proyek '.$project->code,
            customFallback: __('Export seluruh riwayat kehadiran teknisi pada proyek ini.'),
        );
    @endphp

    <x-ui.page gap="5" class="pb-[env(safe-area-inset-bottom,0px)] lg:pb-0">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <x-ui.button size="sm" variant="ghost" icon="arrow-left" href="{{ route('admin.proyek.index') }}" class="-ms-2">
                {{ __('Kembali ke Daftar Proyek') }}
            </x-ui.button>
        </div>

        <x-admin.flash-message />

        {{-- Header Identitas Proyek --}}
        <x-ui.card as="header" padding="p-4 sm:p-6">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between lg:gap-6">
                <div class="flex min-w-0 flex-1 items-start gap-3.5 sm:gap-4">
                    <div
                        class="hidden size-12 shrink-0 items-center justify-center rounded-xl bg-sanmal-surface-secondary text-sanmal-brand-blue dark:bg-sanmal-surface-elevated-dark dark:text-[var(--color-sanmal-brand-blue-light)] sm:flex lg:size-13"
                        aria-hidden="true"
                    >
                        <flux:icon :name="$projectTypeIcon" class="size-6" />
                    </div>

                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <flux:heading level="1" size="xl" class="break-words text-xl font-bold tracking-tight text-sanmal-text-primary sm:text-2xl">
                                {{ $project->name }}
                            </flux:heading>
                            <x-ui.badge size="sm" color="neutral" class="shrink-0 sanmal-numeric">
                                {{ $project->code }}
                            </x-ui.badge>
                            <x-ui.badge size="sm" color="neutral" :icon="$projectTypeIcon" class="shrink-0">
                                {{ $project->project_type->label() }}
                            </x-ui.badge>
                            <x-ui.status-badge size="sm" :status="$project->status" class="shrink-0" />
                            @if ($isOverdue)
                                <x-ui.badge size="sm" color="danger" icon="exclamation-triangle" class="shrink-0">
                                    {{ __('Terlambat') }}
                                </x-ui.badge>
                            @endif
                        </div>

                        <p class="mt-2.5 max-w-3xl text-sm leading-relaxed {{ filled($project->description) ? 'text-sanmal-text-secondary' : 'text-sanmal-text-muted' }}">
                            {{ $project->description ?: __('Deskripsi proyek belum diisi.') }}
                        </p>

                        <dl class="mt-3 flex flex-col gap-2 text-sm text-sanmal-text-secondary sm:flex-row sm:flex-wrap sm:items-center sm:gap-x-5 sm:gap-y-2">
                            <div class="flex min-w-0 items-center gap-2">
                                <dt class="sr-only">{{ __('Client') }}</dt>
                                <flux:icon name="building-office-2" class="size-4 shrink-0 text-sanmal-text-muted" aria-hidden="true" />
                                <dd class="min-w-0">
                                    <a
                                        href="{{ route('admin.klien.show', $project->client) }}"
                                        class="break-words font-medium text-sanmal-text-primary underline-offset-4 hover:text-sanmal-brand-blue hover:underline focus-visible:rounded-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)] dark:hover:text-[var(--color-sanmal-brand-blue-light)]"
                                    >
                                        {{ $project->client->name }}
                                    </a>
                                </dd>
                            </div>

                            <div class="flex min-w-0 items-center gap-2">
                                <dt class="sr-only">{{ __('Lokasi Site') }}</dt>
                                <flux:icon name="map-pin" class="size-4 shrink-0 text-sanmal-text-muted" aria-hidden="true" />
                                <dd class="min-w-0 break-words">
                                    {{ $project->location->name }}
                                </dd>
                            </div>

                            <div class="flex min-w-0 items-center gap-2">
                                <dt class="sr-only">{{ __('Periode') }}</dt>
                                <flux:icon name="calendar" class="size-4 shrink-0 text-sanmal-text-muted" aria-hidden="true" />
                                <dd class="sanmal-numeric">
                                    @if ($project->start_date || $project->end_date)
                                        {{ $project->start_date?->format('d M Y') ?: __('—') }} – {{ $project->end_date?->format('d M Y') ?: __('—') }}
                                    @else
                                        <span class="text-sanmal-text-muted">{{ __('Periode belum diatur') }}</span>
                                    @endif
                                </dd>
                            </div>
                        </dl>
                    </div>
                </div>

                <div class="grid w-full shrink-0 grid-cols-1 gap-2 min-[380px]:grid-cols-2 sm:flex sm:w-auto sm:flex-wrap sm:items-center lg:justify-end">
                    <x-ui.export-button
                        :options="$timesheetExportOptions"
                        :summary="__('Proyek').': '.$project->code.' — '.$project->name"
                        :warning="$project->attendance_records_count === 0 ? __('Belum ada catatan absensi pada proyek ini sehingga berkas export tidak memiliki baris kehadiran.') : null"
                        :label="__('Export Timesheet')"
                        :confirm-title="__('Konfirmasi export timesheet proyek')"
                        :sheets="['RekapTeknisi', 'DetailKehadiran']"
                        :sheet-note="__('RekapTeknisi merangkum Man-Days, Man-Hours, dan lembur final per teknisi; DetailKehadiran memuat log kehadiran per hari.')"
                        modal-id="project-timesheet-export-dialog"
                    />
                    <x-ui.button
                        href="{{ route('admin.proyek.edit', $project) }}"
                        variant="primary"
                        size="sm"
                        icon="pencil-square"
                        class="w-full justify-center sm:w-auto"
                    >
                        {{ __('Edit Proyek') }}
                    </x-ui.button>
                </div>
            </div>
        </x-ui.card>

        {{-- Ringkasan Operasional Proyek --}}
        <section aria-labelledby="project-summary-heading" class="space-y-3">
            <flux:heading id="project-summary-heading" level="2" size="lg">{{ __('Ringkasan Proyek') }}</flux:heading>
            <div class="grid grid-cols-2 gap-2.5 sm:gap-3 md:grid-cols-4">
                <x-ui.metric
                    :label="__('Rekam Absensi')"
                    :value="number_format($project->attendance_records_count)"
                    icon="clock"
                    tone="brand"
                />
                <x-ui.metric
                    :label="__('Teknisi Terlibat')"
                    :value="number_format($techniciansCount)"
                    icon="users"
                    tone="info"
                />
                <x-ui.metric
                    :label="__('GPS Terverifikasi')"
                    :value="number_format($verifiedAttendanceCount)"
                    icon="map-pin"
                    tone="success"
                />
                <x-ui.metric
                    :label="__('Durasi Jadwal')"
                    :value="$durationDays !== null ? number_format($durationDays).' '.__('hari') : __('Terbuka')"
                    icon="calendar-days"
                    :tone="$isOverdue ? 'danger' : 'neutral'"
                />
            </div>
        </section>

        {{-- Konten Utama: Detail & Absensi (kiri) + Kelola Status & Lokasi (kanan) --}}
        <div class="grid grid-cols-1 gap-5 lg:grid-cols-3 lg:items-start">
            <div class="min-w-0 space-y-5 lg:col-span-2">
                {{-- Detail Proyek --}}
                <x-ui.card as="section" aria-labelledby="project-detail-heading" padding="p-5 sm:p-6" class="space-y-5">
                    <div class="border-b border-sanmal-border pb-4 dark:border-sanmal-border-dark/60">
                        <flux:heading id="project-detail-heading" level="2" size="lg">{{ __('Detail Proyek') }}</flux:heading>
                        <flux:text class="mt-0.5 text-sm text-sanmal-text-muted">
                            {{ __('Informasi administrasi, jadwal pelaksanaan, dan catatan pembaruan proyek.') }}
                        </flux:text>
                    </div>

                    @if ($isOverdue)
                        <div class="flex flex-wrap items-start gap-2.5 rounded-lg border border-sanmal-danger/25 bg-sanmal-danger-surface px-3.5 py-2.5 text-sm text-sanmal-danger-text">
                            <flux:icon name="exclamation-triangle" class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
                            <p class="min-w-0 flex-1 leading-relaxed">
                                {{ __('Proyek telah melewati tanggal selesai (:date). Perbarui status bila pekerjaan telah rampung atau sesuaikan jadwal proyek.', ['date' => $project->end_date->format('d M Y')]) }}
                            </p>
                        </div>
                    @endif

                    <dl class="grid grid-cols-1 gap-x-6 gap-y-4 text-sm min-[440px]:grid-cols-2 sm:grid-cols-3">
                        <x-ui.metadata-item
                            :label="__('Kode proyek')"
                            label-class="text-xs font-medium text-sanmal-text-muted"
                            value-class="mt-1 break-all font-semibold sanmal-numeric text-sanmal-text-primary"
                        >{{ $project->code }}</x-ui.metadata-item>

                        <x-ui.metadata-item
                            :label="__('Jenis layanan')"
                            label-class="text-xs font-medium text-sanmal-text-muted"
                            value-class="mt-1 font-medium text-sanmal-text-primary"
                        >
                            <x-ui.badge size="sm" color="neutral" :icon="$projectTypeIcon">
                                {{ $project->project_type->label() }}
                            </x-ui.badge>
                        </x-ui.metadata-item>

                        <x-ui.metadata-item
                            :label="__('Status proyek')"
                            label-class="text-xs font-medium text-sanmal-text-muted"
                            value-class="mt-1 font-medium text-sanmal-text-primary"
                        >
                            <x-ui.status-badge size="sm" :status="$project->status" class="shrink-0" />
                        </x-ui.metadata-item>

                        <x-ui.metadata-item
                            :label="__('Periode mulai')"
                            label-class="text-xs font-medium text-sanmal-text-muted"
                            value-class="mt-1 font-medium sanmal-numeric text-sanmal-text-primary"
                        >{{ $project->start_date?->format('d M Y') ?: __('—') }}</x-ui.metadata-item>

                        <x-ui.metadata-item
                            :label="__('Periode selesai')"
                            label-class="text-xs font-medium text-sanmal-text-muted"
                            value-class="mt-1 font-medium sanmal-numeric text-sanmal-text-primary"
                        >{{ $project->end_date?->format('d M Y') ?: __('—') }}</x-ui.metadata-item>

                        <x-ui.metadata-item
                            :label="__('Durasi jadwal')"
                            label-class="text-xs font-medium text-sanmal-text-muted"
                            value-class="mt-1 font-medium sanmal-numeric text-sanmal-text-primary"
                        >{{ $durationDays !== null ? number_format($durationDays).' '.__('hari') : __('—') }}</x-ui.metadata-item>

                        <x-ui.metadata-item
                            :label="__('Dibuat pada')"
                            label-class="text-xs font-medium text-sanmal-text-muted"
                            value-class="mt-1 text-xs sanmal-numeric text-sanmal-text-secondary sm:text-sm"
                        >{{ \App\Support\DisplayDateTime::dateTime($project->created_at) }}</x-ui.metadata-item>

                        <x-ui.metadata-item
                            :label="__('Diperbarui pada')"
                            label-class="text-xs font-medium text-sanmal-text-muted"
                            value-class="mt-1 text-xs sanmal-numeric text-sanmal-text-secondary sm:text-sm"
                        >{{ \App\Support\DisplayDateTime::dateTime($project->updated_at) }}</x-ui.metadata-item>
                    </dl>
                </x-ui.card>

                {{-- Rekam Absensi Terkini --}}
                <x-ui.card as="section" aria-labelledby="project-attendance-heading" padding="p-0" class="overflow-hidden">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-sanmal-border px-4 py-3.5 sm:px-5 sm:py-4 dark:border-sanmal-border-dark/60">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <flux:heading id="project-attendance-heading" level="2" size="lg">
                                    {{ __('Rekam Absensi Terkini') }}
                                </flux:heading>
                                <x-ui.badge color="neutral" size="sm" class="sanmal-numeric">
                                    {{ number_format($project->attendance_records_count) }} {{ __('Catatan') }}
                                </x-ui.badge>
                            </div>
                            <flux:text class="mt-0.5 text-sm text-sanmal-text-muted">
                                @if ($project->attendance_records_count > 10)
                                    {{ __('Menampilkan 10 catatan absensi terbaru. Gunakan Export Timesheet untuk seluruh riwayat.') }}
                                @else
                                    {{ __('Log kehadiran teknisi yang tercatat pada proyek ini.') }}
                                @endif
                            </flux:text>
                        </div>
                    </div>

                    @if ($project->attendanceRecords->isNotEmpty())
                        {{-- Desktop & Tablet: Tabel terpadu --}}
                        <div class="hidden overflow-x-auto md:block">
                            <table class="sanmal-table w-full text-left text-sm">
                                <caption class="sr-only">{{ __('Daftar rekam absensi terkini pada proyek') }}</caption>
                                <thead class="border-b border-sanmal-border bg-sanmal-surface-secondary/50 text-xs font-semibold text-sanmal-text-muted dark:border-sanmal-border-dark/60 dark:bg-sanmal-surface-secondary-dark/50">
                                    <tr>
                                        <th scope="col" class="px-4 py-3 first:ps-5">{{ __('Pegawai') }}</th>
                                        <th scope="col" class="px-4 py-3">{{ __('Tanggal & Waktu') }}</th>
                                        <th scope="col" class="px-4 py-3">{{ __('Jenis') }}</th>
                                        <th scope="col" class="px-4 py-3">{{ __('Lokasi') }}</th>
                                        <th scope="col" class="px-4 py-3 text-right last:pe-5">{{ __('Status GPS') }}</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-sanmal-border/60 dark:divide-sanmal-border-dark/40">
                                    @foreach ($project->attendanceRecords as $record)
                                        @php
                                            $recordedLocal = $record->effectiveRecordedAtLocal();
                                            $isCaptured = $record->location_status === \App\Enums\GeoLocationStatus::Captured;
                                        @endphp
                                        <tr class="align-middle transition-colors duration-150 hover:bg-sanmal-surface-secondary/50 dark:hover:bg-sanmal-surface-elevated-dark/50">
                                            <th scope="row" class="min-w-[9.5rem] px-4 py-3 font-medium first:ps-5">
                                                <p class="break-words text-sm font-semibold text-sanmal-text-primary">
                                                    {{ $record->employee?->user?->name ?? __('Pegawai tidak tersedia') }}
                                                </p>
                                                @if ($record->employee?->employee_number)
                                                    <p class="mt-0.5 text-xs font-normal sanmal-numeric text-sanmal-text-muted">
                                                        {{ $record->employee->employee_number }}
                                                    </p>
                                                @endif
                                            </th>
                                            <td class="whitespace-nowrap px-4 py-3 sanmal-numeric text-sanmal-text-secondary">
                                                <p class="font-medium text-sanmal-text-primary">{{ $recordedLocal->format('d M Y') }}</p>
                                                <p class="mt-0.5 text-xs text-sanmal-text-muted">{{ $recordedLocal->format('H:i') }}</p>
                                            </td>
                                            <td class="whitespace-nowrap px-4 py-3 text-sanmal-text-secondary">
                                                {{ $record->type->label() }}
                                            </td>
                                            <td class="px-4 py-3 text-sanmal-text-secondary">
                                                <span class="line-clamp-2 break-words">
                                                    {{ $record->location_name_snapshot ?: $record->location?->name ?: '—' }}
                                                </span>
                                            </td>
                                            <td class="whitespace-nowrap px-4 py-3 text-right last:pe-5">
                                                <x-ui.badge size="sm" :color="$isCaptured ? 'green' : 'neutral'">
                                                    {{ $isCaptured ? __('Terverifikasi') : __('Belum terverifikasi') }}
                                                </x-ui.badge>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        {{-- Mobile: Daftar kartu ringkas --}}
                        <ul class="divide-y divide-sanmal-border/60 md:hidden dark:divide-sanmal-border-dark/50">
                            @foreach ($project->attendanceRecords as $record)
                                @php
                                    $recordedLocal = $record->effectiveRecordedAtLocal();
                                    $isCaptured = $record->location_status === \App\Enums\GeoLocationStatus::Captured;
                                @endphp
                                <li class="space-y-2 px-4 py-3.5">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="min-w-0">
                                            <p class="break-words text-sm font-semibold leading-snug text-sanmal-text-primary">
                                                {{ $record->employee?->user?->name ?? __('Pegawai tidak tersedia') }}
                                            </p>
                                            @if ($record->employee?->employee_number)
                                                <p class="mt-0.5 text-xs sanmal-numeric text-sanmal-text-muted">
                                                    {{ $record->employee->employee_number }}
                                                </p>
                                            @endif
                                        </div>
                                        <div class="shrink-0">
                                            <x-ui.badge size="sm" :color="$isCaptured ? 'green' : 'neutral'">
                                                {{ $isCaptured ? __('Terverifikasi') : __('Belum terverifikasi') }}
                                            </x-ui.badge>
                                        </div>
                                    </div>

                                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-sanmal-text-secondary">
                                        <span class="inline-flex items-center gap-1 font-medium sanmal-numeric text-sanmal-text-primary">
                                            <flux:icon name="clock" class="size-3.5 shrink-0 text-sanmal-text-muted" aria-hidden="true" />
                                            <span>{{ $recordedLocal->format('d M Y, H:i') }}</span>
                                        </span>
                                        <span aria-hidden="true" class="text-sanmal-text-muted">·</span>
                                        <span>{{ $record->type->label() }}</span>
                                    </div>

                                    <p class="flex items-start gap-1.5 text-xs text-sanmal-text-muted">
                                        <flux:icon name="map-pin" class="mt-0.5 size-3.5 shrink-0" aria-hidden="true" />
                                        <span class="min-w-0 break-words">{{ $record->location_name_snapshot ?: $record->location?->name ?: '—' }}</span>
                                    </p>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <x-admin.empty-state
                            flat
                            icon="clock"
                            :title="__('Belum ada catatan absensi')"
                            :message="__('Belum ada teknisi yang mencatat kehadiran pada proyek ini.')"
                        />
                    @endif
                </x-ui.card>
            </div>

            {{-- Kolom Kanan: Ubah Status & Client / Lokasi --}}
            <div class="grid min-w-0 grid-cols-1 gap-5 md:grid-cols-2 lg:col-span-1 lg:grid-cols-1">
                {{-- Panel Aksi Cepat Status Proyek --}}
                <x-ui.card as="section" aria-labelledby="project-status-action-heading" padding="p-5" class="space-y-4">
                    <div>
                        <flux:heading id="project-status-action-heading" level="2" size="lg">
                            {{ __('Ubah Status Proyek') }}
                        </flux:heading>
                        <flux:text class="mt-1 text-sm leading-relaxed text-sanmal-text-muted">
                            {{ __('Perbarui progres pengerjaan proyek secara langsung dari halaman detail.') }}
                        </flux:text>
                    </div>

                    @if (! $project->location->is_active)
                        <div class="flex items-start gap-2 rounded-lg border border-sanmal-warning/25 bg-sanmal-warning-surface px-3 py-2 text-xs leading-relaxed text-sanmal-warning-text">
                            <flux:icon name="exclamation-triangle" class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
                            <span>{{ __('Lokasi Site sedang nonaktif; proyek tidak dapat diubah ke Sedang Dikerjakan sebelum Site diaktifkan.') }}</span>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('admin.proyek.status', $project) }}" class="space-y-3">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="redirect" value="show" />

                        <x-ui.select
                            name="status"
                            id="project-quick-status"
                            :label="__('Status proyek')"
                        >
                            @foreach ($statuses as $statusOption)
                                <flux:select.option
                                    value="{{ $statusOption->value }}"
                                    :selected="old('status', $project->status->value) === $statusOption->value"
                                >
                                    {{ $statusOption->label() }}
                                </flux:select.option>
                            @endforeach
                        </x-ui.select>

                        <x-ui.button type="submit" variant="primary" size="base" class="w-full justify-center">
                            {{ __('Simpan Status') }}
                        </x-ui.button>
                    </form>
                </x-ui.card>

                {{-- Panel Client & Lokasi Site --}}
                <x-ui.card as="section" aria-labelledby="project-location-heading" padding="p-5" class="space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <flux:heading id="project-location-heading" level="2" size="lg">
                            {{ __('Alamat & Navigasi Lokasi') }}
                        </flux:heading>
                        <x-ui.badge size="sm" :color="$project->location->is_active ? 'green' : 'neutral'">
                            {{ $project->location->is_active ? __('Aktif') : __('Nonaktif') }}
                        </x-ui.badge>
                    </div>

                    <div class="rounded-lg bg-sanmal-surface-secondary/55 p-3.5 dark:bg-sanmal-surface-secondary-dark/50">
                        <p class="text-xs font-medium text-sanmal-text-muted">{{ __('Client') }}</p>
                        <a
                            href="{{ route('admin.klien.show', $project->client) }}"
                            class="mt-1 inline-flex max-w-full flex-wrap items-center gap-2 text-sm font-semibold text-sanmal-text-primary underline-offset-4 hover:text-sanmal-brand-blue hover:underline focus-visible:rounded-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)] dark:hover:text-[var(--color-sanmal-brand-blue-light)]"
                        >
                            <span class="break-words">{{ $project->client->name }}</span>
                            <span class="text-xs font-medium sanmal-numeric text-sanmal-text-muted">({{ $project->client->code }})</span>
                        </a>
                        @if ($project->client->phone)
                            <p class="mt-1 text-xs sanmal-numeric text-sanmal-text-secondary">{{ $project->client->phone }}</p>
                        @endif
                    </div>

                    <div class="space-y-2.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="min-w-0 break-words text-sm font-semibold text-sanmal-text-primary">
                                {{ $project->location->name }}
                            </p>
                            @if ($hasCoordinates)
                                <x-ui.badge size="sm" color="success" icon="check-circle">
                                    {{ __('Koordinat GPS siap') }}
                                </x-ui.badge>
                            @else
                                <x-ui.badge size="sm" color="warning" icon="exclamation-triangle">
                                    {{ __('GPS belum lengkap') }}
                                </x-ui.badge>
                            @endif
                        </div>

                        <p class="flex items-center gap-1.5 text-xs sanmal-numeric text-sanmal-text-muted">
                            <flux:icon name="globe-alt" class="size-3.5 shrink-0" aria-hidden="true" />
                            <span title="{{ $project->location->timezone }}">{{ \App\Enums\AppTimezone::abbreviationFor($project->location->timezone) }}</span>
                        </p>

                        <div class="text-sm leading-relaxed text-sanmal-text-secondary">
                            <x-admin.location-map-link
                                :address="$resolvedLocation['address']"
                                :google-maps-url="$resolvedLocation['google_maps_url']"
                                :latitude="$resolvedLocation['latitude']"
                                :longitude="$resolvedLocation['longitude']"
                                shareable
                            />
                        </div>

                        @if (! $hasCoordinates)
                            <p class="rounded-lg border border-sanmal-warning/25 bg-sanmal-warning-surface px-3 py-2 text-xs leading-relaxed text-sanmal-warning-text">
                                {{ __('Koordinat GPS belum lengkap; radius geofence absensi belum aktif pada Site ini.') }}
                            </p>
                        @endif
                    </div>

                    <div class="pt-1">
                        <x-ui.button
                            href="{{ route('admin.lokasi.edit', $project->location) }}"
                            variant="outline"
                            size="base"
                            icon="map-pin"
                            class="w-full justify-center"
                        >
                            {{ __('Edit Lokasi Site') }}
                        </x-ui.button>
                    </div>
                </x-ui.card>
            </div>
        </div>
    </x-ui.page>
</x-layouts::app>
