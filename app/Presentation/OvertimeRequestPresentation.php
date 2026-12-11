<?php

namespace App\Presentation;

use App\Enums\AppTimezone;
use App\Enums\OvertimeApprovalStatus;
use App\Enums\OvertimeState;
use App\Models\OvertimeRequest;
use Carbon\CarbonInterface;

/**
 * Adapter untuk nilai turunan tampilan pada detail pengajuan lembur.
 *
 * Hanya memetakan data domain ke token/flag yang dipakai blade. Tidak memiliki
 * logika transisi bisnis, tidak membaca request()/session, dan tidak mengambil
 * keputusan otorisasi (lihat App\Policies\OvertimeRequestPolicy).
 */
final class OvertimeRequestPresentation
{
    public function __construct(
        public readonly string $timezone,
        public readonly string $timezoneAbbreviation,
        public readonly bool $hasFinalTimes,
        public readonly ?CarbonInterface $finalStartLocal,
        public readonly ?CarbonInterface $finalEndLocal,
        public readonly ?int $finalMinutes,
        public readonly ?string $finalRangeLabel,
        public readonly bool $isCancelled,
        public readonly bool $isRejected,
        public readonly bool $isApproved,
        public readonly bool $isPending,
        public readonly bool $isPhotoExceptionWithoutTimes,
        public readonly string $defaultStartLocal,
        public readonly string $defaultEndLocal,
        public readonly string $defaultReason,
        public readonly string $beforeRangeText,
        public readonly string $beforeDurationText,
        public readonly string $beforeSourceText,
    ) {}

    public static function for(OvertimeRequest $overtimeRequest): self
    {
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

        $isCancelled = $overtimeRequest->state === OvertimeState::Cancelled;
        $isRejected = $overtimeRequest->approval_status === OvertimeApprovalStatus::Rejected;
        $isPending = $overtimeRequest->approval_status === OvertimeApprovalStatus::Pending && ! $isCancelled;
        $isPhotoExceptionWithoutTimes = $overtimeRequest->clock_out_record_id !== null && ! $hasFinalTimes;

        return new self(
            timezone: $tz,
            timezoneAbbreviation: $tzAbbr,
            hasFinalTimes: $hasFinalTimes,
            finalStartLocal: $finalStartLocal,
            finalEndLocal: $finalEndLocal,
            finalMinutes: $finalMinutes,
            finalRangeLabel: $finalRangeLabel,
            isCancelled: $isCancelled,
            isRejected: $isRejected,
            isApproved: $overtimeRequest->approval_status === OvertimeApprovalStatus::Approved,
            isPending: $isPending,
            isPhotoExceptionWithoutTimes: $isPhotoExceptionWithoutTimes,
            defaultStartLocal: ($overtimeRequest->final_start_at ?? $overtimeRequest->startRecord?->effectiveRecordedAt())
                ?->copy()->setTimezone($tz)->format('Y-m-d\TH:i') ?? '',
            defaultEndLocal: ($overtimeRequest->final_end_at ?? $overtimeRequest->clockOutRecord?->effectiveRecordedAt())
                ?->copy()->setTimezone($tz)->format('Y-m-d\TH:i') ?? '',
            defaultReason: $overtimeRequest->finalization_reason ?? '',
            beforeRangeText: $finalRangeLabel ?? __('Belum tercatat'),
            beforeDurationText: $finalMinutes !== null ? intdiv($finalMinutes, 60).'j '.($finalMinutes % 60).'m' : '—',
            beforeSourceText: $overtimeRequest->finalization_source?->label() ?? '—',
        );
    }
}
