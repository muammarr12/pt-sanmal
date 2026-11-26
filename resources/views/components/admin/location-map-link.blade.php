@props([
    'address' => null,
    'googleMapsUrl' => null,
    'latitude' => null,
    'longitude' => null,
    'textClass' => null,
    'shareable' => false,
    'mapsLabel' => null,
])

@php
    $destinationUrl = \App\Services\Integrations\GoogleMapsUrlResolver::destinationUrl($googleMapsUrl, $latitude, $longitude);
    $displayText = filled($address)
        ? $address
        : ($destinationUrl !== null ? ($mapsLabel ?? __('Buka di Google Maps')) : null);
@endphp

@if ($displayText !== null)
    <span class="inline-flex max-w-full flex-wrap items-start gap-x-2 gap-y-1">
        @if ($destinationUrl)
            <a
                href="{{ $destinationUrl }}"
                target="_blank"
                rel="noopener noreferrer"
                aria-label="{{ __('Buka :address di Google Maps (tab baru)', ['address' => $displayText]) }}"
                title="{{ __('Buka di Google Maps') }}"
                {{ $attributes->class('group inline-flex max-w-full items-start gap-1.5 break-words text-inherit underline decoration-dotted underline-offset-4 transition-colors hover:text-sanmal-brand-blue focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)] dark:hover:text-[var(--color-sanmal-brand-blue-light)]') }}
            >
                <span @class(['min-w-0', $textClass])>{{ $displayText }}</span>
                <flux:icon name="arrow-up-right" variant="micro" class="mt-0.5 shrink-0 opacity-70" />
            </a>

            @if ($shareable)
                <button
                    type="button"
                    x-data="{
                        copied: false,
                        async copyLink(url) {
                            try {
                                if (navigator.clipboard?.writeText) {
                                    await navigator.clipboard.writeText(url);
                                } else {
                                    const helper = document.createElement('textarea');
                                    helper.value = url;
                                    helper.setAttribute('readonly', '');
                                    helper.style.position = 'fixed';
                                    helper.style.opacity = '0';
                                    document.body.appendChild(helper);
                                    helper.select();
                                    document.execCommand('copy');
                                    document.body.removeChild(helper);
                                }
                                this.copied = true;
                                setTimeout(() => { this.copied = false; }, 2000);
                            } catch {}
                        },
                    }"
                    x-on:click="copyLink(@js($destinationUrl))"
                    data-copy-maps-url="{{ $destinationUrl }}"
                    class="inline-flex min-h-7 shrink-0 items-center gap-1 rounded-md border border-sanmal-border bg-sanmal-surface-secondary/70 px-2 py-0.5 text-xs font-medium text-sanmal-text-secondary transition-colors hover:border-sanmal-brand-blue/40 hover:text-sanmal-brand-blue focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)] dark:border-sanmal-border-dark dark:bg-sanmal-surface-secondary-dark dark:hover:text-[var(--color-sanmal-brand-blue-light)]"
                    title="{{ __('Salin link Google Maps untuk dibagikan') }}"
                >
                    <flux:icon name="clipboard-document" variant="micro" class="size-3.5 shrink-0" />
                    <span x-show="!copied">{{ __('Salin Link') }}</span>
                    <span x-cloak x-show="copied" class="text-sanmal-success-text">{{ __('Tersalin') }}</span>
                </button>
            @endif
        @else
            <span {{ $attributes->class(['min-w-0', $textClass]) }}>{{ $displayText }}</span>
        @endif
    </span>
@else
    <span {{ $attributes }}>{{ __('Alamat belum diisi') }}</span>
@endif
