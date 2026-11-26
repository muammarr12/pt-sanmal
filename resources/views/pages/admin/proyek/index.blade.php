<x-layouts::app :title="__('Master Proyek')">
    <x-ui.page class="pb-[env(safe-area-inset-bottom,0px)] lg:pb-0">
        <x-admin.page-header
            :title="__('Master Proyek')"
            :description="__('Kelola proyek jasa kalibrasi dan pelatihan beserta Client dan lokasi Site-nya.')"
        >
            <x-ui.button href="{{ route('admin.proyek.create') }}" variant="primary" icon="plus">{{ __('Tambah proyek') }}</x-ui.button>
        </x-admin.page-header>

        <x-admin.flash-message />

        <section aria-label="{{ __('Ringkasan proyek') }}" class="grid grid-cols-2 gap-2 sm:grid-cols-5 sm:gap-3">
            <x-ui.metric :label="__('Total proyek')" :value="number_format($metrics['total'])" icon="briefcase" tone="brand" hint="{{ __('Jumlah proyek sesuai filter yang dipilih') }}" />
            <x-ui.metric :label="__('Menunggu')" :value="number_format($metrics['pending'])" icon="clock" tone="pending" hint="{{ __('Proyek belum dimulai') }}" />
            <x-ui.metric :label="__('Sedang dikerjakan')" :value="number_format($metrics['active'])" icon="arrow-path" tone="info" hint="{{ __('Proyek dalam pelaksanaan') }}" />
            <x-ui.metric :label="__('Selesai')" :value="number_format($metrics['completed'])" icon="check-circle" tone="success" hint="{{ __('Proyek telah rampung') }}" />
            <x-ui.metric :label="__('Dibatalkan')" :value="number_format($metrics['cancelled'])" icon="x-circle" tone="danger" hint="{{ __('Proyek tidak diteruskan') }}" />
        </section>

        @php
            $activeFilterCount = collect(request()->only(['q', 'client_id', 'location_id', 'project_type', 'status']))
                ->filter(fn ($value) => filled($value))
                ->count();
            $activeFilterSummary = $activeFilterCount.' aktif';
        @endphp

        <x-admin.filter-panel :collapsible="true" :summary="$activeFilterSummary">
            <form method="GET" class="grid min-w-0 grid-cols-1 items-end gap-4 md:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-5">
                <x-ui.input class="w-full min-w-0" name="q" :value="request('q')" :label="__('Cari proyek')" placeholder="Kode atau nama proyek" />
                <x-ui.select class="w-full min-w-0" name="client_id" :label="__('Client')">
                    <flux:select.option value="" :selected="blank(request('client_id'))">{{ __('Semua Client') }}</flux:select.option>
                    @foreach ($clients as $client)
                        <flux:select.option value="{{ $client->id }}" :selected="(string) request('client_id') === (string) $client->id">{{ $client->name }}</flux:select.option>
                    @endforeach
                </x-ui.select>
                <x-ui.select class="w-full min-w-0" name="location_id" :label="__('Site')">
                    <flux:select.option value="" :selected="blank(request('location_id'))">{{ __('Semua Site') }}</flux:select.option>
                    @foreach ($locations as $location)
                        <flux:select.option value="{{ $location->id }}" :selected="(string) request('location_id') === (string) $location->id">{{ $location->client->name }} — {{ $location->name }}</flux:select.option>
                    @endforeach
                </x-ui.select>
                <x-ui.select class="w-full min-w-0" name="project_type" :label="__('Jenis layanan')">
                    <flux:select.option value="" :selected="blank(request('project_type'))">{{ __('Semua jenis') }}</flux:select.option>
                    @foreach ($projectTypes as $type)
                        <flux:select.option value="{{ $type->value }}" :selected="request('project_type') === $type->value">{{ $type->label() }}</flux:select.option>
                    @endforeach
                </x-ui.select>
                <x-ui.select class="w-full min-w-0" name="status" :label="__('Status')">
                    <flux:select.option value="" :selected="blank(request('status'))">{{ __('Semua status') }}</flux:select.option>
                    @foreach ($statuses as $status)
                        <flux:select.option value="{{ $status->value }}" :selected="request('status') === $status->value">{{ $status->label() }}</flux:select.option>
                    @endforeach
                </x-ui.select>
                <div class="col-span-full flex justify-end gap-2">
                    <x-ui.button href="{{ route('admin.proyek.index') }}" variant="outline" size="sm">
                        {{ __('Reset') }}
                    </x-ui.button>
                    <x-ui.button type="submit" variant="primary" size="sm">
                        {{ __('Filter') }}
                    </x-ui.button>
                </div>
            </form>
        </x-admin.filter-panel>

        <div class="grid grid-cols-1 items-start gap-3 md:grid-cols-2 lg:grid-cols-3">
            @forelse ($projects as $project)
                <article class="min-w-0">
                    <x-ui.card padding="p-4" class="space-y-2.5">
                    <details class="group">
                        <summary class="list-none cursor-pointer rounded-lg outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)] [&::-webkit-details-marker]:hidden">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div class="min-w-0 basis-32 flex-1">
                                    <p class="break-words font-semibold leading-snug text-[var(--sanmal-text-primary)]">{{ $project->name }}</p>
                                    <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                        <span class="sanmal-numeric text-xs text-[var(--sanmal-text-muted)]">{{ $project->code }}</span>
                                        <x-ui.badge size="sm" color="neutral" :icon="$project->project_type === \App\Enums\ProjectType::Service ? 'briefcase' : 'academic-cap'">{{ $project->project_type->label() }}</x-ui.badge>
                                    </div>
                                </div>
                                <x-ui.status-badge size="sm" :status="$project->status" class="shrink-0" />
                            </div>

                            <dl class="mt-2.5 space-y-2 text-sm">
                                <x-ui.metadata-item
                                    :label="__('Client')"
                                    class="flex items-start gap-3"
                                    label-class="w-24 shrink-0 text-xs text-[var(--sanmal-text-muted)]"
                                    value-class="mt-0 min-w-0 flex-1 break-words font-medium"
                                >{{ $project->client->name }}</x-ui.metadata-item>
                                <x-ui.metadata-item
                                    :label="__('Lokasi Site')"
                                    class="flex items-start gap-3"
                                    label-class="w-24 shrink-0 text-xs text-[var(--sanmal-text-muted)]"
                                    value-class="mt-0 min-w-0 flex-1 break-words font-medium"
                                >
                                    {{ $project->location->name }}
                                    @if (! $project->location->is_active)
                                        <span class="mt-1 block"><x-ui.badge size="sm" color="warning" icon="exclamation-triangle">{{ __('Lokasi nonaktif') }}</x-ui.badge></span>
                                    @endif
                                </x-ui.metadata-item>
                            </dl>

                            <div class="mt-2.5 flex items-center justify-between gap-3 border-t border-sanmal-border/60 pt-2 text-xs dark:border-sanmal-border-dark/40">
                                <span class="text-[var(--sanmal-text-secondary)] sanmal-numeric">{{ number_format($project->attendance_records_count) }} {{ __('record absensi') }}</span>
                                <span class="inline-flex min-h-8 items-center gap-1 font-medium text-sanmal-brand-blue">
                                    {{ __('Detail proyek') }}
                                    <flux:icon name="chevron-down" variant="micro" class="transition-transform group-open:rotate-180" />
                                </span>
                            </div>
                        </summary>

                        <dl class="mt-3 grid grid-cols-1 gap-2 rounded-lg bg-sanmal-surface-secondary/70 p-3 text-sm dark:bg-sanmal-surface-secondary-dark/60 sm:grid-cols-2">
                            <x-ui.metadata-item
                                :label="__('Periode mulai')"
                                label-class="text-xs text-[var(--sanmal-text-muted)]"
                                value-class="mt-0.5 font-medium sanmal-numeric"
                            >
                                @if ($project->start_date)
                                    <time datetime="{{ $project->start_date->toIso8601String() }}">{{ $project->start_date->format('d M Y') }}</time>
                                @else
                                    —
                                @endif
                            </x-ui.metadata-item>
                            <x-ui.metadata-item
                                :label="__('Periode selesai')"
                                label-class="text-xs text-[var(--sanmal-text-muted)]"
                                value-class="mt-0.5 font-medium sanmal-numeric"
                            >
                                @if ($project->end_date)
                                    <time datetime="{{ $project->end_date->toIso8601String() }}">{{ $project->end_date->format('d M Y') }}</time>
                                @else
                                    —
                                @endif
                            </x-ui.metadata-item>
                            <x-ui.metadata-item
                                :label="__('Status Site')"
                                label-class="text-xs text-[var(--sanmal-text-muted)]"
                                value-class="mt-0.5 font-medium"
                                class="sm:col-span-2"
                            >{{ $project->location->is_active ? __('Aktif') : __('Nonaktif') }}</x-ui.metadata-item>

                            @php
                                $resolvedLocation = $project->resolvedLocationData();
                            @endphp
                            <x-ui.metadata-item
                                :label="__('Alamat & Maps')"
                                label-class="text-xs text-[var(--sanmal-text-muted)]"
                                value-class="mt-0.5 text-xs leading-relaxed text-[var(--sanmal-text-secondary)]"
                                class="sm:col-span-2"
                            >
                                <x-admin.location-map-link
                                    :address="$resolvedLocation['address']"
                                    :google-maps-url="$resolvedLocation['google_maps_url']"
                                    :latitude="$resolvedLocation['latitude']"
                                    :longitude="$resolvedLocation['longitude']"
                                    shareable
                                />
                            </x-ui.metadata-item>
                        </dl>
                    </details>

                    <div class="flex justify-end gap-2">
                        <x-ui.button
                            size="xs"
                            variant="ghost"
                            class="!px-3"
                            href="{{ route('admin.proyek.show', $project) }}"
                        >{{ __('Detail') }}</x-ui.button>
                        <x-ui.button
                            size="xs"
                            variant="outline"
                            class="!px-3"
                            href="{{ route('admin.proyek.edit', $project) }}"
                        >{{ __('Edit proyek') }}</x-ui.button>
                    </div>
                    </x-ui.card>
                </article>
            @empty
                <x-ui.empty-state
                    class="col-span-full"
                    :message="__('Belum ada data proyek.')"
                />
            @endforelse
        </div>

        {{ $projects->links('pagination::tailwind', ['variant' => 'minimal']) }}
    </x-ui.page>
</x-layouts::app>
