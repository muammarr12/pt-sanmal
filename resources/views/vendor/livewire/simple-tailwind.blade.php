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

    $idleClass = 'inline-flex min-h-10 min-w-10 items-center justify-center rounded-lg px-3 text-sm font-medium text-sanmal-text-secondary transition-[transform,background-color,color] duration-150 hover:bg-sanmal-surface-secondary hover:text-sanmal-text-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)] active:scale-[0.97] dark:hover:bg-sanmal-surface-secondary-dark';
    $mutedClass = 'inline-flex min-h-10 min-w-10 cursor-not-allowed items-center justify-center rounded-lg px-3 text-sm text-sanmal-text-muted opacity-40 dark:text-sanmal-text-muted-dark';
@endphp

@if ($paginator->hasPages())
    <nav role="navigation" aria-label="{{ __('Navigasi halaman') }}" class="mt-3 mb-1">
        <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 rounded-lg border border-sanmal-border bg-sanmal-surface-card px-3 py-2 shadow-[var(--shadow-sanmal-card)] dark:border-sanmal-border-dark/60 dark:bg-sanmal-surface-card-dark">
            @if ($paginator->onFirstPage())
                <span aria-disabled="true" class="{{ $mutedClass }}">{{ __('Sebelumnya') }}</span>
            @else
                <button type="button" wire:click="previousPage('{{ $paginator->getPageName() }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}" class="{{ $idleClass }}">{{ __('Sebelumnya') }}</button>
            @endif

            <p class="sanmal-numeric text-xs text-[var(--sanmal-text-muted)]">
                {{ __('Halaman :current dari :total', ['current' => $paginator->currentPage(), 'total' => $paginator->lastPage()]) }}
            </p>

            @if ($paginator->hasMorePages())
                <button type="button" wire:click="nextPage('{{ $paginator->getPageName() }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}" class="{{ $idleClass }}">{{ __('Selanjutnya') }}</button>
            @else
                <span aria-disabled="true" class="{{ $mutedClass }}">{{ __('Selanjutnya') }}</span>
            @endif
        </div>
    </nav>
@endif
