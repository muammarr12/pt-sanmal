@props([
    'title',
    'status',
    'statusColor' => 'zinc',
])

<section {{ $attributes->class(['flex h-full min-h-36 flex-col rounded-2xl bg-sanmal-surface-card p-4 sm:p-5 shadow-[0_2px_14px_-3px_rgba(14,59,107,0.07),0_1px_3px_rgba(0,0,0,0.04)] dark:bg-sanmal-surface-card-dark dark:shadow-[0_2px_14px_-3px_rgba(0,0,0,0.3),0_1px_3px_rgba(0,0,0,0.15)]']) }}>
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
