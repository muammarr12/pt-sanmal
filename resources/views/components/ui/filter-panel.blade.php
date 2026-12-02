{{-- Shared filter panel. Modal remains the default; responsive is opt-in. --}}
@props([
    'id',
    'title',
    'description' => null,
    'model' => 'filterOpen',
    'desktop-model' => 'filterDesktopOpen',
    'presentation' => 'modal',
])

@php
    if (! in_array($presentation, ['modal', 'responsive'], true)) {
        throw new InvalidArgumentException('Unsupported filter panel presentation: '.$presentation);
    }
@endphp

@if ($presentation === 'responsive')
    <div
        x-data="{ isDesktop: window.matchMedia('(min-width: 768px)').matches }"
        x-init="
            const media = window.matchMedia('(min-width: 768px)');
            const syncPresentation = ({ matches }) => isDesktop = matches;
            media.addEventListener('change', syncPresentation);
            return () => media.removeEventListener('change', syncPresentation);
        "
        {{ $attributes->class(['min-w-0']) }}
    >
        <div
            x-show="isDesktop || {{ $model }}"
            x-cloak
            x-on:click.self="if (!isDesktop) {{ $model }} = false"
            x-on:keydown.escape.window="if (!isDesktop) {{ $model }} = false"
            class="fixed inset-0 z-[110] flex items-center justify-center overflow-y-auto bg-black/60 p-4 md:static md:block md:overflow-visible md:bg-transparent md:p-0"
        >
            <section
                id="{{ $id }}"
                x-bind:role="isDesktop ? null : 'dialog'"
                x-bind:aria-modal="isDesktop ? null : 'true'"
                x-bind:aria-labelledby="isDesktop ? null : '{{ $id }}-title'"
                tabindex="-1"
                x-trap.noscroll="{{ $model }} && !isDesktop"
                class="my-auto flex max-h-[calc(100dvh-2rem)] w-full max-w-3xl flex-col gap-4 overflow-y-auto rounded-xl border border-sanmal-border bg-sanmal-surface-card p-5 text-[var(--sanmal-text-primary)] shadow-[var(--shadow-sanmal-card)] dark:border-sanmal-border-dark dark:bg-sanmal-surface-card-dark dark:shadow-none md:my-0 md:max-h-none md:max-w-none md:gap-4 md:overflow-visible md:rounded-lg md:border border-sanmal-border md:bg-sanmal-surface-card md:p-5 md:shadow-[var(--shadow-sanmal-card)] dark:md:bg-sanmal-surface-card-dark dark:md:shadow-none"
            >
                <header class="flex shrink-0 items-center justify-between gap-3">
                    <div class="min-w-0">
                        <h2 id="{{ $id }}-title" class="text-base font-semibold text-[var(--sanmal-text-primary)] md:text-sm">{{ $title }}</h2>
                        @if ($description)
                            <p class="mt-1 text-sm text-[var(--sanmal-text-secondary)]">{{ $description }}</p>
                        @endif
                    </div>

                    <div class="flex shrink-0 items-center gap-1">
                        <x-ui.button
                            type="button"
                            variant="ghost"
                            square
                            class="hidden !h-11 !min-h-11 !w-11 !min-w-11 md:flex"
                            aria-label="{{ __('Sembunyikan filter') }}"
                            x-bind:aria-label="{{ $desktopModel }} ? '{{ __('Sembunyikan filter') }}' : '{{ __('Tampilkan filter') }}'"
                            x-bind:aria-expanded="{{ $desktopModel }}.toString()"
                            aria-controls="{{ $id }}-content"
                            x-on:click="{{ $desktopModel }} = !{{ $desktopModel }}"
                        >
                            <flux:icon.chevron-down class="size-3.5 transition-transform duration-150 motion-reduce:transition-none" x-bind:class="{{ $desktopModel }} ? 'rotate-180' : ''" />
                        </x-ui.button>

                        <x-ui.button
                            type="button"
                            variant="ghost"
                            square
                            icon="x-mark"
                            class="md:hidden"
                            aria-label="{{ __('Tutup') }}"
                            x-on:click="{{ $model }} = false"
                        />
                    </div>
                </header>

                <div id="{{ $id }}-content" x-show="isDesktop ? {{ $desktopModel }} : true" x-cloak class="min-w-0">
                    @if (isset($aside))
                        <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
                            {{ $aside }}
                        </div>
                    @endif

                    {{ $slot }}
                </div>
            </section>
        </div>
    </div>
@else
    <x-ui.modal :id="$id" :title="$title" :model="$model" max-width="max-w-3xl" {{ $attributes }}>
        @if ($description || isset($aside))
            <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
                @if ($description)
                    <p class="text-sm text-[var(--sanmal-text-secondary)]">{{ $description }}</p>
                @endif
                @isset($aside)
                    {{ $aside }}
                @endisset
            </div>
        @endif

        {{ $slot }}
    </x-ui.modal>
@endif
