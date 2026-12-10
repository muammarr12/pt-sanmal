<?php

namespace App\Actions\Attendance;

use App\Enums\AppTimezone;
use App\Enums\AttendanceCorrectionStatus;
use App\Enums\AttendanceRecordSource;
use App\Enums\AttendanceType;
use App\Enums\DailyAttendanceStatus;
use App\Enums\GeoLocationStatus;
use App\Enums\LeaveRequestStatus;
use App\Enums\OvertimeApprovalStatus;
use App\Enums\OvertimeFinalizationSource;
use App\Enums\OvertimeState;
use App\Enums\TimezoneSource;
use App\Enums\WorkType;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceRecord;
use App\Models\AuditLog;
use App\Models\DailyStatusCorrection;
use App\Models\Employee;
use App\Models\EmploymentPeriod;
use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use App\Models\User;
use App\Notifications\AttendanceCorrectedNotification;
use App\Queries\Attendance\AttendanceSessionQuery;
use App\Services\Attendance\AttendanceCorrectionSideEffects;
use App\Services\Attendance\DailyAttendanceStatusService;
use App\Support\Attendance\AttendanceSessionTimeline;
use App\Support\Attendance\TimestampCorrectionRules;
use App\Support\SafeNotificationSender;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Layanan transaksional terpadu untuk 5 aksi koreksi kehadiran admin.
 */
class AdminAttendanceCorrectionService
{
    public function __construct(
        private readonly TimestampCorrectionRules $timestampCorrectionRules,
        private readonly AttendanceCorrectionSideEffects $correctionSideEffects,
        private readonly DailyAttendanceStatusService $dailyAttendanceStatusService,
        private readonly AttendanceSessionQuery $attendanceSessionQuery,
    ) {}

