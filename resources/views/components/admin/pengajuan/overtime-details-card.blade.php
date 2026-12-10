@props([
    'overtimeRequest',
    'tz',
    'tzAbbr',
])

{{-- Detail Rincian Lembur --}}
<x-ui.card padding="p-5 sm:p-6" class="space-y-5">
    <h2 class="font-semibold text-[var(--sanmal-text-primary)]">{{ __('Rincian lembur') }}</h2>

    <dl class="grid gap-4 sm:grid-cols-2 sm:gap-5">
        <x-ui.metadata-item :label="__('Waktu mulai terjadwal')" value-class="mt-1 font-medium sanmal-numeric">
            {{ $overtimeRequest->scheduledStartLocal()->setTimezone($tz)->locale('id')->translatedFormat('d M Y, H:i') }} {{ $tzAbbr }}
        </x-ui.metadata-item>

        <x-ui.metadata-item :label="__('Waktu aktual mulai')" value-class="mt-1 font-medium sanmal-numeric">
            {{ $overtimeRequest->startRecord ? $overtimeRequest->startRecord->effectiveRecordedAt()->copy()->setTimezone($tz)->locale('id')->translatedFormat('d M Y, H:i').' '.$tzAbbr : '—' }}
        </x-ui.metadata-item>

        <x-ui.metadata-item :label="__('Waktu foto konfirmasi')" value-class="mt-1 font-medium sanmal-numeric">
            {{ $overtimeRequest->photo_confirmed_at ? $overtimeRequest->photo_confirmed_at->copy()->setTimezone($tz)->locale('id')->translatedFormat('d M Y, H:i').' '.$tzAbbr : '—' }}
        </x-ui.metadata-item>

        <x-ui.metadata-item :label="__('Clock-in terkait')" value-class="mt-1 font-medium sanmal-numeric">
            {{ $overtimeRequest->clockInRecord ? $overtimeRequest->clockInRecord->effectiveRecordedAt()->copy()->setTimezone($tz)->locale('id')->translatedFormat('d M Y, H:i').' '.$tzAbbr : '—' }}
        </x-ui.metadata-item>

        <x-ui.metadata-item :label="__('Clock-out terkait')" value-class="mt-1 font-medium sanmal-numeric">
            {{ $overtimeRequest->clockOutRecord ? $overtimeRequest->clockOutRecord->effectiveRecordedAt()->copy()->setTimezone($tz)->locale('id')->translatedFormat('d M Y, H:i').' '.$tzAbbr : '—' }}
        </x-ui.metadata-item>

        @if ($overtimeRequest->decided_at)
            <x-ui.metadata-item :label="__('Keputusan admin')" value-class="mt-1 font-medium sanmal-numeric">
                {{ $overtimeRequest->decidedBy?->name ?? __('Admin') }} · {{ $overtimeRequest->decided_at->copy()->setTimezone($tz)->locale('id')->translatedFormat('d M Y, H:i').' '.$tzAbbr }}
            </x-ui.metadata-item>
        @endif
    </dl>

    @if (filled($overtimeRequest->reason))
        <div class="space-y-1.5 rounded-lg bg-sanmal-surface-secondary/60 p-4 dark:bg-sanmal-surface-secondary-dark/50">
            <p class="text-xs font-semibold uppercase tracking-wider text-[var(--sanmal-text-muted)]">{{ __('Alasan') }}</p>
            <p class="whitespace-pre-line text-sm leading-relaxed text-[var(--sanmal-text-primary)]">{{ $overtimeRequest->reason }}</p>
        </div>
    @endif

    @if ($overtimeRequest->decision_note)
        <div class="space-y-1.5 rounded-lg bg-sanmal-surface-secondary/60 p-4 dark:bg-sanmal-surface-secondary-dark/50">
            <p class="text-xs font-semibold uppercase tracking-wider text-[var(--sanmal-text-muted)]">{{ __('Catatan keputusan') }}</p>
            <p class="whitespace-pre-line text-sm leading-relaxed text-[var(--sanmal-text-secondary)]">{{ $overtimeRequest->decision_note }}</p>
        </div>
    @endif

    @if ($overtimeRequest->photo_exception_reason)
        <div class="space-y-1.5 rounded-lg bg-sanmal-warning-surface/50 p-4 dark:bg-sanmal-warning-surface/20">
            <p class="text-xs font-semibold uppercase tracking-wider text-sanmal-warning-text">{{ __('Pengecualian foto tercatat') }}</p>
            <p class="whitespace-pre-line text-sm leading-relaxed text-sanmal-warning-text">{{ $overtimeRequest->photo_exception_reason }}</p>
        </div>
    @endif

    @if ($overtimeRequest->startRecord?->selfie_path)
        <div class="space-y-2 pt-1">
            <h3 class="text-sm font-medium text-[var(--sanmal-text-primary)]">{{ __('Foto mulai lembur') }}</h3>

            <x-ui.button
                href="{{ route('admin.attendance.selfie', $overtimeRequest->startRecord) }}"
                target="_blank"
                rel="noopener noreferrer"
                variant="outline"
                icon="photo"
                class="w-full sm:w-auto"
            >
                {{ __('Lihat foto tersimpan') }}
            </x-ui.button>

            <p class="text-sm text-[var(--sanmal-text-muted)]">
                {{ $overtimeRequest->startRecord->address_snapshot ?? __('Alamat tidak tersedia') }}
            </p>
        </div>
    @endif
</x-ui.card>
