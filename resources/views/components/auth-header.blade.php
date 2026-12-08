@props([
    'title',
    'description',
    'mobileContext' => null,
])

<div class="flex flex-col items-start gap-2.5 text-start">
    <flux:heading size="xl" level="1" class="text-2xl font-bold leading-tight tracking-tight text-[var(--sanmal-text-primary)] sm:text-3xl">
        {{ $title }}
    </flux:heading>
    @if (filled($mobileContext))
        <p class="max-w-[38rem] text-sm leading-relaxed text-[var(--sanmal-text-secondary)] lg:hidden">
            {{ $mobileContext }}
        </p>
    @endif
    <flux:subheading class="max-w-[38rem] text-sm leading-relaxed text-[var(--sanmal-text-secondary)] sm:text-base">
        {{ $description }}
    </flux:subheading>
</div>
