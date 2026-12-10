@props([
    'employees',
    'sort',
    'direction',
])

@php
    $currentSort = $sort;
    $currentDirection = $direction;
    $sortQuery = request()->query();
    unset($sortQuery['page']);
    $sortUrl = function (string $column) use ($currentSort, $currentDirection, $sortQuery): string {
        $nextDirection = $currentSort === $column && $currentDirection === 'asc' ? 'desc' : 'asc';

        return route('admin.pegawai.index', array_merge($sortQuery, [
            'sort' => $column,
            'direction' => $nextDirection,
        ]));
    };
    $sortIcon = fn (string $column): string => $currentSort !== $column
        ? 'chevron-up-down'
        : ($currentDirection === 'asc' ? 'chevron-up' : 'chevron-down');
    $sortIconClass = fn (string $column): string => $currentSort === $column
        ? 'text-[var(--sanmal-text-primary)]'
        : 'text-[var(--sanmal-text-muted)] opacity-60';
@endphp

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
                            <x-admin.pegawai.status-badge :user="$employee->user" />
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
