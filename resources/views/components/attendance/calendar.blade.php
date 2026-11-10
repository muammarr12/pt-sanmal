@props([
    'weekDays' => [],
    'monthDays' => [],
    'selectedDate',
    'selectedMonthLabel',
    'calendarMonthLabel',
    'todayDate',
    'showMonthlyCalendar' => false,
    'interaction' => 'livewire',
    'prototype' => false,
])

@if ($prototype)
    @php
        $initialIndicators = collect($weekDays)
            ->mapWithKeys(fn (array $day) => [$day['date'] => $day['indicator'] ?? null])
            ->all();
    @endphp

    <div x-data="{ useFlatpickrPrototype: true }" class="attendance-date-picker__prototype w-full">
        <div class="mb-2 flex justify-end">
            <button
                type="button"
                x-show="useFlatpickrPrototype"
                x-ref="legacyFallbackButton"
                x-on:click="useFlatpickrPrototype = false; $dispatch('attendance-calendar-fallback'); $nextTick(() => $refs.flatpickrPrototypeButton?.focus())"
                class="min-h-9 rounded-lg px-3 text-xs font-medium text-[var(--sanmal-text-secondary)] transition hover:bg-sanmal-surface-secondary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sanmal-brand-blue"
            >
                {{ __('Gunakan kalender lama') }}
            </button>
            <button
                type="button"
                x-cloak
                x-show="!useFlatpickrPrototype"
                x-ref="flatpickrPrototypeButton"
                x-on:click="useFlatpickrPrototype = true; $nextTick(() => $refs.legacyFallbackButton?.focus())"
                class="min-h-9 rounded-lg px-3 text-xs font-medium text-[var(--sanmal-text-secondary)] transition hover:bg-sanmal-surface-secondary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sanmal-brand-blue"
            >
                {{ __('Coba kalender Flatpickr') }}
            </button>
        </div>

        <div x-show="useFlatpickrPrototype" x-cloak>
            <div
                wire:ignore
                x-data="attendanceDatePicker({
                    selectedDate: @js($selectedDate),
                    todayDate: @js($todayDate),
                    indicators: @js($initialIndicators),
                    onSelect: (date) => $wire.selectCalendarDate(date),
                    onMonthChange: (month) => $wire.calendarIndicatorsForMonth(month),
                })"
                x-init="bindLivewire($wire)"
                x-on:attendance-calendar-fallback.window="close(false)"
                class="mx-auto w-full max-w-4xl min-w-0 rounded-2xl bg-sanmal-surface-card p-3 text-[var(--sanmal-text-primary)] shadow-sm"
            >
                <div class="mb-2 flex items-center justify-between gap-2">
                    <div class="flex min-w-0 items-center">
                        <input x-ref="input" type="text" tabindex="-1" aria-hidden="true" class="sr-only">
                        <button
                            type="button"
                            x-on:click="open()"
                            class="attendance-date-picker__trigger group inline-flex min-h-9 min-w-0 items-center gap-2 rounded-lg px-2 -ml-2 text-left transition hover:bg-sanmal-surface-secondary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sanmal-brand-blue"
                        >
                            <span data-month-label class="truncate text-sm font-semibold" x-text="monthLabel"></span>
                            <flux:icon name="calendar-days" variant="outline" class="size-4 shrink-0 text-[var(--sanmal-text-secondary)] transition group-hover:text-[var(--sanmal-text-primary)]" />
                        </button>
                    </div>

                    <div class="flex shrink-0 items-center gap-0.5">
                        <button
                            type="button"
                            x-on:click="selectDate(todayDate)"
                            class="min-h-9 rounded-lg px-2 text-xs font-medium text-[var(--sanmal-text-secondary)] transition hover:bg-sanmal-surface-secondary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sanmal-brand-blue"
                        >
                            {{ __('Hari ini') }}
                        </button>
                    </div>
                </div>

                <div class="mx-auto grid max-w-3xl grid-cols-[2rem_repeat(7,minmax(0,1fr))_2rem] items-center gap-1 text-center sm:gap-1.5">
                    <button
                        type="button"
                        x-on:click="shiftWeek(-1)"
                        x-bind:disabled="!canShiftWeek(-1)"
                        aria-label="{{ __('Minggu sebelumnya') }}"
                        class="flex size-8 items-center justify-center rounded-lg text-[var(--sanmal-text-secondary)] transition hover:bg-sanmal-surface-secondary hover:text-[var(--sanmal-text-primary)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sanmal-brand-blue disabled:cursor-not-allowed disabled:opacity-40"
                    >
                        <flux:icon name="chevron-left" variant="micro" />
                    </button>
                    <template x-for="day in weekDays" x-bind:key="day.date">
                        <button
                            type="button"
                            x-on:click="selectDate(day.date)"
                            x-bind:aria-pressed="(selectedDate === day.date).toString()"
                            x-bind:disabled="day.disabled"
                            x-bind:class="{
                                'bg-[#0E3B6B] text-white': selectedDate === day.date,
                                'text-[var(--sanmal-text-secondary)] hover:bg-sanmal-surface-secondary': selectedDate !== day.date && !day.disabled,
                                'ring-1 ring-[#0E3B6B]': day.today && selectedDate !== day.date,
                                'cursor-not-allowed opacity-40': day.disabled
                            }"
                            class="flex min-h-12 min-w-0 flex-col items-center justify-center gap-1 rounded-xl px-0.5 py-2 text-sm transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sanmal-brand-blue"
                        >
                            <span
                                x-bind:class="selectedDate === day.date ? 'opacity-85' : 'text-[var(--sanmal-text-muted)]'"
                                class="text-xs"
                                x-text="day.label"
                            ></span>
                            <span class="text-base font-semibold tabular-nums" x-text="day.day"></span>
                            <span
                                x-show="day.indicator"
                                x-bind:class="`attendance-date-picker__week-marker is-${day.indicator}`"
                                aria-hidden="true"
                            ></span>
                            <span class="sr-only" x-text="day.statusLabel"></span>
                        </button>
                    </template>
                    <button
                        type="button"
                        x-on:click="shiftWeek(1)"
                        x-bind:disabled="!canShiftWeek(1)"
                        aria-label="{{ __('Minggu berikutnya') }}"
                        class="flex size-8 items-center justify-center rounded-lg text-[var(--sanmal-text-secondary)] transition hover:bg-sanmal-surface-secondary hover:text-[var(--sanmal-text-primary)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sanmal-brand-blue disabled:cursor-not-allowed disabled:opacity-40"
                    >
                        <flux:icon name="chevron-right" variant="micro" />
                    </button>
                </div>

                <div class="mt-2 min-h-5 text-center" aria-live="polite">
                    <p x-show="loadingIndicators" x-cloak class="text-xs text-[var(--sanmal-text-muted)]">
                        {{ __('Memuat indikator absensi…') }}
                    </p>
                    <p x-show="indicatorLoadError" x-cloak role="alert" class="text-xs text-[var(--sanmal-warning-text)]">
                        {{ __('Indikator kalender tidak dapat dimuat. Pemilihan tanggal tetap tersedia.') }}
                    </p>
                </div>
            </div>
        </div>

        <div x-show="!useFlatpickrPrototype" x-cloak>
