<?php

namespace App\Actions\Attendance;

use App\Enums\AttendanceCorrectionKind;
use App\Enums\AttendanceCorrectionStatus;
use App\Models\AttendanceCorrection;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\User;
use App\Notifications\AttendanceCorrectedNotification;
use App\Queries\Attendance\AttendanceSessionQuery;
use App\Services\Attendance\AttendanceCorrectionSideEffects;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ApproveAttendanceCorrection
{
    public function __construct(
        private readonly AttendanceCorrectionSideEffects $sideEffects,
        private readonly AttendanceSessionQuery $sessionQuery,
    ) {}

    /**
     * @return array<string, bool>
     */
    public function handle(AttendanceCorrection $correction, User $reviewer, string $decision, ?string $reviewNote = null): array
    {
        [$summary, $employee, $locked] = DB::transaction(function () use ($correction, $reviewer, $decision, $reviewNote): array {
            $employee = Employee::query()->whereKey($correction->employee_id)->lockForUpdate()->firstOrFail();
            $locked = AttendanceCorrection::query()->whereKey($correction->id)->lockForUpdate()->firstOrFail();

            abort_if($employee->user_id === $reviewer->id, 403, 'Anda tidak dapat memproses koreksi absensi milik sendiri.');
            abort_unless($locked->status === AttendanceCorrectionStatus::Pending, 422, 'Permohonan koreksi sudah diproses.');
            abort_unless(in_array($decision, [AttendanceCorrectionStatus::Approved->value, AttendanceCorrectionStatus::Rejected->value], true), 422, 'Keputusan koreksi tidak valid.');

            if ($locked->kind === AttendanceCorrectionKind::ForgotClockOut
                && $decision === AttendanceCorrectionStatus::Approved->value
                && ! config('attendance.allow_forgot_clock_out_when_active')
                && $this->sessionQuery->hasActiveSession($employee, $locked->attendance_date->toDateString())) {
                throw ValidationException::withMessages([
                    'decision' => __('Koreksi tidak dapat diproses: sesi absen masih aktif.'),
                ]);
            }

            $old = [
                'status' => $locked->status,
                'review_note' => $locked->review_note,
                'attendance_record_id' => $locked->attendance_record_id,
            ];

            $outcome = null;
            if ($decision === AttendanceCorrectionStatus::Approved->value) {
                $outcome = $this->handlerFor($locked)->approve($locked, $reviewer);
            }

            $locked->update([
                'session_anchor_id' => $outcome?->anchor?->id ?? $locked->session_anchor_id,
                'status' => AttendanceCorrectionStatus::from($decision),
                'review_note' => $reviewNote,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'decision_seen_at' => null,
            ]);

            // Efek samping dihitung SETELAH status Approved tersimpan agar jam efektif terbaca benar.
            $summary = $this->sideEffects->emptySummary();
            if ($outcome !== null) {
                if ($outcome->generatedClockOut !== null && $outcome->anchor !== null) {
                    $summary = $this->sideEffects->afterClockOutCreated($outcome->anchor, $outcome->generatedClockOut, $locked, $reviewer->id);
                } elseif ($outcome->targetRecord !== null) {
                    $summary = $this->sideEffects->afterTimestampCorrected($outcome->targetRecord, $locked, $reviewer->id);
                }
                $summary = array_merge($summary, $outcome->summary ?? []);
            }

            AuditLog::record(
                auditable: $locked,
                action: 'attendance_correction.'.$decision,
                oldValues: $old,
                newValues: [
                    'status' => $locked->status,
                    'review_note' => $locked->review_note,
                    'reviewed_by' => $locked->reviewed_by,
                    'session_anchor_id' => $locked->session_anchor_id,
                    'generated_clock_out' => $outcome?->generatedClockOut !== null,
                    'side_effects' => $summary,
                ],
                userId: $reviewer->id,
            );

            return [$summary, $employee, $locked];
        });

        $employee->user?->notify(new AttendanceCorrectedNotification($locked));

        return $summary;
    }

    private function handlerFor(AttendanceCorrection $correction): AttendanceCorrectionHandler
    {
        return match ($correction->kind) {
            AttendanceCorrectionKind::TimeCorrection => app(ApproveTimeCorrection::class),
            AttendanceCorrectionKind::ForgotClockOut => app(ApproveForgotClockOut::class),
            AttendanceCorrectionKind::ForgotOvertimeStart => $correction->attendance_record_id === null
                ? app(ApproveForgotOvertimeStart::class)
                : app(ApproveTimeCorrection::class),
            AttendanceCorrectionKind::ForgotFullDay => app(ApproveForgotFullDay::class),
            default => abort(422, 'Jenis koreksi absensi tidak didukung.'),
        };
    }
}
