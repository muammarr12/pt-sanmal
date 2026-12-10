@props([
    'items',
    'tab',
    'hasActiveFilters' => false,
])

@php
    use App\Support\DisplayDateTime;
@endphp

<div class="space-y-3 md:hidden">
    @forelse ($items as $item)
        <x-ui.card padding="p-4">
            <article class="space-y-3">
                <div class="flex items-start justify-between gap-2.5">
                    <div class="min-w-0 flex-1 space-y-0.5">
                        <h2 class="break-words text-sm font-semibold leading-snug text-[var(--sanmal-text-primary)]">
                            @if ($tab === 'reset-password')
                                {{ $item->user?->name ?? 'User #'.$item->user_id }}
                            @else
                                {{ $item->employee?->user?->name ?? 'Pegawai #'.$item->employee_id }}
                            @endif
                        </h2>
                        <p class="truncate text-xs sanmal-numeric text-[var(--sanmal-text-muted)]">
                            @if ($tab === 'reset-password')
                                {{ $item->user?->email ?? '—' }}
                            @elseif (filled($item->employee?->employee_number))
                                {{ $item->employee->employee_number }}
                            @endif
                        </p>
                    </div>
                    <div class="shrink-0">
                        <x-admin.pengajuan.status-badge size="sm" :status="$item->status ?? $item->approval_status ?? null" />
                    </div>
                </div>

                <div class="space-y-2 rounded-lg bg-sanmal-surface-secondary/60 p-3 dark:bg-sanmal-surface-secondary-dark/45">
                    <div class="flex flex-wrap items-baseline justify-between gap-x-2 gap-y-1">
                        <p class="text-sm font-semibold text-[var(--sanmal-text-primary)]">
                            @if ($tab === 'permohonan')
                                {{ $item->leaveType?->name ?? '—' }}
                            @elseif ($tab === 'lembur')
                                {{ __('Lembur') }}
                                @if ($item->state)
                                    <span class="text-xs font-medium text-[var(--sanmal-text-secondary)]">({{ $item->state->label() }})</span>
                                @endif
                            @else
                                {{ __('Reset kata sandi') }}
                            @endif
                        </p>
                    </div>

                    @if ($tab !== 'reset-password')
                        <div class="flex items-center gap-1.5 text-xs font-medium sanmal-numeric text-[var(--sanmal-text-primary)]">
                            <flux:icon.calendar class="size-3.5 shrink-0 text-sanmal-brand-blue dark:text-[var(--color-sanmal-brand-blue-light)]" aria-hidden="true" />
                            @if ($tab === 'permohonan')
                                <span>
                                    {{ DisplayDateTime::date($item->start_date) ?? '—' }} – {{ DisplayDateTime::date($item->end_date) ?? '—' }}
                                    @if ($item->start_date && $item->end_date)
                                        <span class="font-normal text-[var(--sanmal-text-secondary)]">({{ $item->start_date->diffInDays($item->end_date) + 1 }} {{ __('hari') }})</span>
                                    @endif
                                </span>
                            @elseif ($tab === 'lembur')
                                <span>
                                    {{ DisplayDateTime::date($item->session_date) ?? '—' }}
                                    @if ($item->scheduled_start_at)
                                        <span class="font-normal text-[var(--sanmal-text-secondary)]">({{ $item->scheduledStartLocal()->format('H:i') }}@if ($item->scheduled_end_at)–{{ $item->scheduledEndLocal()?->format('H:i') }}@endif)</span>
                                    @endif
                                </span>
                            @endif
                        </div>
                    @endif

                    @if ($tab !== 'reset-password' && filled($item->reason))
                        <p class="line-clamp-2 text-xs leading-relaxed text-[var(--sanmal-text-secondary)]">{{ $item->reason }}</p>
                    @endif
                </div>

                <div class="flex items-center justify-between gap-3 pt-0.5">
                    <span class="text-xs sanmal-numeric text-[var(--sanmal-text-muted)]">
                        {{ __('Diajukan') }} {{ DisplayDateTime::numeric($item->created_at) }}
                    </span>
                    <x-ui.button
                        href="{{ route('admin.pengajuan.show', ['type' => $tab, 'model' => $item->getKey()]) }}"
                        size="sm"
                        variant="ghost"
                        icon-trailing="chevron-right"
                        class="shrink-0"
                    >
                        {{ __('Buka detail') }}
                    </x-ui.button>
                </div>
            </article>
        </x-ui.card>
    @empty
        @if ($hasActiveFilters)
            <x-ui.empty-state :message="__('Tidak ada pengajuan pada filter ini.')">
                {{ __('Tidak ada pengajuan pada filter ini.') }}
                <x-slot:action>
                    <x-ui.button type="button" wire:click="resetFilters" size="sm" variant="outline">
                        {{ __('Reset filter') }}
                    </x-ui.button>
                </x-slot:action>
            </x-ui.empty-state>
        @else
            <x-ui.empty-state :message="__('Tidak ada pengajuan pada filter ini.')" />
        @endif
    @endforelse

    <div class="pt-2">
        {{ $items->links('pagination::tailwind', ['variant' => 'minimal']) }}
    </div>
</div>
