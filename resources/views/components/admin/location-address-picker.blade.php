@props([
    'address' => null,
    'latitude' => null,
    'longitude' => null,
])

@php
    $tileUrl = str_replace(
        '/0/0/0.png',
        '/{z}/{x}/{y}.png',
        route('admin.locations.map-tile', ['z' => 0, 'x' => 0, 'y' => 0]),
    );
@endphp

<div
    x-data="locationAddressPicker({
        initialAddress: @js(old('address', $address)),
        initialLatitude: @js(old('latitude', $latitude)),
        initialLongitude: @js(old('longitude', $longitude)),
        autocompleteUrl: @js(route('admin.locations.address-autocomplete')),
        reverseUrl: @js(route('admin.locations.address-reverse')),
        tileUrl: @js($tileUrl),
    })"
    x-init="init()"
    class="space-y-4"
>
    <div class="space-y-2">
        <div class="flex items-center justify-between gap-3">
            <label for="location-address" class="text-sm font-medium text-sanmal-text-secondary">
                {{ __('Alamat lengkap') }}
            </label>
            <button
                type="button"
                x-on:click="clearLocation()"
                x-show="address || hasCoordinates()"
                class="text-xs font-medium text-sanmal-text-secondary underline-offset-4 hover:text-sanmal-text-primary hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sanmal-brand-blue"
            >
                {{ __('Hapus alamat & titik') }}
            </button>
        </div>

        <div class="relative">
            <input
                id="location-address"
                name="address"
                type="text"
                autocomplete="off"
                maxlength="2000"
                x-model="address"
                x-on:input="addressChanged()"\n                x-on:input.debounce.350ms="search()"
                x-on:keydown.escape="suggestions = []"
                aria-describedby="location-address-help location-address-error"
                class="w-full rounded-[var(--sanmal-dialect-radius)] border border-sanmal-control-border bg-sanmal-surface-primary px-3 py-2.5 text-sm text-sanmal-text-primary shadow-sm outline-none transition focus:border-sanmal-brand-blue focus:ring-2 focus:ring-sanmal-brand-blue/20 dark:bg-sanmal-surface-inset-dark"
                placeholder="{{ __('Cari alamat atau ketik alamat secara manual') }}"
            >

            <div
                x-cloak
                x-show="suggestions.length > 0"
                x-transition
                class="absolute inset-x-0 top-full z-30 mt-1 max-h-60 overflow-y-auto rounded-[var(--sanmal-dialect-radius)] border border-sanmal-border bg-sanmal-surface-card shadow-lg dark:border-sanmal-border-dark dark:bg-sanmal-surface-card-dark"
                role="listbox"
                aria-label="{{ __('Saran alamat') }}"
            >
                <template x-for="(suggestion, index) in suggestions" :key="suggestion.label + index">
                    <button
                        type="button"
                        x-on:click="chooseSuggestion(suggestion)"
                        class="block w-full border-b border-sanmal-border px-3 py-2.5 text-left text-sm text-sanmal-text-primary last:border-b-0 hover:bg-sanmal-surface-secondary focus-visible:bg-sanmal-surface-secondary focus-visible:outline-none dark:border-sanmal-border-dark dark:hover:bg-sanmal-surface-secondary-dark"
                        role="option"
                    >
                        <span class="block" x-text="suggestion.label"></span>
                    </button>
                </template>
            </div>
        </div>

        <p id="location-address-help" class="text-xs leading-relaxed text-sanmal-text-muted">
            {{ __('Ketik minimal 3 karakter untuk mencari alamat. Pilih hasil untuk mengisi koordinat, atau klik peta dan geser pin. Alamat juga dapat diisi manual.') }}
        </p>
        <div id="location-address-error">
            @error('address')
                <p class="text-sm text-sanmal-danger-text">{{ $message }}</p>
            @enderror
        </div>
        <p x-cloak x-show="searching" class="text-xs text-sanmal-text-muted" role="status">
            {{ __('Mencari alamat…') }}
        </p>
        <p x-cloak x-show="reverseGeocoding" class="text-xs text-sanmal-text-muted" role="status">
            {{ __('Mencari alamat dari titik peta…') }}
        </p>
        <p x-cloak x-show="searchError" x-text="searchError" class="text-xs text-sanmal-warning-text" role="status"></p>
    </div>

    <div class="space-y-2">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <p class="text-sm font-medium text-sanmal-text-secondary">{{ __('Titik lokasi pada peta') }}</p>
            <span class="text-xs text-sanmal-text-muted">{{ __('Klik peta atau geser pin untuk menentukan titik') }}</span>
        </div>

        <div
            x-ref="map"
            class="location-address-picker__map overflow-hidden rounded-[var(--sanmal-dialect-radius)] border border-sanmal-border bg-sanmal-surface-inset dark:border-sanmal-border-dark"
            role="region"
            aria-label="{{ __('Peta pemilihan titik lokasi') }}"
        ></div>

        <p x-cloak x-show="mapError" class="text-xs text-sanmal-warning-text" role="status">
            {{ __('Peta tidak dapat dimuat. Kamu tetap dapat mengisi koordinat secara manual.') }}
        </p>
        <p class="text-xs text-sanmal-text-muted">
            {{ __('Peta © Geoapify · Data © OpenStreetMap contributors') }}
        </p>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div class="space-y-1.5">
            <label for="location-latitude" class="text-sm font-medium text-sanmal-text-secondary">{{ __('Latitude') }}</label>
            <input
                id="location-latitude"
                name="latitude"
                type="number"
                step="any"
                min="-90"
                max="90"
                x-model="latitude"
                x-on:change="syncMarkerFromInputs()"
                class="w-full rounded-[var(--sanmal-dialect-radius)] border border-sanmal-control-border bg-sanmal-surface-primary px-3 py-2.5 text-sm text-sanmal-text-primary shadow-sm outline-none focus:border-sanmal-brand-blue focus:ring-2 focus:ring-sanmal-brand-blue/20 dark:bg-sanmal-surface-inset-dark"
                placeholder="-5.1476650"
            >
            @error('latitude')
                <p class="text-sm text-sanmal-danger-text">{{ $message }}</p>
            @enderror
        </div>

        <div class="space-y-1.5">
            <label for="location-longitude" class="text-sm font-medium text-sanmal-text-secondary">{{ __('Longitude') }}</label>
            <input
                id="location-longitude"
                name="longitude"
                type="number"
                step="any"
                min="-180"
                max="180"
                x-model="longitude"
                x-on:change="syncMarkerFromInputs()"
                class="w-full rounded-[var(--sanmal-dialect-radius)] border border-sanmal-control-border bg-sanmal-surface-primary px-3 py-2.5 text-sm text-sanmal-text-primary shadow-sm outline-none focus:border-sanmal-brand-blue focus:ring-2 focus:ring-sanmal-brand-blue/20 dark:bg-sanmal-surface-inset-dark"
                placeholder="119.4327320"
            >
            @error('longitude')
                <p class="text-sm text-sanmal-danger-text">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <p class="text-xs leading-relaxed text-sanmal-text-muted">
        {{ __('Koordinat bersifat opsional, tetapi latitude dan longitude harus diisi berpasangan. Nilai koordinat dapat disesuaikan secara manual.') }}
    </p>
</div>
