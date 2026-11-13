<x-layouts::app.sidebar :title="$title ?? null">
    <flux:main class="w-full min-w-0 flex-1 bg-sanmal-surface-page p-0 text-sanmal-text-primary lg:ms-0">
        {{ $slot }}
    </flux:main>
</x-layouts::app.sidebar>
