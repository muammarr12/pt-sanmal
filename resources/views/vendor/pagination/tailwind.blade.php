{{-- Default pagination stays unchanged; compact is opt-in per page. --}}
@php
    $isCompact = $compact ?? false;
    $paginationLabel = $label ?? __('Navigasi halaman');
@endphp

<nav role="navigation" aria-label="{{ $paginationLabel }}" class="{{ $isCompact ? 'mt-3 mb-1' : 'mt-6 mb-2' }}">
    <ul class="flex flex-wrap items-center justify-center {{ $isCompact ? 'gap-1' : 'gap-1.5' }}">
        @if ($paginator->onFirstPage())
            <li>
                <span class="inline-flex min-h-11 min-w-11 cursor-not-allowed items-center justify-center {{ $isCompact ? 'rounded-lg' : 'rounded-full' }} text-sanmal-text-muted opacity-50 dark:text-sanmal-text-muted-dark">
                    <flux:icon name="chevron-left" variant="outline" class="{{ $isCompact ? 'size-4' : 'size-5' }}" aria-hidden="true" />
                    <span class="sr-only">{{ __('Sebelumnya') }}</span>
                </span>
            </li>
        @else
            <li>
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev"
                    class="{{ $isCompact ? 'inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg text-sanmal-text-secondary hover:bg-sanmal-surface-secondary hover:text-sanmal-text-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)]' : 'inline-flex min-h-11 min-w-11 items-center justify-center rounded-full bg-sanmal-surface-card text-sanmal-text-secondary shadow-[0_1px_3px_rgba(0,0,0,0.06),0_2px_8px_-2px_rgba(14,59,107,0.10)] transition-all duration-200 hover:-translate-y-0.5 hover:bg-sanmal-surface-secondary hover:text-sanmal-text-primary hover:shadow-[0_4px_12px_-2px_rgba(14,59,107,0.16)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)] dark:bg-sanmal-surface-card-dark dark:text-sanmal-text-secondary-dark' }}">
                    <flux:icon name="chevron-left" variant="outline" class="{{ $isCompact ? 'size-4' : 'size-5' }}" aria-hidden="true" />
                    <span class="sr-only">{{ __('Sebelumnya') }}</span>
                </a>
            </li>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <li aria-disabled="true">
                    <span class="inline-flex min-h-11 min-w-11 items-center justify-center {{ $isCompact ? 'rounded-lg' : 'rounded-full' }} text-sm text-sanmal-text-muted dark:text-sanmal-text-muted-dark">{{ $element }}</span>
                </li>
            @endif

            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <li aria-current="page">
                            <span class="{{ $isCompact ? 'inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg bg-sanmal-surface-secondary px-2 text-[var(--sanmal-text-primary)] ring-1 ring-sanmal-border dark:bg-sanmal-surface-secondary-dark' : 'inline-flex min-h-11 min-w-11 items-center justify-center rounded-full bg-sanmal-brand-blue px-3 text-sm font-semibold text-sanmal-brand-blue-foreground shadow-[0_2px_8px_-2px_rgba(14,59,107,0.35)] dark:bg-sanmal-brand-blue dark:text-sanmal-brand-blue-foreground' }} {{ $isCompact ? 'text-sm font-semibold' : '' }}">
                                {{ $page }}
                            </span>
                        </li>
                    @else
                        <li>
                            <a href="{{ $url }}"
                                class="{{ $isCompact ? 'inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg px-2 text-sm font-medium text-sanmal-text-secondary sanmal-numeric transition-colors hover:bg-sanmal-surface-secondary hover:text-sanmal-text-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)]' : 'inline-flex min-h-11 min-w-11 items-center justify-center rounded-full bg-sanmal-surface-card px-2.5 text-sm font-medium text-sanmal-text-secondary sanmal-numeric shadow-[0_1px_3px_rgba(0,0,0,0.06),0_2px_8px_-2px_rgba(14,59,107,0.10)] transition-all duration-200 hover:-translate-y-0.5 hover:bg-sanmal-surface-secondary hover:text-sanmal-text-primary hover:shadow-[0_4px_12px_-2px_rgba(14,59,107,0.16)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)] dark:bg-sanmal-surface-card-dark dark:text-sanmal-text-secondary-dark' }}"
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
                    class="inline-flex min-h-11 min-w-11 items-center justify-center {{ $isCompact ? 'rounded-lg bg-transparent shadow-none hover:translate-y-0 hover:shadow-none' : 'rounded-full bg-sanmal-surface-card shadow-[0_1px_3px_rgba(0,0,0,0.06),0_2px_8px_-2px_rgba(14,59,107,0.10)] transition-all duration-200 hover:-translate-y-0.5 hover:shadow-[0_4px_12px_-2px_rgba(14,59,107,0.16)]' }} text-sanmal-text-secondary transition-colors hover:bg-sanmal-surface-secondary hover:text-sanmal-text-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)] dark:bg-sanmal-surface-card-dark dark:text-sanmal-text-secondary-dark">
                    <flux:icon name="chevron-right" variant="outline" class="{{ $isCompact ? 'size-4' : 'size-5' }}" aria-hidden="true" />
                    <span class="sr-only">{{ __('Selanjutnya') }}</span>
                </a>
            </li>
        @else
            <li>
                <span class="inline-flex min-h-11 min-w-11 cursor-not-allowed items-center justify-center {{ $isCompact ? 'rounded-lg' : 'rounded-full' }} text-sanmal-text-muted opacity-50 dark:text-sanmal-text-muted-dark">
                    <flux:icon name="chevron-right" variant="outline" class="{{ $isCompact ? 'size-4' : 'size-5' }}" aria-hidden="true" />
                    <span class="sr-only">{{ __('Selanjutnya') }}</span>
                </span>
            </li>
        @endif
    </ul>
</nav>
