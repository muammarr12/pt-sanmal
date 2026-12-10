@props([
    'variant' => 'desktop',
    'tab',
    'status',
    'statusOptions' => [],
    'leaveTypes' => [],
    'dateFilterLabel',
    'activeFilterSummary' => '',
    'hasActiveFilters' => false,
])

@php
    $searchPlaceholder = $tab === 'reset-password'
        ? __('Nama atau email...')
        : __('Nama pegawai atau NIP...');
@endphp

@if ($variant === 'mobile')
    <div class="md:hidden">
        <x-admin.shared.filter-panel :collapsible="true" :bordered="false" :summary="$activeFilterSummary" padding="p-4">
            <form wire:submit.prevent="applyFilters" class="mt-3 space-y-3 border-t border-sanmal-border pt-3 dark:border-sanmal-border-dark">
                <x-ui.input
                    name="search_mobile"
                    wire:model.live.debounce.300ms="search"
                    :label="__('Cari pegawai')"
                    :placeholder="$searchPlaceholder"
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

                @if ($tab === 'permohonan')
                    <x-ui.select name="draftLeaveTypeId_mobile" wire:model="draftLeaveTypeId" :label="__('Jenis cuti')">
                        <flux:select.option value="">{{ __('Semua') }}</flux:select.option>
                        @foreach ($leaveTypes as $leaveType)
                            <flux:select.option value="{{ $leaveType->id }}">{{ $leaveType->name }}</flux:select.option>
                        @endforeach
                    </x-ui.select>
                @endif

                <div class="flex flex-wrap gap-2 pt-1">
                    <x-ui.button type="submit" variant="primary" size="sm">{{ __('Terapkan') }}</x-ui.button>
                    @if ($hasActiveFilters)
                        <x-ui.button type="button" wire:click="resetFilters" variant="ghost" size="sm">{{ __('Reset') }}</x-ui.button>
                    @endif
                </div>
            </form>

            <div class="mt-4 flex flex-wrap items-center gap-1.5" role="group" aria-label="{{ __('Filter cepat status pengajuan') }}">
                @foreach ($statusOptions as $statusValue => $statusLabel)
                    @php $isActive = $status === $statusValue; @endphp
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
        </x-admin.shared.filter-panel>
    </div>
@else
    <div class="space-y-3 border-b border-sanmal-border bg-sanmal-surface-card px-5 py-4 dark:border-sanmal-border-dark dark:bg-sanmal-surface-card-dark">
        <form wire:submit.prevent="applyFilters" class="flex flex-wrap items-end gap-3">
            <div class="min-w-[220px] flex-1">
                <x-ui.input
                    name="search"
                    wire:model.live.debounce.300ms="search"
                    :label="__('Cari pegawai')"
                    :placeholder="$searchPlaceholder"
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

            @if ($tab === 'permohonan')
                <div class="w-48 shrink-0">
                    <x-ui.select name="draftLeaveTypeId" wire:model="draftLeaveTypeId" :label="__('Jenis cuti')">
                        <flux:select.option value="">{{ __('Semua') }}</flux:select.option>
                        @foreach ($leaveTypes as $leaveType)
                            <flux:select.option value="{{ $leaveType->id }}">{{ $leaveType->name }}</flux:select.option>
                        @endforeach
                    </x-ui.select>
                </div>
            @endif

            <div class="flex shrink-0 items-center gap-2">
                <x-ui.button type="submit" variant="outline" size="sm">{{ __('Terapkan') }}</x-ui.button>
                @if ($hasActiveFilters)
                    <x-ui.button type="button" wire:click="resetFilters" variant="ghost" size="sm">{{ __('Reset') }}</x-ui.button>
                @endif
            </div>
        </form>

        <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
            <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="{{ __('Filter cepat status pengajuan') }}">
                @foreach ($statusOptions as $statusValue => $statusLabel)
                    @php $isActive = $status === $statusValue; @endphp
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

            @if ($activeFilterSummary !== '')
                <span class="text-xs font-medium text-sanmal-text-muted sanmal-numeric">
                    {{ $activeFilterSummary }}
                </span>
            @endif
        </div>
    </div>
@endif
