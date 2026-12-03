<?php

namespace App\Actions\Attendance;

use App\Enums\AttendanceCorrectionStatus;
use App\Enums\AttendanceRecordSource;
use App\Enums\AttendanceType;
use App\Enums\GeoLocationStatus;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceRecord;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\User;
use App\Notifications\AttendanceCorrectedNotification;
use App\Services\Attendance\AttendanceCorrectionSideEffects;
use App\Support\Attendance\AttendanceSessionTimeline;
use Illuminate\Support\Facades\DB;

class ApproveAttendanceCorrection
{
    public function __construct(private readonly AttendanceCorrectionSideEffects $sideEffects) {}

    /**
     * @return array{overtime_linked: bool, finding_closed: bool, session_date_moved: bool, overtime_refinalized: bool}
     */
    public function handle(AttendanceCorrection $correction, User $reviewer, string $decision, ?string $reviewNote = null): array
    {
        return DB::transaction(function () use ($correction, $reviewer, $decision, $reviewNote): array {
            $employee = Employee::query()->whereKey($correction->employee_id)->lockForUpdate()->firstOrFail();
            $locked = AttendanceCorrection::query()->whereKey($correction->id)->lockForUpdate()->firstOrFail();

            abort_if($employee->user_id === $reviewer->id, 403, 'Anda tidak dapat memproses koreksi absensi milik sendiri.');
            abort_unless($locked->status === AttendanceCorrectionStatus::Pending, 422, 'Permohonan koreksi sudah diproses.');
            abort_unless(in_array($decision, [AttendanceCorrectionStatus::Approved->value, AttendanceCorrectionStatus::Rejected->value], true), 422, 'Keputusan koreksi tidak valid.');

            $old = [
                'status' => $locked->status,
                'review_note' => $locked->review_note,
                'attendance_record_id' => $locked->attendance_record_id,
            ];

            $anchorId = $locked->session_anchor_id;
            $anchor = null;
            $generatedClockOut = null;
            $targetRecord = null;

            if ($decision === AttendanceCorrectionStatus::Approved->value) {
                if ($anchorId === null && $locked->attendance_record_id !== null) {
                    $targetRecord = AttendanceRecord::query()
                        ->whereKey($locked->attendance_record_id)
                        ->where('employee_id', $locked->employee_id)
                        ->firstOrFail();
                    $anchorId = $targetRecord->session_anchor_id
                        ?? ($targetRecord->type === AttendanceType::ClockIn ? $targetRecord->id : null);
                    $targetRecord = null;
                }

                abort_if($anchorId === null, 422, 'Permohonan tidak memiliki anchor sesi yang dapat diverifikasi.');

                $anchor = AttendanceRecord::query()
                    ->whereKey($anchorId)
                    ->where('employee_id', $locked->employee_id)
                    ->where('type', AttendanceType::ClockIn)
                    ->whereColumn('session_anchor_id', 'id')
                    ->with('approvedCorrection')
                    ->lockForUpdate()
                    ->firstOrFail();

                $requestedAt = $locked->requested_recorded_at;
                $timeline = new AttendanceSessionTimeline;
                $requestedLocal = $requestedAt->copy()->setTimezone($anchor->timezone);
                abort_if($requestedAt->isFuture(), 422, 'Waktu koreksi tidak boleh berada di masa depan.');

                if ($locked->requested_type === AttendanceType::ClockIn) {
                    abort_unless($locked->attendance_record_id === $anchor->id, 422, 'Koreksi Clock In harus merujuk pada anchor sesi.');
                    $conflict = AttendanceRecord::query()
                        ->where('employee_id', $locked->employee_id)
                        ->where('type', AttendanceType::ClockIn)
                        ->where('id', '!=', $anchor->id)
                        ->with('approvedCorrection')
                        ->get()
                        ->contains(fn (AttendanceRecord $other) => $other->effectiveAttendanceDate() === $requestedLocal->toDateString());
                    abort_if($conflict, 422, 'Koreksi ditolak karena tanggal lokal tersebut sudah memiliki sesi absensi lain.');

                    $timeline->assertClockIn($anchor, $requestedAt);
                    $targetRecord = $anchor;
                } elseif ($locked->requested_type === AttendanceType::ClockOut) {
                    $timeline->assertClockOut($anchor, $requestedAt);

                    if ($locked->attendance_record_id !== null) {
                        $record = AttendanceRecord::query()
                            ->whereKey($locked->attendance_record_id)
                            ->where('employee_id', $locked->employee_id)
                            ->where('type', AttendanceType::ClockOut)
                            ->where('session_anchor_id', $anchor->id)
                            ->with('approvedCorrection')
                            ->lockForUpdate()
                            ->firstOrFail();

                        $otherOut = $anchor->sessionEvents()
                            ->where('type', AttendanceType::ClockOut)
                            ->where('id', '!=', $record->id)
                            ->exists();
                        abort_if($otherOut, 422, 'Sesi sudah memiliki event Clock Out lain.');
                        $targetRecord = $record;
                    } else {
                        abort_if($anchor->sessionEvents()->where('type', AttendanceType::ClockOut)->exists(), 422, 'Sesi sudah memiliki Clock Out.');
                        $generatedClockOut = AttendanceRecord::create([
                            'employee_id' => $locked->employee_id,
                            'session_anchor_id' => $anchor->id,
                            'attendance_correction_id' => $locked->id,
                            'source' => AttendanceRecordSource::Correction,
                            'type' => AttendanceType::ClockOut,
                            'work_type' => $anchor->work_type,
                            'location_id' => $anchor->location_id,
                            'project_id' => $anchor->project_id,
                            ...$anchor->only([
                                'client_code_snapshot', 'client_name_snapshot',
                                'project_code_snapshot', 'project_name_snapshot',
                                'location_name_snapshot', 'snapshot_source',
                            ]),
                            'recorded_at' => $requestedAt,
                            'timezone' => $anchor->timezone,
                            'attendance_date' => $anchor->effectiveAttendanceDate(),
                            'location_status' => GeoLocationStatus::Unavailable,
                            'notes' => 'Clock Out dibuat melalui persetujuan koreksi absensi #'.$locked->id,
                        ]);
                    }
                } elseif ($locked->requested_type === AttendanceType::OvertimeStart) {
                    abort_if($locked->attendance_record_id === null, 422, 'Koreksi Mulai lembur harus merujuk pada event Mulai lembur yang sudah tercatat.');
                    $timeline->assertOvertimeStart($anchor, $requestedAt);

                    $targetRecord = AttendanceRecord::query()
                        ->whereKey($locked->attendance_record_id)
                        ->where('employee_id', $locked->employee_id)
                        ->where('type', AttendanceType::OvertimeStart)
                        ->where('session_anchor_id', $anchor->id)
                        ->with('approvedCorrection')
                        ->lockForUpdate()
                        ->firstOrFail();
                } else {
                    abort(422, 'Jenis koreksi absensi tidak didukung.');
                }
            }

            $locked->update([
                'session_anchor_id' => $anchorId,
                'status' => AttendanceCorrectionStatus::from($decision),
                'review_note' => $reviewNote,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'decision_seen_at' => null,
            ]);

            // Efek samping dihitung SETELAH status Approved tersimpan agar jam efektif terbaca benar.
            $summary = $this->sideEffects->emptySummary();
            if ($decision === AttendanceCorrectionStatus::Approved->value) {
                if ($generatedClockOut !== null) {
                    $summary = $this->sideEffects->afterClockOutCreated($anchor, $generatedClockOut, $locked, $reviewer->id);
                } elseif ($targetRecord !== null) {
                    $summary = $this->sideEffects->afterTimestampCorrected($targetRecord, $locked, $reviewer->id);
                }
            }

            $employee->user?->notify(new AttendanceCorrectedNotification($locked));

            AuditLog::record(
                auditable: $locked,
                action: 'attendance_correction.'.$decision,
                oldValues: $old,
                newValues: [
                    'status' => $locked->status,
                    'review_note' => $locked->review_note,
                    'reviewed_by' => $locked->reviewed_by,
                    'session_anchor_id' => $locked->session_anchor_id,
                    'generated_clock_out' => $generatedClockOut !== null,
                    'side_effects' => $summary,
                ],
                userId: $reviewer->id,
            );

            return $summary;
        });
    }
}
