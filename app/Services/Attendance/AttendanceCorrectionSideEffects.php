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

/**
 * Efek samping pasca-persetujuan koreksi absensi. Dipakai bersama oleh
 * ApproveAttendanceCorrection dan AdminDailyAttendanceController::correctTimestamp.
 * Wajib dipanggil di dalam DB::transaction milik pemanggil.
 */
class AttendanceCorrectionSideEffects
{
    public function __construct(private readonly AttendanceFindingDetector $findingDetector) {}

    /**
     * @return array{overtime_linked: bool, finding_closed: bool, session_date_moved: bool, overtime_refinalized: bool}
     */
    public function emptySummary(): array
    {
        return [
            'overtime_linked' => false,
            'finding_closed' => false,
            'session_date_moved' => false,
            'overtime_refinalized' => false,
        ];
    }

    /**
     * Setelah Clock Out dibuat melalui koreksi "lupa pulang": tautkan lembur sesi itu
     * dan tutup temuan sesi terbuka. Meniru RecordAttendance saat Clock Out normal.
     *
     * @return array{overtime_linked: bool, finding_closed: bool, session_date_moved: bool, overtime_refinalized: bool}
     */
    public function afterClockOutCreated(AttendanceRecord $anchor, AttendanceRecord $clockOut, AttendanceCorrection $correction, ?int $actorId): array
    {
        $summary = $this->emptySummary();

        $overtime = OvertimeRequest::query()
            ->where('clock_in_record_id', $anchor->id)
            ->whereNull('clock_out_record_id')
            ->lockForUpdate()
            ->first();

        if ($overtime !== null && $overtime->state !== OvertimeState::Cancelled) {
            $old = ['state' => $overtime->state->value, 'clock_out_record_id' => null];

            if ($overtime->start_record_id !== null) {
                $state = $overtime->approval_status === OvertimeApprovalStatus::Rejected
                    ? OvertimeState::NeedsReview
                    : OvertimeState::Completed;
                $completedAt = now();
            } else {
                $state = OvertimeState::NeedsReview;
                $completedAt = $overtime->completed_at;
            }

            $overtime->update([
                'state' => $state,
                'clock_out_record_id' => $clockOut->id,
                'completed_at' => $completedAt,
            ]);

            AuditLog::record(
                auditable: $overtime,
                action: 'overtime.linked_after_correction',
                oldValues: $old,
                newValues: [
                    'state' => $overtime->state->value,
                    'clock_out_record_id' => $clockOut->id,
                    'attendance_correction_id' => $correction->id,
                ],
                userId: $actorId,
            );

            $summary['overtime_linked'] = true;
        }

        $summary['finding_closed'] = $this->findingDetector->closeForSession(
            $anchor,
            'Sesi ditutup melalui koreksi absensi #'.$correction->id,
        );

        return $summary;
    }

    /**
     * Setelah koreksi waktu pada event yang sudah ada berstatus Approved (status harus
     * sudah tersimpan sebelum method ini dipanggil, supaya jam efektif terbaca benar).
     *
     * @return array{overtime_linked: bool, finding_closed: bool, session_date_moved: bool, overtime_refinalized: bool}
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
            ->whereNotNull('finalized_at')
            ->where('finalization_source', OvertimeFinalizationSource::Actual->value)
            ->with(['startRecord.approvedCorrection', 'clockOutRecord.approvedCorrection'])
            ->lockForUpdate()
            ->first();

        if ($overtime === null || $overtime->startRecord === null || $overtime->clockOutRecord === null) {
            return false;
        }

        $newStart = $overtime->startRecord->effectiveRecordedAt()->copy();
        $newEnd = $overtime->clockOutRecord->effectiveRecordedAt()->copy();

        abort_unless(
            $newEnd->gt($newStart),
            422,
            'Koreksi ditolak karena jam lembur final menjadi tidak valid (waktu selesai tidak setelah waktu mulai).'
        );

        $old = [
            'final_start_at' => $overtime->final_start_at?->toISOString(),
            'final_end_at' => $overtime->final_end_at?->toISOString(),
            'finalized_by' => $overtime->finalized_by,
        ];

        $overtime->update([
            'final_start_at' => $newStart,
            'final_end_at' => $newEnd,
            'finalized_by' => $actorId,
            'finalized_at' => now(),
            'finalization_reason' => 'Dihitung ulang karena koreksi absensi #'.$correction->id,
        ]);

        AuditLog::record(
            auditable: $overtime,
            action: 'overtime.refinalized_after_correction',
            oldValues: $old,
            newValues: [
                'final_start_at' => $overtime->final_start_at->toISOString(),
                'final_end_at' => $overtime->final_end_at->toISOString(),
                'finalized_by' => $actorId,
                'attendance_correction_id' => $correction->id,
            ],
            userId: $actorId,
        );

        return true;
    }
}
