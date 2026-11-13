{{-- Pagination Livewire mengikuti gaya compact global SanMal.
     Target sentuh 44px dan mekanika wire:click tetap dipertahankan. --}}
@php
    if (! isset($scrollTo)) {
        $scrollTo = 'body';
    }

    $scrollIntoViewJsSnippet = ($scrollTo !== false)
        ? <<<JS
           (\$el.closest('{$scrollTo}') || document.querySelector('{$scrollTo}')).scrollIntoView()
        JS
        : '';

    $idleClass = 'inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg px-2 text-xs font-medium text-sanmal-text-secondary sanmal-numeric transition-colors hover:bg-sanmal-surface-secondary hover:text-sanmal-text-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)] dark:hover:bg-sanmal-surface-secondary-dark';
    $mutedClass = 'inline-flex min-h-11 min-w-11 cursor-not-allowed items-center justify-center rounded-lg text-sanmal-text-muted opacity-50 dark:text-sanmal-text-muted-dark';
@endphp

<nav role="navigation" aria-label="{{ __('Navigasi halaman') }}" class="mt-3 mb-1">
    <ul class="flex flex-wrap items-center justify-center gap-1">
        @if ($paginator->onFirstPage())
            <li>
                <span class="{{ $mutedClass }}">
                    <flux:icon name="chevron-left" variant="outline" class="size-4" aria-hidden="true" />
                    <span class="sr-only">{{ __('Sebelumnya') }}</span>
                </span>
            </li>
        @else
            <li>
                <button type="button" wire:click="previousPage('{{ $paginator->getPageName() }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}"
                    class="{{ $idleClass }}" aria-label="{{ __('Sebelumnya') }}">
                    <flux:icon name="chevron-left" variant="outline" class="size-5" aria-hidden="true" />
                    <span class="sr-only">{{ __('Sebelumnya') }}</span>
                </button>
            </li>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <li aria-disabled="true">
                    <span class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg text-xs text-sanmal-text-muted dark:text-sanmal-text-muted-dark">{{ $element }}</span>
                </li>
            @endif

            @if (is_array($element))
                @foreach ($element as $page => $url)
                    <li wire:key="paginator-{{ $paginator->getPageName() }}-page{{ $page }}">
                        @if ($page == $paginator->currentPage())
                            <span aria-current="page"
                                class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg bg-sanmal-surface-secondary px-2 text-xs font-semibold text-[var(--sanmal-text-primary)] ring-1 ring-sanmal-border dark:bg-sanmal-surface-secondary-dark">
                                {{ $page }}
                            </span>
                        @else
                            <button type="button" wire:click="gotoPage({{ $page }}, '{{ $paginator->getPageName() }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}"
                                class="{{ $idleClass }}" aria-label="{{ __('Ke halaman :page', ['page' => $page]) }}">
                                {{ $page }}
                            </button>
                        @endif
                    </li>
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <li>
                <button type="button" wire:click="nextPage('{{ $paginator->getPageName() }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}"
                    class="{{ $idleClass }}" aria-label="{{ __('Selanjutnya') }}">
                    <flux:icon name="chevron-right" variant="outline" class="size-5" aria-hidden="true" />
                    <span class="sr-only">{{ __('Selanjutnya') }}</span>
                </button>
            </li>
        @else
            <li>
                <span class="{{ $mutedClass }}">
                    <flux:icon name="chevron-right" variant="outline" class="size-5" aria-hidden="true" />
                    <span class="sr-only">{{ __('Selanjutnya') }}</span>
                </span>
            </li>
        @endif
    </ul>
</nav>
