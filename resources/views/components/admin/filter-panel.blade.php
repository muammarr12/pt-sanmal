@props([
    'padding' => 'p-4 sm:p-5',
    'collapsible' => false,
    'title' => __('Filter'),
    'open' => null,
])

@php
    $alpineOpen = $open === null
        ? "window.matchMedia('(min-width: 768px)').matches"
        : ($open ? 'true' : 'false');
@endphp

@if ($collapsible)
    <x-ui.card :padding="$padding" {{ $attributes->class(['min-w-0']) }}>
        <div x-data="{ open: {{ $alpineOpen }} }">
            <div class="flex items-center justify-between gap-3">
                <h3 class="text-sm font-semibold text-[var(--sanmal-text-primary)]">{{ $title }}</h3>
                <button
                    type="button"
                    class="inline-flex min-h-9 items-center gap-1 rounded-md border border-sanmal-border px-2.5 text-xs font-medium text-[var(--sanmal-text-secondary)] transition-colors hover:bg-sanmal-surface-secondary hover:text-[var(--sanmal-text-primary)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)]"
                    x-on:click="open = !open"
                    :aria-expanded="open.toString()"
                >
                    <span x-text="open ? '{{ __('Lipat') }}' : '{{ __('Buka') }}'"></span>
                </button>
            </div>

            <div x-show="open" x-transition.opacity.duration.150ms class="mt-3">
                {{ $slot }}
            </div>
        </div>
    </x-ui.card>
@else
    <x-ui.card :padding="$padding" {{ $attributes->class(['min-w-0']) }}>
        {{ $slot }}
    </x-ui.card>
@endif