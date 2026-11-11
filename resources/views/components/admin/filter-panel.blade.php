@props([
    'padding' => 'px-4 py-2.5 sm:px-5 sm:py-3',
    'collapsible' => false,
    'title' => __('Filter'),
    'summary' => null,
    'open' => null,
])

@php
    $alpineOpen = $open === null
        ? "window.matchMedia('(min-width: 768px)').matches"
        : ($open ? 'true' : 'false');
@endphp

@if ($collapsible)
    <x-ui.card :padding="$padding" {{ $attributes->class(['min-w-0']) }}>
        <div x-data="{ open: {{ $alpineOpen }} }" x-id="['admin-filter-panel']">
            <div class="flex items-center justify-between gap-3">
                <div class="flex min-w-0 items-center gap-2">
                    <h3 class="text-sm font-semibold text-[var(--sanmal-text-primary)]">{{ $title }}</h3>
                    @if (filled($summary))
                        <span class="rounded-full bg-sanmal-surface-secondary px-2 py-0.5 text-xs text-[var(--sanmal-text-secondary)]">{{ $summary }}</span>
                    @endif
                </div>
                <x-ui.button
                    variant="ghost"
                    square
                    class="!min-h-10 !min-w-10"
                    aria-label="{{ __('Tampilkan filter') }}"
                    x-bind:aria-label="open ? '{{ __('Sembunyikan filter') }}' : '{{ __('Tampilkan filter') }}'"
                    x-bind:aria-expanded="open.toString()"
                    x-bind:aria-controls="$id('admin-filter-panel')"
                    x-on:click="open = !open"
                >
                    <flux:icon.chevron-down
                        class="size-4 transition-transform duration-150"
                        x-bind:class="open ? 'rotate-180' : ''"
                    />
                </x-ui.button>
            </div>

            <div
                x-show="open"
                x-bind:id="$id('admin-filter-panel')"
                x-transition.opacity.duration.150ms
                class="mt-3"
            >
                {{ $slot }}
            </div>
        </div>
    </x-ui.card>
@else
    <x-ui.card :padding="$padding" {{ $attributes->class(['min-w-0']) }}>
        {{ $slot }}
    </x-ui.card>
@endif
