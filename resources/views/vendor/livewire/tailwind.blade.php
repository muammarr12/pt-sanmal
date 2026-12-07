{{-- Pagination Livewire mengikuti gaya compact global SanMal.
     Variants:
       - 'integrated': Untuk tabel desktop (menyatu di dalam kartu tabel, tanpa border/shadow ganda)
       - 'minimal': Untuk halaman mobile / card-based (baris bersih tanpa border pembungkus kartu)
       - 'default': Otomatis responsif (clean minimalist di mobile, kartu kompak di desktop) --}}
@php
    $variant = $variant ?? 'default';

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

    $idleClass = 'inline-flex min-h-10 min-w-10 items-center justify-center rounded-lg px-2 text-xs font-medium text-sanmal-text-secondary transition-[transform,background-color,color] duration-150 hover:bg-sanmal-surface-secondary hover:text-sanmal-text-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)] active:scale-[0.97] dark:hover:bg-sanmal-surface-secondary-dark dark:hover:text-sanmal-text-primary-dark';
    $mutedClass = 'inline-flex min-h-10 min-w-10 cursor-not-allowed items-center justify-center rounded-lg text-sanmal-text-muted opacity-40 dark:text-sanmal-text-muted-dark';
    $currentClass = 'inline-flex min-h-10 min-w-10 items-center justify-center rounded-lg bg-sanmal-brand-blue px-2 text-xs font-semibold text-sanmal-brand-blue-foreground shadow-sm';

    $hasLastPage = method_exists($paginator, 'lastPage');
    $lastPage = $hasLastPage ? $paginator->lastPage() : null;
    $onFirstPage = $paginator->onFirstPage();
    $onLastPage = $hasLastPage ? ($paginator->currentPage() >= $lastPage) : ! $paginator->hasMorePages();

    $navClass = match ($variant) {
        'integrated' => 'w-full',
        'minimal', 'phone', 'tablet' => 'mt-3 mb-1 w-full',
        default => 'mt-3 mb-1 w-full',
    };

    $containerClass = match ($variant) {
        'integrated' => 'flex flex-col items-stretch gap-x-4 gap-y-2 sm:flex-row sm:flex-wrap sm:items-center sm:justify-between w-full',
        'minimal', 'phone', 'tablet' => 'flex flex-col items-stretch gap-x-4 gap-y-2 px-1 py-1 sm:flex-row sm:flex-wrap sm:items-center sm:justify-between w-full',
        default => 'flex flex-col items-stretch gap-x-4 gap-y-2 rounded-lg border-0 bg-transparent shadow-none px-1 py-1 sm:flex-row sm:flex-wrap sm:items-center sm:justify-between sm:border sm:border-sanmal-border sm:bg-sanmal-surface-card sm:px-3 sm:py-2 sm:shadow-[var(--shadow-sanmal-card)] dark:sm:border-sanmal-border-dark/60 dark:sm:bg-sanmal-surface-card-dark',
    };
@endphp

<nav role="navigation" aria-label="{{ __('Navigasi halaman') }}" class="{{ $navClass }}">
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

            {{-- Nomor Halaman (1, 2, ... n) --}}
            @foreach ($elements as $element)
                @if (is_string($element))
                    <li aria-disabled="true">
                        <span class="inline-flex items-center justify-center px-1 text-xs text-sanmal-text-muted dark:text-sanmal-text-muted-dark">{{ $element }}</span>
                    </li>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        <li wire:key="paginator-{{ $paginator->getPageName() }}-{{ $variant }}-page{{ $page }}">
                            @if ($page == $paginator->currentPage())
                                <span aria-current="page" class="{{ $currentClass }}">
                                    {{ $page }}
                                </span>
                            @else
                                <button type="button" wire:click="gotoPage({{ $page }}, '{{ $paginator->getPageName() }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}" class="{{ $idleClass }}" aria-label="{{ __('Ke halaman :page', ['page' => $page]) }}">
                                    {{ $page }}
                                </button>
                            @endif
                        </li>
                    @endforeach
                @endif
            @endforeach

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
