<?php

namespace App\Services\Attendance;

use App\Enums\AppTimezone;
use App\Enums\AttendanceFindingPriority;
use App\Enums\AttendanceFindingStatus;
use App\Enums\AttendanceType;
use App\Models\AttendanceFinding;
use App\Models\AttendanceRecord;
use App\Models\AuditLog;
use App\Models\OvertimeRequest;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

final class AttendanceFindingDetector
{
    private const RULE_KEY = 'open_session_threshold';

    private const RULE_VERSION = 1;

    /**
     * Detect open sessions whose effective clock-in is older than the configured threshold.
     */
    public function detectOpenSessions(?CarbonInterface $now = null): int
    {
        $now ??= now();
        $thresholdHours = max(1, (int) config('attendance.open_session_threshold_hours', 12));
        $thresholdSeconds = $thresholdHours * 3600;
        $detected = 0;

        AttendanceRecord::query()
            ->where('type', AttendanceType::ClockIn)
            ->whereColumn('session_anchor_id', 'id')
            ->whereDoesntHave('sessionEvents', fn ($query) => $query
                ->where('type', AttendanceType::ClockOut))
            ->with(['approvedCorrection'])
            ->chunkById(100, function ($sessions) use ($now, $thresholdSeconds, &$detected): void {
                foreach ($sessions as $session) {
                    $changed = DB::transaction(function () use ($session, $now, $thresholdSeconds): bool {
                        $anchor = AttendanceRecord::query()
                            ->whereKey($session->getKey())
                            ->lockForUpdate()
                            ->with(['approvedCorrection'])
                            ->first();

                        if ($anchor === null || $anchor->sessionEvents()
                            ->where('type', AttendanceType::ClockOut)
                            ->exists()) {
                            return false;
                        }

                        $effectiveClockIn = $anchor->effectiveRecordedAt();
                        $timezone = $anchor->timezone ?: config('sanmal.reporting_timezone', AppTimezone::Wita->value);
                        $effectiveLocal = $effectiveClockIn->copy()->setTimezone($timezone);
                        $nowLocal = $now->copy()->setTimezone($timezone);
                        $durationSeconds = $nowLocal->getTimestamp() - $effectiveLocal->getTimestamp();

                        if ($durationSeconds <= $thresholdSeconds) {
                            return false;
                        }

                        $overtime = OvertimeRequest::query()
                            ->where('employee_id', $anchor->employee_id)
                            ->where('clock_in_record_id', $anchor->id)
                            ->latest('id')
                            ->first();

                        $snapshot = [
                            'effective_clock_in_at' => $effectiveLocal->toIso8601String(),
                            'detected_at' => $nowLocal->toIso8601String(),
                            'timezone' => $timezone,
                            'duration_minutes' => intdiv($durationSeconds, 60),
                            'threshold_hours' => intdiv($thresholdSeconds, 3600),
                            'overtime' => $overtime ? [
                                'id' => $overtime->id,
                                'state' => $overtime->state->value,
                                'approval_status' => $overtime->approval_status->value,
                                'scheduled_start_at' => $overtime->scheduled_start_at->toIso8601String(),
                                'scheduled_end_at' => $overtime->scheduled_end_at?->toIso8601String(),
                            ] : null,
                        ];

                        $finding = AttendanceFinding::query()
                            ->where('rule_key', self::RULE_KEY)
                            ->where('session_anchor_id', $anchor->id)
                            ->lockForUpdate()
                            ->first();

                        if ($finding === null) {
                            AttendanceFinding::query()->create([
                                'employee_id' => $anchor->employee_id,
                                'session_anchor_id' => $anchor->id,
                                'rule_key' => self::RULE_KEY,
                                'rule_version' => self::RULE_VERSION,
                                'context_date' => $effectiveLocal->toDateString(),
                                'priority' => AttendanceFindingPriority::Normal,
                                'status' => AttendanceFindingStatus::Open,
                                'first_detected_at' => $now,
                                'last_detected_at' => $now,
                                'snapshot' => $snapshot,
                            ]);

                            return true;
                        }

                        $finding->update([
                            'context_date' => $effectiveLocal->toDateString(),
                            'last_detected_at' => $now,
                            'snapshot' => $snapshot,
                        ]);

                        return true;
                    });

                    if ($changed) {
                        $detected++;
                    }
                }
            });

        return $detected;
    }

    /**
     * Automatically close an active finding after its source session receives ClockOut.
     */
    public function closeForSession(AttendanceRecord $sessionAnchor, string $reason = 'Sesi telah ditutup'): bool
    {
        return DB::transaction(function () use ($sessionAnchor, $reason): bool {
            $anchor = AttendanceRecord::query()
                ->whereKey($sessionAnchor->getKey())
                ->lockForUpdate()
                ->first();

            if ($anchor === null) {
                return false;
            }

            $finding = AttendanceFinding::query()
                ->where('rule_key', self::RULE_KEY)
                ->where('session_anchor_id', $anchor->id)
                ->lockForUpdate()
                ->first();

            if ($finding === null || ! in_array($finding->status, [
                AttendanceFindingStatus::Open,
                AttendanceFindingStatus::InReview,
            ], true)) {
                return false;
            }

            $oldStatus = $finding->status->value;
            $finding->update([
                'status' => AttendanceFindingStatus::Resolved,
                'auto_closed_at' => now(),
                'closure_reason' => $reason,
            ]);

            AuditLog::record($finding, 'attendance_finding.auto_closed', [
                'status' => $oldStatus,
            ], [
                'status' => AttendanceFindingStatus::Resolved->value,
                'reason' => $reason,
                'source' => 'attendance_finding_detector',
            ]);

            return true;
        });
    }
}
