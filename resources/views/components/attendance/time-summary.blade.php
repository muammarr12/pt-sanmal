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
])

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
