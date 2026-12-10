<x-layouts::app :title="__('Audit Log')">
    <x-ui.page gap="4">
        <x-admin.shared.page-header
            :title="__('Audit Log')"
            :description="__('Riwayat tindakan administratif. Catatan audit bersifat hanya-baca.')"
        >
            @php
                $auditExportSummaryParts = array_filter([
                    request()->filled('action') ? __('Aksi').': '.request('action') : null,
                    (request()->filled('from') || request()->filled('to'))
                        ? __('Rentang filter').': '.(request('from') ?: '…').' – '.(request('to') ?: '…')
                        : null,
                ]);
                $auditExportSummary = $auditExportSummaryParts !== []
                    ? implode(' · ', $auditExportSummaryParts)
                    : __('Tidak ada filter tambahan.');
            @endphp
            <x-ui.export-button
                :options="$exportOptions"
                :summary="$auditExportSummary"
                :label="__('Export')"
                :confirm-title="__('Konfirmasi export audit log')"
                :sheets="['AuditLog']"
                :sheet-note="__('Memuat riwayat tindakan administratif bersifat hanya-baca sesuai rentang dan filter aktif.')"
                :warning="__('Batas maksimum 10.000 baris per file ekspor.')"
                modal-id="admin-audit-log-export-dialog"
            />
        </x-admin.shared.page-header>

        <x-admin.shared.flash-message />

        @php
            $activeFilterCount = (int) request()->filled('action') + (int) request()->filled('from') + (int) request()->filled('to');
            $activeFilterSummary = $activeFilterCount.' aktif';
        @endphp

        <x-admin.shared.filter-panel :collapsible="true" title="Filter audit log" :summary="$activeFilterSummary">
            <form method="GET" class="grid min-w-0 grid-cols-1 items-end gap-4 md:grid-cols-2 xl:grid-cols-[minmax(0,1fr)_minmax(20rem,1.2fr)_auto]">
                <div class="min-w-0">
                    <x-ui.input
                        name="action"
                        :label="__('Aksi')"
                        :value="request('action')"
                        placeholder="leave.approved"
                        class="w-full min-w-0"
                    />
                </div>
                <div class="min-w-0">
                    <x-ui.date-picker
                        mode="range"
                        name="from"
                        end-name="to"
                        :label="__('Rentang tanggal')"
                        :value="request('from')"
                        :end-value="request('to')"
                        compact
                        class="w-full min-w-0"
                    />
                </div>
                <x-ui.button type="submit" variant="outline" class="w-full md:col-span-2 xl:col-span-1 xl:w-auto">
                    {{ __('Filter') }}
                </x-ui.button>
            </form>
        </x-admin.shared.filter-panel>

        <x-ui.card padding="p-0" class="overflow-hidden hidden md:block">
            <div
                role="region"
                aria-label="{{ __('Daftar catatan audit') }}"
                tabindex="0"
                class="overflow-x-auto"
            >
            <table class="sanmal-table w-full min-w-[48rem] text-sm">
                <thead class="bg-sanmal-surface-secondary text-left text-xs font-semibold text-[var(--sanmal-text-muted)]">
                    <tr>
                        <th scope="col" class="px-4 py-3">{{ __('Waktu') }}</th>
                        <th scope="col" class="px-4 py-3">{{ __('Pelaku') }}</th>
                        <th scope="col" class="px-4 py-3">{{ __('Aksi') }}</th>
                        <th scope="col" class="px-4 py-3">{{ __('Objek') }}</th>
                        <th scope="col" class="px-4 py-3">{{ __('IP') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-sanmal-border/60 dark:divide-sanmal-border-dark/40">
                    @forelse ($logs as $log)
                        <tr class="transition-colors hover:bg-sanmal-surface-secondary/40">
                            <td class="whitespace-nowrap px-4 py-3 text-xs font-mono text-[var(--sanmal-text-muted)]">{{ \App\Support\DisplayDateTime::dateTime($log->created_at, withSeconds: true) }}</td>
                            <td class="px-4 py-3 font-medium text-[var(--sanmal-text-primary)]">{{ $log->user?->name ?? __('Akun dihapus') }}</td>
                            <td class="px-4 py-3 font-mono text-xs text-[var(--sanmal-text-secondary)]">{{ $log->action }}</td>
                            <td class="px-4 py-3 text-sm text-[var(--sanmal-text-secondary)]">{{ class_basename($log->auditable_type ?? '') }} #{{ $log->auditable_id ?? '—' }}</td>
                            <td class="px-4 py-3 font-mono text-xs text-[var(--sanmal-text-muted)]">{{ $log->ip_address ?? '—' }}</td>
                        </tr>
                    @empty
                        <x-ui.empty-state
                            dashed
                            colspan="5"
                            :message="__('Belum ada catatan audit.')"
                        />
                    @endforelse
                </tbody>
            </table>
            </div>

            <div class="border-t border-sanmal-border bg-sanmal-surface-card px-4 py-3 dark:border-sanmal-border-dark/60 dark:bg-sanmal-surface-card-dark">
                {{ $logs->links('pagination::tailwind', ['variant' => 'integrated']) }}
            </div>
        </x-ui.card>

        <div class="md:hidden space-y-3">
            @forelse ($logs as $log)
                <x-ui.card padding="p-4" class="transition-all duration-200 hover:-translate-y-0.5">
                    <div class="flex min-w-0 items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-base font-semibold text-[var(--sanmal-text-primary)]">{{ $log->user?->name ?? __('Akun dihapus') }}</p>
                            <p class="mt-0.5 text-xs font-mono text-[var(--sanmal-text-muted)]">{{ \App\Support\DisplayDateTime::dateTime($log->created_at, withSeconds: true) }}</p>
                        </div>
                    </div>

                    <div class="mt-3 min-w-0 rounded-xl bg-sanmal-surface-secondary/70 px-3 py-2.5 dark:bg-sanmal-surface-secondary-dark/60">
                        <p class="text-xs font-semibold uppercase tracking-wider text-[var(--sanmal-text-muted)]">{{ __('Aksi') }}</p>
                        <p class="mt-1 min-w-0 break-all font-mono text-xs leading-relaxed text-[var(--sanmal-text-primary)]">{{ $log->action }}</p>
                    </div>

                    <dl class="mt-3 grid grid-cols-1 gap-3 rounded-xl bg-sanmal-surface-secondary/40 p-3 text-xs dark:bg-sanmal-surface-secondary-dark/30 sm:grid-cols-2">
                        <div class="min-w-0">
                            <dt class="font-medium text-[var(--sanmal-text-muted)]">{{ __('Objek') }}</dt>
                            <dd class="mt-1 break-words font-medium text-[var(--sanmal-text-primary)]">{{ class_basename($log->auditable_type ?? '') }} #{{ $log->auditable_id ?? '—' }}</dd>
                        </div>
                        <div class="min-w-0">
                            <dt class="font-medium text-[var(--sanmal-text-muted)]">{{ __('IP address') }}</dt>
                            <dd class="mt-1 break-all font-mono text-[var(--sanmal-text-primary)]">{{ $log->ip_address ?? '—' }}</dd>
                        </div>
                    </dl>
                </x-ui.card>
            @empty
                <x-ui.empty-state dashed :message="__('Belum ada catatan audit.')" />
            @endforelse

            <div class="pt-2">
                {{ $logs->links('pagination::tailwind', ['variant' => 'minimal']) }}
            </div>
        </div>
    </x-ui.page>
</x-layouts::app>
