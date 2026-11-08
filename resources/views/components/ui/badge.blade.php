@props([
    'color' => 'zinc',
])

@php
    $semanticBadgeClasses = [
        'sanmal-badge-success' => in_array($color, ['green', 'emerald'], true),
        'sanmal-badge-warning' => in_array($color, ['yellow', 'amber', 'orange'], true),
        'sanmal-badge-danger' => in_array($color, ['red', 'rose'], true),
        'sanmal-badge-info' => in_array($color, ['blue', 'sky', 'cyan'], true),
        'sanmal-badge-neutral' => in_array($color, ['zinc', 'gray', 'slate', 'neutral', 'stone'], true),
    ];
@endphp

<flux:badge :color="$color" {{ $attributes->class(['max-w-full', 'sanmal-badge-dialect', ...array_keys(array_filter($semanticBadgeClasses))]) }}>
    {{ $slot }}
</flux:badge>
