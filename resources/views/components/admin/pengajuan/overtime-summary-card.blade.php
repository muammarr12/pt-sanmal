@props([
    'overtimeRequest',
    'hasFinalTimes',
    'finalMinutes' => null,
    'finalRangeLabel' => null,
    'isCancelled' => false,
    'isPhotoExceptionWithoutTimes' => false,
])

{{-- Single summary card: Waktu Lembur Tercatat di Rekap --}}
<x-ui.card padding="p-5 sm:p-6" class="space-y-4">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 class="font-semibold text-[var(--sanmal-text-primary)]">{{ __('Waktu Lembur Tercatat di Rekap') }}</h2>
            <p class="mt-1 text-xs leading-relaxed text-[var(--sanmal-text-muted)]">
                {{ __('Nilai pada kartu ini menjadi dasar rekap kehadiran bulanan dan ekspor Excel.') }}
            </p>
        </div>

        @if ($overtimeRequest->finalization_source)
            <x-ui.badge color="info" size="sm" icon="clock">
                {{ $overtimeRequest->finalization_source->label() }}
            </x-ui.badge>
        @endif
    </div>

    @if ($hasFinalTimes && $finalMinutes !== null)
        <dl class="grid gap-4 sm:grid-cols-3 sm:gap-5">
            <x-ui.metadata-item :label="__('Rentang waktu tercatat')" value-class="mt-1 font-semibold sanmal-numeric text-[var(--sanmal-text-primary)]">
                {{ $finalRangeLabel }}
            </x-ui.metadata-item>

            <x-ui.metadata-item :label="__('Durasi tercatat')" value-class="mt-1 font-semibold sanmal-numeric text-[var(--sanmal-text-primary)]">
                {{ intdiv($finalMinutes, 60) }}j {{ $finalMinutes % 60 }}m
            </x-ui.metadata-item>

            <x-ui.metadata-item :label="__('Sumber pencatatan')" value-class="mt-1 font-medium text-[var(--sanmal-text-primary)]">
                {{ $overtimeRequest->finalization_source?->label() ?? '—' }}
                @if ($overtimeRequest->finalized_at)
                    <span class="block text-xs font-normal text-[var(--sanmal-text-muted)]">
                        {{ $overtimeRequest->finalizedBy?->name ? __('Oleh :name', ['name' => $overtimeRequest->finalizedBy->name]) : __('Otomatis saat absen pulang') }}
                    </span>
                @endif
            </x-ui.metadata-item>
        </dl>

        @if (filled($overtimeRequest->finalization_reason))
            <div class="space-y-1 rounded-lg bg-sanmal-surface-secondary/60 p-3.5 dark:bg-sanmal-surface-secondary-dark/50">
                <p class="text-xs font-semibold uppercase tracking-wider text-[var(--sanmal-text-muted)]">{{ __('Catatan penyesuaian jam') }}</p>
                <p class="whitespace-pre-line text-sm leading-relaxed text-[var(--sanmal-text-secondary)]">{{ $overtimeRequest->finalization_reason }}</p>
            </div>
        @endif
    @elseif ($isCancelled)
        <p class="rounded-lg bg-sanmal-surface-secondary/60 p-3.5 text-sm text-[var(--sanmal-text-secondary)] dark:bg-sanmal-surface-secondary-dark/50">
            {{ __('Pengajuan lembur ini telah dibatalkan sehingga tidak tercatat dalam rekap maupun ekspor Excel.') }}
        </p>
    @elseif ($isPhotoExceptionWithoutTimes)
        <p class="rounded-lg bg-sanmal-warning-surface/50 p-3.5 text-sm text-sanmal-warning-text dark:bg-sanmal-warning-surface/20">
            {{ __('Rentang waktu lembur belum tercatat karena pegawai mendapat pengecualian foto mulai. Tetapkan rentang waktu melalui Koreksi jam lembur.') }}
        </p>
    @else
        <p class="rounded-lg bg-sanmal-surface-secondary/60 p-3.5 text-sm text-[var(--sanmal-text-secondary)] dark:bg-sanmal-surface-secondary-dark/50">
            {{ __('Belum tersedia — waktu lembur akan tercatat otomatis saat pegawai melakukan absen pulang.') }}
        </p>
    @endif
</x-ui.card>
