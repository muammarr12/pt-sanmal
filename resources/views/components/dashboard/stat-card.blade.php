@props([
    'label',
    'value',
    'icon',
])

<x-ui.card padding="p-5 sm:p-6" class="relative overflow-hidden group hover:-translate-y-1 transition-all duration-200">
    <div class="flex items-center justify-between gap-3">
        <flux:text class="text-xs sm:text-sm font-medium tracking-tight text-sanmal-text-secondary">{{ $label }}</flux:text>
        <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-sanmal-surface-secondary text-sanmal-brand-blue group-hover:scale-110 transition-transform">
            <flux:icon :name="$icon" class="size-5" />
        </div>
    </div>

    <p class="mt-3 text-3xl sm:text-4xl font-bold tracking-tight sanmal-numeric text-sanmal-text-primary">
        {{ number_format($value) }}
    </p>
</x-ui.card>
