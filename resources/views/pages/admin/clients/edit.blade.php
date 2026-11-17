<x-layouts::app :title="__('Ubah Client')">
    <x-ui.page max-width="2xl">
        <x-admin.page-header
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
        </x-admin.page-header>

        <x-admin.flash-message />

        <x-ui.card padding="p-5 sm:p-6">
            <form
                method="POST"
                action="{{ route('admin.clients.update', $client) }}"
                class="space-y-6"
            >
                @csrf
                @method('PUT')

                <section aria-labelledby="client-identity-heading" class="space-y-5">
                    <div>
                        <flux:heading id="client-identity-heading" level="2" size="lg" class="text-sanmal-text-primary">{{ __('Identitas Client') }}</flux:heading>
                        <flux:text class="mt-1 text-sm leading-relaxed text-sanmal-text-secondary">{{ __('Kode dan nama yang digunakan untuk mengenali Client.') }}</flux:text>
                    </div>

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
                </section>

                <section aria-labelledby="client-contact-heading" class="space-y-5">
                    <div>
                        <flux:heading id="client-contact-heading" level="2" size="lg" class="text-sanmal-text-primary">{{ __('Informasi kontak') }}</flux:heading>
                        <flux:text class="mt-1 text-sm leading-relaxed text-sanmal-text-secondary">{{ __('Alamat dan nomor telepon untuk komunikasi dengan Client.') }}</flux:text>
                    </div>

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
                </section>

                <div class="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-end">
                    <x-ui.button
                        :href="route('admin.clients.show', $client)"
                        variant="outline"
                        size="sm"
                    >
                        {{ __('Batal') }}
                    </x-ui.button>
                    <x-ui.button type="submit" size="sm" variant="primary">
                        {{ __('Simpan perubahan') }}
                    </x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </x-ui.page>
</x-layouts::app>
