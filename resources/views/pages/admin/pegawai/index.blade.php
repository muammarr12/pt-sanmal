<x-layouts::app :title="__('Manajemen Pegawai')">
    <x-ui.page gap="4" class="pb-[env(safe-area-inset-bottom,0px)] lg:pb-0">
        <x-admin.page-header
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
        </x-admin.page-header>

        <x-admin.flash-message />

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

        <x-admin.filter-panel :collapsible="true" title="Filter akun" :summary="$activeFilterSummary">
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
        </x-admin.filter-panel>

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
            {{-- Mobile & Tablet: Kartu Pegawai --}}
            <div class="grid grid-cols-1 gap-3 lg:grid-cols-2 xl:hidden">
                @foreach ($employees as $employee)
                    <article class="min-w-0">
                        <x-ui.card padding="p-4" class="flex h-full min-w-0 flex-col gap-3">
                            <div class="flex min-w-0 items-start justify-between gap-3">
                                <div class="flex min-w-0 items-center gap-3">
                                    <x-ui.avatar
                                        :name="$employee->user->name"
                                        :initials="$employee->user->initials()"
                                        :src="$employee->user->profilePhotoUrl()"
                                        size="sm"
                                    />

                                    <div class="min-w-0">
                                        <h2 class="break-words text-sm font-semibold leading-snug text-[var(--sanmal-text-primary)]">
                                            <a
                                                href="{{ route('admin.pegawai.show', $employee) }}"
                                                class="rounded-sm transition-colors hover:text-sanmal-brand-blue focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)] dark:hover:text-[var(--color-sanmal-brand-blue-light)]"
                                            >
                                                {{ $employee->user->name }}
                                            </a>
                                        </h2>
                                        <p class="mt-0.5 break-all text-xs text-[var(--sanmal-text-muted)]">
                                            {{ $employee->user->email }}
                                        </p>
                                    </div>
                                </div>

                                <x-admin.employee-status-badge :user="$employee->user" class="shrink-0" />
                            </div>

                            <dl class="grid grid-cols-2 gap-x-3 gap-y-2.5 rounded-lg bg-sanmal-surface-secondary/50 p-3 text-sm dark:bg-sanmal-surface-secondary-dark/45">
                                <x-ui.metadata-item
                                    :label="__('Nomor pegawai')"
                                    label-class="text-xs text-[var(--sanmal-text-muted)]"
                                    value-class="mt-0.5 break-words font-medium text-[var(--sanmal-text-primary)] sanmal-numeric"
                                >{{ $employee->employee_number ?: '—' }}</x-ui.metadata-item>
                                <x-ui.metadata-item
                                    :label="__('Role')"
                                    label-class="text-xs text-[var(--sanmal-text-muted)]"
                                    value-class="mt-0.5 break-words font-medium text-[var(--sanmal-text-primary)]"
                                >{{ $employee->user->role->label() }}</x-ui.metadata-item>
                                <x-ui.metadata-item
                                    :label="__('Jabatan')"
                                    label-class="text-xs text-[var(--sanmal-text-muted)]"
                                    value-class="mt-0.5 break-words font-medium text-[var(--sanmal-text-primary)]"
                                >{{ $employee->positionLabel() ?: '—' }}</x-ui.metadata-item>
                                <x-ui.metadata-item
                                    :label="__('Nomor telepon')"
                                    label-class="text-xs text-[var(--sanmal-text-muted)]"
                                    value-class="mt-0.5 break-all font-medium text-[var(--sanmal-text-primary)] sanmal-numeric"
                                >{{ $employee->phone ?: '—' }}</x-ui.metadata-item>
                            </dl>

                            <div class="mt-auto flex items-center gap-2 border-t border-sanmal-border pt-3 dark:border-sanmal-border-dark/60">
                                <x-ui.button
                                    size="sm"
                                    variant="ghost"
                                    class="flex-1 justify-center"
                                    href="{{ route('admin.pegawai.show', $employee) }}"
                                >
                                    {{ __('Detail') }}
                                </x-ui.button>
                                <x-ui.button
                                    size="sm"
                                    variant="outline"
                                    class="flex-1 justify-center"
                                    href="{{ route('admin.pegawai.edit', $employee) }}"
                                >
                                    {{ __('Edit akun') }}
                                </x-ui.button>
                            </div>
                        </x-ui.card>
                    </article>
                @endforeach

                <div class="col-span-full pt-2">
                    {{ $employees->links('pagination::tailwind', ['variant' => 'minimal']) }}
                </div>
            </div>

            {{-- Desktop: Tabel Direktori Pegawai --}}
            <x-ui.card padding="p-0" class="hidden overflow-hidden xl:block">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-sanmal-border px-5 py-4 dark:border-sanmal-border-dark/60">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-base font-semibold text-[var(--sanmal-text-primary)]">{{ __('Direktori Pegawai') }}</h2>
                            <x-ui.badge color="neutral" class="sanmal-numeric">{{ number_format($employees->total()) }} {{ __('Akun') }}</x-ui.badge>
                        </div>
                        <p class="mt-0.5 text-sm text-[var(--sanmal-text-muted)]">
                            {{ __('Klik nama pegawai untuk melihat profil lengkap, atau kelola data dan status akses akun.') }}
                        </p>
                    </div>
                </div>

                <div
                    class="overflow-x-auto overscroll-x-contain"
                    role="region"
                    aria-label="{{ __('Tabel manajemen akun; geser horizontal untuk melihat seluruh kolom') }}"
                    tabindex="0"
                >
                    @php
                        $currentSort = $sort;
                        $currentDirection = $direction;
                        $sortQuery = request()->query();
                        unset($sortQuery['page']);
                        $sortUrl = function (string $column) use ($currentSort, $currentDirection, $sortQuery): string {
                            $direction = $currentSort === $column && $currentDirection === 'asc' ? 'desc' : 'asc';

                            return route('admin.pegawai.index', array_merge($sortQuery, [
                                'sort' => $column,
                                'direction' => $direction,
                            ]));
                        };
                        $sortIcon = fn (string $column): string => $currentSort !== $column
                            ? 'chevron-up-down'
                            : ($currentDirection === 'asc' ? 'chevron-up' : 'chevron-down');
                        $sortIconClass = fn (string $column): string => $currentSort === $column
                            ? 'text-[var(--sanmal-text-primary)]'
                            : 'text-[var(--sanmal-text-muted)] opacity-60';
                    @endphp
                    <table class="sanmal-table min-w-[56rem] w-full text-left text-sm">
                        <thead class="border-b border-sanmal-border bg-sanmal-surface-secondary/50 text-xs font-semibold text-[var(--sanmal-text-muted)] dark:border-sanmal-border-dark/60 dark:bg-sanmal-surface-secondary-dark/50">
                            <tr>
                                <th scope="col" aria-sort="{{ $currentSort === 'account' ? ($currentDirection === 'desc' ? 'descending' : 'ascending') : 'none' }}" class="px-4 py-3 first:ps-5">
                                    <a href="{{ $sortUrl('account') }}" class="inline-flex items-center gap-1 rounded-sm font-semibold text-[var(--sanmal-text-primary)] hover:text-sanmal-brand-blue hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)] dark:hover:text-[var(--color-sanmal-brand-blue-light)]" aria-label="{{ __('Urutkan akun') }}">
                                        {{ __('Akun') }}
                                        <flux:icon :name="$sortIcon('account')" variant="micro" class="size-4 shrink-0 {{ $sortIconClass('account') }}" aria-hidden="true" />
                                    </a>
                                </th>
                                <th scope="col" aria-sort="{{ $currentSort === 'number' ? ($currentDirection === 'desc' ? 'descending' : 'ascending') : 'none' }}" class="px-4 py-3">
                                    <a href="{{ $sortUrl('number') }}" class="inline-flex items-center gap-1 rounded-sm font-semibold text-[var(--sanmal-text-primary)] hover:text-sanmal-brand-blue hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)] dark:hover:text-[var(--color-sanmal-brand-blue-light)]" aria-label="{{ __('Urutkan nomor pegawai') }}">
                                        {{ __('Nomor') }}
                                        <flux:icon :name="$sortIcon('number')" variant="micro" class="size-4 shrink-0 {{ $sortIconClass('number') }}" aria-hidden="true" />
                                    </a>
                                </th>
                                <th scope="col" aria-sort="{{ $currentSort === 'role' ? ($currentDirection === 'desc' ? 'descending' : 'ascending') : 'none' }}" class="px-4 py-3">
                                    <a href="{{ $sortUrl('role') }}" class="inline-flex items-center gap-1 rounded-sm font-semibold text-[var(--sanmal-text-primary)] hover:text-sanmal-brand-blue hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)] dark:hover:text-[var(--color-sanmal-brand-blue-light)]" aria-label="{{ __('Urutkan role') }}">
                                        {{ __('Role') }}
                                        <flux:icon :name="$sortIcon('role')" variant="micro" class="size-4 shrink-0 {{ $sortIconClass('role') }}" aria-hidden="true" />
                                    </a>
                                </th>
                                <th scope="col" aria-sort="{{ $currentSort === 'position' ? ($currentDirection === 'desc' ? 'descending' : 'ascending') : 'none' }}" class="px-4 py-3">
                                    <a href="{{ $sortUrl('position') }}" class="inline-flex items-center gap-1 rounded-sm font-semibold text-[var(--sanmal-text-primary)] hover:text-sanmal-brand-blue hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)] dark:hover:text-[var(--color-sanmal-brand-blue-light)]" aria-label="{{ __('Urutkan jabatan') }}">
                                        {{ __('Jabatan') }}
                                        <flux:icon :name="$sortIcon('position')" variant="micro" class="size-4 shrink-0 {{ $sortIconClass('position') }}" aria-hidden="true" />
                                    </a>
                                </th>
                                <th scope="col" class="px-4 py-3">{{ __('Status') }}</th>
                                <th scope="col" class="px-4 py-3 text-right last:pe-5">
                                    <span class="sr-only">{{ __('Aksi') }}</span>
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-sanmal-border/60 dark:divide-sanmal-border-dark/40">
                            @foreach ($employees as $employee)
                                <tr class="group/row align-middle transition-colors duration-150 hover:bg-sanmal-surface-secondary/60 dark:hover:bg-sanmal-surface-elevated-dark/60">
                                    <td class="px-4 py-3.5 first:ps-5">
                                        <div class="flex items-center gap-3">
                                            <x-ui.avatar
                                                :name="$employee->user->name"
                                                :initials="$employee->user->initials()"
                                                :src="$employee->user->profilePhotoUrl()"
                                                size="sm"
                                            />

                                            <div class="min-w-0">
                                                <a
                                                    href="{{ route('admin.pegawai.show', $employee) }}"
                                                    class="block font-semibold text-[var(--sanmal-text-primary)] transition-colors hover:text-sanmal-brand-blue focus-visible:rounded-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)] dark:hover:text-[var(--color-sanmal-brand-blue-light)]"
                                                >
                                                    {{ $employee->user->name }}
                                                </a>
                                                <p class="break-all text-xs text-[var(--sanmal-text-muted)]">{{ $employee->user->email }}</p>
                                                @if ($employee->phone)
                                                    <p class="mt-0.5 sanmal-numeric text-xs text-[var(--sanmal-text-muted)]">{{ $employee->phone }}</p>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td class="max-w-40 break-words px-4 py-3.5 font-medium text-[var(--sanmal-text-primary)] sanmal-numeric">
                                        {{ $employee->employee_number ?: '—' }}
                                    </td>
                                    <td class="px-4 py-3.5">
                                        <x-ui.badge size="sm" :color="$employee->user->isAdmin() ? 'info' : 'neutral'">
                                            {{ $employee->user->role->label() }}
                                        </x-ui.badge>
                                    </td>
                                    <td class="max-w-56 break-words px-4 py-3.5 text-[var(--sanmal-text-secondary)]">
                                        {{ $employee->positionLabel() ?: '—' }}
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3.5">
                                        <x-admin.employee-status-badge :user="$employee->user" />
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3.5 text-right last:pe-5">
                                        <div class="inline-flex items-center justify-end gap-1.5">
                                            <x-ui.button
                                                size="sm"
                                                variant="ghost"
                                                href="{{ route('admin.pegawai.edit', $employee) }}"
                                            >
                                                {{ __('Edit') }}
                                            </x-ui.button>
                                            <x-ui.button
                                                size="sm"
                                                variant="outline"
                                                icon-trailing="chevron-right"
                                                href="{{ route('admin.pegawai.show', $employee) }}"
                                            >
                                                {{ __('Detail') }}
                                            </x-ui.button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="border-t border-sanmal-border bg-sanmal-surface-card px-5 py-3 dark:border-sanmal-border-dark/60 dark:bg-sanmal-surface-card-dark">
                    {{ $employees->links('pagination::tailwind', ['variant' => 'integrated']) }}
                </div>
            </x-ui.card>
        @else
            <x-admin.empty-state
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
            </x-admin.empty-state>
        @endif
    </x-ui.page>
</x-layouts::app>
