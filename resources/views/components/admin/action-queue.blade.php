@props([
    'pendingLeave' => 0,
    'pendingOvertime' => 0,
    'pendingCorrections' => 0,
    'pendingPasswordResets' => 0,
])

<section aria-labelledby="admin-queue-heading" class="min-w-0 xl:h-full">
    <div class="flex h-full min-w-0 flex-col overflow-hidden rounded-xl border border-sanmal-border bg-sanmal-surface-card dark:border-sanmal-border-dark dark:bg-sanmal-surface-card-dark">
        <div class="flex flex-wrap items-center justify-between gap-2.5 border-b border-sanmal-border px-4 py-4 dark:border-sanmal-border-dark sm:px-5">
            <div class="min-w-0">
                <h2 id="admin-queue-heading" class="text-base font-semibold tracking-tight text-[var(--sanmal-text-primary)]">{{ __('Antrean tindakan') }}</h2>
                <p class="mt-0.5 text-xs text-[var(--sanmal-text-muted)]">{{ __('Butuh keputusan') }}</p>
            </div>
            <span
                class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium sanmal-numeric shrink-0"
                x-bind:class="totalPending() > 0
                    ? 'bg-sanmal-warning-surface text-sanmal-warning-text'
                    : 'bg-sanmal-neutral-surface text-[var(--sanmal-text-secondary)]'"
            >
                <span class="size-1.5 rounded-full" x-bind:class="totalPending() > 0 ? 'bg-sanmal-warning' : 'bg-[var(--sanmal-text-muted)]'" aria-hidden="true"></span>
                <span x-text="totalPending() > 0 ? totalPending() + ' {{ __('item aktif') }}' : '{{ __('Semua tertangani') }}'">
                    {{ $pendingLeave + $pendingOvertime + $pendingCorrections + $pendingPasswordResets > 0
                        ? ($pendingLeave + $pendingOvertime + $pendingCorrections + $pendingPasswordResets).' '.__('item aktif')
                        : __('Semua tertangani') }}
                </span>
            </span>
        </div>
        <nav aria-label="{{ __('Antrean tindakan') }}" class="flex-1 divide-y divide-sanmal-border dark:divide-sanmal-border-dark">
            <a
                href="{{ route('admin.pengajuan', ['tab' => 'permohonan', 'status' => 'pending']) }}"
                wire:navigate
                class="group flex min-w-0 items-center gap-3 px-4 py-3.5 transition-colors hover:bg-sanmal-surface-secondary/70 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-[var(--sanmal-focus)] motion-reduce:transition-none sm:px-5"
                x-bind:class="pendingLeave === 0 ? 'opacity-75 hover:opacity-100' : ''"
            >
                <span
                    class="flex size-9 shrink-0 items-center justify-center rounded-lg"
                    x-bind:class="pendingLeave > 0 ? 'bg-sanmal-warning-surface text-sanmal-warning-text' : 'bg-sanmal-surface-secondary text-[var(--sanmal-text-muted)]'"
                >
                    <flux:icon name="document-text" class="size-4.5" aria-hidden="true" />
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block truncate text-sm font-medium text-[var(--sanmal-text-primary)]">{{ __('Permohonan menunggu') }}</span>
                    <span class="block text-xs text-[var(--sanmal-text-muted)]" x-text="pendingLeave > 0 ? '{{ __('Izin & cuti perlu ditinjau') }}' : '{{ __('Tidak ada antrean') }}'">
                        {{ $pendingLeave > 0 ? __('Izin & cuti perlu ditinjau') : __('Tidak ada antrean') }}
                    </span>
                </span>
                <span
                    class="text-lg font-semibold sanmal-numeric"
                    x-bind:class="pendingLeave > 0 ? 'text-sanmal-warning' : 'text-[var(--sanmal-text-muted)]'"
                    x-text="pendingLeave"
                >{{ $pendingLeave }}</span>
                <flux:icon name="chevron-right" class="size-4 shrink-0 text-[var(--sanmal-text-muted)] transition-transform motion-reduce:transition-none group-hover:translate-x-0.5" aria-hidden="true" />
            </a>

            <a
                href="{{ route('admin.pengajuan', ['tab' => 'lembur', 'status' => 'pending']) }}"
                wire:navigate
                class="group flex min-w-0 items-center gap-3 px-4 py-3.5 transition-colors hover:bg-sanmal-surface-secondary/70 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-[var(--sanmal-focus)] motion-reduce:transition-none sm:px-5"
                x-bind:class="pendingOvertime === 0 ? 'opacity-75 hover:opacity-100' : ''"
            >
                <span
                    class="flex size-9 shrink-0 items-center justify-center rounded-lg"
                    x-bind:class="pendingOvertime > 0 ? 'bg-sanmal-warning-surface text-sanmal-warning-text' : 'bg-sanmal-surface-secondary text-[var(--sanmal-text-muted)]'"
                >
                    <flux:icon name="bolt" class="size-4.5" aria-hidden="true" />
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block truncate text-sm font-medium text-[var(--sanmal-text-primary)]">{{ __('Persetujuan lembur menunggu') }}</span>
                    <span class="block text-xs text-[var(--sanmal-text-muted)]" x-text="pendingOvertime > 0 ? '{{ __('Pengajuan lembur menunggu') }}' : '{{ __('Tidak ada antrean') }}'">
                        {{ $pendingOvertime > 0 ? __('Pengajuan lembur menunggu') : __('Tidak ada antrean') }}
                    </span>
                </span>
                <span
                    class="text-lg font-semibold sanmal-numeric"
                    x-bind:class="pendingOvertime > 0 ? 'text-sanmal-warning' : 'text-[var(--sanmal-text-muted)]'"
                    x-text="pendingOvertime"
                >{{ $pendingOvertime }}</span>
                <flux:icon name="chevron-right" class="size-4 shrink-0 text-[var(--sanmal-text-muted)] transition-transform motion-reduce:transition-none group-hover:translate-x-0.5" aria-hidden="true" />
            </a>

            <a
                href="{{ route('admin.pengajuan', ['tab' => 'koreksi-absensi', 'status' => 'pending']) }}"
                wire:navigate
                class="group flex min-w-0 items-center gap-3 px-4 py-3.5 transition-colors hover:bg-sanmal-surface-secondary/70 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-[var(--sanmal-focus)] motion-reduce:transition-none sm:px-5"
                x-bind:class="pendingCorrections === 0 ? 'opacity-75 hover:opacity-100' : ''"
            >
                <span
                    class="flex size-9 shrink-0 items-center justify-center rounded-lg"
                    x-bind:class="pendingCorrections > 0 ? 'bg-sanmal-info-surface text-sanmal-info-text' : 'bg-sanmal-surface-secondary text-[var(--sanmal-text-muted)]'"
                >
                    <flux:icon name="pencil-square" class="size-4.5" aria-hidden="true" />
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block truncate text-sm font-medium text-[var(--sanmal-text-primary)]">{{ __('Koreksi absensi menunggu') }}</span>
                    <span class="block text-xs text-[var(--sanmal-text-muted)]" x-text="pendingCorrections > 0 ? '{{ __('Perubahan jam perlu verifikasi') }}' : '{{ __('Tidak ada antrean') }}'">
                        {{ $pendingCorrections > 0 ? __('Perubahan jam perlu verifikasi') : __('Tidak ada antrean') }}
                    </span>
                </span>
                <span
                    class="text-lg font-semibold sanmal-numeric"
                    x-bind:class="pendingCorrections > 0 ? 'text-sanmal-info-text' : 'text-[var(--sanmal-text-muted)]'"
                    x-text="pendingCorrections"
                >{{ $pendingCorrections }}</span>
                <flux:icon name="chevron-right" class="size-4 shrink-0 text-[var(--sanmal-text-muted)] transition-transform motion-reduce:transition-none group-hover:translate-x-0.5" aria-hidden="true" />
            </a>

            <a
                href="{{ route('admin.pengajuan', ['tab' => 'reset-password', 'status' => 'pending']) }}"
                wire:navigate
                class="group flex min-w-0 items-center gap-3 px-4 py-3.5 transition-colors hover:bg-sanmal-surface-secondary/70 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-[var(--sanmal-focus)] motion-reduce:transition-none sm:px-5"
                x-bind:class="pendingPasswordResets === 0 ? 'opacity-75 hover:opacity-100' : ''"
            >
                <span
                    class="flex size-9 shrink-0 items-center justify-center rounded-lg"
                    x-bind:class="pendingPasswordResets > 0 ? 'bg-sanmal-info-surface text-sanmal-info-text' : 'bg-sanmal-surface-secondary text-[var(--sanmal-text-muted)]'"
                >
                    <flux:icon name="key" class="size-4.5" aria-hidden="true" />
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block truncate text-sm font-medium text-[var(--sanmal-text-primary)]">{{ __('Reset kata sandi menunggu') }}</span>
                    <span class="block text-xs text-[var(--sanmal-text-muted)]" x-text="pendingPasswordResets > 0 ? '{{ __('Permintaan akses akun') }}' : '{{ __('Tidak ada antrean') }}'">
                        {{ $pendingPasswordResets > 0 ? __('Permintaan akses akun') : __('Tidak ada antrean') }}
                    </span>
                </span>
                <span
                    class="text-lg font-semibold sanmal-numeric"
                    x-bind:class="pendingPasswordResets > 0 ? 'text-sanmal-info-text' : 'text-[var(--sanmal-text-muted)]'"
                    x-text="pendingPasswordResets"
                >{{ $pendingPasswordResets }}</span>
                <flux:icon name="chevron-right" class="size-4 shrink-0 text-[var(--sanmal-text-muted)] transition-transform motion-reduce:transition-none group-hover:translate-x-0.5" aria-hidden="true" />
            </a>
        </nav>

        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-sanmal-border bg-sanmal-surface-primary px-4 py-3 text-xs dark:border-sanmal-border-dark dark:bg-sanmal-surface-secondary-dark/60 sm:px-5">
            <span class="text-[var(--sanmal-text-muted)]">{{ __('Semua jenis pengajuan') }}</span>
            <a href="{{ route('admin.pengajuan') }}" wire:navigate class="sanmal-link font-semibold">{{ __('Buka pusat pengajuan') }}</a>
        </div>
    </div>
</section>
