<x-layouts::app :title="__('Audit Log')">
    <x-ui.page gap="4">
        <x-admin.page-header
            :title="__('Audit Log')"
            :description="__('Riwayat tindakan administratif. Catatan audit bersifat hanya-baca.')"
        />

        <x-admin.flash-message />

        @php
            $activeFilterCount = (int) request()->filled('action') + (int) request()->filled('from') + (int) request()->filled('to');
            $activeFilterSummary = $activeFilterCount.' aktif';
        @endphp

        <x-admin.filter-panel :collapsible="true" title="Filter audit log" :summary="$activeFilterSummary">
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
                        class="w-full min-w-0"
                    />
                </div>
                <x-ui.button type="submit" variant="outline" class="w-full md:col-span-2 xl:col-span-1 xl:w-auto">
                    {{ __('Filter') }}
                </x-ui.button>
            </form>
        </x-admin.filter-panel>

        <x-ui.card padding="p-0" class="overflow-hidden hidden md:block">
            <div
                role="region"
                aria-label="{{ __('Daftar catatan audit') }}"
                tabindex="0"
                class="overflow-x-auto"
            >
            <table class="w-full min-w-[48rem] text-sm">
                <thead class="bg-sanmal-surface-secondary text-left text-[var(--sanmal-text-muted)]">
                    <tr>
                        <th scope="col" class="px-3 py-2">{{ __('Waktu') }}</th>
                        <th scope="col" class="px-3 py-2">{{ __('Pelaku') }}</th>
                        <th scope="col" class="px-3 py-2">{{ __('Aksi') }}</th>
                        <th scope="col" class="px-3 py-2">{{ __('Objek') }}</th>
                        <th scope="col" class="px-3 py-2">{{ __('IP') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-sanmal-border">
                    @forelse ($logs as $log)
                        <tr>
                            <td class="whitespace-nowrap px-3 py-2">{{ $log->created_at?->format('d M Y H:i:s') }}</td>
                            <td class="px-3 py-2">{{ $log->user?->name ?? __('Akun dihapus') }}</td>
                            <td class="px-3 py-2 font-mono text-xs">{{ $log->action }}</td>
                            <td class="px-3 py-2">{{ class_basename($log->auditable_type ?? '') }} #{{ $log->auditable_id ?? '—' }}</td>
                            <td class="px-3 py-2">{{ $log->ip_address ?? '—' }}</td>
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
        </x-ui.card>

        <div class="md:hidden space-y-3">
            @forelse ($logs as $log)
                <x-ui.card padding="p-3">
                    <div class="flex min-w-0 items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-[var(--sanmal-text-primary)]">{{ $log->user?->name ?? __('Akun dihapus') }}</p>
                            <p class="mt-1 text-xs sanmal-numeric text-[var(--sanmal-text-muted)]">{{ $log->created_at?->format('d M Y H:i:s') }}</p>
                        </div>
                    </div>

                    <div class="mt-3 min-w-0 rounded-md bg-sanmal-surface-secondary px-3 py-2">
                        <p class="text-[11px] font-medium uppercase tracking-wide text-[var(--sanmal-text-muted)]">{{ __('Aksi') }}</p>
                        <p class="mt-1 min-w-0 break-all font-mono text-xs leading-relaxed text-[var(--sanmal-text-primary)]">{{ $log->action }}</p>
                    </div>

                    <dl class="mt-3 grid grid-cols-1 gap-3 text-xs sm:grid-cols-2">
                        <div class="min-w-0">
                            <dt class="font-medium text-[var(--sanmal-text-muted)]">{{ __('Objek') }}</dt>
                            <dd class="mt-1 break-words text-[var(--sanmal-text-primary)]">{{ class_basename($log->auditable_type ?? '') }} #{{ $log->auditable_id ?? '—' }}</dd>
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
        </div>

        {{ $logs->links() }}
    </x-ui.page>
</x-layouts::app>
