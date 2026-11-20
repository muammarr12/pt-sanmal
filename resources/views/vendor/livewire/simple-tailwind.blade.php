{{-- Pagination sederhana Livewire mengikuti gaya compact global SanMal.
     Kompak 40px dan permukaan kartu; mekanike wire:click dipertahankan. --}}
@php
    if (! isset($scrollTo)) {
        $scrollTo = 'body';
    }

    $scrollIntoViewJsSnippet = ($scrollTo !== false)
        ? <<<JS
           (\$el.closest('{$scrollTo}') || document.querySelector('{$scrollTo}')).scrollIntoView()
        JS
        : '';

    $idleClass = 'inline-flex min-h-10 min-w-10 items-center justify-center rounded-lg px-2 text-xs font-medium text-sanmal-text-secondary transition-[transform,background-color,color] duration-150 hover:bg-sanmal-surface-secondary hover:text-sanmal-text-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)] active:scale-[0.97] dark:hover:bg-sanmal-surface-secondary-dark dark:hover:text-sanmal-text-primary-dark';
    $mutedClass = 'inline-flex min-h-10 min-w-10 cursor-not-allowed items-center justify-center rounded-lg text-sanmal-text-muted opacity-40 dark:text-sanmal-text-muted-dark';

    $hasLastPage = method_exists($paginator, 'lastPage');
    $lastPage = $hasLastPage ? $paginator->lastPage() : null;
    $onFirstPage = $paginator->onFirstPage();
    $onLastPage = $hasLastPage ? ($paginator->currentPage() >= $lastPage) : ! $paginator->hasMorePages();
@endphp

@if ($paginator->hasPages())
    <nav role="navigation" aria-label="{{ __('Navigasi halaman') }}" class="mt-3 mb-1">
        <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 rounded-lg border border-sanmal-border bg-sanmal-surface-card px-3 py-2 shadow-[var(--shadow-sanmal-card)] dark:border-sanmal-border-dark/60 dark:bg-sanmal-surface-card-dark">
            <p class="sanmal-numeric text-xs text-[var(--sanmal-text-muted)]">
                @if ($hasLastPage)
                    {{ __('Halaman :current dari :total', ['current' => $paginator->currentPage(), 'total' => $lastPage]) }}
                @else
                    {{ __('Halaman :current', ['current' => $paginator->currentPage()]) }}
                @endif
            </p>

            <ul class="flex items-center justify-end gap-1">
                {{-- Halaman Pertama --}}
                @if ($onFirstPage)
                    <li>
                        <span aria-disabled="true" class="{{ $mutedClass }}">
                            <flux:icon name="chevron-double-left" variant="outline" class="size-4" aria-hidden="true" />
                            <span class="sr-only">{{ __('Halaman pertama') }}</span>
                        </span>
                    </li>
                @else
                    <li>
                        <button type="button" wire:click="gotoPage(1, '{{ $paginator->getPageName() }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}" class="{{ $idleClass }}" aria-label="{{ __('Halaman pertama') }}">
                            <flux:icon name="chevron-double-left" variant="outline" class="size-4" aria-hidden="true" />
                            <span class="sr-only">{{ __('Halaman pertama') }}</span>
                        </button>
                    </li>
                @endif

                {{-- Halaman Sebelumnya --}}
                @if ($onFirstPage)
                    <li>
                        <span aria-disabled="true" class="{{ $mutedClass }}">
                            <flux:icon name="chevron-left" variant="outline" class="size-4" aria-hidden="true" />
                            <span class="sr-only">{{ __('Sebelumnya') }}</span>
                        </span>
                    </li>
                @else
                    <li>
                        <button type="button" wire:click="previousPage('{{ $paginator->getPageName() }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}" class="{{ $idleClass }}" aria-label="{{ __('Sebelumnya') }}">
                            <flux:icon name="chevron-left" variant="outline" class="size-4" aria-hidden="true" />
                            <span class="sr-only">{{ __('Sebelumnya') }}</span>
                        </button>
                    </li>
                @endif

                {{-- Halaman Selanjutnya --}}
                @if ($paginator->hasMorePages())
                    <li>
                        <button type="button" wire:click="nextPage('{{ $paginator->getPageName() }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}" class="{{ $idleClass }}" aria-label="{{ __('Selanjutnya') }}">
                            <flux:icon name="chevron-right" variant="outline" class="size-4" aria-hidden="true" />
                            <span class="sr-only">{{ __('Selanjutnya') }}</span>
                        </button>
                    </li>
                @else
                    <li>
                        <span aria-disabled="true" class="{{ $mutedClass }}">
                            <flux:icon name="chevron-right" variant="outline" class="size-4" aria-hidden="true" />
                            <span class="sr-only">{{ __('Selanjutnya') }}</span>
                        </span>
                    </li>
                @endif

                {{-- Halaman Terakhir --}}
                @if ($hasLastPage && ! $onLastPage)
                    <li>
                        <button type="button" wire:click="gotoPage({{ $lastPage }}, '{{ $paginator->getPageName() }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}" class="{{ $idleClass }}" aria-label="{{ __('Halaman terakhir') }}">
                            <flux:icon name="chevron-double-right" variant="outline" class="size-4" aria-hidden="true" />
                            <span class="sr-only">{{ __('Halaman terakhir') }}</span>
                        </button>
                    </li>
                @else
                    <li>
                        <span aria-disabled="true" class="{{ $mutedClass }}">
                            <flux:icon name="chevron-double-right" variant="outline" class="size-4" aria-hidden="true" />
                            <span class="sr-only">{{ __('Halaman terakhir') }}</span>
                        </span>
                    </li>
                @endif
            </ul>
        </div>
    </nav>
@endif
