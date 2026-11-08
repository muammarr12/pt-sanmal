@props([
    'padding' => 'p-4 sm:p-5',
])

<x-ui.card :padding="$padding" {{ $attributes->class(['min-w-0']) }}>
    {{ $slot }}
</x-ui.card>
