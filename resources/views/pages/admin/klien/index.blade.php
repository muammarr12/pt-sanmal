<x-layouts::app :title="__('Master Data Client')">
    <x-ui.page gap="4" class="pb-[env(safe-area-inset-bottom,0px)] lg:pb-0">
        <x-admin.page-header
            :title="__('Master Data Client')"
            :description="__('Kelola Client, Site, dan kantor internal SanMal.')"
        >
            <div class="flex w-full flex-wrap items-center gap-2 md:w-auto">
                <x-ui.export-button
                    :href="route('admin.klien.export', array_filter(['q' => $term]))"
                    :label="__('Ekspor')"
                    :confirm-title="__('Konfirmasi ekspor data client & lokasi')"
                    :confirm-period="filled($term) ? __('Pencarian terfilter') : __('Seluruh direktori client & lokasi')"
                    :confirm-description="__('Mengekspor master data client beserta daftar lokasi site dan office internal SanMal.')"
                    :summary="filled($term) ? __('Kata kunci').': '.$term : __('Tidak ada filter pencarian (seluruh Client, Site, dan Office).')"
                    :sheets="['DaftarClient', 'LokasiSiteOffice']"
                    :sheet-note="__('LokasiSiteOffice mencakup koordinat GPS, radius geofence, dan link peta lokasi.')"
                    modal-id="admin-client-export-dialog"
                    size="base"
                />
                @if ($tab === 'office')
                    <x-ui.button
                        href="{{ route('admin.lokasi.create', ['type' => 'office']) }}"
                        variant="primary"
                        icon="plus"
                        class="w-full justify-center md:w-auto"
                    >
                        {{ __('Tambah Office') }}
                    </x-ui.button>
                @else
                    <x-ui.button
                        href="{{ route('admin.klien.create') }}"
                        variant="primary"
                        icon="plus"
                        class="w-full justify-center md:w-auto"
                    >
                        {{ __('Tambah Client') }}
                    </x-ui.button>
                @endif
            </div>
        </x-admin.page-header>

        <x-admin.flash-message />

        <section aria-label="{{ __('Ringkasan client') }}" class="grid grid-cols-2 gap-2.5 sm:grid-cols-3 sm:gap-3">
            <x-ui.metric
                :label="__('Total client')"
                :value="number_format($metrics['clients'])"
                icon="building-office"
                tone="brand"
                hint="{{ __('Client terdaftar') }}"
                class="col-span-2 sm:col-span-1"
            />
            <x-ui.metric
                :label="__('Site')"
                :value="number_format($metrics['sites'])"
                icon="map-pin"
                tone="info"
                hint="{{ __('Lokasi site terdaftar') }}"
            />
            <x-ui.metric
                :label="__('Office internal')"
                :value="number_format($metrics['offices'])"
                icon="building-office-2"
                tone="neutral"
                hint="{{ __('Kantor internal SanMal') }}"
            />
        </section>

        {{-- Navigasi Tab Utama --}}
        <div
            class="flex flex-wrap items-center gap-3 border-b border-sanmal-border dark:border-sanmal-border-dark sm:gap-4"
            role="tablist"
            aria-label="{{ __('Pilih direktori') }}"
        >
            @php
                $tabs = [
                    'client' => [
                        'label' => __('Daftar Client'),
                        'count' => $clients->total(),
                    ],
                    'office' => [
                        'label' => __('Office Internal'),
                        'count' => $offices->total(),
                    ],
                ];
            @endphp

            @foreach ($tabs as $tabKey => $tabMeta)
                @php
                    $isActive = $tab === $tabKey;
                    $tabUrl = route('admin.klien.index', array_filter([
                        'tab' => $tabKey,
                        'q' => $term !== '' ? $term : null,
                    ]));
                @endphp
                <a
                    href="{{ $tabUrl }}"
                    role="tab"
                    aria-selected="{{ $isActive ? 'true' : 'false' }}"
                    @if ($isActive) aria-current="page" @endif
                    class="{{ $isActive
                        ? 'border-b-2 border-sanmal-brand-blue text-sanmal-brand-blue dark:border-[var(--color-sanmal-brand-blue-light)] dark:text-[var(--color-sanmal-brand-blue-light)]'
                        : 'border-b-2 border-transparent text-sanmal-text-secondary hover:border-sanmal-border hover:text-[var(--sanmal-text-primary)] dark:hover:border-sanmal-border-dark' }}
                        -mb-px inline-flex min-h-11 items-center justify-center gap-2 whitespace-nowrap px-3.5 py-2.5 text-sm font-semibold transition-colors duration-150 focus-visible:rounded-md focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)]"
                >
                    <span>{{ $tabMeta['label'] }}</span>
                    <span class="{{ $isActive
                        ? 'bg-sanmal-brand-blue/10 text-sanmal-brand-blue dark:bg-[var(--color-sanmal-brand-blue-light)]/15 dark:text-[var(--color-sanmal-brand-blue-light)]'
                        : 'bg-sanmal-surface-secondary text-sanmal-text-secondary dark:bg-sanmal-surface-secondary-dark' }}
                        inline-flex min-w-5 items-center justify-center rounded px-1.5 py-0.5 text-xs font-semibold sanmal-numeric">
                        {{ number_format($tabMeta['count']) }}
                    </span>
                </a>
            @endforeach
        </div>

        <x-admin.filter-panel padding="p-4 md:p-5">
            <form
                method="GET"
                action="{{ route('admin.klien.index') }}"
                class="grid min-w-0 grid-cols-[minmax(0,1fr)_auto] items-end gap-2.5 sm:gap-3"
            >
                <input type="hidden" name="tab" value="{{ $tab }}" />
                <div class="min-w-0">
                    <x-ui.input
                        name="q"
                        :value="$term"
                        :label="__('Pencarian')"
                        placeholder="Kode/nama Client, Site, alamat, atau Office"
                        icon="magnifying-glass"
                        clearable
                    />
                </div>
                <div class="flex shrink-0 items-center gap-2 pb-px sm:justify-end">
                    <x-ui.button type="submit" size="base" icon="magnifying-glass" aria-label="{{ __('Cari') }}" class="min-w-11 md:min-w-9">
                        <span class="hidden sm:inline">{{ __('Cari') }}</span>
                    </x-ui.button>
                    @if ($term !== '')
                        <x-ui.button
                            href="{{ route('admin.klien.index', $tab === 'office' ? ['tab' => 'office'] : []) }}"
                            variant="outline"
                            size="base"
                            class="md:!h-9 md:!min-h-9"
                        >
                            {{ __('Reset') }}
                        </x-ui.button>
                    @endif
                </div>
            </form>
        </x-admin.filter-panel>

        @if ($tab === 'office')
            <section id="office-internal" aria-labelledby="office-internal-heading" class="scroll-mt-6 space-y-3">
                {{-- Header khusus mobile --}}
                <div class="flex flex-wrap items-end justify-between gap-3 md:hidden">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <flux:heading id="office-internal-heading" size="lg">{{ __('Office Internal SanMal') }}</flux:heading>
                            <x-ui.badge color="neutral">{{ number_format($offices->total()) }} Office</x-ui.badge>
                        </div>
                        <flux:text class="mt-0.5 text-sm">{{ __('Kantor internal berdiri sendiri, tidak terikat pada client tertentu.') }}</flux:text>
                    </div>
                </div>

                @if ($offices->count() > 0)
                    {{-- Desktop: Unified Office Table Card --}}
                    <x-ui.card padding="p-0" class="hidden overflow-hidden md:block">
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-sanmal-border px-5 py-4 dark:border-sanmal-border-dark/60">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="text-base font-semibold text-sanmal-text-primary">{{ __('Office Internal SanMal') }}</h2>
                                    <x-ui.badge color="neutral">{{ number_format($offices->total()) }} Office</x-ui.badge>
                                </div>
                                <p class="mt-0.5 text-sm text-sanmal-text-muted">{{ __('Kantor internal berdiri sendiri, tidak terikat pada client tertentu.') }}</p>
                            </div>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="sanmal-table w-full table-fixed text-left text-sm">
                                <caption class="sr-only">{{ __('Daftar Office internal SanMal') }}</caption>
                                <colgroup>
                                    <col class="w-[20%]">
                                    <col class="w-[35%]">
                                    <col class="w-[15%]">
                                    <col class="w-[11%]">
                                    <col class="w-[10%]">
                                    <col class="w-[9%]">
                                </colgroup>
                                <thead class="border-b border-sanmal-border bg-sanmal-surface-secondary/50 text-xs font-semibold text-sanmal-text-muted dark:border-sanmal-border-dark/60 dark:bg-sanmal-surface-secondary-dark/50">
                                    <tr>
                                        <th scope="col" class="px-4 py-3 first:ps-5">{{ __('Nama Office') }}</th>
                                        <th scope="col" class="px-4 py-3">{{ __('Alamat') }}</th>
                                        <th scope="col" class="px-4 py-3">{{ __('Zona waktu') }}</th>
                                        <th scope="col" class="px-4 py-3 text-right">{{ __('Rekam Absensi') }}</th>
                                        <th scope="col" class="px-4 py-3">{{ __('Status') }}</th>
                                        <th scope="col" class="px-4 py-3 text-right last:pe-5">{{ __('Aksi') }}</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-sanmal-border/60 dark:divide-sanmal-border-dark/40">
                                    @foreach ($offices as $office)
                                        <tr class="group/row align-middle transition-colors duration-150 hover:bg-sanmal-surface-secondary/60 dark:hover:bg-sanmal-surface-elevated-dark/60">
                                            <th scope="row" class="break-words px-4 py-3.5 font-semibold leading-snug text-sanmal-text-primary first:ps-5">
                                                {{ $office->name }}
                                            </th>
                                            <td class="px-4 py-3.5 text-sanmal-text-secondary">
                                                <x-admin.location-map-link
                                                    :address="$office->address"
                                                    :google-maps-url="$office->google_maps_url"
                                                    :latitude="$office->latitude"
                                                    :longitude="$office->longitude"
                                                    text-class="line-clamp-2 break-words leading-relaxed"
                                                />
                                            </td>
                                            <td class="break-words px-4 py-3.5 text-sm sanmal-numeric text-sanmal-text-secondary">{{ $office->timezone }}</td>
                                            <td class="px-4 py-3.5 text-right font-medium sanmal-numeric tabular-nums text-sanmal-text-primary">{{ number_format($office->attendance_records_count) }}</td>
                                            <td class="px-4 py-3.5">
                                                <x-ui.badge :color="$office->is_active ? 'green' : 'neutral'">{{ $office->is_active ? __('Aktif') : __('Nonaktif') }}</x-ui.badge>
                                            </td>
                                            <td class="px-4 py-3.5 text-right last:pe-5">
                                                <x-ui.button
                                                    size="sm"
                                                    variant="ghost"
                                                    href="{{ route('admin.lokasi.edit', $office) }}"
                                                    class="transition-colors duration-150 group-hover/row:bg-sanmal-surface-secondary dark:group-hover/row:bg-sanmal-surface-elevated-dark"
                                                    :aria-label="__('Edit :name', ['name' => $office->name])"
                                                >
                                                    {{ __('Edit') }}
                                                </x-ui.button>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        @if ($offices->hasPages())
                            <div class="border-t border-sanmal-border bg-sanmal-surface-card px-5 py-3 dark:border-sanmal-border-dark/60 dark:bg-sanmal-surface-card-dark">
                                {{ $offices->links('pagination::tailwind', ['variant' => 'integrated']) }}
                            </div>
                        @endif
                    </x-ui.card>

                    {{-- Mobile: Kartu Office --}}
                    <div class="grid gap-3 md:hidden">
                        @foreach ($offices as $office)
                            <x-ui.card as="article" padding="p-4" class="min-w-0">
                                <div class="flex min-w-0 items-start justify-between gap-3">
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <h3 class="break-words font-semibold leading-snug text-sanmal-text-primary">{{ $office->name }}</h3>
                                            <x-ui.badge :color="$office->is_active ? 'green' : 'neutral'">{{ $office->is_active ? __('Aktif') : __('Nonaktif') }}</x-ui.badge>
                                        </div>
                                    </div>
                                    <x-ui.button
                                        size="sm"
                                        variant="ghost"
                                        href="{{ route('admin.lokasi.edit', $office) }}"
                                        class="min-w-0 shrink-0"
                                        :aria-label="__('Edit :name', ['name' => $office->name])"
                                    >
                                        {{ __('Edit') }}
                                    </x-ui.button>
                                </div>

                                <div class="mt-2.5 border-t border-sanmal-border pt-2.5 dark:border-sanmal-border-dark/60">
                                    @if ($office->address)
                                        <p class="text-sm leading-relaxed text-sanmal-text-secondary">
                                            <x-admin.location-map-link
                                                :address="$office->address"
                                                :google-maps-url="$office->google_maps_url"
                                                :latitude="$office->latitude"
                                                :longitude="$office->longitude"
                                                text-class="line-clamp-3 break-words"
                                            />
                                        </p>
                                    @else
                                        <p class="text-sm text-sanmal-text-muted">{{ __('Alamat belum diisi') }}</p>
                                    @endif

                                    <div class="mt-2.5 flex flex-wrap items-center justify-between gap-2 text-xs text-sanmal-text-muted">
                                        <span class="sanmal-numeric">{{ $office->timezone }}</span>
                                        <span><span class="font-medium sanmal-numeric tabular-nums text-sanmal-text-secondary">{{ number_format($office->attendance_records_count) }}</span> {{ __('rekaman absensi') }}</span>
                                    </div>
                                </div>
                            </x-ui.card>
                        @endforeach

                        @if ($offices->hasPages())
                            <div class="pt-1">
                                {{ $offices->links('pagination::tailwind', ['variant' => 'minimal']) }}
                            </div>
                        @endif
                    </div>
                @else
                    <x-admin.empty-state
                        :message="$term !== '' ? __('Tidak ada Office yang cocok dengan pencarian.') : __('Belum ada Office Internal SanMal.')"
                    >
                        {{ $term !== '' ? __('Tidak ada Office yang cocok dengan pencarian.') : __('Belum ada Office Internal SanMal.') }}
                        <x-slot:action>
                            @if ($term !== '')
                                <x-ui.button href="{{ route('admin.klien.index', ['tab' => 'office']) }}" variant="outline" icon="x-mark">{{ __('Reset pencarian') }}</x-ui.button>
                            @else
                                <x-ui.button href="{{ route('admin.lokasi.create', ['type' => 'office']) }}" variant="outline" icon="plus">{{ __('Tambah Office') }}</x-ui.button>
                            @endif
                        </x-slot:action>
                    </x-admin.empty-state>
                @endif
            </section>
        @else
            <section id="client-directory" aria-labelledby="client-directory-heading" class="scroll-mt-6 space-y-3">
                {{-- Header khusus mobile --}}
                <div class="flex flex-wrap items-end justify-between gap-3 md:hidden">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <flux:heading id="client-directory-heading" size="lg">{{ __('Daftar Client') }}</flux:heading>
                            <x-ui.badge color="neutral">{{ number_format($clients->total()) }} Client</x-ui.badge>
                        </div>
                        <flux:text class="mt-0.5 text-sm">{{ __('Kelola site dan project dari halaman detail masing-masing client.') }}</flux:text>
                    </div>
                </div>

                @if ($clients->count() > 0)
                    {{-- Desktop: Unified Client Table Card --}}
                    <x-ui.card padding="p-0" class="hidden overflow-hidden md:block">
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-sanmal-border px-5 py-4 dark:border-sanmal-border-dark/60">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="text-base font-semibold text-sanmal-text-primary">{{ __('Daftar Client') }}</h2>
                                    <x-ui.badge color="neutral">{{ number_format($clients->total()) }} Client</x-ui.badge>
                                </div>
                                <p class="mt-0.5 text-sm text-sanmal-text-muted">{{ __('Kelola site dan project dari halaman detail masing-masing client.') }}</p>
                            </div>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="sanmal-table w-full table-fixed text-left text-sm">
                                <caption class="sr-only">{{ __('Daftar Client terdaftar') }}</caption>
                                <colgroup>
                                    <col class="w-[26%]">
                                    <col class="w-[30%]">
                                    <col class="w-[16%]">
                                    <col class="w-[10%]">
                                    <col class="w-[18%]">
                                </colgroup>
                                <thead class="border-b border-sanmal-border bg-sanmal-surface-secondary/50 text-xs font-semibold text-sanmal-text-muted dark:border-sanmal-border-dark/60 dark:bg-sanmal-surface-secondary-dark/50">
                                    <tr>
                                        <th scope="col" class="px-4 py-3 first:ps-5">{{ __('Client') }}</th>
                                        <th scope="col" class="px-4 py-3">{{ __('Kontak & Alamat') }}</th>
                                        <th scope="col" class="px-4 py-3">{{ __('Site') }}</th>
                                        <th scope="col" class="px-4 py-3">{{ __('Project') }}</th>
                                        <th scope="col" class="px-4 py-3 text-right last:pe-5">{{ __('Aksi') }}</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-sanmal-border/60 dark:divide-sanmal-border-dark/40">
                                    @foreach ($clients as $client)
                                        @php
                                            $primarySite = $client->locations->first(fn ($loc) => filled($loc->address) || $loc->mapsUrl() !== null);
                                        @endphp
                                        <tr class="group/row align-middle transition-colors duration-150 hover:bg-sanmal-surface-secondary/60 dark:hover:bg-sanmal-surface-elevated-dark/60">
                                            <th scope="row" class="px-4 py-3.5 first:ps-5">
                                                <a
                                                    href="{{ route('admin.klien.show', $client) }}"
                                                    class="block break-words text-sm font-semibold leading-snug text-sanmal-text-primary transition-colors hover:text-sanmal-brand-blue focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)] dark:hover:text-[var(--color-sanmal-brand-blue-light)]"
                                                >
                                                    {{ $client->name }}
                                                </a>
                                                <p class="mt-0.5 text-xs font-medium sanmal-numeric text-sanmal-text-muted">{{ $client->code }}</p>
                                            </th>
                                            <td class="px-4 py-3.5">
                                                <p class="break-words text-sm text-sanmal-text-primary">{{ $client->phone ?: '—' }}</p>
                                                @if ($client->address)
                                                    <p class="mt-0.5 line-clamp-2 text-xs leading-relaxed text-sanmal-text-secondary">{{ $client->address }}</p>
                                                @elseif ($primarySite)
                                                    <div class="mt-0.5 text-xs leading-relaxed text-sanmal-text-secondary">
                                                        <span class="font-medium text-sanmal-text-muted">{{ $primarySite->name }}:</span>
                                                        <x-admin.location-map-link
                                                            :address="$primarySite->address"
                                                            :google-maps-url="$primarySite->google_maps_url"
                                                            :latitude="$primarySite->latitude"
                                                            :longitude="$primarySite->longitude"
                                                            text-class="line-clamp-2"
                                                        />
                                                    </div>
                                                @else
                                                    <p class="mt-0.5 text-xs text-sanmal-text-muted">{{ __('Belum ada Site / alamat') }}</p>
                                                @endif
                                            </td>
                                            <td class="px-4 py-3.5 sanmal-numeric tabular-nums">
                                                <span class="text-sm font-semibold text-sanmal-text-primary">{{ number_format($client->locations_count) }}</span>
                                                <div class="mt-0.5 flex flex-wrap items-center gap-x-2 text-xs text-sanmal-text-muted">
                                                    <span>{{ $client->active_locations_count }} {{ __('aktif') }}</span>
                                                    <span>{{ $client->inactive_locations_count }} {{ __('nonaktif') }}</span>
                                                </div>
                                            </td>
                                            <td class="px-4 py-3.5 text-sm font-semibold sanmal-numeric tabular-nums text-sanmal-text-primary">{{ number_format($client->projects_count) }}</td>
                                            <td class="whitespace-nowrap px-4 py-3.5 text-right last:pe-5">
                                                <div class="inline-flex items-center justify-end gap-1.5">
                                                    <x-ui.button
                                                        size="sm"
                                                        variant="ghost"
                                                        href="{{ route('admin.klien.edit', $client) }}"
                                                        :aria-label="__('Edit :name', ['name' => $client->name])"
                                                    >
                                                        {{ __('Edit') }}
                                                    </x-ui.button>
                                                    <x-ui.button
                                                        size="sm"
                                                        variant="outline"
                                                        href="{{ route('admin.klien.show', $client) }}"
                                                        class="transition-colors duration-150 group-hover/row:border-sanmal-brand-blue/50 group-hover/row:bg-sanmal-surface-secondary dark:group-hover/row:bg-sanmal-surface-elevated-dark"
                                                    >
                                                        {{ __('Detail') }}
                                                    </x-ui.button>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        @if ($clients->hasPages())
                            <div class="border-t border-sanmal-border bg-sanmal-surface-card px-5 py-3 dark:border-sanmal-border-dark/60 dark:bg-sanmal-surface-card-dark">
                                {{ $clients->links('pagination::tailwind', ['variant' => 'integrated']) }}
                            </div>
                        @endif
                    </x-ui.card>

                    {{-- Mobile: Kartu Client --}}
                    <div class="grid gap-3 md:hidden">
                        @foreach ($clients as $client)
                            @php
                                $primarySite = $client->locations->first(fn ($loc) => filled($loc->address) || $loc->mapsUrl() !== null);
                            @endphp
                            <x-ui.card as="article" padding="p-4" class="min-w-0">
                                <div class="flex min-w-0 items-start justify-between gap-3">
                                    <div class="min-w-0 flex-1">
                                        <a
                                            href="{{ route('admin.klien.show', $client) }}"
                                            class="break-words text-base font-semibold leading-snug text-sanmal-text-primary hover:text-sanmal-brand-blue focus-visible:rounded-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)]"
                                        >
                                            {{ $client->name }}
                                        </a>
                                        <p class="mt-0.5 text-xs font-medium sanmal-numeric text-sanmal-text-muted">{{ $client->code }}</p>
                                    </div>
                                    <x-ui.button
                                        size="sm"
                                        variant="ghost"
                                        href="{{ route('admin.klien.edit', $client) }}"
                                        class="min-w-0 shrink-0"
                                        :aria-label="__('Edit :name', ['name' => $client->name])"
                                    >
                                        {{ __('Edit') }}
                                    </x-ui.button>
                                </div>

                                <div class="mt-3 space-y-1.5 text-sm text-sanmal-text-secondary">
                                    <p class="break-words font-medium text-sanmal-text-primary">{{ $client->phone ?: __('Kontak belum diisi') }}</p>
                                    @if ($client->address)
                                        <p class="line-clamp-2 text-sm leading-relaxed text-sanmal-text-secondary">{{ $client->address }}</p>
                                    @elseif ($primarySite)
                                        <div class="text-sm leading-relaxed text-sanmal-text-secondary">
                                            <span class="font-medium text-sanmal-text-muted">{{ $primarySite->name }}:</span>
                                            <x-admin.location-map-link
                                                :address="$primarySite->address"
                                                :google-maps-url="$primarySite->google_maps_url"
                                                :latitude="$primarySite->latitude"
                                                :longitude="$primarySite->longitude"
                                                text-class="line-clamp-2"
                                            />
                                        </div>
                                    @else
                                        <p class="text-xs text-sanmal-text-muted">{{ __('Belum ada Site / alamat') }}</p>
                                    @endif
                                </div>

                                <dl class="mt-3 grid grid-cols-2 gap-2 rounded-lg bg-sanmal-surface-secondary p-3 dark:bg-sanmal-surface-secondary-dark">
                                    <div class="min-w-0">
                                        <dt class="text-xs text-sanmal-text-muted">{{ __('Site') }}</dt>
                                        <dd class="mt-0.5 font-semibold sanmal-numeric tabular-nums text-sanmal-text-primary">
                                            {{ number_format($client->locations_count) }}
                                        </dd>
                                        <p class="mt-0.5 flex flex-wrap gap-x-2 text-xs leading-snug text-sanmal-text-muted">
                                            <span>{{ $client->active_locations_count }} {{ __('aktif') }}</span>
                                            <span>{{ $client->inactive_locations_count }} {{ __('nonaktif') }}</span>
                                        </p>
                                    </div>
                                    <div class="min-w-0 border-s border-sanmal-border ps-3 dark:border-sanmal-border-dark">
                                        <dt class="text-xs text-sanmal-text-muted">{{ __('Project') }}</dt>
                                        <dd class="mt-0.5 font-semibold sanmal-numeric tabular-nums text-sanmal-text-primary">{{ number_format($client->projects_count) }}</dd>
                                    </div>
                                </dl>

                                <div class="mt-3">
                                    <x-ui.button
                                        size="base"
                                        variant="outline"
                                        href="{{ route('admin.klien.show', $client) }}"
                                        class="w-full justify-center"
                                    >
                                        {{ __('Detail Client') }}
                                    </x-ui.button>
                                </div>
                            </x-ui.card>
                        @endforeach

                        @if ($clients->hasPages())
                            <div class="pt-1">
                                {{ $clients->links('pagination::tailwind', ['variant' => 'minimal']) }}
                            </div>
                        @endif
                    </div>
                @else
                    <x-admin.empty-state
                        :message="$term !== '' ? __('Tidak ada Client yang cocok dengan pencarian.') : __('Belum ada Client terdaftar.')"
                    >
                        {{ $term !== '' ? __('Tidak ada Client yang cocok dengan pencarian.') : __('Belum ada Client terdaftar.') }}
                        <x-slot:action>
                            @if ($term !== '')
                                <x-ui.button href="{{ route('admin.klien.index') }}" variant="outline" icon="x-mark">{{ __('Reset pencarian') }}</x-ui.button>
                            @else
                                <x-ui.button href="{{ route('admin.klien.create') }}" variant="outline" icon="plus">{{ __('Tambah Client') }}</x-ui.button>
                            @endif
                        </x-slot:action>
                    </x-admin.empty-state>
                @endif
            </section>
        @endif
    </x-ui.page>
</x-layouts::app>
