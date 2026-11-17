@props([
    'title',
    'status',
    'statusColor' => 'zinc',
])

<section {{ $attributes->class(['flex h-full min-h-36 flex-col rounded-lg border border-sanmal-border bg-sanmal-surface-card p-4 sm:p-5 shadow-[var(--shadow-sanmal-card)] dark:border-sanmal-border-dark/60 dark:bg-sanmal-surface-card-dark dark:shadow-none']) }}>
    <div class="flex w-full min-w-0 items-center justify-between gap-2">
        @if (isset($header))
            {{ $header }}
        @else
            <flux:text class="min-w-0 text-sm">{{ $title }}</flux:text>
            <x-ui.badge :color="$statusColor" class="shrink-0 px-2 py-0.5 text-xs leading-4">{{ $status }}</x-ui.badge>
        @endif
    </div>

    <div class="mt-3 min-h-16 flex-1 text-sm">
        {{ $slot }}
    </div>
</section>
