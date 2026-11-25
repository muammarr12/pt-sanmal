@php
    $activeFilterCount = collect([
        $filters['q'] ?? null,
        $filters['type'] ?? null,
        $filters['status'] ?? null,
        $filters['from'] ?? null,
        $filters['to'] ?? null,
    ])->filter(fn ($value) => filled($value))->count();

@endphp

<div class="min-w-0" wire:loading.class="opacity-70" wire:target="sort,gotoPage,nextPage,previousPage">
        @if ($this->requests->isEmpty())
            <x-ui.card padding="p-6 sm:p-10" class="text-center">
                <div class="mx-auto flex size-12 items-center justify-center rounded-full bg-sanmal-surface-secondary text-sanmal-text-muted">
                    <flux:icon.file-check class="size-6" />
                </div>
                <flux:heading size="md" class="mt-4 font-semibold text-sanmal-text-primary">{{ __('Tidak ada permohonan yang cocok') }}</flux:heading>
                <flux:text class="mt-1 text-sm text-sanmal-text-secondary">
                    @if ($activeFilterCount > 0)
                        {{ __('Coba ubah filter untuk menemukan permohonan yang dicari.') }}
                    @else
                        {{ __('Anda belum memiliki pengajuan izin, sakit, cuti, lembur, atau koreksi absensi.') }}
                    @endif
                </flux:text>
                <div class="mt-5 flex flex-wrap items-center justify-center gap-2">
                    @if ($activeFilterCount > 0)
                        <x-ui.button href="{{ route('permohonan.index') }}" variant="ghost" icon="x-mark">{{ __('Hapus semua filter') }}</x-ui.button>
                    @else
                        <x-ui.button href="{{ route('permohonan.create') }}" variant="primary" icon="plus">{{ __('Ajukan permohonan') }}</x-ui.button>
                    @endif
                </div>
            </x-ui.card>
        @else
            {{-- Mobile: individual request cards, with tighter rhythm on wider phones. --}}
            <div class="min-w-0 space-y-2.5 md:hidden">
                @foreach ($this->requests as $item)
                    @php
                        $typeIcon = match ($item->type) {
                            'cuti' => 'calendar-days',
                            'sakit' => 'heart',
                            'lembur' => 'clock',
                            'koreksi_absensi' => 'pencil-square',
                            default => 'document-text',
                        };
                    @endphp
                    <x-ui.card padding="p-3.5 sm:p-4">
                        <article class="min-w-0 space-y-3 sm:space-y-2.5">
                            <header class="flex min-w-0 items-start justify-between gap-2.5">
                                <div class="min-w-0 flex-1">
                                    <p class="break-all text-xs font-semibold tracking-wide sanmal-numeric text-sanmal-text-muted">{{ $item->reference }}</p>
                                    <div class="mt-1 flex min-w-0 items-center gap-2">
                                        <span class="flex size-8 shrink-0 items-center justify-center rounded-[var(--sanmal-dialect-radius)] bg-sanmal-surface-secondary text-sanmal-brand-blue">
                                            <flux:icon name="{{ $typeIcon }}" class="size-4" />
                                        </span>
                                        <h2 class="min-w-0 break-words text-sm font-semibold text-sanmal-text-primary">{{ $item->type_label }}</h2>
                                    </div>
                                    <p class="mt-1 text-xs text-sanmal-text-muted">{{ __('Diajukan') }} · {{ $item->submitted_at?->format('d/m/Y H:i') ?? '—' }}</p>
                                </div>
                                <x-ui.status-badge size="sm" :status="\App\Enums\LeaveRequestStatus::tryFrom($item->status)" :fallback-label="$item->status_label" />
                            </header>

                            <div class="flex min-w-0 items-start gap-2 text-xs text-sanmal-text-secondary">
                                <flux:icon.calendar class="mt-0.5 size-3.5 shrink-0 text-sanmal-text-muted" />
                                <span class="shrink-0 font-medium text-sanmal-text-primary">{{ __('Periode') }}</span>
                                <span class="min-w-0 break-words">
                                    {{ $item->period_start ? \Illuminate\Support\Carbon::parse($item->period_start)->format('d/m/Y') : '—' }}
                                    @if ($item->period_end && $item->period_end !== $item->period_start)
                                        &ndash; {{ \Illuminate\Support\Carbon::parse($item->period_end)->format('d/m/Y') }}
                                    @endif
                                </span>
                            </div>

                            <div class="min-w-0 text-sm leading-relaxed text-sanmal-text-secondary">
                                <p class="whitespace-pre-line break-words">{{ $item->summary }}</p>
                                @if ($item->operational_status)
                                    <p class="mt-2 inline-flex max-w-full flex-wrap items-center gap-1.5 rounded-md bg-sanmal-surface-secondary px-2.5 py-1 text-xs text-sanmal-text-secondary">
                                        <flux:icon.arrow-path class="size-3.5 shrink-0 text-sanmal-brand-blue" />
                                        <span><span class="font-medium text-sanmal-text-primary">{{ __('Proses lembur') }}:</span> {{ $item->operational_status }}</span>
                                    </p>
                                @endif
                            </div>

                            @if ($item->reviewer || $item->decision_note)
                                <div class="min-w-0 rounded-xl bg-sanmal-surface-secondary/70 p-3 text-xs dark:bg-sanmal-surface-secondary-dark/60">
                                    <p class="break-words font-medium text-sanmal-text-primary">
                                        {{ __('Diproses oleh') }}: {{ $item->reviewer ?? 'Admin' }}
                                        @if ($item->decided_at)
                                            <span class="font-normal text-sanmal-text-muted">· {{ $item->decided_at->format('d/m/Y H:i') }}</span>
                                        @endif
                                    </p>
                                    @if ($item->decision_note)
                                        <p class="mt-1.5 whitespace-pre-line break-words text-sanmal-text-secondary">{{ $item->decision_note }}</p>
                                    @endif
                                </div>
                            @endif

                            @if ($item->cancelable && $item->cancel_route)
                                <form method="POST" action="{{ $item->cancel_route }}" onsubmit="return confirm('Batalkan permohonan ini?')">
                                    @csrf
                                    @method('PATCH')
                                    <x-ui.button type="submit" variant="ghost" size="sm" icon="x-circle" class="min-h-11 w-full text-sanmal-danger-text hover:bg-sanmal-danger-surface hover:text-sanmal-danger-text">
                                        {{ __('Batalkan permohonan') }}
                                    </x-ui.button>
                                </form>
                            @endif
                        </article>
                    </x-ui.card>
                @endforeach

                <div class="pt-2">
                    {{ $this->requests->links('livewire::tailwind', ['scrollTo' => false, 'variant' => 'phone']) }}
                </div>
            </div>

            {{-- Tablet: compact records, not a desktop table squeezed into a narrow viewport. --}}
            <div class="hidden min-w-0 space-y-2.5 md:block lg:hidden">
                @foreach ($this->requests as $item)
                    <x-ui.card padding="p-3.5">
                        <article class="min-w-0">
                            <div class="flex min-w-0 items-start justify-between gap-3">
                                <div class="min-w-0 flex-1">
                                    <div class="flex min-w-0 flex-wrap items-center gap-x-2 gap-y-1">
                                        <span class="break-all text-xs font-semibold sanmal-numeric text-sanmal-text-muted">{{ $item->reference }}</span>
                                        <span class="text-sm font-semibold text-sanmal-text-primary">{{ $item->type_label }}</span>
                                    </div>
                                    <p class="mt-1 text-xs text-sanmal-text-muted">{{ __('Diajukan') }} · {{ $item->submitted_at?->format('d/m/Y H:i') ?? '—' }}</p>
                                </div>
                                <x-ui.status-badge size="sm" :status="\App\Enums\LeaveRequestStatus::tryFrom($item->status)" :fallback-label="$item->status_label" />
                            </div>
                            <div class="mt-2 grid min-w-0 grid-cols-[minmax(0,1fr)_minmax(0,1.2fr)] gap-3 text-xs">
                                <div class="min-w-0">
                                    <p class="text-sanmal-text-muted">{{ __('Periode') }}</p>
                                    <p class="mt-0.5 break-words font-medium text-sanmal-text-primary">
                                        {{ $item->period_start ? \Illuminate\Support\Carbon::parse($item->period_start)->format('d/m/Y') : '—' }}
                                        @if ($item->period_end && $item->period_end !== $item->period_start)
                                            &ndash; {{ \Illuminate\Support\Carbon::parse($item->period_end)->format('d/m/Y') }}
                                        @endif
                                    </p>
                                </div>
                                <div class="min-w-0">
                                    <p class="text-sanmal-text-muted">{{ __('Ringkasan') }}</p>
                                    <p class="mt-0.5 whitespace-pre-line break-words text-sanmal-text-secondary">{{ $item->summary }}</p>
                                </div>
                            </div>
                            @if ($item->operational_status || $item->reviewer || $item->decision_note || ($item->cancelable && $item->cancel_route))
                                <div class="mt-3 flex min-w-0 flex-wrap items-start justify-between gap-2 border-t border-sanmal-border pt-2.5">
                                    <div class="min-w-0 flex-1 space-y-1 text-xs">
                                        @if ($item->operational_status)
                                            <p class="break-words text-sanmal-text-secondary"><span class="font-medium text-sanmal-text-primary">{{ __('Proses lembur') }}:</span> {{ $item->operational_status }}</p>
                                        @endif
                                        @if ($item->reviewer || $item->decision_note)
                                            <p class="break-words text-sanmal-text-secondary"><span class="font-medium text-sanmal-text-primary">{{ __('Keputusan') }}:</span> {{ $item->reviewer ?? 'Admin' }}@if ($item->decided_at) · {{ $item->decided_at->format('d/m/Y H:i') }}@endif @if ($item->decision_note) — {{ $item->decision_note }}@endif</p>
                                        @endif
                                    </div>
                                    @if ($item->cancelable && $item->cancel_route)
                                        <form method="POST" action="{{ $item->cancel_route }}" onsubmit="return confirm('Batalkan permohonan ini?')">
                                            @csrf
                                            @method('PATCH')
                                            <x-ui.button type="submit" variant="ghost" size="sm" class="min-h-11 text-sanmal-danger-text">{{ __('Batalkan') }}</x-ui.button>
                                        </form>
                                    @endif
                                </div>
                            @endif
                        </article>
                    </x-ui.card>
                @endforeach

                <div class="pt-2">
                    {{ $this->requests->links('livewire::tailwind', ['scrollTo' => false, 'variant' => 'tablet']) }}
                </div>
            </div>

            {{-- Desktop: Flux table owns sorting; responsive cards remain purpose-built below tablet widths. --}}
            <x-ui.card padding="p-2" class="hidden min-w-0 overflow-hidden lg:block">
                <div class="min-w-0 max-w-full overflow-x-auto overscroll-x-contain" role="region" aria-label="{{ __('Tabel permohonan') }}" tabindex="0">
                    <flux:table class="min-w-[76rem] p-2 w-full table-fixed text-sm">
                        <flux:table.columns>
                            <flux:table.column sortable :sorted="$sortBy === 'reference'" :direction="$sortDirection" wire:click="sort('reference')" align="start" class="attendance-table-heading bg-sanmal-surface-secondary px-3 py-3 text-left dark:bg-sanmal-surface-secondary-dark text-[var(--sanmal-text-primary)] font-semibold sm:py-2">
                                {{ __('Permohonan') }}
                            </flux:table.column>
                            <flux:table.column sortable :sorted="$sortBy === 'submitted'" :direction="$sortDirection" wire:click="sort('submitted')" align="start" class="attendance-table-heading bg-sanmal-surface-secondary px-3 py-3 text-left dark:bg-sanmal-surface-secondary-dark text-[var(--sanmal-text-primary)] font-semibold sm:py-2">
                                {{ __('Tanggal pengajuan') }}
                            </flux:table.column>
                            <flux:table.column sortable :sorted="$sortBy === 'period'" :direction="$sortDirection" wire:click="sort('period')" align="start" class="attendance-table-heading bg-sanmal-surface-secondary px-3 py-3 text-left dark:bg-sanmal-surface-secondary-dark text-[var(--sanmal-text-primary)] font-semibold sm:py-2">
                                {{ __('Periode') }}
                            </flux:table.column>
                            <flux:table.column class="w-[19rem] px-4 py-4 text-left text-xs font-semibold leading-5 text-sanmal-text-secondary">
                                {{ __('Ringkasan') }}
                            </flux:table.column>
                            <flux:table.column sortable :sorted="$sortBy === 'status'" :direction="$sortDirection" wire:click="sort('status')" align="start" class="attendance-table-heading bg-sanmal-surface-secondary px-3 py-3 text-left dark:bg-sanmal-surface-secondary-dark text-[var(--sanmal-text-primary)] font-semibold sm:py-2">
                                {{ __('Status') }}
                            </flux:table.column>
                            <flux:table.column class="w-44 px-4 py-4 text-left text-xs font-semibold leading-5 text-sanmal-text-secondary">
                                {{ __('Keputusan') }}
                            </flux:table.column>
                            <flux:table.column align="center" class="w-32 px-4 py-4 text-center text-xs font-semibold leading-5 text-sanmal-text-secondary">
                                {{ __('Aksi') }}
                            </flux:table.column>
                        </flux:table.columns>
                        <flux:table.rows>
                            @foreach ($this->requests as $item)
                                <flux:table.row :key="$item->source.'-'.$item->source_id" class="align-top transition-colors hover:bg-sanmal-surface-secondary/40">
                                    <flux:table.cell class="min-w-0 whitespace-normal px-4 py-4">
                                        <p class="break-all text-xs sanmal-numeric text-sanmal-text-muted">{{ $item->reference }}</p>
                                        <p class="mt-1 break-words font-semibold text-sanmal-text-primary">{{ $item->type_label }}</p>
                                    </flux:table.cell>
                                    <flux:table.cell class="whitespace-nowrap px-4 py-4 text-xs sanmal-numeric text-sanmal-text-secondary">
                                        {{ $item->submitted_at?->format('d/m/Y H:i') ?? '—' }}
                                    </flux:table.cell>
                                    <flux:table.cell class="whitespace-nowrap px-4 py-4 text-xs font-medium text-sanmal-text-primary">
                                        {{ $item->period_start ? \Illuminate\Support\Carbon::parse($item->period_start)->format('d/m/Y') : '—' }}
                                        @if ($item->period_end && $item->period_end !== $item->period_start)
                                            <span class="font-normal text-sanmal-text-muted">&ndash; {{ \Illuminate\Support\Carbon::parse($item->period_end)->format('d/m/Y') }}</span>
                                        @endif
                                    </flux:table.cell>
                                    <flux:table.cell class="min-w-0 whitespace-normal px-4 py-4">
                                        <p class="whitespace-pre-line break-words text-xs text-sanmal-text-secondary">{{ $item->summary }}</p>
                                        @if ($item->operational_status)
                                            <p class="mt-1.5 break-words text-xs text-sanmal-text-muted"><span class="font-medium text-sanmal-text-primary">{{ __('Proses lembur') }}:</span> {{ $item->operational_status }}</p>
                                        @endif
                                    </flux:table.cell>
                                    <flux:table.cell class="px-4 py-4">
                                        <x-ui.status-badge size="sm" :status="\App\Enums\LeaveRequestStatus::tryFrom($item->status)" :fallback-label="$item->status_label" />
                                    </flux:table.cell>
                                    <flux:table.cell class="min-w-0 whitespace-normal px-4 py-4 text-xs">
                                        @if ($item->reviewer)
                                            <p class="font-medium text-sanmal-text-primary">{{ $item->reviewer }}</p>
                                        @endif
                                        @if ($item->decided_at)
                                            <p class="text-sanmal-text-muted">{{ $item->decided_at->format('d/m/Y H:i') }}</p>
                                        @endif
                                        @if ($item->decision_note)
                                            <p class="mt-1 whitespace-pre-line break-words text-sanmal-text-secondary">{{ $item->decision_note }}</p>
                                        @endif
                                        @if (! $item->reviewer && ! $item->decision_note)
                                            <span class="text-sanmal-text-muted">—</span>
                                        @endif
                                    </flux:table.cell>
                                    <flux:table.cell class="px-4 py-4 text-center">
                                        @if ($item->cancelable && $item->cancel_route)
                                            <form method="POST" action="{{ $item->cancel_route }}" onsubmit="return confirm('Batalkan permohonan ini?')">
                                                @csrf
                                                @method('PATCH')
                                                <x-ui.button type="submit" variant="ghost" size="sm" class="min-h-8 text-sanmal-danger-text hover:bg-sanmal-danger-surface hover:text-sanmal-danger-text">{{ __('Batalkan') }}</x-ui.button>
                                            </form>
                                        @else
                                            <span class="text-sanmal-text-muted">—</span>
                                        @endif
                                    </flux:table.cell>
                                </flux:table.row>
                            @endforeach
                        </flux:table.rows>
                    </flux:table>
                </div>

                <div class="border-t border-sanmal-border bg-sanmal-surface-card px-4 py-3 dark:border-sanmal-border-dark/60 dark:bg-sanmal-surface-card-dark">
                    {{ $this->requests->links('livewire::tailwind', ['scrollTo' => false, 'variant' => 'integrated']) }}
                </div>
            </x-ui.card>
        @endif
</div>
