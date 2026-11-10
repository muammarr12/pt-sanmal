<x-layouts::app :title="__('Tambah Location')">
    <x-ui.page max-width="2xl">
        <x-ui.page-header
            :title="__('Tambah Location')"
            :description="$selectedClient
                ? __('Location Site akan langsung terhubung dengan Client :client.', ['client' => $selectedClient->name])
                : ($officeMode
                    ? __('Tambahkan kantor internal SanMal tanpa menghubungkannya ke Client.')
                    : __('Daftarkan Site milik Client atau kantor internal SanMal.'))"
        >
            <x-ui.button
                :href="$selectedClient ? route('admin.clients.show', $selectedClient) : route('admin.clients.index')"
                variant="outline"
                icon="arrow-left"
            >
                {{ __('Kembali') }}
            </x-ui.button>
        </x-ui.page-header>

        <x-admin.flash-message />

        <x-ui.card padding="p-5 sm:p-6">
        <form
            method="POST"
            action="{{ route('admin.locations.store') }}"
            class="space-y-6"
        >
            @csrf

            <section aria-labelledby="location-identity-heading" class="space-y-3">
                <div>
                    <flux:heading id="location-identity-heading" level="2" size="lg">{{ __('Informasi lokasi') }}</flux:heading>
                    <flux:text class="mt-1 text-sm leading-relaxed">{{ __('Tentukan pemilik dan nama lokasi yang akan dikelola.') }}</flux:text>
                </div>

            @if ($selectedClient)
                <input type="hidden" name="client_id" value="{{ $selectedClient->id }}">
                <input type="hidden" name="type" value="site">

                <div class="rounded-[var(--sanmal-dialect-radius)] bg-sanmal-surface-inset p-3 text-sm">
                    <p class="text-xs text-[var(--sanmal-text-muted)]">{{ __('Client') }}</p>
                    <p class="font-medium tabular-nums">{{ $selectedClient->name }} ({{ $selectedClient->code }})</p>
                </div>
            @elseif ($officeMode)
                <input type="hidden" name="client_id" value="">
                <input type="hidden" name="type" value="office">

                <div class="rounded-[var(--sanmal-dialect-radius)] bg-sanmal-surface-inset p-3 text-sm">
                    <p class="text-xs text-[var(--sanmal-text-muted)]">{{ __('Jenis Location') }}</p>
                    <p class="font-medium">{{ __('Office Internal SanMal') }}</p>
                </div>
            @else
                <x-ui.select
                    name="type"
                    :label="__('Jenis Location')"
                    :value="old('type', 'site')"
                >
                    <flux:select.option value="site">{{ __('Site / lapangan') }}</flux:select.option>
                    <flux:select.option value="office">{{ __('Office Internal') }}</flux:select.option>
                </x-ui.select>

                <x-ui.select
                    name="client_id"
                    :label="__('Client pemilik Site')"
                    :value="old('client_id', '')"
                    :description="__('Site wajib memiliki Client. Office internal tidak boleh memiliki Client.')"
                >
                    <flux:select.option value="">{{ __('— Tidak ada Client (Office) —') }}</flux:select.option>
                    @foreach ($clients as $client)
                        <flux:select.option value="{{ $client->id }}">
                            {{ $client->name }} ({{ $client->code }})
                        </flux:select.option>
                    @endforeach
                </x-ui.select>
            @endif

            <x-ui.input
                name="name"
                :label="__('Nama Location')"
                :value="old('name')"
                required
            />

            </section>

            <x-admin.location-address-picker />

            <section aria-labelledby="location-settings-heading" class="space-y-3 border-t border-sanmal-border pt-5 dark:border-sanmal-border-dark">
                <div>
                    <flux:heading id="location-settings-heading" level="2" size="lg">{{ __('Pengaturan lokasi') }}</flux:heading>
                    <flux:text class="mt-1 text-sm leading-relaxed">{{ __('Atur zona waktu yang digunakan untuk pencatatan absensi.') }}</flux:text>
                </div>
            <x-ui.input
                name="timezone"
                :label="__('Timezone lokasi')"
                :value="old('timezone', 'Asia/Makassar')"
                placeholder="Asia/Makassar"
                required
                :description="__('Gunakan identifier zona waktu IANA, misalnya Asia/Makassar atau Asia/Jakarta.')"
            />

            <input type="hidden" name="is_active" value="1">
            </section>

            <div class="flex flex-col-reverse gap-2 border-t border-sanmal-border pt-5 sm:flex-row sm:justify-end dark:border-sanmal-border-dark">
                <x-ui.button
                    :href="$selectedClient ? route('admin.clients.show', $selectedClient) : route('admin.clients.index')"
                    variant="outline"
                >
                    {{ __('Batal') }}
                </x-ui.button>
                <x-ui.button type="submit">
                    {{ __('Simpan Location') }}
                </x-ui.button>
            </div>
        </form>
        </x-ui.card>
    </x-ui.page>
</x-layouts::app>
