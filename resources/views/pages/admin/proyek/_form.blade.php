@php
    $initialClientId = (string) old('client_id', $project?->client_id ?? ($selectedClientId ?? ''));
    $initialLocationId = (string) old('location_id', $project?->location_id ?? ($selectedLocationId ?? ''));
@endphp

<form
    method="POST"
    action="{{ $action }}"
    class="space-y-6"
    x-data="{
        isEdit: @js($project !== null),
        sites: @js($siteOptions),
        selectedClientId: @js($initialClientId),
        selectedLocationId: @js($initialLocationId),
        autoFilledClient: false,
        init() {
            if (!this.isEdit) {
                this.syncLocationOptions();
            }
        },
        filteredSites() {
            if (!this.selectedClientId) {
                return this.sites;
            }
            return this.sites.filter((site) => String(site.client_id) === String(this.selectedClientId));
        },
        selectedSite() {
            if (!this.selectedLocationId) {
                return null;
            }
            return this.sites.find((site) => String(site.id) === String(this.selectedLocationId)) ?? null;
        },
        syncLocationOptions() {
            const select = this.$refs.locationSelect;
            if (!select) return;

            const options = this.filteredSites();
            const currentValid = options.some((site) => String(site.id) === String(this.selectedLocationId));

            if (!currentValid) {
                this.selectedLocationId = options.length === 1 && this.selectedClientId
                    ? String(options[0].id)
                    : '';
            }

            select.innerHTML = '';
            const placeholderOption = document.createElement('option');
            placeholderOption.value = '';
            placeholderOption.textContent = options.length === 0 && this.selectedClientId
                ? '{{ __('Client ini belum memiliki Site aktif') }}'
                : '{{ __('Pilih lokasi Site') }}';
            select.appendChild(placeholderOption);

            for (const site of options) {
                const option = document.createElement('option');
                option.value = String(site.id);
                const clientPrefix = !this.selectedClientId && site.client_name ? `${site.client_name} — ` : '';
                const statusSuffix = site.is_active ? '' : ' (Nonaktif)';
                option.textContent = `${clientPrefix}${site.name}${statusSuffix}`;
                if (String(site.id) === String(this.selectedLocationId)) {
                    option.selected = true;
                }
                select.appendChild(option);
            }

            select.value = this.selectedLocationId;
        },
        onClientChange() {
            this.autoFilledClient = false;
            if (!this.isEdit) {
                this.syncLocationOptions();
            }
        },
        onLocationChange() {
            const site = this.selectedSite();
            if (!this.isEdit && site && !this.selectedClientId && site.client_id) {
                this.selectedClientId = String(site.client_id);
                this.autoFilledClient = true;
                this.syncLocationOptions();
            }
        },
        createSiteUrl() {
            const base = @js(route('admin.lokasi.create'));
            return this.selectedClientId ? `${base}?client_id=${encodeURIComponent(this.selectedClientId)}` : base;
        },
    }"
