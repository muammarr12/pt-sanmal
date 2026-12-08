{{-- Compact is the default; pass ['compact' => false] for the full paginator.
     Variants:
       - 'integrated': Untuk tabel desktop (menyatu di dalam kartu tabel, tanpa border/shadow ganda)
       - 'minimal': Untuk halaman mobile / card-based (baris bersih tanpa border pembungkus kartu)
       - 'default': Otomatis responsif (clean minimalist di mobile, kartu kompak di desktop) --}}
@php
    $variant = $variant ?? 'default';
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
        ? 'min-h-10 min-w-10 rounded-lg px-2 text-xs'
        : 'min-h-11 min-w-11 rounded-lg px-2.5 text-sm';
    $iconSize = $isCompact ? 'size-4' : 'size-5';
    $idleClass = 'inline-flex items-center justify-center text-sanmal-text-secondary transition-[transform,background-color,color] duration-150 hover:bg-sanmal-surface-secondary hover:text-sanmal-text-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)] active:scale-[0.97] dark:hover:bg-sanmal-surface-secondary-dark dark:hover:text-sanmal-text-primary-dark '.$sizeClass;
    $mutedClass = 'inline-flex cursor-not-allowed items-center justify-center text-sanmal-text-muted opacity-40 dark:text-sanmal-text-muted-dark '.$sizeClass;
    $currentClass = 'inline-flex items-center justify-center bg-sanmal-brand-blue font-semibold text-sanmal-brand-blue-foreground shadow-sm '.$sizeClass;

    $hasLastPage = method_exists($paginator, 'lastPage');
    $lastPage = $hasLastPage ? $paginator->lastPage() : null;
    $onFirstPage = $paginator->onFirstPage();
    $onLastPage = $hasLastPage ? ($paginator->currentPage() >= $lastPage) : ! $paginator->hasMorePages();

    // Container styling berdasarkan variant
    $navClass = match ($variant) {
        'integrated' => 'w-full',
        'minimal' => 'mt-3 mb-1 w-full',
        default => ($isCompact ? 'mt-3 mb-1' : 'mt-6 mb-2').' w-full',
    };

    $containerClass = match ($variant) {
        'integrated' => 'flex flex-col items-stretch gap-x-4 gap-y-2 sm:flex-row sm:flex-wrap sm:items-center sm:justify-between w-full',
        'minimal' => 'flex flex-col items-stretch gap-x-4 gap-y-2 px-1 py-1 sm:flex-row sm:flex-wrap sm:items-center sm:justify-between w-full',
        default => 'flex flex-col items-stretch gap-x-4 gap-y-2 rounded-lg border-0 bg-transparent shadow-none px-1 py-1 sm:flex-row sm:flex-wrap sm:items-center sm:justify-between sm:border sm:border-sanmal-border sm:bg-sanmal-surface-card sm:px-3 sm:py-2 sm:shadow-[var(--shadow-sanmal-card)] dark:sm:border-sanmal-border-dark/60 dark:sm:bg-sanmal-surface-card-dark '.($isCompact ? '' : 'sm:px-4 sm:py-3'),
    };
@endphp

<nav role="navigation" aria-label="{{ $paginationLabel }}" class="{{ $navClass }}">
    <div class="{{ $containerClass }}">
        @if ($rangeSummary)
            <p class="sanmal-numeric text-xs text-[var(--sanmal-text-muted)]">{{ $rangeSummary }}</p>
        @else
            <p class="text-xs text-[var(--sanmal-text-muted)]">{{ __('Tidak ada data') }}</p>
        @endif

        <ul class="flex flex-wrap items-center justify-center gap-1 sm:justify-end">
            {{-- Halaman Pertama --}}
            @if ($onFirstPage)
                <li>
                    <span aria-disabled="true" class="{{ $mutedClass }}">
                        <flux:icon name="chevron-double-left" variant="outline" class="{{ $iconSize }}" aria-hidden="true" />
                        <span class="sr-only">{{ __('Halaman pertama') }}</span>
                    </span>
                </li>
            @else
                <li>
                    <a href="{{ $paginator->url(1) }}" class="{{ $idleClass }}" aria-label="{{ __('Halaman pertama') }}">
                        <flux:icon name="chevron-double-left" variant="outline" class="{{ $iconSize }}" aria-hidden="true" />
                        <span class="sr-only">{{ __('Halaman pertama') }}</span>
                    </a>
                </li>
            @endif

            {{-- Halaman Sebelumnya --}}
            @if ($onFirstPage)
                <li>
                    <span aria-disabled="true" class="{{ $mutedClass }}">
                        <flux:icon name="chevron-left" variant="outline" class="{{ $iconSize }}" aria-hidden="true" />
                        <span class="sr-only">{{ __('Sebelumnya') }}</span>
                    </span>
                </li>
            @else
                <li>
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="{{ $idleClass }}" aria-label="{{ __('Sebelumnya') }}">
                        <flux:icon name="chevron-left" variant="outline" class="{{ $iconSize }}" aria-hidden="true" />
                        <span class="sr-only">{{ __('Sebelumnya') }}</span>
                    </a>
                </li>
            @endif

            {{-- Nomor Halaman (1, 2, ... n) --}}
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
                                <span class="{{ $currentClass }}">{{ $page }}</span>
                            </li>
                        @else
                            <li>
                                <a href="{{ $url }}" class="{{ $idleClass }}" aria-label="{{ __('Ke halaman :page', ['page' => $page]) }}">
                                    {{ $page }}
                                </a>
                            </li>
                        @endif
                    @endforeach
                @endif
            @endforeach

            {{-- Halaman Selanjutnya --}}
            @if ($paginator->hasMorePages())
                <li>
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="{{ $idleClass }}" aria-label="{{ __('Selanjutnya') }}">
                        <flux:icon name="chevron-right" variant="outline" class="{{ $iconSize }}" aria-hidden="true" />
                        <span class="sr-only">{{ __('Selanjutnya') }}</span>
                    </a>
                </li>
            @else
                <li>
                    <span aria-disabled="true" class="{{ $mutedClass }}">
                        <flux:icon name="chevron-right" variant="outline" class="{{ $iconSize }}" aria-hidden="true" />
                        <span class="sr-only">{{ __('Selanjutnya') }}</span>
                    </span>
                </li>
            @endif

            {{-- Halaman Terakhir --}}
            @if ($hasLastPage && ! $onLastPage)
                <li>
                    <a href="{{ $paginator->url($lastPage) }}" class="{{ $idleClass }}" aria-label="{{ __('Halaman terakhir') }}">
                        <flux:icon name="chevron-double-right" variant="outline" class="{{ $iconSize }}" aria-hidden="true" />
                        <span class="sr-only">{{ __('Halaman terakhir') }}</span>
                    </a>
                </li>
            @else
                <li>
                    <span aria-disabled="true" class="{{ $mutedClass }}">
                        <flux:icon name="chevron-double-right" variant="outline" class="{{ $iconSize }}" aria-hidden="true" />
                        <span class="sr-only">{{ __('Halaman terakhir') }}</span>
                    </span>
                </li>
            @endif
        </ul>
    </div>
</nav>
