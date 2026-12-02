<x-layouts::app :title="__('Master Proyek')">
    <x-ui.page class="pb-[env(safe-area-inset-bottom,0px)] lg:pb-0">
        <x-admin.page-header
            :title="__('Master Proyek')"
            :description="__('Kelola proyek jasa kalibrasi dan pelatihan beserta Client dan lokasi Site-nya.')"
        >
            <x-ui.button href="{{ route('admin.proyek.create') }}" variant="primary" icon="plus">{{ __('Tambah proyek') }}</x-ui.button>
        </x-admin.page-header>

        <x-admin.flash-message />

        <livewire:admin.project-directory />
    </x-ui.page>
</x-layouts::app>
