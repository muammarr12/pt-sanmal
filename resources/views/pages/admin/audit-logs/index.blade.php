<x-layouts::app :title="__('Audit Log')">
    <x-ui.page gap="4">
        <x-admin.page-header
            :title="__('Audit Log')"
            :description="__('Riwayat tindakan administratif. Catatan audit bersifat hanya-baca.')"
        />

        <x-admin.flash-message />

        <x-admin.filter-panel collapsible>
            <form method="GET" class="flex flex-wrap items-end gap-3">
                <x-ui.input
                    name="action"
                    :label="__('Aksi')"
                    :value="request('action')"
                    placeholder="leave.approved"
                />
                <x-ui.input
                    type="date"
                    name="from"
                    :label="__('Dari tanggal')"
                    :value="request('from')"
                />
                <x-ui.input
                    type="date"
                    name="to"
                    :label="__('Sampai tanggal')"
                    :value="request('to')"
                />
                <x-ui.button type="submit" variant="outline">
                    {{ __('Filter') }}
                </x-ui.button>
            </form>
        </x-admin.filter-panel>

        <x-ui.card padding="p-0" class="overflow-hidden">
            <div
                role="region"
                aria-label="{{ __('Daftar catatan audit') }}"
                tabindex="0"
                class="overflow-x-auto"
            >
            <table class="w-full min-w-[48rem] text-sm">
                <thead class="bg-sanmal-surface-secondary text-left text-[var(--sanmal-text-muted)] ">
                    <tr>
                        <th scope="col" class="px-3 py-2">{{ __('Waktu') }}</th>
                        <th scope="col" class="px-3 py-2">{{ __('Pelaku') }}</th>
                        <th scope="col" class="px-3 py-2">{{ __('Aksi') }}</th>
                        <th scope="col" class="px-3 py-2">{{ __('Objek') }}</th>
                        <th scope="col" class="px-3 py-2">{{ __('IP') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-sanmal-border ">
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
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-sm font-medium text-[var(--sanmal-text-primary)]">{{ $log->user?->name ?? __('Akun dihapus') }}</p>
                            <p class="mt-0.5 text-xs font-mono tabular-nums text-[var(--sanmal-text-muted)]">{{ $log->created_at?->format('d M Y H:i:s') }}</p>
                            <p class="mt-1 text-xs text-[var(--sanmal-text-muted)]">{{ class_basename($log->auditable_type ?? '') }} #{{ $log->auditable_id ?? '—' }}</p>
                        </div>
                        <x-ui.badge class="shrink-0">{{ $log->action }}</x-ui.badge>
                    </div>
                    <p class="mt-1 text-xs text-[var(--sanmal-text-secondary)] whitespace-nowrap">{{ $log->ip_address ?? '—' }}</p>
                </x-ui.card>
            @empty
                <x-ui.empty-state dashed :message="__('Belum ada catatan audit.')" />
            @endforelse
        </div>

        {{ $logs->links() }}
    </x-ui.page>
</x-layouts::app>
