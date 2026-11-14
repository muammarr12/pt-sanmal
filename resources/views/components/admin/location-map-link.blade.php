@props([
    'address' => null,
    'googleMapsUrl' => null,
    'latitude' => null,
    'longitude' => null,
    'textClass' => null,
])

@php
    $hasCoordinates = filled($latitude) && filled($longitude);
    $destinationUrl = filled($googleMapsUrl)
        ? $googleMapsUrl
        : ($hasCoordinates
            ? 'https://www.google.com/maps/search/?'.http_build_query([
                'api' => 1,
                'query' => number_format((float) $latitude, 6, '.', '').','.number_format((float) $longitude, 6, '.', ''),
            ])
            : null);
@endphp

@if (filled($address))
    @if ($destinationUrl)
        <a
            href="{{ $destinationUrl }}"
            target="_blank"
            rel="noopener noreferrer"
            aria-label="{{ __('Buka :address di Google Maps (tab baru)', ['address' => $address]) }}"
            title="{{ __('Buka di Google Maps') }}"
            {{ $attributes->class('group inline-flex max-w-full items-start gap-1.5 break-words text-inherit underline decoration-dotted underline-offset-4 transition-colors hover:text-sanmal-brand-blue focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)]') }}
        >
            <span @class(['min-w-0', $textClass])>{{ $address }}</span>
            <flux:icon name="arrow-up-right" variant="micro" class="mt-0.5 shrink-0 opacity-70" />
        </a>
    @else
        <span {{ $attributes->class(['min-w-0', $textClass]) }}>{{ $address }}</span>
    @endif
@else
    <span {{ $attributes }}>{{ __('Alamat belum diisi') }}</span>
@endif
