<x-layouts::app :title="__('Master Data Client')">
    <x-ui.page>
        <x-admin.page-header
            :title="__('Master Data Client')"
            :description="__('Kelola Client, Site, dan kantor internal SanMal.')"
        >
            <div class="flex w-full items-center gap-2 md:w-auto">
                <x-ui.button
                    href="#office-internal"
                    variant="ghost"
                    icon="building-office-2"
                    class="min-w-0 shrink-0"
                >
                    {{ __('Office') }} <span class="sanmal-numeric">({{ number_format($offices->total()) }})</span>
                </x-ui.button>
                <x-ui.button
                    href="{{ route('admin.klien.create') }}"
                    variant="primary"
                    icon="plus"
                    class="flex-1 justify-center"
                >
                    {{ __('Tambah Client') }}
                </x-ui.button>
            </div>
        </x-admin.page-header>

        <x-admin.flash-message />

        <section aria-label="{{ __('Ringkasan client') }}" class="grid grid-cols-3 gap-2 sm:gap-3">
            <x-ui.metric :label="__('Total client')" :value="number_format($metrics['clients'])" icon="building-office" tone="brand" hint="{{ __('Jumlah client terdaftar') }}" />
            <x-ui.metric :label="__('Site')" :value="number_format($metrics['sites'])" icon="map-pin" tone="info" hint="{{ __('Jumlah lokasi site terdaftar') }}" />
            <x-ui.metric :label="__('Office internal')" :value="number_format($metrics['offices'])" icon="building-office-2" tone="neutral" hint="{{ __('Jumlah kantor internal SanMal') }}" />
        </section>

        @php
            $activeFilterSummary = $term !== '' ? '1 aktif' : '0 aktif';
        @endphp

        <x-admin.filter-panel :collapsible="true" :summary="$activeFilterSummary">
            <form
                method="GET"
                action="{{ route('admin.klien.index') }}"
                class="grid min-w-0 grid-cols-1 items-end gap-4 sm:grid-cols-[minmax(0,1fr)_auto]"
            >
                <div class="min-w-0">
                    <x-ui.input
                        name="q"
                        :value="$term"
                        :label="__('Pencarian')"
                        placeholder="Kode/nama Client, Site, alamat, atau Office"
                    />
                </div>
                <div class="flex flex-wrap items-center gap-2 pb-px sm:justify-end">
                    <x-ui.button type="submit" size="base" icon="magnifying-glass" aria-label="{{ __('Cari') }}" class="min-w-11 md:min-w-9">
                        <span class="hidden sm:inline">{{ __('Cari') }}</span>
                    </x-ui.button>
                    @if ($term !== '')
                        <x-ui.button
                            href="{{ route('admin.klien.index') }}"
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

        <section id="office-internal" aria-labelledby="office-internal-heading" class="scroll-mt-6 space-y-3">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <flux:heading id="office-internal-heading" size="lg">{{ __('Office Internal SanMal') }}</flux:heading>
                        <x-ui.badge color="neutral">{{ number_format($offices->total()) }} Office</x-ui.badge>
                    </div>
                    <flux:text class="mt-0.5 max-w-2xl text-sm">{{ __('Kantor internal berdiri sendiri, tidak terikat pada client tertentu.') }}</flux:text>
                </div>
                <x-ui.button
                    href="{{ route('admin.lokasi.create', ['type' => 'office']) }}"
                    variant="primary"
                    icon="plus"
                    class="shrink-0"
                >
                    {{ __('Tambah Office') }}
                </x-ui.button>
            </div>

            @if ($offices->count() > 0)
                <x-ui.card padding="p-0" class="hidden overflow-hidden md:block">
                    <div class="overflow-x-auto">
                        <table class="sanmal-table w-full min-w-[840px] table-fixed text-left text-sm">
                            <caption class="sr-only">{{ __('Daftar Office internal SanMal') }}</caption>
                            <colgroup>
                                <col class="w-[19%]">
                                <col class="w-[40%]">
                                <col class="w-[14%]">
                                <col class="w-[10%]">
                                <col class="w-[9%]">
                                <col class="w-[8%]">
                            </colgroup>
                            <thead class="bg-sanmal-surface-secondary text-xs text-sanmal-text-secondary dark:bg-sanmal-surface-secondary-dark">
                                <tr>
                                    <th scope="col" class="px-4 py-3 font-medium">{{ __('Nama Office') }}</th>
                                    <th scope="col" class="px-4 py-3 font-medium">{{ __('Alamat') }}</th>
                                    <th scope="col" class="px-4 py-3 font-medium">{{ __('Zona waktu') }}</th>
                                    <th scope="col" class="px-4 py-3 text-right font-medium">{{ __('Rekam Absensi') }}</th>
                                    <th scope="col" class="px-4 py-3 font-medium">{{ __('Status') }}</th>
                                    <th scope="col" class="px-4 py-3 text-right font-medium">{{ __('Aksi') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-sanmal-border dark:divide-sanmal-border-dark">
                                @foreach ($offices as $office)
                                    <tr class="align-middle">
                                        <th scope="row" class="break-words px-4 py-3 font-medium leading-snug text-sanmal-text-primary">{{ $office->name }}</th>
                                        <td class="px-4 py-3 text-sanmal-text-secondary">
                                            <x-admin.location-map-link
                                                :address="$office->address"
                                                :google-maps-url="$office->google_maps_url"
                                                :latitude="$office->latitude"
                                                :longitude="$office->longitude"
                                                text-class="line-clamp-2 break-words leading-relaxed"
                                            />
                                        </td>
                                        <td class="break-words px-4 py-3 text-sm text-sanmal-text-secondary">{{ $office->timezone }}</td>
                                        <td class="px-4 py-3 text-right sanmal-numeric tabular-nums">{{ number_format($office->attendance_records_count) }}</td>
                                        <td class="px-4 py-3">
                                            <x-ui.badge :color="$office->is_active ? 'green' : 'neutral'">{{ $office->is_active ? __('Aktif') : __('Nonaktif') }}</x-ui.badge>
                                        </td>
                                        <td class="px-3 py-3 text-right">
                                            <x-ui.button
                                                size="sm"
                                                variant="ghost"
                                                href="{{ route('admin.lokasi.edit', $office) }}"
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
                </x-ui.card>

                <div class="grid gap-3 md:hidden">
                    @foreach ($offices as $office)
                        <x-ui.card as="article" padding="p-4" class="min-w-0">
                            <div class="flex min-w-0 items-start justify-between gap-3">
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h3 class="break-words font-medium leading-snug text-sanmal-text-primary">{{ $office->name }}</h3>
                                        <x-ui.badge :color="$office->is_active ? 'green' : 'neutral'">{{ $office->is_active ? __('Aktif') : __('Nonaktif') }}</x-ui.badge>
                                    </div>
                                </div>
                                <x-ui.button
                                    size="sm"
                                    variant="ghost"
                                    href="{{ route('admin.lokasi.edit', $office) }}"
                                    class="min-w-11 shrink-0"
                                    :aria-label="__('Edit :name', ['name' => $office->name])"
                                >
                                    {{ __('Edit') }}
                                </x-ui.button>
                            </div>

                            <div class="mt-2.5 border-t border-sanmal-border pt-2.5 dark:border-sanmal-border-dark">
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

                                <div class="mt-2.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-sanmal-text-muted">
                                    <span class="sanmal-numeric">{{ $office->timezone }}</span>
                                    <span aria-hidden="true">·</span>
                                    <span><span class="sanmal-numeric tabular-nums">{{ number_format($office->attendance_records_count) }}</span> {{ __('rekaman absensi') }}</span>
                                </div>
                            </div>
                        </x-ui.card>
                    @endforeach
                </div>
            @else
                <x-admin.empty-state
                    :message="$term !== '' ? 'Tidak ada Office yang cocok dengan pencarian.' : 'Belum ada Office Internal SanMal.'"
                >
                    <p>{{ $term !== '' ? 'Tidak ada Office yang cocok dengan pencarian.' : 'Belum ada Office Internal SanMal.' }}</p>
                    <x-ui.button href="{{ route('admin.lokasi.create', ['type' => 'office']) }}" variant="outline" icon="plus">{{ __('Tambah Office') }}</x-ui.button>
                </x-admin.empty-state>
            @endif

            @if ($offices->hasPages())
                {{ $offices->links('pagination::tailwind', ['variant' => 'minimal']) }}
            @endif
        </section>

        <section id="client-directory" aria-labelledby="client-directory-heading" class="scroll-mt-6 space-y-3">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div class="min-w-0">
                    <flux:heading id="client-directory-heading" size="lg">{{ __('Daftar Client') }}</flux:heading>
                    <flux:text class="mt-0.5 max-w-2xl text-sm">{{ __('Kelola site dan project dari halaman detail masing-masing client.') }}</flux:text>
                </div>
                <x-ui.badge color="neutral">{{ number_format($clients->total()) }} Client</x-ui.badge>
            </div>

            @if ($clients->count() > 0)
                <x-ui.card padding="p-0" class="hidden overflow-hidden md:block">
                    <div class="overflow-x-auto">
                        <table class="sanmal-table w-full min-w-[840px] table-fixed text-left text-sm">
                            <caption class="sr-only">{{ __('Daftar Client terdaftar') }}</caption>
                            <colgroup>
                                <col class="w-[34%]">
                                <col class="w-[20%]">
                                <col class="w-[16%]">
                                <col class="w-[12%]">
                                <col class="w-[18%]">
                            </colgroup>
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
                                        <th scope="row" class="px-4 py-3">
                                            <a
                                                href="{{ route('admin.klien.show', $client) }}"
                                                class="block break-words font-medium leading-snug text-sanmal-text-primary hover:text-accent focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)]"
                                            >
                                                {{ $client->name }}
                                            </a>
                                            <p class="mt-1 sanmal-numeric text-xs text-sanmal-text-muted">{{ $client->code }}</p>
                                            @if ($client->address)
                                                <p class="mt-1 line-clamp-2 break-words text-xs leading-relaxed text-sanmal-text-secondary">{{ $client->address }}</p>
                                            @endif
                                        </th>
                                        <td class="break-words px-4 py-3 text-sanmal-text-secondary">{{ $client->phone ?: '—' }}</td>
                                        <td class="px-4 py-3 sanmal-numeric tabular-nums">
                                            <span class="font-medium">{{ number_format($client->locations_count) }}</span>
                                            <span class="mt-0.5 block text-xs leading-snug text-sanmal-text-muted">{{ $client->active_locations_count }} {{ __('aktif') }} · {{ $client->inactive_locations_count }} {{ __('nonaktif') }}</span>
                                        </td>
                                        <td class="px-4 py-3 sanmal-numeric tabular-nums">{{ number_format($client->projects_count) }}</td>
                                        <td class="px-3 py-3 text-right whitespace-nowrap">
                                            <x-ui.button
                                                size="sm"
                                                variant="ghost"
                                                href="{{ route('admin.klien.edit', $client) }}"
                                                :aria-label="__('Edit :name', ['name' => $client->name])"
                                            >
                                                {{ __('Edit') }}
                                            </x-ui.button>
                                            <x-ui.button size="sm" variant="outline" href="{{ route('admin.klien.show', $client) }}">{{ __('Detail') }}</x-ui.button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </x-ui.card>

                <div class="grid gap-3 md:hidden">
                    @foreach ($clients as $client)
                        <x-ui.card as="article" padding="p-4" class="min-w-0">
                            <div class="flex min-w-0 items-start justify-between gap-3">
                                <div class="min-w-0 flex-1">
                                    <a
                                        href="{{ route('admin.klien.show', $client) }}"
                                        class="break-words font-semibold leading-snug text-sanmal-text-primary hover:text-accent focus-visible:rounded-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)]"
                                    >
                                        {{ $client->name }}
                                    </a>
                                    <p class="mt-1 sanmal-numeric text-xs text-sanmal-text-muted">{{ $client->code }}</p>
                                </div>
                                <x-ui.button
                                    size="sm"
                                    variant="ghost"
                                    href="{{ route('admin.klien.edit', $client) }}"
                                    class="min-w-11 shrink-0"
                                    :aria-label="__('Edit :name', ['name' => $client->name])"
                                >
                                    {{ __('Edit') }}
                                </x-ui.button>
                            </div>

                            <div class="mt-3 space-y-1.5 text-sm text-sanmal-text-secondary">
                                <p class="break-words">{{ $client->phone ?: __('Kontak belum diisi') }}</p>
                                @if ($client->address)
                                    <p class="line-clamp-2 break-words leading-relaxed">{{ $client->address }}</p>
                                @endif
                            </div>

                            <dl class="mt-3 grid grid-cols-2 gap-2 rounded-lg bg-sanmal-surface-secondary p-3 dark:bg-sanmal-surface-secondary-dark">
                                <div class="min-w-0">
                                    <dt class="text-xs text-sanmal-text-muted">{{ __('Site') }}</dt>
                                    <dd class="mt-0.5 font-semibold sanmal-numeric tabular-nums text-sanmal-text-primary">
                                        {{ number_format($client->locations_count) }}
                                    </dd>
                                    <p class="mt-0.5 text-xs leading-snug text-sanmal-text-muted">
                                        {{ $client->active_locations_count }} {{ __('aktif') }} · {{ $client->inactive_locations_count }} {{ __('nonaktif') }}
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
                </div>
            @else
                <x-admin.empty-state :message="$term !== '' ? 'Tidak ada Client yang cocok dengan pencarian.' : 'Belum ada Client terdaftar.'">
                    <p>{{ $term !== '' ? 'Tidak ada Client yang cocok dengan pencarian.' : 'Belum ada Client terdaftar.' }}</p>
                    <x-ui.button href="{{ route('admin.klien.create') }}" variant="outline" icon="plus">{{ __('Tambah Client') }}</x-ui.button>
                </x-admin.empty-state>
            @endif

            @if ($clients->hasPages())
                {{ $clients->links('pagination::tailwind', ['variant' => 'minimal']) }}
            @endif
        </section>
    </x-ui.page>
</x-layouts::app>