    /**
     * Input lupa absen 1 hari penuh (Clock In + Clock Out + opsional Mulai Lembur).
     *
     * @param  array<string, mixed>  $input
     */
    public function recordForgotFullDay(User $actor, Employee $employee, array $input): AttendanceCorrection
    {
        $clockInTimezone = $this->resolveIndonesianTimezone($input['clock_in_timezone'] ?? null);
        $clockOutTimezone = $this->resolveIndonesianTimezone($input['clock_out_timezone'] ?? null);
        $clockInWorkType = $this->resolveWorkType($input['clock_in_work_type'] ?? null);
        $clockOutWorkType = $this->resolveWorkType($input['clock_out_work_type'] ?? null);

        $clockInLocal = $this->parseLocalDateTime((string) $input['clock_in_local'], $clockInTimezone->value, 'Format waktu Clock In tidak valid.');
        $clockOutLocal = $this->parseLocalDateTime((string) $input['clock_out_local'], $clockOutTimezone->value, 'Format waktu Clock Out tidak valid.');
        $clockInUtc = $clockInLocal->copy()->utc();
        $clockOutUtc = $clockOutLocal->copy()->utc();

        $overtimeData = null;
        if ((bool) ($input['include_overtime'] ?? false)) {
            $overtimeTimezone = $this->resolveIndonesianTimezone($input['overtime_start_timezone'] ?? null);
            $overtimeWorkType = $this->resolveWorkType($input['overtime_start_work_type'] ?? null);
            $overtimeLocal = $this->parseLocalDateTime(
                (string) ($input['overtime_start_local'] ?? ''),
                $overtimeTimezone->value,
                'Format waktu Mulai lembur tidak valid.',
            );

            $overtimeData = [
                'timezone' => $overtimeTimezone,
                'work_type' => $overtimeWorkType,
                'utc' => $overtimeLocal->copy()->utc(),
            ];
        }

        $reason = (string) $input['reason'];

        [$lockedEmployee, $correction] = DB::transaction(function () use (
            $actor,
            $employee,
            $clockInTimezone,
            $clockOutTimezone,
            $clockInWorkType,
            $clockOutWorkType,
            $clockInLocal,
            $clockInUtc,
            $clockOutUtc,
            $overtimeData,
            $reason,
        ): array {
            $lockedEmployee = $this->lockEmployeeForActor(
                $actor,
                $employee->id,
                'Anda tidak dapat mengoreksi absensi milik sendiri.',
            );

            abort_if($clockInUtc->isFuture(), 422, 'Waktu Clock In tidak boleh berada di masa depan.');
            abort_if($clockOutUtc->isFuture(), 422, 'Waktu Clock Out tidak boleh berada di masa depan.');
            abort_unless($clockOutUtc->gt($clockInUtc), 422, 'Waktu Clock Out (UTC) harus lebih akhir daripada waktu Clock In.');

            if ($overtimeData !== null) {
                abort_if($overtimeData['utc']->isFuture(), 422, 'Waktu Mulai lembur tidak boleh berada di masa depan.');
                abort_unless(
                    $overtimeData['utc']->gt($clockInUtc) && $clockOutUtc->gt($overtimeData['utc']),
                    422,
                    'Waktu Mulai lembur (UTC) harus berada di antara Clock In dan Clock Out.',
                );
            }

            $attendanceDate = $clockInLocal->toDateString();

            $reportingTimezone = (string) config('sanmal.reporting_timezone', AppTimezone::Wita->value);
            $correctionDate = Carbon::parse($attendanceDate, $reportingTimezone)->startOfDay();

            if ($lockedEmployee->joined_at !== null && $correctionDate->lt($lockedEmployee->joined_at->copy()->startOfDay())) {
                throw ValidationException::withMessages([
                    'clock_in_local' => 'Tanggal koreksi tidak boleh sebelum tanggal mulai kerja pegawai.',
                ]);
            }

            $hasEmploymentPeriods = EmploymentPeriod::query()
                ->where('employee_id', $lockedEmployee->id)
                ->exists();

            if ($hasEmploymentPeriods) {
                $isWithinEmploymentPeriod = EmploymentPeriod::query()
                    ->where('employee_id', $lockedEmployee->id)
                    ->whereDate('started_at', '<=', $correctionDate->toDateString())
                    ->where(fn ($query) => $query
                        ->whereNull('ended_at')
                        ->orWhereDate('ended_at', '>=', $correctionDate->toDateString()))
                    ->exists();

                if (! $isWithinEmploymentPeriod) {
                    throw ValidationException::withMessages([
                        'clock_in_local' => 'Tanggal koreksi berada di luar periode kerja pegawai.',
                    ]);
                }
            }

            $hasExistingSessionOnDate = AttendanceRecord::query()
                ->where('employee_id', $lockedEmployee->id)
                ->where('type', AttendanceType::ClockIn)
                ->with('approvedCorrection')
                ->get()
                ->contains(fn (AttendanceRecord $existing): bool => $existing->effectiveAttendanceDate() === $attendanceDate);

            abort_if($hasExistingSessionOnDate, 422, 'Pegawai sudah memiliki sesi absensi pada tanggal tersebut.');

            abort_if(
                (new AttendanceSessionTimeline)->overlapsExistingSession($lockedEmployee->id, $clockInUtc, $clockOutUtc),
                422,
                'Rentang waktu lupa absen bertumpuk dengan sesi absensi lain.',
            );

            $now = now();

            $correction = AttendanceCorrection::create([
                'employee_id' => $lockedEmployee->id,
                'attendance_record_id' => null,
                'session_anchor_id' => null,
                'kind' => 'forgot_full_day',
                'requested_type' => AttendanceType::ClockIn,
                'requested_recorded_at' => $clockInUtc,
                'requested_clock_out_at' => $clockOutUtc,
                'work_type' => $clockInWorkType,
                'timezone' => $clockInTimezone->value,
                'attendance_date' => $attendanceDate,
                'reason' => $reason,
                'status' => AttendanceCorrectionStatus::Approved,
                'reviewed_by' => $actor->id,
                'reviewed_at' => $now,
                'review_note' => 'Input lupa absen 1 hari penuh oleh administrator.',
            ]);

            $clockIn = AttendanceRecord::create([
                'employee_id' => $lockedEmployee->id,
                'attendance_correction_id' => $correction->id,
                'source' => AttendanceRecordSource::Correction,
                'type' => AttendanceType::ClockIn,
                'work_type' => $clockInWorkType,
                'recorded_at' => $clockInUtc,
                'timezone' => $clockInTimezone->value,
                'timezone_source' => TimezoneSource::Correction,
                'attendance_date' => $attendanceDate,
                'location_status' => GeoLocationStatus::Unavailable,
                'notes' => 'Input lupa absen oleh admin: '.$reason,
            ]);

            $correction->update(['session_anchor_id' => $clockIn->id]);

            $clockOut = AttendanceRecord::create([
                'employee_id' => $lockedEmployee->id,
                'session_anchor_id' => $clockIn->id,
                'attendance_correction_id' => $correction->id,
                'source' => AttendanceRecordSource::Correction,
                'type' => AttendanceType::ClockOut,
                'work_type' => $clockOutWorkType,
                'recorded_at' => $clockOutUtc,
                'timezone' => $clockOutTimezone->value,
                'timezone_source' => TimezoneSource::Correction,
                'attendance_date' => $attendanceDate,
                'location_status' => GeoLocationStatus::Unavailable,
                'notes' => 'Input lupa absen oleh admin: '.$reason,
            ]);

            $overtimeStart = null;
            $overtimeRequest = null;

            if ($overtimeData !== null) {
                $overtimeStart = AttendanceRecord::create([
                    'employee_id' => $lockedEmployee->id,
                    'session_anchor_id' => $clockIn->id,
                    'attendance_correction_id' => $correction->id,
                    'source' => AttendanceRecordSource::Correction,
                    'type' => AttendanceType::OvertimeStart,
                    'work_type' => $overtimeData['work_type'],
                    'recorded_at' => $overtimeData['utc'],
                    'timezone' => $overtimeData['timezone']->value,
                    'timezone_source' => TimezoneSource::Correction,
                    'attendance_date' => $attendanceDate,
                    'location_status' => GeoLocationStatus::Unavailable,
                    'notes' => 'Input lupa absen (mulai lembur) oleh admin: '.$reason,
                ]);

                $hasRejectedScheduledOvertime = OvertimeRequest::query()
                    ->where('employee_id', $lockedEmployee->id)
                    ->whereNull('clock_in_record_id')
                    ->whereDate('session_date', $attendanceDate)
                    ->where('approval_status', OvertimeApprovalStatus::Rejected->value)
                    ->lockForUpdate()
                    ->exists();

                if ($hasRejectedScheduledOvertime) {
                    throw ValidationException::withMessages([
                        'include_overtime' => 'Pengajuan lembur pada tanggal tersebut sudah ditolak dan tidak dapat disetujui melalui koreksi lupa absen.',
                    ]);
                }

                $existingScheduledOvertime = OvertimeRequest::query()
                    ->where('employee_id', $lockedEmployee->id)
                    ->whereNull('clock_in_record_id')
                    ->whereDate('session_date', $attendanceDate)
                    ->where('state', '!=', OvertimeState::Cancelled->value)
                    ->where('approval_status', '!=', OvertimeApprovalStatus::Rejected->value)
                    ->orderBy('created_at')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->first();

                $overtimeAttributes = [
                    'employee_id' => $lockedEmployee->id,
                    'session_date' => $attendanceDate,
                    'clock_in_record_id' => $clockIn->id,
                    'start_record_id' => $overtimeStart->id,
                    'clock_out_record_id' => $clockOut->id,
                    'reason' => $existingScheduledOvertime !== null ? ($existingScheduledOvertime->reason ?: $reason) : $reason,
                    'scheduled_start_at' => $existingScheduledOvertime !== null ? $existingScheduledOvertime->scheduled_start_at : $overtimeData['utc'],
                    'scheduled_end_at' => ($existingScheduledOvertime !== null ? $existingScheduledOvertime->scheduled_end_at : null) ?? $clockOutUtc,
                    'timezone' => $overtimeData['timezone']->value,
                    'state' => OvertimeState::Completed,
                    'approval_status' => OvertimeApprovalStatus::Approved,
                    'photo_confirmed_at' => $now,
                    'completed_at' => $now,
                    'decided_by' => $actor->id,
                    'decided_at' => $now,
                    'decision_note' => 'Disetujui langsung melalui input lupa absen oleh administrator.',
                    'finalization_source' => OvertimeFinalizationSource::Actual,
                    'final_start_at' => $overtimeData['utc'],
                    'final_end_at' => $clockOutUtc,
                    'finalization_reason' => 'Diinput langsung melalui koreksi lupa absen oleh admin.',
                    'finalized_by' => $actor->id,
                    'finalized_at' => $now,
                ];

                if ($existingScheduledOvertime !== null) {
                    $existingScheduledOvertime->update($overtimeAttributes);
                    $overtimeRequest = $existingScheduledOvertime;
                } else {
                    $overtimeRequest = OvertimeRequest::create($overtimeAttributes);
                }
            }

            $this->clearDailyStatusCorrection(
                employeeId: $lockedEmployee->id,
                attendanceDate: $attendanceDate,
                actorId: $actor->id,
                onlyNonPresent: false,
                clearedByAction: 'attendance.forgot_full_day_recorded',
            );

            AuditLog::record(
                auditable: $correction,
                action: 'attendance.forgot_full_day_recorded',
                oldValues: null,
                newValues: [
                    'employee_id' => $lockedEmployee->id,
                    'attendance_date' => $attendanceDate,
                    'clock_in_record_id' => $clockIn->id,
                    'clock_out_record_id' => $clockOut->id,
                    'overtime_start_record_id' => $overtimeStart?->id,
                    'overtime_request_id' => $overtimeRequest?->id,
                    'clock_in_at' => $clockInUtc->toISOString(),
                    'clock_in_timezone' => $clockInTimezone->value,
                    'clock_in_work_type' => $clockInWorkType->value,
                    'clock_out_at' => $clockOutUtc->toISOString(),
                    'clock_out_timezone' => $clockOutTimezone->value,
                    'clock_out_work_type' => $clockOutWorkType->value,
                    'reason' => $reason,
                ],
                userId: $actor->id,
            );

            return [$lockedEmployee, $correction];
        });

        SafeNotificationSender::send($lockedEmployee->user, new AttendanceCorrectedNotification($correction));

        return $correction;
    }

