<x-layouts::app :title="__('Akses tidak tersedia')">
    <x-ui.page max-width="2xl" class="min-h-[65dvh] justify-center text-center">
        <div class="mx-auto flex size-16 items-center justify-center rounded-2xl bg-sanmal-warning-surface text-sanmal-warning-text">
            <flux:icon name="lock-closed" class="size-7" aria-hidden="true" />
        </div>

        <div class="space-y-2">
            <p class="sanmal-numeric text-sm font-semibold text-sanmal-text-muted">403</p>
            <h1 class="text-2xl font-semibold tracking-tight text-sanmal-text-primary sm:text-3xl">
                {{ __('Akses tidak tersedia') }}
            </h1>
            <p class="mx-auto max-w-lg text-sm leading-relaxed text-sanmal-text-secondary sm:text-base">
                {{ __('Akun Anda tidak memiliki izin untuk membuka halaman ini. Kembali ke dashboard atau hubungi administrator jika Anda memerlukan akses.') }}
            </p>
        </div>

        <div class="flex flex-wrap justify-center gap-3">
            <x-ui.button :href="route('dashboard')" variant="primary" icon="home">
                {{ __('Kembali ke dashboard') }}
            </x-ui.button>
        </div>
    </x-ui.page>
</x-layouts::app>
