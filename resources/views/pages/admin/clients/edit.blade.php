<x-layouts::app :title="__('Ubah Client')">
    <x-ui.page max-width="2xl">
        <x-ui.page-header
            :title="__('Ubah Client')"
            :description="__('Perbarui identitas client.')"
        >
            <x-ui.button
                :href="route('admin.clients.show', $client)"
                variant="outline"
                icon="arrow-left"
            >
                {{ __('Kembali ke Detail Client') }}
            </x-ui.button>
        </x-ui.page-header>

        <x-admin.flash-message />

        <x-ui.card padding="p-5 sm:p-6">
        <form
            method="POST"
            action="{{ route('admin.clients.update', $client) }}"
            class="space-y-4"
        >
            @csrf
            @method('PUT')

            <x-ui.input
                name="code"
                :label="__('Kode client')"
                :value="old('code', $client->code)"
                required
            />

            <x-ui.input
                name="name"
                :label="__('Nama client')"
                :value="old('name', $client->name)"
                required
            />

            <x-ui.textarea
                name="address"
                :label="__('Alamat')"
                :rows="3"
            >{{ old('address', $client->address) }}</x-ui.textarea>

            <x-ui.input
                name="phone"
                :label="__('Nomor telepon')"
                :value="old('phone', $client->phone)"
            />

            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <x-ui.button
                    :href="route('admin.clients.show', $client)"
                    variant="outline"
                >
                    {{ __('Batal') }}
                </x-ui.button>
                <x-ui.button type="submit">
                    {{ __('Simpan perubahan') }}
                </x-ui.button>
            </div>
        </form>
        </x-ui.card>
    </x-ui.page>
</x-layouts::app>
