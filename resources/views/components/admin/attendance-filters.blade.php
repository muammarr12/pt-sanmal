@props([
    'filters' => [],
    'values' => [],
    'options' => [],
    'gridClass' => 'md:grid-cols-2 xl:grid-cols-4',
    'draftDateFrom' => '',
    'draftDateTo' => '',
])

@php
    $activeFilterCount = collect($values)->filter(fn ($value) => filled($value))->count();
@endphp

<div data-active-filter-count="{{ $activeFilterCount }}" class="grid w-full min-w-0 grid-cols-1 items-end gap-4 {{ $gridClass }}">
    <div class="col-span-full flex items-center justify-between gap-2 pb-1">
        <span class="inline-flex items-center gap-1.5 text-xs font-medium text-[var(--sanmal-text-secondary)]">
            <span class="inline-block size-1.5 rounded-full {{ $activeFilterCount > 0 ? 'bg-sanmal-brand-blue animate-pulse' : 'bg-sanmal-text-muted/40' }}"></span>
            {{ $activeFilterCount }} {{ __('filter aktif') }}
        </span>
    </div>

    @if (in_array('date', $filters, true))
        <x-ui.date-picker
            mode="range"
            name="dateFrom"
            end-name="dateTo"
            :label="__('Rentang tanggal')"
            :value="$draftDateFrom"
            :end-value="$draftDateTo"
            start-model="filterDateFrom"
            end-model="filterDateTo"
            compact
            class="w-full min-w-0"
        />
    @endif
    @if (in_array('client', $filters, true))
        <x-ui.select name="clientId" wire:model="filterClientId" :label="__('Client')" class="w-full min-w-0">
            <flux:select.option value="">{{ __('Semua Client') }}</flux:select.option>
            @foreach ($options['clients'] ?? [] as $option)
                <flux:select.option value="{{ $option['id'] }}">{{ $option['label'] }}</flux:select.option>
            @endforeach
        </x-ui.select>
    @endif
    @if (in_array('location', $filters, true))
        <x-ui.select name="locationId" wire:model="filterLocationId" :label="__('Location')" class="w-full min-w-0">
            <flux:select.option value="">{{ __('Semua Location') }}</flux:select.option>
            @foreach ($options['locations'] ?? [] as $option)
                <flux:select.option value="{{ $option['id'] }}">{{ $option['label'] }}</flux:select.option>
            @endforeach
        </x-ui.select>
    @endif
    @if (in_array('project', $filters, true))
        <x-ui.select name="projectId" wire:model="filterProjectId" :label="__('Project')" class="w-full min-w-0">
            <flux:select.option value="">{{ __('Semua Project') }}</flux:select.option>
            @foreach ($options['projects'] ?? [] as $option)
                <flux:select.option value="{{ $option['id'] }}">{{ $option['label'] }}</flux:select.option>
            @endforeach
        </x-ui.select>
    @endif
    @if (in_array('employee', $filters, true))
        <x-ui.select name="employeeId" wire:model="filterEmployeeId" :label="__('Pegawai')" class="w-full min-w-0">
            <flux:select.option value="">{{ __('Semua pegawai') }}</flux:select.option>
            @foreach ($options['employees'] ?? [] as $option)
                <flux:select.option value="{{ $option['id'] }}">{{ $option['label'] }}</flux:select.option>
            @endforeach
        </x-ui.select>
    @endif
    @if (in_array('search', $filters, true))
        <x-ui.input name="search" wire:model="filterSearch" :label="__('Pencarian')" :placeholder="__('Nama / nomor / catatan')" class="w-full min-w-0" />
    @endif
    @if (in_array('attendance_type', $filters, true))
        <x-ui.select name="attendanceType" wire:model="filterAttendanceType" :label="__('Jenis absensi')" class="w-full min-w-0">
            <flux:select.option value="">{{ __('Semua jenis') }}</flux:select.option>
            @foreach ($options['attendance_types'] ?? [] as $option)
                <flux:select.option value="{{ $option['value'] }}">{{ $option['label'] }}</flux:select.option>
            @endforeach
        </x-ui.select>
    @endif
    @if (in_array('work_type', $filters, true))
        <x-ui.select name="workType" wire:model="filterWorkType" :label="__('Jenis kerja')" class="w-full min-w-0">
            <flux:select.option value="">{{ __('Semua jenis kerja') }}</flux:select.option>
            @foreach ($options['work_types'] ?? [] as $option)
                <flux:select.option value="{{ $option['value'] }}">{{ $option['label'] }}</flux:select.option>
            @endforeach
        </x-ui.select>
    @endif

    @if (isset($slot) && trim((string) $slot) !== '')
        <div class="col-span-full border-t border-sanmal-border pt-3">
            {{ $slot }}
        </div>
    @endif
</div>
