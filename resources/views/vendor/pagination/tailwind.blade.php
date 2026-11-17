{{-- Compact is the default; pass ['compact' => false] for the full paginator. --}}
@php
    $isCompact = $compact ?? true;
    $paginationLabel = $label ?? __('Navigasi halaman');
    $showSummary = $showSummary ?? true;
    $totalItems = $paginator->total();
    $rangeSummary = ($showSummary && $totalItems > 0)
        ? __('Menampilkan :from–:to dari :total', [
            'from' => number_format($paginator->firstItem()),
            'to' => number_format($paginator->lastItem()),
            'total' => number_format($totalItems),
        ])
        : null;
    $sizeClass = $isCompact
        ? 'min-h-8 min-w-8 rounded-lg px-2 text-xs'
        : 'min-h-10 min-w-10 rounded-full px-2.5 text-sm';
    $iconSize = $isCompact ? 'size-4' : 'size-5';
@endphp

<nav role="navigation" aria-label="{{ $paginationLabel }}" class="{{ $isCompact ? 'mt-3 mb-1' : 'mt-6 mb-2' }}">
    <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 rounded-lg border border-sanmal-border bg-sanmal-surface-card px-3 py-2 shadow-[var(--shadow-sanmal-card)] dark:border-sanmal-border-dark/60 dark:bg-sanmal-surface-card-dark {{ $isCompact ? '' : 'px-4 py-3' }}">
        @if ($rangeSummary)
            <p class="sanmal-numeric text-xs text-[var(--sanmal-text-muted)]">{{ $rangeSummary }}</p>
        @else
            <p class="text-xs text-[var(--sanmal-text-muted)]">{{ __('Tidak ada data') }}</p>
        @endif

        <ul class="flex flex-wrap items-center {{ $isCompact ? 'gap-1' : 'gap-1.5' }} {{ $rangeSummary ? '' : 'flex-1 justify-center' }}">
            @if ($paginator->onFirstPage())
                <li>
                    <span class="inline-flex cursor-not-allowed items-center justify-center text-[var(--sanmal-text-muted)] opacity-40 {{ $sizeClass }}">
                        <flux:icon name="chevron-left" variant="outline" class="{{ $iconSize }}" aria-hidden="true" />
                        <span class="sr-only">{{ __('Sebelumnya') }}</span>
                    </span>
                </li>
            @else
                <li>
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev"
                        class="inline-flex items-center justify-center text-[var(--sanmal-text-secondary)] transition-colors hover:bg-sanmal-surface-secondary hover:text-[var(--sanmal-text-primary)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)] {{ $sizeClass }}">
                        <flux:icon name="chevron-left" variant="outline" class="{{ $iconSize }}" aria-hidden="true" />
                        <span class="sr-only">{{ __('Sebelumnya') }}</span>
                    </a>
                </li>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <li aria-disabled="true">
                        <span class="inline-flex items-center justify-center px-1 text-[var(--sanmal-text-muted)] {{ $isCompact ? 'text-xs' : 'text-sm' }}">{{ $element }}</span>
                    </li>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <li aria-current="page">
                                <span class="inline-flex items-center justify-center font-semibold text-sanmal-brand-blue-foreground {{ $sizeClass }} bg-sanmal-brand-blue dark:bg-sanmal-brand-blue-light dark:text-sanmal-brand-blue-deep">
                                    {{ $page }}
                                </span>
                            </li>
                        @else
                            <li>
                                <a href="{{ $url }}"
                                    class="inline-flex items-center justify-center text-[var(--sanmal-text-secondary)] transition-colors hover:bg-sanmal-surface-secondary hover:text-[var(--sanmal-text-primary)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)] {{ $sizeClass }}"
                                    aria-label="{{ __('Ke halaman :page', ['page' => $page]) }}">
                                    {{ $page }}
                                </a>
                            </li>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <li>
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next"
                        class="inline-flex items-center justify-center text-[var(--sanmal-text-secondary)] transition-colors hover:bg-sanmal-surface-secondary hover:text-[var(--sanmal-text-primary)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)] {{ $sizeClass }}">
                        <flux:icon name="chevron-right" variant="outline" class="{{ $iconSize }}" aria-hidden="true" />
                        <span class="sr-only">{{ __('Selanjutnya') }}</span>
                    </a>
                </li>
            @else
                <li>
                    <span class="inline-flex cursor-not-allowed items-center justify-center text-[var(--sanmal-text-muted)] opacity-40 {{ $sizeClass }}">
                        <flux:icon name="chevron-right" variant="outline" class="{{ $iconSize }}" aria-hidden="true" />
                        <span class="sr-only">{{ __('Selanjutnya') }}</span>
                    </span>
                </li>
            @endif
        </ul>
    </div>
</nav>
