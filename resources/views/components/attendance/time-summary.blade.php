@props([
    'clockInTime' => null,
    'clockOutTime' => null,
    'workedMinutes' => null,
    'clockInLabel' => __('Masuk'),
    'clockOutLabel' => __('Pulang'),
    'workedLabel' => __('Total kerja'),
    'clockInCaption' => null,
    'clockOutCaption' => null,
    'workedCaption' => null,
    'clockInDatetime' => null,
    'clockOutDatetime' => null,
    'showDuration' => true,
    'embedded' => false,
    'liveDurationBinding' => false,
])

@if ($embedded)
    @php
        $formattedWorked = $workedMinutes !== null
            ? intdiv($workedMinutes, 60).'j '.str_pad((string) ($workedMinutes % 60), 2, '0', STR_PAD_LEFT).'m'
            : '—';
    @endphp
    <div class="grid overflow-hidden rounded-xl border border-sanmal-border bg-sanmal-surface-primary dark:border-sanmal-border-dark dark:bg-sanmal-surface-secondary-dark {{ $showDuration ? 'grid-cols-3 divide-x divide-sanmal-border dark:divide-sanmal-border-dark' : 'grid-cols-2 divide-x divide-sanmal-border dark:divide-sanmal-border-dark' }}">
        <div class="flex min-w-0 flex-col gap-1 px-2.5 py-3 sm:px-4 sm:py-3.5">
            <div class="flex items-center gap-1.5 text-xs font-medium leading-tight text-[var(--sanmal-text-secondary)]">
                <flux:icon name="arrow-right-start-on-rectangle" variant="outline" class="hidden size-3.5 shrink-0 text-[var(--sanmal-text-muted)] sm:block" aria-hidden="true" />
                <span>{{ $clockInLabel }}</span>
            </div>
            <p class="sanmal-numeric whitespace-nowrap text-lg font-semibold leading-tight tracking-tight text-[var(--sanmal-text-primary)] sm:text-2xl">
                @if ($clockInDatetime && $clockInTime !== null)
                    <time datetime="{{ $clockInDatetime }}">{{ $clockInTime }}</time>
                @else
                    {{ $clockInTime ?? '—' }}
                @endif
            </p>
            @if ($clockInCaption !== null)
                <p class="text-xs leading-4 text-[var(--sanmal-text-muted)]">{{ $clockInCaption }}</p>
            @endif
        </div>

        <div class="flex min-w-0 flex-col gap-1 px-2.5 py-3 sm:px-4 sm:py-3.5">
            <div class="flex items-center gap-1.5 text-xs font-medium leading-tight text-[var(--sanmal-text-secondary)]">
                <flux:icon name="arrow-left-start-on-rectangle" variant="outline" class="hidden size-3.5 shrink-0 text-[var(--sanmal-text-muted)] sm:block" aria-hidden="true" />
                <span>{{ $clockOutLabel }}</span>
            </div>
            <p class="sanmal-numeric whitespace-nowrap text-lg font-semibold leading-tight tracking-tight text-[var(--sanmal-text-primary)] sm:text-2xl">
                @if ($clockOutDatetime && $clockOutTime !== null)
                    <time datetime="{{ $clockOutDatetime }}">{{ $clockOutTime }}</time>
                @else
                    {{ $clockOutTime ?? '—' }}
                @endif
            </p>
            @if ($clockOutCaption !== null)
                <p class="text-xs leading-4 text-[var(--sanmal-text-muted)]">{{ $clockOutCaption }}</p>
            @endif
        </div>

        @if ($showDuration)
            <div class="flex min-w-0 flex-col gap-1 px-2.5 py-3 sm:px-4 sm:py-3.5">
                <div class="flex items-center gap-1.5 text-xs font-medium leading-tight text-[var(--sanmal-text-secondary)]">
                    <flux:icon name="clock" variant="outline" class="hidden size-3.5 shrink-0 text-[var(--sanmal-text-muted)] sm:block" aria-hidden="true" />
                    <span>{{ $workedLabel }}</span>
                </div>
                <p
                    class="sanmal-numeric whitespace-nowrap text-lg font-semibold leading-tight tracking-tight text-[var(--sanmal-text-primary)] sm:text-2xl"
                    @if ($liveDurationBinding) x-text="elapsed || '{{ $formattedWorked }}'" @endif
                >
                    {{ $formattedWorked }}
                </p>
                @if ($workedCaption !== null)
                    <p class="text-xs leading-4 text-[var(--sanmal-text-muted)]">{{ $workedCaption }}</p>
                @endif
            </div>
        @endif
    </div>
