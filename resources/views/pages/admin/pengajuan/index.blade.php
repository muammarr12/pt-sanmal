<x-layouts::app :title="'Pengajuan Admin'">
    <x-ui.page gap="4">
        <x-admin.page-header
            :title="__('Daftar Pengajuan')"
            :description="__('Tinjau dan keputusan semua permohonan persetujuan dalam satu halaman.')"
        />
        <x-admin.flash-message />

        <div class="flex justify-end">
            <x-ui.button
                href="{{ route('admin.pengajuan.export', ['type' => $tab, 'status' => $status, 'from' => $from, 'to' => $to, 'leave_type_id' => $leave_type_id]) }}"
                variant="outline"
            >
                {{ __('Ekspor') }}
            </x-ui.button>
        </div>

        <section aria-label="{{ __('Ringkasan pengajuan') }}" class="grid grid-cols-2 gap-2 sm:grid-cols-4 sm:gap-3">
            <x-ui.metric :label="__('Total')" :value="number_format($metrics['total'] ?? 0)" icon="users" tone="brand" />
            <x-ui.metric :label="__('Menunggu')" :value="number_format($metrics['pending_global'] ?? 0)" icon="clock" tone="pending" hint="{{ __('Semua antrean, di luar filter dan periode') }}" />
            <x-ui.metric :label="__('Disetujui')" :value="number_format($metrics['approved'] ?? 0)" icon="check-circle" tone="success" />
            <x-ui.metric :label="__('Ditolak')" :value="number_format($metrics['rejected'] ?? 0)" icon="x-circle" tone="danger" />
        </section>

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
                    $isActive = $tab === $tabKey;
                    $tabParams = array_merge(request()->except(['page', 'tab']), ['tab' => $tabKey]);
                @endphp
                <a
                    href="{{ route('admin.pengajuan', $tabParams) }}"
                    role="tab"
                    aria-selected="{{ $isActive ? 'true' : 'false' }}"
                    @if ($isActive) aria-current="page" @endif
                    class="{{ $isActive
                        ? '!bg-sanmal-brand-blue !text-sanmal-brand-blue-foreground shadow-sm'
                        : 'bg-sanmal-surface-card border border-sanmal-border text-sanmal-text-secondary hover:!text-sanmal-text-primary hover:!border-sanmal-brand-blue' }}
                        !h-10 !rounded-full !px-3.5 !py-2 !text-[13px] !font-semibold inline-flex items-center justify-center gap-2 whitespace-nowrap transition-colors"
                >
                    {{ $tabLabel }}
                </a>
            @endforeach
        </div>

        <div class="space-y-3 md:hidden">
            @forelse ($items as $item)
                <x-ui.card padding="p-4" class="transition-all duration-200 hover:-translate-y-0.5">
                    <article class="space-y-3">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <h2 class="break-words text-base font-semibold text-[var(--sanmal-text-primary)]">
                                    @if ($tab === 'permohonan')
                                        {{ $item->employee?->user?->name ?? 'Pegawai #'.$item->employee_id }}
                                    @elseif ($tab === 'lembur')
                                        {{ $item->employee?->user?->name ?? 'Pegawai #'.$item->employee_id }}
                                    @elseif ($tab === 'koreksi-absensi')
                                        {{ $item->employee?->user?->name ?? 'Pegawai #'.$item->employee_id }}
                                    @else
                                        {{ $item->user?->name ?? 'User #'.$item->user_id }}
                                    @endif
                                </h2>
                                <p class="mt-1 text-sm text-[var(--sanmal-text-secondary)]">
                                    @if ($tab === 'permohonan')
                                        {{ $item->leaveType?->name ?? '—' }}
                                    @elseif ($tab === 'lembur')
                                        {{ __('Tanggal') }}: {{ $item->start_date?->format('d/m/Y') ?? '—' }}
                                    @elseif ($tab === 'koreksi-absensi')
                                        {{ __('Tanggal koreksi') }}: {{ $item->attendance_date?->format('d/m/Y') ?? '—' }}
                                    @else
                                        {{ __('Status') }}: {{ $item->status?->label() ?? $item->status ?? '—' }}
                                    @endif
                                </p>
                            </div>
                            <x-admin.request-status-badge :status="$item->status ?? $item->approval_status ?? null" />
                        </div>
                        <div class="flex justify-end pt-1">
                            <x-ui.button href="#" size="sm" variant="outline" disabled>
                                {{ __('Buka detail') }}
                            </x-ui.button>
                        </div>
                    </article>
                </x-ui.card>
            @empty
                <x-ui.empty-state :message="__('Tidak ada pengajuan pada filter ini.')" />
            @endforelse

            <div class="pt-2">
                {{ $items->links('pagination::tailwind', ['variant' => 'minimal']) }}
            </div>
        </div>

        <x-ui.card padding="p-0" class="hidden overflow-hidden md:block">
            <div class="overflow-x-auto" role="region" aria-label="{{ __('Daftar pengajuan; geser horizontal untuk melihat seluruh kolom') }}" tabindex="0">
                <table class="sanmal-table w-full text-left text-sm">
                    <thead class="bg-sanmal-surface-secondary text-xs font-semibold text-[var(--sanmal-text-secondary)]">
                        <tr>
                            <th class="px-3 py-2">{{ __('Pegawai') }}</th>
                            <th class="px-3 py-2">{{ __('Detail') }}</th>
                            <th class="px-3 py-2">{{ __('Diajukan') }}</th>
                            <th class="px-3 py-2">{{ __('Status') }}</th>
                            <th class="px-3 py-2 text-right">{{ __('Aksi') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-sanmal-border/60 dark:divide-sanmal-border-dark/40">
                        @forelse ($items as $item)
                            <tr class="transition-colors hover:bg-sanmal-surface-secondary/40">
                                <td class="px-3 py-2 font-medium text-[var(--sanmal-text-primary)]">
                                    @if ($tab === 'permohonan')
                                        {{ $item->employee?->user?->name ?? 'Pegawai #'.$item->employee_id }}
                                    @elseif ($tab === 'lembur')
                                        {{ $item->employee?->user?->name ?? 'Pegawai #'.$item->employee_id }}
                                    @elseif ($tab === 'koreksi-absensi')
                                        {{ $item->employee?->user?->name ?? 'Pegawai #'.$item->employee_id }}
                                    @else
                                        {{ $item->user?->name ?? 'User #'.$item->user_id }}
                                    @endif
                                </td>
                                <td class="px-3 py-2 text-[var(--sanmal-text-secondary)]">
                                    @if ($tab === 'permohonan')
                                        {{ $item->leaveType?->name ?? '—' }} · {{ $item->start_date->format('d/m/Y') }} – {{ $item->end_date->format('d/m/Y') }}
                                    @elseif ($tab === 'lembur')
                                        {{ __('Mulai') }}: {{ $item->start_date?->format('d/m/Y H:i') ?? '—' }}
                                    @elseif ($tab === 'koreksi-absensi')
                                        {{ __('Tanggal') }}: {{ $item->attendance_date?->format('d/m/Y') ?? '—' }}
                                    @else
                                        {{ $item->status?->label() ?? $item->status ?? '—' }}
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-3 py-2 sanmal-numeric text-xs text-[var(--sanmal-text-muted)]">
                                    {{ $item->created_at->format('d/m/Y H:i') }}
                                </td>
                                <td class="whitespace-nowrap px-3 py-2">
                                    <x-admin.request-status-badge :status="$item->status ?? $item->approval_status ?? null" />
                                </td>
                                <td class="whitespace-nowrap px-3 py-2 text-right">
                                    <x-ui.button href="#" size="sm" variant="outline" disabled>
                                        {{ __('Buka') }}
                                    </x-ui.button>
                                </td>
                            </tr>
                        @empty
                            <x-admin.empty-state dashed :colspan="5" :message="__('Tidak ada pengajuan pada filter ini.')" />
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="border-t border-sanmal-border bg-sanmal-surface-card px-4 py-3 dark:border-sanmal-border-dark/60 dark:bg-sanmal-surface-card-dark">
                {{ $items->links('pagination::tailwind', ['variant' => 'integrated']) }}
            </div>
        </x-ui.card>
    </x-ui.page>
</x-layouts::app>
