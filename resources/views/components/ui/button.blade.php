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

    $buttonClasses = [
        'sanmal-button-primary' => $variant === 'primary',
        'sanmal-button-secondary' => in_array($variant, ['outline', 'secondary'], true) && $attributes->get('color') === null,
        'sanmal-button-danger' => $variant === 'danger' && $attributes->get('color') === null,
        'sanmal-button-ghost' => $variant === 'ghost',
        'min-h-11 min-w-11' => $square,
        // Default action buttons meet a 38px target; call-site min-h-* utilities still win.
        'sanmal-button-default' => $size === 'sm' && ! $square,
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