@else
<div class="grid grid-cols-3 gap-3">
    <div class="flex min-w-0 flex-col items-center gap-1.5 rounded-lg border border-sanmal-border dark:border-sanmal-border-dark bg-sanmal-surface-card shadow-[var(--shadow-sanmal-card)] dark:bg-sanmal-surface-card-dark dark:shadow-none p-3 text-center text-[var(--sanmal-text-primary)] sm:p-4">
        <flux:icon name="arrow-right-start-on-rectangle" variant="outline" class="size-4 text-[var(--sanmal-text-muted)]" />
        <flux:text class="text-xs text-[var(--sanmal-text-secondary)]">{{ $clockInLabel }}</flux:text>
        <p class="sanmal-numeric whitespace-nowrap text-xl font-semibold leading-tight tracking-tight text-[var(--sanmal-text-primary)] sm:text-3xl">
            @if ($clockInDatetime && $clockInTime !== null)
                <time datetime="{{ $clockInDatetime }}">{{ $clockInTime }}</time>
            @else
                {{ $clockInTime ?? '—' }}
            @endif
        </p>
        @if ($clockInCaption !== null)
            <p class="text-xs leading-4 text-[var(--sanmal-text-muted)]">{{ $clockInCaption }}</p>
        @endif
    </div>

    <div class="flex min-w-0 flex-col items-center gap-1.5 rounded-lg border border-sanmal-border dark:border-sanmal-border-dark bg-sanmal-surface-card shadow-[var(--shadow-sanmal-card)] dark:bg-sanmal-surface-card-dark dark:shadow-none p-3 text-center text-[var(--sanmal-text-primary)] sm:p-4">
        <flux:icon name="arrow-left-start-on-rectangle" variant="outline" class="size-4 text-[var(--sanmal-text-muted)]" />
        <flux:text class="text-xs text-[var(--sanmal-text-secondary)]">{{ $clockOutLabel }}</flux:text>
        <p class="sanmal-numeric whitespace-nowrap text-xl font-semibold leading-tight tracking-tight text-[var(--sanmal-text-primary)] sm:text-3xl">
            @if ($clockOutDatetime && $clockOutTime !== null)
                <time datetime="{{ $clockOutDatetime }}">{{ $clockOutTime }}</time>
            @else
                {{ $clockOutTime ?? '—' }}
            @endif
        </p>
        @if ($clockOutCaption !== null)
            <p class="text-xs leading-4 text-[var(--sanmal-text-muted)]">{{ $clockOutCaption }}</p>
        @endif
    </div>

    @if ($showDuration)
        <div class="flex min-w-0 flex-col items-center gap-1.5 rounded-lg border border-sanmal-border dark:border-sanmal-border-dark bg-sanmal-surface-card shadow-[var(--shadow-sanmal-card)] dark:bg-sanmal-surface-card-dark dark:shadow-none p-3 text-center text-[var(--sanmal-text-primary)] sm:p-4">
            <flux:icon name="clock" variant="outline" class="size-4 text-[var(--sanmal-text-muted)]" />
            <flux:text class="text-xs text-[var(--sanmal-text-secondary)]">{{ $workedLabel }}</flux:text>
            <p class="sanmal-numeric whitespace-nowrap text-xl font-semibold leading-tight tracking-tight text-[var(--sanmal-text-primary)] sm:text-3xl">
                @if ($workedMinutes !== null)
                    {{ intdiv($workedMinutes, 60) }}j {{ $workedMinutes % 60 }}m
                @else
                    —
                @endif
            </p>
            @if ($workedCaption !== null)
                <p class="text-xs leading-4 text-[var(--sanmal-text-muted)]">{{ $workedCaption }}</p>
            @endif
        </div>
    @endif
</div>
@endif
