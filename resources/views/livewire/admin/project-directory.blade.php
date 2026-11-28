<div class="space-y-5">
    @php
        $metrics = $this->metrics;
        $projects = $this->projects;
        $statuses = $this->statuses();
        $overdueCount = $this->overdueCount;
        $activeFilterCount = $this->activeFilterCount();
        $activeFilterSummary = $activeFilterCount.' aktif';
        $currentSortOption = $sortBy.':'.$sortDirection;
    @endphp

    <section aria-label="{{ __('Ringkasan proyek') }}" class="grid grid-cols-2 gap-2 sm:grid-cols-5 sm:gap-3">
        <div class="col-span-2 sm:col-span-1">
            <x-ui.metric
                class="h-full"
                :label="__('Total proyek')"
                :value="number_format($metrics['total'])"
                icon="briefcase"
                tone="brand"
                hint="{{ __('Jumlah proyek sesuai filter yang dipilih') }}"
            />
        </div>
        <x-ui.metric :label="__('Menunggu')" :value="number_format($metrics['pending'])" icon="clock" tone="pending" hint="{{ __('Proyek belum dimulai') }}" />
        <x-ui.metric :label="__('Sedang dikerjakan')" :value="number_format($metrics['active'])" icon="arrow-path" tone="info" hint="{{ __('Proyek dalam pelaksanaan') }}" />
        <x-ui.metric :label="__('Selesai')" :value="number_format($metrics['completed'])" icon="check-circle" tone="success" hint="{{ __('Proyek telah rampung') }}" />
        <x-ui.metric :label="__('Dibatalkan')" :value="number_format($metrics['cancelled'])" icon="x-circle" tone="danger" hint="{{ __('Proyek tidak diteruskan') }}" />
    </section>

    <div class="space-y-4" wire:key="project-filter-controls">
        {{-- Mobile: Pencarian cepat tanpa harus membuka modal filter --}}
        <div class="md:hidden">
            <x-ui.input
                id="project-quick-search"
                name="quick_q"
                type="search"
                wire:model.live.debounce.300ms="q"
                :value="$q"
                :aria-label="__('Cari kode atau nama proyek')"
                placeholder="{{ __('Cari kode atau nama proyek...') }}"
                icon="magnifying-glass"
                clearable
            />
        </div>

        <x-admin.filter-panel
            :collapsible="true"
            :summary="$activeFilterSummary"
            :hide-mobile-trigger="true"
            x-on:open-project-filter-modal.window="open = true"
        >
            <form
                method="GET"
                action="{{ route('admin.proyek.index') }}"
                wire:submit.prevent="applyFilters"
                class="grid min-w-0 grid-cols-1 items-end gap-4 md:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-5"
            >
                <x-ui.input
                    class="w-full min-w-0"
                    name="q"
                    wire:model.live.debounce.300ms="q"
                    :value="$q"
                    :label="__('Cari proyek')"
                    placeholder="Kode atau nama proyek"
                    icon="magnifying-glass"
                    clearable
                />
                <x-ui.select class="w-full min-w-0" name="client_id" wire:model.live="client_id" :label="__('Client')">
                    <flux:select.option value="" :selected="$client_id === null">{{ __('Semua Client') }}</flux:select.option>
                    @foreach ($this->clients as $client)
                        <flux:select.option value="{{ $client->id }}" :selected="$client_id === $client->id">{{ $client->name }}</flux:select.option>
                    @endforeach
                </x-ui.select>
                <x-ui.select class="w-full min-w-0" name="location_id" wire:model.live="location_id" :label="__('Site')">
                    <flux:select.option value="" :selected="$location_id === null">{{ __('Semua Site') }}</flux:select.option>
                    @foreach ($this->locations as $location)
                        <flux:select.option value="{{ $location->id }}" :selected="$location_id === $location->id">{{ $location->client->name }} — {{ $location->name }}</flux:select.option>
                    @endforeach
                </x-ui.select>
                <x-ui.select class="w-full min-w-0" name="project_type" wire:model.live="project_type" :label="__('Jenis layanan')">
                    <flux:select.option value="" :selected="$project_type === ''">{{ __('Semua jenis') }}</flux:select.option>
                    @foreach ($this->projectTypes() as $type)
                        <flux:select.option value="{{ $type->value }}" :selected="$project_type === $type->value">{{ $type->label() }}</flux:select.option>
                    @endforeach
                </x-ui.select>
                <x-ui.select class="w-full min-w-0" name="status" wire:model.live="status" :label="__('Status')">
                    <flux:select.option value="" :selected="$status === ''">{{ __('Semua status') }}</flux:select.option>
                    @foreach ($statuses as $statusOption)
                        <flux:select.option value="{{ $statusOption->value }}" :selected="$status === $statusOption->value">{{ $statusOption->label() }}</flux:select.option>
                    @endforeach
                </x-ui.select>
                <div class="col-span-full flex justify-end gap-2">
                    <x-ui.button href="{{ route('admin.proyek.index') }}" wire:click.prevent="resetFilters" variant="outline" size="sm">
                        {{ __('Reset') }}
                    </x-ui.button>
                    <x-ui.button type="submit" variant="primary" size="sm" x-on:click="if (!isDesktop) open = false">
                        {{ __('Filter') }}
                    </x-ui.button>
                </div>
            </form>
        </x-admin.filter-panel>

        {{-- Bar filter cepat status / terlambat & pengurutan mobile-tablet --}}
        <div class="flex flex-wrap items-center justify-between gap-3.5">
            <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="{{ __('Filter cepat proyek') }}">
                <button
                    type="button"
                    wire:click="setStatusFilter('')"
                    aria-pressed="{{ $status === '' && ! $overdue ? 'true' : 'false' }}"
                    class="{{ $status === '' && ! $overdue
                        ? 'border-sanmal-brand-blue bg-sanmal-brand-blue text-white font-semibold'
                        : 'border-sanmal-border bg-sanmal-surface-card text-sanmal-text-secondary hover:text-[var(--sanmal-text-primary)] dark:border-sanmal-border-dark dark:bg-sanmal-surface-card-dark' }}
                        min-h-8 rounded-md border px-2.5 text-xs transition-colors duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)]"
                >
                    {{ __('Semua') }}
                </button>
                @foreach ($statuses as $quickStatus)
                    @php $isQuickActive = $status === $quickStatus->value; @endphp
                    <button
                        type="button"
                        wire:click="setStatusFilter('{{ $quickStatus->value }}')"
                        aria-pressed="{{ $isQuickActive ? 'true' : 'false' }}"
                        class="{{ $isQuickActive
                            ? 'border-sanmal-brand-blue bg-sanmal-brand-blue text-white font-semibold'
                            : 'border-sanmal-border bg-sanmal-surface-card text-sanmal-text-secondary hover:text-[var(--sanmal-text-primary)] dark:border-sanmal-border-dark dark:bg-sanmal-surface-card-dark' }}
                            min-h-8 rounded-md border px-2.5 text-xs transition-colors duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)]"
                    >
                        {{ $quickStatus->label() }}
                    </button>
                @endforeach
                @if ($overdueCount > 0 || $overdue)
                    <button
                        type="button"
                        wire:click="toggleOverdue"
                        aria-pressed="{{ $overdue ? 'true' : 'false' }}"
                        class="{{ $overdue
                            ? 'border-sanmal-danger bg-sanmal-danger text-white font-semibold'
                            : 'border-sanmal-danger/40 bg-sanmal-danger-surface text-sanmal-danger-text hover:border-sanmal-danger' }}
                            inline-flex min-h-8 items-center gap-1.5 rounded-md border px-2.5 text-xs font-medium transition-colors duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)]"
                    >
                        <flux:icon.exclamation-triangle class="size-3.5 shrink-0" aria-hidden="true" />
                        <span>{{ __('Terlambat') }}</span>
                        <span class="sanmal-numeric">({{ number_format($overdueCount) }})</span>
                    </button>
                @endif
            </div>

            <div class="hidden shrink-0 lg:block">
                <x-ui.export-button
                    :href="$this->exportUrl"
                    :label="__('Ekspor Proyek')"
                    :confirm-title="__('Konfirmasi ekspor daftar proyek')"
                    :confirm-period="__('Daftar proyek terfilter')"
                    :confirm-description="__('Mengekspor seluruh daftar proyek beserta informasi client, site, periode, dan jumlah absensi sesuai filter aktif.')"
                    :summary="$this->exportFilterSummary()"
                    :sheets="['Proyek']"
                    :sheet-note="__('Setiap baris mewakili 1 proyek beserta metrik progres dan log absensi.')"
                    modal-id="admin-project-directory-export-desktop"
                    size="sm"
                />
            </div>

            <div class="flex w-full items-center justify-between gap-2 lg:hidden">
                <span class="text-xs font-medium sanmal-numeric text-sanmal-text-muted">
                    {{ number_format($projects->total()) }} {{ __('proyek') }}
                </span>

                <div class="ml-auto flex items-center gap-2">
                    <div class="w-[148px] sm:w-[180px]">
                        <x-ui.select
                            name="mobile_sort"
                            id="project-mobile-sort"
                            size="sm"
                            :aria-label="__('Urutkan daftar proyek')"
                            wire:change="setSortOption($event.target.value)"
                            class="w-full !ps-2.5 !pe-7 text-xs"
                        >
                            <flux:select.option value="created_at:desc" :selected="$currentSortOption === 'created_at:desc'">{{ __('Urut: Terbaru') }}</flux:select.option>
                            <flux:select.option value="name:asc" :selected="$currentSortOption === 'name:asc'">{{ __('Nama (A–Z)') }}</flux:select.option>
                            <flux:select.option value="name:desc" :selected="$currentSortOption === 'name:desc'">{{ __('Nama (Z–A)') }}</flux:select.option>
                            <flux:select.option value="client:asc" :selected="$currentSortOption === 'client:asc'">{{ __('Client (A–Z)') }}</flux:select.option>
                            <flux:select.option value="location:asc" :selected="$currentSortOption === 'location:asc'">{{ __('Site (A–Z)') }}</flux:select.option>
                            <flux:select.option value="start_date:asc" :selected="$currentSortOption === 'start_date:asc'">{{ __('Periode (Terlama)') }}</flux:select.option>
                            <flux:select.option value="start_date:desc" :selected="$currentSortOption === 'start_date:desc'">{{ __('Periode (Terbaru)') }}</flux:select.option>
                            <flux:select.option value="status:asc" :selected="$currentSortOption === 'status:asc'">{{ __('Status') }}</flux:select.option>
                        </x-ui.select>
                    </div>

                    <x-ui.button
                        type="button"
                        variant="outline"
                        size="sm"
                        data-test="project-mobile-filter-trigger"
                        class="md:hidden !h-8 !min-h-8 shrink-0 gap-1.5 !px-2.5 text-xs"
                        x-on:click="$dispatch('open-project-filter-modal')"
                        aria-label="{{ $activeFilterCount > 0 ? __('Filter (:count aktif)', ['count' => $activeFilterCount]) : __('Filter') }}"
                    >
                        @if ($activeFilterCount > 0)
                            <span class="inline-flex size-4 items-center justify-center rounded-full bg-sanmal-brand-blue text-[10px] font-semibold leading-none text-white sanmal-numeric dark:bg-[var(--color-sanmal-brand-blue-light)] dark:text-sanmal-brand-blue-deep">
                                {{ $activeFilterCount }}
                            </span>
                        @else
                            <flux:icon.funnel class="size-3.5 shrink-0" aria-hidden="true" />
                        @endif
                        <span>{{ __('Filter') }}</span>
                    </x-ui.button>

                    <x-ui.export-button
                        :href="$this->exportUrl"
                        :label="__('Ekspor')"
                        :confirm-title="__('Konfirmasi ekspor daftar proyek')"
                        :confirm-period="__('Daftar proyek terfilter')"
                        :confirm-description="__('Mengekspor seluruh daftar proyek beserta informasi client, site, periode, dan jumlah absensi sesuai filter aktif.')"
                        :summary="$this->exportFilterSummary()"
                        :sheets="['Proyek']"
                        :sheet-note="__('Setiap baris mewakili 1 proyek beserta metrik progres dan log absensi.')"
                        modal-id="admin-project-directory-export-mobile"
                        size="sm"
                        class="!h-8 !min-h-8 shrink-0 !px-2.5 text-xs"
                    />
                </div>
            </div>
        </div>
    </div>

    <div
        wire:loading.class="opacity-60 pointer-events-none"
        wire:target="q,client_id,location_id,project_type,status,overdue,applyFilters,resetFilters,toggleOverdue,setStatusFilter,sortBy,setSortOption,gotoPage,nextPage,previousPage"
        class="space-y-4 transition-opacity duration-150"
    >
        @if ($projects->isNotEmpty())
            {{-- Mobile & Tablet: Kartu Proyek --}}
            <div class="grid grid-cols-1 gap-3 md:grid-cols-2 lg:hidden">
                @foreach ($projects as $project)
                    <x-ui.card
                                            wire:key="project-card-{{ $project->id }}"
                                            as="article"
                                            padding="p-4"
                                            class="flex min-w-0 flex-col justify-between gap-3 border border-sanmal-border dark:border-sanmal-border-dark rounded-lg shadow-[var(--shadow-sanmal-card)] dark:shadow-none">
                    >
                        <div class="space-y-3">
                            <div class="space-y-1.5">
                                <div class="flex items-start justify-between gap-2.5">
                                    <h2 class="min-w-0 flex-1 break-words text-sm font-semibold leading-snug text-[var(--sanmal-text-primary)]">
                                        {{ $project->name }}
                                    </h2>
                                    <div class="shrink-0">
                                        <x-ui.status-badge size="sm" :status="$project->status" />
                                    </div>
                                </div>
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="sanmal-numeric text-xs text-[var(--sanmal-text-muted)]">{{ $project->code }}</span>
                                    <x-ui.badge size="sm" color="neutral" :icon="$project->project_type === \App\Enums\ProjectType::Service ? 'briefcase' : 'academic-cap'">{{ $project->project_type->label() }}</x-ui.badge>
                                    @if ($project->isOverdue())
                                        <x-ui.badge size="sm" color="danger" icon="exclamation-triangle">{{ __('Terlambat') }}</x-ui.badge>
                                    @endif
                                </div>
                            </div>

                            <dl class="space-y-2 rounded-lg bg-sanmal-surface-secondary/60 p-3 text-xs dark:bg-sanmal-surface-secondary-dark/45">
                                <div class="flex items-start gap-2">
                                    <flux:icon.building-office-2 class="mt-0.5 size-3.5 shrink-0 text-sanmal-brand-blue dark:text-[var(--color-sanmal-brand-blue-light)]" aria-hidden="true" />
                                    <div class="min-w-0 flex-1">
                                        <dt class="sr-only">{{ __('Client') }}</dt>
                                        <dd class="break-words font-medium text-[var(--sanmal-text-primary)] [overflow-wrap:anywhere]">{{ $project->client->name }}</dd>
                                    </div>
                                </div>

                                <div class="flex items-start gap-2">
                                    <flux:icon.map-pin class="mt-0.5 size-3.5 shrink-0 text-sanmal-brand-blue dark:text-[var(--color-sanmal-brand-blue-light)]" aria-hidden="true" />
                                    <div class="min-w-0 flex-1">
                                        <dt class="sr-only">{{ __('Lokasi Site') }}</dt>
                                        <dd class="break-words text-[var(--sanmal-text-secondary)] [overflow-wrap:anywhere]">
                                            {{ $project->location->name }}
                                            @if (! $project->location->is_active)
                                                <span class="mt-1 inline-block">
                                                    <x-ui.badge size="sm" color="warning" icon="exclamation-triangle">{{ __('Lokasi nonaktif') }}</x-ui.badge>
                                                </span>
                                            @endif
                                        </dd>
                                    </div>
                                </div>

                                <div class="flex items-start gap-2">
                                    <flux:icon.calendar class="mt-0.5 size-3.5 shrink-0 text-sanmal-brand-blue dark:text-[var(--color-sanmal-brand-blue-light)]" aria-hidden="true" />
                                    <div class="min-w-0 flex-1">
                                        <dt class="sr-only">{{ __('Periode') }}</dt>
                                        <dd class="flex flex-wrap items-center gap-x-1 gap-y-0.5 font-medium sanmal-numeric text-[var(--sanmal-text-primary)]">
                                            <span class="whitespace-nowrap">{{ $project->start_date?->format('d M Y') ?: __('—') }} -</span>
                                            <span class="whitespace-nowrap">{{ $project->end_date?->format('d M Y') ?: __('—') }}</span>
                                        </dd>
                                    </div>
                                </div>
                            </dl>
                        </div>

                        <div class="flex items-center justify-between gap-2 pt-0.5">
                            <div class="min-w-0 flex-1">
                                <x-ui.select
                                    name="projectStatuses.{{ $project->id }}"
                                    id="project-status-card-{{ $project->id }}"
                                    size="sm"
                                    wire:model.live="projectStatuses.{{ $project->id }}"
                                    wire:loading.attr="disabled"
                                    wire:target="projectStatuses.{{ $project->id }}"
                                    aria-label="{{ __('Status proyek :name', ['name' => $project->name]) }}"
                                    class="w-full max-w-[170px] !ps-2.5 !pe-7 text-xs sm:text-sm"
                                >
                                    @foreach ($statuses as $statusOption)
                                        <flux:select.option value="{{ $statusOption->value }}" :selected="$project->status->value === $statusOption->value">{{ $statusOption->label() }}</flux:select.option>
                                    @endforeach
                                </x-ui.select>
                            </div>

                            <flux:modal.trigger name="project-detail-{{ $project->id }}">
                                <x-ui.button size="sm" variant="ghost" icon-trailing="chevron-right" class="!min-h-8 shrink-0 px-2.5 text-xs font-medium">
                                    {{ __('Detail') }}
                                </x-ui.button>
                            </flux:modal.trigger>
                        </div>
                    </x-ui.card>
                @endforeach
            </div>

            {{-- Desktop: Tabel Proyek --}}
            <x-ui.card padding="p-0" class="hidden overflow-hidden lg:block border border-sanmal-border dark:border-sanmal-border-dark rounded-lg shadow-[var(--shadow-sanmal-card)] dark:shadow-none">
                <div
                    class="overflow-x-auto overscroll-x-contain p-4 sm:p-6"
                    role="region"
                    aria-label="{{ __('Tabel proyek; geser horizontal untuk melihat seluruh kolom') }}"
                    tabindex="0"
                >
                    <flux:table class="w-full table-fixed text-sm">
                        <flux:table.columns>
                            <flux:table.column
                                sortable
                                :sorted="$sortBy === 'name'"
                                :direction="$sortDirection"
                                wire:click="sortBy('name')"
                                class="w-[22%] px-3 py-3.5 first:!ps-4 text-xs font-semibold text-[var(--sanmal-text-muted)]"
                            >
                                {{ __('Nama Proyek') }}
                            </flux:table.column>
                            <flux:table.column
                                sortable
                                :sorted="$sortBy === 'client'"
                                :direction="$sortDirection"
                                wire:click="sortBy('client')"
                                class="w-[20%] px-3 py-3.5 text-xs font-semibold text-[var(--sanmal-text-muted)]"
                            >
                                {{ __('Client') }}
                            </flux:table.column>
                            <flux:table.column
                                sortable
                                :sorted="$sortBy === 'location'"
                                :direction="$sortDirection"
                                wire:click="sortBy('location')"
                                class="w-[20%] px-3 py-3.5 text-xs font-semibold text-[var(--sanmal-text-muted)]"
                            >
                                {{ __('Lokasi Site') }}
                            </flux:table.column>
                            <flux:table.column
                                sortable
                                :sorted="$sortBy === 'start_date'"
                                :direction="$sortDirection"
                                wire:click="sortBy('start_date')"
                                class="w-[16%] px-3 py-3.5 text-xs font-semibold text-[var(--sanmal-text-muted)] sanmal-numeric"
                            >
                                {{ __('Periode') }}
                            </flux:table.column>
                            <flux:table.column
                                sortable
                                :sorted="$sortBy === 'status'"
                                :direction="$sortDirection"
                                wire:click="sortBy('status')"
                                class="w-[176px] px-3 py-3.5 text-xs font-semibold text-[var(--sanmal-text-muted)]"
                            >
                                {{ __('Status') }}
                            </flux:table.column>
                            <flux:table.column align="end" class="w-[116px] px-3 py-3.5 last:!pe-6 text-xs font-semibold text-[var(--sanmal-text-muted)]">
                                {{ __('Aksi') }}
                            </flux:table.column>
                        </flux:table.columns>

                        <flux:table.rows>
                            @foreach ($projects as $project)
                                <flux:table.row
                                    wire:key="project-row-{{ $project->id }}"
                                    class="group/row hover:bg-sanmal-surface-secondary/50 dark:hover:bg-sanmal-surface-secondary-dark/50"
                                >
                                    <flux:table.cell class="px-3 py-4 first:!ps-4 min-w-0 align-top whitespace-normal">
                                        <p class="break-words font-semibold leading-snug text-[var(--sanmal-text-primary)]">{{ $project->name }}</p>
                                        <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                            <span class="sanmal-numeric text-xs text-[var(--sanmal-text-muted)]">{{ $project->code }}</span>
                                            <x-ui.badge size="sm" color="neutral" :icon="$project->project_type === \App\Enums\ProjectType::Service ? 'briefcase' : 'academic-cap'">{{ $project->project_type->label() }}</x-ui.badge>
                                            @if ($project->isOverdue())
                                                <x-ui.badge size="sm" color="danger" icon="exclamation-triangle">{{ __('Terlambat') }}</x-ui.badge>
                                            @endif
                                        </div>
                                    </flux:table.cell>

                                    <flux:table.cell class="px-3 py-4 min-w-0 align-top whitespace-normal break-words [overflow-wrap:anywhere]">
                                        {{ $project->client->name }}
                                    </flux:table.cell>

                                    <flux:table.cell class="px-3 py-4 min-w-0 align-top whitespace-normal break-words [overflow-wrap:anywhere]">
                                        {{ $project->location->name }}
                                        @if (! $project->location->is_active)
                                            <div class="mt-1">
                                                <x-ui.badge size="sm" color="warning" icon="exclamation-triangle">{{ __('Lokasi nonaktif') }}</x-ui.badge>
                                            </div>
                                        @endif
                                    </flux:table.cell>

                                    <flux:table.cell class="px-3 py-4 align-top whitespace-normal sanmal-numeric text-[var(--sanmal-text-primary)]">
                                        <div class="flex flex-wrap items-center gap-x-1 gap-y-0.5 leading-snug">
                                            <span class="whitespace-nowrap">{{ $project->start_date?->format('d M Y') ?: __('—') }} -</span>
                                            <span class="whitespace-nowrap">{{ $project->end_date?->format('d M Y') ?: __('—') }}</span>
                                        </div>
                                    </flux:table.cell>

                                    <flux:table.cell class="px-3 py-4 align-top">
                                        <x-ui.select
                                            name="projectStatuses.{{ $project->id }}"
                                            id="project-status-{{ $project->id }}"
                                            size="sm"
                                            wire:model.live="projectStatuses.{{ $project->id }}"
                                            wire:loading.attr="disabled"
                                            wire:target="projectStatuses.{{ $project->id }}"
                                            aria-label="{{ __('Status proyek :name', ['name' => $project->name]) }}"
                                            class="w-full max-w-[162px] !ps-2.5 !pe-7 text-xs sm:text-sm"
                                        >
                                            @foreach ($statuses as $statusOption)
                                                <flux:select.option value="{{ $statusOption->value }}" :selected="$project->status->value === $statusOption->value">{{ $statusOption->label() }}</flux:select.option>
                                            @endforeach
                                        </x-ui.select>
                                    </flux:table.cell>

                                    <flux:table.cell align="end" class="px-3 py-4 last:!pe-6 align-top">
                                        <flux:modal.trigger name="project-detail-{{ $project->id }}">
                                            <x-ui.button size="sm" variant="ghost" icon-trailing="chevron-right" class="min-h-8 px-2.5">
                                                {{ __('Detail') }}
                                            </x-ui.button>
                                        </flux:modal.trigger>
                                    </flux:table.cell>
                                </flux:table.row>
                            @endforeach
                        </flux:table.rows>
                    </flux:table>
                </div>
            </x-ui.card>

            {{-- Modals detail proyek --}}
            @foreach ($projects as $project)
                <flux:modal
                    wire:key="project-detail-modal-{{ $project->id }}"
                    name="project-detail-{{ $project->id }}"
                    class="w-[calc(100%-2rem)] max-w-md sm:w-full sm:max-w-lg"
                >
                    <div class="space-y-6">
                        <div class="flex flex-wrap items-start justify-between gap-2 pr-8">
                            <div class="min-w-0">
                                <flux:heading size="lg">{{ $project->name }}</flux:heading>
                                <p class="mt-0.5 text-xs font-medium tracking-wide sanmal-numeric text-sanmal-text-muted">{{ $project->code }}</p>
                            </div>
                            <x-ui.status-badge size="sm" :status="$project->status" class="shrink-0" />
                        </div>

                        <dl class="grid grid-cols-1 gap-x-4 gap-y-3 text-sm sm:grid-cols-2">
                            <x-ui.metadata-item
                                :label="__('Client')"
                                label-class="text-xs text-[var(--sanmal-text-muted)]"
                                value-class="mt-0.5 font-medium text-[var(--sanmal-text-primary)]"
                            >{{ $project->client->name }}</x-ui.metadata-item>

                            <x-ui.metadata-item
                                :label="__('Lokasi Site')"
                                label-class="text-xs text-[var(--sanmal-text-muted)]"
                                value-class="mt-0.5 font-medium text-[var(--sanmal-text-primary)]"
                            >{{ $project->location->name }}</x-ui.metadata-item>

                            <x-ui.metadata-item
                                :label="__('Periode Mulai')"
                                label-class="text-xs text-[var(--sanmal-text-muted)]"
                                value-class="mt-0.5 font-medium sanmal-numeric text-[var(--sanmal-text-primary)]"
                            >{{ $project->start_date?->format('d M Y') ?: __('—') }}</x-ui.metadata-item>

                            <x-ui.metadata-item
                                :label="__('Periode Selesai')"
                                label-class="text-xs text-[var(--sanmal-text-muted)]"
                                value-class="mt-0.5 font-medium sanmal-numeric text-[var(--sanmal-text-primary)]"
                            >{{ $project->end_date?->format('d M Y') ?: __('—') }}</x-ui.metadata-item>

                            @if ($project->isOverdue())
                                <x-ui.metadata-item
                                    :label="__('Status Tanggal')"
                                    label-class="text-xs text-[var(--sanmal-text-muted)]"
                                    value-class="mt-0.5 font-medium text-sanmal-danger-text"
                                >{{ __('Terlambat') }}</x-ui.metadata-item>
                            @endif
                        </dl>

                        <div class="space-y-3">
                            <flux:text class="text-sm font-medium text-sanmal-text-primary">{{ __('Alamat & Navigasi') }}</flux:text>
                            @php
                                $resolvedLocation = $project->resolvedLocationData();
                            @endphp
                            <x-admin.location-map-link
                                :address="$resolvedLocation['address']"
                                :google-maps-url="$resolvedLocation['google_maps_url']"
                                :latitude="$resolvedLocation['latitude']"
                                :longitude="$resolvedLocation['longitude']"
                                shareable
                            />
                        </div>

                        <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2 pt-3 border-t border-sanmal-border dark:border-sanmal-border-dark/40">
                            <x-ui.button
                                size="sm"
                                variant="outline"
                                icon="pencil"
                                class="min-h-8 px-3"
                                href="{{ route('admin.proyek.edit', $project) }}"
                            >{{ __('Edit proyek') }}</x-ui.button>
                            <x-ui.button
                                size="sm"
                                variant="primary"
                                class="min-h-8 px-3"
                                href="{{ route('admin.proyek.show', $project) }}"
                            >{{ __('Lihat Detail Penuh') }}</x-ui.button>
                        </div>
                    </div>
                </flux:modal>
            @endforeach
        @elseif ($this->hasActiveFilters())
            <x-ui.empty-state class="col-span-full" icon="funnel" :message="__('Tidak ada proyek yang sesuai filter.')">
                <x-slot:action>
                    <x-ui.button type="button" wire:click="resetFilters" size="sm" variant="outline">
                        {{ __('Reset filter') }}
                    </x-ui.button>
                </x-slot:action>
            </x-ui.empty-state>
        @else
            <x-ui.empty-state class="col-span-full" :message="__('Belum ada data proyek.')" />
        @endif

        @if ($projects->isNotEmpty())
            {{ $projects->links('livewire::tailwind', ['scrollTo' => false, 'variant' => 'minimal']) }}
        @endif
    </div>
</div>
