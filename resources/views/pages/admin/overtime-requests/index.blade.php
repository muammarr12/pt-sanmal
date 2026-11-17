<x-layouts::app :title="__('Pengelolaan Lembur')">
    <x-ui.page gap="4">
        <x-admin.page-header
            :title="__('Pengelolaan lembur')"
            :description="__('Tinjau pengajuan, status konfirmasi foto, dan keputusan lembur pegawai.')"
        />

        <x-admin.flash-message />

        <x-admin.filter-panel padding="p-4 md:p-5">
            <h2 class="mb-3 text-sm font-semibold text-[var(--sanmal-text-primary)]">{{ __('Filter cepat status persetujuan') }}</h2>
            <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="{{ __('Filter cepat status persetujuan') }}">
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
                @endphp
                <x-ui.button
                    href="{{ route('admin.overtime-requests.index', $pillParams) }}"
                    variant="ghost"
                    size="sm"
                    :aria-current="$isActive ? 'page' : null"
                    :class="$isActive
                        ? '!h-auto !min-h-11 !rounded-full !px-3 !py-1.5 !text-xs !font-medium !shadow-xs !bg-sanmal-brand-blue !text-sanmal-brand-blue-foreground'
                        : '!h-auto !min-h-11 !rounded-full !px-3 !py-1.5 !text-xs !font-medium !shadow-xs !bg-sanmal-surface-card !text-sanmal-text-secondary hover:!bg-sanmal-surface-secondary hover:!text-sanmal-text-primary'"
                >
                    @if ($statusValue === 'pending')
                        <span class="size-1.5 rounded-full {{ $isActive ? 'bg-sanmal-brand-blue-foreground ' : 'bg-sanmal-warning' }}"></span>
                    @elseif ($statusValue === 'approved')
                        <span class="size-1.5 rounded-full {{ $isActive ? 'bg-sanmal-brand-blue-foreground ' : 'bg-sanmal-success' }}"></span>
                    @elseif ($statusValue === 'rejected')
                        <span class="size-1.5 rounded-full {{ $isActive ? 'bg-sanmal-brand-blue-foreground ' : 'bg-sanmal-danger' }}"></span>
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
