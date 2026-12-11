{{-- Shared export trigger and confirmation modal. --}}
@props([
    'href' => null,
    'options' => [],
    'summary' => null,
    'warning' => null,
    'label' => null,
    'confirm-label' => null,
    'confirmTitle' => null,
    'confirmDescription' => null,
    'confirmPeriod' => null,
    'sheets' => [],
    'evidenceSheet' => null,
    'sheetNote' => null,
    'modalId' => 'export-confirm-dialog',
    'allowPhotoToggle' => false,
    'defaultIncludePhotos' => false,
])

@php
    $label ??= __('Export');
    $confirmLabel ??= __('Unduh sekarang');
    $sheets = array_values(array_filter($sheets));
@endphp

@if ($options !== [])
    <div
        x-data="{
            exportConfirmOpen: false,
            baseExportUrl: '',
            exportUrl: '',
            exportOptionLabel: '',
            exportPeriod: '',
            exportDescription: '',
            customSheets: null,
            customSheetNote: '',
            includePhotos: @js($defaultIncludePhotos),
            estimatedRows: null,
            syncThreshold: @js(\App\Support\Reporting\AsyncExportDispatcher::SYNC_ROW_THRESHOLD),
            preparing: false,
            get willQueue() {
                // `this` merujuk proxy reaktif Alpine; dependency terlacak lewat akses proxy.
                return this.includePhotos || (this.estimatedRows !== null && this.estimatedRows > this.syncThreshold);
            },
            syncExportUrl() {
                if (!this.baseExportUrl) {
                    this.exportUrl = '';
                    return;
                }
                try {
                    const parsed = new URL(this.baseExportUrl, window.location.origin);
                    if (@js($allowPhotoToggle)) {
                        parsed.searchParams.set('include_photos', this.includePhotos ? '1' : '0');
                    } else {
                        parsed.searchParams.delete('include_photos');
                    }
                    this.exportUrl = parsed.toString();
                } catch (e) {
                    this.exportUrl = this.baseExportUrl;
                }
            },
            openConfirm(el) {
                this.baseExportUrl = el.href;
                this.exportOptionLabel = el.dataset.optionLabel || '';
                this.exportPeriod = el.dataset.period || '';
                this.exportDescription = el.dataset.description || '';
                try {
                    this.customSheets = el.dataset.sheets ? JSON.parse(el.dataset.sheets) : null;
                } catch (e) {
                    this.customSheets = null;
                }
                this.customSheetNote = el.dataset.sheetNote || '';
                this.includePhotos = @js($defaultIncludePhotos);
                this.estimatedRows = el.dataset.estimatedRows === '' || el.dataset.estimatedRows === undefined
                    ? null
                    : parseInt(el.dataset.estimatedRows, 10);
                this.preparing = false;
                this.syncExportUrl();
                this.exportConfirmOpen = true;
            }
        }"
        {{ $attributes->class(['w-full sm:w-auto']) }}
    >
        <flux:dropdown position="bottom" align="end">
            <x-ui.button size="sm" variant="outline" class="w-full justify-center whitespace-nowrap sm:w-auto" icon="arrow-down-tray">
                <span class="inline-flex items-center gap-2 whitespace-nowrap">
                    {{ $label }}
                    <flux:icon name="chevron-down" variant="micro" />
                </span>
            </x-ui.button>

            <flux:menu>
                @foreach ($options as $option)
                    @if ($option['divider_before'] ?? false)
                        <flux:menu.separator />
                    @endif

                    <flux:menu.item
                        :href="$option['href']"
                        :data-option-label="$option['label'] ?? ''"
                        :data-period="$option['period'] ?? ''"
                        :data-description="$option['description']"
                        :data-sheets="isset($option['sheets']) ? json_encode($option['sheets']) : ''"
                        :data-sheet-note="$option['sheet_note'] ?? ''"
                        :data-estimated-rows="$option['estimated_rows'] ?? ''"
                        x-on:click.prevent="openConfirm($el)"
                        :icon="$option['icon']"
                    >
                        {{ $option['label'] }}
                    </flux:menu.item>
                @endforeach
            </flux:menu>
        </flux:dropdown>

        <x-ui.modal id="{{ $modalId }}" :title="$confirmTitle ?? __('Konfirmasi export')" model="exportConfirmOpen" max-width="max-w-lg">
            <div class="space-y-4">
                {{-- Tier 1: Scope & Active Filter Summary Card --}}
                <div class="rounded-xl border border-sanmal-border bg-sanmal-surface-secondary/50 p-3.5 dark:border-sanmal-border-dark dark:bg-sanmal-surface-secondary-dark/40">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-semibold uppercase tracking-wide text-[var(--sanmal-text-muted)]">{{ __('Cakupan Export') }}</span>
                        <span class="inline-flex items-center rounded-md border border-sanmal-border bg-sanmal-surface-primary px-2 py-0.5 text-xs font-semibold tracking-wide text-sanmal-ink dark:border-sanmal-border-dark dark:bg-sanmal-surface-primary-dark">XLSX</span>
                    </div>

                    <div x-show="exportOptionLabel || exportPeriod" x-cloak class="mt-1.5 flex flex-wrap items-baseline gap-x-2 gap-y-0.5">
                        <span x-show="exportOptionLabel" class="text-sm font-semibold text-sanmal-ink" x-text="exportOptionLabel"></span>
                        <span x-show="exportPeriod" class="sanmal-numeric text-xs font-medium text-[var(--sanmal-text-secondary)]" x-text="exportPeriod"></span>
                    </div>

                    <p class="mt-1.5 text-sm leading-relaxed text-[var(--sanmal-text-secondary)]" x-text="exportDescription"></p>

                    @if ($summary)
                        <div class="mt-3 border-t border-sanmal-border/70 pt-2.5 dark:border-sanmal-border-dark/70">
                            <p class="text-xs font-medium text-[var(--sanmal-text-muted)]">{{ __('Filter aktif') }}</p>
                            <p class="mt-0.5 text-xs leading-relaxed text-[var(--sanmal-text-primary)]">{{ $summary }}</p>
                        </div>
                    @endif
                </div>

                {{-- Tier 2: Workbook Sheets Preview --}}
                @if ($sheets !== [] || $evidenceSheet || $sheetNote)
                    <div class="space-y-2">
                        <p class="text-xs font-semibold uppercase tracking-wide text-[var(--sanmal-text-muted)]">{{ __('Isi Workbook') }}</p>

                        @if ($sheets !== [] || $evidenceSheet)
                            <div class="flex flex-wrap items-center gap-1.5">
                                @if ($sheets !== [])
                                    <div x-show="!customSheets" class="contents">
                                        @foreach ($sheets as $sheet)
                                            <span class="inline-flex items-center rounded-md border border-sanmal-border bg-sanmal-surface-secondary px-2 py-0.5 text-xs font-medium text-sanmal-ink dark:border-sanmal-border-dark dark:bg-sanmal-surface-secondary-dark">{{ $sheet }}</span>
                                        @endforeach
                                    </div>
                                @endif

                                <template x-if="customSheets && customSheets.length > 0">
                                    <div class="contents">
                                        <template x-for="sheet in customSheets" :key="sheet">
                                            <span class="inline-flex items-center rounded-md border border-sanmal-border bg-sanmal-surface-secondary px-2 py-0.5 text-xs font-medium text-sanmal-ink dark:border-sanmal-border-dark dark:bg-sanmal-surface-secondary-dark" x-text="sheet"></span>
                                        </template>
                                    </div>
                                </template>

                                @if ($allowPhotoToggle && $evidenceSheet)
                                    <span
                                        x-show="includePhotos"
                                        x-cloak
                                        class="inline-flex items-center rounded-md border border-sanmal-brand-blue/30 bg-sanmal-brand-blue/10 px-2 py-0.5 text-xs font-medium text-sanmal-brand-blue dark:border-sanmal-brand-blue/40 dark:bg-sanmal-brand-blue/20 dark:text-sky-300"
                                    >+ {{ $evidenceSheet }}</span>
                                @elseif ($evidenceSheet)
                                    <span class="inline-flex items-center rounded-md border border-sanmal-border bg-sanmal-surface-secondary px-2 py-0.5 text-xs font-medium text-sanmal-ink dark:border-sanmal-border-dark dark:bg-sanmal-surface-secondary-dark">{{ $evidenceSheet }}</span>
                                @endif
                            </div>
                        @endif

                        @if ($sheetNote)
                            <p x-show="!customSheetNote" class="text-xs leading-relaxed text-[var(--sanmal-text-muted)]">{{ $sheetNote }}</p>
                        @endif
                        <p x-show="customSheetNote" x-cloak class="text-xs leading-relaxed text-[var(--sanmal-text-muted)]" x-text="customSheetNote"></p>
                    </div>
                @endif

                {{-- Tier 3: Optional Export Behavior Toggles --}}
                @if ($allowPhotoToggle)
                    <div class="space-y-1.5">
                        <p class="text-xs font-semibold uppercase tracking-wide text-[var(--sanmal-text-muted)]">{{ __('Opsi Tambahan') }}</p>
                        <div class="divide-y divide-sanmal-border/70 rounded-xl border border-sanmal-border bg-sanmal-surface-primary dark:divide-sanmal-border-dark/70 dark:border-sanmal-border-dark dark:bg-sanmal-surface-primary-dark">
                            @if ($allowPhotoToggle)
                                <label class="flex min-h-11 cursor-pointer items-start gap-3 px-3.5 py-2.5 text-sm text-[var(--sanmal-text-primary)] transition-colors hover:bg-sanmal-surface-secondary/40">
                                    <input
                                        type="checkbox"
                                        x-model="includePhotos"
                                        x-on:change="syncExportUrl()"
                                        class="mt-0.5 size-4 rounded border-sanmal-control-border text-sanmal-brand-blue focus:ring-sanmal-brand-blue"
                                    />
                                    <span>
                                        @if (filled($evidenceSheet))
                                            <span class="font-medium">{{ __('Sertakan bukti GPS detail & thumbnail foto selfie') }}</span>
                                            <span class="mt-0.5 block text-xs leading-relaxed text-[var(--sanmal-text-muted)]">{{ __('Menambahkan sheet bukti lapangan dengan koordinat lengkap dan foto (lebih lambat).') }}</span>
                                        @else
                                            <span class="font-medium">{{ __('Sertakan thumbnail foto selfie') }}</span>
                                            <span class="mt-0.5 block text-xs leading-relaxed text-[var(--sanmal-text-muted)]">{{ __('Menanamkan foto Masuk & Pulang langsung di sheet Detail (lebih lambat).') }}</span>
                                        @endif
                                    </span>
                                </label>
                            @endif
                        </div>
                    </div>
                @endif

                {{-- Tier 4: Calm Informational Callout --}}
                @if ($warning)
                    <div class="flex items-start gap-2.5 rounded-xl border border-sanmal-border bg-sanmal-surface-secondary/40 px-3.5 py-2.5 text-xs leading-relaxed text-[var(--sanmal-text-secondary)] dark:border-sanmal-border-dark dark:bg-sanmal-surface-secondary-dark/30">
                        <flux:icon name="information-circle" variant="mini" class="mt-0.5 shrink-0 text-[var(--sanmal-text-muted)]" />
                        <span>{{ $warning }}</span>
                    </div>
                @endif

                {{-- Satu kalimat status: sistem yang memutuskan, admin tidak memilih cara. --}}
                <div x-show="willQueue || estimatedRows !== null" x-cloak class="text-xs leading-relaxed text-[var(--sanmal-text-secondary)]">
                    <span x-show="!willQueue" x-text="@js(__('File langsung diunduh (± :rows baris).')).replace(':rows', estimatedRows)"></span>
                    <template x-if="willQueue">
                        <span>{{ \Illuminate\Support\Str::before(__('File diproses di latar belakang. Hasilnya muncul di Riwayat Export dalam beberapa menit.'), 'Riwayat Export') }}<a href="{{ route('ekspor.index') }}" class="font-medium text-sanmal-link underline underline-offset-2">{{ __('Riwayat Export') }}</a>{{ \Illuminate\Support\Str::after(__('File diproses di latar belakang. Hasilnya muncul di Riwayat Export dalam beberapa menit.'), 'Riwayat Export') }}</span>
                    </template>
                </div>
            </div>

            <x-slot:actions>
                <x-ui.button type="button" variant="outline" class="w-full sm:w-auto" x-on:click="exportConfirmOpen = false">{{ __('Batal') }}</x-ui.button>
                {{-- href="#" wajib agar x-ui.button merender <a>; nilainya ditimpa Alpine lewat
                     x-bind:href setelah openConfirm mengisi exportUrl. x-if mencegah tautan mati tampil. --}}
                <template x-if="exportUrl">
                    <x-ui.button
                        href="#"
                        x-bind:href="exportUrl"
                        x-bind:disabled="preparing"
                        x-bind:aria-busy="preparing ? 'true' : 'false'"
                        variant="primary"
                        class="order-first w-full sm:order-none sm:w-auto"
                        x-on:click="if (preparing) { $event.preventDefault(); return; } if (willQueue) { exportConfirmOpen = false; return; } preparing = true; setTimeout(() => { preparing = false; exportConfirmOpen = false; }, 5000);"
                    >
                        <span x-show="preparing" x-cloak x-text="@js(__('Menyiapkan file…'))"></span>
                        <span x-show="!willQueue && !preparing" x-text="@js(__('Unduh sekarang'))"></span>
                        <span x-show="willQueue && !preparing" x-cloak x-text="@js(__('Proses di latar belakang'))"></span>
                    </x-ui.button>
                </template>
            </x-slot:actions>
        </x-ui.modal>
    </div>
