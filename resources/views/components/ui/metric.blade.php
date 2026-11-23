@props([
    'label',
    'value' => null,
    'icon' => null,
    'tone' => 'brand',
    'hint' => null,
])

@php
    $supportedTones = ['brand', 'success', 'warning', 'danger', 'info', 'neutral', 'pending'];
    $tone = in_array($tone, $supportedTones, true) ? $tone : 'brand';
@endphp

<x-ui.card
    padding="p-3 sm:p-4"
    class="sanmal-metric sanmal-metric--{{ $tone }}"
    {{ $attributes }}
>
    <div class="sanmal-metric-label flex min-h-8 min-w-0 items-center gap-2 text-sm leading-5 text-sanmal-text-muted">
        @if ($icon !== null)
            <flux:icon name="{{ $icon }}" class="size-4 shrink-0" />
        @endif
        {{ $label }}
    </div>

    <p class="sanmal-metric-value mt-1.5 text-2xl leading-8 font-semibold sanmal-numeric">{!! trim((string) $slot) !== '' ? $slot : e($value) !!}</p>

    @if ($hint !== null)
        <p class="mt-1 text-xs leading-5 text-sanmal-text-muted">{{ $hint }}</p>
    @endif
</x-ui.card>
