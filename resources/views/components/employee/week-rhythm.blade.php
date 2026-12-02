@props([
    'days' => [],
])

@if ($days !== [])
    <div aria-label="{{ __('Ritme kehadiran minggu ini') }}">
        <div class="mb-2 flex items-center justify-between gap-2">
            <span class="text-xs font-medium text-[var(--sanmal-text-muted)]">{{ __('Pekan ini (Sen–Min)') }}</span>
            <span class="text-xs text-[var(--sanmal-text-muted)]">{{ __('Pantauan 7 hari') }}</span>
        </div>

        <div class="grid grid-cols-7 gap-1.5 sm:gap-2">
            @foreach ($days as $day)
                <div
                    @class([
                        'sanmal-week-rhythm-day flex min-w-0 flex-col items-center justify-center gap-1 rounded-xl px-1 py-2 text-center',
                        'is-today' => $day['isToday'],
                        'is-future' => $day['isFuture'],
                    ])
                    title="{{ $day['dayLabel'] }} {{ $day['dayNumber'] }}: {{ $day['statusLabel'] }}"
                >
                    <span class="text-xs font-medium leading-none {{ $day['isToday'] ? 'text-[var(--sanmal-link)] font-semibold' : 'text-[var(--sanmal-text-muted)]' }}">
                        {{ $day['dayLabel'] }}
                    </span>
                    <span class="sanmal-numeric text-sm font-semibold leading-tight text-[var(--sanmal-text-primary)]">
                        {{ $day['dayNumber'] }}
                    </span>
                    <span
                        class="sanmal-week-rhythm-dot is-{{ $day['status'] }}"
                        aria-hidden="true"
                    ></span>
                    <span class="sr-only">{{ $day['dayLabel'] }} {{ $day['dayNumber'] }}: {{ $day['statusLabel'] }}</span>
                </div>
            @endforeach
        </div>
    </div>
@endif
