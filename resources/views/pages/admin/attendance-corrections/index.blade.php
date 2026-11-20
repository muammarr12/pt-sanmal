<x-layouts::app :title="__('Koreksi Absensi')">
    <x-ui.page gap="4">
        <x-admin.page-header
            :title="__('Pengelolaan Koreksi Absensi')"
            :description="__('Tinjau permohonan perubahan catatan clock-in atau clock-out.')"
        />

        <x-admin.flash-message />

        <x-admin.filter-panel padding="p-4 md:p-5">
            <h2 class="mb-3 text-sm font-semibold text-[var(--sanmal-text-primary)]">{{ __('Filter cepat status') }}</h2>
            <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="{{ __('Filter cepat status') }}">
            @php
                $statusPills = [
                    '' => __('Semua'),
                    'pending' => __('Menunggu'),
                    'approved' => __('Disetujui'),
                    'rejected' => __('Ditolak'),
                    'cancelled' => __('Dibatalkan'),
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
                    href="{{ route('admin.attendance-corrections.index', $pillParams) }}"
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

        <x-ui.card padding="p-0" class="overflow-hidden">
            <div class="divide-y divide-sanmal-border/60 dark:divide-sanmal-border-dark/40">
                @forelse ($corrections as $correction)
                    <a href="{{ route('admin.attendance-corrections.show', $correction) }}" class="flex flex-wrap items-center justify-between gap-3 p-4 transition-colors hover:bg-sanmal-surface-secondary/40 sm:p-5">
                        <div class="space-y-1">
                            <p class="font-semibold text-[var(--sanmal-text-primary)]">{{ $correction->employee->user->name }}</p>
                            <p class="text-sm text-[var(--sanmal-text-secondary)]">
                                {{ $correction->attendance_date->format('d M Y') }} ·
                                <span class="font-medium text-[var(--sanmal-text-primary)]">{{ str_replace('_', ' ', $correction->requested_type) }}</span> ·
                                <span class="sanmal-numeric text-xs text-[var(--sanmal-text-muted)]">{{ $correction->requested_recorded_at->format('H:i') }}</span>
                            </p>
                        </div>
                        <div class="flex items-center gap-2.5">
                            <span class="inline-flex items-center rounded-lg bg-sanmal-surface-secondary px-3 py-1 text-xs font-semibold text-[var(--sanmal-text-secondary)] transition-colors hover:bg-sanmal-surface-secondary/80 dark:bg-sanmal-surface-secondary-dark">{{ __('Tinjau') }}</span>
                            <x-ui.badge :color="match($correction->status) { 'pending' => 'warning', 'approved' => 'success', 'rejected' => 'danger', 'cancelled' => 'neutral', default => 'neutral' }">
                                {{ match($correction->status) { 'pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'cancelled' => 'Dibatalkan', default => ucfirst($correction->status) } }}
                            </x-ui.badge>
                        </div>
                    </a>
                @empty
                    <x-admin.empty-state
                        dashed
                        :message="__('Tidak ada permohonan koreksi.')"
                    />
                @endforelse
            </div>

            <div class="border-t border-sanmal-border bg-sanmal-surface-card px-4 py-3 dark:border-sanmal-border-dark/60 dark:bg-sanmal-surface-card-dark">
                {{ $corrections->links('pagination::tailwind', ['variant' => 'integrated']) }}
            </div>
        </x-ui.card>
    </x-ui.page>
</x-layouts::app>
