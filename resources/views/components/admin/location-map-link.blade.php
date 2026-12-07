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
                    class="inline-flex min-h-9 shrink-0 cursor-pointer items-center gap-1.5 rounded-md border border-sanmal-control-border bg-sanmal-surface-primary px-2.5 py-1 text-xs font-semibold text-sanmal-link shadow-xs transition-colors hover:border-sanmal-brand-blue hover:bg-sanmal-surface-secondary hover:text-sanmal-brand-blue focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)] dark:border-sanmal-control-border dark:bg-transparent dark:text-sanmal-text-primary dark:hover:bg-sanmal-surface-inset-dark"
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
