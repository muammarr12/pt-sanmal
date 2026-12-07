@props([
    'weekDays' => [],
    'monthDays' => [],
    'selectedDate',
    'selectedMonthLabel',
    'calendarMonthLabel',
    'todayDate',
    'showMonthlyCalendar' => false,
    'interaction' => 'livewire',
])

<div class="mx-auto w-full {{ $interaction === 'livewire' ? 'max-w-none' : 'max-w-4xl' }} min-w-0 {{ $interaction === 'alpine' ? 'bg-transparent p-0 shadow-none' : 'border border-sanmal-border dark:border-sanmal-border-dark rounded-lg bg-sanmal-surface-card p-3.5 text-[var(--sanmal-text-primary)] shadow-[var(--shadow-sanmal-card)] dark:shadow-none sm:px-6 md:px-8' }}">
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
                <button type="button" x-on:click="$dispatch('admin-calendar-week', { direction: -1 })" aria-label="{{ __('Minggu sebelumnya') }}" class="flex size-11 cursor-pointer items-center justify-center rounded-lg text-[var(--sanmal-text-secondary)] hover:bg-sanmal-surface-secondary md:size-9"><flux:icon name="chevron-left" variant="micro" /></button>
                <button type="button" x-on:click="$dispatch('admin-calendar-week', { direction: 1 })" aria-label="{{ __('Minggu berikutnya') }}" class="flex size-11 cursor-pointer items-center justify-center rounded-lg text-[var(--sanmal-text-secondary)] hover:bg-sanmal-surface-secondary md:size-9"><flux:icon name="chevron-right" variant="micro" /></button>
                <button type="button" x-on:click="$dispatch('admin-calendar-select', { date: '{{ $todayDate }}' })" class="min-h-11 cursor-pointer rounded-lg px-2.5 py-1.5 text-xs font-medium text-[var(--sanmal-text-secondary)] hover:bg-sanmal-surface-secondary md:min-h-9">{{ __('Hari ini') }}</button>
            @endif
            @isset($actions)
                {{ $actions }}
            @endisset
        </div>
    </div>
    <div
        @if ($interaction === 'livewire')
            data-calendar-week-strip="employee"
            class="mx-auto grid w-full max-w-3xl grid-cols-[1.5rem_repeat(7,minmax(0,1fr))_1.5rem] items-center gap-0.5 text-center sm:grid-cols-[2rem_repeat(7,minmax(0,1fr))_2rem] sm:gap-1.5"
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
                class="flex h-11 w-6 items-center justify-center rounded-lg text-[var(--sanmal-text-secondary)] transition hover:bg-sanmal-surface-secondary hover:text-[var(--sanmal-text-primary)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sanmal-brand-blue sm:size-8"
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
                @else
                    x-on:click="$dispatch('admin-calendar-select', { date: '{{ $day['date'] }}' })"
                @endif
                aria-pressed="{{ $selectedDate === $day['date'] ? 'true' : 'false' }}"
                class="attendance-calendar__week-day flex min-h-12 min-w-0 flex-col items-center justify-center gap-1 rounded-xl px-0.5 py-2 text-sm transition {{ $selectedDate === $day['date'] ? 'is-selected' : '' }} {{ ($day['today'] ?? false) ? 'is-today' : '' }}"
            >
                <span class="attendance-calendar__week-day-label text-xs {{ $selectedDate === $day['date'] ? 'is-selected' : '' }}">{{ $day['label'] }}</span>
                <span class="text-base font-semibold sanmal-numeric">{{ $day['day'] }}</span>
                <x-attendance.calendar-indicator :status="$day['indicator'] ?? null" />
            </button>
        @endforeach
        @if ($interaction === 'livewire')
            <button
                type="button"
                data-calendar-week-next
                wire:click="shiftWeek(1)"
                aria-label="{{ __('Minggu berikutnya') }}"
                class="flex h-11 w-6 items-center justify-center rounded-lg text-[var(--sanmal-text-secondary)] transition hover:bg-sanmal-surface-secondary hover:text-[var(--sanmal-text-primary)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sanmal-brand-blue disabled:cursor-not-allowed disabled:opacity-40 sm:size-8"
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
        <section id="attendance-month-calendar-dialog" role="dialog" aria-modal="true" aria-labelledby="attendance-month-calendar-title"            class="w-full max-w-md rounded-xl bg-sanmal-surface-card p-4 text-[var(--sanmal-text-primary)] shadow-2xl sm:p-5">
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
                        class="attendance-calendar__month-day flex min-h-11 flex-col items-center justify-center gap-0.5 rounded-lg text-sm transition {{ $selectedDate === $day['date'] ? 'is-selected font-semibold' : '' }} {{ ! ($day['inMonth'] ?? true) ? 'is-outside-month' : '' }} {{ ($day['today'] ?? false) ? 'is-today' : '' }}"
                    >
                        <span class="sanmal-numeric">{{ $day['day'] }}</span>
                        <x-attendance.calendar-indicator :status="$day['indicator']" />
                    </button>
                @endforeach
            </div>
        </section>
    </div>
@endif
