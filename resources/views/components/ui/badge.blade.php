@props([
    'color' => 'zinc',
    'size' => null,
    'icon' => null,
    'wrap' => false,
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
    $sizeClasses = [
        'sanmal-badge-sm' => $size === 'sm',
        'sanmal-badge-lg' => $size === 'lg',
    ];
@endphp

<flux:badge :color="$fluxColor" :size="$size" {{ $attributes->class(['max-w-full', 'sanmal-badge-dialect', 'whitespace-normal' => $wrap, ...array_keys(array_filter($sizeClasses)), ...array_keys(array_filter($semanticBadgeClasses))]) }}>
    @if ($icon)
        <flux:icon :name="$icon" class="mr-1 inline size-3 shrink-0 align-[-0.125em]" aria-hidden="true" />
    @endif
    {{ $slot }}
</flux:badge>
