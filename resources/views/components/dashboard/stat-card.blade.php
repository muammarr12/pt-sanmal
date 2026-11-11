@props([
    'label',
    'value',
    'icon',
])

<x-ui.card padding="p-5">
    <div class="flex flex-col items-center gap-2 text-center">
        <flux:icon :name="$icon" class="size-5 text-sanmal-text-muted" />
        <flux:text>{{ $label }}</flux:text>
    </div>

    <p class="mt-3 text-center text-3xl font-semibold sanmal-numeric text-sanmal-text-primary">
        {{ number_format($value) }}
    </p>
</x-ui.card>
