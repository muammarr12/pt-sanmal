@props(['clockInTime' => null, 'clockOutTime' => null, 'workedMinutes' => null])

<div class="grid grid-cols-3 gap-2 sm:gap-3">
    <div class="flex min-w-0 flex-col items-center gap-1.5 rounded-2xl bg-sanmal-surface-card p-3 text-center text-[var(--sanmal-text-primary)] shadow-[var(--shadow-sanmal-card)] sm:p-4 dark:border dark:border-sanmal-border-dark/40 dark:bg-sanmal-surface-card-dark">
        <flux:icon name="arrow-right-start-on-rectangle" variant="outline" class="size-4 text-[var(--sanmal-text-muted)]" />
        <flux:text class="text-xs text-[var(--sanmal-text-secondary)]">{{ __('Masuk') }}</flux:text>
        <p class="sanmal-numeric whitespace-nowrap text-xl font-semibold leading-tight tracking-tight text-[var(--sanmal-text-primary)] sm:text-3xl">
            {{ $clockInTime ?? '—' }}
        </p>
    </div>

    <div class="flex min-w-0 flex-col items-center gap-1.5 rounded-2xl bg-sanmal-surface-card p-3 text-center text-[var(--sanmal-text-primary)] shadow-[var(--shadow-sanmal-card)] sm:p-4 dark:border dark:border-sanmal-border-dark/40 dark:bg-sanmal-surface-card-dark">
        <flux:icon name="arrow-left-start-on-rectangle" variant="outline" class="size-4 text-[var(--sanmal-text-muted)]" />
        <flux:text class="text-xs text-[var(--sanmal-text-secondary)]">{{ __('Pulang') }}</flux:text>
        <p class="sanmal-numeric whitespace-nowrap text-xl font-semibold leading-tight tracking-tight text-[var(--sanmal-text-primary)] sm:text-3xl">
            {{ $clockOutTime ?? '—' }}
        </p>
    </div>

    <div class="flex min-w-0 flex-col items-center gap-1.5 rounded-2xl bg-sanmal-surface-card p-3 text-center text-[var(--sanmal-text-primary)] shadow-[var(--shadow-sanmal-card)] sm:p-4 dark:border dark:border-sanmal-border-dark/40 dark:bg-sanmal-surface-card-dark">
        <flux:icon name="clock" variant="outline" class="size-4 text-[var(--sanmal-text-muted)]" />
        <flux:text class="text-xs text-[var(--sanmal-text-secondary)]">{{ __('Total kerja') }}</flux:text>
        <p class="sanmal-numeric whitespace-nowrap text-xl font-semibold leading-tight tracking-tight text-[var(--sanmal-text-primary)] sm:text-3xl">
            @if ($workedMinutes !== null)
                {{ intdiv($workedMinutes, 60) }}j {{ $workedMinutes % 60 }}m
            @else
                —
            @endif
        </p>
    </div>
</div>

