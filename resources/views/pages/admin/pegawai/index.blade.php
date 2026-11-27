<x-layouts::app :title="__('Manajemen Akun')">
    <x-ui.page>
        <x-admin.page-header
            :title="__('Manajemen Pegawai')"
            :description="__('Kelola akun pegawai dan administrator beserta data kepegawaiannya.')"
        >
            <div class="flex w-full flex-wrap justify-end gap-2">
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
                    :label="__('Ekspor Pegawai')"
                    :confirm-title="__('Konfirmasi ekspor daftar pegawai')"
                    :confirm-period="__('Direktori pegawai terfilter')"
                    :confirm-description="__('Mengekspor direktori akun pegawai beserta data kepegawaian sesuai filter aktif.')"
                    :summary="$employeeExportSummary"
                    :sheets="['Pegawai']"
                    :sheet-note="__('Memuat NIP, nama, email, telepon, role, jabatan, status kepegawaian, tanggal bergabung, dan status akun.')"
                    modal-id="admin-employee-export-dialog"
                    size="base"
                />
                <x-ui.button href="{{ route('admin.permintaan-reset-password.index') }}" variant="outline">
                    {{ __('Permintaan reset password') }}
                </x-ui.button>
                @if (auth()->user()?->isSuperadmin())
                    <x-ui.button href="{{ route('admin.pegawai.create') }}" variant="primary" icon="plus">
                        {{ __('Tambah akun') }}
                    </x-ui.button>
                @endif
            </div>
        </x-admin.page-header>

        <x-admin.flash-message />

        <section aria-label="{{ __('Ringkasan akun') }}" class="flex flex-wrap items-center gap-x-6 gap-y-3 rounded-xl border border-sanmal-border bg-sanmal-surface-card px-4 py-3 text-sm dark:border-sanmal-border-dark/60 dark:bg-sanmal-surface-card-dark sm:px-5">
            <div class="flex items-center gap-2 font-semibold text-[var(--sanmal-text-primary)]">
                <flux:icon name="users" class="size-4 text-sanmal-brand-blue dark:text-sanmal-brand-blue-light" />
                <span>{{ __(':count akun', ['count' => number_format($metrics['total'])]) }}</span>
            </div>
            <span class="flex items-center gap-2 text-[var(--sanmal-text-secondary)]"><span class="size-2 rounded-full bg-sanmal-success" aria-hidden="true"></span>{{ __(':count aktif', ['count' => number_format($metrics['active'])]) }}</span>
            <span class="flex items-center gap-2 text-[var(--sanmal-text-secondary)]"><span class="size-2 rounded-full bg-sanmal-warning" aria-hidden="true"></span>{{ __(':count menunggu aktivasi', ['count' => number_format($metrics['pending'])]) }}</span>
            <span class="flex items-center gap-2 text-[var(--sanmal-text-secondary)]"><span class="size-2 rounded-full bg-sanmal-danger" aria-hidden="true"></span>{{ __(':count nonaktif', ['count' => number_format($metrics['inactive'])]) }}</span>
        </section>

        @php
            $activeFilterCount = (int) request()->filled('q') + (int) request()->filled('status');
            $activeFilterSummary = $activeFilterCount.' aktif';
        @endphp

        <x-admin.filter-panel :collapsible="true" title="Filter akun" :summary="$activeFilterSummary">
            <form
                method="GET"
                class="grid min-w-0 grid-cols-1 items-end gap-4 md:grid-cols-2 xl:grid-cols-[minmax(0,1fr)_minmax(12rem,0.7fr)_auto] xl:items-end"
            >
                <x-ui.input
                    name="q"
                    :value="request('q')"
                    :label="__('Cari akun')"
                    placeholder="Nama, email, nomor pegawai"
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

                    @if (request()->filled('q') || request()->filled('status'))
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

        @if ($employees->count())
            <div class="grid grid-cols-1 gap-3 lg:grid-cols-2 xl:hidden">
                @foreach ($employees as $employee)
                    <article class="min-w-0">
                        <x-ui.card padding="p-4" class="flex h-full min-w-0 flex-col gap-3">
                            <div class="flex min-w-0 items-start justify-between gap-3">
                                <div class="flex min-w-0 items-center gap-3">
                                    <x-ui.avatar :name="$employee->user->name" size="sm" />

                                    <div class="min-w-0">
                                        <h2 class="break-words font-semibold text-[var(--sanmal-text-primary)]">
                                            {{ $employee->user->name }}
                                        </h2>
                                        <p class="mt-0.5 break-all text-sm text-[var(--sanmal-text-muted)]">
                                            {{ $employee->user->email }}
                                        </p>
                                    </div>
                                </div>

                                <x-admin.employee-status-badge :user="$employee->user" class="shrink-0" />
                            </div>

                            <dl class="grid grid-cols-2 gap-x-3 gap-y-2 border-t border-sanmal-border pt-3 text-sm">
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

                            <div class="mt-auto border-t border-sanmal-border pt-3">
                                <x-ui.button
                                    size="sm"
                                    variant="outline"
                                    class="w-full"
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

            <x-ui.card padding="p-0" class="hidden overflow-hidden xl:block">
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
                            ? 'text-sanmal-text-primary'
                            : 'text-sanmal-text-muted opacity-60';
                    @endphp
                    <table class="sanmal-table min-w-[56rem] w-full text-sm">
                        <thead class="bg-sanmal-surface-secondary text-left">
                            <tr>
                                <th scope="col" aria-sort="{{ $currentSort === 'account' ? ($currentDirection === 'desc' ? 'descending' : 'ascending') : 'none' }}" class="px-3 py-2">
                                    <a href="{{ $sortUrl('account') }}" class="inline-flex items-center gap-1 rounded-sm font-medium text-sanmal-text-primary hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)]" aria-label="{{ __('Urutkan akun') }}">
                                        {{ __('Akun') }}
                                        <flux:icon :name="$sortIcon('account')" variant="micro" class="size-4 shrink-0 {{ $sortIconClass('account') }}" aria-hidden="true" />
                                    </a>
                                </th>
                                <th scope="col" aria-sort="{{ $currentSort === 'number' ? ($currentDirection === 'desc' ? 'descending' : 'ascending') : 'none' }}" class="px-3 py-2">
                                    <a href="{{ $sortUrl('number') }}" class="inline-flex items-center gap-1 rounded-sm font-medium text-sanmal-text-primary hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)]" aria-label="{{ __('Urutkan nomor pegawai') }}">
                                        {{ __('Nomor') }}
                                        <flux:icon :name="$sortIcon('number')" variant="micro" class="size-4 shrink-0 {{ $sortIconClass('number') }}" aria-hidden="true" />
                                    </a>
                                </th>
                                <th scope="col" aria-sort="{{ $currentSort === 'role' ? ($currentDirection === 'desc' ? 'descending' : 'ascending') : 'none' }}" class="px-3 py-2">
                                    <a href="{{ $sortUrl('role') }}" class="inline-flex items-center gap-1 rounded-sm font-medium text-sanmal-text-primary hover:text-sanmal-accent focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)]" aria-label="{{ __('Urutkan role') }}">
                                        {{ __('Role') }}
                                        <flux:icon :name="$sortIcon('role')" variant="micro" class="size-4 shrink-0 {{ $sortIconClass('role') }}" aria-hidden="true" />
                                    </a>
                                </th>
                                <th scope="col" aria-sort="{{ $currentSort === 'position' ? ($currentDirection === 'desc' ? 'descending' : 'ascending') : 'none' }}" class="px-3 py-2">
                                    <a href="{{ $sortUrl('position') }}" class="inline-flex items-center gap-1 rounded-sm font-medium text-sanmal-text-primary hover:text-sanmal-accent focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--sanmal-focus)]" aria-label="{{ __('Urutkan jabatan') }}">
                                        {{ __('Jabatan') }}
                                        <flux:icon :name="$sortIcon('position')" variant="micro" class="size-4 shrink-0 {{ $sortIconClass('position') }}" aria-hidden="true" />
                                    </a>
                                </th>
                                <th scope="col" class="px-3 py-2">{{ __('Status') }}</th>
                                <th scope="col" class="px-3 py-2"><span class="sr-only">{{ __('Aksi') }}</span></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-sanmal-border">
                            @foreach ($employees as $employee)
                                <tr>
                                    <td class="px-3 py-2">
                                        <div class="flex items-center gap-3">
                                            <x-ui.avatar :name="$employee->user->name" size="sm" />

                                            <div class="min-w-0">
                                                <p class="font-medium text-[var(--sanmal-text-primary)]">{{ $employee->user->name }}</p>
                                                <p class="break-all text-[var(--sanmal-text-muted)]">{{ $employee->user->email }}</p>
                                                @if ($employee->phone)
                                                    <p class="sanmal-numeric text-xs text-[var(--sanmal-text-muted)]">{{ $employee->phone }}</p>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td class="max-w-40 break-words px-3 py-2 sanmal-numeric">{{ $employee->employee_number ?: '—' }}</td>
                                    <td class="px-3 py-2">{{ $employee->user->role->label() }}</td>
                                    <td class="max-w-56 break-words px-3 py-2">{{ $employee->positionLabel() ?: '—' }}</td>
                                    <td class="whitespace-nowrap px-3 py-2">
                                        <x-admin.employee-status-badge :user="$employee->user" />
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-2 text-right">
                                        <x-ui.button size="sm" variant="outline" href="{{ route('admin.pegawai.edit', $employee) }}">
                                            {{ __('Edit') }}
                                        </x-ui.button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="border-t border-sanmal-border bg-sanmal-surface-card px-4 py-3 dark:border-sanmal-border-dark/60 dark:bg-sanmal-surface-card-dark">
                    {{ $employees->links('pagination::tailwind', ['variant' => 'integrated']) }}
                </div>
            </x-ui.card>
        @else
            <x-ui.empty-state
                dashed
                class="px-4 py-10"
                :message="__('Belum ada akun yang sesuai dengan filter.')"
            />
        @endif
    </x-ui.page>
</x-layouts::app>
