{{-- Pagination sederhana Livewire mengikuti gaya compact global SanMal.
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
    $mutedClass = 'inline-flex min-h-11 min-w-11 cursor-not-allowed items-center justify-center rounded-lg px-2 text-xs text-sanmal-text-muted opacity-50 dark:text-sanmal-text-muted-dark';
@endphp

@if ($paginator->hasPages())
    <nav role="navigation" aria-label="{{ __('Navigasi halaman') }}" class="mt-3 mb-1">
        <div class="flex items-center justify-between gap-3">
            @if ($paginator->onFirstPage())
                <span class="{{ $mutedClass }}">{{ __('Sebelumnya') }}</span>
            @else
                <button type="button" wire:click="previousPage('{{ $paginator->getPageName() }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}"
                    class="{{ $idleClass }}">{{ __('Sebelumnya') }}</button>
            @endif

            <p class="text-xs sanmal-numeric text-sanmal-text-muted dark:text-sanmal-text-muted-dark">
                {{ __('Halaman :current dari :total', ['current' => $paginator->currentPage(), 'total' => $paginator->lastPage()]) }}
            </p>

            @if ($paginator->hasMorePages())
                <button type="button" wire:click="nextPage('{{ $paginator->getPageName() }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}"
                    class="{{ $idleClass }}">{{ __('Selanjutnya') }}</button>
            @else
                <span class="{{ $mutedClass }}">{{ __('Selanjutnya') }}</span>
            @endif
        </div>
    </nav>
@endif
