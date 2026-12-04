@php
    $isOffice = $location->type === \App\Enums\LocationType::Office;
    $pageTitle = $isOffice ? __('Ubah Office Internal') : __('Ubah Site Client');
    $backUrl = $location->client_id !== null
        ? route('admin.klien.show', $location->client_id)
        : route('admin.klien.index', ['tab' => 'office']);
    $backLabel = $location->client_id !== null
        ? __('Kembali ke Detail Client')
        : __('Kembali ke Daftar Office');
@endphp

<x-layouts::app :title="$pageTitle">
    <x-ui.page max-width="2xl" class="pb-[env(safe-area-inset-bottom,0px)] lg:pb-0">
        <x-admin.page-header
            :title="$pageTitle"
            :description="__('Perbarui data lokasi. Perubahan timezone hanya berlaku untuk sesi yang dibuat setelah perubahan.')"
        >
            <x-ui.button
                :href="$backUrl"
                variant="outline"
                size="sm"
                icon="arrow-left"
                class="w-full justify-center md:w-auto"
            >
                {{ $backLabel }}
            </x-ui.button>
        </x-admin.page-header>

        <x-admin.flash-message />

        <x-ui.card padding="p-5 sm:p-6">
            <form
                method="POST"
                action="{{ route('admin.lokasi.update', $location) }}"
                class="space-y-6"
            >
                @csrf
                @method('PUT')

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
                        <flux:text class="mt-1 text-sm leading-relaxed text-sanmal-text-secondary">{{ __('Periksa identitas dan pemilik lokasi sebelum memperbarui data.') }}</flux:text>
                    </div>

                    @if ($hasHistory)
                        <input type="hidden" name="client_id" value="{{ $location->client_id ?? '' }}">
                        <input type="hidden" name="type" value="{{ $location->type->value ?? $location->type }}">

                        <div class="space-y-2 rounded-xl bg-sanmal-surface-secondary/70 p-4 dark:bg-sanmal-surface-secondary-dark/60">
                            <div>
                                <p class="text-xs font-semibold text-sanmal-text-muted">{{ __('Pemilik lokasi') }}</p>
                                <p class="text-sm font-medium text-sanmal-text-primary">{{ $location->client ? $location->client->name.' ('.$location->client->code.')' : __('Office Internal SanMal') }}</p>
                            </div>
                            <div>
                                <p class="text-xs font-semibold text-sanmal-text-muted">{{ __('Jenis lokasi') }}</p>
                                <p class="text-sm font-medium text-sanmal-text-primary">{{ $isOffice ? __('Office Internal') : __('Site / lapangan') }}</p>
                            </div>
                            <p class="text-xs leading-relaxed text-sanmal-text-secondary">{{ __('Pemilik dan jenis lokasi dikunci karena lokasi ini sudah memiliki riwayat Project atau absensi. Data historis harus tetap terhubung dengan lokasi yang sama.') }}</p>
                        </div>
                    @else
                        <div
                            x-data="{ locationType: @js(old('type', $location->type->value)) }"
                            class="space-y-5"
                        >
                            <x-ui.select
                                name="type"
                                :label="__('Jenis lokasi')"
                                x-model="locationType"
                            >
                                <flux:select.option value="office" :selected="old('type', $location->type->value) === \App\Enums\LocationType::Office->value">
                                    {{ __('Office Internal') }}
                                </flux:select.option>
                                <flux:select.option value="site" :selected="old('type', $location->type->value) === \App\Enums\LocationType::Site->value">
                                    {{ __('Site / lapangan') }}
                                </flux:select.option>
                            </x-ui.select>

                            <div x-show="locationType === 'site'" x-cloak>
                                <x-ui.select
                                    name="client_id"
                                    :label="__('Pemilik lokasi')"
                                    x-bind:disabled="locationType !== 'site'"
                                >
                                    <flux:select.option value="">{{ __('— Pilih Client —') }}</flux:select.option>
                                    @foreach ($clients as $client)
                                        <flux:select.option
                                            value="{{ $client->id }}"
                                            :selected="(string) old('client_id', $location->client_id) === (string) $client->id"
                                        >
                                            {{ $client->name }} ({{ $client->code }})
                                        </flux:select.option>
                                    @endforeach
                                </x-ui.select>
                            </div>
                        </div>
                    @endif

                    <x-ui.input
                        name="name"
                        :label="__('Nama lokasi')"
                        :value="old('name', $location->name)"
                        maxlength="255"
                        required
                    />
                </section>

                <div class="border-t border-sanmal-border dark:border-sanmal-border-dark/60"></div>

                <x-admin.location-address-picker
                    :address="$location->address"
                    :google-maps-url="$location->google_maps_url"
                    :latitude="$location->latitude"
                    :longitude="$location->longitude"
                />

                <div class="border-t border-sanmal-border dark:border-sanmal-border-dark/60"></div>

                <section aria-labelledby="location-settings-heading" class="space-y-5">
                    <div>
                        <flux:heading id="location-settings-heading" level="2" size="lg" class="text-sanmal-text-primary">{{ __('Pengaturan lokasi') }}</flux:heading>
                        <flux:text class="mt-1 text-sm leading-relaxed text-sanmal-text-secondary">{{ __('Atur zona waktu dan status operasional lokasi.') }}</flux:text>
                    </div>
                    @php
                        $timezoneOptions = \App\Enums\AppTimezone::selectOptions();
                        $selectedTimezone = old('timezone', $location->timezone);

                        if (is_string($selectedTimezone) && $selectedTimezone !== '' && ! array_key_exists($selectedTimezone, $timezoneOptions)) {
                            // Zona waktu legacy yang di luar daftar tetap ditampilkan
                            // agar tidak berubah diam-dimal saat data lain disimpan.
                            $timezoneOptions[$selectedTimezone] = $selectedTimezone;
                        }
                    @endphp
                    <x-ui.select
                        name="timezone"
                        :label="__('Timezone lokasi')"
                        required
                        :description="__('Pilih zona waktu untuk pencatatan absensi di lokasi ini: WIB, WITA, atau WIT. Timezone baru hanya digunakan oleh sesi absensi berikutnya.')"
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

                    <x-ui.select name="is_active" :label="__('Status')">
                        <flux:select.option
                            value="1"
                            :selected="(string) old('is_active', (int) $location->is_active) === '1'"
                        >
                            {{ __('Aktif') }}
                        </flux:select.option>
                        <flux:select.option
                            value="0"
                            :selected="(string) old('is_active', (int) $location->is_active) === '0'"
                        >
                            {{ __('Nonaktif') }}
                        </flux:select.option>
                    </x-ui.select>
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
                        {{ __('Simpan Perubahan') }}
                    </x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </x-ui.page>
</x-layouts::app>
