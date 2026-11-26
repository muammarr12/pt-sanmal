@php
    $activeFilterCount = collect([
        $filters['q'] ?? null,
        $filters['type'] ?? null,
        $filters['status'] ?? null,
        $filters['from'] ?? null,
        $filters['to'] ?? null,
    ])->filter(fn ($value) => filled($value))->count();
@endphp

<div
    class="min-w-0"
    x-data="{
        detailOpen: false,
        selectedItem: null,
        detailTrigger: null,
        cancelOpen: false,
        cancelTarget: null,
        cancelTrigger: null,
        openDetail(item, trigger) {
            this.selectedItem = item;
            this.detailTrigger = trigger;
            this.detailOpen = true;
        },
        closeDetail() {
            this.detailOpen = false;
        },
        openCancel(target, trigger) {
            this.cancelTarget = target;
            this.cancelTrigger = trigger;
            this.cancelOpen = true;
        },
        closeCancel() {
            this.cancelOpen = false;
        }
    }"
    x-effect="if (!detailOpen && detailTrigger) { const t = detailTrigger; detailTrigger = null; $nextTick(() => t.focus()); }"
    x-effect="if (!cancelOpen && cancelTrigger) { const t = cancelTrigger; cancelTrigger = null; $nextTick(() => t.focus()); }"
    wire:loading.class="opacity-70"
    wire:target="sort,gotoPage,nextPage,previousPage"
