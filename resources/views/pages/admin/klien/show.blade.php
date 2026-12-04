<x-layouts::app :title="$client->name">
    <x-ui.page gap="5" class="pb-[env(safe-area-inset-bottom,0px)] lg:pb-0">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <x-ui.button size="sm" variant="ghost" icon="arrow-left" href="{{ route('admin.klien.index') }}" class="-ms-2">
                {{ __('Kembali ke Master Data Client') }}
            </x-ui.button>
        </div>

        <x-admin.flash-message />

        {{-- Header Identitas Client --}}
        <x-ui.card as="header" padding="p-4 sm:p-6">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between lg:gap-6">
                <div class="flex min-w-0 flex-1 items-start gap-3.5 sm:gap-4">
                    <div
                        class="hidden size-12 shrink-0 items-center justify-center rounded-xl bg-sanmal-surface-secondary text-sanmal-brand-blue dark:bg-sanmal-surface-elevated-dark dark:text-[var(--color-sanmal-brand-blue-light)] sm:flex lg:size-13"
                        aria-hidden="true"
                    >
                        <flux:icon name="building-office-2" class="size-6" />
                    </div>

                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1.5">
                            <flux:heading level="1" size="xl" class="break-words text-xl font-bold tracking-tight text-sanmal-text-primary sm:text-2xl">
                                {{ $client->name }}
                            </flux:heading>
                            <x-ui.badge size="sm" color="neutral" class="shrink-0 sanmal-numeric">
                                {{ $client->code }}
                            </x-ui.badge>
                        </div>

                        <dl class="mt-2.5 flex flex-col gap-2 text-sm text-sanmal-text-secondary sm:flex-row sm:flex-wrap sm:items-start sm:gap-x-5 sm:gap-y-2">
                            <div class="flex min-w-0 items-center gap-2">
                                <dt class="sr-only">{{ __('Nomor telepon') }}</dt>
                                <flux:icon name="phone" class="size-4 shrink-0 text-sanmal-text-muted" aria-hidden="true" />
                                <dd class="min-w-0">
                                    @if ($client->phone)
                                        <a
                                            href="tel:{{ preg_replace('/[^0-9+]/', '', $client->phone) }}"
                                            class="font-medium sanmal-numeric text-sanmal-text-primary underline-offset-4 hover:text-sanmal-brand-blue hover:underline focus-visible:rounded-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)] dark:hover:text-[var(--color-sanmal-brand-blue-light)]"
                                        >
                                            {{ $client->phone }}
                                        </a>
                                    @else
                                        <span class="text-sanmal-text-muted">{{ __('Kontak belum diisi') }}</span>
                                    @endif
                                </dd>
                            </div>

                            <div class="flex min-w-0 max-w-2xl items-start gap-2">
                                <dt class="sr-only">{{ __('Alamat') }}</dt>
                                <flux:icon name="map-pin" class="mt-0.5 size-4 shrink-0 text-sanmal-text-muted" aria-hidden="true" />
                                <dd class="min-w-0 break-words leading-relaxed">
                                    @if ($client->address)
                                        {{ $client->address }}
                                    @else
                                        <span class="text-sanmal-text-muted">{{ __('Alamat belum diisi') }}</span>
                                    @endif
                                </dd>
                            </div>
                        </dl>
                    </div>
                </div>

                <div class="grid w-full shrink-0 grid-cols-1 gap-2 min-[340px]:grid-cols-2 sm:flex sm:w-auto sm:flex-wrap sm:items-center lg:justify-end">
                    <x-ui.button
                        href="{{ route('admin.klien.edit', $client) }}"
                        variant="outline"
                        size="base"
                        icon="pencil-square"
                        class="w-full justify-center sm:w-auto"
                    >
                        {{ __('Edit Client') }}
                    </x-ui.button>
                    <x-ui.button
                        href="{{ route('admin.lokasi.create', ['client_id' => $client->id]) }}"
                        variant="primary"
                        size="base"
                        icon="plus"
                        class="w-full justify-center sm:w-auto"
                    >
                        {{ __('Tambah Site') }}
                    </x-ui.button>
                </div>
            </div>
        </x-ui.card>

        {{-- Ringkasan Client --}}
        <section aria-labelledby="client-summary-heading" class="space-y-3">
            <flux:heading id="client-summary-heading" level="2" size="lg">{{ __('Ringkasan Client') }}</flux:heading>
            <div class="grid grid-cols-2 gap-2.5 sm:gap-3 md:grid-cols-4">
                <x-ui.metric
                    :label="__('Total Site')"
                    :value="number_format($client->locations->count())"
                    icon="map-pin"
                    tone="brand"
                />
                <x-ui.metric
                    :label="__('Site aktif')"
                    :value="number_format($client->locations->where('is_active', true)->count())"
                    icon="check-circle"
                    tone="success"
                />
                <x-ui.metric
                    :label="__('Site nonaktif')"
                    :value="number_format($client->locations->where('is_active', false)->count())"
                    icon="pause-circle"
                    tone="neutral"
                />
                <x-ui.metric
                    :label="__('Total Project')"
                    :value="number_format($client->projects_count)"
                    icon="briefcase"
                    tone="info"
                />
            </div>
        </section>

        {{-- Daftar Site & Project --}}
        <section aria-labelledby="client-sites-heading" class="space-y-4">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <flux:heading id="client-sites-heading" level="2" size="lg" class="text-sanmal-text-primary">
                            {{ __('Site milik Client') }}
                        </flux:heading>
                        <x-ui.badge color="neutral" class="sanmal-numeric">
                            {{ number_format($client->locations->count()) }} {{ __('Site') }}
                        </x-ui.badge>
                    </div>
                    <flux:text class="mt-1 max-w-2xl text-sm leading-relaxed text-sanmal-text-secondary">
                        {{ __('Setiap project ditampilkan di bawah site tempat project tersebut terdaftar.') }}
                    </flux:text>
                </div>
            </div>

            <div class="space-y-4">
                @forelse ($client->locations as $location)
                    @php
                        $hasCoordinates = $location->latitude !== null && $location->longitude !== null;
                    @endphp
                    <x-ui.card as="article" padding="p-0" class="overflow-hidden">
                        <div class="p-4 sm:p-5">
                            <div class="flex flex-col gap-4 md:flex-row md:items-start md:justify-between">
                                <div class="min-w-0 flex-1 space-y-2.5">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h3 class="break-words text-base font-semibold leading-snug text-sanmal-text-primary sm:text-lg">
                                            {{ $location->name }}
                                        </h3>
                                        <x-ui.badge :color="$location->is_active ? 'green' : 'neutral'" size="sm">
                                            {{ $location->is_active ? __('Aktif') : __('Nonaktif') }}
                                        </x-ui.badge>
                                        @if ($hasCoordinates)
                                            <x-ui.badge color="success" size="sm" icon="check-circle">
                                                {{ __('Koordinat GPS siap') }}
                                            </x-ui.badge>
                                        @else
                                            <x-ui.badge color="warning" size="sm" icon="exclamation-triangle">
                                                {{ __('GPS belum lengkap') }}
                                            </x-ui.badge>
                                        @endif
                                    </div>

                                    <div class="flex max-w-2xl items-start gap-2 text-sm leading-relaxed text-sanmal-text-secondary">
                                        <flux:icon name="map-pin" class="mt-0.5 size-4 shrink-0 text-sanmal-text-muted" aria-hidden="true" />
                                        <div class="min-w-0">
                                            <x-admin.location-map-link
                                                :address="$location->address"
                                                :google-maps-url="$location->google_maps_url"
                                                :latitude="$location->latitude"
                                                :longitude="$location->longitude"
                                                shareable
                                            />
                                        </div>
                                    </div>

                                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs text-sanmal-text-muted">
                                        <span class="inline-flex items-center gap-1.5 sanmal-numeric">
                                            <flux:icon name="globe-alt" class="size-3.5 shrink-0" aria-hidden="true" />
                                            <span title="{{ $location->timezone }}">{{ \App\Enums\AppTimezone::abbreviationFor($location->timezone) }}</span>
                                        </span>
                                        <span class="inline-flex items-center gap-1.5 sanmal-numeric tabular-nums">
                                            <flux:icon name="briefcase" class="size-3.5 shrink-0" aria-hidden="true" />
                                            <span>{{ number_format($location->projects_count) }} {{ __('Project') }}</span>
                                        </span>
                                        <span class="inline-flex items-center gap-1.5 sanmal-numeric tabular-nums">
                                            <flux:icon name="clock" class="size-3.5 shrink-0" aria-hidden="true" />
                                            <span>{{ number_format($location->attendance_records_count) }} {{ __('catatan absensi') }}</span>
                                        </span>
                                    </div>

                                    @if (! $hasCoordinates)
                                        <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-sanmal-warning/25 bg-sanmal-warning-surface px-3 py-2 text-xs text-sanmal-warning-text">
                                            <span class="inline-flex items-center gap-1.5 font-medium">
                                                <flux:icon name="exclamation-triangle" class="size-4 shrink-0" aria-hidden="true" />
                                                <span>{{ __('Koordinat belum lengkap; radius absensi belum dapat digunakan.') }}</span>
                                            </span>
                                            <a
                                                href="{{ route('admin.lokasi.edit', $location) }}"
                                                class="font-semibold underline underline-offset-4 hover:opacity-80 focus-visible:rounded-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)]"
                                            >
                                                {{ __('Lengkapi koordinat') }}
                                            </a>
                                        </div>
                                    @endif
                                </div>

                                <div @class([
                                    'grid w-full shrink-0 gap-2 sm:flex sm:w-auto sm:flex-wrap sm:items-center md:justify-end',
                                    'grid-cols-1 min-[340px]:grid-cols-2' => $location->is_active,
                                    'grid-cols-1' => ! $location->is_active,
                                ])>
                                    @if ($location->is_active)
                                        <x-ui.button
                                            size="sm"
                                            variant="outline"
                                            icon="plus"
                                            href="{{ route('admin.proyek.create', ['client_id' => $client->id, 'location_id' => $location->id]) }}"
                                            class="w-full justify-center sm:w-auto"
                                        >
                                            {{ __('Tambah Proyek') }}
                                        </x-ui.button>
                                    @endif
                                    <x-ui.button
                                        size="sm"
                                        :variant="$location->is_active ? 'ghost' : 'outline'"
                                        icon="pencil-square"
                                        href="{{ route('admin.lokasi.edit', $location) }}"
                                        class="w-full justify-center sm:w-auto"
                                    >
                                        {{ __('Edit Site') }}
                                    </x-ui.button>
                                </div>
                            </div>
                        </div>

                        <div class="border-t border-sanmal-border bg-sanmal-surface-secondary/35 dark:border-sanmal-border-dark/60 dark:bg-sanmal-surface-secondary-dark/35">
                            <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-2.5 sm:px-5">
                                <div class="flex items-center gap-2">
                                    <h4 class="text-sm font-semibold text-sanmal-text-primary">{{ __('Project di Site ini') }}</h4>
                                    <span class="inline-flex min-w-5 items-center justify-center rounded bg-sanmal-surface-secondary px-1.5 py-0.5 text-xs font-semibold sanmal-numeric text-sanmal-text-secondary dark:bg-sanmal-surface-elevated-dark">
                                        {{ number_format($location->projects_count) }}
                                    </span>
                                </div>
                            </div>

                            @if ($location->projects->isNotEmpty())
                                <ul class="divide-y divide-sanmal-border/60 border-t border-sanmal-border/60 bg-sanmal-surface-card dark:divide-sanmal-border-dark/50 dark:border-sanmal-border-dark/50 dark:bg-sanmal-surface-card-dark">
                                    @foreach ($location->projects->take(3) as $project)
                                        <li class="flex flex-col gap-3 px-4 py-3 transition-colors duration-150 hover:bg-sanmal-surface-secondary/45 sm:flex-row sm:items-center sm:justify-between sm:gap-4 sm:px-5 dark:hover:bg-sanmal-surface-elevated-dark/50">
                                            <div class="min-w-0 flex-1">
                                                <div class="flex items-start justify-between gap-2 sm:block">
                                                    <a
                                                        href="{{ route('admin.proyek.show', $project) }}"
                                                        class="min-w-0 break-words text-sm font-semibold leading-snug text-sanmal-text-primary transition-colors hover:text-sanmal-brand-blue focus-visible:rounded-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)] dark:hover:text-[var(--color-sanmal-brand-blue-light)]"
                                                    >
                                                        {{ $project->name }}
                                                    </a>
                                                    <div class="shrink-0 sm:hidden">
                                                        <x-ui.status-badge :status="$project->status" size="sm" />
                                                    </div>
                                                </div>
                                                <p class="mt-0.5 flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs text-sanmal-text-muted">
                                                    <span class="break-all font-medium sanmal-numeric">{{ $project->code }}</span>
                                                    <span aria-hidden="true">·</span>
                                                    <span>{{ $project->project_type->label() }}</span>
                                                </p>
                                            </div>

                                            <div class="grid grid-cols-2 items-center gap-2 sm:flex sm:shrink-0 sm:gap-2">
                                                <div class="hidden shrink-0 sm:flex sm:items-center">
                                                    <x-ui.status-badge :status="$project->status" />
                                                </div>
                                                <x-ui.button
                                                    size="sm"
                                                    variant="ghost"
                                                    href="{{ route('admin.proyek.edit', $project) }}"
                                                    class="w-full justify-center sm:w-auto"
                                                >
                                                    {{ __('Edit Project') }}
                                                </x-ui.button>
                                                <x-ui.button
                                                    size="sm"
                                                    variant="outline"
                                                    icon-trailing="chevron-right"
                                                    href="{{ route('admin.proyek.show', $project) }}"
                                                    class="w-full justify-center sm:w-auto"
                                                >
                                                    {{ __('Detail') }}
                                                </x-ui.button>
                                            </div>
                                        </li>
                                    @endforeach
                                </ul>

                                @if ($location->projects_count > 3)
                                    <div class="flex justify-end border-t border-sanmal-border/60 px-4 py-2.5 sm:px-5 dark:border-sanmal-border-dark/50">
                                        <x-ui.button
                                            size="sm"
                                            variant="ghost"
                                            icon-trailing="chevron-right"
                                            href="{{ route('admin.proyek.index', ['client_id' => $client->id, 'location_id' => $location->id]) }}"
                                        >
                                            {{ __('Lihat semua Project') }} ({{ number_format($location->projects_count) }})
                                        </x-ui.button>
                                    </div>
                                @endif
                            @else
                                <div class="flex flex-wrap items-center justify-between gap-2 border-t border-sanmal-border/60 bg-sanmal-surface-card px-4 py-3.5 text-sm text-sanmal-text-muted sm:px-5 dark:border-sanmal-border-dark/50 dark:bg-sanmal-surface-card-dark">
                                    <span>{{ __('Belum ada Project pada Site ini.') }}</span>
                                    @if ($location->is_active)
                                        <a
                                            href="{{ route('admin.proyek.create', ['client_id' => $client->id, 'location_id' => $location->id]) }}"
                                            class="inline-flex items-center gap-1 text-xs font-semibold text-sanmal-link underline-offset-4 hover:text-sanmal-brand-blue hover:underline focus-visible:rounded-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)] dark:hover:text-[var(--color-sanmal-brand-blue-light)]"
                                        >
                                            <flux:icon name="plus" class="size-3.5 shrink-0" aria-hidden="true" />
                                            <span>{{ __('Tambah Proyek pertama') }}</span>
                                        </a>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </x-ui.card>
                @empty
                    <x-admin.empty-state
                        icon="map-pin"
                        :title="__('Belum ada Site terdaftar')"
                        :message="__('Client ini belum memiliki Site.')"
                    >
                        {{ __('Client ini belum memiliki Site.') }}
                        <x-slot:action>
                            <x-ui.button href="{{ route('admin.lokasi.create', ['client_id' => $client->id]) }}" variant="outline" icon="plus">{{ __('Tambah Site') }}</x-ui.button>
                        </x-slot:action>
                    </x-admin.empty-state>
                @endforelse
            </div>
        </section>
    </x-ui.page>
</x-layouts::app>
