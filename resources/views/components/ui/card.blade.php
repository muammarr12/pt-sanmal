@props([
    'href' => null,
    'padding' => 'p-4 sm:p-5',
    'shadow' => false,
    'as' => 'div',
])

@if ($href !== null)
    <a
        href="{{ $href }}"
        {{ $attributes->class([
            'block min-w-0 rounded-xl border border-sanmal-border bg-sanmal-surface-card text-[var(--sanmal-text-primary)] transition-colors duration-200',
            $shadow ? 'shadow-[var(--shadow-sanmal-card)] hover:shadow-[var(--shadow-sanmal-hover)]' : '',
            'dark:border-sanmal-border-dark/60 dark:bg-sanmal-surface-card-dark dark:hover:bg-sanmal-surface-elevated-dark dark:focus-visible:ring-offset-sanmal-surface-page-dark',
            'hover:bg-sanmal-surface-secondary/70 focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)] focus-visible:ring-offset-2 motion-reduce:transition-none',
            $padding,
        ]) }}
    >
        {{ $slot }}
    </a>
@else
    <{{ $as }}
        {{ $attributes->class([
            'min-w-0 rounded-xl border border-sanmal-border bg-sanmal-surface-card text-[var(--sanmal-text-primary)] transition-colors duration-200 motion-reduce:transition-none',
            $shadow ? 'shadow-[var(--shadow-sanmal-card)]' : '',
            'dark:border-sanmal-border-dark/60 dark:bg-sanmal-surface-card-dark',
            $padding,
        ]) }}
    >
        {{ $slot }}
    </{{ $as }}>
@endif
