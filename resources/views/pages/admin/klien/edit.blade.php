<x-layouts::app :title="__('Ubah Client')">
    <x-ui.page max-width="2xl" class="pb-[env(safe-area-inset-bottom,0px)] lg:pb-0">
        <x-admin.page-header
            :title="__('Ubah Client')"
            :description="__('Perbarui identitas dan informasi kontak untuk :name.', ['name' => $client->name])"
        >
            <x-ui.button
                :href="route('admin.klien.show', $client)"
                variant="outline"
                size="sm"
                icon="arrow-left"
                class="w-full justify-center md:w-auto"
            >
                {{ __('Kembali ke Detail Client') }}
            </x-ui.button>
        </x-admin.page-header>

        <x-admin.flash-message />

        <x-ui.card padding="p-5 sm:p-6" class="space-y-6">
            <section
                aria-labelledby="client-edit-summary-heading"
                class="flex flex-col gap-3 border-b border-sanmal-border pb-5 dark:border-sanmal-border-dark/60 sm:flex-row sm:items-center sm:justify-between"
            >
                <div class="min-w-0 space-y-1">
                    <p id="client-edit-summary-heading" class="text-xs font-medium text-sanmal-text-muted">
                        {{ __('Client yang sedang diubah') }}
                    </p>
                    <div class="flex flex-wrap items-center gap-2">
                        <x-ui.badge color="neutral" class="sanmal-numeric">{{ $client->code }}</x-ui.badge>
                        <p class="truncate text-sm font-semibold text-sanmal-text-primary">{{ $client->name }}</p>
                    </div>
                    @if ($client->locations_count > 0 || $client->projects_count > 0)
                        <p class="text-xs leading-relaxed text-sanmal-text-secondary">
                            {{ __('Perubahan kode atau nama otomatis berlaku pada Site dan Project yang terhubung.') }}
                        </p>
                    @endif
                </div>

                <div class="flex shrink-0 flex-wrap items-center gap-2 text-xs font-medium text-sanmal-text-secondary sanmal-numeric">
                    <span class="rounded-md bg-sanmal-surface-secondary px-2.5 py-1 dark:bg-sanmal-surface-secondary-dark">
                        {{ number_format($client->locations_count) }} {{ __('Site') }}
                    </span>
                    <span class="rounded-md bg-sanmal-surface-secondary px-2.5 py-1 dark:bg-sanmal-surface-secondary-dark">
                        {{ number_format($client->projects_count) }} {{ __('Project') }}
                    </span>
                </div>
            </section>

            @include('pages::admin.klien._form', [
                'action' => route('admin.klien.update', $client),
                'method' => 'PUT',
                'cancelUrl' => route('admin.klien.show', $client),
                'submitLabel' => __('Simpan Perubahan'),
                'client' => $client,
            ])
        </x-ui.card>
    </x-ui.page>
</x-layouts::app>
