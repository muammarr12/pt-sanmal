<x-layouts::app :title="__('Master Proyek')">
    <x-ui.page>
        <x-admin.page-header
            :title="__('Master Proyek')"
            :description="__('Kelola proyek jasa kalibrasi dan pelatihan beserta Client dan lokasi Site-nya.')"
        >
            <x-ui.button href="{{ route('admin.projects.create') }}" variant="primary" icon="plus">{{ __('Tambah proyek') }}</x-ui.button>
        </x-admin.page-header>

        <x-admin.flash-message />

        @php
            $activeFilterCount = collect(request()->only(['q', 'client_id', 'location_id', 'project_type', 'status']))
                ->filter(fn ($value) => filled($value))
                ->count();
            $activeFilterSummary = $activeFilterCount.' aktif';
        @endphp

        <x-admin.filter-panel :collapsible="true" :summary="$activeFilterSummary">
            <form method="GET" class="grid min-w-0 grid-cols-1 items-end gap-4 md:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-5">
                <x-ui.input class="w-full min-w-0" name="q" :value="request('q')" :label="__('Cari proyek')" placeholder="Kode atau nama proyek" />
                <x-ui.select class="w-full min-w-0" name="client_id" :label="__('Client')" :value="request('client_id')">
                    <flux:select.option value="">{{ __('Semua Client') }}</flux:select.option>
                    @foreach ($clients as $client)
                        <flux:select.option value="{{ $client->id }}">{{ $client->name }}</flux:select.option>
                    @endforeach
                </x-ui.select>
                <x-ui.select class="w-full min-w-0" name="location_id" :label="__('Site')" :value="request('location_id')">
                    <flux:select.option value="">{{ __('Semua Site') }}</flux:select.option>
                    @foreach ($locations as $location)
                        <flux:select.option value="{{ $location->id }}">{{ $location->client->name }} — {{ $location->name }}</flux:select.option>
                    @endforeach
                </x-ui.select>
                <x-ui.select class="w-full min-w-0" name="project_type" :label="__('Jenis layanan')" :value="request('project_type')">
                    <flux:select.option value="">{{ __('Semua jenis') }}</flux:select.option>
                    @foreach ($projectTypes as $type)
                        <flux:select.option value="{{ $type->value }}">{{ $type->label() }}</flux:select.option>
                    @endforeach
                </x-ui.select>
                <x-ui.select class="w-full min-w-0" name="status" :label="__('Status')" :value="request('status')">
                    <flux:select.option value="">{{ __('Semua status') }}</flux:select.option>
                    @foreach ($statuses as $status)
                        <flux:select.option value="{{ $status->value }}">{{ $status->label() }}</flux:select.option>
                    @endforeach
                </x-ui.select>
                <x-ui.button type="submit" variant="outline" class="w-full md:w-auto">{{ __('Filter') }}</x-ui.button>
            </form>
        </x-admin.filter-panel>

        <div class="grid grid-cols-1 gap-3 md:grid-cols-2 lg:grid-cols-3">
            @forelse ($projects as $project)
                <article class="min-w-0">
                    <x-ui.card padding="p-4" class="h-full space-y-3">
                    <details class="group">
                        <summary class="list-none cursor-pointer rounded-lg outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)] [&::-webkit-details-marker]:hidden">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="break-words font-semibold text-[var(--sanmal-text-primary)]">{{ $project->name }}</p>
                                    <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                        <span class="sanmal-numeric text-xs text-[var(--sanmal-text-muted)]">{{ $project->code }}</span>
                                        <x-ui.badge size="sm" color="blue">{{ $project->project_type->label() }}</x-ui.badge>
                                    </div>
                                </div>
                                <x-ui.badge size="sm" :color="$project->status === \App\Enums\ProjectStatus::Active ? 'green' : 'zinc'">{{ $project->status->label() }}</x-ui.badge>
                            </div>

                            <dl class="mt-3 grid grid-cols-1 gap-2 text-sm sm:grid-cols-2">
                                <x-ui.metadata-item
                                    :label="__('Client')"
                                    label-class="text-xs text-[var(--sanmal-text-muted)]"
                                    value-class="mt-0.5 break-words font-medium"
                                >{{ $project->client->name }}</x-ui.metadata-item>
                                <x-ui.metadata-item
                                    :label="__('Lokasi Site')"
                                    label-class="text-xs text-[var(--sanmal-text-muted)]"
                                    value-class="mt-0.5 break-words font-medium"
                                >
                                    {{ $project->location->name }}
                                    @if (! $project->location->is_active)
                                        <span class="mt-1 block"><x-ui.badge size="sm" color="amber">{{ __('Lokasi nonaktif') }}</x-ui.badge></span>
                                    @endif
                                </x-ui.metadata-item>
                            </dl>

                            <div class="mt-3 flex items-center justify-between gap-3 border-t border-sanmal-border/60 pt-2.5 text-xs dark:border-sanmal-border-dark/40">
                                <span class="text-[var(--sanmal-text-secondary)] sanmal-numeric">{{ number_format($project->attendance_records_count) }} {{ __('record absensi') }}</span>
                                <span class="inline-flex items-center gap-1 font-medium text-sanmal-brand-blue">
                                    {{ __('Detail proyek') }}
                                    <flux:icon name="chevron-down" variant="micro" class="transition-transform group-open:rotate-180" />
                                </span>
                            </div>
                        </summary>

                        <dl class="mt-3 grid grid-cols-1 gap-2 rounded-xl bg-sanmal-surface-secondary/70 p-3 text-sm dark:bg-sanmal-surface-secondary-dark/60 sm:grid-cols-2">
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
                        </dl>
                    </details>

                    <div class="mt-3 flex justify-end border-t border-sanmal-border pt-2">
                        <x-ui.button size="sm" variant="outline" href="{{ route('admin.projects.edit', $project) }}">{{ __('Edit proyek') }}</x-ui.button>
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

        {{ $projects->links() }}
    </x-ui.page>
</x-layouts::app>