>
    @if ($this->requests->isEmpty())
        <x-ui.card padding="p-6 sm:p-10" class="text-center">
            <div class="mx-auto flex size-12 items-center justify-center rounded-full bg-sanmal-surface-secondary text-sanmal-text-muted dark:bg-sanmal-surface-secondary-dark">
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
        {{-- Mobile: Kartu per permohonan --}}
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
                    $periodText = $item->period_start ? \Illuminate\Support\Carbon::parse($item->period_start)->format('d/m/Y') : '—';
                    if ($item->period_end && $item->period_end !== $item->period_start) {
                        $periodText .= ' – '.\Illuminate\Support\Carbon::parse($item->period_end)->format('d/m/Y');
                    }
                    $daysCount = ($item->period_start && $item->period_end)
                        ? \Illuminate\Support\Carbon::parse($item->period_start)->diffInDays(\Illuminate\Support\Carbon::parse($item->period_end)) + 1
                        : null;
                    $detailPayload = [
                        'reference' => $item->reference,
                        'typeLabel' => $item->type_label,
                        'status' => $item->status,
                        'statusLabel' => $item->status_label,
                        'submittedAt' => $item->submitted_at?->format('d/m/Y H:i') ?? '—',
                        'period' => $periodText,
                        'duration' => $daysCount ? $daysCount.' '.__('hari') : null,
                        'metaLabel' => $item->meta_label,
                        'summary' => $item->summary,
                        'operationalStatus' => $item->operational_status,
                        'reviewer' => $item->reviewer,
                        'decidedAt' => $item->decided_at?->format('d/m/Y H:i'),
                        'decisionNote' => $item->decision_note,
                        'attachmentUrl' => $item->attachment_url,
                        'attachmentName' => $item->attachment_name,
                    ];
                @endphp
                <x-ui.card padding="p-3.5 sm:p-4">
                    <article class="min-w-0 space-y-3 sm:space-y-2.5">
                        <header class="flex min-w-0 items-start justify-between gap-2.5">
                            <div class="min-w-0 flex-1">
                                <p class="break-all text-xs font-semibold tracking-wide sanmal-numeric text-sanmal-text-muted">{{ $item->reference }}</p>
                                <div class="mt-1 flex min-w-0 items-center gap-2">
                                    <span class="flex size-8 shrink-0 items-center justify-center rounded-[var(--sanmal-dialect-radius)] bg-sanmal-surface-secondary text-sanmal-brand-blue dark:bg-sanmal-surface-secondary-dark">
                                        <flux:icon name="{{ $typeIcon }}" class="size-4" />
                                    </span>
                                    <h2 class="min-w-0 break-words text-sm font-semibold text-sanmal-text-primary">{{ $item->type_label }}</h2>
                                </div>
                                <p class="mt-1 text-xs sanmal-numeric text-sanmal-text-muted">{{ __('Diajukan') }} {{ $item->submitted_at?->format('d/m/Y H:i') ?? '—' }}</p>
                            </div>
                            <x-ui.status-badge size="sm" :status="\App\Enums\LeaveRequestStatus::tryFrom($item->status)" :fallback-label="$item->status_label" />
                        </header>

                        <div class="flex min-w-0 items-start gap-2 text-xs text-sanmal-text-secondary">
                            <flux:icon.calendar class="mt-0.5 size-3.5 shrink-0 text-sanmal-text-muted" />
                            <span class="shrink-0 font-medium text-sanmal-text-primary">{{ __('Periode') }}</span>
                            <span class="min-w-0 break-words sanmal-numeric">{{ $periodText }}</span>
                        </div>

                        <div class="min-w-0 rounded-lg bg-sanmal-surface-secondary/50 p-3 text-sm leading-relaxed text-sanmal-text-primary dark:bg-sanmal-surface-secondary-dark/40">
                            @if ($item->meta_label)
                                <p class="mb-1 text-xs font-medium sanmal-numeric text-sanmal-text-secondary">{{ $item->meta_label }}</p>
                            @endif
                            <p class="line-clamp-3 whitespace-pre-line break-words">{{ $item->summary }}</p>
                            @if ($item->operational_status)
                                <p class="mt-2 inline-flex max-w-full flex-wrap items-center gap-1.5 rounded-md bg-sanmal-surface-card px-2.5 py-1 text-xs text-sanmal-text-secondary dark:bg-sanmal-surface-card-dark">
                                    <flux:icon.arrow-path class="size-3.5 shrink-0 text-sanmal-brand-blue" />
                                    <span><span class="font-medium text-sanmal-text-primary">{{ __('Proses lembur') }}:</span> {{ $item->operational_status }}</span>
                                </p>
                            @endif
                        </div>

                        @if ($item->reviewer || $item->decision_note)
                            <div class="min-w-0 rounded-lg border border-sanmal-border/70 p-3 text-xs dark:border-sanmal-border-dark/60">
                                <p class="break-words font-medium text-sanmal-text-primary">
                                    {{ __('Diproses oleh') }}: {{ $item->reviewer ?? 'Admin' }}
                                    @if ($item->decided_at)
                                        <span class="font-normal sanmal-numeric text-sanmal-text-muted">({{ $item->decided_at->format('d/m/Y H:i') }})</span>
                                    @endif
                                </p>
                                @if ($item->decision_note)
                                    <p class="mt-1.5 line-clamp-2 whitespace-pre-line break-words text-sm text-sanmal-text-secondary">{{ $item->decision_note }}</p>
                                @endif
                            </div>
                        @endif

                        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-sanmal-border/60 pt-3 dark:border-sanmal-border-dark/40">
                            <x-ui.button
                                type="button"
                                variant="outline"
                                size="sm"
                                class="{{ ($item->cancelable && $item->cancel_route) ? '' : 'w-full justify-center' }}"
                                data-detail="{{ base64_encode(json_encode($detailPayload, JSON_THROW_ON_ERROR)) }}"
                                x-on:click="openDetail(JSON.parse(atob($el.dataset.detail)), $el)"
                                aria-haspopup="dialog"
                                aria-controls="employee-request-detail-dialog"
                            >
                                {{ __('Detail') }}
                            </x-ui.button>

                            @if ($item->cancelable && $item->cancel_route)
                                <x-ui.button
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    icon="x-circle"
                                    class="min-h-11 text-sanmal-danger-text hover:bg-sanmal-danger-surface hover:text-sanmal-danger-text"
                                    data-cancel="{{ base64_encode(json_encode(['route' => $item->cancel_route, 'reference' => $item->reference, 'typeLabel' => $item->type_label], JSON_THROW_ON_ERROR)) }}"
                                    x-on:click="openCancel(JSON.parse(atob($el.dataset.cancel)), $el)"
                                    aria-haspopup="dialog"
                                    aria-controls="employee-request-cancel-dialog"
                                >
                                    {{ __('Batalkan permohonan') }}
                                </x-ui.button>
                            @endif
                        </div>
                    </article>
                </x-ui.card>
            @endforeach

            <div class="pt-2">
                {{ $this->requests->links('livewire::tailwind', ['scrollTo' => false, 'variant' => 'phone']) }}
            </div>
        </div>

        {{-- Tablet: Kartu ringkas --}}
        <div class="hidden min-w-0 space-y-2.5 md:block lg:hidden">
            @foreach ($this->requests as $item)
                @php
                    $periodText = $item->period_start ? \Illuminate\Support\Carbon::parse($item->period_start)->format('d/m/Y') : '—';
                    if ($item->period_end && $item->period_end !== $item->period_start) {
                        $periodText .= ' – '.\Illuminate\Support\Carbon::parse($item->period_end)->format('d/m/Y');
                    }
                    $daysCount = ($item->period_start && $item->period_end)
                        ? \Illuminate\Support\Carbon::parse($item->period_start)->diffInDays(\Illuminate\Support\Carbon::parse($item->period_end)) + 1
                        : null;
                    $detailPayload = [
                        'reference' => $item->reference,
                        'typeLabel' => $item->type_label,
                        'status' => $item->status,
                        'statusLabel' => $item->status_label,
                        'submittedAt' => $item->submitted_at?->format('d/m/Y H:i') ?? '—',
                        'period' => $periodText,
                        'duration' => $daysCount ? $daysCount.' '.__('hari') : null,
                        'metaLabel' => $item->meta_label,
                        'summary' => $item->summary,
                        'operationalStatus' => $item->operational_status,
                        'reviewer' => $item->reviewer,
                        'decidedAt' => $item->decided_at?->format('d/m/Y H:i'),
                        'decisionNote' => $item->decision_note,
                        'attachmentUrl' => $item->attachment_url,
                        'attachmentName' => $item->attachment_name,
                    ];
                @endphp
                <x-ui.card padding="p-3.5">
                    <article class="min-w-0">
                        <div class="flex min-w-0 items-start justify-between gap-3">
                            <div class="min-w-0 flex-1">
                                <div class="flex min-w-0 flex-wrap items-center gap-x-2 gap-y-1">
                                    <span class="break-all text-xs font-semibold sanmal-numeric text-sanmal-text-muted">{{ $item->reference }}</span>
                                    <span class="text-sm font-semibold text-sanmal-text-primary">{{ $item->type_label }}</span>
                                </div>
                                <p class="mt-1 text-xs sanmal-numeric text-sanmal-text-muted">{{ __('Diajukan') }} {{ $item->submitted_at?->format('d/m/Y H:i') ?? '—' }}</p>
                            </div>
                            <x-ui.status-badge size="sm" :status="\App\Enums\LeaveRequestStatus::tryFrom($item->status)" :fallback-label="$item->status_label" />
                        </div>
                        <div class="mt-2 grid min-w-0 grid-cols-[minmax(0,1fr)_minmax(0,1.2fr)] gap-3 text-xs">
                            <div class="min-w-0">
                                <p class="text-sanmal-text-muted">{{ __('Periode') }}</p>
                                <p class="mt-0.5 break-words font-medium sanmal-numeric text-sanmal-text-primary">{{ $periodText }}</p>
                            </div>
                            <div class="min-w-0">
                                <p class="text-sanmal-text-muted">{{ __('Ringkasan') }}</p>
                                <p class="mt-0.5 line-clamp-2 whitespace-pre-line break-words text-sanmal-text-secondary">{{ $item->summary }}</p>
                            </div>
                        </div>
                        <div class="mt-3 flex min-w-0 flex-wrap items-center justify-between gap-2 border-t border-sanmal-border pt-2.5 dark:border-sanmal-border-dark/60">
                            <div class="min-w-0 flex-1 space-y-1 text-xs">
                                @if ($item->operational_status)
                                    <p class="break-words text-sanmal-text-secondary"><span class="font-medium text-sanmal-text-primary">{{ __('Proses lembur') }}:</span> {{ $item->operational_status }}</p>
                                @endif
                                @if ($item->reviewer || $item->decision_note)
                                    <p class="truncate text-sanmal-text-secondary"><span class="font-medium text-sanmal-text-primary">{{ __('Keputusan') }}:</span> {{ $item->reviewer ?? 'Admin' }}@if ($item->decision_note) — {{ $item->decision_note }}@endif</p>
                                @endif
                            </div>
                            <div class="flex shrink-0 items-center gap-2">
                                <x-ui.button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    data-detail="{{ base64_encode(json_encode($detailPayload, JSON_THROW_ON_ERROR)) }}"
                                    x-on:click="openDetail(JSON.parse(atob($el.dataset.detail)), $el)"
                                    aria-haspopup="dialog"
                                    aria-controls="employee-request-detail-dialog"
                                >
                                    {{ __('Detail') }}
                                </x-ui.button>
                                @if ($item->cancelable && $item->cancel_route)
                                    <x-ui.button
                                        type="button"
                                        variant="ghost"
                                        size="sm"
                                        class="min-h-11 text-sanmal-danger-text hover:bg-sanmal-danger-surface hover:text-sanmal-danger-text"
                                        data-cancel="{{ base64_encode(json_encode(['route' => $item->cancel_route, 'reference' => $item->reference, 'typeLabel' => $item->type_label], JSON_THROW_ON_ERROR)) }}"
                                        x-on:click="openCancel(JSON.parse(atob($el.dataset.cancel)), $el)"
                                        aria-haspopup="dialog"
                                        aria-controls="employee-request-cancel-dialog"
                                    >
                                        {{ __('Batalkan') }}
                                    </x-ui.button>
                                @endif
                            </div>
                        </div>
                    </article>
                </x-ui.card>
            @endforeach

            <div class="pt-2">
                {{ $this->requests->links('livewire::tailwind', ['scrollTo' => false, 'variant' => 'tablet']) }}
            </div>
        </div>

        {{-- Desktop: Tabel Flux 6 kolom tanpa kolom Ringkasan agar jarak proporsional --}}
        <x-ui.card padding="p-0" class="hidden min-w-0 overflow-hidden lg:block">
            <div class="min-w-0 overflow-x-auto" role="region" aria-label="{{ __('Tabel permohonan') }}" tabindex="0">
                <flux:table class="w-full table-fixed text-sm">
                    <flux:table.columns>
                        @php
                            $colHeaderClass = 'bg-sanmal-surface-secondary/50 dark:bg-sanmal-surface-secondary-dark/50 px-4 first:!ps-6 last:!pe-6 py-3 text-xs font-semibold text-sanmal-text-muted border-b border-sanmal-border dark:border-sanmal-border-dark/60';
                        @endphp

                        <flux:table.column sortable :sorted="$sortBy === 'reference'" :direction="$sortDirection" wire:click="sort('reference')" align="start" class="w-[18%] {{ $colHeaderClass }}">
                            {{ __('Permohonan') }}
                        </flux:table.column>
                        <flux:table.column sortable :sorted="$sortBy === 'submitted'" :direction="$sortDirection" wire:click="sort('submitted')" align="start" class="w-[15%] {{ $colHeaderClass }}">
                            {{ __('Tanggal pengajuan') }}
                        </flux:table.column>
                        <flux:table.column sortable :sorted="$sortBy === 'period'" :direction="$sortDirection" wire:click="sort('period')" align="start" class="w-[24%] {{ $colHeaderClass }}">
                            {{ __('Periode') }}
                        </flux:table.column>
                        <flux:table.column sortable :sorted="$sortBy === 'status'" :direction="$sortDirection" wire:click="sort('status')" align="start" class="w-[14%] {{ $colHeaderClass }}">
                            {{ __('Status') }}
                        </flux:table.column>
                        <flux:table.column align="start" class="w-[15%] {{ $colHeaderClass }}">
                            {{ __('Keputusan') }}
                        </flux:table.column>
                        <flux:table.column align="end" class="w-[14%] {{ $colHeaderClass }}">
                            {{ __('Aksi') }}
                        </flux:table.column>
                    </flux:table.columns>

                    <flux:table.rows>
                        @foreach ($this->requests as $item)
                            @php
                                $periodText = $item->period_start ? \Illuminate\Support\Carbon::parse($item->period_start)->format('d/m/Y') : '—';
                                if ($item->period_end && $item->period_end !== $item->period_start) {
                                    $periodText .= ' – '.\Illuminate\Support\Carbon::parse($item->period_end)->format('d/m/Y');
                                }
                                $daysCount = ($item->period_start && $item->period_end)
                                    ? \Illuminate\Support\Carbon::parse($item->period_start)->diffInDays(\Illuminate\Support\Carbon::parse($item->period_end)) + 1
                                    : null;
                                $detailPayload = [
                                    'reference' => $item->reference,
                                    'typeLabel' => $item->type_label,
                                    'status' => $item->status,
                                    'statusLabel' => $item->status_label,
                                    'submittedAt' => $item->submitted_at?->format('d/m/Y H:i') ?? '—',
                                    'period' => $periodText,
                                    'duration' => $daysCount ? $daysCount.' '.__('hari') : null,
                                    'metaLabel' => $item->meta_label,
                                    'summary' => $item->summary,
                                    'operationalStatus' => $item->operational_status,
                                    'reviewer' => $item->reviewer,
                                    'decidedAt' => $item->decided_at?->format('d/m/Y H:i'),
                                    'decisionNote' => $item->decision_note,
                                    'attachmentUrl' => $item->attachment_url,
                                    'attachmentName' => $item->attachment_name,
                                ];
                            @endphp
                            <flux:table.row
                                :key="$item->source.'-'.$item->source_id"
                                class="group/row border-b border-sanmal-border/60 align-top transition-colors duration-150 hover:bg-sanmal-surface-secondary/60 dark:border-sanmal-border-dark/40 dark:hover:bg-sanmal-surface-elevated-dark/60 last:border-b-0"
                            >
                                <flux:table.cell class="whitespace-normal px-4 first:!ps-6 py-4">
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-semibold text-sanmal-text-primary">{{ $item->type_label }}</p>
                                        <p class="mt-0.5 text-xs font-medium sanmal-numeric text-sanmal-text-muted">{{ $item->reference }}</p>
                                        @if ($item->operational_status)
                                            <p class="mt-0.5 truncate text-xs text-sanmal-text-secondary">{{ $item->operational_status }}</p>
                                        @elseif ($item->meta_label)
                                            <p class="mt-0.5 truncate text-xs sanmal-numeric text-sanmal-text-secondary">{{ $item->meta_label }}</p>
                                        @endif
                                    </div>
                                </flux:table.cell>

                                <flux:table.cell class="whitespace-nowrap px-4 py-4 sanmal-numeric">
                                    <div class="text-sm text-sanmal-text-primary">{{ $item->submitted_at?->format('d/m/Y') ?? '—' }}</div>
                                    @if ($item->submitted_at)
                                        <div class="mt-0.5 text-xs text-sanmal-text-muted">{{ $item->submitted_at->format('H:i') }}</div>
                                    @endif
                                </flux:table.cell>

                                <flux:table.cell class="whitespace-normal px-4 py-4 sanmal-numeric">
                                    <div class="text-sm font-medium text-sanmal-text-primary">{{ $periodText }}</div>
                                    @if ($daysCount !== null)
                                        <div class="mt-0.5 text-xs text-sanmal-text-muted">{{ $daysCount }} {{ __('hari') }}</div>
                                    @endif
                                </flux:table.cell>

                                <flux:table.cell class="whitespace-nowrap px-4 py-4">
                                    <x-ui.status-badge size="sm" :status="\App\Enums\LeaveRequestStatus::tryFrom($item->status)" :fallback-label="$item->status_label" />
                                </flux:table.cell>

                                <flux:table.cell class="whitespace-normal px-4 py-4">
                                    <div class="min-w-0">
                                        @if ($item->reviewer)
                                            <p class="truncate text-sm font-medium text-sanmal-text-primary">{{ $item->reviewer }}</p>
                                        @endif
                                        @if ($item->decided_at)
                                            <p class="mt-0.5 text-xs sanmal-numeric text-sanmal-text-muted">{{ $item->decided_at->format('d/m/Y H:i') }}</p>
                                        @endif
                                        @if ($item->decision_note)
                                            <p class="mt-1 line-clamp-2 whitespace-pre-line break-words text-xs text-sanmal-text-secondary">{{ $item->decision_note }}</p>
                                        @endif
                                        @if (! $item->reviewer && ! $item->decision_note)
                                            <span class="text-sm text-sanmal-text-muted">—</span>
                                        @endif
                                    </div>
                                </flux:table.cell>

                                <flux:table.cell align="end" class="whitespace-nowrap px-4 last:!pe-6 py-4">
                                    <div class="inline-flex items-center justify-end gap-1">
                                        <x-ui.button
                                            type="button"
                                            variant="ghost"
                                            size="sm"
                                            class="transition-colors duration-150 group-hover/row:bg-sanmal-surface-secondary dark:group-hover/row:bg-sanmal-surface-elevated-dark"
                                            data-detail="{{ base64_encode(json_encode($detailPayload, JSON_THROW_ON_ERROR)) }}"
                                            x-on:click="openDetail(JSON.parse(atob($el.dataset.detail)), $el)"
                                            aria-haspopup="dialog"
                                            aria-controls="employee-request-detail-dialog"
                                        >
                                            {{ __('Detail') }}
                                        </x-ui.button>

                                        @if ($item->cancelable && $item->cancel_route)
                                            <x-ui.button
                                                type="button"
                                                variant="ghost"
                                                size="sm"
                                                class="text-sanmal-danger-text hover:bg-sanmal-danger-surface hover:text-sanmal-danger-text"
                                                data-cancel="{{ base64_encode(json_encode(['route' => $item->cancel_route, 'reference' => $item->reference, 'typeLabel' => $item->type_label], JSON_THROW_ON_ERROR)) }}"
                                                x-on:click="openCancel(JSON.parse(atob($el.dataset.cancel)), $el)"
                                                aria-haspopup="dialog"
                                                aria-controls="employee-request-cancel-dialog"
                                            >
                                                {{ __('Batalkan') }}
                                            </x-ui.button>
                                        @endif
                                    </div>
                                </flux:table.cell>
                            </flux:table.row>
                        @endforeach
                    </flux:table.rows>
                </flux:table>
            </div>

            <div class="border-t border-sanmal-border bg-sanmal-surface-card px-6 py-3 dark:border-sanmal-border-dark/60 dark:bg-sanmal-surface-card-dark">
                {{ $this->requests->links('livewire::tailwind', ['scrollTo' => false, 'variant' => 'integrated']) }}
            </div>
        </x-ui.card>
    @endif

    {{-- Modal Detail Permohonan --}}
    <x-ui.modal
        id="employee-request-detail-dialog"
        :title="__('Detail permohonan')"
        model="detailOpen"
        max-width="max-w-xl"
    >
        <div class="space-y-5 text-sm">
            {{-- Header ringkas jenis, referensi & status --}}
            <div class="flex flex-wrap items-start justify-between gap-3 border-b border-sanmal-border pb-4 dark:border-sanmal-border-dark/60">
                <div class="min-w-0">
                    <p class="text-xs font-medium sanmal-numeric text-sanmal-text-muted" x-text="selectedItem?.reference"></p>
                    <h3 class="mt-0.5 text-base font-semibold text-sanmal-text-primary" x-text="selectedItem?.typeLabel"></h3>
                </div>
                <span
                    class="inline-flex items-center rounded-md px-2.5 py-1 text-xs font-semibold"
                    x-bind:class="{
                        'sanmal-badge-warning': selectedItem?.status === 'pending',
                        'sanmal-badge-success': selectedItem?.status === 'approved',
                        'sanmal-badge-danger': selectedItem?.status === 'rejected',
                        'sanmal-badge-neutral': selectedItem?.status !== 'pending' && selectedItem?.status !== 'approved' && selectedItem?.status !== 'rejected',
                    }"
                    x-text="selectedItem?.statusLabel"
                ></span>
            </div>

            {{-- Metadata waktu & periode --}}
            <dl class="grid grid-cols-1 gap-4 rounded-xl bg-sanmal-surface-secondary/60 p-4 dark:bg-sanmal-surface-secondary-dark/50 sm:grid-cols-2">
                <div>
                    <dt class="text-xs font-medium text-sanmal-text-muted">{{ __('Periode') }}</dt>
                    <dd class="mt-1 font-semibold sanmal-numeric text-sanmal-text-primary" x-text="selectedItem?.period"></dd>
                    <dd x-show="selectedItem?.duration" class="mt-0.5 text-xs sanmal-numeric text-sanmal-text-muted" x-text="selectedItem?.duration"></dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-sanmal-text-muted">{{ __('Tanggal pengajuan') }}</dt>
                    <dd class="mt-1 font-medium sanmal-numeric text-sanmal-text-primary" x-text="selectedItem?.submittedAt"></dd>
                </div>
                <div class="sm:col-span-2" x-show="selectedItem?.metaLabel">
                    <dt class="text-xs font-medium text-sanmal-text-muted">{{ __('Rincian waktu') }}</dt>
                    <dd class="mt-1 font-medium sanmal-numeric text-sanmal-text-primary" x-text="selectedItem?.metaLabel"></dd>
                </div>
                <div class="sm:col-span-2" x-show="selectedItem?.operationalStatus">
                    <dt class="text-xs font-medium text-sanmal-text-muted">{{ __('Proses lembur') }}</dt>
                    <dd class="mt-1 font-medium text-sanmal-text-primary" x-text="selectedItem?.operationalStatus"></dd>
                </div>
            </dl>

            {{-- Alasan / Keterangan --}}
            <div class="space-y-2">
                <h4 class="text-xs font-semibold text-sanmal-text-muted">{{ __('Alasan / keterangan') }}</h4>
                <div class="rounded-xl border border-sanmal-border bg-sanmal-surface-card p-4 dark:border-sanmal-border-dark dark:bg-sanmal-surface-card-dark">
                    <p class="whitespace-pre-line break-words text-sm leading-relaxed text-sanmal-text-primary" x-text="selectedItem?.summary || '—'"></p>
                </div>
            </div>

            {{-- Keputusan Admin --}}
            <div x-show="selectedItem?.reviewer || selectedItem?.decisionNote" class="space-y-2 rounded-xl bg-sanmal-surface-secondary/60 p-4 dark:bg-sanmal-surface-secondary-dark/50">
                <h4 class="text-xs font-semibold text-sanmal-text-muted">{{ __('Keputusan admin') }}</h4>
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <p class="text-sm font-semibold text-sanmal-text-primary" x-text="selectedItem?.reviewer || 'Admin'"></p>
                    <span x-show="selectedItem?.decidedAt" class="text-xs sanmal-numeric text-sanmal-text-muted" x-text="selectedItem?.decidedAt"></span>
                </div>
                <p x-show="selectedItem?.decisionNote" class="whitespace-pre-line break-words text-sm leading-relaxed text-sanmal-text-primary" x-text="selectedItem?.decisionNote"></p>
            </div>

            {{-- Lampiran --}}
            <div x-show="selectedItem?.attachmentUrl" class="flex items-center justify-between gap-3 rounded-xl border border-sanmal-border p-3.5 dark:border-sanmal-border-dark">
                <div class="min-w-0">
                    <p class="text-xs font-medium text-sanmal-text-muted">{{ __('Lampiran') }}</p>
                    <p class="mt-0.5 truncate text-sm font-medium text-sanmal-text-primary" x-text="selectedItem?.attachmentName"></p>
                </div>
                <x-ui.button
                    href="#"
                    x-bind:href="selectedItem?.attachmentUrl"
                    variant="outline"
                    size="sm"
                    icon="arrow-down-tray"
                >
                    {{ __('Unduh lampiran') }}
                </x-ui.button>
            </div>
        </div>

        <x-slot:actions>
            <x-ui.button type="button" variant="outline" x-on:click="closeDetail()">
                {{ __('Tutup') }}
            </x-ui.button>
        </x-slot:actions>
    </x-ui.modal>

    {{-- Modal Konfirmasi Pembatalan --}}
    <x-ui.modal
        id="employee-request-cancel-dialog"
        :title="__('Batalkan permohonan')"
        model="cancelOpen"
        max-width="max-w-md"
    >
        <p class="text-sm text-sanmal-text-secondary">
            {{ __('Apakah Anda yakin ingin membatalkan permohonan') }}
            <span class="font-semibold sanmal-numeric text-sanmal-text-primary" x-text="cancelTarget?.reference"></span>
            (<span class="font-medium text-sanmal-text-primary" x-text="cancelTarget?.typeLabel"></span>)?
            {{ __('Tindakan ini tidak dapat diurungkan.') }}
        </p>

        <x-slot:actions>
            <x-ui.button type="button" variant="outline" x-on:click="closeCancel()">
                {{ __('Batal') }}
            </x-ui.button>
            <form method="POST" x-bind:action="cancelTarget?.route">
                @csrf
                @method('PATCH')
                <x-ui.button type="submit" variant="danger">
                    {{ __('Ya, batalkan') }}
                </x-ui.button>
            </form>
        </x-slot:actions>
    </x-ui.modal>
</div>
