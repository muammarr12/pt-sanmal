@props([
    'title',
    'description' => null,
    'headingSize' => 'xl',
    'mobileActionsInline' => false,
])

<header {{ $attributes->class(['flex min-w-0 pb-1', $mobileActionsInline ? 'flex-row items-start justify-between gap-3' : 'flex-col gap-3.5 sm:gap-4 md:flex-row md:items-center md:justify-between']) }}>
    <div class="min-w-0 flex-1">
        <flux:heading :size="$headingSize" level="1" class="text-sanmal-text-primary tracking-tight font-semibold">{{ $title }}</flux:heading>
        @if ($description)
            <flux:text class="mt-1.5 max-w-3xl text-sm leading-relaxed text-sanmal-text-secondary">{{ $description }}</flux:text>
        @endif
    </div>

    @if ($slot->isNotEmpty())
        <div @class(['flex flex-wrap items-center gap-2.5 sm:gap-3 md:shrink-0 md:justify-end', 'w-auto shrink-0 justify-end' => $mobileActionsInline, 'w-full md:w-auto' => ! $mobileActionsInline])>
            {{ $slot }}
        </div>
    @endif
</header>
