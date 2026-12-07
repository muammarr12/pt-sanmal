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
    // Keep SanMal's public secondary alias compatible with Flux's supported variants.
    $fluxVariant = $variant === 'secondary' ? 'outline' : $variant;
    $color = $attributes->get('color');
    $isOutlineVariant = in_array($variant, ['outline', 'secondary'], true);

    $buttonClasses = [
        'sanmal-button-primary' => $variant === 'primary' && $color === null,
        'sanmal-button-secondary' => $isOutlineVariant && $color === null,
        'sanmal-button-outline-danger' => $isOutlineVariant && $color === 'red',
        'sanmal-button-danger' => $variant === 'danger' && $color === null,
        'sanmal-button-ghost' => $variant === 'ghost' && $color === null,
        'sanmal-button-ghost-danger' => $variant === 'ghost' && $color === 'red',
        'min-h-11 min-w-11' => $square,
        // Shared action buttons meet the project's 44px touch-target baseline.
        'sanmal-button-default' => in_array($size, ['sm', 'base'], true) && ! $square,
    ];
@endphp

@if ($href !== null)
    <flux:button
        :href="$href"
        :variant="$fluxVariant"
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
        :variant="$fluxVariant"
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
