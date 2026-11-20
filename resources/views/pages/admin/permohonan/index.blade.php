<x-layouts::app :title="'Persetujuan Permohonan'">
    <x-ui.page gap="4">
        <x-admin.page-header
            :title="__('Persetujuan Permohonan')"
            :description="__('Admin dan superadmin menggunakan alur persetujuan yang sama.')"
        >
            <x-ui.button href="{{ route('admin.rekap-harian') }}" variant="outline" icon="calendar-days">
                {{ __('Rekap harian') }}
            </x-ui.button>
        </x-admin.page-header>

        <x-admin.flash-message />

        <section aria-label="{{ __('Ringkasan permohonan') }}" class="grid grid-cols-2 gap-2 sm:grid-cols-4 sm:gap-3">
            <x-ui.metric :label="__('Total permohonan')" :value="number_format($metrics['total'])" icon="users" tone="brand" hint="{{ __('Mengikuti filter dan periode yang dipilih') }}" />
            <x-ui.metric :label="__('Menunggu')" :value="number_format($metrics['pending_global'])" icon="clock" tone="pending" hint="{{ __('Semua antrean, di luar filter dan periode') }}" />
            <x-ui.metric :label="__('Disetujui')" :value="number_format($metrics['approved'])" icon="check-circle" tone="success" hint="{{ __('Jumlah sesuai filter dan periode') }}" />
            <x-ui.metric :label="__('Ditolak')" :value="number_format($metrics['rejected'])" icon="x-circle" tone="danger" hint="{{ __('Jumlah sesuai filter dan periode') }}" />
        </section>

        @php
            $statusPills = ['' => __('Semua')] + collect(\App\Enums\LeaveRequestStatus::cases())
                ->mapWithKeys(fn ($status) => [$status->value => $status->label()])
                ->all();
        @endphp

        <x-admin.filter-panel :collapsible="true" padding="p-4 md:p-5">
            <form
                method="GET"
                action="{{ route('admin.permohonan.index', ($filters['status'] ?? '') !== '' ? ['status' => $filters['status']] : []) }}"
                class="mt-4 flex flex-wrap items-end gap-3 border-t border-sanmal-border pt-4 dark:border-sanmal-border-dark"
            >
                <x-ui.date-picker
                    mode="range"
                    name="from"
                    end-name="to"
                    :label="__('Rentang tanggal periode')"
                    :value="$filters['from'] ?? ''"
                    :end-value="$filters['to'] ?? ''"
                />
                <div class="flex flex-wrap gap-2">
                    <x-ui.button type="submit" variant="outline" size="sm">{{ __('Terapkan') }}</x-ui.button>
                    <x-ui.button href="{{ route('admin.permohonan.index') }}" variant="ghost" size="sm">{{ __('Reset') }}</x-ui.button>
                </div>
            </form>

            <div class="mt-4 flex flex-wrap items-center gap-2" role="group" aria-label="{{ __('Filter cepat status permohonan') }}">
                @foreach ($statusPills as $statusValue => $statusLabel)
                @php
                    $isActive = (string) request('status', '') === (string) $statusValue;
                    $pillParams = array_merge(request()->except('page'), ['status' => $statusValue]);
                    if ($statusValue === '') {
                        unset($pillParams['status']);
                    }
                    $pillModifierClass = $statusValue !== '' ? 'sanmal-status-pill--'.$statusValue : '';
                @endphp
                <a
                    href="{{ route('admin.permohonan.index', $pillParams) }}"
                    @if ($isActive) aria-current="page" @endif
                    class="{{ $isActive
                        ? 'sanmal-status-pill '.$pillModifierClass.' !h-10 !rounded-full !px-3.5 !py-2 !text-[13px] !font-semibold !shadow-xs inline-flex items-center justify-center gap-2 whitespace-nowrap transition-colors'
                        : '!h-10 !rounded-full !px-3.5 !py-2 !text-[13px] !font-medium !shadow-xs inline-flex items-center justify-center gap-2 whitespace-nowrap border border-sanmal-border !bg-sanmal-surface-card !text-sanmal-text-secondary hover:!border-sanmal-brand-blue hover:!text-sanmal-text-primary' }}"
                >
                    @if ($statusValue === 'pending')
                        <span class="size-1.5 rounded-full bg-[var(--sanmal-brand-yellow-deep)] dark:bg-[var(--sanmal-warning-text)]"></span>
                    @elseif ($statusValue === 'approved')
                        <span class="size-1.5 rounded-full bg-sanmal-success dark:bg-[var(--sanmal-success-text)]"></span>
                    @elseif ($statusValue === 'rejected')
                        <span class="size-1.5 rounded-full bg-sanmal-danger dark:bg-[var(--sanmal-danger-text)]"></span>
                    @endif
                    <span>{{ $statusLabel }}</span>
                </a>
            @endforeach
        </div>
        </x-admin.filter-panel>


        <div class="space-y-3 md:hidden">
            @forelse ($requests as $item)
                <x-ui.card padding="p-4" class="transition-all duration-200 hover:-translate-y-0.5">
                    <article class="space-y-3">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <h2 class="break-words text-base font-semibold text-[var(--sanmal-text-primary)]">
                                    {{ $item->employee?->user?->name ?? 'Pegawai #'.$item->employee_id }}
                                </h2>
                                <p class="mt-1 text-sm text-[var(--sanmal-text-secondary)]">{{ $item->leaveType?->name ?? '—' }}</p>
                            </div>
                            <x-admin.request-status-badge :status="$item->status" />
                        </div>
                        <dl class="grid grid-cols-2 gap-3 rounded-xl bg-sanmal-surface-secondary/50 p-3 text-sm dark:bg-sanmal-surface-secondary-dark/40">
                            <x-ui.metadata-item :label="__('Periode')" value-class="mt-0.5 font-medium sanmal-numeric">
                                {{ $item->start_date->format('d/m/Y') }} – {{ $item->end_date->format('d/m/Y') }}
                            </x-ui.metadata-item>
                            <x-ui.metadata-item :label="__('Diajukan')" value-class="mt-0.5 sanmal-numeric text-xs text-[var(--sanmal-text-muted)]">
                                {{ $item->created_at->format('d/m/Y H:i') }}
                            </x-ui.metadata-item>
                        </dl>
                        <div class="flex justify-end pt-1">
                            <x-ui.button href="{{ route('admin.permohonan.show', $item) }}" size="sm" variant="outline">
                                {{ __('Buka detail') }}
                            </x-ui.button>
                        </div>
                    </article>
                </x-ui.card>
            @empty
                <x-ui.empty-state :message="__('Tidak ada permohonan pada filter ini.')" />
            @endforelse

            <div class="pt-2">
                {{ $requests->links('pagination::tailwind', ['variant' => 'minimal']) }}
            </div>
        </div>

        <x-ui.card padding="p-0" class="hidden overflow-hidden md:block">
            <div class="overflow-x-auto" role="region" aria-label="{{ __('Daftar permohonan; geser horizontal untuk melihat seluruh kolom') }}" tabindex="0">
                <table class="sanmal-table w-full text-left text-sm">
                    <thead class="bg-sanmal-surface-secondary text-xs font-semibold text-[var(--sanmal-text-secondary)]">
                        <tr>
                            <th class="px-3 py-2">{{ __('Pegawai') }}</th>
                            <th class="px-3 py-2">{{ __('Jenis') }}</th>
                            <th class="px-3 py-2">{{ __('Periode') }}</th>
                            <th class="px-3 py-2">{{ __('Diajukan') }}</th>
                            <th class="px-3 py-2">{{ __('Status') }}</th>
                            <th class="px-3 py-2 text-right">{{ __('Detail') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-sanmal-border/60 dark:divide-sanmal-border-dark/40">
                        @forelse ($requests as $item)
                            <tr class="transition-colors hover:bg-sanmal-surface-secondary/40">
                                <td class="px-3 py-2 font-medium text-[var(--sanmal-text-primary)]">
                                    {{ $item->employee?->user?->name ?? 'Pegawai #'.$item->employee_id }}
                                </td>
                                <td class="px-3 py-2 text-[var(--sanmal-text-secondary)]">{{ $item->leaveType?->name ?? '—' }}</td>
                                <td class="whitespace-nowrap px-3 py-2 text-[var(--sanmal-text-secondary)]">
                                    {{ $item->start_date->format('d/m/Y') }} &ndash; {{ $item->end_date->format('d/m/Y') }}
                                </td>
                                <td class="whitespace-nowrap px-3 py-2 sanmal-numeric text-xs text-[var(--sanmal-text-muted)]">
                                    {{ $item->created_at->format('d/m/Y H:i') }}
                                </td>
                                <td class="whitespace-nowrap px-3 py-2">
                                    <x-admin.request-status-badge :status="$item->status" />
                                </td>
                                <td class="whitespace-nowrap px-3 py-2 text-right">
                                    <x-ui.button href="{{ route('admin.permohonan.show', $item) }}" size="sm" variant="outline">
                                        {{ __('Buka') }}
                                    </x-ui.button>
                                </td>
                            </tr>
                        @empty
                            <x-admin.empty-state dashed :colspan="6" :message="__('Tidak ada permohonan pada filter ini.')" />
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="border-t border-sanmal-border bg-sanmal-surface-card px-4 py-3 dark:border-sanmal-border-dark/60 dark:bg-sanmal-surface-card-dark">
                {{ $requests->links('pagination::tailwind', ['variant' => 'integrated']) }}
            </div>
        </x-ui.card>
    </x-ui.page>
</x-layouts::app>
