<x-layouts::app :title="__('Tambah Client')">
    <x-ui.page max-width="2xl" class="pb-[env(safe-area-inset-bottom,0px)] lg:pb-0">
        <x-admin.page-header
            :title="__('Tambah Client')"
            :description="__('Masukkan identitas dan kontak dasar Client. Lokasi Site dapat ditambahkan di halaman detail setelah Client dibuat.')"
        >
            <x-ui.button
                :href="route('admin.klien.index')"
                variant="outline"
                size="sm"
                icon="arrow-left"
                class="w-full justify-center md:w-auto"
            >
                {{ __('Kembali ke Daftar Client') }}
            </x-ui.button>
        </x-admin.page-header>

        <x-admin.flash-message />

        <x-ui.card padding="p-5 sm:p-6">
            @include('pages::admin.klien._form', [
                'action' => route('admin.klien.store'),
                'method' => 'POST',
                'cancelUrl' => route('admin.klien.index'),
                'submitLabel' => __('Simpan Client'),
                'client' => null,
                'showAddressField' => false,
            ])
        </x-ui.card>
    </x-ui.page>
</x-layouts::app>
