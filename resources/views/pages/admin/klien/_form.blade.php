<form
    method="POST"
    action="{{ $action }}"
    class="space-y-6"
>
    @csrf
    @if (($method ?? 'POST') === 'PUT')
        @method('PUT')
    @endif

    @if ($errors->any())
        <div
            role="alert"
            class="rounded-lg border border-sanmal-danger/30 bg-sanmal-danger-surface px-4 py-3 text-sm text-[var(--sanmal-danger-text)]"
        >
            <p class="font-semibold">{{ __('Periksa kembali isian berikut sebelum menyimpan:') }}</p>
            <ul class="mt-1.5 list-disc space-y-0.5 ps-5 text-xs leading-relaxed">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section aria-labelledby="client-identity-heading" class="space-y-4">
        <div>
            <flux:heading id="client-identity-heading" level="2" size="lg" class="text-sanmal-text-primary">
                {{ __('Identitas Client') }}
            </flux:heading>
            <flux:text class="mt-1 text-sm leading-relaxed text-sanmal-text-secondary">
                {{ __('Kode dan nama resmi perusahaan atau instansi untuk identifikasi data client.') }}
            </flux:text>
        </div>

        <div class="grid min-w-0 grid-cols-1 gap-4 sm:grid-cols-3 sm:gap-5">
            <div class="min-w-0 sm:col-span-1">
                <x-ui.input
                    name="code"
                    :label="__('Kode client')"
                    :value="old('code', $client?->code)"
                    :description="__('Kode unik singkat, otomatis huruf kapital (maks. 50 karakter).')"
                    placeholder="CL-001"
                    autocomplete="off"
                    maxlength="50"
                    class="uppercase sanmal-numeric"
                    required
                />
            </div>

            <div class="min-w-0 sm:col-span-2">
                <x-ui.input
                    name="name"
                    :label="__('Nama client')"
                    :value="old('name', $client?->name)"
                    :description="__('Nama resmi perusahaan atau instansi sesuai dokumen kerja sama.')"
                    placeholder="Contoh: PT Sanmal Indonesia"
                    autocomplete="organization"
                    maxlength="255"
                    required
                />
            </div>
        </div>
    </section>

    <div class="border-t border-sanmal-border dark:border-sanmal-border-dark/60"></div>

    <section aria-labelledby="client-contact-heading" class="space-y-4">
        <div>
            <flux:heading id="client-contact-heading" level="2" size="lg" class="text-sanmal-text-primary">
                {{ __('Informasi Kontak') }}
            </flux:heading>
            <flux:text class="mt-1 text-sm leading-relaxed text-sanmal-text-secondary">
                {{ __('Kontak utama dan alamat korespondensi client (opsional).') }}
            </flux:text>
        </div>

        <div class="min-w-0 sm:max-w-sm">
            <x-ui.input
                name="phone"
                type="tel"
                inputmode="tel"
                autocomplete="tel"
                :label="__('Nomor telepon (opsional)')"
                :value="old('phone', $client?->phone)"
                :description="__('Nomor kantor atau narahubung yang dapat dihubungi.')"
                placeholder="Contoh: 0411-123456 atau 0812-3456-7890"
                maxlength="30"
            />
        </div>
    </section>

    @if ($showAddressField ?? true)
        <div class="border-t border-sanmal-border dark:border-sanmal-border-dark/60"></div>

        <x-ui.textarea
            name="address"
            :label="__('Alamat (opsional)')"
            :rows="3"
            :description="__('Alamat singkat kantor pusat/korespondensi Client (teks saja; titik koordinat dikelola di masing-masing Site).')"
            placeholder="Contoh: Jl. AP Pettarani No. 10, Makassar"
            maxlength="2000"
        >{{ old('address', $client?->address) }}</x-ui.textarea>
    @endif

    <div class="flex flex-col-reverse gap-2.5 border-t border-sanmal-border pt-5 dark:border-sanmal-border-dark/60 sm:flex-row sm:items-center sm:justify-end">
        <x-ui.button
            :href="$cancelUrl"
            variant="outline"
            size="sm"
            class="w-full justify-center sm:w-auto"
        >
            {{ __('Batal') }}
        </x-ui.button>
        <x-ui.button
            type="submit"
            size="sm"
            variant="primary"
            icon="check"
            class="w-full justify-center sm:w-auto"
        >
            {{ $submitLabel }}
        </x-ui.button>
    </div>
</form>
