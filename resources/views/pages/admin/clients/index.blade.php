<x-layouts::app :title="__('Master Data Client')">
    <x-ui.page>
        <x-admin.page-header
            :title="__('Master Data Client')"
            :description="__('Kelola Client, Site, dan kantor internal SanMal.')"
        >
            <x-ui.button href="#office-internal" variant="ghost">{{ __('Office Internal') }} <span class="tabular-nums">({{ number_format($offices->total()) }})</span></x-ui.button>
            <x-ui.button href="{{ route('admin.clients.create') }}" variant="primary" icon="plus">{{ __('Tambah Client') }}</x-ui.button>
        </x-admin.page-header>

        <x-admin.flash-message />

        <x-admin.filter-panel>
            <form method="GET" action="{{ route('admin.clients.index') }}" class="flex flex-col gap-3 sm:flex-row sm:items-end">
                <div class="min-w-0 flex-1">
                    <x-ui.input
                        name="q"
                        :value="$term"
                        :label="__('Pencarian')"
                        placeholder="Kode/nama Client, Site, alamat, atau Office"
                    />
                </div>
                <div class="flex flex-wrap gap-2">
                    <x-ui.button type="submit" icon="magnifying-glass">{{ __('Cari') }}</x-ui.button>
                    @if ($term !== '')
                        <x-ui.button href="{{ route('admin.clients.index') }}" variant="outline">{{ __('Reset') }}</x-ui.button>
                    @endif
                </div>
            </form>
        </x-admin.filter-panel>

        <section id="office-internal" aria-labelledby="office-internal-heading" class="scroll-mt-6 space-y-3">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <flux:heading id="office-internal-heading" size="lg">{{ __('Office Internal SanMal') }}</flux:heading>
                        <x-ui.badge color="neutral">{{ number_format($offices->total()) }} Office</x-ui.badge>
                    </div>
                    <flux:text>{{ __('Lokasi kantor internal berdiri sendiri dan tidak terikat pada Client.') }}</flux:text>
                </div>
                <x-ui.button href="{{ route('admin.locations.create', ['type' => 'office']) }}" variant="primary" icon="plus">{{ __('Tambah Office') }}</x-ui.button>
            </div>

            @if ($offices->count() > 0)
                <div class="hidden overflow-hidden rounded-xl border border-sanmal-border bg-sanmal-surface-card md:block dark:border-sanmal-border-dark dark:bg-sanmal-surface-card-dark">
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[760px] text-left text-sm">
                            <thead class="bg-sanmal-surface-secondary text-xs text-sanmal-text-secondary dark:bg-sanmal-surface-secondary-dark">
                                <tr>
                                    <th scope="col" class="px-4 py-3 font-medium">{{ __('Nama Office') }}</th>
                                    <th scope="col" class="px-4 py-3 font-medium">{{ __('Alamat') }}</th>
                                    <th scope="col" class="px-4 py-3 font-medium">{{ __('Zona waktu') }}</th>
                                    <th scope="col" class="px-4 py-3 font-medium">{{ __('Absensi') }}</th>
                                    <th scope="col" class="px-4 py-3 font-medium">{{ __('Status') }}</th>
                                    <th scope="col" class="px-4 py-3 text-right font-medium">{{ __('Aksi') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-sanmal-border dark:divide-sanmal-border-dark">
                                @foreach ($offices as $office)
                                    <tr class="align-middle">
                                        <th scope="row" class="px-4 py-3 font-medium text-sanmal-text-primary">{{ $office->name }}</th>
                                        <td class="max-w-sm px-4 py-3 text-sanmal-text-secondary"><x-admin.location-map-link :address="$office->address" :google-maps-url="$office->google_maps_url" :latitude="$office->latitude" :longitude="$office->longitude" /></td>
                                        <td class="px-4 py-3 whitespace-nowrap tabular-nums text-sanmal-text-secondary">{{ $office->timezone }}</td>
                                        <td class="px-4 py-3 whitespace-nowrap tabular-nums">{{ number_format($office->attendance_records_count) }}</td>
                                        <td class="px-4 py-3"><x-ui.badge :color="$office->is_active ? 'green' : 'neutral'">{{ $office->is_active ? __('Aktif') : __('Nonaktif') }}</x-ui.badge></td>
                                        <td class="px-4 py-3 text-right"><x-ui.button size="sm" variant="ghost" href="{{ route('admin.locations.edit', $office) }}">{{ __('Edit') }}</x-ui.button></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="space-y-2 md:hidden">
                    @foreach ($offices as $office)
                        <article class="flex min-w-0 items-start justify-between gap-3 border-b border-sanmal-border py-3 first:pt-0 last:border-b-0 dark:border-sanmal-border-dark">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="font-medium text-sanmal-text-primary">{{ $office->name }}</h3>
                                    <x-ui.badge :color="$office->is_active ? 'green' : 'neutral'">{{ $office->is_active ? __('Aktif') : __('Nonaktif') }}</x-ui.badge>
                                </div>
                                <p class="mt-1 break-words text-sm text-sanmal-text-secondary"><x-admin.location-map-link :address="$office->address" :google-maps-url="$office->google_maps_url" :latitude="$office->latitude" :longitude="$office->longitude" /></p>
                                <p class="mt-1 text-xs tabular-nums text-sanmal-text-muted">{{ $office->timezone }} · {{ number_format($office->attendance_records_count) }} {{ __('catatan absensi') }}</p>
                            </div>
                            <x-ui.button size="sm" variant="ghost" href="{{ route('admin.locations.edit', $office) }}">{{ __('Edit') }}</x-ui.button>
                        </article>
                    @endforeach
                </div>
            @else
                <x-admin.empty-state
                    :message="$term !== '' ? 'Tidak ada Office yang cocok dengan pencarian.' : 'Belum ada Office Internal SanMal.'"
                >
                    <p>{{ $term !== '' ? 'Tidak ada Office yang cocok dengan pencarian.' : 'Belum ada Office Internal SanMal.' }}</p>
                    <x-ui.button href="{{ route('admin.locations.create', ['type' => 'office']) }}" variant="outline" icon="plus">{{ __('Tambah Office') }}</x-ui.button>
                </x-admin.empty-state>
            @endif

            {{ $offices->links() }}
        </section>

        <section id="client-directory" aria-labelledby="client-directory-heading" class="scroll-mt-6 space-y-3">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div class="min-w-0">
                    <flux:heading id="client-directory-heading" size="lg">{{ __('Daftar Client') }}</flux:heading>
                    <flux:text>{{ __('Site dan Project dikelola dari halaman detail Client.') }}</flux:text>
                </div>
                <x-ui.badge color="neutral">{{ number_format($clients->total()) }} Client</x-ui.badge>
            </div>

            @if ($clients->count() > 0)
                <div class="hidden overflow-hidden rounded-xl border border-sanmal-border bg-sanmal-surface-card md:block dark:border-sanmal-border-dark dark:bg-sanmal-surface-card-dark">
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[760px] text-left text-sm">
                            <thead class="bg-sanmal-surface-secondary text-xs text-sanmal-text-secondary dark:bg-sanmal-surface-secondary-dark">
                                <tr>
                                    <th scope="col" class="px-4 py-3 font-medium">{{ __('Client') }}</th>
                                    <th scope="col" class="px-4 py-3 font-medium">{{ __('Kontak') }}</th>
                                    <th scope="col" class="px-4 py-3 font-medium">{{ __('Site') }}</th>
                                    <th scope="col" class="px-4 py-3 font-medium">{{ __('Project') }}</th>
                                    <th scope="col" class="px-4 py-3 text-right font-medium">{{ __('Aksi') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-sanmal-border dark:divide-sanmal-border-dark">
                                @foreach ($clients as $client)
                                    <tr class="align-middle">
                                        <th scope="row" class="max-w-xs px-4 py-3">
                                            <a href="{{ route('admin.clients.show', $client) }}" class="font-medium text-sanmal-text-primary hover:text-accent focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)]">{{ $client->name }}</a>
                                            <p class="mt-0.5 font-mono text-xs tabular-nums text-sanmal-text-muted">{{ $client->code }}</p>
                                            @if ($client->address)
                                                <p class="mt-1 line-clamp-2 text-xs text-sanmal-text-secondary">{{ $client->address }}</p>
                                            @endif
                                        </th>
                                        <td class="px-4 py-3 text-sanmal-text-secondary">{{ $client->phone ?: '—' }}</td>
                                        <td class="px-4 py-3 tabular-nums">
                                            <span class="font-medium">{{ $client->locations_count }}</span>
                                            <span class="block text-xs text-sanmal-text-muted">{{ $client->active_locations_count }} {{ __('aktif') }} · {{ $client->inactive_locations_count }} {{ __('nonaktif') }}</span>
                                        </td>
                                        <td class="px-4 py-3 tabular-nums">{{ number_format($client->projects_count) }}</td>
                                        <td class="px-4 py-3 text-right whitespace-nowrap">
                                            <x-ui.button size="sm" variant="ghost" href="{{ route('admin.clients.edit', $client) }}">{{ __('Edit') }}</x-ui.button>
                                            <x-ui.button size="sm" variant="outline" href="{{ route('admin.clients.show', $client) }}">{{ __('Detail') }}</x-ui.button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="space-y-3 md:hidden">
                    @foreach ($clients as $client)
                        <article class="min-w-0 border-b border-sanmal-border pb-3 last:border-b-0 dark:border-sanmal-border-dark">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <a href="{{ route('admin.clients.show', $client) }}" class="break-words font-medium text-sanmal-text-primary hover:text-accent focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)]">{{ $client->name }}</a>
                                    <p class="mt-0.5 font-mono text-xs tabular-nums text-sanmal-text-muted">{{ $client->code }}</p>
                                </div>
                                <x-ui.button size="sm" variant="ghost" href="{{ route('admin.clients.edit', $client) }}">{{ __('Edit') }}</x-ui.button>
                            </div>
                            <p class="mt-2 text-sm text-sanmal-text-secondary">{{ $client->phone ?: 'Kontak belum diisi' }}</p>
                            @if ($client->address)
                                <p class="mt-1 break-words text-sm text-sanmal-text-secondary">{{ $client->address }}</p>
                            @endif
                            <dl class="mt-3 flex flex-wrap gap-x-5 gap-y-2 text-sm">
                                <div><dt class="text-xs text-sanmal-text-muted">{{ __('Site') }}</dt><dd class="font-medium tabular-nums">{{ $client->locations_count }} <span class="text-xs font-normal text-sanmal-text-muted">({{ $client->active_locations_count }} {{ __('aktif') }}, {{ $client->inactive_locations_count }} {{ __('nonaktif') }})</span></dd></div>
                                <div><dt class="text-xs text-sanmal-text-muted">{{ __('Project') }}</dt><dd class="font-medium tabular-nums">{{ $client->projects_count }}</dd></div>
                            </dl>
                            <div class="mt-3"><x-ui.button size="sm" variant="outline" href="{{ route('admin.clients.show', $client) }}">{{ __('Detail Client') }}</x-ui.button></div>
                        </article>
                    @endforeach
                </div>
            @else
                <x-admin.empty-state :message="$term !== '' ? 'Tidak ada Client yang cocok dengan pencarian.' : 'Belum ada Client terdaftar.'">
                    <p>{{ $term !== '' ? 'Tidak ada Client yang cocok dengan pencarian.' : 'Belum ada Client terdaftar.' }}</p>
                    <x-ui.button href="{{ route('admin.clients.create') }}" variant="outline" icon="plus">{{ __('Tambah Client') }}</x-ui.button>
                </x-admin.empty-state>
            @endif

            {{ $clients->links() }}
        </section>
    </x-ui.page>
</x-layouts::app>
