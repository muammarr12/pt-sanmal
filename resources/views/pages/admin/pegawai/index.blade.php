<x-layouts::app :title="__('Manajemen Pegawai')">
    <x-ui.page gap="4" class="pb-[env(safe-area-inset-bottom,0px)] lg:pb-0">
        <x-admin.shared.page-header
            :title="__('Manajemen Pegawai')"
            :description="__('Kelola akun pegawai dan administrator beserta data kepegawaiannya.')"
        >
            <div class="grid w-full grid-cols-1 gap-2 sm:flex sm:w-auto sm:flex-wrap sm:items-center sm:justify-end">
                @php
                    $employeeExportSummaryParts = array_filter([
                        request()->filled('q') ? __('Pencarian').': '.request('q') : null,
                        request()->filled('status') ? __('Status').': '.request('status') : null,
                    ]);
                    $employeeExportSummary = $employeeExportSummaryParts !== []
                        ? implode(' · ', $employeeExportSummaryParts)
                        : __('Tidak ada filter tambahan (seluruh akun pegawai).');
                @endphp
                <x-ui.export-button
                    :href="route('admin.pegawai.export', request()->only(['q', 'status']))"
                    :label="__('Export Pegawai')"
                    :confirm-title="__('Konfirmasi export daftar pegawai')"
                    :confirm-period="__('Direktori pegawai terfilter')"
                    :confirm-description="__('Mengexport direktori akun pegawai beserta data kepegawaian sesuai filter aktif.')"
                    :summary="$employeeExportSummary"
                    :sheets="['Pegawai']"
                    :sheet-note="__('Memuat NIP, nama, email, telepon, role, jabatan, status kepegawaian, tanggal bergabung, dan status akun.')"
                    modal-id="admin-employee-export-dialog"
                    size="base"
                    class="w-full justify-center sm:w-auto"
                />

                <x-ui.button
                    href="{{ route('admin.permintaan-reset-password.index') }}"
                    variant="outline"
                    size="base"
                    icon="key"
                    class="w-full justify-center sm:w-auto"
                >
                    <span>{{ __('Permintaan reset kata sandi') }}</span>
                    @if (($pendingResetCount ?? 0) > 0)
                        <span class="ms-1 inline-flex min-w-5 items-center justify-center rounded-full bg-sanmal-warning-surface px-1.5 py-0.5 text-xs font-semibold sanmal-numeric text-[var(--sanmal-warning-text)]">
                            {{ number_format($pendingResetCount) }}
                        </span>
                    @endif
                </x-ui.button>

                @if (auth()->user()?->isSuperadmin())
                    <x-ui.button
                        href="{{ route('admin.pegawai.create') }}"
                        variant="primary"
                        size="base"
                        icon="plus"
                        class="w-full justify-center sm:w-auto"
                    >
                        {{ __('Tambah akun') }}
                    </x-ui.button>
                @endif
            </div>
        </x-admin.shared.page-header>

        <x-admin.shared.flash-message />

        <section aria-label="{{ __('Ringkasan akun') }}" class="grid grid-cols-2 gap-2.5 sm:grid-cols-4 sm:gap-3">
            <x-ui.metric
                :label="__('Total akun')"
                :value="number_format($metrics['total'])"
                icon="users"
                tone="brand"
            />
            <x-ui.metric
                :label="__('Aktif')"
                :value="number_format($metrics['active'])"
                icon="check-circle"
                tone="success"
            />
            <x-ui.metric
                :label="__('Menunggu aktivasi')"
                :value="number_format($metrics['pending'])"
                icon="clock"
                tone="pending"
            />
            <x-ui.metric
                :label="__('Nonaktif')"
                :value="number_format($metrics['inactive'])"
                icon="x-circle"
                tone="neutral"
            />
        </section>

        @php
            $hasActiveFilters = request()->filled('q') || request()->filled('status');
            $activeFilterCount = (int) request()->filled('q') + (int) request()->filled('status');
            $activeFilterSummary = $activeFilterCount.' aktif';
            $currentStatus = (string) request('status', '');
            $statusTabs = [
                '' => __('Semua'),
                'active' => __('Aktif'),
                'pending' => __('Menunggu aktivasi'),
                'inactive' => __('Nonaktif'),
            ];
            $baseQuery = request()->only(['q', 'sort', 'direction']);
        @endphp

        <x-admin.shared.filter-panel :collapsible="true" title="Filter akun" :summary="$activeFilterSummary">
            <form
                method="GET"
                action="{{ route('admin.pegawai.index') }}"
                class="grid min-w-0 grid-cols-1 items-end gap-4 md:grid-cols-2 xl:grid-cols-[minmax(0,1fr)_minmax(13rem,0.65fr)_auto] xl:items-end"
            >
                @if (request()->filled('sort'))
                    <input type="hidden" name="sort" value="{{ $sort }}" />
                @endif
                @if (request()->filled('direction'))
                    <input type="hidden" name="direction" value="{{ $direction }}" />
                @endif

                <x-ui.input
                    name="q"
                    :value="request('q')"
                    :label="__('Cari akun')"
                    placeholder="Nama, email, nomor pegawai"
                    icon="magnifying-glass"
                    clearable
                />

                <x-ui.select name="status" :label="__('Status akun')">
                    <flux:select.option value="" :selected="blank(request('status'))">{{ __('Semua') }}</flux:select.option>
                    <flux:select.option value="active" :selected="request('status') === 'active'">{{ __('Aktif') }}</flux:select.option>
                    <flux:select.option value="pending" :selected="request('status') === 'pending'">{{ __('Menunggu aktivasi') }}</flux:select.option>
                    <flux:select.option value="inactive" :selected="request('status') === 'inactive'">{{ __('Nonaktif') }}</flux:select.option>
                </x-ui.select>

                <div class="flex flex-wrap gap-2 md:col-span-2 md:justify-end xl:col-span-1">
                    <x-ui.button
                        type="submit"
                        variant="outline"
                        size="base"
                        icon="magnifying-glass"
                        class="flex-1 sm:flex-none"
                    >
                        {{ __('Filter') }}
                    </x-ui.button>

                    @if ($hasActiveFilters)
                        <x-ui.button
                            href="{{ route('admin.pegawai.index') }}"
                            variant="ghost"
                            size="base"
                            class="flex-1 sm:flex-none"
                        >
                            {{ __('Atur ulang') }}
                        </x-ui.button>
                    @endif
                </div>
            </form>
        </x-admin.shared.filter-panel>

        {{-- Bar filter cepat status akun --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <nav class="flex flex-wrap items-center gap-1.5" aria-label="{{ __('Filter cepat status akun') }}">
                @foreach ($statusTabs as $statusValue => $statusLabel)
                    @php
                        $isQuickActive = $currentStatus === $statusValue;
                        $tabUrl = route('admin.pegawai.index', array_filter(array_merge($baseQuery, [
                            'status' => $statusValue !== '' ? $statusValue : null,
                        ]), fn ($v) => $v !== null && $v !== ''));
                    @endphp
                    <a
                        href="{{ $tabUrl }}"
                        @if ($isQuickActive) aria-current="page" @endif
                        class="{{ $isQuickActive
                            ? 'border-sanmal-brand-blue bg-sanmal-brand-blue font-semibold text-white shadow-xs'
                            : 'border-sanmal-control-border bg-sanmal-surface-card text-sanmal-text-secondary hover:border-sanmal-brand-blue hover:text-[var(--sanmal-text-primary)] dark:border-sanmal-control-border dark:bg-sanmal-surface-card-dark' }}
                            inline-flex min-h-11 md:min-h-9 cursor-pointer items-center rounded-lg border px-3.5 text-xs sm:text-sm font-medium transition-colors duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)]"
                    >
                        {{ $statusLabel }}
                    </a>
                @endforeach
            </nav>

            <span class="text-xs font-medium sanmal-numeric text-sanmal-text-muted xl:hidden">
                {{ number_format($employees->total()) }} {{ __('akun') }}
            </span>
        </div>

        @if ($employees->count())
            <x-admin.pegawai.mobile-cards :employees="$employees" />

            <x-admin.pegawai.directory-table
                :employees="$employees"
                :sort="$sort"
                :direction="$direction"
            />
        @else
            <x-admin.shared.empty-state
                icon="users"
                :title="$hasActiveFilters ? __('Tidak ada akun ditemukan') : __('Belum ada akun pegawai')"
                :message="__('Belum ada akun yang sesuai dengan filter.')"
            >
                {{ __('Belum ada akun yang sesuai dengan filter.') }}
                <x-slot:action>
                    @if ($hasActiveFilters)
                        <x-ui.button href="{{ route('admin.pegawai.index') }}" variant="outline" icon="x-mark">
                            {{ __('Atur ulang') }}
                        </x-ui.button>
                    @elseif (auth()->user()?->isSuperadmin())
                        <x-ui.button href="{{ route('admin.pegawai.create') }}" variant="primary" icon="plus">
                            {{ __('Tambah akun') }}
                        </x-ui.button>
                    @endif
                </x-slot:action>
            </x-admin.shared.empty-state>
        @endif
    </x-ui.page>
</x-layouts::app>
