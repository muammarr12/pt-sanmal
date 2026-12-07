@props([
    'padding' => 'p-6 sm:p-7',
])

<div {{ $attributes->class([
    'w-full rounded-xl border border-sanmal-border bg-sanmal-surface-card text-[var(--sanmal-text-primary)] shadow-[var(--shadow-sanmal-card)] dark:border-sanmal-border-dark dark:bg-sanmal-surface-card-dark dark:shadow-none',
    $padding,
]) }}>
    {{ $slot }}
</div>
