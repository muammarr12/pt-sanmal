<x-ui.page gap="4">
        <x-admin.page-header
            :title="__('Daftar Pengajuan')"
            :description="__('Tinjau dan keputusan semua permohonan persetujuan dalam satu halaman.')"
        >
            <div class="ml-auto w-fit">
                <x-ui.export-button
                    :options="$this->exportOptions()"
                    :summary="$this->activeFilterSummary()"
                    modal-id="admin-pengajuan-export-dialog"
                    :label="__('Ekspor')"
                />
            </div>
        </x-admin.page-header>

        <x-admin.flash-message />

        <section aria-label="{{ __('Ringkasan pengajuan') }}" class="grid grid-cols-2 gap-2 sm:grid-cols-4 sm:gap-3">
            <x-ui.metric :label="__('Total')" :value="number_format($this->metrics['total'] ?? 0)" icon="users" tone="brand" hint="{{ __('Semua antrean, di luar filter dan periode') }}" />
            <x-ui.metric :label="__('Menunggu')" :value="number_format($this->metrics['pending_global'] ?? 0)" icon="clock" tone="pending" hint="{{ __('Semua antrean, di luar filter dan periode') }}" />
            <x-ui.metric :label="__('Disetujui')" :value="number_format($this->metrics['approved'] ?? 0)" icon="check-circle" tone="success" hint="{{ __('Jumlah sesuai filter dan periode') }}" />
            <x-ui.metric :label="__('Ditolak')" :value="number_format($this->metrics['rejected'] ?? 0)" icon="x-circle" tone="danger" hint="{{ __('Jumlah sesuai filter dan periode') }}" />
        </section>

        <x-admin.filter-panel :collapsible="true" :summary="$this->activeFilterSummary()" padding="p-4 md:p-5">
            <form wire:submit.prevent="applyFilters"
                class="mt-4 flex flex-wrap items-end gap-3 border-t border-sanmal-border pt-4 dark:border-sanmal-border-dark"
            >
                <x-ui.date-picker
                    mode="range"
                    name="from"
                    end-name="to"
                    :label="__('Rentang tanggal periode')"
                    start-model="draftFrom"
                    end-model="draftTo"
                />

                @if ($this->tab === 'permohonan')
                    <x-ui.select name="draftLeaveTypeId" wire:model="draftLeaveTypeId" :label="__('Jenis cuti')" class="min-w-[160px]">
                        <flux:select.option value="">{{ __('Semua') }}</flux:select.option>
                        @foreach ($this->leaveTypes as $leaveType)
                            <flux:select.option value="{{ $leaveType->id }}">{{ $leaveType->name }}</flux:select.option>
                        @endforeach
                    </x-ui.select>
                @endif

                <div class="flex flex-wrap gap-2">
                    <x-ui.button type="submit" variant="outline" size="sm">{{ __('Terapkan') }}</x-ui.button>
                    <x-ui.button wire:click="resetFilters" variant="ghost" size="sm">{{ __('Reset') }}</x-ui.button>
                </div>
            </form>

            <div class="mt-4 flex flex-wrap items-center gap-2" role="group" aria-label="{{ __('Filter cepat status pengajuan') }}">
                @php
                    $statusOptions = match ($this->tab) {
                        'permohonan' => ['' => __('Semua')] + collect(\App\Enums\LeaveRequestStatus::cases())
                            ->mapWithKeys(fn ($s) => [$s->value => $s->label()])
                            ->all(),
                        default => ['' => __('Semua'), 'pending' => __('Menunggu'), 'approved' => __('Disetujui'), 'rejected' => __('Ditolak')],
                    };
                @endphp

                @foreach ($statusOptions as $statusValue => $statusLabel)
                    @php
                        $isActive = $this->status === $statusValue;
                        $pillModifierClass = $statusValue !== '' ? 'sanmal-status-pill--'.$statusValue : '';
                    @endphp
                    <button
                        type="button"
                        wire:click="setStatus('{{ $statusValue }}')"
                        aria-pressed="{{ $isActive ? 'true' : 'false' }}"
                        class="{{ $isActive
                            ? 'sanmal-status-pill '.$pillModifierClass.' !h-8 !rounded-md !px-3 !text-xs !font-semibold inline-flex items-center gap-1.5 whitespace-nowrap transition-colors'
                            : '!h-8 !rounded-md !px-3 !text-xs !font-medium inline-flex items-center gap-1.5 whitespace-nowrap border border-sanmal-border bg-sanmal-surface-card text-sanmal-text-secondary hover:!border-sanmal-brand-blue hover:!text-sanmal-text-primary transition-colors' }}"
                    >
                        @if ($statusValue === 'pending')
                            <span class="size-1.5 rounded-full bg-[var(--sanmal-brand-yellow-deep)] dark:bg-[var(--sanmal-warning-text)]"></span>
                        @elseif ($statusValue === 'approved')
                            <span class="size-1.5 rounded-full bg-sanmal-success dark:bg-[var(--sanmal-success-text)]"></span>
                        @elseif ($statusValue === 'rejected')
                            <span class="size-1.5 rounded-full bg-sanmal-danger dark:bg-[var(--sanmal-danger-text)]"></span>
                        @endif
                        {{ $statusLabel }}
                    </button>
                @endforeach
            </div>
        </x-admin.filter-panel>

        <div class="flex flex-wrap gap-2" role="tablist" aria-label="{{ __('Pilih jenis pengajuan') }}">
            @php
                $tabs = [
                    'permohonan' => __('Permohonan Cuti/Izin/Sakit'),
                    'lembur' => __('Lembur'),
                    'koreksi-absensi' => __('Koreksi Absensi'),
                    'reset-password' => __('Permintaan Reset Password'),
                ];
            @endphp

            @foreach ($tabs as $tabKey => $tabLabel)
                @php
                    $isActive = $this->tab === $tabKey;
                @endphp
                <a
                    href="{{ route('admin.pengajuan', array_merge(request()->except(['page', 'tab']), ['tab' => $tabKey])) }}"
                    role="tab"
                    aria-selected="{{ $isActive ? 'true' : 'false' }}"
                    @if ($isActive) aria-current="page" @endif
                    class="{{ $isActive
                        ? 'bg-sanmal-brand-blue text-sanmal-brand-blue-foreground shadow-sm'
                        : 'border border-sanmal-border text-sanmal-text-secondary hover:!text-sanmal-text-primary hover:!border-sanmal-brand-blue' }}
                        h-9 rounded-md px-3.5 text-sm font-semibold inline-flex items-center justify-center gap-2 whitespace-nowrap transition-colors"
                >
                    {{ $tabLabel }}
                </a>
            @endforeach
        </div>

        {{-- Mobile: kartu per item --}}
        <div class="space-y-3 md:hidden">
            @forelse ($this->items as $item)
                <x-ui.card padding="p-4" class="transition-all duration-200 hover:-translate-y-0.5">
                    <article class="space-y-3">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <h2 class="break-words text-base font-semibold text-[var(--sanmal-text-primary)]">
                                    @if ($this->tab === 'reset-password')
                                        {{ $item->user?->name ?? 'User #'.$item->user_id }}
                                    @else
                                        {{ $item->employee?->user?->name ?? 'Pegawai #'.$item->employee_id }}
                                    @endif
                                </h2>
                                <p class="mt-1 text-sm text-[var(--sanmal-text-secondary)]">
                                    @if ($this->tab === 'permohonan')
                                        {{ $item->leaveType?->name ?? '—' }}
                                    @elseif ($this->tab === 'lembur')
                                        {{ __('Lembur') }}
                                    @elseif ($this->tab === 'koreksi-absensi')
                                        {{ __('Koreksi absensi') }}
                                    @else
                                        {{ __('Reset password') }}
                                    @endif
                                </p>
                                <p class="mt-0.5 text-xs sanmal-numeric text-[var(--sanmal-text-muted)]">
                                    @if ($this->tab === 'permohonan')
                                        {{ $item->start_date?->format('d/m/Y') ?? '—' }} – {{ $item->end_date?->format('d/m/Y') ?? '—' }}
                                        &middot;
                                    @elseif ($this->tab === 'lembur')
                                        {{ $item->start_date?->format('d/m/Y') ?? '—' }} &middot;
                                    @elseif ($this->tab === 'koreksi-absensi')
                                        {{ $item->attendance_date?->format('d/m/Y') ?? '—' }} &middot;
                                    @endif
                                    {{ __('Diajukan') }} {{ $item->created_at->format('d/m/Y') }}
                                </p>
                            </div>
                            <x-admin.request-status-badge :status="$item->status ?? $item->approval_status ?? null" />
                        </div>
                        <div class="flex justify-end pt-1">
                            <x-ui.button
                                href="{{ route('admin.pengajuan.show', ['type' => $this->tab, 'model' => $item->getKey()]) }}"
                                size="sm"
                                variant="outline"
                            >
                                {{ __('Buka detail') }}
                            </x-ui.button>
                        </div>
                    </article>
                </x-ui.card>
            @empty
                <x-ui.empty-state :message="__('Tidak ada pengajuan pada filter ini.')" />
            @endforelse

            <div class="pt-2">
                {{ $this->items->links('pagination::tailwind', ['variant' => 'minimal']) }}
            </div>
        </div>

        {{-- Desktop: tabel sortable --}}
        <x-ui.card padding="p-0" class="hidden overflow-hidden md:block">
            <div class="overflow-x-auto" role="region" aria-labelledby="admin-pengajuan-table-caption" tabindex="0">
                <flux:table class="w-full" bleed>
                    <caption class="sr-only">{{ __('Daftar pengajuan') }}</caption>
                    <flux:table.columns>
                        @php
                            $isSorted = fn ($column) => $this->sort_by === $column;
                            $direction = $this->sort_direction;
                        @endphp

                        <flux:table.column
                            sortable
                            :sorted="$isSorted('employee_name')"
                            :direction="$direction"
                            wire:click="sortBy('employee_name')"
                            class="sticky top-0 z-10 bg-sanmal-surface-card dark:bg-sanmal-surface-card-dark text-xs font-semibold uppercase tracking-wider text-sanmal-text-muted border-b border-sanmal-border dark:border-sanmal-border-dark/40"
                        >
                            {{ __('Pegawai') }}
                        </flux:table.column>

                        <flux:table.column
                            sortable
                            :sorted="$isSorted('leave_type_id')"
                            :direction="$direction"
                            wire:click="sortBy('leave_type_id')"
                            class="sticky top-0 z-10 bg-sanmal-surface-card dark:bg-sanmal-surface-card-dark text-xs font-semibold uppercase tracking-wider text-sanmal-text-muted border-b border-sanmal-border dark:border-sanmal-border-dark/40"
                        >
                            {{ __('Jenis / Detail') }}
                        </flux:table.column>

                        <flux:table.column
                            sortable
                            :sorted="$isSorted('start_date')"
                            :direction="$direction"
                            wire:click="sortBy('start_date')"
                            align="end"
                            class="sticky top-0 z-10 bg-sanmal-surface-card dark:bg-sanmal-surface-card-dark text-xs font-semibold uppercase tracking-wider text-sanmal-text-muted border-b border-sanmal-border dark:border-sanmal-border-dark/40 sanmal-numeric"
                        >
                            {{ __('Periode') }}
                        </flux:table.column>

                        <flux:table.column
                            sortable
                            :sorted="$isSorted('created_at')"
                            :direction="$direction"
                            wire:click="sortBy('created_at')"
                            align="end"
                            class="sticky top-0 z-10 bg-sanmal-surface-card dark:bg-sanmal-surface-card-dark text-xs font-semibold uppercase tracking-wider text-sanmal-text-muted border-b border-sanmal-border dark:border-sanmal-border-dark/40 sanmal-numeric"
                        >
                            {{ __('Diajukan') }}
                        </flux:table.column>

                        <flux:table.column
                            sortable
                            :sorted="$isSorted('status')"
                            :direction="$direction"
                            wire:click="sortBy('status')"
                            class="sticky top-0 z-10 bg-sanmal-surface-card dark:bg-sanmal-surface-card-dark text-xs font-semibold uppercase tracking-wider text-sanmal-text-muted border-b border-sanmal-border dark:border-sanmal-border-dark/40"
                        >
                            {{ __('Status') }}
                        </flux:table.column>

                        <flux:table.column
                            align="end"
                            class="sticky top-0 z-10 bg-sanmal-surface-card dark:bg-sanmal-surface-card-dark text-xs font-semibold uppercase tracking-wider text-sanmal-text-muted border-b border-sanmal-border dark:border-sanmal-border-dark/40"
                        >
                            {{ __('Aksi') }}
                        </flux:table.column>
                    </flux:table.columns>

                    <flux:table.rows>
                        @forelse ($this->items as $item)
                            <flux:table.row
                                :key="'pengajuan-'.$item->getKey()"
                                class="hover:bg-sanmal-surface-secondary/40 transition-colors border-b border-sanmal-border/60 dark:border-sanmal-border-dark/30 last:border-b-0"
                            >
                                {{-- Kolom 1: Nama pegawai --}}
                                <flux:table.cell class="font-medium text-[var(--sanmal-text-primary)]">
                                    @if ($this->tab === 'reset-password')
                                        {{ $item->user?->name ?? 'User #'.$item->user_id }}
                                    @else
                                        {{ $item->employee?->user?->name ?? 'Pegawai #'.$item->employee_id }}
                                    @endif
                                </flux:table.cell>

                                {{-- Kolom 2: Jenis saja, bukan periode --}}
                                <flux:table.cell class="text-[var(--sanmal-text-secondary)]">
                                    @if ($this->tab === 'permohonan')
                                        {{ $item->leaveType?->name ?? '—' }}
                                    @elseif ($this->tab === 'lembur')
                                        {{ __('Lembur') }}
                                    @elseif ($this->tab === 'koreksi-absensi')
                                        {{ __('Koreksi absensi') }}
                                    @else
                                        {{ __('Reset password') }}
                                    @endif
                                </flux:table.cell>

                                {{-- Kolom 3: Periode per tab --}}
                                <flux:table.cell class="whitespace-nowrap sanmal-numeric text-sm text-[var(--sanmal-text-secondary)]">
                                    @if ($this->tab === 'permohonan')
                                        {{ $item->start_date?->format('d/m/Y') ?? '—' }} – {{ $item->end_date?->format('d/m/Y') ?? '—' }}
                                    @elseif ($this->tab === 'lembur')
                                        {{ $item->start_date?->format('d/m/Y H:i') ?? '—' }}
                                    @elseif ($this->tab === 'koreksi-absensi')
                                        {{ $item->attendance_date?->format('d/m/Y') ?? '—' }}
                                    @else
                                        —
                                    @endif
                                </flux:table.cell>

                                {{-- Kolom 4: Tanggal diajukan --}}
                                <flux:table.cell class="whitespace-nowrap sanmal-numeric text-xs text-[var(--sanmal-text-muted)]">
                                    {{ $item->created_at->format('d/m/Y H:i') }}
                                </flux:table.cell>

                                {{-- Kolom 5: Status --}}
                                <flux:table.cell class="whitespace-nowrap">
                                    <x-admin.request-status-badge :status="$item->status ?? $item->approval_status ?? null" />
                                </flux:table.cell>

                                {{-- Kolom 6: Aksi --}}
                                <flux:table.cell align="end" class="whitespace-nowrap">
                                    <x-ui.button
                                        href="{{ route('admin.pengajuan.show', ['type' => $this->tab, 'model' => $item->getKey()]) }}"
                                        size="sm"
                                        variant="ghost"
                                    >
                                        {{ __('Buka') }}
                                    </x-ui.button>
                                </flux:table.cell>
                            </flux:table.row>
                        @empty
                            <flux:table.row>
                                <flux:table.cell colspan="6">
                                    <x-admin.empty-state dashed :message="__('Tidak ada pengajuan pada filter ini.')" />
                                </flux:table.cell>
                            </flux:table.row>
                        @endforelse
                    </flux:table.rows>
                </flux:table>
            </div>

            <div class="border-t border-sanmal-border bg-sanmal-surface-card px-4 py-3 dark:border-sanmal-border-dark/60 dark:bg-sanmal-surface-card-dark">
                {{ $this->items->links('pagination::tailwind', ['variant' => 'integrated']) }}
            </div>
        </x-ui.card>
    </x-ui.page>
