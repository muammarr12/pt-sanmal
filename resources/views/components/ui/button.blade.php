@props([
    'variant' => 'primary',
    'size' => 'sm',
    'type' => 'button',
    'href' => null,
    'icon' => null,
    'iconTrailing' => null,
    'disabled' => false,
    'square' => false,
])

@php
    $buttonClasses = [
        'sanmal-button-primary' => $variant === 'primary',
        'sanmal-button-secondary' => in_array($variant, ['outline', 'secondary'], true) && $attributes->get('color') === null,
        'sanmal-button-danger' => $variant === 'danger' && $attributes->get('color') === null,
        'sanmal-button-ghost' => $variant === 'ghost',
        'min-h-11 min-w-11' => $square,
    ];
@endphp

@if ($href !== null)
    <flux:button
        :href="$href"
        :variant="$variant"
        :size="$size"
        :icon="$icon"
        :icon-trailing="$iconTrailing"
        :disabled="$disabled"
        :square="$square"
        {{ $attributes->class($buttonClasses) }}
    >
        {{ $slot }}
    </flux:button>
@else
    <flux:button
        :type="$type"
        :variant="$variant"
        :size="$size"
        :icon="$icon"
        :icon-trailing="$iconTrailing"
        :disabled="$disabled"
        :square="$square"
        {{ $attributes->class($buttonClasses) }}
    >
        {{ $slot }}
    </flux:button>
@endif