>
    <x-ui.card padding="p-5 sm:p-6" class="space-y-6">
        @csrf
        @if ($method === 'PUT')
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

        <section aria-labelledby="project-identity-heading" class="space-y-4">
            <div>
                <flux:heading id="project-identity-heading" level="2" size="lg" class="text-sanmal-text-primary">{{ __('Identitas Proyek') }}</flux:heading>
                <flux:text class="mt-1 text-sm leading-relaxed text-sanmal-text-secondary">{{ __('Kode, nama pekerjaan, dan jenis layanan sebagai rujukan absensi lapangan.') }}</flux:text>
            </div>

            <div class="grid min-w-0 grid-cols-1 gap-4 sm:grid-cols-3 sm:gap-5">
                <div class="min-w-0 sm:col-span-1">
                    <x-ui.input
                        name="code"
                        :label="__('Kode proyek')"
                        :value="old('code', $project?->code)"
                        placeholder="PRJ-001"
                        autocomplete="off"
                        maxlength="50"
                        class="sanmal-numeric"
                        required
                    />
                </div>
                <div class="min-w-0 sm:col-span-2">
                    <x-ui.input
                        name="name"
                        :label="__('Nama proyek')"
                        :value="old('name', $project?->name)"
                        placeholder="Contoh: Kalibrasi Timbangan Tahunan"
                        maxlength="255"
                        required
                    />
                </div>
            </div>

            <div class="min-w-0 sm:max-w-xs">
                <x-ui.select name="project_type" :label="__('Jenis layanan')" required>
                    @foreach ($projectTypes as $type)
                        <flux:select.option value="{{ $type->value }}" :selected="old('project_type', $project?->project_type?->value ?? \App\Enums\ProjectType::Service->value) === $type->value">{{ $type->label() }}</flux:select.option>
                    @endforeach
                </x-ui.select>
            </div>
        </section>

        <div class="border-t border-sanmal-border dark:border-sanmal-border-dark/60"></div>

        <section aria-labelledby="project-site-heading" class="space-y-4">
            <div>
                <flux:heading id="project-site-heading" level="2" size="lg" class="text-sanmal-text-primary">{{ __('Client & Lokasi Site') }}</flux:heading>
                <flux:text class="mt-1 text-sm leading-relaxed text-sanmal-text-secondary">
                    {{ __('Pilih Client untuk menyaring daftar Site miliknya, atau pilih Site terlebih dahulu agar Client terisi otomatis. Riwayat absensi lama tetap menyimpan lokasi saat absensi dilakukan.') }}
                </flux:text>
            </div>

            <div class="grid min-w-0 grid-cols-1 gap-4 sm:grid-cols-2 sm:gap-5">
                <div class="min-w-0">
                    @if ($project !== null)
                        <x-ui.field name="client_id" :label="__('Client pemilik')" :description="__('Client proyek dikunci setelah proyek dibuat.')">
                            <flux:select disabled>
                                <flux:select.option value="{{ $project->client_id }}">{{ $project->client->name }} ({{ $project->client->code }})</flux:select.option>
                            </flux:select>
                            <input type="hidden" name="client_id" value="{{ $project->client_id }}">
                        </x-ui.field>
                    @else
                        <x-ui.select
                            name="client_id"
                            :label="__('Client')"
                            x-model="selectedClientId"
                            x-on:change="onClientChange()"
                            required
                        >
                            <flux:select.option value="" :selected="$initialClientId === ''">{{ __('Pilih Client (atau pilih Site langsung)') }}</flux:select.option>
                            @foreach ($clients as $client)
                                <flux:select.option value="{{ $client->id }}" :selected="$initialClientId === (string) $client->id">
                                    {{ $client->name }} ({{ $client->code }})
                                </flux:select.option>
                            @endforeach
                        </x-ui.select>
                        <p x-cloak x-show="autoFilledClient" class="mt-1 text-xs font-medium text-sanmal-brand-blue dark:text-[var(--color-sanmal-brand-blue-light)]">
                            {{ __('Client otomatis disesuaikan dengan pemilik Site terpilih.') }}
                        </p>
                    @endif
                </div>

                <div class="min-w-0">
                    <x-ui.select
                        name="location_id"
                        :label="__('Lokasi Site')"
                        x-ref="locationSelect"
                        x-model="selectedLocationId"
                        x-on:change="onLocationChange()"
                        required
                    >
                        <flux:select.option value="">{{ __('Pilih lokasi Site') }}</flux:select.option>
                        @foreach ($locations as $location)
                            <flux:select.option value="{{ $location->id }}" :selected="$initialLocationId === (string) $location->id">
                                {{ $location->name }} — {{ $location->client?->name }}{{ $location->is_active ? '' : ' (Nonaktif)' }}
                            </flux:select.option>
                        @endforeach
                    </x-ui.select>

                    @if ($project === null)
                        <p
                            x-cloak
                            x-show="selectedClientId && filteredSites().length === 0"
                            class="mt-1.5 text-xs text-sanmal-warning-text"
                        >
                            {{ __('Client ini belum memiliki Site aktif.') }}
                            <a
                                x-bind:href="createSiteUrl()"
                                class="font-semibold underline underline-offset-2 hover:text-sanmal-brand-blue"
                            >
                                {{ __('Tambah Site sekarang') }}
                            </a>
                        </p>
                    @endif
                </div>
            </div>

            {{-- Preview Lokasi Site Terpilih --}}
            <div
                x-cloak
                x-show="selectedSite()"
                class="rounded-lg border border-sanmal-border bg-sanmal-surface-secondary/60 p-3.5 text-sm dark:border-sanmal-border-dark/60 dark:bg-sanmal-surface-secondary-dark/60"
            >
                <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                    <div class="min-w-0 space-y-1">
                        <p class="text-xs font-medium text-sanmal-text-muted">{{ __('Alamat & Navigasi Site Terpilih') }}</p>
                        <p class="font-semibold text-sanmal-text-primary" x-text="selectedSite()?.name"></p>
                        <p
                            class="break-words text-xs leading-relaxed text-sanmal-text-secondary"
                            x-text="selectedSite()?.address || '{{ __('Alamat teks Site belum diisi.') }}'"
                        ></p>
                    </div>
                    <div class="flex shrink-0 flex-wrap items-center gap-2">
                        <template x-if="selectedSite()?.maps_url">
                            <a
                                x-bind:href="selectedSite().maps_url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex min-h-8 items-center gap-1.5 rounded-md border border-sanmal-border bg-sanmal-surface-card px-2.5 py-1 text-xs font-semibold text-sanmal-brand-blue transition-colors hover:border-sanmal-brand-blue/50 dark:border-sanmal-border-dark dark:bg-sanmal-surface-card-dark dark:text-[var(--color-sanmal-brand-blue-light)]"
                            >
                                <flux:icon name="map-pin" variant="micro" class="size-3.5 shrink-0" />
                                <span>{{ __('Buka di Google Maps') }}</span>
                                <flux:icon name="arrow-up-right" variant="micro" class="size-3 shrink-0" />
                            </a>
                        </template>
                        <template x-if="selectedSite() && !selectedSite().maps_url">
                            <a
                                x-bind:href="selectedSite().edit_url"
                                class="inline-flex min-h-8 items-center gap-1 rounded-md border border-sanmal-warning/40 bg-sanmal-warning-surface px-2.5 py-1 text-xs font-medium text-[var(--sanmal-warning-text)]"
                            >
                                {{ __('Koordinat / Link Maps belum ada — Lengkapi Site') }}
                            </a>
                        </template>
                    </div>
                </div>
            </div>
        </section>

        <div class="border-t border-sanmal-border dark:border-sanmal-border-dark/60"></div>

        <section aria-labelledby="project-schedule-heading" class="space-y-4">
            <div>
                <flux:heading id="project-schedule-heading" level="2" size="lg" class="text-sanmal-text-primary">{{ __('Jadwal dan Status') }}</flux:heading>
                <flux:text class="mt-1 text-sm leading-relaxed text-sanmal-text-secondary">{{ __('Tentukan periode pelaksanaan dan status proyek saat ini.') }}</flux:text>
            </div>

            <div class="grid min-w-0 gap-4 sm:grid-cols-2 sm:gap-5">
                <x-ui.date-picker
                    mode="single"
                    name="start_date"
                    :label="__('Tanggal mulai (opsional)')"
                    :value="old('start_date', $project?->start_date?->format('Y-m-d'))"
                />
                <x-ui.date-picker
                    mode="single"
                    name="end_date"
                    :label="__('Tanggal selesai (opsional)')"
                    :value="old('end_date', $project?->end_date?->format('Y-m-d'))"
                />
            </div>

            <div class="min-w-0 sm:max-w-xs">
                <x-ui.select name="status" :label="__('Status proyek')" required>
                    @foreach ($statuses as $status)
                        <flux:select.option value="{{ $status->value }}" :selected="old('status', $project?->status?->value ?? \App\Enums\ProjectStatus::Pending->value) === $status->value">{{ $status->label() }}</flux:select.option>
                    @endforeach
                </x-ui.select>
            </div>

            <x-ui.textarea
                name="description"
                :label="__('Keterangan (opsional)')"
                :rows="3"
                placeholder="Catatan ruang lingkup, PIC lapangan, atau instruksi khusus proyek"
                maxlength="5000"
            >{{ old('description', $project?->description) }}</x-ui.textarea>
        </section>

        <div class="flex flex-col-reverse justify-end gap-2.5 border-t border-sanmal-border pt-5 dark:border-sanmal-border-dark/60 sm:flex-row">
            <x-ui.button href="{{ $project !== null ? route('admin.proyek.show', $project) : route('admin.proyek.index') }}" variant="outline" size="sm" class="w-full justify-center sm:w-auto">{{ __('Batal') }}</x-ui.button>
            <x-ui.button type="submit" size="sm" variant="primary" icon="check" class="w-full justify-center sm:w-auto">{{ $method === 'PUT' ? __('Simpan perubahan') : __('Simpan proyek') }}</x-ui.button>
        </div>
    </x-ui.card>
</form>
