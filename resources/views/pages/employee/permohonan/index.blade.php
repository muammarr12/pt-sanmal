<x-layouts::app :title="__('Permohonan')">
    @php
        $activeFilterCount = collect([
            $filters['q'] ?? null,
            $filters['type'] ?? null,
            $filters['status'] ?? null,
            $filters['from'] ?? null,
            $filters['to'] ?? null,
        ])->filter(fn ($value) => filled($value))->count();

    @endphp

    <x-ui.page
        max-width="7xl"
        gap="5"
        x-data="{
            filterOpen: false,
            filterDesktopOpen: false
        }"
    >
        <x-ui.page-header
            :title="__('Permohonan')"
            :description="__('Pantau status dan perkembangan seluruh permohonan Anda.')"
        >
            <x-ui.button
                href="{{ route('permohonan.create') }}"
                variant="primary"
                icon="plus"
                class="w-full justify-center sm:w-auto"
            >
                {{ __('Ajukan permohonan') }}
            </x-ui.button>
        </x-ui.page-header>

        <x-ui.flash-message />

        <section aria-label="{{ __('Ringkasan permohonan') }}" class="grid grid-cols-2 gap-2.5 sm:grid-cols-4 sm:gap-3">
            <x-ui.metric :label="__('Total permohonan')" icon="document-text" tone="brand" hint="{{ __('Sesuai filter aktif') }}">
                <span data-status-count="total">{{ number_format($statusCounts['total']) }}</span>
            </x-ui.metric>
            <x-ui.metric :label="__('Menunggu')" icon="pause-circle" tone="pending" hint="{{ __('Menunggu keputusan') }}">
                <span data-status-count="pending">{{ number_format($statusCounts['pending']) }}</span>
            </x-ui.metric>
            <x-ui.metric :label="__('Disetujui')" icon="check-circle" tone="success" hint="{{ __('Sesuai filter aktif') }}">
                <span data-status-count="approved">{{ number_format($statusCounts['approved']) }}</span>
            </x-ui.metric>
            <x-ui.metric :label="__('Ditolak')" icon="x-circle" tone="danger" hint="{{ __('Sesuai filter aktif') }}">
                <span data-status-count="rejected">{{ number_format($statusCounts['rejected']) }}</span>
            </x-ui.metric>
        </section>

        <x-ui.filter-panel
            id="leave-request-filter-panel"
            :title="__('Filter permohonan')"
            :description="__('Tanggal memfilter periode permohonan, bukan tanggal pengajuan.')"
            presentation="responsive"
            desktop-model="filterDesktopOpen"
        >
            @if ($activeFilterCount > 0)
                <x-slot:aside>
                    <span class="inline-flex items-center rounded-md bg-sanmal-info-surface px-2.5 py-1 text-xs font-medium sanmal-numeric text-[var(--sanmal-info-text)]">
                        {{ $activeFilterCount }} {{ __('filter aktif') }}
                    </span>
                </x-slot:aside>
            @endif
            <form method="GET" action="{{ route('permohonan.index') }}" class="grid min-w-0 grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-6">
                @if (request()->filled('sort'))
                    <input type="hidden" name="sort" value="{{ request()->query('sort') }}" />
                @endif
                @if (request()->filled('direction'))
                    <input type="hidden" name="direction" value="{{ request()->query('direction') }}" />
                @endif
                <div class="min-w-0 sm:col-span-2 lg:col-span-2">
                    <x-ui.input
                        name="q"
                        label="{{ __('Cari') }}"
                        :value="$filters['q']"
                        placeholder="{{ __('Nomor, jenis, atau alasan') }}"
                        icon="magnifying-glass"
                        clearable
                    />
                </div>
                <x-ui.select name="type" label="{{ __('Jenis') }}">
                    <flux:select.option value="">{{ __('Semua jenis') }}</flux:select.option>
                    <flux:select.option value="izin" :selected="$filters['type'] === 'izin'">{{ __('Izin') }}</flux:select.option>
                    <flux:select.option value="sakit" :selected="$filters['type'] === 'sakit'">{{ __('Sakit') }}</flux:select.option>
                    <flux:select.option value="cuti" :selected="$filters['type'] === 'cuti'">{{ __('Cuti') }}</flux:select.option>
                    <flux:select.option value="lembur" :selected="$filters['type'] === 'lembur'">{{ __('Lembur') }}</flux:select.option>
                    <flux:select.option value="koreksi_absensi" :selected="$filters['type'] === 'koreksi_absensi'">{{ __('Koreksi absensi') }}</flux:select.option>
                </x-ui.select>
                <x-ui.select name="status" label="{{ __('Status') }}">
                    <flux:select.option value="">{{ __('Semua status') }}</flux:select.option>
                    <flux:select.option value="pending" :selected="$filters['status'] === 'pending'">{{ __('Menunggu') }}</flux:select.option>
                    <flux:select.option value="approved" :selected="$filters['status'] === 'approved'">{{ __('Disetujui') }}</flux:select.option>
                    <flux:select.option value="rejected" :selected="$filters['status'] === 'rejected'">{{ __('Ditolak') }}</flux:select.option>
                    <flux:select.option value="cancelled" :selected="$filters['status'] === 'cancelled'">{{ __('Dibatalkan') }}</flux:select.option>
                </x-ui.select>
                <div class="min-w-0 sm:col-span-2 lg:col-span-2">
                    <x-ui.date-picker
                        mode="range"
                        name="from"
                        end-name="to"
                        :label="__('Rentang tanggal')"
                        :value="$filters['from']"
                        :end-value="$filters['to']"
                    />
                </div>
                <div class="flex min-w-0 flex-col gap-2 sm:col-span-2 sm:flex-row sm:justify-end lg:col-span-6">
                    <x-ui.button href="{{ route('permohonan.index') }}" variant="ghost" class="w-full sm:w-auto">{{ __('Reset filter') }}</x-ui.button>
                    <x-ui.button type="submit" variant="primary" icon="funnel" class="w-full sm:w-auto">{{ __('Terapkan filter') }}</x-ui.button>
                </div>
            </form>
        </x-ui.filter-panel>

        <div class="flex min-w-0 flex-col gap-2.5 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-sm font-medium sanmal-numeric text-sanmal-text-secondary">
                {{ number_format($totalCount) }} {{ __('permohonan ditemukan') }}
            </p>
            <div class="flex items-center justify-end gap-2">
                <x-ui.filter-toggle
                    controls="leave-request-filter-panel"
                    :count="$activeFilterCount"
                    class="whitespace-nowrap md:hidden"
                />
                @php
                    $leaveSummaryParts = array_filter([
                        filled($filters['type'] ?? null) ? __('Jenis').': '.$filters['type'] : null,
                        filled($filters['status'] ?? null) ? __('Status').': '.$filters['status'] : null,
                        filled($filters['q'] ?? null) ? __('Pencarian').': '.$filters['q'] : null,
                    ]);
                    $leaveSummary = $leaveSummaryParts !== []
                        ? implode(' · ', $leaveSummaryParts)
                        : __('Tidak ada filter tambahan (seluruh jenis & status permohonan).');
                @endphp
                <x-ui.export-button
                    :options="$exportOptions"
                    :summary="$leaveSummary"
                    :label="__('Ekspor')"
                    :confirm-title="__('Konfirmasi ekspor permohonan')"
                    :sheets="['PermohonanSaya']"
                    :sheet-note="__('Memuat riwayat pengajuan cuti, izin, dan sakit Anda beserta status persetujuan.')"
                    :warning="__('Batas maksimum 10.000 baris per file ekspor.')"
                    class="whitespace-nowrap"
                />
            </div>
        </div>

        <livewire:employee.leave-requests-list :filters="$filters" />

    </x-ui.page>
</x-layouts::app>
