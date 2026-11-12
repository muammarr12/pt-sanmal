@props([
    'href' => null,
    'padding' => 'p-4 sm:p-5',
    'shadow' => true,
    'as' => 'div',
])

@if ($href !== null)
    <a
        href="{{ $href }}"
        {{ $attributes->class([
            'block min-w-0 rounded-2xl bg-sanmal-surface-card text-[var(--sanmal-text-primary)] transition-all duration-200',
            $shadow ? 'shadow-[var(--shadow-sanmal-card)] hover:shadow-[var(--shadow-sanmal-hover)] hover:-translate-y-0.5' : '',
            'dark:bg-sanmal-surface-card-dark dark:hover:bg-sanmal-surface-elevated-dark dark:border dark:border-sanmal-border-dark/40 dark:focus-visible:ring-offset-sanmal-surface-page-dark',
            'hover:bg-sanmal-surface-secondary/70 focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)] focus-visible:ring-offset-2',
            $padding,
        ]) }}
    >
        {{ $slot }}
    </a>
@else
    <{{ $as }}
        {{ $attributes->class([
            'min-w-0 rounded-2xl bg-sanmal-surface-card text-[var(--sanmal-text-primary)] transition-shadow duration-200',
            $shadow ? 'shadow-[var(--shadow-sanmal-card)]' : '',
            'dark:bg-sanmal-surface-card-dark dark:border dark:border-sanmal-border-dark/40',
            $padding,
        ]) }}
    >
        {{ $slot }}
    </{{ $as }}>
@endif
