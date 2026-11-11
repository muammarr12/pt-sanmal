@props([
    'padding' => 'p-4 md:p-5',
    'collapsible' => false,
    'title' => __('Filter'),
    'summary' => null,
    'open' => null,
])

@php
    $desktopOpen = $open === null ? 'true' : ($open ? 'true' : 'false');
@endphp

@if ($collapsible)
    <x-ui.card :padding="$padding" {{ $attributes->class(['min-w-0']) }}>
        <div
            x-data="{
                isDesktop: window.matchMedia('(min-width: 768px)').matches,
                open: window.matchMedia('(min-width: 768px)').matches && {{ $desktopOpen }},
            }"
            x-id="['admin-filter-panel', 'admin-filter-dialog-title']"
            x-init="
                const media = window.matchMedia('(min-width: 768px)');
                const syncPresentation = ({ matches }) => {
                    isDesktop = matches;
                    open = matches && {{ $desktopOpen }};
                };

                media.addEventListener('change', syncPresentation);

                return () => media.removeEventListener('change', syncPresentation);
            "
        >
            <div class="flex min-w-0 items-center justify-between gap-3">
                <div class="flex min-w-0 items-center gap-2">
                    <h3 class="truncate text-sm font-semibold text-[var(--sanmal-text-primary)]">{{ $title }}</h3>
                    @if (filled($summary))
                        <span class="shrink-0 rounded-full bg-sanmal-surface-secondary px-2 py-0.5 text-xs text-[var(--sanmal-text-secondary)]">{{ $summary }}</span>
                    @endif
                </div>

                <div class="flex shrink-0 items-center gap-2">
                    <x-ui.button
                        type="button"
                        variant="outline"
                        icon="funnel"
                        class="!min-h-11 md:hidden"
                        x-on:click="open = true"
                        x-bind:aria-expanded="open.toString()"
                        x-bind:aria-controls="$id('admin-filter-panel')"
                    >
                        {{ __('Filter') }}
                    </x-ui.button>

                    <x-ui.button
                        type="button"
                        variant="ghost"
                        square
                        class="hidden !min-h-10 !min-w-10 md:inline-flex"
                        aria-label="{{ __('Tampilkan filter') }}"
                        x-bind:aria-label="open ? '{{ __('Sembunyikan filter') }}' : '{{ __('Tampilkan filter') }}'"
                        x-bind:aria-expanded="open.toString()"
                        x-bind:aria-controls="$id('admin-filter-panel')"
                        x-on:click="open = !open"
                    >
                        <flux:icon.chevron-down
                            class="size-4 transition-transform duration-150 motion-reduce:transition-none"
                            x-bind:class="open ? 'rotate-180' : ''"
                        />
                    </x-ui.button>
                </div>
            </div>

            <div
                x-show="open"
                x-cloak
                x-bind:id="$id('admin-filter-panel')"
                x-bind:role="isDesktop ? null : 'dialog'"
                x-bind:aria-modal="isDesktop ? null : 'true'"
                x-bind:aria-labelledby="$id('admin-filter-dialog-title')"
                tabindex="-1"
                x-trap.noscroll="open && !isDesktop"
                x-on:click.self="if (!isDesktop) open = false"
                x-on:keydown.escape.window="if (!isDesktop) open = false"
                class="fixed inset-0 z-[110] flex items-center justify-center overflow-y-auto bg-black/60 p-4 md:static md:mt-4 md:block md:overflow-visible md:bg-transparent md:p-0"
            >
                <div class="my-auto flex max-h-[calc(100dvh-2rem)] w-full max-w-3xl flex-col gap-4 overflow-y-auto rounded-xl border border-sanmal-border bg-sanmal-surface-card p-4 text-[var(--sanmal-text-primary)] shadow-xl dark:border-sanmal-border-dark dark:bg-sanmal-surface-card-dark md:max-h-none md:max-w-none md:gap-0 md:overflow-visible md:rounded-none md:border-0 md:bg-transparent md:p-0 md:text-inherit md:shadow-none">
                    <div class="flex shrink-0 items-center justify-between gap-3 md:hidden">
                        <h2
                            x-bind:id="$id('admin-filter-dialog-title')"
                            class="text-base font-semibold text-[var(--sanmal-text-primary)]"
                        >
                            {{ $title }}
                        </h2>
                        <x-ui.button
                            type="button"
                            variant="ghost"
                            square
                            icon="x-mark"
                            aria-label="{{ __('Tutup') }}"
                            class="!min-h-11 !min-w-11"
                            x-on:click="open = false"
                        />
                    </div>

                    <div class="min-w-0">
                        {{ $slot }}
                    </div>
                </div>
            </div>
        </div>
    </x-ui.card>
@else
    <x-ui.card :padding="$padding" {{ $attributes->class(['min-w-0']) }}>
        {{ $slot }}
    </x-ui.card>
@endif
