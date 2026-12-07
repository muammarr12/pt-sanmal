@props([
    'href',
    'title',
    'subtitle' => null,
    'icon',
])

<a
    href="{{ $href }}"
    wire:navigate
    {{ $attributes->class([
        'sanmal-employee-interactive-tile group flex min-h-14 min-w-0 items-center gap-2.5 rounded-xl px-3 py-2.5 text-left',
    ]) }}
>
    <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-sanmal-surface-inset text-sanmal-link transition-colors group-hover:bg-sanmal-brand-blue group-hover:text-white dark:group-hover:bg-sanmal-focus dark:group-hover:text-sanmal-surface-page-dark">
        <flux:icon :name="$icon" class="size-4.5" aria-hidden="true" />
    </span>
    <span class="min-w-0 flex-1">
        <span class="block truncate text-sm font-semibold text-[var(--sanmal-text-primary)]">{{ $title }}</span>
        @if ($subtitle)
            <span class="block truncate text-xs text-[var(--sanmal-text-muted)]">{{ $subtitle }}</span>
        @endif
    </span>
    <flux:icon name="chevron-right" class="size-4 shrink-0 text-[var(--sanmal-text-muted)] transition-transform motion-reduce:transition-none group-hover:translate-x-0.5" aria-hidden="true" />
</a>
