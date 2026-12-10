@php
    use App\Enums\AppTimezone;
    use App\Enums\OvertimeApprovalStatus;
    use App\Enums\OvertimeState;

    $tz = $overtimeRequest->timezone ?: (string) config('sanmal.reporting_timezone', AppTimezone::Wita->value);
    $tzAbbr = AppTimezone::abbreviationFor($tz);

    $hasFinalTimes = $overtimeRequest->final_start_at !== null
        && $overtimeRequest->final_end_at !== null
        && $overtimeRequest->final_end_at->gt($overtimeRequest->final_start_at);

    $finalStartLocal = $hasFinalTimes ? $overtimeRequest->final_start_at->copy()->setTimezone($tz) : null;
    $finalEndLocal = $hasFinalTimes ? $overtimeRequest->final_end_at->copy()->setTimezone($tz) : null;
    $finalMinutes = $hasFinalTimes ? (int) $overtimeRequest->final_start_at->diffInMinutes($overtimeRequest->final_end_at) : null;

    $finalRangeLabel = null;
    if ($finalStartLocal && $finalEndLocal) {
        $sameLocalDay = $finalStartLocal->toDateString() === $finalEndLocal->toDateString();
        $finalRangeLabel = $sameLocalDay
            ? $finalStartLocal->locale('id')->translatedFormat('d M Y, H:i').' – '.$finalEndLocal->locale('id')->translatedFormat('H:i').' '.$tzAbbr
            : $finalStartLocal->locale('id')->translatedFormat('d M Y, H:i').' – '.$finalEndLocal->locale('id')->translatedFormat('d M Y, H:i').' '.$tzAbbr;
    }

    $isOwnOvertime = $overtimeRequest->employee?->user_id === auth()->id();
    $isCancelled = $overtimeRequest->state === OvertimeState::Cancelled;
    $isRejected = $overtimeRequest->approval_status === OvertimeApprovalStatus::Rejected;
    $isApproved = $overtimeRequest->approval_status === OvertimeApprovalStatus::Approved;
    $isPending = $overtimeRequest->approval_status === OvertimeApprovalStatus::Pending && ! $isCancelled;

    $isPhotoExceptionWithoutTimes = $overtimeRequest->clock_out_record_id !== null && ! $hasFinalTimes;
    $canApprove = $isPending && ! $isPhotoExceptionWithoutTimes;
    $canReject = $isPending;
    $canConfirmActual = $isApproved && $overtimeRequest->state === OvertimeState::NeedsReview && $hasFinalTimes;
    $canManualCorrect = $overtimeRequest->clock_out_record_id !== null && ! $isCancelled && ! $isRejected;
    $canAllowPhotoException = in_array($overtimeRequest->state, [OvertimeState::Scheduled, OvertimeState::AwaitingPhoto], true)
        && $overtimeRequest->start_record_id === null
        && ! $isRejected;

    $hasAnyAction = ! $isOwnOvertime && ($canApprove || $canReject || $canConfirmActual || $canManualCorrect || $canAllowPhotoException);

    $defaultStartLocal = (string) old(
        'final_start_local',
        ($overtimeRequest->final_start_at ?? $overtimeRequest->startRecord?->effectiveRecordedAt())
            ?->copy()
            ->setTimezone($tz)
            ->format('Y-m-d\TH:i') ?? '',
    );
    $defaultEndLocal = (string) old(
        'final_end_local',
        ($overtimeRequest->final_end_at ?? $overtimeRequest->clockOutRecord?->effectiveRecordedAt())
            ?->copy()
            ->setTimezone($tz)
            ->format('Y-m-d\TH:i') ?? '',
    );
    $defaultReason = (string) old('finalization_reason', $overtimeRequest->finalization_reason ?? '');
    $beforeRangeText = $finalRangeLabel ?? __('Belum tercatat');
    $beforeDurationText = $finalMinutes !== null ? intdiv($finalMinutes, 60).'j '.($finalMinutes % 60).'m' : '—';
    $beforeSourceText = $overtimeRequest->finalization_source?->label() ?? '—';
@endphp

