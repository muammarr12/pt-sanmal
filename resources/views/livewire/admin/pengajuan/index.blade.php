<x-ui.page gap="4">
    <x-admin.shared.page-header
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
    </x-admin.shared.page-header>

    <x-admin.shared.flash-message />

    {{-- Navigasi Tab Utama (Segmented Tabs v2) --}}
    <x-ui.segmented-tabs
        :nav-label="__('Navigasi kategori pengajuan')"
        :tablist-label="__('Pilih jenis pengajuan')"
        :active-tab="$this->tab"
        :tabs="[
            [
                'key' => 'permohonan',
                'testId' => 'pengajuan-tab-permohonan',
                'label' => __('Permohonan Cuti/Izin/Sakit'),
                'icon' => 'document-text',
                'count' => $this->tabCounts['permohonan'] ?? 0,
                'wireClick' => 'setTab(\'permohonan\')',
            ],
            [
                'key' => 'lembur',
                'testId' => 'pengajuan-tab-lembur',
                'label' => __('Lembur'),
                'icon' => 'bolt',
                'count' => $this->tabCounts['lembur'] ?? 0,
                'wireClick' => 'setTab(\'lembur\')',
            ],
            [
                'key' => 'reset-password',
                'testId' => 'pengajuan-tab-reset-password',
                'label' => __('Permintaan Reset Kata Sandi'),
                'icon' => 'key',
                'count' => $this->tabCounts['reset-password'] ?? 0,
                'wireClick' => 'setTab(\'reset-password\')',
            ],
        ]"
    />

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
            'reset-password' => __('Rentang tanggal pengajuan'),
            default => __('Rentang tanggal periode'),
        };

        $statusCases = match ($this->tab) {
            'permohonan' => \App\Enums\LeaveRequestStatus::cases(),
            'lembur' => \App\Enums\OvertimeApprovalStatus::cases(),
            'reset-password' => \App\Enums\PasswordResetRequestStatus::cases(),
        };

        $statusOptions = ['' => __('Semua')] + collect($statusCases)
            ->mapWithKeys(fn ($s) => [$s->value => $s->label()])
            ->all();
    @endphp

    {{-- Mobile: Filter Drawer --}}
    <x-admin.pengajuan.filter-toolbar
        variant="mobile"
        :tab="$this->tab"
        :status="$this->status"
        :status-options="$statusOptions"
        :leave-types="$this->leaveTypes"
        :date-filter-label="$dateFilterLabel"
        :active-filter-summary="$this->activeFilterSummary()"
        :has-active-filters="$this->hasActiveFilters()"
    />

    <div
        wire:loading.class="opacity-60 pointer-events-none"
        wire:target="setTab,setStatus,applyFilters,resetFilters,sortBy,search,gotoPage,nextPage,previousPage"
        class="transition-opacity duration-150"
    >
        <x-admin.pengajuan.mobile-cards
            :items="$this->items"
            :tab="$this->tab"
            :has-active-filters="$this->hasActiveFilters()"
        />

        {{-- Desktop: Unified Filter Toolbar + Table Card --}}
        <x-ui.card padding="p-0" class="hidden overflow-hidden md:block">
            <x-admin.pengajuan.filter-toolbar
                variant="desktop"
                :tab="$this->tab"
                :status="$this->status"
                :status-options="$statusOptions"
                :leave-types="$this->leaveTypes"
                :date-filter-label="$dateFilterLabel"
                :active-filter-summary="$this->activeFilterSummary()"
                :has-active-filters="$this->hasActiveFilters()"
            />

            <x-admin.pengajuan.list-table
                :items="$this->items"
                :tab="$this->tab"
                :sort-by="$this->sort_by"
                :sort-direction="$this->sort_direction"
                :has-active-filters="$this->hasActiveFilters()"
                :can-sort-leave-type="$this->isColumnSortable('leave_type_id')"
                :can-sort-start-date="$this->isColumnSortable('start_date')"
            />
        </x-ui.card>
    </div>
</x-ui.page>
