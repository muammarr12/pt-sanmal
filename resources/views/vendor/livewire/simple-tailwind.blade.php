{{-- Standarisasi pagination sederhana SanMal untuk halaman Livewire (Task 8):
     pil penuh, target sentuh 44px, tanpa nomor halaman (memakai range sederhana). --}}
@php
    if (! isset($scrollTo)) {
        $scrollTo = 'body';
    }

    $scrollIntoViewJsSnippet = ($scrollTo !== false)
        ? <<<JS
           (\$el.closest('{$scrollTo}') || document.querySelector('{$scrollTo}')).scrollIntoView()
        JS
        : '';

    $idleClass = 'inline-flex min-h-11 min-w-11 items-center justify-center rounded-full bg-sanmal-surface-card px-2.5 text-sm font-medium text-sanmal-text-secondary sanmal-numeric shadow-[0_1px_3px_rgba(0,0,0,0.06),0_2px_8px_-2px_rgba(14,59,107,0.10)] transition-all duration-200 hover:-translate-y-0.5 hover:bg-sanmal-surface-secondary hover:text-sanmal-text-primary hover:shadow-[0_4px_12px_-2px_rgba(14,59,107,0.16)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)] dark:bg-sanmal-surface-card-dark dark:text-sanmal-text-secondary-dark';
    $mutedClass = 'inline-flex min-h-11 cursor-not-allowed items-center justify-center rounded-full px-3 text-sm text-sanmal-text-muted opacity-50 dark:text-sanmal-text-muted-dark';
@endphp

@if ($paginator->hasPages())
    <nav role="navigation" aria-label="{{ __('Navigasi halaman') }}" class="mt-6 mb-2">
        <div class="flex items-center justify-between gap-3">
            @if ($paginator->onFirstPage())
                <span class="{{ $mutedClass }}">{{ __('Sebelumnya') }}</span>
            @else
                <button type="button" wire:click="previousPage('{{ $paginator->getPageName() }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}"
                    class="{{ $idleClass }}">{{ __('Sebelumnya') }}</button>
            @endif

            <p class="text-sm sanmal-numeric text-sanmal-text-muted dark:text-sanmal-text-muted-dark">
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
