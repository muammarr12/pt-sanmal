@props([
    'title',
    'description' => null,
    'headingSize' => 'xl',
])

<header {{ $attributes->class(['flex flex-col gap-3 md:flex-row md:items-start md:justify-between min-w-0']) }}>
    <div class="min-w-0 flex-1">
        <flux:heading :size="$headingSize" level="1" class="text-sanmal-text-primary">{{ $title }}</flux:heading>
        @if ($description)
            <flux:text class="mt-1 max-w-3xl text-sm leading-relaxed text-sanmal-text-secondary">{{ $description }}</flux:text>
        @endif
    </div>

    @if ($slot->isNotEmpty())
        <div class="flex w-full flex-wrap items-center gap-2 md:w-auto md:shrink-0 md:justify-end">
            {{ $slot }}
        </div>
    @endif
</header>