@endif
<div class="mx-auto w-full max-w-4xl min-w-0 {{ $interaction === 'alpine' ? 'bg-transparent p-0 shadow-none' : 'rounded-2xl bg-sanmal-surface-card p-3 text-[var(--sanmal-text-primary)] shadow-sm  ' }}">
    <div class="mb-2 flex items-center justify-between gap-2">
        <div class="flex min-w-0 items-center">
            @if ($interaction === 'livewire')
                <button
                    type="button"
                    data-calendar-month-trigger
                    wire:click="openMonthlyCalendar"
                    aria-label="{{ __('Buka kalender bulan :month', ['month' => $selectedMonthLabel]) }}"
                    aria-haspopup="dialog"
                    aria-expanded="{{ $showMonthlyCalendar ? 'true' : 'false' }}"
                    aria-controls="attendance-month-calendar-dialog"
                    class="group inline-flex min-h-9 min-w-0 items-center gap-2 rounded-lg px-2 -ml-2 text-left transition hover:bg-sanmal-surface-secondary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sanmal-brand-blue"
                >
                    <flux:heading size="sm">{{ $selectedMonthLabel }}</flux:heading>
                    <flux:icon name="calendar-days" variant="outline" class="size-4 shrink-0 text-[var(--sanmal-text-secondary)] transition group-hover:text-[var(--sanmal-text-primary)]" />
                </button>
            @else
                <flux:heading size="sm">{{ $selectedMonthLabel }}</flux:heading>
            @endif
        </div>
        <div class="flex shrink-0 items-center gap-0.5">
            @if ($interaction === 'livewire')
                <x-ui.button size="sm" variant="ghost" wire:click="selectDate('{{ $todayDate }}')">{{ __('Hari ini') }}</x-ui.button>
            @else
                <button type="button" x-on:click="$dispatch('admin-calendar-week', { direction: -1 })" aria-label="{{ __('Minggu sebelumnya') }}" class="flex size-8 items-center justify-center rounded-lg text-[var(--sanmal-text-secondary)] hover:bg-sanmal-surface-secondary"><flux:icon name="chevron-left" variant="micro" /></button>
                <button type="button" x-on:click="$dispatch('admin-calendar-week', { direction: 1 })" aria-label="{{ __('Minggu berikutnya') }}" class="flex size-8 items-center justify-center rounded-lg text-[var(--sanmal-text-secondary)] hover:bg-sanmal-surface-secondary"><flux:icon name="chevron-right" variant="micro" /></button>
                <button type="button" x-on:click="$dispatch('admin-calendar-select', { date: '{{ $todayDate }}' })" class="rounded-lg px-2 py-1.5 text-xs font-medium text-[var(--sanmal-text-secondary)] hover:bg-sanmal-surface-secondary">{{ __('Hari ini') }}</button>
            @endif
            @isset($actions)
                {{ $actions }}
            @endisset
        </div>
    </div>
    <div
        @if ($interaction === 'livewire')
            data-calendar-week-strip="employee"
            class="mx-auto grid w-full max-w-3xl grid-cols-[2rem_repeat(7,minmax(0,1fr))_2rem] items-center gap-1 text-center sm:gap-1.5"
        @else
            class="mx-auto grid max-w-3xl grid-cols-7 gap-1 text-center sm:gap-1.5"
        @endif
    >
        @if ($interaction === 'livewire')
            <button
                type="button"
                data-calendar-week-previous
                wire:click="shiftWeek(-1)"
                aria-label="{{ __('Minggu sebelumnya') }}"
                class="flex size-8 items-center justify-center rounded-lg text-[var(--sanmal-text-secondary)] transition hover:bg-sanmal-surface-secondary hover:text-[var(--sanmal-text-primary)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sanmal-brand-blue"
            >
                <flux:icon name="chevron-left" variant="micro" />
            </button>
        @endif
        @foreach ($weekDays as $day)
            <button
                type="button"
                @if ($interaction === 'livewire')
                    wire:key="attendance-week-day-{{ $day['date'] }}"
                    wire:click="selectDate('{{ $day['date'] }}')"
                    @disabled($day['date'] > $todayDate)
                @else
                    x-on:click="$dispatch('admin-calendar-select', { date: '{{ $day['date'] }}' })"
                @endif
                aria-pressed="{{ $selectedDate === $day['date'] ? 'true' : 'false' }}"
                class="flex min-h-12 min-w-0 flex-col items-center justify-center gap-1 rounded-xl px-0.5 py-2 text-sm transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sanmal-brand-blue {{ $selectedDate === $day['date'] ? 'bg-[#0E3B6B] text-white' : 'text-[var(--sanmal-text-secondary)] hover:bg-sanmal-surface-secondary ' }} {{ $day['today'] && $selectedDate !== $day['date'] ? 'ring-1 ring-[#0E3B6B]' : '' }} {{ $interaction === 'livewire' && $day['date'] > $todayDate ? 'cursor-not-allowed opacity-40' : '' }}"
            >
                <span class="text-xs {{ $selectedDate === $day['date'] ? 'opacity-85' : 'text-[var(--sanmal-text-muted)]' }}">{{ $day['label'] }}</span>
                <span class="text-base font-semibold tabular-nums">{{ $day['day'] }}</span>
                <x-attendance.calendar-indicator :status="$day['indicator'] ?? null" />
            </button>
        @endforeach
        @if ($interaction === 'livewire')
            <button
                type="button"
                data-calendar-week-next
                wire:click="shiftWeek(1)"
                aria-label="{{ __('Minggu berikutnya') }}"
                @disabled(\\Illuminate\\Support\\Carbon::parse($selectedDate)->addWeek()->startOfWeek(\\Illuminate\\Support\\Carbon::MONDAY)->toDateString() > $todayDate)
                class="flex size-8 items-center justify-center rounded-lg text-[var(--sanmal-text-secondary)] transition hover:bg-sanmal-surface-secondary hover:text-[var(--sanmal-text-primary)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sanmal-brand-blue disabled:cursor-not-allowed disabled:opacity-40"
            >
                <flux:icon name="chevron-right" variant="micro" />
            </button>
        @endif
    </div>
