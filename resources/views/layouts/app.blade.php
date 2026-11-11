<x-layouts::app.sidebar :title="$title ?? null">
    <flux:main class="min-w-0 bg-sanmal-surface-page p-0 text-sanmal-text-primary lg:ms-0  ">
        {{ $slot }}
    </flux:main>
</x-layouts::app.sidebar>
