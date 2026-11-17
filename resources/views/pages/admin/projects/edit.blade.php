<x-layouts::app :title="__('Ubah Proyek')">
    <x-ui.page max-width="2xl">
        <x-admin.page-header
            :title="__('Ubah Proyek')"
            :description="__('Perbarui data, jenis layanan, periode, atau status proyek.')"
        >
            <x-ui.button :href="route('admin.projects.index')" variant="outline" icon="arrow-left" size="sm">
                {{ __('Kembali ke Daftar Proyek') }}
            </x-ui.button>
        </x-admin.page-header>

        <x-admin.flash-message />

        @include('pages::admin.projects._form', [
            'action' => route('admin.projects.update', $project),
            'method' => 'PUT',
            'project' => $project,
        ])
    </x-ui.page>
</x-layouts::app>
