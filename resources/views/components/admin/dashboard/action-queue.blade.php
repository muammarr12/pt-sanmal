{{--
    Kontrak eksplisit:
    - $items: koleksi baris antrean (key, label, description, emptyDescription, href, icon,
      activeSurfaceClass, activeCountClass, count) — disusun oleh components/admin/dashboard/overview.blade.php.
    - Scope Alpine induk (pages/dashboard.blade.php) menyediakan objek reaktif `metrics`;
      item.key harus cocok dengan key di `metrics` agar hitungan ikut berubah saat event Echo tiba.
--}}
@props([
    'items',
])

@php
    $totalCount = $items->sum('count');
@endphp

<section
    aria-labelledby="admin-queue-heading"
    class="min-w-0 xl:h-full"
    x-data="{ items: @js($items), totalPending() { return this.items.reduce((sum, item) => sum + (this.metrics[item.key] ?? 0), 0); } }"
>
    <div class="flex h-full min-w-0 flex-col overflow-hidden rounded-xl border border-sanmal-border bg-sanmal-surface-card dark:border-sanmal-border-dark dark:bg-sanmal-surface-card-dark">
        <div class="flex flex-wrap items-center justify-between gap-2.5 border-b border-sanmal-border px-4 py-4 dark:border-sanmal-border-dark sm:px-5">
            <div class="min-w-0">
                <h2 id="admin-queue-heading" class="text-base font-semibold tracking-tight text-[var(--sanmal-text-primary)]">{{ __('Antrean tindakan') }}</h2>
                <p class="mt-0.5 text-xs text-[var(--sanmal-text-muted)]">{{ __('Butuh keputusan') }}</p>
            </div>
            <span
                class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium sanmal-numeric shrink-0"
                x-bind:class="totalPending() > 0
                    ? 'bg-sanmal-warning-surface text-sanmal-warning-text'
                    : 'bg-sanmal-neutral-surface text-[var(--sanmal-text-secondary)]'"
            >
                <span class="size-1.5 rounded-full" x-bind:class="totalPending() > 0 ? 'bg-sanmal-warning' : 'bg-[var(--sanmal-text-muted)]'" aria-hidden="true"></span>
                <span x-text="totalPending() > 0 ? totalPending() + ' {{ __('item aktif') }}' : '{{ __('Semua tertangani') }}'">
                    {{ $totalCount > 0 ? $totalCount.' '.__('item aktif') : __('Semua tertangani') }}
                </span>
            </span>
        </div>
        <nav aria-label="{{ __('Antrean tindakan') }}" class="flex-1 divide-y divide-sanmal-border dark:divide-sanmal-border-dark">
            @foreach ($items as $item)
                <a
                    href="{{ $item['href'] }}"
                    wire:navigate
                    class="group flex min-w-0 items-center gap-3 px-4 py-3.5 transition-colors hover:bg-sanmal-surface-secondary/70 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-[var(--sanmal-focus)] motion-reduce:transition-none sm:px-5"
                    x-bind:class="metrics['{{ $item['key'] }}'] === 0 ? 'opacity-75 hover:opacity-100' : ''"
                >
                    <span
                        class="flex size-9 shrink-0 items-center justify-center rounded-lg"
                        x-bind:class="metrics['{{ $item['key'] }}'] > 0 ? '{{ $item['activeSurfaceClass'] }}' : 'bg-sanmal-surface-secondary text-[var(--sanmal-text-muted)]'"
                    >
                        <flux:icon name="{{ $item['icon'] }}" class="size-4.5" aria-hidden="true" />
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-sm font-medium text-[var(--sanmal-text-primary)]">{{ $item['label'] }}</span>
                        <span
                            class="block text-xs text-[var(--sanmal-text-muted)]"
                            x-text="metrics['{{ $item['key'] }}'] > 0 ? '{{ $item['description'] }}' : '{{ $item['emptyDescription'] }}'"
                        >{{ $item['count'] > 0 ? $item['description'] : $item['emptyDescription'] }}</span>
                    </span>
                    <span
                        class="text-lg font-semibold sanmal-numeric"
                        x-bind:class="metrics['{{ $item['key'] }}'] > 0 ? '{{ $item['activeCountClass'] }}' : 'text-[var(--sanmal-text-muted)]'"
                        x-text="metrics['{{ $item['key'] }}']"
                    >{{ $item['count'] }}</span>
                    <flux:icon name="chevron-right" class="size-4 shrink-0 text-[var(--sanmal-text-muted)] transition-transform motion-reduce:transition-none group-hover:translate-x-0.5" aria-hidden="true" />
                </a>
            @endforeach
        </nav>

        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-sanmal-border bg-sanmal-surface-primary px-4 py-3 text-xs dark:border-sanmal-border-dark dark:bg-sanmal-surface-secondary-dark/60 sm:px-5">
            <span class="text-[var(--sanmal-text-muted)]">{{ __('Semua jenis pengajuan') }}</span>
            <a href="{{ route('admin.pengajuan') }}" wire:navigate class="sanmal-link font-semibold">{{ __('Buka pusat pengajuan') }}</a>
        </div>
    </div>
</section>
