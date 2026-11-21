<x-layouts::app :title="__('Halaman tidak ditemukan')">
    <x-ui.page max-width="2xl" class="min-h-[65dvh] justify-center text-center">
        <div class="mx-auto flex size-16 items-center justify-center rounded-2xl bg-sanmal-surface-secondary text-sanmal-brand-blue">
            <flux:icon name="magnifying-glass" class="size-7" aria-hidden="true" />
        </div>

        <div class="space-y-2">
            <p class="sanmal-numeric text-sm font-semibold text-sanmal-text-muted">404</p>
            <h1 class="text-2xl font-semibold tracking-tight text-sanmal-text-primary sm:text-3xl">
                {{ __('Halaman tidak ditemukan') }}
            </h1>
            <p class="mx-auto max-w-lg text-sm leading-relaxed text-sanmal-text-secondary sm:text-base">
                {{ __('Alamat ini mungkin sudah berubah atau tidak tersedia. Kembali ke dashboard untuk melanjutkan pekerjaan Anda.') }}
            </p>
        </div>

        <div class="flex flex-wrap justify-center gap-3">
            <x-ui.button :href="route('dashboard')" variant="primary" icon="home">
                {{ __('Kembali ke dashboard') }}
            </x-ui.button>
        </div>
    </x-ui.page>
</x-layouts::app>
