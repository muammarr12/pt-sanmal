<x-layouts::app :title="__('Tambah Proyek')">
    <x-ui.page max-width="2xl" class="pb-[env(safe-area-inset-bottom,0px)] lg:pb-0">
        <x-admin.page-header
            :title="__('Tambah Proyek')"
            :description="__('Daftarkan pekerjaan kalibrasi atau pelatihan untuk satu Client dan satu lokasi Site.')"
        >
            <x-ui.button :href="route('admin.proyek.index')" variant="outline" icon="arrow-left" size="sm" class="w-full justify-center md:w-auto">
                {{ __('Kembali ke Daftar Proyek') }}
            </x-ui.button>
        </x-admin.page-header>

        <x-admin.flash-message />

        @include('pages::admin.proyek._form', [
            'action' => route('admin.proyek.store'),
            'method' => 'POST',
            'project' => null,
        ])
    </x-ui.page>
</x-layouts::app>
