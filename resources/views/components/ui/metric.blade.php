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
    <div class="sanmal-metric-label flex min-h-8 min-w-0 items-center gap-1 text-xs leading-4 text-sanmal-text-muted sm:min-h-0 sm:gap-2 sm:whitespace-nowrap sm:text-sm sm:leading-tight">
        @if ($icon !== null)
            <flux:icon name="{{ $icon }}" class="hidden size-4 shrink-0 sm:block" />
        @endif
        {{ $label }}
    </div>

    <p class="sanmal-metric-value mt-1.5 text-[1.375rem] leading-7 font-semibold sanmal-numeric sm:mt-2 sm:text-2xl">{!! trim((string) $slot) !== '' ? $slot : e($value) !!}</p>

    @if ($hint !== null)
        <p class="mt-1 text-[11px] leading-4 text-sanmal-text-muted sm:text-xs">{{ $hint }}</p>
    @endif
</x-ui.card>
