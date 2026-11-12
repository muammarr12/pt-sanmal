@props(['clockInTime' => null, 'clockOutTime' => null, 'workedMinutes' => null])

<div class="grid grid-cols-3 gap-2 sm:gap-3">
    <div class="flex flex-col items-center gap-1.5 rounded-2xl bg-gradient-to-b from-sanmal-surface-card to-sanmal-surface-secondary/40 p-3 text-center shadow-[0_2px_14px_-3px_rgba(14,59,107,0.07),0_1px_3px_rgba(0,0,0,0.04)] sm:p-4 dark:from-sanmal-surface-card-dark dark:to-sanmal-surface-secondary-dark/40 dark:shadow-[0_2px_14px_-3px_rgba(0,0,0,0.3),0_1px_3px_rgba(0,0,0,0.15)]">
        <flux:icon name="arrow-right-start-on-rectangle" variant="outline" class="size-4 text-[var(--sanmal-text-muted)]" />
        <flux:text class="text-xs text-[var(--sanmal-text-secondary)]">{{ __('Masuk') }}</flux:text>
        <p class="sanmal-numeric text-2xl font-semibold tracking-tight text-[var(--sanmal-text-primary)] sm:text-3xl">
            {{ $clockInTime ?? '—' }}
        </p>
    </div>

    <div class="flex flex-col items-center gap-1.5 rounded-2xl bg-gradient-to-b from-sanmal-surface-card to-sanmal-surface-secondary/40 p-3 text-center shadow-[0_2px_14px_-3px_rgba(14,59,107,0.07),0_1px_3px_rgba(0,0,0,0.04)] sm:p-4 dark:from-sanmal-surface-card-dark dark:to-sanmal-surface-secondary-dark/40 dark:shadow-[0_2px_14px_-3px_rgba(0,0,0,0.3),0_1px_3px_rgba(0,0,0,0.15)]">
        <flux:icon name="arrow-left-start-on-rectangle" variant="outline" class="size-4 text-[var(--sanmal-text-muted)]" />
        <flux:text class="text-xs text-[var(--sanmal-text-secondary)]">{{ __('Pulang') }}</flux:text>
        <p class="sanmal-numeric text-2xl font-semibold tracking-tight text-[var(--sanmal-text-primary)] sm:text-3xl">
            {{ $clockOutTime ?? '—' }}
        </p>
    </div>

    <div class="flex flex-col items-center gap-1.5 rounded-2xl bg-gradient-to-b from-sanmal-surface-card to-sanmal-surface-secondary/40 p-3 text-center shadow-[0_2px_14px_-3px_rgba(14,59,107,0.07),0_1px_3px_rgba(0,0,0,0.04)] sm:p-4 dark:from-sanmal-surface-card-dark dark:to-sanmal-surface-secondary-dark/40 dark:shadow-[0_2px_14px_-3px_rgba(0,0,0,0.3),0_1px_3px_rgba(0,0,0,0.15)]">
        <flux:icon name="clock" variant="outline" class="size-4 text-[var(--sanmal-text-muted)]" />
        <flux:text class="text-xs text-[var(--sanmal-text-secondary)]">{{ __('Total kerja') }}</flux:text>
        <p class="sanmal-numeric text-2xl font-semibold tracking-tight text-[var(--sanmal-text-primary)] sm:text-3xl">
            @if ($workedMinutes !== null)
                {{ intdiv($workedMinutes, 60) }}j {{ $workedMinutes % 60 }}m
            @else
                —
            @endif
        </p>
    </div>
</div>

