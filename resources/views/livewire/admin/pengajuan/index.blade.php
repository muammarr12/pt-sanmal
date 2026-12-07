<x-ui.page gap="4">
    <x-admin.page-header
        :title="__('Daftar Pengajuan')"
        :description="__('Tinjau dan putuskan semua permohonan persetujuan dalam satu halaman.')"
    >
        <div class="ml-auto w-fit">
            <x-ui.export-button
                :options="$this->exportOptions()"
                :summary="$this->activeFilterSummary()"
                :confirm-title="__('Konfirmasi export pengajuan')"
                :sheets="$this->exportSheets()"
                :sheet-note="__('Isi sheet mengikuti tab pengajuan yang sedang aktif.')"
                modal-id="admin-pengajuan-export-dialog"
                :label="__('Export')"
            />
        </div>
    </x-admin.page-header>

    <x-admin.flash-message />

    {{-- Navigasi Tab Utama --}}
    <div
        class="flex w-full min-w-0 flex-nowrap items-center gap-1 overflow-x-auto overscroll-x-contain shadow-[inset_0_-1px_0_0_var(--sanmal-border)] dark:shadow-[inset_0_-1px_0_0_var(--sanmal-border-dark)] no-scrollbar [scrollbar-width:none] [-ms-overflow-style:none] [&::-webkit-scrollbar]:hidden sm:gap-4"
        role="tablist"
        aria-label="{{ __('Pilih jenis pengajuan') }}"
        x-data="{
            scrollTabIntoView(el) {
                if (!el) return;
                const left = el.offsetLeft - this.$el.offsetLeft;
                const right = left + el.offsetWidth;
                if (left < this.$el.scrollLeft || right > this.$el.scrollLeft + this.$el.clientWidth) {
                    this.$el.scrollTo({ left: Math.max(0, left - 16), behavior: 'smooth' });
                }
            }
        }"
        x-init="$nextTick(() => scrollTabIntoView($el.querySelector('[aria-selected=true]')))"
    >
        @php
            $tabs = [
                'permohonan' => __('Permohonan Cuti/Izin/Sakit'),
                'lembur' => __('Lembur'),
                'koreksi-absensi' => __('Koreksi Absensi'),
                'reset-password' => __('Permintaan Reset Kata Sandi'),
            ];
        @endphp

        @foreach ($tabs as $tabKey => $tabLabel)
            @php
                $isActive = $this->tab === $tabKey;
                $pendingCount = $this->tabCounts[$tabKey] ?? 0;
            @endphp
            <button
                type="button"
                wire:click="setTab('{{ $tabKey }}')"
                x-on:click="scrollTabIntoView($el)"
                role="tab"
                aria-selected="{{ $isActive ? 'true' : 'false' }}"
                class="{{ $isActive
                    ? 'border-b-2 border-sanmal-brand-blue text-sanmal-brand-blue dark:border-[var(--color-sanmal-brand-blue-light)] dark:text-[var(--color-sanmal-brand-blue-light)]'
                    : 'border-b-2 border-transparent text-sanmal-text-secondary hover:text-[var(--sanmal-text-primary)] hover:border-sanmal-border dark:hover:border-sanmal-border-dark' }}
                    min-h-11 shrink-0 px-3 py-2.5 text-sm font-semibold inline-flex items-center justify-center gap-2 whitespace-nowrap transition-colors duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-[var(--sanmal-focus)] focus-visible:rounded-md sm:px-3.5"
            >
                <span>{{ $tabLabel }}</span>
                @if ($pendingCount > 0)
                    <span class="{{ $isActive
                        ? 'bg-sanmal-brand-blue/10 text-sanmal-brand-blue dark:bg-[var(--color-sanmal-brand-blue-light)]/15 dark:text-[var(--color-sanmal-brand-blue-light)]'
                        : 'bg-sanmal-warning-surface text-[var(--sanmal-warning-text)]' }}
                        inline-flex min-w-5 items-center justify-center rounded px-1.5 py-0.5 text-xs font-semibold sanmal-numeric">
                        {{ number_format($pendingCount) }}
                    </span>
                @endif
            </button>
        @endforeach
    </div>

    {{-- Ringkasan Metrik --}}
    <section aria-label="{{ __('Ringkasan pengajuan') }}" class="grid grid-cols-2 gap-2 sm:grid-cols-4 sm:gap-3">
        <x-ui.metric
            :label="__('Menunggu')"
            :value="number_format($this->metrics['pending_global'] ?? 0)"
            icon="clock"
            tone="pending"
        />
        <x-ui.metric
            :label="__('Ditampilkan')"
            :value="number_format($this->metrics['total'] ?? 0)"
            icon="clipboard-document-list"
            tone="brand"
        />
        <x-ui.metric
            :label="__('Disetujui')"
            :value="number_format($this->metrics['approved'] ?? 0)"
            icon="check-circle"
            tone="success"
        />
        <x-ui.metric
            :label="__('Ditolak')"
            :value="number_format($this->metrics['rejected'] ?? 0)"
            icon="x-circle"
            tone="danger"
        />
    </section>

    @php
        $dateFilterLabel = match ($this->tab) {
            'lembur' => __('Rentang tanggal sesi'),
            'koreksi-absensi' => __('Rentang tanggal absensi'),
            'reset-password' => __('Rentang tanggal pengajuan'),
            default => __('Rentang tanggal periode'),
        };

        $statusCases = match ($this->tab) {
            'permohonan' => \App\Enums\LeaveRequestStatus::cases(),
            'lembur' => \App\Enums\OvertimeApprovalStatus::cases(),
            'koreksi-absensi' => \App\Enums\AttendanceCorrectionStatus::cases(),
            'reset-password' => \App\Enums\PasswordResetRequestStatus::cases(),
        };

        $statusOptions = ['' => __('Semua')] + collect($statusCases)
            ->mapWithKeys(fn ($s) => [$s->value => $s->label()])
            ->all();
    @endphp

    {{-- Mobile: Filter Drawer --}}
    <div class="md:hidden">
        <x-admin.filter-panel :collapsible="true" :bordered="false" :summary="$this->activeFilterSummary()" padding="p-4">
            <form wire:submit.prevent="applyFilters" class="mt-3 space-y-3 border-t border-sanmal-border pt-3 dark:border-sanmal-border-dark">
                <x-ui.input
                    name="search_mobile"
                    wire:model.live.debounce.300ms="search"
                    :label="__('Cari pegawai')"
                    :placeholder="$this->tab === 'reset-password' ? __('Nama atau email...') : __('Nama pegawai atau NIP...')"
                    icon="magnifying-glass"
                    clearable
                />

                <x-ui.date-picker
                    mode="range"
                    name="from_mobile"
                    end-name="to_mobile"
                    :label="$dateFilterLabel"
                    start-model="draftFrom"
                    end-model="draftTo"
                />

                @if ($this->tab === 'permohonan')
                    <x-ui.select name="draftLeaveTypeId_mobile" wire:model="draftLeaveTypeId" :label="__('Jenis cuti')">
                        <flux:select.option value="">{{ __('Semua') }}</flux:select.option>
                        @foreach ($this->leaveTypes as $leaveType)
                            <flux:select.option value="{{ $leaveType->id }}">{{ $leaveType->name }}</flux:select.option>
                        @endforeach
                    </x-ui.select>
                @endif

                <div class="flex flex-wrap gap-2 pt-1">
                    <x-ui.button type="submit" variant="primary" size="sm">{{ __('Terapkan') }}</x-ui.button>
                    @if ($this->hasActiveFilters())
                        <x-ui.button type="button" wire:click="resetFilters" variant="ghost" size="sm">{{ __('Reset') }}</x-ui.button>
                    @endif
                </div>
            </form>

            <div class="mt-4 flex flex-wrap items-center gap-1.5" role="group" aria-label="{{ __('Filter cepat status pengajuan') }}">
                @foreach ($statusOptions as $statusValue => $statusLabel)
                    @php $isActive = $this->status === $statusValue; @endphp
                    <button
                        type="button"
                        wire:click="setStatus('{{ $statusValue }}')"
                        aria-pressed="{{ $isActive ? 'true' : 'false' }}"
                        class="{{ $isActive
                            ? 'bg-sanmal-brand-blue text-white border-sanmal-brand-blue font-semibold shadow-xs'
                            : 'border-sanmal-control-border bg-sanmal-surface-card text-sanmal-text-secondary hover:border-sanmal-brand-blue hover:text-[var(--sanmal-text-primary)] dark:border-sanmal-control-border dark:bg-sanmal-surface-card-dark' }}
                            min-h-11 cursor-pointer rounded-lg border px-3.5 text-sm font-medium transition-colors duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)]"
                    >
                        {{ $statusLabel }}
                    </button>
                @endforeach
            </div>
        </x-admin.filter-panel>
    </div>

    <div
        wire:loading.class="opacity-60 pointer-events-none"
        wire:target="setTab,setStatus,applyFilters,resetFilters,sortBy,search,gotoPage,nextPage,previousPage"
        class="transition-opacity duration-150"
    >
        {{-- Mobile: Kartu per item --}}
        <div class="space-y-3 md:hidden">
            @forelse ($this->items as $item)
                <x-ui.card padding="p-4">
                    <article class="space-y-3">
                        <div class="flex items-start justify-between gap-2.5">
                            <div class="min-w-0 flex-1 space-y-0.5">
                                <h2 class="break-words text-sm font-semibold leading-snug text-[var(--sanmal-text-primary)]">
                                    @if ($this->tab === 'reset-password')
                                        {{ $item->user?->name ?? 'User #'.$item->user_id }}
                                    @else
                                        {{ $item->employee?->user?->name ?? 'Pegawai #'.$item->employee_id }}
                                    @endif
                                </h2>
                                <p class="truncate text-xs sanmal-numeric text-[var(--sanmal-text-muted)]">
                                    @if ($this->tab === 'reset-password')
                                        {{ $item->user?->email ?? '—' }}
                                    @elseif (filled($item->employee?->employee_number))
                                        {{ $item->employee->employee_number }}
                                    @endif
                                </p>
                            </div>
                            <div class="shrink-0">
                                <x-admin.request-status-badge size="sm" :status="$item->status ?? $item->approval_status ?? null" />
                            </div>
                        </div>

                        <div class="space-y-2 rounded-lg bg-sanmal-surface-secondary/60 p-3 dark:bg-sanmal-surface-secondary-dark/45">
                            <div class="flex flex-wrap items-baseline justify-between gap-x-2 gap-y-1">
                                <p class="text-sm font-semibold text-[var(--sanmal-text-primary)]">
                                    @if ($this->tab === 'permohonan')
                                        {{ $item->leaveType?->name ?? '—' }}
                                    @elseif ($this->tab === 'lembur')
                                        {{ __('Lembur') }}
                                        @if ($item->state)
                                            <span class="text-xs font-medium text-[var(--sanmal-text-secondary)]">({{ $item->state->label() }})</span>
                                        @endif
                                    @elseif ($this->tab === 'koreksi-absensi')
                                        {{ $item->requested_type?->label() ?? __('Koreksi absensi') }}
                                    @else
                                        {{ __('Reset kata sandi') }}
                                    @endif
                                </p>
                            </div>

                            @if ($this->tab !== 'reset-password')
                                <div class="flex items-center gap-1.5 text-xs font-medium sanmal-numeric text-[var(--sanmal-text-primary)]">
                                    <flux:icon.calendar class="size-3.5 shrink-0 text-sanmal-brand-blue dark:text-[var(--color-sanmal-brand-blue-light)]" aria-hidden="true" />
                                    @if ($this->tab === 'permohonan')
                                        <span>
                                            {{ $item->start_date?->format('d/m/Y') ?? '—' }} – {{ $item->end_date?->format('d/m/Y') ?? '—' }}
                                            @if ($item->start_date && $item->end_date)
                                                <span class="font-normal text-[var(--sanmal-text-secondary)]">({{ $item->start_date->diffInDays($item->end_date) + 1 }} {{ __('hari') }})</span>
                                            @endif
                                        </span>
                                    @elseif ($this->tab === 'lembur')
                                        <span>
                                            {{ $item->session_date?->format('d/m/Y') ?? '—' }}
                                            @if ($item->scheduled_start_at)
                                                <span class="font-normal text-[var(--sanmal-text-secondary)]">({{ $item->scheduledStartLocal()->format('H:i') }}@if ($item->scheduled_end_at)–{{ $item->scheduledEndLocal()?->format('H:i') }}@endif)</span>
                                            @endif
                                        </span>
                                    @elseif ($this->tab === 'koreksi-absensi')
                                        <span>
                                            {{ $item->attendance_date?->format('d/m/Y') ?? '—' }}
                                            @if ($item->requested_recorded_at)
                                                @php
                                                    $correctionTimezone = $item->sessionAnchor?->timezone ?? $item->attendanceRecord?->timezone ?? $item->timezone;
                                                @endphp
                                                <span class="font-normal text-[var(--sanmal-text-secondary)]">({{ \App\Support\DisplayDateTime::timeOnly($item->requested_recorded_at, $correctionTimezone) }})</span>
                                            @endif
                                        </span>
                                    @endif
                                </div>
                            @endif

                            @if ($this->tab !== 'reset-password' && filled($item->reason))
                                <p class="line-clamp-2 text-xs leading-relaxed text-[var(--sanmal-text-secondary)]">{{ $item->reason }}</p>
                            @endif
                        </div>

                        <div class="flex items-center justify-between gap-3 pt-0.5">
                            <span class="text-xs sanmal-numeric text-[var(--sanmal-text-muted)]">
                                {{ __('Diajukan') }} {{ \App\Support\DisplayDateTime::numeric($item->created_at) }}
                            </span>
                            <x-ui.button
                                href="{{ route('admin.pengajuan.show', ['type' => $this->tab, 'model' => $item->getKey()]) }}"
                                size="sm"
                                variant="ghost"
                                icon-trailing="chevron-right"
                                class="shrink-0"
                            >
                                {{ __('Buka detail') }}
                            </x-ui.button>
                        </div>
                    </article>
                </x-ui.card>
            @empty
                @if ($this->hasActiveFilters())
                    <x-ui.empty-state :message="__('Tidak ada pengajuan pada filter ini.')">
                        {{ __('Tidak ada pengajuan pada filter ini.') }}
                        <x-slot:action>
                            <x-ui.button type="button" wire:click="resetFilters" size="sm" variant="outline">
                                {{ __('Reset filter') }}
                            </x-ui.button>
                        </x-slot:action>
                    </x-ui.empty-state>
                @else
                    <x-ui.empty-state :message="__('Tidak ada pengajuan pada filter ini.')" />
                @endif
            @endforelse

            <div class="pt-2">
                {{ $this->items->links('pagination::tailwind', ['variant' => 'minimal']) }}
            </div>
        </div>

        {{-- Desktop: Unified Filter Toolbar + Table Card --}}
        <x-ui.card padding="p-0" class="hidden overflow-hidden md:block">
            {{-- Filter Toolbar --}}
            <div class="border-b border-sanmal-border bg-sanmal-surface-card px-5 py-4 dark:border-sanmal-border-dark dark:bg-sanmal-surface-card-dark space-y-3">
                <form wire:submit.prevent="applyFilters" class="flex flex-wrap items-end gap-3">
                    <div class="min-w-[220px] flex-1">
                        <x-ui.input
                            name="search"
                            wire:model.live.debounce.300ms="search"
                            :label="__('Cari pegawai')"
                            :placeholder="$this->tab === 'reset-password' ? __('Nama atau email...') : __('Nama pegawai atau NIP...')"
                            icon="magnifying-glass"
                            clearable
                        />
                    </div>

                    <div class="w-64 shrink-0">
                        <x-ui.date-picker
                            mode="range"
                            name="from"
                            end-name="to"
                            :label="$dateFilterLabel"
                            start-model="draftFrom"
                            end-model="draftTo"
                            compact
                        />
                    </div>

                    @if ($this->tab === 'permohonan')
                        <div class="w-48 shrink-0">
                            <x-ui.select name="draftLeaveTypeId" wire:model="draftLeaveTypeId" :label="__('Jenis cuti')">
                                <flux:select.option value="">{{ __('Semua') }}</flux:select.option>
                                @foreach ($this->leaveTypes as $leaveType)
                                    <flux:select.option value="{{ $leaveType->id }}">{{ $leaveType->name }}</flux:select.option>
                                @endforeach
                            </x-ui.select>
                        </div>
                    @endif

                    <div class="flex shrink-0 items-center gap-2">
                        <x-ui.button type="submit" variant="outline" size="sm">{{ __('Terapkan') }}</x-ui.button>
                        @if ($this->hasActiveFilters())
                            <x-ui.button type="button" wire:click="resetFilters" variant="ghost" size="sm">{{ __('Reset') }}</x-ui.button>
                        @endif
                    </div>
                </form>

                <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                    <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="{{ __('Filter cepat status pengajuan') }}">
                        @foreach ($statusOptions as $statusValue => $statusLabel)
                            @php $isActive = $this->status === $statusValue; @endphp
                            <button
                                type="button"
                                wire:click="setStatus('{{ $statusValue }}')"
                                aria-pressed="{{ $isActive ? 'true' : 'false' }}"
                                class="{{ $isActive
                                    ? 'bg-sanmal-brand-blue text-white border-sanmal-brand-blue font-semibold shadow-xs'
                                    : 'border-sanmal-control-border bg-sanmal-surface-primary text-sanmal-text-secondary hover:border-sanmal-brand-blue hover:text-[var(--sanmal-text-primary)] dark:border-sanmal-control-border dark:bg-transparent' }}
                                    min-h-9 cursor-pointer rounded-lg border px-3 text-xs sm:text-sm font-medium inline-flex items-center whitespace-nowrap transition-colors duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)]"
                            >
                                {{ $statusLabel }}
                            </button>
                        @endforeach
                    </div>

                    @if ($this->activeFilterSummary())
                        <span class="text-xs font-medium text-sanmal-text-muted sanmal-numeric">
                            {{ $this->activeFilterSummary() }}
                        </span>
                    @endif
                </div>
            </div>

            {{-- Tabel Data --}}
            <div class="overflow-x-auto" role="region" aria-labelledby="admin-pengajuan-table-caption" tabindex="0">
                <flux:table class="w-full">
                    <caption id="admin-pengajuan-table-caption" class="sr-only">{{ __('Daftar pengajuan') }}</caption>
                    <flux:table.columns>
                        @php
                            $isSorted = fn (string $column) => $this->sort_by === $column;
                            $direction = $this->sort_direction;
                            $colHeaderClass = 'bg-sanmal-surface-secondary/40 dark:bg-sanmal-surface-secondary-dark/40 px-3 first:!ps-5 last:!pe-5 py-3 text-xs font-semibold text-sanmal-text-muted border-b border-sanmal-border dark:border-sanmal-border-dark/60';
                        @endphp

                        <flux:table.column
                            sortable
                            :sorted="$isSorted('employee_name')"
                            :direction="$direction"
                            wire:click="sortBy('employee_name')"
                            class="{{ $colHeaderClass }}"
                        >
                            {{ __('Pegawai') }}
                        </flux:table.column>

                        @if ($this->isColumnSortable('leave_type_id'))
                            <flux:table.column
                                sortable
                                :sorted="$isSorted('leave_type_id')"
                                :direction="$direction"
                                wire:click="sortBy('leave_type_id')"
                                class="{{ $colHeaderClass }}"
                            >
                                {{ __('Jenis & Detail') }}
                            </flux:table.column>
                        @else
                            <flux:table.column class="{{ $colHeaderClass }}">
                                {{ __('Jenis & Detail') }}
                            </flux:table.column>
                        @endif

                        @if ($this->isColumnSortable('start_date'))
                            <flux:table.column
                                sortable
                                :sorted="$isSorted('start_date')"
                                :direction="$direction"
                                wire:click="sortBy('start_date')"
                                class="{{ $colHeaderClass }}"
                            >
                                {{ __('Periode') }}
                            </flux:table.column>
                        @else
                            <flux:table.column class="{{ $colHeaderClass }}">
                                {{ __('Periode') }}
                            </flux:table.column>
                        @endif

                        <flux:table.column
                            sortable
                            :sorted="$isSorted('created_at')"
                            :direction="$direction"
                            wire:click="sortBy('created_at')"
                            class="{{ $colHeaderClass }}"
                        >
                            {{ __('Diajukan') }}
                        </flux:table.column>

                        <flux:table.column
                            sortable
                            :sorted="$isSorted('status')"
                            :direction="$direction"
                            wire:click="sortBy('status')"
                            class="{{ $colHeaderClass }}"
                        >
                            {{ __('Status') }}
                        </flux:table.column>

                        <flux:table.column align="end" class="{{ $colHeaderClass }}">
                            {{ __('Aksi') }}
                        </flux:table.column>
                    </flux:table.columns>

                    <flux:table.rows>
                        @forelse ($this->items as $item)
                            <flux:table.row
                                :key="'pengajuan-'.$this->tab.'-'.$item->getKey()"
                                class="group/row border-b border-sanmal-border/60 transition-colors duration-150 hover:bg-sanmal-surface-secondary/60 dark:border-sanmal-border-dark/40 dark:hover:bg-sanmal-surface-elevated-dark/60 last:border-b-0"
                            >
                                {{-- Kolom 1: Pegawai --}}
                                <flux:table.cell class="whitespace-normal px-3 first:!ps-5 py-3.5 align-top">
                                    <div class="min-w-0 max-w-[200px]">
                                        <div class="truncate font-medium text-[var(--sanmal-text-primary)]">
                                            @if ($this->tab === 'reset-password')
                                                {{ $item->user?->name ?? 'User #'.$item->user_id }}
                                            @else
                                                {{ $item->employee?->user?->name ?? 'Pegawai #'.$item->employee_id }}
                                            @endif
                                        </div>
                                        <div class="mt-0.5 truncate text-xs sanmal-numeric text-[var(--sanmal-text-muted)]">
                                            @if ($this->tab === 'reset-password')
                                                {{ $item->user?->email ?? '—' }}
                                            @elseif (filled($item->employee?->employee_number))
                                                {{ $item->employee->employee_number }}
                                            @else
                                                —
                                            @endif
                                        </div>
                                    </div>
                                </flux:table.cell>

                                {{-- Kolom 2: Jenis & Detail --}}
                                <flux:table.cell class="whitespace-normal px-3 py-3.5 align-top text-[var(--sanmal-text-secondary)]">
                                    <div class="min-w-0 max-w-[260px]">
                                        @if ($this->tab === 'permohonan')
                                            <div class="truncate font-medium text-[var(--sanmal-text-primary)]">
                                                {{ $item->leaveType?->name ?? '—' }}
                                            </div>
                                            @if (filled($item->reason))
                                                <div class="mt-0.5 truncate text-xs text-[var(--sanmal-text-muted)]" title="{{ $item->reason }}">
                                                    {{ $item->reason }}
                                                </div>
                                            @endif
                                        @elseif ($this->tab === 'lembur')
                                            <div class="flex items-center gap-2 min-w-0">
                                                <span class="font-medium text-[var(--sanmal-text-primary)] shrink-0">{{ __('Lembur') }}</span>
                                                @if ($item->state)
                                                    <span class="truncate text-xs text-[var(--sanmal-text-muted)]">{{ $item->state->label() }}</span>
                                                @endif
                                            </div>
                                            @if (filled($item->reason))
                                                <div class="mt-0.5 truncate text-xs text-[var(--sanmal-text-muted)]" title="{{ $item->reason }}">
                                                    {{ $item->reason }}
                                                </div>
                                            @endif
                                        @elseif ($this->tab === 'koreksi-absensi')
                                            <div class="truncate font-medium text-[var(--sanmal-text-primary)]">
                                                {{ $item->requested_type?->label() ?? __('Koreksi absensi') }}
                                            </div>
                                            @if (filled($item->reason))
                                                <div class="mt-0.5 truncate text-xs text-[var(--sanmal-text-muted)]" title="{{ $item->reason }}">
                                                    {{ $item->reason }}
                                                </div>
                                            @endif
                                        @else
                                            <div class="truncate font-medium text-[var(--sanmal-text-primary)]">{{ __('Reset kata sandi') }}</div>
                                            @if ($item->expires_at)
                                                <div class="mt-0.5 truncate text-xs sanmal-numeric text-[var(--sanmal-text-muted)]">
                                                    {{ __('Berlaku s/d') }} {{ \App\Support\DisplayDateTime::numeric($item->expires_at) }}
                                                </div>
                                            @endif
                                        @endif
                                    </div>
                                </flux:table.cell>

                                {{-- Kolom 3: Periode --}}
                                <flux:table.cell class="whitespace-nowrap px-3 py-3.5 align-top sanmal-numeric text-sm text-[var(--sanmal-text-secondary)]">
                                    @if ($this->tab === 'permohonan')
                                        <div>{{ $item->start_date?->format('d/m/Y') ?? '—' }} – {{ $item->end_date?->format('d/m/Y') ?? '—' }}</div>
                                        @if ($item->start_date && $item->end_date)
                                            <div class="mt-0.5 text-xs text-[var(--sanmal-text-muted)]">
                                                {{ $item->start_date->diffInDays($item->end_date) + 1 }} {{ __('hari') }}
                                            </div>
                                        @endif
                                    @elseif ($this->tab === 'lembur')
                                        <div>{{ $item->session_date?->format('d/m/Y') ?? '—' }}</div>
                                        @if ($item->scheduled_start_at)
                                            <div class="mt-0.5 text-xs text-[var(--sanmal-text-muted)]">
                                                {{ $item->scheduledStartLocal()->format('H:i') }}@if ($item->scheduled_end_at) – {{ $item->scheduledEndLocal()?->format('H:i') }}@endif
                                            </div>
                                        @endif
                                    @elseif ($this->tab === 'koreksi-absensi')
                                        <div>{{ $item->attendance_date?->format('d/m/Y') ?? '—' }}</div>
                                        @if ($item->requested_recorded_at)
                                            @php
                                                $correctionTimezone = $item->sessionAnchor?->timezone ?? $item->attendanceRecord?->timezone ?? $item->timezone;
                                            @endphp
                                            <div class="mt-0.5 text-xs text-[var(--sanmal-text-muted)]">
                                                {{ __('Pukul') }} {{ \App\Support\DisplayDateTime::timeOnly($item->requested_recorded_at, $correctionTimezone) }}
                                            </div>
                                        @endif
                                    @else
                                        <span class="text-[var(--sanmal-text-muted)]">—</span>
                                    @endif
                                </flux:table.cell>

                                {{-- Kolom 4: Diajukan --}}
                                <flux:table.cell class="whitespace-nowrap px-3 py-3.5 align-top sanmal-numeric text-xs text-[var(--sanmal-text-muted)]">
                                    {{ \App\Support\DisplayDateTime::numeric($item->created_at) }}
                                </flux:table.cell>

                                {{-- Kolom 5: Status --}}
                                <flux:table.cell class="whitespace-nowrap px-3 py-3.5 align-top">
                                    <x-admin.request-status-badge :status="$item->status ?? $item->approval_status ?? null" />
                                </flux:table.cell>

                                {{-- Kolom 6: Aksi --}}
                                <flux:table.cell align="end" class="whitespace-nowrap px-3 last:!pe-5 py-3.5 align-top">
                                    <x-ui.button
                                        href="{{ route('admin.pengajuan.show', ['type' => $this->tab, 'model' => $item->getKey()]) }}"
                                        size="sm"
                                        variant="ghost"
                                        icon-trailing="chevron-right"
                                    >
                                        {{ __('Buka') }}
                                    </x-ui.button>
                                </flux:table.cell>
                            </flux:table.row>
                        @empty
                            <flux:table.row>
                                <flux:table.cell colspan="6" class="px-5 py-6">
                                    @if ($this->hasActiveFilters())
                                        <x-ui.empty-state dashed :message="__('Tidak ada pengajuan pada filter ini.')">
                                            {{ __('Tidak ada pengajuan pada filter ini.') }}
                                            <x-slot:action>
                                                <x-ui.button type="button" wire:click="resetFilters" size="sm" variant="outline">
                                                    {{ __('Reset filter') }}
                                                </x-ui.button>
                                            </x-slot:action>
                                        </x-ui.empty-state>
                                    @else
                                        <x-ui.empty-state dashed :message="__('Tidak ada pengajuan pada filter ini.')" />
                                    @endif
                                </flux:table.cell>
                            </flux:table.row>
                        @endforelse
                    </flux:table.rows>
                </flux:table>
            </div>

            <div class="border-t border-sanmal-border bg-sanmal-surface-card px-5 py-3 dark:border-sanmal-border-dark/60 dark:bg-sanmal-surface-card-dark">
                {{ $this->items->links('pagination::tailwind', ['variant' => 'integrated']) }}
            </div>
        </x-ui.card>
    </div>
</x-ui.page>
