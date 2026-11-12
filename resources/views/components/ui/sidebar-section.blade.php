@props([
    'heading',
])

<div {{ $attributes->class('flex flex-col gap-0.5') }}>
    <div class="flex h-6 shrink-0 items-center px-3 pt-1.5 in-data-flux-sidebar-collapsed-desktop:h-auto in-data-flux-sidebar-collapsed-desktop:my-1.5 in-data-flux-sidebar-collapsed-desktop:p-0">
        <span class="text-[11px] font-semibold tracking-wider uppercase text-sanmal-text-sidebar-muted in-data-flux-sidebar-collapsed-desktop:hidden">
            {{ $heading }}
        </span>

        <flux:separator
            variant="subtle"
            class="mx-auto my-0 hidden w-6 in-data-flux-sidebar-collapsed-desktop:block"
            aria-hidden="true"
            data-test="sidebar-group-separator"
        />
    </div>

    {{ $slot }}
</div>
