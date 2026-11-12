@props([
    'label',
    'value',
    'href',
    'icon' => null,
])

<x-ui.card :href="$href" padding="p-4 sm:p-5" class="group hover:-translate-y-1 transition-all duration-200">
    <div class="flex items-center gap-3.5">
        @if ($icon)
            <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-sanmal-surface-inset text-sanmal-brand-blue group-hover:bg-sanmal-brand-blue group-hover:text-white transition-colors duration-200">
                <flux:icon :name="$icon" class="size-5" />
            </span>
        @endif

        <div class="min-w-0 flex-1">
            <p class="text-xs sm:text-sm font-medium leading-5 text-[var(--sanmal-text-secondary)]">{{ $label }}</p>
            <p class="mt-1 text-2xl sm:text-3xl font-bold tracking-tight sanmal-numeric text-[var(--sanmal-text-primary)]">
                {{ number_format($value) }}
            </p>
        </div>

        <div class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-sanmal-surface-secondary text-sanmal-text-muted group-hover:bg-sanmal-brand-blue/10 group-hover:text-sanmal-brand-blue transition-colors">
            <flux:icon name="chevron-right" class="size-4 shrink-0 transition-transform motion-reduce:transition-none group-hover:translate-x-0.5" />
        </div>
    </div>
</x-ui.card>