@elseif ($href !== null && $confirmDescription !== null)
    <div x-data="{ exportConfirmOpen: false }" class="flex w-full sm:inline-flex sm:w-auto">
        <x-ui.button
            type="button"
            variant="outline"
            icon="arrow-down-tray"
            x-on:click="exportConfirmOpen = true"
            {{ $attributes }}
        >
            {{ $label }}
        </x-ui.button>

        <x-ui.modal id="{{ $modalId }}" :title="$confirmTitle ?? __('Konfirmasi export')" model="exportConfirmOpen" max-width="max-w-lg">
            <div class="space-y-4">
                {{-- Tier 1: Scope & Active Filter Summary Card --}}
                <div class="rounded-xl border border-sanmal-border bg-sanmal-surface-secondary/50 p-3.5 dark:border-sanmal-border-dark dark:bg-sanmal-surface-secondary-dark/40">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-semibold uppercase tracking-wide text-[var(--sanmal-text-muted)]">{{ __('Cakupan Export') }}</span>
                        <span class="inline-flex items-center rounded-md border border-sanmal-border bg-sanmal-surface-primary px-2 py-0.5 text-xs font-semibold tracking-wide text-sanmal-ink dark:border-sanmal-border-dark dark:bg-sanmal-surface-primary-dark">XLSX</span>
                    </div>

                    @if ($confirmPeriod)
                        <div class="mt-1.5 text-sm font-semibold text-sanmal-ink sanmal-numeric">{{ $confirmPeriod }}</div>
                    @endif

                    <p class="mt-1.5 text-sm leading-relaxed text-[var(--sanmal-text-secondary)]">{{ $confirmDescription }}</p>

                    @if ($summary)
                        <div class="mt-3 border-t border-sanmal-border/70 pt-2.5 dark:border-sanmal-border-dark/70">
                            <p class="text-xs font-medium text-[var(--sanmal-text-muted)]">{{ __('Filter aktif') }}</p>
                            <p class="mt-0.5 text-xs leading-relaxed text-[var(--sanmal-text-primary)]">{{ $summary }}</p>
                        </div>
                    @endif
                </div>

                {{-- Tier 2: Workbook Sheets Preview --}}
                @if ($sheets !== [] || $evidenceSheet || $sheetNote)
                    <div class="space-y-2">
                        <p class="text-xs font-semibold uppercase tracking-wide text-[var(--sanmal-text-muted)]">{{ __('Isi Workbook') }}</p>

                        @if ($sheets !== [] || $evidenceSheet)
                            <div class="flex flex-wrap items-center gap-1.5">
                                @foreach ($sheets as $sheet)
                                    <span class="inline-flex items-center rounded-md border border-sanmal-border bg-sanmal-surface-secondary px-2 py-0.5 text-xs font-medium text-sanmal-ink dark:border-sanmal-border-dark dark:bg-sanmal-surface-secondary-dark">{{ $sheet }}</span>
                                @endforeach
                                @if ($evidenceSheet)
                                    <span class="inline-flex items-center rounded-md border border-sanmal-border bg-sanmal-surface-secondary px-2 py-0.5 text-xs font-medium text-sanmal-ink dark:border-sanmal-border-dark dark:bg-sanmal-surface-secondary-dark">{{ $evidenceSheet }}</span>
                                @endif
                            </div>
                        @endif

                        @if ($sheetNote)
                            <p class="text-xs leading-relaxed text-[var(--sanmal-text-muted)]">{{ $sheetNote }}</p>
                        @endif
                    </div>
                @endif

                {{-- Tier 4: Calm Informational Callout --}}
                @if ($warning)
                    <div class="flex items-start gap-2.5 rounded-xl border border-sanmal-border bg-sanmal-surface-secondary/40 px-3.5 py-2.5 text-xs leading-relaxed text-[var(--sanmal-text-secondary)] dark:border-sanmal-border-dark dark:bg-sanmal-surface-secondary-dark/30">
                        <flux:icon name="information-circle" variant="mini" class="mt-0.5 shrink-0 text-[var(--sanmal-text-muted)]" />
                        <span>{{ $warning }}</span>
                    </div>
                @endif
            </div>

            <x-slot:actions>
                <x-ui.button type="button" variant="outline" class="w-full sm:w-auto" x-on:click="exportConfirmOpen = false">{{ __('Batal') }}</x-ui.button>
                <x-ui.button :href="$href" variant="primary" class="w-full sm:w-auto">
                    {{ $confirmLabel }}
                </x-ui.button>
            </x-slot:actions>
        </x-ui.modal>
    </div>
@elseif ($href !== null)
    <x-ui.button :href="$href" variant="outline" icon="arrow-down-tray" {{ $attributes }}>
        {{ $label }}
    </x-ui.button>
@else
    <x-ui.button type="submit" variant="outline" icon="arrow-down-tray" {{ $attributes }}>
        {{ $label }}
    </x-ui.button>
@endif