</div>

@if ($showMonthlyCalendar)
    <div
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4"
        role="presentation"
        wire:click.self="closeMonthlyCalendar"
        x-on:keydown.escape.window="$wire.closeMonthlyCalendar()"
    >
        <section id="attendance-month-calendar-dialog" role="dialog" aria-modal="true" aria-labelledby="attendance-month-calendar-title" class="w-full max-w-md rounded-2xl bg-sanmal-surface-card p-4 text-[var(--sanmal-text-primary)] shadow-2xl  sm:p-5">
            <div class="mb-4 flex items-center justify-between gap-3">
                <flux:heading id="attendance-month-calendar-title" size="lg">{{ $calendarMonthLabel }}</flux:heading>
                <div class="flex items-center gap-1">
                    <x-ui.button size="sm" variant="ghost" icon="chevron-left" wire:click="shiftCalendarMonth(-1)" aria-label="{{ __('Bulan sebelumnya') }}" />
                    <x-ui.button size="sm" variant="ghost" icon="chevron-right" wire:click="shiftCalendarMonth(1)" aria-label="{{ __('Bulan berikutnya') }}" />
                    <x-ui.button size="sm" variant="ghost" icon="x-mark" wire:click="closeMonthlyCalendar" aria-label="{{ __('Tutup kalender bulanan') }}" />
                </div>
            </div>
            <div class="grid grid-cols-7 gap-1 text-center">
                @foreach ([__('Sen'), __('Sel'), __('Rab'), __('Kam'), __('Jum'), __('Sab'), __('Min')] as $weekday)
                    <span class="py-2 text-xs font-medium text-[var(--sanmal-text-muted)]">{{ $weekday }}</span>
                @endforeach
                @foreach ($monthDays as $day)
                    <button
                        type="button"
                        wire:key="attendance-month-day-{{ $day['date'] }}"
                        wire:click="selectCalendarDate('{{ $day['date'] }}')"
                        aria-pressed="{{ $selectedDate === $day['date'] ? 'true' : 'false' }}"
                        class="flex min-h-11 flex-col items-center justify-center gap-0.5 rounded-lg text-sm transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sanmal-brand-blue {{ $selectedDate === $day['date'] ? 'bg-[#0E3B6B] font-semibold text-white' : ($day['inMonth'] ? 'text-[var(--sanmal-text-primary)] hover:bg-sanmal-surface-secondary ' : 'text-[var(--sanmal-text-muted)] hover:bg-sanmal-surface-secondary ') }} {{ $day['today'] && $selectedDate !== $day['date'] ? 'ring-1 ring-[#0E3B6B]' : '' }}"
                    >
                        <span class="tabular-nums">{{ $day['day'] }}</span>
                        <x-attendance.calendar-indicator :status="$day['indicator']" />
                    </button>
                @endforeach
            </div>
        </section>
    </div>
@endif
@if ($prototype)
        </div>
    </div>
@endif
