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
            filterDesktopOpen: true
        }"
    >
        <x-ui.page-header
            :title="__('Permohonan')"
            :description="__('Pantau status dan perkembangan seluruh permohonan Anda.')"
        >
            <x-ui.button
                href="{{ route('leave-requests.create') }}"
                variant="primary"
                icon="plus"
                class="w-full justify-center sm:w-auto"
            >
                {{ __('Ajukan permohonan') }}
            </x-ui.button>
        </x-ui.page-header>

        <x-ui.flash-message />

        <section aria-label="{{ __('Ringkasan permohonan') }}" class="grid grid-cols-2 gap-2 sm:grid-cols-4 sm:gap-3">
            <x-ui.card padding="p-3 sm:p-4" class="min-w-0">
                <p class="text-xs font-medium text-sanmal-text-muted sm:text-sm">{{ __('Total permohonan') }}</p>
                <p class="mt-1.5 text-2xl font-semibold sanmal-numeric text-sanmal-text-primary sm:text-3xl"><span data-status-count="total">{{ number_format($statusCounts['total']) }}</span></p>
                <p class="mt-1 hidden text-xs text-sanmal-text-muted sm:block">{{ __('Sesuai filter aktif') }}</p>
            </x-ui.card>
            <x-ui.card padding="p-3 sm:p-4" class="min-w-0">
                <p class="text-xs font-medium text-sanmal-text-muted sm:text-sm">{{ __('Menunggu') }}</p>
                <p class="mt-1.5 text-2xl font-semibold sanmal-numeric text-sanmal-warning-text sm:text-3xl"><span data-status-count="pending">{{ number_format($statusCounts['pending']) }}</span></p>
                <p class="mt-1 hidden text-xs text-sanmal-text-muted sm:block">{{ __('Menanti keputusan') }}</p>
            </x-ui.card>
            <x-ui.card padding="p-3 sm:p-4" class="min-w-0">
                <p class="text-xs font-medium text-sanmal-text-muted sm:text-sm">{{ __('Disetujui') }}</p>
                <p class="mt-1.5 text-2xl font-semibold sanmal-numeric text-sanmal-success-text sm:text-3xl"><span data-status-count="approved">{{ number_format($statusCounts['approved']) }}</span></p>
                <p class="mt-1 hidden text-xs text-sanmal-text-muted sm:block">{{ __('Telah disetujui') }}</p>
            </x-ui.card>
            <x-ui.card padding="p-3 sm:p-4" class="min-w-0">
                <p class="text-xs font-medium text-sanmal-text-muted sm:text-sm">{{ __('Ditolak') }}</p>
                <p class="mt-1.5 text-2xl font-semibold sanmal-numeric text-sanmal-danger-text sm:text-3xl"><span data-status-count="rejected">{{ number_format($statusCounts['rejected']) }}</span></p>
                <p class="mt-1 hidden text-xs text-sanmal-text-muted sm:block">{{ __('Tidak disetujui') }}</p>
            </x-ui.card>
        </section>

        <x-ui.filter-panel
            id="leave-request-filter-panel"
            :title="__('Filter permohonan')"
            :description="__('Tanggal memfilter periode permohonan, bukan tanggal pengajuan.')"
            presentation="responsive"
            desktop-model="filterDesktopOpen"
        >
            <x-slot:aside>
                <span class="text-sm text-sanmal-text-muted">
                    {{ number_format($totalCount) }} {{ __('hasil') }}
                </span>
            </x-slot:aside>

            <form method="GET" action="{{ route('leave-requests.index') }}" class="grid min-w-0 grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-6">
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
                    <x-ui.button href="{{ route('leave-requests.index') }}" variant="ghost" class="w-full sm:w-auto">{{ __('Reset filter') }}</x-ui.button>
                    <x-ui.button type="submit" variant="primary" icon="funnel" class="w-full sm:w-auto">{{ __('Terapkan filter') }}</x-ui.button>
                </div>
            </form>
        </x-ui.filter-panel>

        <div class="flex min-w-0 items-center justify-between gap-2">
            <p class="text-xs text-sanmal-text-muted sm:text-sm">
                {{ number_format($totalCount) }} {{ __('permohonan ditemukan') }}
            </p>
            <div class="flex shrink-0 items-center gap-2">
                <x-ui.filter-toggle
                    controls="leave-request-filter-panel"
                    :count="$activeFilterCount"
                    class="whitespace-nowrap md:hidden"
                />
                <x-ui.export-button
                    :options="$exportOptions"
                    :confirm-title="__('Konfirmasi export permohonan')"
                    :warning="__('Export memuat satu baris per permohonan dan dibatasi 10.000 baris. Periksa kembali filter sebelum melanjutkan.')"
                    class="whitespace-nowrap"
                />
            </div>
        </div>

        <livewire:employee.leave-requests-list :filters="$filters" />

    </x-ui.page>
</x-layouts::app>