    /**
     * Lengkapi event Clock Out untuk sesi terbuka yang belum pulang.
     *
     * @param  array<string, mixed>  $input
     */
    public function completeClockOut(User $actor, Employee $employee, AttendanceRecord $anchor, array $input): AttendanceCorrection
    {
        $reason = (string) $input['reason'];

        [$lockedEmployee, $correction] = DB::transaction(function () use ($actor, $employee, $anchor, $input, $reason): array {
            $lockedEmployee = $this->lockEmployeeForActor(
                $actor,
                $employee->id,
                'Anda tidak dapat melengkapi absensi milik sendiri.',
            );

            $lockedAnchor = AttendanceRecord::query()
                ->whereKey($anchor->id)
                ->with('approvedCorrection')
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $lockedAnchor->employee_id === $lockedEmployee->id
                    && $lockedAnchor->type === AttendanceType::ClockIn
                    && (int) $lockedAnchor->session_anchor_id === (int) $lockedAnchor->id,
                422,
                'Sesi Clock In tidak valid untuk dilengkapi.',
            );

            $alreadyHasClockOut = $lockedAnchor->sessionEvents()
                ->where('type', AttendanceType::ClockOut)
                ->exists();

            abort_if($alreadyHasClockOut, 422, 'Sesi ini sudah memiliki event Clock Out.');

            $latestEvent = $this->attendanceSessionQuery->latestStartEvent($lockedAnchor);

            $clockOutTimezone = filled($input['clock_out_timezone'] ?? null)
                ? $this->resolveIndonesianTimezone($input['clock_out_timezone'])->value
                : $latestEvent->effectiveTimezone();

            $clockOutWorkType = filled($input['clock_out_work_type'] ?? null)
                ? $this->resolveWorkType($input['clock_out_work_type'])
                : $latestEvent->effectiveWorkType();

            $clockOutLocal = $this->parseLocalDateTime(
                (string) $input['clock_out_local'],
                $clockOutTimezone,
                'Format waktu Clock Out tidak valid.',
            );
            $clockOutUtc = $clockOutLocal->copy()->utc();

            abort_if($clockOutUtc->isFuture(), 422, 'Waktu Clock Out tidak boleh berada di masa depan.');

            (new AttendanceSessionTimeline)->assertClockOut($lockedAnchor, $clockOutUtc);

            $attendanceDate = $lockedAnchor->effectiveAttendanceDate();
            $now = now();

            $correction = AttendanceCorrection::create([
                'employee_id' => $lockedEmployee->id,
                'attendance_record_id' => null,
                'session_anchor_id' => $lockedAnchor->id,
                'kind' => 'forgot_clock_out',
                'requested_type' => AttendanceType::ClockOut,
                'requested_recorded_at' => $clockOutUtc,
                'requested_clock_out_at' => $clockOutUtc,
                'work_type' => $clockOutWorkType,
                'timezone' => $clockOutTimezone,
                'attendance_date' => $attendanceDate,
                'reason' => $reason,
                'status' => AttendanceCorrectionStatus::Approved,
                'reviewed_by' => $actor->id,
                'reviewed_at' => $now,
                'review_note' => 'Lengkapi Clock Out oleh administrator.',
            ]);

            $clockOut = AttendanceRecord::create([
                'employee_id' => $lockedEmployee->id,
                'session_anchor_id' => $lockedAnchor->id,
                'attendance_correction_id' => $correction->id,
                'source' => AttendanceRecordSource::Correction,
                'type' => AttendanceType::ClockOut,
                'work_type' => $clockOutWorkType,
                'recorded_at' => $clockOutUtc,
                'timezone' => $clockOutTimezone,
                'timezone_source' => TimezoneSource::Correction,
                'attendance_date' => $attendanceDate,
                'location_status' => GeoLocationStatus::Unavailable,
                'notes' => 'Lengkapi Clock Out oleh admin: '.$reason,
            ]);

            $this->correctionSideEffects->afterClockOutCreated($lockedAnchor, $clockOut, $correction, $actor->id);

            $this->clearDailyStatusCorrection(
                employeeId: $lockedEmployee->id,
                attendanceDate: $attendanceDate,
                actorId: $actor->id,
                onlyNonPresent: true,
                clearedByAction: 'attendance.clock_out_completed',
            );

            AuditLog::record(
                auditable: $correction,
                action: 'attendance.clock_out_completed',
                oldValues: null,
                newValues: [
                    'employee_id' => $lockedEmployee->id,
                    'session_anchor_id' => $lockedAnchor->id,
                    'clock_out_record_id' => $clockOut->id,
                    'attendance_date' => $attendanceDate,
                    'clock_out_at' => $clockOutUtc->toISOString(),
                    'timezone' => $clockOutTimezone,
                    'work_type' => $clockOutWorkType->value,
                    'reason' => $reason,
                ],
                userId: $actor->id,
            );

            return [$lockedEmployee, $correction];
        });

