<x-layouts::app :title="__('Pengelolaan Lembur')">
    <x-ui.page gap="4">
        <x-admin.page-header
            :title="__('Pengelolaan lembur')"
            :description="__('Tinjau pengajuan, status konfirmasi foto, dan keputusan lembur pegawai.')"
        />

        <x-admin.flash-message />

        <section aria-label="{{ __('Ringkasan lembur') }}" class="grid grid-cols-2 gap-2 sm:gap-3 md:grid-cols-4">
            <x-ui.metric :label="__('Total Lembur')" :value="number_format($metrics['total'])" icon="clock" tone="brand" />
            <x-ui.metric :label="__('Menunggu')" :value="number_format($metrics['pending_global'])" icon="pause-circle" tone="pending" hint="{{ __('Seluruh antrian, tanpa filter') }}" />
            <x-ui.metric :label="__('Disetujui')" :value="number_format($metrics['approved'])" icon="check-circle" tone="success" />
            <x-ui.metric :label="__('Ditolak')" :value="number_format($metrics['rejected'])" icon="x-circle" tone="danger" />
        </section>

        <x-admin.filter-panel :collapsible="true" padding="p-4 md:p-5">
            <h2 class="mb-3 text-sm font-semibold text-[var(--sanmal-text-primary)]">{{ __('Filter cepat status persetujuan') }}</h2>

            <form
                method="GET"
                action="{{ route('admin.overtime-requests.index', ($filters['status'] ?? '') !== '' ? ['status' => $filters['status']] : []) }}"
                class="mt-4 flex flex-wrap items-end gap-3 border-t border-sanmal-border pt-4 dark:border-sanmal-border-dark"
            >
                <x-ui.date-picker
                    mode="range"
                    name="from"
                    end-name="to"
                    :label="__('Rentang tanggal sesi')"
                    :value="$filters['from'] ?? ''"
                    :end-value="$filters['to'] ?? ''"
                />
                <div class="flex flex-wrap gap-2">
                    <x-ui.button type="submit" variant="outline" size="sm">{{ __('Terapkan') }}</x-ui.button>
                    <x-ui.button href="{{ route('admin.overtime-requests.index') }}" variant="ghost" size="sm">{{ __('Reset') }}</x-ui.button>
                </div>
            </form>

            <div class="mt-4 flex flex-wrap items-center gap-2" role="group" aria-label="{{ __('Filter cepat status persetujuan') }}">
                @php
                $statusPills = [
                    '' => __('Semua'),
                    'pending' => __('Menunggu'),
                    'approved' => __('Disetujui'),
                    'rejected' => __('Ditolak'),
                ];
                @endphp
                @foreach ($statusPills as $statusValue => $statusLabel)
                @php
                    $isActive = request('status', '') === $statusValue;
                    $pillParams = array_merge(request()->except('page'), ['status' => $statusValue]);
                    if ($statusValue === '') {
                        unset($pillParams['status']);
                    }
                    $pillToneClass = match ((string) $statusValue) {
                        'pending' => '!bg-sanmal-brand-yellow/25 !border-sanmal-brand-yellow !text-sanmal-text-primary dark:!bg-sanmal-brand-yellow/35 dark:!border-[var(--sanmal-warning-text)] dark:!text-white',
                        'approved' => '!bg-sanmal-success/25 !border-sanmal-success !text-sanmal-text-primary dark:!bg-sanmal-success/35 dark:!border-[var(--sanmal-success-text)] dark:!text-white',
                        'rejected' => '!bg-sanmal-danger/25 !border-sanmal-danger !text-sanmal-text-primary dark:!bg-sanmal-danger/35 dark:!border-[var(--sanmal-danger-text)] dark:!text-white',
                        default => '!bg-sanmal-brand-blue/15 !border-sanmal-brand-blue !text-sanmal-text-primary dark:!bg-sanmal-brand-blue/35 dark:!border-[var(--sanmal-brand-blue-light)] dark:!text-white',
                    };
                @endphp
                <x-ui.button
                    href="{{ route('admin.overtime-requests.index', $pillParams) }}"
                    variant="ghost"
                    size="sm"
                    :aria-current="$isActive ? 'page' : null"
                    :class="$isActive
                        ? '!h-10 !rounded-full !px-3.5 !py-2 !text-[13px] !font-semibold !shadow-xs '.$pillToneClass
                        : '!h-10 !rounded-full !px-3.5 !py-2 !text-[13px] !font-medium !shadow-xs !bg-sanmal-surface-card !text-sanmal-text-secondary hover:!border-sanmal-brand-blue hover:!text-sanmal-text-primary'"
                >
                    @if ($statusValue === 'pending')
                        <span class="size-1.5 rounded-full bg-[var(--sanmal-brand-yellow-deep)] dark:bg-[var(--sanmal-warning-text)]"></span>
                    @elseif ($statusValue === 'approved')
                        <span class="size-1.5 rounded-full bg-sanmal-success dark:bg-[var(--sanmal-success-text)]"></span>
                    @elseif ($statusValue === 'rejected')
                        <span class="size-1.5 rounded-full bg-sanmal-danger dark:bg-[var(--sanmal-danger-text)]"></span>
                    @endif
                    <span>{{ $statusLabel }}</span>
                </x-ui.button>
                @endforeach
            </div>
        </x-admin.filter-panel>

        <div class="space-y-3 md:hidden">
            @forelse ($requests as $request)
                <x-ui.card padding="p-4" class="transition-all duration-200 hover:-translate-y-0.5">
                    <article class="space-y-3">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <h2 class="break-words text-base font-semibold text-[var(--sanmal-text-primary)]">{{ $request->employee->user->name }}</h2>
                                <p class="mt-0.5 text-sm sanmal-numeric text-[var(--sanmal-text-secondary)]">{{ $request->scheduledStartLocal()->format('d M Y, H:i') }}</p>
                            </div>
                            <x-ui.badge :color="$request->approval_status->badgeColor()" :data-status-token="$request->approval_status->presentationToken()">{{ $request->approval_status->label() }}</x-ui.badge>
                        </div>
                        <p class="text-sm leading-relaxed text-[var(--sanmal-text-secondary)]">{{ Str::limit($request->reason ?? 'Alasan tidak dicantumkan', 110) }}</p>
                        <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-sanmal-surface-secondary/50 p-2.5 dark:bg-sanmal-surface-secondary-dark/40">
                            <x-ui.badge :color="$request->state->badgeColor()" :data-status-token="$request->state->presentationToken()">{{ $request->state->label() }}</x-ui.badge>
                            <x-ui.button href="{{ route('admin.overtime-requests.show', $request) }}" size="sm" variant="outline">
                                {{ __('Tinjau') }}
                            </x-ui.button>
                        </div>
                    </article>
                </x-ui.card>
            @empty
                <x-ui.empty-state :message="__('Tidak ada pengajuan lembur yang cocok.')" />
            @endforelse
        </div>

        <x-ui.card padding="p-0" class="hidden overflow-hidden md:block">
            <div class="overflow-x-auto" role="region" aria-label="{{ __('Daftar pengajuan lembur; geser horizontal untuk melihat seluruh kolom') }}" tabindex="0">
                <table class="sanmal-table w-full min-w-[52rem] text-left text-sm">
                    <thead class="bg-sanmal-surface-secondary text-xs font-semibold text-[var(--sanmal-text-secondary)]">
                        <tr>
                            <th scope="col" class="px-3 py-2">{{ __('Pegawai') }}</th>
                            <th scope="col" class="px-3 py-2">{{ __('Jadwal mulai') }}</th>
                            <th scope="col" class="px-3 py-2">{{ __('Alasan') }}</th>
                            <th scope="col" class="px-3 py-2">{{ __('Persetujuan') }}</th>
                            <th scope="col" class="px-3 py-2">{{ __('Status operasional') }}</th>
                            <th scope="col" class="px-3 py-2 text-right">{{ __('Aksi') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-sanmal-border/60 dark:divide-sanmal-border-dark/40">
                        @forelse ($requests as $request)
                            <tr class="transition-colors hover:bg-sanmal-surface-secondary/40">
                                <td class="px-3 py-2 font-medium text-[var(--sanmal-text-primary)]">{{ $request->employee->user->name }}</td>
                                <td class="whitespace-nowrap px-3 py-2 sanmal-numeric text-xs text-[var(--sanmal-text-secondary)]">{{ $request->scheduledStartLocal()->format('d M Y, H:i') }}</td>
                                <td class="max-w-sm px-3 py-2 text-[var(--sanmal-text-secondary)]">{{ Str::limit($request->reason ?? 'Alasan tidak dicantumkan', 110) }}</td>
                                <td class="whitespace-nowrap px-3 py-2"><x-ui.badge :color="$request->approval_status->badgeColor()">{{ $request->approval_status->label() }}</x-ui.badge></td>
                                <td class="whitespace-nowrap px-3 py-2"><x-ui.badge :color="$request->state->badgeColor()">{{ $request->state->label() }}</x-ui.badge></td>
                                <td class="whitespace-nowrap px-3 py-2 text-right">
                                    <x-ui.button href="{{ route('admin.overtime-requests.show', $request) }}" size="sm" variant="outline">{{ __('Tinjau') }}</x-ui.button>
                                </td>
                            </tr>
                        @empty
                            <x-ui.empty-state dashed :colspan="6" :message="__('Tidak ada pengajuan lembur yang cocok.')" />
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-ui.card>
        {{ $requests->links() }}
    </x-ui.page>
</x-layouts::app>
