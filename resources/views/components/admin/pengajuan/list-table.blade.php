@props([
    'items',
    'tab',
    'sortBy',
    'sortDirection',
    'hasActiveFilters' => false,
    'canSortLeaveType' => false,
    'canSortStartDate' => false,
])

@php
    use App\Support\DisplayDateTime;

    $isSorted = fn (string $column) => $sortBy === $column;
    $colHeaderClass = 'bg-sanmal-surface-secondary/40 dark:bg-sanmal-surface-secondary-dark/40 px-3 first:!ps-5 last:!pe-5 py-3 text-xs font-semibold text-sanmal-text-muted border-b border-sanmal-border dark:border-sanmal-border-dark/60';
@endphp

<div class="overflow-x-auto" role="region" aria-labelledby="admin-pengajuan-table-caption" tabindex="0">
    <flux:table class="w-full">
        <caption id="admin-pengajuan-table-caption" class="sr-only">{{ __('Daftar pengajuan') }}</caption>
        <flux:table.columns>
            <flux:table.column
                sortable
                :sorted="$isSorted('employee_name')"
                :direction="$sortDirection"
                wire:click="sortBy('employee_name')"
                class="{{ $colHeaderClass }}"
            >
                {{ __('Pegawai') }}
            </flux:table.column>

            @if ($canSortLeaveType)
                <flux:table.column
                    sortable
                    :sorted="$isSorted('leave_type_id')"
                    :direction="$sortDirection"
                    wire:click="sortBy('leave_type_id')"
                    class="{{ $colHeaderClass }}"
                >
                    {{ __('Jenis & Detail') }}
                </flux:table.column>
            @else
                <flux:table.column class="{{ $colHeaderClass }}">
                    {{ __('Jenis & Detail') }}
                </flux:table.column>
            @endif

            @if ($canSortStartDate)
                <flux:table.column
                    sortable
                    :sorted="$isSorted('start_date')"
                    :direction="$sortDirection"
                    wire:click="sortBy('start_date')"
                    class="{{ $colHeaderClass }}"
                >
                    {{ __('Periode') }}
                </flux:table.column>
            @else
                <flux:table.column class="{{ $colHeaderClass }}">
                    {{ __('Periode') }}
                </flux:table.column>
            @endif

            <flux:table.column
                sortable
                :sorted="$isSorted('created_at')"
                :direction="$sortDirection"
                wire:click="sortBy('created_at')"
                class="{{ $colHeaderClass }}"
            >
                {{ __('Diajukan') }}
            </flux:table.column>

            <flux:table.column
                sortable
                :sorted="$isSorted('status')"
                :direction="$sortDirection"
                wire:click="sortBy('status')"
                class="{{ $colHeaderClass }}"
            >
                {{ __('Status') }}
            </flux:table.column>

            <flux:table.column align="end" class="{{ $colHeaderClass }}">
                {{ __('Aksi') }}
            </flux:table.column>
        </flux:table.columns>

        <flux:table.rows>
            @forelse ($items as $item)
                <flux:table.row
                    :key="'pengajuan-'.$tab.'-'.$item->getKey()"
                    class="group/row border-b border-sanmal-border/60 transition-colors duration-150 hover:bg-sanmal-surface-secondary/60 dark:border-sanmal-border-dark/40 dark:hover:bg-sanmal-surface-elevated-dark/60 last:border-b-0"
                >
                    <flux:table.cell class="whitespace-normal px-3 first:!ps-5 py-3.5 align-top">
                        <div class="min-w-0 max-w-[200px]">
                            <div class="truncate font-medium text-[var(--sanmal-text-primary)]">
                                @if ($tab === 'reset-password')
                                    {{ $item->user?->name ?? 'User #'.$item->user_id }}
                                @else
                                    {{ $item->employee?->user?->name ?? 'Pegawai #'.$item->employee_id }}
                                @endif
                            </div>
                            <div class="mt-0.5 truncate text-xs sanmal-numeric text-[var(--sanmal-text-muted)]">
                                @if ($tab === 'reset-password')
                                    {{ $item->user?->email ?? '—' }}
                                @elseif (filled($item->employee?->employee_number))
                                    {{ $item->employee->employee_number }}
                                @else
                                    —
                                @endif
                            </div>
                        </div>
                    </flux:table.cell>

                    <flux:table.cell class="whitespace-normal px-3 py-3.5 align-top text-[var(--sanmal-text-secondary)]">
                        <div class="min-w-0 max-w-[260px]">
                            @if ($tab === 'permohonan')
                                <div class="truncate font-medium text-[var(--sanmal-text-primary)]">
                                    {{ $item->leaveType?->name ?? '—' }}
                                </div>
                                @if (filled($item->reason))
                                    <div class="mt-0.5 truncate text-xs text-[var(--sanmal-text-muted)]" title="{{ $item->reason }}">
                                        {{ $item->reason }}
                                    </div>
                                @endif
                            @elseif ($tab === 'lembur')
                                <div class="flex items-center gap-2 min-w-0">
                                    <span class="font-medium text-[var(--sanmal-text-primary)] shrink-0">{{ __('Lembur') }}</span>
                                    @if ($item->state)
                                        <span class="truncate text-xs text-[var(--sanmal-text-muted)]">{{ $item->state->label() }}</span>
                                    @endif
                                </div>
                                @if (filled($item->reason))
                                    <div class="mt-0.5 truncate text-xs text-[var(--sanmal-text-muted)]" title="{{ $item->reason }}">
                                        {{ $item->reason }}
                                    </div>
                                @endif
                            @else
                                <div class="truncate font-medium text-[var(--sanmal-text-primary)]">{{ __('Reset kata sandi') }}</div>
                                @if ($item->expires_at)
                                    <div class="mt-0.5 truncate text-xs sanmal-numeric text-[var(--sanmal-text-muted)]">
                                        {{ __('Berlaku s/d') }} {{ DisplayDateTime::numeric($item->expires_at) }}
                                    </div>
                                @endif
                            @endif
                        </div>
                    </flux:table.cell>

                    <flux:table.cell class="whitespace-nowrap px-3 py-3.5 align-top sanmal-numeric text-sm text-[var(--sanmal-text-secondary)]">
                        @if ($tab === 'permohonan')
                            <div>{{ DisplayDateTime::date($item->start_date) ?? '—' }} – {{ DisplayDateTime::date($item->end_date) ?? '—' }}</div>
                            @if ($item->start_date && $item->end_date)
                                <div class="mt-0.5 text-xs text-[var(--sanmal-text-muted)]">
                                    {{ $item->start_date->diffInDays($item->end_date) + 1 }} {{ __('hari') }}
                                </div>
                            @endif
                        @elseif ($tab === 'lembur')
                            <div>{{ DisplayDateTime::date($item->session_date) ?? '—' }}</div>
                            @if ($item->scheduled_start_at)
                                <div class="mt-0.5 text-xs text-[var(--sanmal-text-muted)]">
                                    {{ $item->scheduledStartLocal()->format('H:i') }}@if ($item->scheduled_end_at) – {{ $item->scheduledEndLocal()?->format('H:i') }}@endif
                                </div>
                            @endif
                        @else
                            <span class="text-[var(--sanmal-text-muted)]">—</span>
                        @endif
                    </flux:table.cell>

                    <flux:table.cell class="whitespace-nowrap px-3 py-3.5 align-top sanmal-numeric text-xs text-[var(--sanmal-text-muted)]">
                        {{ DisplayDateTime::numeric($item->created_at) }}
                    </flux:table.cell>

                    <flux:table.cell class="whitespace-nowrap px-3 py-3.5 align-top">
                        <x-admin.pengajuan.status-badge :status="$item->status ?? $item->approval_status ?? null" />
                    </flux:table.cell>

                    <flux:table.cell align="end" class="whitespace-nowrap px-3 last:!pe-5 py-3.5 align-top">
                        <x-ui.button
                            href="{{ route('admin.pengajuan.show', ['type' => $tab, 'model' => $item->getKey()]) }}"
                            size="sm"
                            variant="ghost"
                            icon-trailing="chevron-right"
                        >
                            {{ __('Buka') }}
                        </x-ui.button>
                    </flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row>
                    <flux:table.cell colspan="6" class="px-5 py-6">
                        @if ($hasActiveFilters)
                            <x-ui.empty-state dashed :message="__('Tidak ada pengajuan pada filter ini.')">
                                {{ __('Tidak ada pengajuan pada filter ini.') }}
                                <x-slot:action>
                                    <x-ui.button type="button" wire:click="resetFilters" size="sm" variant="outline">
                                        {{ __('Reset filter') }}
                                    </x-ui.button>
                                </x-slot:action>
                            </x-ui.empty-state>
                        @else
                            <x-ui.empty-state dashed :message="__('Tidak ada pengajuan pada filter ini.')" />
                        @endif
                    </flux:table.cell>
                </flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>
</div>

<div class="border-t border-sanmal-border bg-sanmal-surface-card px-5 py-3 dark:border-sanmal-border-dark/60 dark:bg-sanmal-surface-card-dark">
    {{ $items->links('pagination::tailwind', ['variant' => 'integrated']) }}
</div>
