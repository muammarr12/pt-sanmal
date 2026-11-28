@props([
    'padding' => 'p-4 md:p-5',
    'collapsible' => false,
    'title' => __('Filter'),
    'summary' => null,
    'open' => null,
    'hideMobileTrigger' => false,
])

@php
    $desktopOpen = $open === null ? 'true' : ($open ? 'true' : 'false');
    $summaryCount = filled($summary) ? (int) preg_replace('/\D+/', '', $summary) : 0;
    $summaryClasses = $summaryCount > 0
        ? 'rounded-full bg-sanmal-info-surface px-2 py-0.5 text-xs font-medium text-[var(--sanmal-info-text)]'
        : 'rounded-full bg-sanmal-surface-secondary px-2 py-0.5 text-xs font-medium text-[var(--sanmal-text-secondary)]';
@endphp

@if ($collapsible)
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
        {{ $attributes->class([
            'min-w-0 rounded-none border-0 bg-transparent p-0 shadow-none md:rounded-lg md:border border-sanmal-border md:bg-sanmal-surface-card md:p-5 md:shadow-[var(--shadow-sanmal-card)] md:text-[var(--sanmal-text-primary)] dark:md:bg-sanmal-surface-card-dark dark:md:shadow-none',
        ]) }}
    >
        @if (! $hideMobileTrigger)
            <div class="mb-3 flex min-w-0 items-center justify-end gap-2 md:hidden">
                <div class="ml-auto flex min-w-0 items-center justify-end gap-2">
                    @if (filled($summary))
                        <span class="shrink-0 {{ $summaryClasses }}">{{ $summary }}</span>
                    @endif

                    <x-ui.button
                        type="button"
                        variant="outline"
                        icon="funnel"
                        size="sm"
                        class="!h-9 !min-h-9 !px-3 !py-1.5 text-sm [&_svg]:size-3.5"
                        x-on:click="open = true"
                        x-bind:aria-expanded="open.toString()"
                        x-bind:aria-controls="$id('admin-filter-panel')"
                    >
                        {{ __('Filter') }}
                    </x-ui.button>
                </div>

                @if (isset($mobileActions))
                    <div class="flex shrink-0 items-center gap-2">
                        {{ $mobileActions }}
                    </div>
                @endif
            </div>
        @endif

        <div class="hidden min-w-0 items-center justify-between gap-3 md:flex">
            <div class="flex min-w-0 items-center gap-2">
                <h3 class="truncate text-sm font-semibold text-[var(--sanmal-text-primary)]">{{ $title }}</h3>
                @if (filled($summary))
                    <span class="shrink-0 {{ $summaryClasses }}">{{ $summary }}</span>
                @endif
            </div>

            <x-ui.button
                type="button"
                variant="ghost"
                square
                class="!h-8 !min-h-8 !w-8 !min-w-8 hidden md:inline-flex"
                aria-label="{{ __('Tampilkan filter') }}"
                x-bind:aria-label="open ? '{{ __('Sembunyikan filter') }}' : '{{ __('Tampilkan filter') }}'"
                x-bind:aria-expanded="open.toString()"
                x-bind:aria-controls="$id('admin-filter-panel')"
                x-on:click="open = !open"
            >
                <flux:icon.chevron-down
                    class="size-3.5 transition-transform duration-150 motion-reduce:transition-none"
                    x-bind:class="open ? 'rotate-180' : ''"
                />
            </x-ui.button>
        </div>

        <div
            x-show="open"
            x-cloak
            x-bind:id="$id('admin-filter-panel')"
            x-bind:role="isDesktop ? null : 'dialog'"
            x-bind:aria-modal="isDesktop ? null : 'true'"
            x-bind:aria-labelledby="isDesktop ? null : $id('admin-filter-dialog-title')"
            tabindex="-1"
            x-trap.noscroll="open && !isDesktop"
            x-on:click.self="if (!isDesktop) open = false"
            x-on:keydown.escape.window="if (!isDesktop) open = false"
            class="fixed inset-0 z-[110] flex items-center justify-center overflow-y-auto bg-black/60 p-4 md:static md:mt-4 md:block md:overflow-visible md:bg-transparent md:p-0"
        >
            <div            class="my-auto flex max-h-[calc(100dvh-2rem)] w-full max-w-3xl flex-col gap-4 overflow-y-auto rounded-xl border border-sanmal-border bg-sanmal-surface-card p-5 text-[var(--sanmal-text-primary)] shadow-[var(--shadow-sanmal-card)] dark:border-sanmal-border-dark dark:bg-sanmal-surface-card-dark dark:shadow-none md:max-h-none md:max-w-none md:gap-0 md:overflow-visible md:rounded-lg md:border border-sanmal-border md:bg-sanmal-surface-card md:p-0 md:text-inherit md:shadow-[var(--shadow-sanmal-card)]">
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
                        x-on:click="open = false"
                    />
                </div>

                <div class="min-w-0">
                    {{ $slot }}
                </div>
            </div>
        </div>
    </div>
@else
    <x-ui.card :padding="$padding" {{ $attributes->class(['min-w-0']) }}>
        {{ $slot }}
    </x-ui.card>
@endif