        SafeNotificationSender::send($lockedEmployee->user, new AttendanceCorrectedNotification($correction));

        return $correction;
    }

    /**
     * Edit jam lokal, zona waktu, dan jenis kerja event absensi tanpa menimpa bukti asli.
     *
     * @param  array<string, mixed>  $input
     * @return array{summary: array{overtime_linked: bool, session_date_moved: bool, overtime_refinalized: bool}, record: AttendanceRecord, correction: AttendanceCorrection}
     */
    public function correctEvent(User $actor, AttendanceRecord $record, array $input): array
    {
        abort_unless(
            in_array($record->type, [AttendanceType::ClockIn, AttendanceType::OvertimeStart, AttendanceType::ClockOut], true),
            422,
        );

        $reason = (string) $input['reason'];

        [$summary, $freshRecord, $correction] = DB::transaction(function () use ($actor, $record, $input, $reason): array {
            Employee::query()->whereKey($record->employee_id)->lockForUpdate()->firstOrFail();

            $locked = AttendanceRecord::query()
                ->with(['employee.user', 'approvedCorrection'])
                ->whereKey($record->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($actor->isManager(), 403, 'Anda tidak memiliki izin untuk mengoreksi timestamp absensi.');
            abort_if($locked->employee->user_id === $actor->id, 403, 'Anda tidak dapat mengoreksi timestamp absensi milik sendiri.');

            $timezone = filled($input['timezone'] ?? null)
                ? $this->resolveIndonesianTimezone($input['timezone'])->value
                : $locked->effectiveTimezone();

            $workType = filled($input['work_type'] ?? null)
                ? $this->resolveWorkType($input['work_type'])
                : $locked->effectiveWorkType();

            $correctedAt = $this->parseLocalDateTime(
                (string) $input['recorded_at_local'],
                $timezone,
                'Format timestamp koreksi tidak valid.',
            );

            abort_if($correctedAt->isFuture(), 422, 'Timestamp koreksi tidak boleh berada di masa depan.');

            $previousEffectiveAt = $locked->effectiveRecordedAt();
            $previousEffectiveTimezone = $locked->effectiveTimezone();
            $previousEffectiveWorkType = $locked->effectiveWorkType();
            $previousEffectiveDate = $locked->effectiveAttendanceDate();

            $anchor = $this->timestampCorrectionRules->resolveSessionAnchor($locked->employee_id, $locked);
            $timeline = new AttendanceSessionTimeline;

            if ($locked->type === AttendanceType::ClockIn) {
                $this->timestampCorrectionRules->assertNoClockInDateConflict($locked->employee_id, $locked->id, $correctedAt);
                $timeline->assertClockIn($anchor, $correctedAt);
            } elseif ($locked->type === AttendanceType::OvertimeStart) {
                $timeline->assertOvertimeStart($anchor, $correctedAt);
            } else {
                $this->timestampCorrectionRules->assertNoOtherClockOut($anchor, $locked->id);
                $timeline->assertClockOut($anchor, $correctedAt);
            }

            $correctedAtUtc = $correctedAt->copy()->utc();

            $correction = AttendanceCorrection::create([
                'employee_id' => $locked->employee_id,
                'attendance_record_id' => $locked->id,
                'session_anchor_id' => $anchor->id,
                'kind' => 'time_correction',
                'requested_type' => $locked->type,
                'requested_recorded_at' => $correctedAtUtc,
                'work_type' => $workType,
                'timezone' => $timezone,
                'attendance_date' => $correctedAt->toDateString(),
                'reason' => $reason,
                'status' => AttendanceCorrectionStatus::Approved,
                'reviewed_by' => $actor->id,
                'reviewed_at' => now(),
                'review_note' => 'Koreksi timestamp langsung oleh administrator.',
            ]);

            AuditLog::record(
                auditable: $correction,
                action: 'attendance.timestamp_corrected',
                oldValues: [
                    'original_recorded_at' => $locked->recorded_at->toISOString(),
                    'previous_effective_recorded_at' => $previousEffectiveAt instanceof CarbonInterface
                        ? $previousEffectiveAt->toISOString()
                        : null,
                    'previous_effective_timezone' => $previousEffectiveTimezone,
                    'previous_effective_work_type' => $previousEffectiveWorkType->value,
                    'attendance_date' => $previousEffectiveDate,
                ],
                newValues: [
                    'effective_recorded_at' => $correctedAtUtc->toISOString(),
                    'timezone' => $timezone,
                    'work_type' => $workType->value,
                    'attendance_date' => $correctedAt->toDateString(),
                    'reason' => $reason,
                    'reviewed_by' => $actor->id,
                ],
                userId: $actor->id,
            );

            $summary = $this->correctionSideEffects->afterTimestampCorrected($locked, $correction, $actor->id);

            $sessionDate = $locked->type === AttendanceType::ClockIn
                ? $correctedAt->toDateString()
                : $anchor->effectiveAttendanceDate();

            $this->clearDailyStatusCorrection(
                employeeId: $locked->employee_id,
                attendanceDate: $sessionDate,
                actorId: $actor->id,
                onlyNonPresent: true,
                clearedByAction: 'attendance.timestamp_corrected',
            );

            $freshRecord = AttendanceRecord::query()
                ->with(['employee.user', 'approvedCorrection'])
                ->findOrFail($locked->id);

            return [$summary, $freshRecord, $correction];
        });

        SafeNotificationSender::send($freshRecord->employee->user, new AttendanceCorrectedNotification($correction));

        return [
            'summary' => $summary,
            'record' => $freshRecord,
            'correction' => $correction,
        ];
    }

    /**
     * Konfirmasi status Hadir untuk hari yang memiliki pasangan Clock In + Clock Out valid
     * tanpa lembur Pending atau NeedsReview yang belum diselesaikan.
     */
    public function confirmPresent(User $actor, Employee $employee, string $attendanceDate, string $reason): DailyStatusCorrection
    {
        [$lockedEmployee, $correction] = DB::transaction(function () use ($actor, $employee, $attendanceDate, $reason): array {
            $lockedEmployee = $this->lockEmployeeForActor(
                $actor,
                $employee->id,
                'Anda tidak dapat mengoreksi status kehadiran milik sendiri.',
            );

            $daily = $this->dailyAttendanceStatusService->forEmployeeDate($lockedEmployee, $attendanceDate);
            $events = $daily['events'];

            $clockIns = $events->filter(fn (AttendanceRecord $event): bool => $event->type === AttendanceType::ClockIn);
            $clockOuts = $events->filter(fn (AttendanceRecord $event): bool => $event->type === AttendanceType::ClockOut);

            abort_unless(
                $clockIns->count() === 1 && $clockOuts->count() === 1,
                422,
                'Konfirmasi hadir hanya diizinkan apabila terdapat tepat satu pasangan Clock In dan Clock Out pada tanggal ini.',
            );

            $clockIn = $clockIns->first();
            $clockOut = $clockOuts->first();

            abort_if($clockIn === null || $clockOut === null, 422, 'Pasangan Clock In dan Clock Out tidak ditemukan.');

            abort_if(
                $clockOut->session_anchor_id !== null && (int) $clockOut->session_anchor_id !== (int) $clockIn->id,
                422,
                'Pasangan Clock In dan Clock Out tidak berada pada sesi yang sama.',
            );

            $clockInAt = $clockIn->effectiveRecordedAt();
            $clockOutAt = $clockOut->effectiveRecordedAt();

            abort_unless(
                $clockInAt instanceof CarbonInterface && $clockOutAt instanceof CarbonInterface && $clockOutAt->gt($clockInAt),
                422,
                'Waktu Clock Out harus lebih akhir daripada Clock In sebelum dapat dikonfirmasi hadir.',
            );

            $overtimeIds = $daily['overtimeRequests']->pluck('id')->all();
            if ($overtimeIds !== []) {
                $lockedOvertimes = OvertimeRequest::query()
                    ->whereIn('id', $overtimeIds)
                    ->lockForUpdate()
                    ->get();

                $blockingOvertime = $lockedOvertimes->first(fn (OvertimeRequest $overtime): bool => $overtime->state !== OvertimeState::Cancelled
                    && ($overtime->approval_status === OvertimeApprovalStatus::Pending || $overtime->state === OvertimeState::NeedsReview));

                abort_if(
                    $blockingOvertime !== null,
                    422,
                    'Masih terdapat lembur yang menunggu persetujuan atau perlu ditinjau pada tanggal ini. Selesaikan lembur terlebih dahulu di halaman Detail Lembur.',
                );
            }

            $correction = $this->upsertDailyStatusCorrection(
                lockedEmployee: $lockedEmployee,
                actor: $actor,
                attendanceDate: $attendanceDate,
                status: DailyAttendanceStatus::Present,
                reason: $reason,
                auditAction: 'attendance.daily_status_confirmed_present',
            );

            return [$lockedEmployee, $correction];
        });

        SafeNotificationSender::send($lockedEmployee->user, new AttendanceCorrectedNotification($correction));

        return $correction;
    }

    /**
     * Ubah status non-kehadiran (Izin, Sakit, atau Cuti).
     */
    public function correctNonPresentStatus(
        User $actor,
        Employee $employee,
        string $attendanceDate,
        DailyAttendanceStatus $status,
        string $reason,
    ): DailyStatusCorrection {
        abort_unless(
            in_array($status, DailyAttendanceStatus::correctionOptions(), true),
            422,
            'Status koreksi harian hanya diperbolehkan untuk Izin, Sakit, atau Cuti.',
        );

        $reportingTimezone = (string) config('sanmal.reporting_timezone', AppTimezone::Wita->value);
        $correctionDate = Carbon::parse($attendanceDate, $reportingTimezone)->startOfDay();

        if ($correctionDate->gt(Carbon::now($reportingTimezone)->startOfDay())) {
            throw ValidationException::withMessages([
                'attendance_date' => 'Tanggal koreksi status tidak boleh berada di masa depan.',
            ]);
        }

        [$lockedEmployee, $correction] = DB::transaction(function () use ($actor, $employee, $attendanceDate, $correctionDate, $status, $reason): array {
            $lockedEmployee = $this->lockEmployeeForActor(
                $actor,
                $employee->id,
                'Anda tidak dapat mengoreksi status kehadiran milik sendiri.',
            );

            if ($lockedEmployee->joined_at !== null && $correctionDate->lt($lockedEmployee->joined_at->copy()->startOfDay())) {
                throw ValidationException::withMessages([
                    'attendance_date' => 'Tanggal koreksi status tidak boleh sebelum tanggal mulai kerja pegawai.',
                ]);
            }

            $hasEmploymentPeriods = EmploymentPeriod::query()
                ->where('employee_id', $lockedEmployee->id)
                ->exists();

            if ($hasEmploymentPeriods) {
                $isWithinEmploymentPeriod = EmploymentPeriod::query()
                    ->where('employee_id', $lockedEmployee->id)
                    ->whereDate('started_at', '<=', $correctionDate->toDateString())
                    ->where(fn ($query) => $query
                        ->whereNull('ended_at')
                        ->orWhereDate('ended_at', '>=', $correctionDate->toDateString()))
                    ->exists();

                if (! $isWithinEmploymentPeriod) {
                    throw ValidationException::withMessages([
                        'attendance_date' => 'Tanggal koreksi status berada di luar periode kerja pegawai.',
                    ]);
                }
            }

            if (in_array($status, [DailyAttendanceStatus::Permission, DailyAttendanceStatus::Sick, DailyAttendanceStatus::Leave], true)) {
                $hasApprovedAttachedLeaveRequest = LeaveRequest::query()
                    ->where('employee_id', $lockedEmployee->id)
                    ->where('status', LeaveRequestStatus::Approved)
                    ->whereNotNull('attachment_path')
                    ->whereDate('start_date', '<=', $correctionDate->toDateString())
                    ->whereDate('end_date', '>=', $correctionDate->toDateString())
                    ->whereHas('leaveType', fn ($query) => $query->where('daily_status', $status->value))
                    ->exists();

                if (! $hasApprovedAttachedLeaveRequest) {
                    throw ValidationException::withMessages([
                        'status' => 'Koreksi Sakit, Cuti, atau Izin memerlukan permohonan berlampiran yang sudah disetujui dan mencakup tanggal tersebut.',
                    ]);
                }
            }

            $correction = $this->upsertDailyStatusCorrection(
                lockedEmployee: $lockedEmployee,
                actor: $actor,
                attendanceDate: $attendanceDate,
                status: $status,
                reason: $reason,
                auditAction: null,
            );

            return [$lockedEmployee, $correction];
        });

        SafeNotificationSender::send($lockedEmployee->user, new AttendanceCorrectedNotification($correction));

        return $correction;
    }

    private function lockEmployeeForActor(User $actor, int $employeeId, string $selfCorrectionMessage): Employee
    {
        abort_unless($actor->isManager(), 403, 'Anda tidak memiliki izin untuk melakukan koreksi absensi.');

        $lockedEmployee = Employee::query()
            ->with('user')
            ->whereKey($employeeId)
            ->lockForUpdate()
            ->firstOrFail();

        abort_if($lockedEmployee->user_id === $actor->id, 403, $selfCorrectionMessage);

        return $lockedEmployee;
    }

    private function resolveIndonesianTimezone(mixed $value): AppTimezone
    {
        if ($value instanceof AppTimezone) {
            abort_unless(in_array($value, AppTimezone::indonesian(), true), 422, 'Zona waktu harus dipilih dari WIB, WITA, atau WIT.');

            return $value;
        }

        $timezone = is_string($value) ? AppTimezone::tryFromString($value) : null;
        abort_unless(
            $timezone !== null && in_array($timezone, AppTimezone::indonesian(), true),
            422,
            'Zona waktu harus dipilih dari WIB, WITA, atau WIT.',
        );

        return $timezone;
    }

    private function resolveWorkType(mixed $value): WorkType
    {
        if ($value instanceof WorkType) {
            return $value;
        }

        $workType = is_string($value) ? WorkType::tryFrom($value) : null;
        abort_unless($workType !== null, 422, 'Jenis kerja harus dipilih dari Kantor atau Onsite.');

        return $workType;
    }

    private function parseLocalDateTime(string $localDateTime, string $timezone, string $errorMessage): Carbon
    {
        try {
            $parsed = Carbon::createFromFormat('!Y-m-d\\TH:i', $localDateTime, $timezone);
        } catch (\Throwable) {
            abort(422, $errorMessage);
        }

        abort_unless($parsed instanceof Carbon, 422, $errorMessage);

        return $parsed;
    }

    private function clearDailyStatusCorrection(
        int $employeeId,
        string $attendanceDate,
        int $actorId,
        bool $onlyNonPresent,
        string $clearedByAction,
    ): void {
        $existing = DailyStatusCorrection::query()
            ->where('employee_id', $employeeId)
            ->whereDate('attendance_date', $attendanceDate)
            ->lockForUpdate()
            ->first();

        if ($existing === null) {
            return;
        }

        if ($onlyNonPresent && $this->enumValue($existing->status) === DailyAttendanceStatus::Present->value) {
            return;
        }

        AuditLog::record(
            auditable: $existing,
            action: 'attendance.daily_status_cleared',
            oldValues: [
                'employee_id' => $existing->employee_id,
                'attendance_date' => $attendanceDate,
                'status' => $this->enumValue($existing->status),
                'reason' => $existing->reason,
            ],
            newValues: ['cleared_by_action' => $clearedByAction],
            userId: $actorId,
        );

        $existing->delete();
    }

    private function upsertDailyStatusCorrection(
        Employee $lockedEmployee,
        User $actor,
        string $attendanceDate,
        DailyAttendanceStatus $status,
        string $reason,
        ?string $auditAction,
    ): DailyStatusCorrection {
        $correction = DailyStatusCorrection::query()
            ->where('employee_id', $lockedEmployee->id)
            ->whereDate('attendance_date', $attendanceDate)
            ->lockForUpdate()
            ->first();

        $old = $correction ? [
            'status' => $this->enumValue($correction->status),
            'reason' => $correction->reason,
            'created_by' => $correction->created_by,
        ] : null;

        if ($correction) {
            $correction->update([
                'status' => $status,
                'reason' => $reason,
            ]);
        } else {
            $correction = DailyStatusCorrection::create([
                'employee_id' => $lockedEmployee->id,
                'attendance_date' => $attendanceDate,
                'status' => $status,
                'reason' => $reason,
                'created_by' => $actor->id,
            ]);
        }

        $resolvedAction = $auditAction ?? ($old ? 'attendance.daily_status_corrected' : 'attendance.daily_status_created');

        AuditLog::record(
            auditable: $correction,
            action: $resolvedAction,
            oldValues: $old,
            newValues: [
                'employee_id' => $lockedEmployee->id,
                'attendance_date' => $attendanceDate,
                'status' => $this->enumValue($correction->status),
                'reason' => $correction->reason,
                'created_by' => $correction->created_by,
            ],
            userId: $actor->id,
        );

        return $correction;
    }

    private function enumValue(mixed $value): string
    {
        return $value instanceof \BackedEnum ? (string) $value->value : (string) $value;
    }
}
