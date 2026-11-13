<x-layouts::app :title="__('Master Proyek')">
    <x-ui.page>
        <x-admin.page-header
            :title="__('Master Proyek')"
            :description="__('Kelola proyek jasa kalibrasi dan pelatihan beserta Client dan lokasi Site-nya.')"
        >
            <x-ui.button
                href="{{ route('admin.projects.create') }}"
                variant="primary"
                icon="plus"
                class="min-h-11 w-full sm:w-auto"
            >{{ __('Tambah proyek') }}</x-ui.button>
        </x-admin.page-header>

        <x-admin.flash-message />

        @php
            $activeFilterCount = collect(request()->only(['q', 'client_id', 'location_id', 'project_type', 'status']))
                ->filter(fn ($value) => filled($value))
                ->count();
            $activeFilterSummary = $activeFilterCount.' aktif';
        @endphp

        <x-admin.filter-panel :collapsible="true" :summary="$activeFilterSummary">
            <form method="GET" class="grid min-w-0 grid-cols-1 items-end gap-3 md:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-5">
                <div
                    x-data="{ query: @js((string) request('q', '')) }"
                    class="relative min-w-0"
                >
                    <x-ui.input
                        class="w-full min-w-0 pr-12"
                        name="q"
                        :value="request('q')"
                        :label="__('Cari proyek')"
                        placeholder="Kode atau nama proyek"
                        x-model="query"
                        x-ref="projectSearchInput"
                    />
                    <button
                        type="button"
                        x-cloak
                        x-show="query.length > 0"
                        x-on:click="query = ''; $nextTick(() => $refs.projectSearchInput.focus())"
                        aria-label="{{ __('Hapus pencarian') }}"
                        class="absolute bottom-0 right-0 inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg text-[var(--sanmal-text-muted)] hover:bg-sanmal-surface-secondary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)] dark:hover:bg-sanmal-surface-elevated-dark"
                    >
                        <flux:icon name="x-mark" variant="micro" />
                    </button>
                </div>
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

                <div class="col-span-full flex flex-col gap-2 border-t border-sanmal-border/60 pt-3 dark:border-sanmal-border-dark/50 sm:flex-row sm:items-center">
                    <x-ui.button type="submit" variant="outline" class="min-h-11 w-full sm:w-auto">
                        {{ __('Terapkan filter') }}
                    </x-ui.button>
                    @if ($activeFilterCount > 0)
                        <x-ui.button
                            href="{{ route('admin.projects.index') }}"
                            variant="ghost"
                            class="min-h-11 w-full sm:w-auto"
                        >
                            {{ __('Hapus filter') }}
                        </x-ui.button>
                    @endif
                </div>
            </form>
        </x-admin.filter-panel>

        <div class="grid min-w-0 grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
            @forelse ($projects as $project)
                <article class="min-w-0">
                    <x-ui.card class="flex h-full flex-col gap-4">
                        <div class="flex min-w-0 items-start justify-between gap-3">
                            <div class="min-w-0 flex-1">
                                <h2 class="break-words text-base font-semibold leading-snug text-[var(--sanmal-text-primary)]">
                                    {{ $project->name }}
                                </h2>
                                <div class="mt-2 flex flex-wrap items-center gap-1.5">
                                    <span class="sanmal-numeric text-xs text-[var(--sanmal-text-muted)]">{{ $project->code }}</span>
                                    <x-ui.badge size="sm" color="blue">{{ $project->project_type->label() }}</x-ui.badge>
                                </div>
                            </div>
                            <x-ui.badge
                                size="sm"
                                :color="$project->status === \App\Enums\ProjectStatus::Active ? 'green' : 'zinc'"
                                class="shrink-0"
                            >
                                {{ $project->status->label() }}
                            </x-ui.badge>
                        </div>

                        <dl class="grid min-w-0 grid-cols-1 gap-3 sm:grid-cols-2">
                            <x-ui.metadata-item
                                :label="__('Client')"
                                label-class="text-xs text-[var(--sanmal-text-muted)]"
                                value-class="mt-1 break-words text-sm font-medium leading-snug text-[var(--sanmal-text-primary)]"
                            >{{ $project->client->name }}</x-ui.metadata-item>
                            <x-ui.metadata-item
                                :label="__('Lokasi Site')"
                                label-class="text-xs text-[var(--sanmal-text-muted)]"
                                value-class="mt-1 break-words text-sm font-medium leading-snug text-[var(--sanmal-text-primary)]"
                            >
                                {{ $project->location->name }}
                                @if (! $project->location->is_active)
                                    <span class="mt-1 block"><x-ui.badge size="sm" color="amber">{{ __('Lokasi nonaktif') }}</x-ui.badge></span>
                                @endif
                            </x-ui.metadata-item>
                        </dl>

                        <div class="mt-auto border-t border-sanmal-border/60 pt-3 dark:border-sanmal-border-dark/50">
                            <div class="flex min-w-0 flex-wrap items-center justify-between gap-2">
                                <span class="sanmal-numeric text-xs text-[var(--sanmal-text-secondary)]">
                                    {{ number_format($project->attendance_records_count) }} {{ __('record absensi') }}
                                </span>
                                <details class="group min-w-0">
                                    <summary class="inline-flex min-h-11 cursor-pointer list-none items-center gap-1.5 rounded-lg px-2 text-sm font-medium text-sanmal-brand-blue outline-none hover:bg-sanmal-surface-secondary/70 focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)] [&::-webkit-details-marker]:hidden dark:hover:bg-sanmal-surface-elevated-dark motion-reduce:transition-none">
                                        {{ __('Detail proyek') }}
                                        <flux:icon name="chevron-down" variant="micro" class="transition-transform duration-150 group-open:rotate-180 motion-reduce:transition-none" />
                                    </summary>

                                    <dl class="mt-2 grid min-w-0 grid-cols-1 gap-3 rounded-xl bg-sanmal-surface-secondary/70 p-3 text-sm dark:bg-sanmal-surface-secondary-dark/60 sm:grid-cols-2">
                                        <x-ui.metadata-item
                                            :label="__('Periode mulai')"
                                            label-class="text-xs text-[var(--sanmal-text-muted)]"
                                            value-class="mt-1 font-medium text-[var(--sanmal-text-primary)] sanmal-numeric"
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
                                            value-class="mt-1 font-medium text-[var(--sanmal-text-primary)] sanmal-numeric"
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
                                            value-class="mt-1 font-medium text-[var(--sanmal-text-primary)]"
                                            class="sm:col-span-2"
                                        >{{ $project->location->is_active ? __('Aktif') : __('Nonaktif') }}</x-ui.metadata-item>
                                    </dl>
                                </details>
                            </div>
                        </div>

                        <div class="flex justify-end border-t border-sanmal-border pt-3 dark:border-sanmal-border-dark">
                            <x-ui.button
                                size="sm"
                                variant="outline"
                                href="{{ route('admin.projects.edit', $project) }}"
                                class="min-h-11"
                            >
                                {{ __('Edit proyek') }}
                            </x-ui.button>
                        </div>
                    </x-ui.card>
                </article>
            @empty
                <x-ui.empty-state
                    class="col-span-full"
                    :title="$activeFilterCount > 0 ? __('Tidak ada proyek yang sesuai dengan filter.') : __('Belum ada proyek')"
                >
                    {{ $activeFilterCount > 0 ? __('Coba ubah kata kunci atau hapus filter untuk melihat proyek lainnya.') : __('Belum ada data proyek.') }}

                    <x-slot:action>
                        @if ($activeFilterCount > 0)
                            <x-ui.button href="{{ route('admin.projects.index') }}" variant="outline" class="min-h-11">
                                {{ __('Hapus filter') }}
                            </x-ui.button>
                        @else
                            <x-ui.button href="{{ route('admin.projects.create') }}" variant="primary" icon="plus" class="min-h-11">
                                {{ __('Tambah proyek') }}
                            </x-ui.button>
                        @endif
                    </x-slot:action>
                </x-ui.empty-state>
            @endforelse
        </div>

        {{ $projects->links() }}
    </x-ui.page>
</x-layouts::app>
