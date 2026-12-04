@php
    $pageTitle = $selectedClient
        ? __('Tambah Site')
        : ($officeMode ? __('Tambah Office Internal') : __('Tambah Lokasi'));

    $pageDescription = $selectedClient
        ? __('Location Site akan langsung terhubung dengan Client :client.', ['client' => $selectedClient->name])
        : ($officeMode
            ? __('Tambahkan kantor internal SanMal tanpa menghubungkannya ke Client.')
            : __('Daftarkan Site milik Client atau kantor internal SanMal.'));

    $backUrl = $selectedClient
        ? route('admin.klien.show', $selectedClient)
        : route('admin.klien.index', $officeMode ? ['tab' => 'office'] : []);
@endphp

<x-layouts::app :title="$pageTitle">
    <x-ui.page max-width="2xl" class="pb-[env(safe-area-inset-bottom,0px)] lg:pb-0">
        <x-admin.page-header
            :title="$pageTitle"
            :description="$pageDescription"
        >
            <x-ui.button
                :href="$backUrl"
                variant="outline"
                size="sm"
                icon="arrow-left"
                class="w-full justify-center md:w-auto"
            >
                {{ __('Kembali') }}
            </x-ui.button>
        </x-admin.page-header>

        <x-admin.flash-message />

        <x-ui.card padding="p-5 sm:p-6">
            <form
                method="POST"
                action="{{ route('admin.lokasi.store') }}"
                class="space-y-6"
            >
                @csrf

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

                <section aria-labelledby="location-identity-heading" class="space-y-5">
                    <div>
                        <flux:heading id="location-identity-heading" level="2" size="lg" class="text-sanmal-text-primary">{{ __('Informasi lokasi') }}</flux:heading>
                        <flux:text class="mt-1 text-sm leading-relaxed text-sanmal-text-secondary">{{ __('Tentukan pemilik dan nama lokasi yang akan dikelola.') }}</flux:text>
                    </div>

                    @if ($selectedClient)
                        <input type="hidden" name="client_id" value="{{ $selectedClient->id }}">
                        <input type="hidden" name="type" value="site">

                        <div class="rounded-[var(--sanmal-dialect-radius)] bg-sanmal-surface-inset p-3.5 text-sm">
                            <p class="text-xs text-[var(--sanmal-text-muted)]">{{ __('Client') }}</p>
                            <p class="mt-0.5 font-medium tabular-nums text-sanmal-text-primary">{{ $selectedClient->name }} ({{ $selectedClient->code }})</p>
                        </div>
                    @elseif ($officeMode)
                        <input type="hidden" name="client_id" value="">
                        <input type="hidden" name="type" value="office">

                        <div class="rounded-[var(--sanmal-dialect-radius)] bg-sanmal-surface-inset p-3.5 text-sm">
                            <p class="text-xs text-[var(--sanmal-text-muted)]">{{ __('Jenis Lokasi') }}</p>
                            <p class="mt-0.5 font-medium text-sanmal-text-primary">{{ __('Office Internal SanMal') }}</p>
                        </div>
                    @else
                        <div
                            x-data="{ locationType: @js(old('type', 'site')) }"
                            class="space-y-5"
                        >
                            <x-ui.select
                                name="type"
                                :label="__('Jenis Lokasi')"
                                x-model="locationType"
                            >
                                <flux:select.option value="site" :selected="old('type', 'site') === 'site'">{{ __('Site / lapangan') }}</flux:select.option>
                                <flux:select.option value="office" :selected="old('type', 'site') === 'office'">{{ __('Office Internal') }}</flux:select.option>
                            </x-ui.select>

                            <div x-show="locationType === 'site'" x-cloak>
                                <x-ui.select
                                    name="client_id"
                                    :label="__('Client pemilik Site')"
                                    :description="__('Site wajib memiliki Client.')"
                                    x-bind:disabled="locationType !== 'site'"
                                >
                                    <flux:select.option value="" :selected="blank(old('client_id'))">{{ __('— Pilih Client —') }}</flux:select.option>
                                    @foreach ($clients as $client)
                                        <flux:select.option value="{{ $client->id }}" :selected="(string) old('client_id') === (string) $client->id">
                                            {{ $client->name }} ({{ $client->code }})
                                        </flux:select.option>
                                    @endforeach
                                </x-ui.select>
                            </div>
                        </div>
                    @endif

                    <x-ui.input
                        name="name"
                        :label="__('Nama Lokasi')"
                        :value="old('name')"
                        placeholder="Contoh: Site Pabrik Maros"
                        maxlength="255"
                        required
                    />
                </section>

                <div class="border-t border-sanmal-border dark:border-sanmal-border-dark/60"></div>

                <x-admin.location-address-picker />

                <div class="border-t border-sanmal-border dark:border-sanmal-border-dark/60"></div>

                <section aria-labelledby="location-settings-heading" class="space-y-5">
                    <div>
                        <flux:heading id="location-settings-heading" level="2" size="lg" class="text-sanmal-text-primary">{{ __('Pengaturan lokasi') }}</flux:heading>
                        <flux:text class="mt-1 text-sm leading-relaxed text-sanmal-text-secondary">{{ __('Atur zona waktu yang digunakan untuk pencatatan absensi.') }}</flux:text>
                    </div>
                    @php
                        $timezoneOptions = \App\Enums\AppTimezone::selectOptions();
                        $selectedTimezone = old('timezone', \App\Enums\AppTimezone::Wita->value);

                        if (is_string($selectedTimezone) && $selectedTimezone !== '' && ! array_key_exists($selectedTimezone, $timezoneOptions)) {
                            // Nilai lama yang tidak valid (hasil redirect validasi)
                            // tetap ditampilkan agar tidak berubah diam-dimal.
                            $timezoneOptions[$selectedTimezone] = $selectedTimezone;
                        }
                    @endphp
                    <x-ui.select
                        name="timezone"
                        :label="__('Timezone lokasi')"
                        required
                        :description="__('Pilih zona waktu untuk pencatatan absensi di lokasi ini: WIB, WITA, atau WIT.')"
                    >
                        @foreach ($timezoneOptions as $timezoneValue => $timezoneLabel)
                            <flux:select.option
                                value="{{ $timezoneValue }}"
                                :selected="(string) $selectedTimezone === (string) $timezoneValue"
                            >
                                {{ $timezoneLabel }}
                            </flux:select.option>
                        @endforeach
                    </x-ui.select>

                    <input type="hidden" name="is_active" value="1">
                </section>

                <div class="flex flex-col-reverse gap-2.5 border-t border-sanmal-border pt-5 dark:border-sanmal-border-dark/60 sm:flex-row sm:items-center sm:justify-end">
                    <x-ui.button
                        :href="$backUrl"
                        variant="outline"
                        size="sm"
                        class="w-full justify-center sm:w-auto"
                    >
                        {{ __('Batal') }}
                    </x-ui.button>
                    <x-ui.button
                        type="submit"
                        variant="primary"
                        size="sm"
                        icon="check"
                        class="w-full justify-center sm:w-auto"
                    >
                        {{ __('Simpan Lokasi') }}
                    </x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </x-ui.page>
</x-layouts::app>
