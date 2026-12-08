<?php

namespace App\Services\Attendance;

use App\Enums\AttendanceType;
use App\Enums\OvertimeApprovalStatus;
use App\Enums\OvertimeFinalizationSource;
use App\Enums\OvertimeState;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceRecord;
use App\Models\AuditLog;
use App\Models\OvertimeRequest;
use Carbon\CarbonInterface;

/**
 * Efek samping pasca-persetujuan koreksi absensi. Dipakai oleh
 * AdminAttendanceCorrectionService (serta perbaikan sesi historis).
 * Wajib dipanggil di dalam DB::transaction milik pemanggil.
 */
class AttendanceCorrectionSideEffects
{
    /**
     * @return array{overtime_linked: bool, session_date_moved: bool, overtime_refinalized: bool}
     */
    public function emptySummary(): array
    {
        return [
            'overtime_linked' => false,
            'session_date_moved' => false,
            'overtime_refinalized' => false,
        ];
    }

    /**
     * Setelah Clock Out dibuat melalui koreksi "lupa pulang": tautkan lembur sesi itu
     * serta lakukan auto-finalisasi aktual meniru RecordAttendance.
     *
     * @return array{overtime_linked: bool, session_date_moved: bool, overtime_refinalized: bool}
     */
    public function afterClockOutCreated(AttendanceRecord $anchor, AttendanceRecord $clockOut, AttendanceCorrection $correction, ?int $actorId): array
    {
        $summary = $this->emptySummary();

        $overtime = OvertimeRequest::query()
            ->where('clock_in_record_id', $anchor->id)
            ->whereNull('clock_out_record_id')
            ->with('startRecord.approvedCorrection')
            ->lockForUpdate()
            ->first();

        if ($overtime !== null && $overtime->state !== OvertimeState::Cancelled) {
            $old = [
                'state' => $overtime->state->value,
                'clock_out_record_id' => null,
                'final_start_at' => $overtime->final_start_at?->toISOString(),
                'final_end_at' => $overtime->final_end_at?->toISOString(),
                'finalization_source' => $overtime->finalization_source?->value,
            ];

            $now = now();
            $clockOut->loadMissing('approvedCorrection');

            if ($overtime->start_record_id !== null) {
                $startAt = $overtime->startRecord?->effectiveRecordedAt();
                $endAt = $clockOut->effectiveRecordedAt();
                $hasValidRange = $startAt instanceof CarbonInterface
                    && $endAt instanceof CarbonInterface
                    && $endAt->gt($startAt);
                $maxMinutes = (int) config('attendance.max_overtime_duration_hours', 4) * 60;
                $exceedsMaxDuration = $hasValidRange && (int) $startAt->diffInMinutes($endAt) > $maxMinutes;

                $state = ($overtime->approval_status === OvertimeApprovalStatus::Rejected || ! $hasValidRange || $exceedsMaxDuration)
                    ? OvertimeState::NeedsReview
                    : OvertimeState::Completed;

                $overtime->update([
                    'state' => $state,
                    'clock_out_record_id' => $clockOut->id,
                    'completed_at' => $overtime->completed_at ?? $now,
                    'final_start_at' => $hasValidRange ? $startAt->copy() : null,
                    'final_end_at' => $hasValidRange ? $endAt->copy() : null,
                    'finalization_source' => $hasValidRange ? OvertimeFinalizationSource::Actual : null,
                    'finalized_at' => $hasValidRange ? $now : null,
                    'finalized_by' => null,
                ]);
            } else {
                $overtime->update([
                    'state' => OvertimeState::NeedsReview,
                    'clock_out_record_id' => $clockOut->id,
                    'completed_at' => $overtime->completed_at,
                ]);
            }

            AuditLog::record(
                auditable: $overtime,
                action: 'overtime.linked_after_correction',
                oldValues: $old,
                newValues: [
                    'state' => $overtime->state->value,
                    'clock_out_record_id' => $clockOut->id,
                    'final_start_at' => $overtime->final_start_at?->toISOString(),
                    'final_end_at' => $overtime->final_end_at?->toISOString(),
                    'finalization_source' => $overtime->finalization_source?->value,
                    'attendance_correction_id' => $correction->id,
                ],
                userId: $actorId,
            );

            $summary['overtime_linked'] = true;
        }

        return $summary;
    }

