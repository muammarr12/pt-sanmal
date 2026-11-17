{{-- Pagination Livewire mengikuti gaya compact global SanMal.
     Kompak 32px, permukaan kartu, ringkasan rentang; mekanika wire:click dipertahankan. --}}
@php
    if (! isset($scrollTo)) {
        $scrollTo = 'body';
    }

    $scrollIntoViewJsSnippet = ($scrollTo !== false)
        ? <<<JS
           (\$el.closest('{$scrollTo}') || document.querySelector('{$scrollTo}')).scrollIntoView()
        JS
        : '';

    $totalItems = $paginator->total();
    $rangeSummary = $totalItems > 0
        ? __('Menampilkan :from–:to dari :total', [
            'from' => number_format($paginator->firstItem()),
            'to' => number_format($paginator->lastItem()),
            'total' => number_format($totalItems),
        ])
        : null;

    $idleClass = 'inline-flex min-h-8 min-w-8 items-center justify-center rounded-lg px-2 text-xs font-medium text-sanmal-text-secondary sanmal-numeric transition-colors hover:bg-sanmal-surface-secondary hover:text-sanmal-text-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)] dark:hover:bg-sanmal-surface-secondary-dark';
    $mutedClass = 'inline-flex min-h-8 min-w-8 cursor-not-allowed items-center justify-center rounded-lg text-sanmal-text-muted opacity-40 dark:text-sanmal-text-muted-dark';
    $currentClass = 'inline-flex min-h-8 min-w-8 items-center justify-center rounded-lg bg-sanmal-brand-blue px-2 text-xs font-semibold text-sanmal-brand-blue-foreground dark:bg-sanmal-brand-blue-light dark:text-sanmal-brand-blue-deep';
@endphp

<nav role="navigation" aria-label="{{ __('Navigasi halaman') }}" class="mt-3 mb-1">
    <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 rounded-lg border border-sanmal-border bg-sanmal-surface-card px-3 py-2 shadow-[var(--shadow-sanmal-card)] dark:border-sanmal-border-dark/60 dark:bg-sanmal-surface-card-dark">
        @if ($rangeSummary)
            <p class="sanmal-numeric text-xs text-[var(--sanmal-text-muted)]">{{ $rangeSummary }}</p>
        @else
            <p class="text-xs text-[var(--sanmal-text-muted)]">{{ __('Tidak ada data') }}</p>
        @endif

        <ul class="flex flex-wrap items-center gap-1 {{ $rangeSummary ? '' : 'flex-1 justify-center' }}">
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
                        <flux:icon name="chevron-left" variant="outline" class="size-4" aria-hidden="true" />
                        <span class="sr-only">{{ __('Sebelumnya') }}</span>
                    </button>
                </li>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <li aria-disabled="true">
                        <span class="inline-flex items-center justify-center px-1 text-xs text-sanmal-text-muted dark:text-sanmal-text-muted-dark">{{ $element }}</span>
                    </li>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        <li wire:key="paginator-{{ $paginator->getPageName() }}-page{{ $page }}">
                            @if ($page == $paginator->currentPage())
                                <span aria-current="page" class="{{ $currentClass }}">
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
                        <flux:icon name="chevron-right" variant="outline" class="size-4" aria-hidden="true" />
                        <span class="sr-only">{{ __('Selanjutnya') }}</span>
                    </button>
                </li>
            @else
                <li>
                    <span class="{{ $mutedClass }}">
                        <flux:icon name="chevron-right" variant="outline" class="size-4" aria-hidden="true" />
                        <span class="sr-only">{{ __('Selanjutnya') }}</span>
                    </span>
                </li>
            @endif
        </ul>
    </div>
</nav>
