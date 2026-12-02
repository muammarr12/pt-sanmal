<x-layouts::app :title="__('Ubah Proyek')">
    <x-ui.page max-width="2xl" class="pb-[env(safe-area-inset-bottom,0px)] lg:pb-0">
        <x-admin.page-header
            :title="__('Ubah Proyek')"
            :description="__('Perbarui data, jenis layanan, periode, atau status untuk :name.', ['name' => $project->name])"
        >
            <x-ui.button :href="route('admin.proyek.show', $project)" variant="outline" icon="arrow-left" size="sm" class="w-full justify-center md:w-auto">
                {{ __('Kembali ke Detail Proyek') }}
            </x-ui.button>
        </x-admin.page-header>

        <x-admin.flash-message />

        @include('pages::admin.proyek._form', [
            'action' => route('admin.proyek.update', $project),
            'method' => 'PUT',
            'project' => $project,
        ])
    </x-ui.page>
</x-layouts::app>