    /**
     * Setelah koreksi waktu pada event yang sudah ada berstatus Approved (status harus
     * sudah tersimpan sebelum method ini dipanggil, supaya jam efektif terbaca benar).
     *
     * @return array{overtime_linked: bool, session_date_moved: bool, overtime_refinalized: bool}
     */
    public function afterTimestampCorrected(AttendanceRecord $target, AttendanceCorrection $correction, ?int $actorId): array
    {
        $summary = $this->emptySummary();

        $fresh = AttendanceRecord::query()->with('approvedCorrection')->findOrFail($target->id);
        $anchorId = $fresh->session_anchor_id ?? ($fresh->type === AttendanceType::ClockIn ? $fresh->id : null);

        if ($anchorId === null) {
            return $summary;
        }

        if ($fresh->type === AttendanceType::ClockIn) {
            $summary['session_date_moved'] = $this->moveOvertimeSessionDate($anchorId, $fresh->effectiveAttendanceDate(), $correction, $actorId);

            return $summary;
        }

        $summary['overtime_refinalized'] = $this->refinalizeActualOvertime($fresh, $correction, $actorId);

        return $summary;
    }

    private function moveOvertimeSessionDate(int $anchorId, string $newDate, AttendanceCorrection $correction, ?int $actorId): bool
    {
        $overtime = OvertimeRequest::query()
            ->where('clock_in_record_id', $anchorId)
            ->lockForUpdate()
            ->first();

        $oldDate = $overtime?->session_date?->toDateString();

        if ($overtime === null || $oldDate === $newDate) {
            return false;
        }

        $overtime->update(['session_date' => $newDate]);

        AuditLog::record(
            auditable: $overtime,
            action: 'overtime.session_date_moved',
            oldValues: ['session_date' => $oldDate],
            newValues: ['session_date' => $newDate, 'attendance_correction_id' => $correction->id],
            userId: $actorId,
        );

        return true;
    }

    private function refinalizeActualOvertime(AttendanceRecord $target, AttendanceCorrection $correction, ?int $actorId): bool
    {
        $overtime = OvertimeRequest::query()
            ->where(fn ($query) => $query
                ->where('start_record_id', $target->id)
                ->orWhere('clock_out_record_id', $target->id))
            ->where('state', '!=', OvertimeState::Cancelled->value)
            ->whereNotNull('finalized_at')
            ->where('finalization_source', OvertimeFinalizationSource::Actual->value)
            ->with(['startRecord.approvedCorrection', 'clockOutRecord.approvedCorrection'])
            ->lockForUpdate()
            ->first();

        if ($overtime === null || $overtime->startRecord === null || $overtime->clockOutRecord === null) {
            return false;
        }

        $startAt = $overtime->startRecord->effectiveRecordedAt();
        $endAt = $overtime->clockOutRecord->effectiveRecordedAt();

        if (! $startAt instanceof CarbonInterface || ! $endAt instanceof CarbonInterface) {
            return false;
        }

        $newStart = $startAt->copy();
        $newEnd = $endAt->copy();

        abort_unless(
            $newEnd->gt($newStart),
            422,
            'Koreksi ditolak karena jam lembur final menjadi tidak valid (waktu selesai tidak setelah waktu mulai).'
        );

        $maxMinutes = (int) config('attendance.max_overtime_duration_hours', 4) * 60;
        $exceedsMaxDuration = (int) $newStart->diffInMinutes($newEnd) > $maxMinutes;
        $newState = ($overtime->approval_status === OvertimeApprovalStatus::Rejected || $exceedsMaxDuration)
            ? OvertimeState::NeedsReview
            : OvertimeState::Completed;

        $old = [
            'state' => $overtime->state->value,
            'timezone' => $overtime->timezone,
            'final_start_at' => $overtime->final_start_at?->toISOString(),
            'final_end_at' => $overtime->final_end_at?->toISOString(),
            'finalized_by' => $overtime->finalized_by,
        ];

        $updates = [
            'state' => $newState,
            'completed_at' => $newState === OvertimeState::Completed ? ($overtime->completed_at ?? now()) : $overtime->completed_at,
            'final_start_at' => $newStart,
            'final_end_at' => $newEnd,
            'finalized_by' => $actorId,
            'finalized_at' => now(),
            'finalization_reason' => 'Dihitung ulang karena koreksi absensi #'.$correction->id,
        ];

        if ($overtime->start_record_id === $target->id) {
            $updates['timezone'] = $target->effectiveTimezone();
        }

        $overtime->update($updates);

        AuditLog::record(
            auditable: $overtime,
            action: 'overtime.refinalized_after_correction',
            oldValues: $old,
            newValues: [
                'state' => $overtime->state->value,
                'timezone' => $overtime->timezone,
                'final_start_at' => $overtime->final_start_at?->toISOString(),
                'final_end_at' => $overtime->final_end_at?->toISOString(),
                'finalized_by' => $actorId,
                'attendance_correction_id' => $correction->id,
            ],
            userId: $actorId,
        );

        return true;
    }
}
