<?php

namespace App\Actions\Attendance;

use App\Enums\AttendanceRecordSource;
use App\Enums\AttendanceType;
use App\Enums\GeoLocationStatus;
use App\Enums\OvertimeApprovalStatus;
use App\Enums\OvertimeFinalizationSource;
use App\Enums\OvertimeState;
use App\Enums\TimezoneSource;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\OvertimeRequest;
use App\Models\User;
use App\Support\Attendance\ForgottenAttendanceRules;

class ApproveForgotOvertimeStart implements AttendanceCorrectionHandler
{
    use ResolvesCorrectionAnchor;

    public function __construct(private readonly ForgottenAttendanceRules $rules) {}

    public function approve(AttendanceCorrection $correction, User $reviewer): AttendanceCorrectionOutcome
    {
        $employee = Employee::query()->whereKey($correction->employee_id)->firstOrFail();
        $anchor = $this->resolveAnchor($correction);
        $requestedStart = $correction->requested_recorded_at;

        abort_if($requestedStart === null, 422, 'Jam mulai lembur tidak boleh kosong.');

        $this->rules->assertOvertimeStart($employee, $anchor, $requestedStart, $correction->id);

        $clockOut = $anchor->sessionEvents()
            ->where('type', AttendanceType::ClockOut)
            ->with('approvedCorrection')
            ->get()
            ->sortBy(fn (AttendanceRecord $event): int => $event->effectiveRecordedAt()->getTimestamp())
            ->first();

        $effectiveClockOut = $clockOut->effectiveRecordedAt();

        $overtimeStart = AttendanceRecord::create([
            'employee_id' => $correction->employee_id,
            'session_anchor_id' => $anchor->id,
            'attendance_correction_id' => $correction->id,
            'source' => AttendanceRecordSource::Correction,
            'type' => AttendanceType::OvertimeStart,
            'work_type' => $anchor->work_type,
            'location_id' => $anchor->location_id,
            'project_id' => $anchor->project_id,
            ...$anchor->only([
                'client_code_snapshot', 'client_name_snapshot',
                'project_code_snapshot', 'project_name_snapshot',
                'location_name_snapshot', 'snapshot_source',
            ]),
            'recorded_at' => $requestedStart,
            'captured_at' => null,
            'timezone' => $anchor->timezone,
            'timezone_source' => TimezoneSource::Correction,
            'attendance_date' => $anchor->effectiveAttendanceDate(),
            'latitude' => null,
            'longitude' => null,
            'accuracy_m' => null,
            'location_status' => GeoLocationStatus::Unavailable,
            'address_snapshot' => null,
            'selfie_path' => null,
            'notes' => 'Mulai lembur dibuat melalui persetujuan koreksi absensi #'.$correction->id,
        ]);

        $decisionNote = 'Disetujui melalui koreksi absensi #'.$correction->id;

        $overtime = OvertimeRequest::query()
            ->where('clock_in_record_id', $anchor->id)
            ->lockForUpdate()
            ->first();

        $now = now();

        if ($overtime === null) {
            $overtime = OvertimeRequest::create([
                'employee_id' => $correction->employee_id,
                'session_date' => $anchor->effectiveAttendanceDate(),
                'clock_in_record_id' => $anchor->id,
                'start_record_id' => $overtimeStart->id,
                'clock_out_record_id' => $clockOut->id,
                'reason' => $correction->reason,
                'scheduled_start_at' => $requestedStart,
                'scheduled_end_at' => $effectiveClockOut,
                'timezone' => $anchor->timezone,
                'state' => OvertimeState::Completed,
                'approval_status' => OvertimeApprovalStatus::Approved,
                'decided_by' => $reviewer->id,
                'decided_at' => $now,
                'decision_note' => $decisionNote,
                'final_start_at' => $requestedStart,
                'final_end_at' => $effectiveClockOut,
                'finalized_by' => $reviewer->id,
                'finalized_at' => $now,
                'finalization_source' => OvertimeFinalizationSource::Actual,
                'finalization_reason' => 'Difinalisasi dari jam aktual melalui koreksi absensi #'.$correction->id,
            ]);
        } else {
            $isAlreadyApproved = $overtime->approval_status === OvertimeApprovalStatus::Approved;

            $overtime->update([
                'start_record_id' => $overtime->start_record_id ?? $overtimeStart->id,
                'clock_out_record_id' => $overtime->clock_out_record_id ?? $clockOut->id,
                'state' => OvertimeState::Completed,
                'approval_status' => $isAlreadyApproved
                    ? OvertimeApprovalStatus::Approved
                    : OvertimeApprovalStatus::Approved,
                'decided_by' => $isAlreadyApproved ? $overtime->decided_by : $reviewer->id,
                'decided_at' => $isAlreadyApproved ? $overtime->decided_at : $now,
                'decision_note' => $decisionNote,
                'final_start_at' => $requestedStart,
                'final_end_at' => $effectiveClockOut,
                'finalized_by' => $reviewer->id,
                'finalized_at' => $now,
                'finalization_source' => OvertimeFinalizationSource::Actual,
                'finalization_reason' => 'Difinalisasi dari jam aktual melalui koreksi absensi #'.$correction->id,
            ]);
        }

        return new AttendanceCorrectionOutcome(
            anchor: null,
            targetRecord: $overtimeStart,
            summary: ['overtime_completed' => true],
        );
    }
}