<x-layouts::app :title="__('Detail Pengajuan Lembur')">
    <x-ui.page gap="6">
        <x-ui.page-header
            :title="__('Detail pengajuan lembur')"
            :description="$overtimeRequest->employee?->user?->name ?? 'Pegawai #'.$overtimeRequest->employee_id"
        >
            <x-ui.status-badge :status="$overtimeRequest->approval_status" />

            <x-ui.status-badge :status="$overtimeRequest->state" />

            <x-ui.button
                href="{{ route('admin.pengajuan', ['tab' => 'lembur']) }}"
                variant="outline"
                icon="arrow-left"
            >
                {{ __('Kembali') }}
            </x-ui.button>
        </x-ui.page-header>

        <x-admin.shared.flash-message />

        <x-admin.pengajuan.overtime-summary-card
            :overtime-request="$overtimeRequest"
            :has-final-times="$hasFinalTimes"
            :final-minutes="$finalMinutes"
            :final-range-label="$finalRangeLabel"
            :is-cancelled="$isCancelled"
            :is-photo-exception-without-times="$isPhotoExceptionWithoutTimes"
        />

        <x-admin.pengajuan.overtime-details-card
            :overtime-request="$overtimeRequest"
            :tz="$tz"
            :tz-abbr="$tzAbbr"
        />

        {{-- Panel Aksi Admin --}}
        <x-ui.card padding="p-5 sm:p-6" class="space-y-4">
            <div>
                <h2 class="font-semibold text-[var(--sanmal-text-primary)]">{{ __('Aksi Admin') }}</h2>
                <p class="mt-1 text-sm leading-relaxed text-[var(--sanmal-text-secondary)]">
                    {{ __('Tentukan persetujuan, konfirmasi durasi aktual, atau sesuaikan rentang jam lembur jika diperlukan.') }}
                </p>
            </div>

            @if ($isOwnOvertime)
                <p class="rounded-lg bg-sanmal-surface-secondary/60 p-3.5 text-sm text-[var(--sanmal-text-secondary)] dark:bg-sanmal-surface-secondary-dark/50">
                    {{ __('Anda tidak dapat memproses atau mengoreksi pengajuan lembur milik sendiri.') }}
                </p>
            @elseif (! $hasAnyAction)
                <p class="rounded-lg bg-sanmal-surface-secondary/60 p-3.5 text-sm text-[var(--sanmal-text-secondary)] dark:bg-sanmal-surface-secondary-dark/50">
                    @if ($isRejected)
                        {{ __('Pengajuan lembur ini sudah ditolak sehingga tidak ada tindakan lanjutan yang dapat dilakukan.') }}
                    @elseif ($isCancelled)
                        {{ __('Pengajuan lembur ini telah dibatalkan oleh pegawai.') }}
                    @else
                        {{ __('Belum ada tindakan lanjutan yang tersedia untuk status lembur saat ini.') }}
                    @endif
                </p>
            @else
                @if ($isPending && $isPhotoExceptionWithoutTimes)
                    <div class="rounded-lg bg-sanmal-warning-surface/50 p-3.5 text-sm text-sanmal-warning-text dark:bg-sanmal-warning-surface/20">
                        {{ __('Lembur tanpa foto yang telah selesai belum memiliki rentang waktu tercatat. Gunakan "Koreksi jam lembur" untuk mengisi jam lembur sekaligus menyelesaikannya, atau tolak pengajuan dengan alasan.') }}
                    </div>
                @endif

                <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center">
                    @if ($canApprove)
                        <flux:modal.trigger name="approve-overtime-modal">
                            <x-ui.button type="button" variant="primary" icon="check-circle" class="w-full sm:w-auto">
                                {{ __('Setujui') }}
                            </x-ui.button>
                        </flux:modal.trigger>
                    @endif

                    @if ($canReject)
                        <flux:modal.trigger name="reject-overtime-modal">
                            <x-ui.button type="button" variant="danger" icon="x-circle" class="w-full sm:w-auto">
                                {{ __('Tolak') }}
                            </x-ui.button>
                        </flux:modal.trigger>
                    @endif

                    @if ($canConfirmActual)
                        <flux:modal.trigger name="confirm-actual-overtime-modal">
                            <x-ui.button type="button" variant="primary" icon="check-badge" class="w-full sm:w-auto">
                                {{ __('Konfirmasi sesuai aktual') }}
                            </x-ui.button>
                        </flux:modal.trigger>
                    @endif

                    @if ($canManualCorrect)
                        <flux:modal.trigger name="manual-correction-overtime-modal">
                            <x-ui.button type="button" variant="outline" icon="pencil-square" class="w-full sm:w-auto">
                                {{ __('Koreksi jam lembur') }}
                            </x-ui.button>
                        </flux:modal.trigger>
                    @endif

                    @if ($canAllowPhotoException)
                        <flux:modal.trigger name="photo-exception-overtime-modal">
                            <x-ui.button type="button" variant="outline" color="red" icon="exclamation-triangle" class="w-full sm:w-auto">
                                {{ __('Beri pengecualian tanpa foto') }}
                            </x-ui.button>
                        </flux:modal.trigger>
                    @endif
                </div>
            @endif
        </x-ui.card>

        <x-admin.pengajuan.overtime-action-modals
            :overtime-request="$overtimeRequest"
            :is-own-overtime="$isOwnOvertime"
            :can-approve="$canApprove"
            :can-reject="$canReject"
            :can-confirm-actual="$canConfirmActual"
            :can-manual-correct="$canManualCorrect"
            :can-allow-photo-exception="$canAllowPhotoException"
            :tz-abbr="$tzAbbr"
            :final-range-label="$finalRangeLabel"
            :default-start-local="$defaultStartLocal"
            :default-end-local="$defaultEndLocal"
            :default-reason="$defaultReason"
            :before-range-text="$beforeRangeText"
            :before-duration-text="$beforeDurationText"
            :before-source-text="$beforeSourceText"
        />
    </x-ui.page>
</x-layouts::app>
