@props([
    'heading',
])

<div {{ $attributes->class('flex flex-col gap-0.5') }}>
    <div class="flex h-6 shrink-0 items-center gap-2 px-3 pt-0.5">
        <span class="text-xs font-semibold tracking-wide text-sanmal-text-sidebar-muted in-data-flux-sidebar-collapsed-desktop:hidden">
            {{ $heading }}
        </span>

        {{-- Garis datum: judul grup diikuti hairline yang mengisi sisa lebar, seperti pemisah pada panel auth. --}}
        <span class="h-px min-w-0 flex-1 bg-white/12 in-data-flux-sidebar-collapsed-desktop:hidden" aria-hidden="true"></span>

        <flux:separator
            variant="subtle"
            class="ms-px my-0 hidden !w-5 shrink-0 !bg-white/15 in-data-flux-sidebar-collapsed-desktop:block"
            aria-hidden="true"
            data-test="sidebar-group-separator"
        />
    </div>

    {{ $slot }}
</div>
