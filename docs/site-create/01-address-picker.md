# PLAN-LOKASI-UIUX 01 — Komponen Alamat: Tata Ulang + Teks Humanis

> GANTI SELURUH ISI file `resources/views/components/admin/location-address-picker.blade.php`
> dengan konten di bawah. Komponen dipakai oleh form create dan edit lokasi
> sekaligus.
>
> Sanity check sebelum menimpa: file lama wajib memuat teks
> `Alamat dan titik lokasi` dan `Koordinat GPS`. Jika tidak, BERHENTI dan
> laporkan (file mungkin sudah berbeda versi).

Isi file baru (persis, mulai dari baris pertama `@props`):

```blade
@props([
    'address' => null,
    'googleMapsUrl' => null,
    'latitude' => null,
    'longitude' => null,
    'heading' => null,
    'description' => null,
    'addressLabel' => null,
    'addressPlaceholder' => null,
    'addressHelp' => null,
    'coordinateHelp' => null,
])

@php
    $resolvedHeading = $heading ?? __('Alamat & titik lokasi');
    $resolvedDescription = $description ?? __('Cara paling mudah: tempel link Google Maps di bawah, lalu klik tombol "Isi otomatis dari link". Alamat dan koordinat hanya data referensi lokasi — link-nya tersimpan dan bisa dibuka kembali di Google Maps kapan saja.');
    $resolvedAddressLabel = $addressLabel ?? __('Alamat lengkap');
    $resolvedAddressPlaceholder = $addressPlaceholder ?? __('Masukkan alamat lengkap lokasi');
    $resolvedAddressHelp = $addressHelp ?? __('Boleh dikosongkan — alamat bisa diisi otomatis dari koordinat. Periksa kembali hasilnya sebelum menyimpan.');
    $resolvedCoordinateHelp = $coordinateHelp ?? __('Koordinat boleh dikosongkan, tetapi jika diisi wajib lengkap keduanya. Tersimpan sebagai data lokasi — bisa dicek lewat tombol "Cek lokasi di Google Maps".');
@endphp

<div
    x-data="locationAddressPicker({
        initialAddress: @js(old('address', $address)),
        initialGoogleMapsUrl: @js(old('google_maps_url', $googleMapsUrl)),
        initialLatitude: @js(old('latitude', $latitude)),
        initialLongitude: @js(old('longitude', $longitude)),
        resolveUrl: @js(route('admin.lokasi.google-maps.resolve')),
        reverseUrl: @js(route('admin.lokasi.address-reverse')),
    })"
    class="space-y-4"
>
    <section aria-labelledby="location-address-heading" class="space-y-4">
        <div>
            <h2 id="location-address-heading" class="text-base font-semibold text-sanmal-text-primary">{{ $resolvedHeading }}</h2>
            <p class="mt-1 text-sm leading-relaxed text-sanmal-text-secondary">{{ $resolvedDescription }}</p>
        </div>

    <div class="space-y-2">
        <label for="location-google-maps-url" class="block text-sm font-medium text-sanmal-text-secondary">
            {{ __('Link Google Maps') }}
            <span class="font-normal text-sanmal-text-muted">({{ __('opsional') }})</span>
        </label>
        <input
            id="location-google-maps-url"
            name="google_maps_url"
            type="url"
            maxlength="2048"
            inputmode="url"
            autocomplete="url"
            x-model="googleMapsUrl"
            value="{{ old('google_maps_url', $googleMapsUrl) }}"
            x-on:input="candidates = []; status = ''; error = ''"
            class="w-full rounded-[var(--sanmal-dialect-radius)] border border-sanmal-control-border bg-sanmal-surface-primary px-3 py-2.5 text-sm text-sanmal-text-primary shadow-sm outline-none transition focus:border-sanmal-brand-blue focus:ring-2 focus:ring-sanmal-brand-blue/20 dark:bg-sanmal-surface-inset-dark"
            placeholder="https://www.google.com/maps/place/..."
        >
        <p class="text-xs leading-relaxed text-sanmal-text-muted">
            {{ __('Tempel tautan lokasi dari Google Maps — link panjang atau link singkat (maps.app.goo.gl) sama-sama didukung. Link tersimpan agar bisa dibuka kembali nanti.') }}
        </p>
        @error('google_maps_url')
            <p class="text-sm text-sanmal-danger-text">{{ $message }}</p>
        @enderror
        <div class="flex flex-wrap items-center gap-2">
            <button
                type="button"
                x-on:click="resolveGoogleMapsUrl()"
                x-bind:disabled="resolvingUrl || !googleMapsUrl.trim()"
                class="inline-flex min-h-11 sm:min-h-10 cursor-pointer items-center justify-center gap-2 rounded-[var(--sanmal-dialect-radius)] border border-sanmal-control-border bg-sanmal-surface-primary px-3.5 py-2 text-sm font-semibold text-sanmal-link shadow-xs transition duration-150 hover:border-sanmal-brand-blue hover:bg-sanmal-surface-secondary active:scale-[0.985] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--sanmal-focus)] disabled:cursor-not-allowed disabled:opacity-50 dark:bg-transparent dark:text-sanmal-text-primary dark:hover:bg-sanmal-surface-elevated-dark motion-reduce:transition-none"
            >
                <span x-show="!resolvingUrl">{{ __('Isi otomatis dari link') }}</span>
                <span x-cloak x-show="resolvingUrl">{{ __('Sedang membaca link…') }}</span>
            </button>
        </div>
        <div x-cloak x-show="candidates.length > 0" class="space-y-2 rounded-[var(--sanmal-dialect-radius)] border border-sanmal-border p-3 dark:border-sanmal-border-dark">
            <p class="text-sm font-medium text-sanmal-text-primary">{{ __('Ada beberapa kemungkinan — pilih yang paling sesuai:') }}</p>
            <template x-for="(candidate, index) in candidates" :key="candidate.latitude + ',' + candidate.longitude + index">
                <button
                    type="button"
                    x-on:click="chooseCandidate(candidate)"
                    class="flex w-full flex-col items-start gap-1 rounded-[var(--sanmal-dialect-radius)] border border-sanmal-border px-3 py-2 text-left transition hover:bg-sanmal-surface-secondary focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sanmal-brand-blue dark:border-sanmal-border-dark dark:hover:bg-sanmal-surface-secondary-dark"
                >
                    <span class="text-sm font-medium text-sanmal-text-primary" x-text="candidate.label"></span>
                    <span class="text-xs text-sanmal-text-muted" x-text="candidate.source_label + ' · ' + candidate.latitude + ', ' + candidate.longitude"></span>
                </button>
            </template>
        </div>
    </div>

    <div class="space-y-2">
        <label for="location-address" class="block text-sm font-medium text-sanmal-text-secondary">
            {{ $resolvedAddressLabel }}
            <span class="font-normal text-sanmal-text-muted">({{ __('opsional') }})</span>
        </label>
        <input
            id="location-address"
            name="address"
            type="text"
            maxlength="2000"
            autocomplete="street-address"
            x-model="address"
            value="{{ old('address', $address) }}"
            x-on:input="addressRevision += 1"
            aria-describedby="location-address-help"
            class="w-full rounded-[var(--sanmal-dialect-radius)] border border-sanmal-control-border bg-sanmal-surface-primary px-3 py-2.5 text-sm text-sanmal-text-primary shadow-sm outline-none transition focus:border-sanmal-brand-blue focus:ring-2 focus:ring-sanmal-brand-blue/20 dark:bg-sanmal-surface-inset-dark"
            placeholder="{{ $resolvedAddressPlaceholder }}"
        >
        <p id="location-address-help" class="text-xs leading-relaxed text-sanmal-text-muted">
            {{ $resolvedAddressHelp }}
        </p>
        @error('address')
            <p class="text-sm text-sanmal-danger-text">{{ $message }}</p>
        @enderror
    </div>

    <details class="rounded-[var(--sanmal-dialect-radius)] border border-sanmal-border dark:border-sanmal-border-dark">
        <summary class="cursor-pointer select-none px-3.5 py-2.5 text-sm font-semibold text-sanmal-link transition hover:bg-sanmal-surface-secondary focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--sanmal-focus)] dark:text-[var(--color-sanmal-brand-blue-light)] dark:hover:bg-sanmal-surface-secondary-dark">
            {{ __('Isi koordinat secara manual') }}
            <span class="font-normal text-sanmal-text-muted">({{ __('opsional') }})</span>
        </summary>
        <div class="space-y-4 border-t border-sanmal-border p-3.5 dark:border-sanmal-border-dark">
            <div class="space-y-2">
                <label for="location-coordinate-input" class="block text-sm font-medium text-sanmal-text-secondary">
                    {{ __('Koordinat dari Google Maps') }}
                </label>
                <div class="flex flex-col gap-2 sm:flex-row">
                    <input
                        id="location-coordinate-input"
                        type="text"
                        x-model="coordinateInput"
                        x-on:keydown.enter.prevent="parseCoordinates()"
                        class="min-w-0 flex-1 rounded-[var(--sanmal-dialect-radius)] border border-sanmal-control-border bg-sanmal-surface-primary px-3 py-2.5 text-sm text-sanmal-text-primary shadow-sm outline-none transition focus:border-sanmal-brand-blue focus:ring-2 focus:ring-sanmal-brand-blue/20 dark:bg-sanmal-surface-inset-dark"
                        placeholder="5°12'47.4&quot;S 119°33'28.5&quot;E"
                    >
                    <button
                        type="button"
                        x-on:click="parseCoordinates()"
                        class="inline-flex min-h-11 sm:min-h-10 shrink-0 cursor-pointer items-center justify-center rounded-[var(--sanmal-dialect-radius)] border border-sanmal-control-border bg-sanmal-surface-primary px-3.5 py-2 text-sm font-semibold text-sanmal-link shadow-xs transition duration-150 hover:border-sanmal-brand-blue hover:bg-sanmal-surface-secondary active:scale-[0.985] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--sanmal-focus)] dark:bg-transparent dark:text-sanmal-text-primary dark:hover:bg-sanmal-surface-elevated-dark motion-reduce:transition-none"
                    >
                        {{ __('Terapkan koordinat') }}
                    </button>
                </div>
                <p class="text-xs leading-relaxed text-sanmal-text-muted">
                    {{ __('Tempel atau tulis koordinat dari Google Maps — format biasa maupun derajat-menit-detik diterima. Contoh: 5°12\'47.4&quot;S 119°33\'28.5&quot;E atau -5.2130806, 119.5576900.') }}
                </p>
            </div>

            <div class="grid gap-3 sm:grid-cols-2">
                <div class="space-y-1.5">
                    <label for="location-latitude" class="block text-sm font-medium text-sanmal-text-secondary">{{ __('Latitude') }}</label>
                    <input
                        id="location-latitude"
                        name="latitude"
                        type="number"
                        step="any"
                        min="-90"
                        max="90"
                        x-model="latitude"
                        value="{{ old('latitude', $latitude) }}"
                        x-on:input="status = ''; error = ''"
                        class="w-full rounded-[var(--sanmal-dialect-radius)] border border-sanmal-control-border bg-sanmal-surface-primary px-3 py-2.5 text-sm text-sanmal-text-primary shadow-sm outline-none focus:border-sanmal-brand-blue focus:ring-2 focus:ring-sanmal-brand-blue/20 dark:bg-sanmal-surface-inset-dark"
                        placeholder="-5.2130806"
                    >
                    @error('latitude')
                        <p class="text-sm text-sanmal-danger-text">{{ $message }}</p>
                    @enderror
                </div>

                <div class="space-y-1.5">
                    <label for="location-longitude" class="block text-sm font-medium text-sanmal-text-secondary">{{ __('Longitude') }}</label>
                    <input
                        id="location-longitude"
                        name="longitude"
                        type="number"
                        step="any"
                        min="-180"
                        max="180"
                        x-model="longitude"
                        value="{{ old('longitude', $longitude) }}"
                        x-on:input="status = ''; error = ''"
                        class="w-full rounded-[var(--sanmal-dialect-radius)] border border-sanmal-control-border bg-sanmal-surface-primary px-3 py-2.5 text-sm text-sanmal-text-primary shadow-sm outline-none focus:border-sanmal-brand-blue focus:ring-2 focus:ring-sanmal-brand-blue/20 dark:bg-sanmal-surface-inset-dark"
                        placeholder="119.5576900"
                    >
                    @error('longitude')
                        <p class="text-sm text-sanmal-danger-text">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="flex flex-col items-start gap-2 sm:flex-row sm:flex-wrap sm:items-center">
                <button
                    type="button"
                    x-on:click="reverseGeocode()"
                    x-bind:disabled="reverseGeocoding || !hasCoordinates()"
                    class="inline-flex min-h-11 sm:min-h-10 cursor-pointer items-center justify-center gap-2 rounded-[var(--sanmal-dialect-radius)] bg-sanmal-brand-blue px-3.5 py-2 text-sm font-semibold text-white shadow-xs transition duration-150 hover:bg-sanmal-brand-blue-dark active:scale-[0.985] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--sanmal-focus)] disabled:cursor-not-allowed disabled:opacity-50 motion-reduce:transition-none"
                >
                    <span x-show="!reverseGeocoding">{{ __('Isi alamat otomatis dari koordinat') }}</span>
                    <span x-cloak x-show="reverseGeocoding">{{ __('Sedang mencari alamat…') }}</span>
                </button>
                <p class="text-xs text-sanmal-text-muted">
                    {{ $resolvedCoordinateHelp }}
                </p>
            </div>
        </div>
    </details>

    <div
        x-cloak
        x-show="previewMapsUrl()"
        class="flex flex-wrap items-center gap-2 rounded-[var(--sanmal-dialect-radius)] bg-sanmal-surface-secondary/70 px-3.5 py-2.5 text-xs dark:bg-sanmal-surface-secondary-dark/60"
    >
        <a
            x-bind:href="previewMapsUrl()"
            target="_blank"
            rel="noopener noreferrer"
            class="inline-flex min-h-9 items-center gap-1.5 font-semibold text-sanmal-brand-blue underline-offset-4 hover:underline focus-visible:rounded-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)] dark:text-[var(--color-sanmal-brand-blue-light)]"
        >
            <flux:icon name="map-pin" variant="micro" class="size-4 shrink-0" />
            <span>{{ __('Cek lokasi di Google Maps') }}</span>
            <flux:icon name="arrow-up-right" variant="micro" class="size-3.5 shrink-0" />
        </a>
        <span class="text-sanmal-border dark:text-sanmal-border-dark" aria-hidden="true">|</span>
        <button
            type="button"
            x-on:click="copyPreviewMapsUrl()"
            class="inline-flex min-h-9 items-center gap-1.5 rounded-md px-2 py-1 font-medium text-sanmal-text-secondary transition-colors hover:bg-sanmal-surface-card hover:text-sanmal-text-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)] dark:hover:bg-sanmal-surface-elevated-dark"
        >
            <flux:icon name="clipboard-document" variant="micro" class="size-3.5 shrink-0" />
            <span x-show="!copiedLink">{{ __('Salin Link Maps') }}</span>
            <span x-cloak x-show="copiedLink" class="text-sanmal-success-text">{{ __('Link tersalin') }}</span>
        </button>
    </div>

    </section>
    <p x-cloak x-show="status" x-text="status" class="text-sm text-sanmal-success-text" role="status" aria-live="polite"></p>
    <p x-cloak x-show="error" x-text="error" class="text-sm text-sanmal-danger-text" role="alert"></p>
</div>
```

## Verifikasi file 01

```
php artisan view:cache && php artisan view:clear
```

Harus lulus tanpa error. Cek juga bahwa semua atribut penting tetap ada:

```
rg -c 'name="address"|name="google_maps_url"|name="latitude"|name="longitude"' resources/views/components/admin/location-address-picker.blade.php
rg -c 'x-model="address"|x-model="googleMapsUrl"|x-model="latitude"|x-model="longitude"|x-model="coordinateInput"' resources/views/components/admin/location-address-picker.blade.php
```

Keduanya harus menemukan 4 kecocokan (tiap baris rg menampilkan angka 4).

**Lanjut ke `02-create-edit-copy.md`.**
