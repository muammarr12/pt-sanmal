@props([
    'title',
    'description',
    'mobileContext' => null,
])

<div class="flex flex-col items-start gap-3 text-start">
    <flux:heading size="xl" level="1" class="text-3xl font-semibold leading-tight tracking-tight text-sanmal-text-primary dark:text-sanmal-text-primary-dark">
        {{ $title }}
    </flux:heading>
    @if (filled($mobileContext))
        <p class="max-w-[38rem] text-sm leading-relaxed text-sanmal-text-secondary dark:text-sanmal-text-secondary-dark lg:hidden">
            {{ $mobileContext }}
        </p>
    @endif
    <flux:subheading class="max-w-[38rem] text-[15px] leading-relaxed text-sanmal-text-secondary dark:text-sanmal-text-secondary-dark">
        {{ $description }}
    </flux:subheading>
</div>
