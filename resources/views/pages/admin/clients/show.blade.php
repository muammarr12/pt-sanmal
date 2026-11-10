<x-layouts::app :title="$client->name">
    <x-ui.page>
        <header class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="min-w-0">
                <x-ui.button size="sm" variant="ghost" icon="arrow-left" href="{{ route('admin.clients.index') }}">{{ __('Kembali ke Master Data Client') }}</x-ui.button>
                <p class="mt-3 font-mono text-xs tabular-nums text-sanmal-text-muted">{{ $client->code }}</p>
                <flux:heading size="xl">{{ $client->name }}</flux:heading>
                <flux:text>{{ $client->address ?: 'Alamat Client belum diisi' }} · {{ $client->phone ?: 'Kontak belum diisi' }}</flux:text>
            </div>
            <div class="flex flex-wrap gap-2">
                <x-ui.button href="{{ route('admin.clients.edit', $client) }}" variant="outline">{{ __('Edit Client') }}</x-ui.button>
                <x-ui.button href="{{ route('admin.locations.create', ['client_id' => $client->id]) }}" variant="primary" icon="plus">{{ __('Tambah Site') }}</x-ui.button>
            </div>
        </header>

        <x-admin.flash-message />

        <dl class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            <div class="border-b border-sanmal-border py-3 dark:border-sanmal-border-dark">
                <dt class="text-sm text-sanmal-text-muted">{{ __('Total Site') }}</dt>
                <dd class="mt-1 text-2xl font-semibold tabular-nums">{{ $client->locations->count() }}</dd>
            </div>
            <div class="border-b border-sanmal-border py-3 dark:border-sanmal-border-dark">
                <dt class="text-sm text-sanmal-text-muted">{{ __('Site aktif') }}</dt>
                <dd class="mt-1 text-2xl font-semibold tabular-nums">{{ $client->locations->where('is_active', true)->count() }}</dd>
            </div>
            <div class="border-b border-sanmal-border py-3 dark:border-sanmal-border-dark">
                <dt class="text-sm text-sanmal-text-muted">{{ __('Site nonaktif') }}</dt>
                <dd class="mt-1 text-2xl font-semibold tabular-nums">{{ $client->locations->where('is_active', false)->count() }}</dd>
            </div>
            <div class="border-b border-sanmal-border py-3 dark:border-sanmal-border-dark">
                <dt class="text-sm text-sanmal-text-muted">{{ __('Total Project') }}</dt>
                <dd class="mt-1 text-2xl font-semibold tabular-nums">{{ number_format($client->projects_count) }}</dd>
            </div>
        </dl>

        <section aria-labelledby="client-sites-heading" class="space-y-3">
            <div class="flex flex-wrap items-end justify-between gap-2">
                <div>
                    <flux:heading id="client-sites-heading" size="lg">{{ __('Site milik Client') }}</flux:heading>
                    <flux:text>{{ __('Setiap Project ditampilkan di bawah Site tempat Project tersebut terdaftar.') }}</flux:text>
                </div>
                <x-ui.button size="sm" variant="outline" href="{{ route('admin.locations.create', ['client_id' => $client->id]) }}" icon="plus">{{ __('Tambah Site') }}</x-ui.button>
            </div>

            @forelse ($client->locations as $location)
                <article class="min-w-0 rounded-xl border border-sanmal-border bg-sanmal-surface-card p-4 sm:p-5 dark:border-sanmal-border-dark dark:bg-sanmal-surface-card-dark">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="font-semibold text-sanmal-text-primary">{{ $location->name }}</h3>
                                <x-ui.badge :color="$location->is_active ? 'green' : 'neutral'">{{ $location->is_active ? __('Aktif') : __('Nonaktif') }}</x-ui.badge>
                            </div>
                            <p class="mt-1 break-words text-sm text-sanmal-text-secondary"><x-admin.location-map-link :address="$location->address" :google-maps-url="$location->google_maps_url" :latitude="$location->latitude" :longitude="$location->longitude" /></p>
                            <p class="mt-2 text-xs tabular-nums text-sanmal-text-muted">{{ $location->timezone }} · {{ number_format($location->projects_count) }} Project · {{ number_format($location->attendance_records_count) }} catatan absensi</p>
                            @if ($location->latitude === null || $location->longitude === null)
                                <p class="mt-2 text-sm text-sanmal-warning-text">{{ __('Koordinat belum lengkap; radius absensi belum dapat digunakan.') }}</p>
                            @else
                                <p class="mt-2 text-sm text-sanmal-success-text">{{ __('Koordinat GPS siap') }}</p>
                            @endif
                        </div>
                        <x-ui.button size="sm" variant="ghost" href="{{ route('admin.locations.edit', $location) }}">{{ __('Edit Site') }}</x-ui.button>
                    </div>

                    <div class="mt-4 border-t border-sanmal-border pt-3 dark:border-sanmal-border-dark">
                        <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                            <h4 class="text-sm font-medium text-sanmal-text-primary">{{ __('Project di Site ini') }}</h4>
                            <span class="text-xs tabular-nums text-sanmal-text-muted">{{ number_format($location->projects_count) }} {{ __('Project') }}</span>
                        </div>
                        @if ($location->projects->isNotEmpty())
                            <ul class="divide-y divide-sanmal-border dark:divide-sanmal-border-dark">
                                @foreach ($location->projects->take(3) as $project)
                                    <li class="flex flex-col gap-2 py-3 first:pt-1 sm:flex-row sm:items-center sm:justify-between">
                                        <div class="min-w-0">
                                            <p class="break-words text-sm font-medium text-sanmal-text-primary">{{ $project->name }}</p>
                                            <p class="mt-0.5 font-mono text-xs tabular-nums text-sanmal-text-muted">{{ $project->code }} · {{ $project->project_type->label() }}</p>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <x-ui.badge :color="$project->status === \App\Enums\ProjectStatus::Active ? 'green' : 'neutral'">{{ $project->status->label() }}</x-ui.badge>
                                            <x-ui.button size="sm" variant="ghost" href="{{ route('admin.projects.edit', $project) }}">{{ __('Edit Project') }}</x-ui.button>
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                            @if ($location->projects_count > 3)
                                <div class="mt-2 flex justify-end">
                                    <x-ui.button
                                        size="sm"
                                        variant="ghost"
                                        href="{{ route('admin.projects.index', ['client_id' => $client->id, 'location_id' => $location->id]) }}"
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
                    <p>{{ __('Client ini belum memiliki Site.') }}</p>
                    <x-ui.button href="{{ route('admin.locations.create', ['client_id' => $client->id]) }}" variant="outline" icon="plus">{{ __('Tambah Site') }}</x-ui.button>
                </x-admin.empty-state>
            @endforelse
        </section>
    </x-ui.page>
</x-layouts::app>
