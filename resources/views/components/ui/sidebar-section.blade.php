@props([
    'heading',
])

<div {{ $attributes->class('flex flex-col gap-0.5') }}>
    <div class="flex h-6 shrink-0 items-center px-3 pt-0.5">
        <span class="text-xs font-semibold tracking-normal text-sanmal-text-sidebar-muted in-data-flux-sidebar-collapsed-desktop:hidden">
            {{ $heading }}
        </span>

        <flux:separator
            variant="subtle"
            class="ms-px my-0 hidden !w-5 shrink-0 in-data-flux-sidebar-collapsed-desktop:block"
            aria-hidden="true"
            data-test="sidebar-group-separator"
        />
    </div>

    {{ $slot }}
</div>
