@props([
    'href' => null,
    'padding' => 'p-4',
])

@if ($href !== null)
    <a
        href="{{ $href }}"
        {{ $attributes->class([
            'block min-w-0 rounded-[var(--sanmal-dialect-radius-lg)] border border-sanmal-border bg-sanmal-surface-card text-[var(--sanmal-text-primary)] transition-colors',
            'hover:border-accent hover:bg-sanmal-surface-secondary focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)] focus-visible:ring-offset-2',
            '   ',
            $padding,
        ]) }}
    >
        {{ $slot }}
    </a>
@else
    <div
        {{ $attributes->class([
            'min-w-0 rounded-[var(--sanmal-dialect-radius-lg)] border border-sanmal-border bg-sanmal-surface-card text-[var(--sanmal-text-primary)]',
            ' ',
            $padding,
        ]) }}
    >
        {{ $slot }}
    </div>
@endif
