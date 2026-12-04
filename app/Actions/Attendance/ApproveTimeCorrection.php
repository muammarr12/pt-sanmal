<?php

namespace App\Actions\Attendance;

use App\Enums\AttendanceType;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceRecord;
use App\Models\User;
use App\Support\Attendance\AttendanceSessionTimeline;
use App\Support\Attendance\TimestampCorrectionRules;
use Carbon\CarbonInterface;

class ApproveTimeCorrection implements AttendanceCorrectionHandler
{
    use ResolvesCorrectionAnchor;

    public function approve(AttendanceCorrection $correction, User $reviewer): AttendanceCorrectionOutcome
    {
        $anchor = $this->resolveAnchor($correction);
        $requestedAt = $correction->requested_recorded_at;
        $timeline = new AttendanceSessionTimeline;
        abort_if($requestedAt->isFuture(), 422, 'Waktu koreksi tidak boleh berada di masa depan.');

        $target = match ($correction->requested_type) {
            AttendanceType::ClockIn => $this->approveClockIn($correction, $anchor, $requestedAt, $timeline),
            AttendanceType::OvertimeStart => $this->approveOvertimeStart($correction, $anchor, $requestedAt, $timeline),
            AttendanceType::ClockOut => $this->approveClockOut($correction, $anchor, $requestedAt, $timeline),
        };

        return new AttendanceCorrectionOutcome(anchor: $anchor, targetRecord: $target);
    }

    private function approveClockIn(AttendanceCorrection $correction, AttendanceRecord $anchor, CarbonInterface $requestedAt, AttendanceSessionTimeline $timeline): AttendanceRecord
    {
        abort_unless($correction->attendance_record_id === $anchor->id, 422, 'Koreksi Clock In harus merujuk pada anchor sesi.');

        $requestedLocal = $requestedAt->copy()->setTimezone($anchor->timezone);
        app(TimestampCorrectionRules::class)->assertNoClockInDateConflict($correction->employee_id, $anchor->id, $requestedLocal);

        $timeline->assertClockIn($anchor, $requestedAt);

        return $anchor;
    }

    private function approveOvertimeStart(AttendanceCorrection $correction, AttendanceRecord $anchor, CarbonInterface $requestedAt, AttendanceSessionTimeline $timeline): AttendanceRecord
    {
        abort_if($correction->attendance_record_id === null, 422, 'Koreksi Mulai lembur harus merujuk pada event Mulai lembur yang sudah tercatat.');
        $timeline->assertOvertimeStart($anchor, $requestedAt);

        return AttendanceRecord::query()
            ->whereKey($correction->attendance_record_id)
            ->where('employee_id', $correction->employee_id)
            ->where('type', AttendanceType::OvertimeStart)
            ->where('session_anchor_id', $anchor->id)
            ->with('approvedCorrection')
            ->lockForUpdate()
            ->firstOrFail();
    }

    private function approveClockOut(AttendanceCorrection $correction, AttendanceRecord $anchor, CarbonInterface $requestedAt, AttendanceSessionTimeline $timeline): AttendanceRecord
    {
        abort_if($correction->attendance_record_id === null, 422, 'Koreksi waktu event harus merujuk pada event Clock Out yang sudah tercatat.');
        $timeline->assertClockOut($anchor, $requestedAt);

        $record = AttendanceRecord::query()
            ->whereKey($correction->attendance_record_id)
            ->where('employee_id', $correction->employee_id)
            ->where('type', AttendanceType::ClockOut)
            ->where('session_anchor_id', $anchor->id)
            ->with('approvedCorrection')
            ->lockForUpdate()
            ->firstOrFail();

        app(TimestampCorrectionRules::class)->assertNoOtherClockOut($anchor, $record->id);

        return $record;
    }
}
