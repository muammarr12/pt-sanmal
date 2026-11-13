@props([
    'color' => 'zinc',
    'size' => null,
])

@php
    $toneColors = [
        'success' => 'green',
        'warning' => 'amber',
        'danger' => 'red',
        'info' => 'blue',
        'neutral' => 'zinc',
    ];
    $fluxColor = $toneColors[$color] ?? $color;

    $semanticBadgeClasses = [
        'sanmal-badge-success' => in_array($color, ['success', 'green', 'emerald'], true),
        'sanmal-badge-warning' => in_array($color, ['warning', 'yellow', 'amber', 'orange'], true),
        'sanmal-badge-danger' => in_array($color, ['danger', 'red', 'rose'], true),
        'sanmal-badge-info' => in_array($color, ['info', 'blue', 'sky', 'cyan'], true),
        'sanmal-badge-neutral' => in_array($color, ['neutral', 'zinc', 'gray', 'slate', 'stone'], true),
    ];
@endphp

<flux:badge :color="$fluxColor" :size="$size" {{ $attributes->class(['max-w-full', 'sanmal-badge-dialect', ...array_keys(array_filter($semanticBadgeClasses))]) }}>
    {{ $slot }}
</flux:badge>
