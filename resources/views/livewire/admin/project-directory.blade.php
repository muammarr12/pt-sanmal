<div class="space-y-5">
    @php
        $metrics = $this->metrics;
        $projects = $this->projects;
        $statuses = $this->statuses();
        $overdueCount = $this->overdueCount;
        $activeFilterCount = $this->activeFilterCount();
        $activeFilterSummary = $activeFilterCount > 0 ? $activeFilterCount.' aktif' : null;
        $currentSortOption = $sort_by.':'.$sortDirection;
    @endphp

    <section aria-label="{{ __('Ringkasan proyek') }}" class="grid grid-cols-2 gap-2 sm:grid-cols-5 sm:gap-3">
        <div class="col-span-2 sm:col-span-1">
            <x-ui.metric
                class="h-full"
                :label="__('Total proyek')"
                :value="number_format($metrics['total'])"
                icon="briefcase"
                tone="brand"
            />
        </div>
        <x-ui.metric :label="\App\Enums\ProjectStatus::Pending->label()" :value="number_format($metrics['pending'])" icon="clock" tone="pending" />
        <x-ui.metric :label="__('Sedang dikerjakan')" :value="number_format($metrics['active'])" icon="arrow-path" tone="info" />
        <x-ui.metric :label="__('Selesai')" :value="number_format($metrics['completed'])" icon="check-circle" tone="success" />
        <x-ui.metric :label="__('Dibatalkan')" :value="number_format($metrics['cancelled'])" icon="x-circle" tone="danger" />
    </section>

    {{-- Mobile: Pencarian cepat, toolbar kontrol, pill status & drawer filter --}}
    <div class="space-y-3 md:hidden" wire:key="project-mobile-controls">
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

        {{-- Baris pill status horizontal (scrollable di layar sempit) --}}
        <div
            class="flex flex-nowrap items-center gap-1.5 overflow-x-auto overscroll-x-contain pb-0.5 no-scrollbar [scrollbar-width:none] [-ms-overflow-style:none] [&::-webkit-scrollbar]:hidden"
            role="group"
            aria-label="{{ __('Filter cepat proyek') }}"
        >
            <button
                type="button"
                wire:click="setStatusFilter('')"
                aria-pressed="{{ $status === '' && ! $overdue ? 'true' : 'false' }}"
                class="{{ $status === '' && ! $overdue
                    ? 'border-sanmal-brand-blue bg-sanmal-brand-blue text-white font-semibold shadow-xs'
                    : 'border-sanmal-control-border bg-sanmal-surface-card text-sanmal-text-secondary hover:border-sanmal-brand-blue hover:text-[var(--sanmal-text-primary)] dark:border-sanmal-control-border dark:bg-sanmal-surface-card-dark' }}
                    min-h-10 shrink-0 cursor-pointer whitespace-nowrap rounded-lg border px-3 text-xs font-medium transition-colors duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)]"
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
                        ? 'border-sanmal-brand-blue bg-sanmal-brand-blue text-white font-semibold shadow-xs'
                        : 'border-sanmal-control-border bg-sanmal-surface-card text-sanmal-text-secondary hover:border-sanmal-brand-blue hover:text-[var(--sanmal-text-primary)] dark:border-sanmal-control-border dark:bg-sanmal-surface-card-dark' }}
                        min-h-10 shrink-0 cursor-pointer whitespace-nowrap rounded-lg border px-3 text-xs font-medium transition-colors duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)]"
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
                        ? 'border-sanmal-danger bg-sanmal-danger text-white font-semibold shadow-xs'
                        : 'border-sanmal-control-border bg-sanmal-surface-card text-sanmal-danger-text hover:border-sanmal-danger hover:bg-sanmal-danger-surface/60 dark:bg-sanmal-surface-card-dark' }}
                        inline-flex min-h-10 shrink-0 cursor-pointer items-center gap-1.5 whitespace-nowrap rounded-lg border px-3 text-xs font-medium transition-colors duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)]"
                >
                    <flux:icon.exclamation-triangle class="size-3.5 shrink-0" aria-hidden="true" />
                    <span>{{ __('Terlambat') }}</span>
                    <span class="sanmal-numeric">({{ number_format($overdueCount) }})</span>
                </button>
            @endif
        </div>

        {{-- Baris kontrol: jumlah, urutkan, filter drawer, dan ekspor --}}
        <div class="flex w-full flex-wrap items-start justify-between gap-2 sm:items-center">
            <span class="shrink-0 pt-2 text-xs font-medium sanmal-numeric text-sanmal-text-muted sm:pt-0">
                {{ number_format($projects->total()) }} {{ __('proyek') }}
            </span>

            <div class="flex min-w-0 flex-1 flex-wrap items-center justify-end gap-2">
                <div class="min-w-[152px] flex-1 sm:w-[184px] sm:flex-initial">
                    <x-ui.select
                        name="mobile_sort"
                        id="project-mobile-sort"
                        size="sm"
                        :aria-label="__('Urutkan daftar proyek')"
                        wire:change="setSortOption($event.target.value)"
                        class="w-full !ps-2.5 !pe-8 text-xs"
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

                <div class="flex shrink-0 items-center gap-2">
                    <x-ui.button
                        type="button"
                        variant="outline"
                        size="sm"
                        data-test="project-mobile-filter-trigger"
                        class="shrink-0 gap-1.5"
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
                        class="shrink-0"
                    />
                </div>
            </div>
        </div>

        {{-- Drawer Filter Mobile --}}
        <x-admin.filter-panel
            :collapsible="true"
            :bordered="false"
            :hide-mobile-trigger="true"
            x-on:open-project-filter-modal.window="open = true"
        >
            <form wire:submit.prevent="applyFilters" class="space-y-3 border-t border-sanmal-border pt-3 dark:border-sanmal-border-dark">
                <x-ui.input
                    name="q_mobile"
                    wire:model.live.debounce.300ms="q"
                    :label="__('Cari proyek')"
                    placeholder="Kode atau nama proyek"
                    icon="magnifying-glass"
                    clearable
                />
                <x-ui.select name="client_id_mobile" wire:model.live="client_id" :label="__('Client')">
                    <flux:select.option value="">{{ __('Semua Client') }}</flux:select.option>
                    @foreach ($this->clients as $client)
                        <flux:select.option value="{{ $client->id }}">{{ $client->name }}</flux:select.option>
                    @endforeach
                </x-ui.select>
                <x-ui.select name="location_id_mobile" wire:model.live="location_id" :label="__('Site')">
                    <flux:select.option value="">{{ __('Semua Site') }}</flux:select.option>
                    @foreach ($this->locations as $location)
                        <flux:select.option value="{{ $location->id }}">{{ $location->client->name }} — {{ $location->name }}</flux:select.option>
                    @endforeach
                </x-ui.select>
                <x-ui.select name="project_type_mobile" wire:model.live="project_type" :label="__('Jenis layanan')">
                    <flux:select.option value="">{{ __('Semua jenis') }}</flux:select.option>
                    @foreach ($this->projectTypes() as $type)
                        <flux:select.option value="{{ $type->value }}">{{ $type->label() }}</flux:select.option>
                    @endforeach
                </x-ui.select>
                <x-ui.select name="status_mobile" wire:model.live="status" :label="__('Status')">
                    <flux:select.option value="">{{ __('Semua status') }}</flux:select.option>
                    @foreach ($statuses as $statusOption)
                        <flux:select.option value="{{ $statusOption->value }}">{{ $statusOption->label() }}</flux:select.option>
                    @endforeach
                </x-ui.select>

                <div class="flex flex-wrap justify-end gap-2 pt-2">
                    <x-ui.button type="button" wire:click="resetFilters" variant="ghost" size="sm" x-on:click="open = false">
                        {{ __('Reset') }}
                    </x-ui.button>
                    <x-ui.button type="submit" variant="primary" size="sm" x-on:click="open = false">
                        {{ __('Terapkan') }}
                    </x-ui.button>
                </div>
            </form>
        </x-admin.filter-panel>
    </div>

    <div
        wire:loading.class="opacity-60 pointer-events-none"
        wire:target="q,client_id,location_id,project_type,status,overdue,applyFilters,resetFilters,toggleOverdue,setStatusFilter,sortBy,setSortOption,gotoPage,nextPage,previousPage"
        class="space-y-4 transition-opacity duration-150"
    >
        {{-- Mobile: Kartu Proyek --}}
        <div class="space-y-3 md:hidden">
            @forelse ($projects as $project)
                <x-ui.card
                    wire:key="project-card-{{ $project->id }}"
                    as="article"
                    padding="p-4"
                    class="min-w-0 space-y-3"
                >
                    <div class="space-y-1.5">
                        <div class="flex items-start justify-between gap-2.5">
                            <h2 class="min-w-0 flex-1 break-words text-sm font-semibold leading-snug text-sanmal-text-primary">
                                <a
                                    href="{{ route('admin.proyek.show', $project) }}"
                                    class="transition-colors hover:text-sanmal-brand-blue focus-visible:rounded-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)] dark:hover:text-[var(--color-sanmal-brand-blue-light)]"
                                >
                                    {{ $project->name }}
                                </a>
                            </h2>
                            <div class="shrink-0">
                                <x-ui.status-badge size="sm" :status="$project->status" />
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="sanmal-numeric text-xs text-sanmal-text-muted">{{ $project->code }}</span>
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
                                <dd class="break-words font-medium text-sanmal-text-primary [overflow-wrap:anywhere]">{{ $project->client->name }}</dd>
                            </div>
                        </div>

                        <div class="flex items-start gap-2">
                            <flux:icon.map-pin class="mt-0.5 size-3.5 shrink-0 text-sanmal-brand-blue dark:text-[var(--color-sanmal-brand-blue-light)]" aria-hidden="true" />
                            <div class="min-w-0 flex-1">
                                <dt class="sr-only">{{ __('Lokasi Site') }}</dt>
                                <dd class="break-words text-sanmal-text-secondary [overflow-wrap:anywhere]">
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
                                <dd class="flex flex-wrap items-center gap-x-1 gap-y-0.5 font-medium sanmal-numeric text-sanmal-text-primary">
                                    <span class="whitespace-nowrap">{{ $project->start_date?->format('d M Y') ?: __('—') }} -</span>
                                    <span class="whitespace-nowrap">{{ $project->end_date?->format('d M Y') ?: __('—') }}</span>
                                </dd>
                            </div>
                        </div>
                    </dl>

                    <div class="flex items-center justify-between gap-3 pt-0.5">
                        <span class="inline-flex items-center gap-1.5 text-xs sanmal-numeric text-sanmal-text-muted">
                            <flux:icon.clock class="size-3.5 shrink-0" aria-hidden="true" />
                            <span>{{ number_format($project->attendance_records_count) }} {{ __('rekaman absensi') }}</span>
                        </span>
                        <x-ui.button
                            size="sm"
                            variant="ghost"
                            icon-trailing="chevron-right"
                            href="{{ route('admin.proyek.show', $project) }}"
                            class="shrink-0"
                        >
                            {{ __('Detail') }}
                        </x-ui.button>
                    </div>
                </x-ui.card>
            @empty
                @if ($this->hasActiveFilters())
                    <x-ui.empty-state icon="funnel" :message="__('Tidak ada proyek yang sesuai filter.')">
                        <x-slot:action>
                            <x-ui.button type="button" wire:click="resetFilters" size="sm" variant="outline">
                                {{ __('Reset filter') }}
                            </x-ui.button>
                        </x-slot:action>
                    </x-ui.empty-state>
                @else
                    <x-ui.empty-state :message="__('Belum ada data proyek.')" />
                @endif
            @endforelse

            @if ($projects->isNotEmpty() && $projects->hasPages())
                <div class="pt-1">
                    {{ $projects->links('livewire::tailwind', ['scrollTo' => false, 'variant' => 'minimal']) }}
                </div>
            @endif
        </div>

        {{-- Desktop & Tablet: Unified Filter Toolbar + Table Card (selaras dengan admin/pengajuan) --}}
        <x-ui.card padding="p-0" class="hidden overflow-hidden md:block">
            {{-- Filter Toolbar --}}
            <div class="space-y-3.5 border-b border-sanmal-border bg-sanmal-surface-card px-5 py-4 dark:border-sanmal-border-dark dark:bg-sanmal-surface-card-dark">
                <form
                    method="GET"
                    action="{{ route('admin.proyek.index') }}"
                    wire:submit.prevent="applyFilters"
                    class="grid min-w-0 grid-cols-1 items-end gap-3 md:grid-cols-2 lg:grid-cols-4 xl:flex xl:flex-wrap xl:items-end"
                >
                    <input type="hidden" name="status" value="{{ $status }}" />

                    <div class="min-w-0 xl:min-w-[200px] xl:flex-1">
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
                    </div>

                    <div class="min-w-0 xl:w-44 xl:shrink-0">
                        <x-ui.select class="w-full min-w-0" name="client_id" wire:model.live="client_id" :label="__('Client')">
                            <flux:select.option value="" :selected="$client_id === null">{{ __('Semua Client') }}</flux:select.option>
                            @foreach ($this->clients as $client)
                                <flux:select.option value="{{ $client->id }}" :selected="$client_id === $client->id">{{ $client->name }}</flux:select.option>
                            @endforeach
                        </x-ui.select>
                    </div>

                    <div class="min-w-0 xl:w-48 xl:shrink-0">
                        <x-ui.select class="w-full min-w-0" name="location_id" wire:model.live="location_id" :label="__('Site')">
                            <flux:select.option value="" :selected="$location_id === null">{{ __('Semua Site') }}</flux:select.option>
                            @foreach ($this->locations as $location)
                                <flux:select.option value="{{ $location->id }}" :selected="$location_id === $location->id">{{ $location->client->name }} — {{ $location->name }}</flux:select.option>
                            @endforeach
                        </x-ui.select>
                    </div>

                    <div class="min-w-0 xl:w-36 xl:shrink-0">
                        <x-ui.select class="w-full min-w-0" name="project_type" wire:model.live="project_type" :label="__('Jenis layanan')">
                            <flux:select.option value="" :selected="$project_type === ''">{{ __('Semua jenis') }}</flux:select.option>
                            @foreach ($this->projectTypes() as $type)
                                <flux:select.option value="{{ $type->value }}" :selected="$project_type === $type->value">{{ $type->label() }}</flux:select.option>
                            @endforeach
                        </x-ui.select>
                    </div>

                    <div class="col-span-full flex shrink-0 items-center justify-end gap-2 xl:col-span-1 xl:w-auto">
                        <x-ui.button href="{{ route('admin.proyek.index') }}" wire:click.prevent="resetFilters" variant="ghost" size="sm">
                            {{ __('Reset') }}
                        </x-ui.button>
                        <x-ui.button type="submit" variant="outline" size="sm">
                            {{ __('Filter') }}
                        </x-ui.button>
                    </div>
                </form>

                {{-- Baris Pill Status + Ringkasan + Ekspor --}}
                <div class="flex flex-wrap items-center justify-between gap-2.5 pt-0.5">
                    <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="{{ __('Filter cepat proyek') }}">
                        <button
                            type="button"
                            wire:click="setStatusFilter('')"
                            aria-pressed="{{ $status === '' && ! $overdue ? 'true' : 'false' }}"
                            class="{{ $status === '' && ! $overdue
                                ? 'bg-sanmal-brand-blue text-white border-sanmal-brand-blue font-semibold shadow-xs'
                                : 'border-sanmal-control-border bg-sanmal-surface-primary text-sanmal-text-secondary hover:border-sanmal-brand-blue hover:text-[var(--sanmal-text-primary)] dark:border-sanmal-control-border dark:bg-transparent' }}
                                min-h-9 cursor-pointer rounded-lg border px-3 text-xs sm:text-sm font-medium inline-flex items-center whitespace-nowrap transition-colors duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)]"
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
                                    ? 'bg-sanmal-brand-blue text-white border-sanmal-brand-blue font-semibold shadow-xs'
                                    : 'border-sanmal-control-border bg-sanmal-surface-primary text-sanmal-text-secondary hover:border-sanmal-brand-blue hover:text-[var(--sanmal-text-primary)] dark:border-sanmal-control-border dark:bg-transparent' }}
                                    min-h-9 cursor-pointer rounded-lg border px-3 text-xs sm:text-sm font-medium inline-flex items-center whitespace-nowrap transition-colors duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)]"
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
                                    ? 'border-sanmal-danger bg-sanmal-danger text-white font-semibold shadow-xs'
                                    : 'border-sanmal-control-border bg-sanmal-surface-primary text-sanmal-danger-text hover:border-sanmal-danger hover:bg-sanmal-danger-surface/60 dark:border-sanmal-control-border dark:bg-transparent' }}
                                    inline-flex min-h-9 cursor-pointer items-center gap-1.5 whitespace-nowrap rounded-lg border px-3 text-xs sm:text-sm font-medium transition-colors duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)]"
                            >
                                <flux:icon.exclamation-triangle class="size-4 shrink-0" aria-hidden="true" />
                                <span>{{ __('Terlambat') }}</span>
                                <span class="sanmal-numeric">({{ number_format($overdueCount) }})</span>
                            </button>
                        @endif
                    </div>

                    <div class="flex shrink-0 items-center gap-3">
                        <span class="text-xs font-medium sanmal-numeric text-sanmal-text-muted">
                            {{ number_format($projects->total()) }} {{ __('proyek') }}
                        </span>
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
                </div>
            </div>

            {{-- Tabel Data --}}
            <div
                class="overflow-x-auto overscroll-x-contain"
                role="region"
                aria-label="{{ __('Tabel proyek; geser horizontal untuk melihat seluruh kolom') }}"
                tabindex="0"
            >
                <flux:table class="w-full min-w-[56rem]">
                    <caption class="sr-only">{{ __('Daftar proyek terdaftar') }}</caption>
                    @php
                        $colHeaderClass = 'bg-sanmal-surface-secondary/40 dark:bg-sanmal-surface-secondary-dark/40 px-3 first:!ps-5 last:!pe-5 py-3 text-xs font-semibold text-sanmal-text-muted border-b border-sanmal-border dark:border-sanmal-border-dark/60';
                    @endphp
                    <flux:table.columns>
                        <flux:table.column
                            sortable
                            :sorted="$sort_by === 'name'"
                            :direction="$sortDirection"
                            wire:click="sortBy('name')"
                            class="w-[25%] {{ $colHeaderClass }}"
                        >
                            {{ __('Nama Proyek') }}
                        </flux:table.column>
                        <flux:table.column
                            sortable
                            :sorted="$sort_by === 'client'"
                            :direction="$sortDirection"
                            wire:click="sortBy('client')"
                            class="w-[16%] {{ $colHeaderClass }}"
                        >
                            {{ __('Client') }}
                        </flux:table.column>
                        <flux:table.column
                            sortable
                            :sorted="$sort_by === 'location'"
                            :direction="$sortDirection"
                            wire:click="sortBy('location')"
                            class="w-[18%] {{ $colHeaderClass }}"
                        >
                            {{ __('Lokasi Site') }}
                        </flux:table.column>
                        <flux:table.column
                            sortable
                            :sorted="$sort_by === 'start_date'"
                            :direction="$sortDirection"
                            wire:click="sortBy('start_date')"
                            class="w-[13%] {{ $colHeaderClass }} sanmal-numeric"
                        >
                            {{ __('Periode') }}
                        </flux:table.column>
                        <flux:table.column
                            sortable
                            :sorted="$sort_by === 'status'"
                            :direction="$sortDirection"
                            wire:click="sortBy('status')"
                            class="w-[18%] {{ $colHeaderClass }}"
                        >
                            {{ __('Status') }}
                        </flux:table.column>
                        <flux:table.column align="end" class="w-[10%] {{ $colHeaderClass }}">
                            {{ __('Aksi') }}
                        </flux:table.column>
                    </flux:table.columns>

                    <flux:table.rows>
                        @forelse ($projects as $project)
                            <flux:table.row
                                wire:key="project-row-{{ $project->id }}"
                                class="group/row border-b border-sanmal-border/60 transition-colors duration-150 hover:bg-sanmal-surface-secondary/60 dark:border-sanmal-border-dark/40 dark:hover:bg-sanmal-surface-elevated-dark/60 last:border-b-0"
                            >
                                <flux:table.cell class="whitespace-normal px-3 py-3.5 first:!ps-5 align-middle">
                                    <a
                                        href="{{ route('admin.proyek.show', $project) }}"
                                        class="block break-words font-semibold leading-snug text-sanmal-text-primary transition-colors hover:text-sanmal-brand-blue focus-visible:rounded-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)] dark:hover:text-[var(--color-sanmal-brand-blue-light)]"
                                    >
                                        {{ $project->name }}
                                    </a>
                                    <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                                        <span class="sanmal-numeric text-xs text-sanmal-text-muted">{{ $project->code }}</span>
                                        <x-ui.badge size="sm" color="neutral" :icon="$project->project_type === \App\Enums\ProjectType::Service ? 'briefcase' : 'academic-cap'">{{ $project->project_type->label() }}</x-ui.badge>
                                        @if ($project->isOverdue())
                                            <x-ui.badge size="sm" color="danger" icon="exclamation-triangle">{{ __('Terlambat') }}</x-ui.badge>
                                        @endif
                                    </div>
                                </flux:table.cell>

                                <flux:table.cell class="whitespace-normal px-3 py-3.5 align-middle break-words text-sanmal-text-primary [overflow-wrap:anywhere]">
                                    {{ $project->client->name }}
                                </flux:table.cell>

                                <flux:table.cell class="whitespace-normal px-3 py-3.5 align-middle break-words text-sanmal-text-secondary [overflow-wrap:anywhere]">
                                    {{ $project->location->name }}
                                    @if (! $project->location->is_active)
                                        <div class="mt-1">
                                            <x-ui.badge size="sm" color="warning" icon="exclamation-triangle">{{ __('Lokasi nonaktif') }}</x-ui.badge>
                                        </div>
                                    @endif
                                </flux:table.cell>

                                <flux:table.cell class="whitespace-normal px-3 py-3.5 align-middle text-xs sm:text-sm sanmal-numeric text-sanmal-text-primary">
                                    <div class="flex flex-col gap-0.5 leading-snug">
                                        <span class="whitespace-nowrap">{{ $project->start_date?->format('d M Y') ?: __('—') }} -</span>
                                        <span class="whitespace-nowrap">{{ $project->end_date?->format('d M Y') ?: __('—') }}</span>
                                    </div>
                                </flux:table.cell>

                                <flux:table.cell class="whitespace-nowrap px-3 py-3.5 align-middle">
                                    <x-ui.status-badge :status="$project->status" />
                                </flux:table.cell>

                                <flux:table.cell align="end" class="whitespace-nowrap px-3 py-3.5 last:!pe-5 align-middle">
                                    <x-ui.button
                                        size="sm"
                                        variant="ghost"
                                        icon-trailing="chevron-right"
                                        href="{{ route('admin.proyek.show', $project) }}"
                                    >
                                        {{ __('Detail') }}
                                    </x-ui.button>
                                </flux:table.cell>
                            </flux:table.row>
                        @empty
                            <flux:table.row>
                                <flux:table.cell colspan="6" class="px-5 py-6">
                                    @if ($this->hasActiveFilters())
                                        <x-ui.empty-state dashed icon="funnel" :message="__('Tidak ada proyek yang sesuai filter.')">
                                            <x-slot:action>
                                                <x-ui.button type="button" wire:click="resetFilters" size="sm" variant="outline">
                                                    {{ __('Reset filter') }}
                                                </x-ui.button>
                                            </x-slot:action>
                                        </x-ui.empty-state>
                                    @else
                                        <x-ui.empty-state dashed :message="__('Belum ada data proyek.')" />
                                    @endif
                                </flux:table.cell>
                            </flux:table.row>
                        @endforelse
                    </flux:table.rows>
                </flux:table>
            </div>

            @if ($projects->hasPages())
                <div class="border-t border-sanmal-border bg-sanmal-surface-card px-5 py-3 dark:border-sanmal-border-dark/60 dark:bg-sanmal-surface-card-dark">
                    {{ $projects->links('pagination::tailwind', ['variant' => 'integrated']) }}
                </div>
            @endif
        </x-ui.card>
    </div>
</div>
