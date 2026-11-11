@props([
    'href' => null,
    'padding' => 'p-4 sm:p-5',
    'shadow' => true,
])

@if ($href !== null)
    <a
        href="{{ $href }}"
        {{ $attributes->class([
            'block min-w-0 rounded-xl bg-sanmal-surface-card text-[var(--sanmal-text-primary)] transition-all duration-200',
            $shadow ? 'shadow-[0_2px_12px_-4px_rgba(14,59,107,0.06),0_1px_3px_rgba(0,0,0,0.04)] hover:shadow-[0_8px_24px_-4px_rgba(14,59,107,0.12),0_2px_6px_rgba(0,0,0,0.06)] hover:-translate-y-0.5' : '',
            'dark:bg-sanmal-surface-card-dark dark:hover:bg-sanmal-surface-elevated-dark dark:shadow-none dark:hover:shadow-none dark:focus-visible:ring-offset-sanmal-surface-page-dark',
            'hover:bg-sanmal-surface-secondary focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)] focus-visible:ring-offset-2',
            $padding,
        ]) }}
    >
        {{ $slot }}
    </a>
@else
    <div
        {{ $attributes->class([
            'min-w-0 rounded-xl bg-sanmal-surface-card text-[var(--sanmal-text-primary)] transition-shadow duration-200',
            $shadow ? 'shadow-[0_2px_12px_-4px_rgba(14,59,107,0.06),0_1px_3px_rgba(0,0,0,0.04)]' : '',
            'dark:bg-sanmal-surface-card-dark dark:shadow-none',
            $padding,
        ]) }}
    >
        {{ $slot }}
    </div>
@endif
