<x-layouts::app :title="$client->name">
    <x-ui.page class="pb-[env(safe-area-inset-bottom,0px)] lg:pb-0">
        <header class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="min-w-0">
                <x-ui.button size="sm" variant="ghost" icon="arrow-left" href="{{ route('admin.klien.index') }}">{{ __('Kembali ke Master Data Client') }}</x-ui.button>
                <p class="mt-4 sanmal-numeric text-xs font-medium tracking-wide text-sanmal-text-muted">{{ $client->code }}</p>
                <flux:heading level="1" size="2xl" class="mt-1 text-sanmal-text-primary">{{ $client->name }}</flux:heading>
                <div class="mt-2 flex max-w-3xl flex-col gap-1 text-sm leading-relaxed text-sanmal-text-secondary">
                    <p>{{ $client->phone ?: __('Kontak belum diisi') }}</p>
                    @if ($client->address)
                        <p class="break-words">{{ $client->address }}</p>
                    @endif
                </div>
            </div>
            <div class="flex w-full flex-wrap gap-2 sm:w-auto">
                <x-ui.button href="{{ route('admin.klien.edit', $client) }}" variant="outline" class="w-full justify-center sm:w-auto">{{ __('Edit Client') }}</x-ui.button>
                <x-ui.button href="{{ route('admin.lokasi.create', ['client_id' => $client->id]) }}" variant="primary" icon="plus" class="w-full justify-center sm:w-auto">{{ __('Tambah Site') }}</x-ui.button>
            </div>
        </header>

        <x-admin.flash-message />

        <section aria-labelledby="client-summary-heading" class="space-y-2">
            <flux:heading id="client-summary-heading" level="2" size="lg">{{ __('Ringkasan Client') }}</flux:heading>
            <dl class="grid grid-cols-2 gap-x-4 gap-y-3 sm:grid-cols-4">
            <div class="rounded-lg bg-sanmal-surface-secondary/60 p-3.5 dark:bg-sanmal-surface-elevated-dark">
                <dt class="text-sm text-sanmal-text-muted">{{ __('Total Site') }}</dt>
                <dd class="mt-1 text-2xl font-semibold sanmal-numeric">{{ $client->locations->count() }}</dd>
            </div>
            <div class="rounded-lg bg-sanmal-surface-secondary/60 p-3.5 dark:bg-sanmal-surface-elevated-dark">
                <dt class="text-sm text-sanmal-text-muted">{{ __('Site aktif') }}</dt>
                <dd class="mt-1 text-2xl font-semibold sanmal-numeric">{{ $client->locations->where('is_active', true)->count() }}</dd>
            </div>
            <div class="rounded-lg bg-sanmal-surface-secondary/60 p-3.5 dark:bg-sanmal-surface-elevated-dark">
                <dt class="text-sm text-sanmal-text-muted">{{ __('Site nonaktif') }}</dt>
                <dd class="mt-1 text-2xl font-semibold sanmal-numeric">{{ $client->locations->where('is_active', false)->count() }}</dd>
            </div>
            <div class="rounded-lg bg-sanmal-surface-secondary/60 p-3.5 dark:bg-sanmal-surface-elevated-dark">
                <dt class="text-sm text-sanmal-text-muted">{{ __('Total Project') }}</dt>
                <dd class="mt-1 text-2xl font-semibold sanmal-numeric">{{ number_format($client->projects_count) }}</dd>
            </div>
            </dl>
        </section>

        <section aria-labelledby="client-sites-heading" class="space-y-4">
            <div class="flex flex-wrap items-end justify-between gap-2">
                <div>
                    <flux:heading id="client-sites-heading" level="2" size="lg" class="text-sanmal-text-primary">{{ __('Site milik Client') }}</flux:heading>
                    <flux:text class="mt-1 max-w-2xl text-sm leading-relaxed text-sanmal-text-secondary">{{ __('Setiap project ditampilkan di bawah site tempat project tersebut terdaftar.') }}</flux:text>
                </div>
                <x-ui.button size="sm" variant="outline" href="{{ route('admin.lokasi.create', ['client_id' => $client->id]) }}" icon="plus" class="shrink-0">{{ __('Tambah Site') }}</x-ui.button>
            </div>

            @forelse ($client->locations as $location)
                <article class="min-w-0 rounded-lg bg-sanmal-surface-card p-4 shadow-[var(--shadow-sanmal-card)] transition-all duration-200 hover:-translate-y-0.5 hover:shadow-[var(--shadow-sanmal-hover)] sm:p-5 dark:border dark:border-sanmal-border-dark/40 dark:bg-sanmal-surface-card-dark">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-base font-semibold leading-snug text-sanmal-text-primary sm:text-lg">{{ $location->name }}</h3>
                                <x-ui.badge :color="$location->is_active ? 'green' : 'neutral'">{{ $location->is_active ? __('Aktif') : __('Nonaktif') }}</x-ui.badge>
                            </div>
                            <p class="mt-1 break-words text-sm text-sanmal-text-secondary"><x-admin.location-map-link :address="$location->address" :google-maps-url="$location->google_maps_url" :latitude="$location->latitude" :longitude="$location->longitude" shareable /></p>
                            <p class="mt-2 text-xs sanmal-numeric text-sanmal-text-muted">{{ $location->timezone }} · {{ number_format($location->projects_count) }} Project · {{ number_format($location->attendance_records_count) }} catatan absensi</p>
                            @if ($location->latitude === null || $location->longitude === null)
                                <p class="mt-2 text-sm text-sanmal-warning-text">{{ __('Koordinat belum lengkap; radius absensi belum dapat digunakan.') }}</p>
                            @else
                                <p class="mt-2 text-sm text-sanmal-success-text">{{ __('Koordinat GPS siap') }}</p>
                            @endif
                        </div>
                        <div class="flex flex-wrap items-center gap-1.5 self-start sm:shrink-0">
                            @if ($location->is_active)
                                <x-ui.button size="sm" variant="outline" icon="plus" href="{{ route('admin.proyek.create', ['client_id' => $client->id, 'location_id' => $location->id]) }}">{{ __('Tambah Proyek') }}</x-ui.button>
                            @endif
                            <x-ui.button size="sm" variant="ghost" href="{{ route('admin.lokasi.edit', $location) }}">{{ __('Edit Site') }}</x-ui.button>
                        </div>
                    </div>

                    <div class="mt-4 pt-1">
                        <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                            <h4 class="text-sm font-semibold text-sanmal-text-primary">{{ __('Project di Site ini') }}</h4>
                            <span class="text-xs sanmal-numeric text-sanmal-text-muted">{{ number_format($location->projects_count) }} {{ __('Project') }}</span>
                        </div>
                        @if ($location->projects->isNotEmpty())
                            <ul class="space-y-1">
                                @foreach ($location->projects->take(3) as $project)
                                    <li class="flex flex-col gap-2.5 rounded-lg px-2 py-2.5 hover:bg-sanmal-surface-secondary/50 dark:hover:bg-sanmal-surface-elevated-dark/70 sm:flex-row sm:items-center sm:justify-between">
                                        <div class="min-w-0">
                                            <p class="break-words text-sm font-semibold leading-snug text-sanmal-text-primary">{{ $project->name }}</p>
                                            <p class="mt-0.5 sanmal-numeric text-xs text-sanmal-text-muted">{{ $project->code }} · {{ $project->project_type->label() }}</p>
                                        </div>
                                        <div class="flex flex-wrap items-center gap-2 sm:shrink-0">
                                            <x-ui.status-badge :status="$project->status" />
                                            <x-ui.button size="sm" variant="ghost" href="{{ route('admin.proyek.show', $project) }}">{{ __('Detail') }}</x-ui.button>
                                            <x-ui.button size="sm" variant="ghost" href="{{ route('admin.proyek.edit', $project) }}">{{ __('Edit Project') }}</x-ui.button>
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                            @if ($location->projects_count > 3)
                                <div class="mt-2 flex justify-end">
                                    <x-ui.button
                                        size="sm"
                                        variant="ghost"
                                        href="{{ route('admin.proyek.index', ['client_id' => $client->id, 'location_id' => $location->id]) }}"
                                    >
                                        {{ __('Lihat semua Project') }} ({{ number_format($location->projects_count) }})
                                    </x-ui.button>
                                </div>
                            @endif
                        @else
                            <p class="py-2 text-sm text-sanmal-text-muted">{{ __('Belum ada Project pada Site ini.') }}</p>
                        @endif
                    </div>
                </article>
            @empty
                <x-admin.empty-state :message="__('Client ini belum memiliki Site.')">
                    {{ __('Client ini belum memiliki Site.') }}
                    <x-slot:action>
                        <x-ui.button href="{{ route('admin.lokasi.create', ['client_id' => $client->id]) }}" variant="outline" icon="plus">{{ __('Tambah Site') }}</x-ui.button>
                    </x-slot:action>
                </x-admin.empty-state>
            @endforelse
        </section>
    </x-ui.page>
</x-layouts::app>
