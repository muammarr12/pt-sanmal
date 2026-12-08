<?php

namespace App\Services\Attendance;

use App\Enums\AppTimezone;
use App\Enums\AttendanceType;
use App\Enums\DailyAttendanceStatus;
use App\Enums\GeoLocationStatus;
use App\Enums\LeaveRequestStatus;
use App\Enums\OvertimeApprovalStatus;
use App\Enums\OvertimeState;
use App\Enums\TimezoneSource;
use App\Models\AttendanceRecord;
use App\Models\DailyStatusCorrection;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\OvertimeRequest;
use App\Support\Attendance\AttendanceDateFilter;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class DailyAttendanceStatusService
{
    /**
     * Rekap harian menggabungkan bukti absensi aktual, permohonan yang disetujui,
     * dan koreksi administratif. Service ini tidak membuat event clock-in/out.
     *
     * @return array{status:string,label:string,events:Collection<int, AttendanceRecord>,leaveRequests:Collection<int, LeaveRequest>,overtimeRequests:Collection<int, OvertimeRequest>,correction:?DailyStatusCorrection,needs_review:bool,reason:?string}
     */
    public function forEmployeeDate(Employee $employee, Carbon|string $date): array
    {
        $day = Carbon::parse($date)->toDateString();
        $batch = $this->forEmployeesDateRange(collect([$employee]), $day, $day);

        return $batch[$employee->id][$day];
    }

    /**
     * Mengambil status harian untuk banyak pegawai dan rentang tanggal sekaligus dalam 4 query tetap (O(1)),
     * mencegah masalah performa N+1 query.
     *
     * @param  Collection<int, Employee>  $employees
     * @return array<int, array<string, array{status:string,label:string,events:Collection<int, AttendanceRecord>,leaveRequests:Collection<int, LeaveRequest>,overtimeRequests:Collection<int, OvertimeRequest>,correction:?DailyStatusCorrection,needs_review:bool,reason:?string}>>
     */
    public function forEmployeesDateRange(Collection $employees, Carbon|string $startDate, Carbon|string $endDate, ?string $reportingTimezone = null): array
    {
        $start = Carbon::parse($startDate)->toDateString();
        $end = Carbon::parse($endDate)->toDateString();
        $employeeIds = $employees->pluck('id')->filter()->all();

        if (empty($employeeIds)) {
            return [];
        }

        // Query 1: Filter event berdasarkan tanggal efektif anchor sesi.
        // Event lama tanpa anchor memakai tanggal efektif event itu sendiri.
        $rawEvents = AttendanceRecord::query()
            ->whereIn('employee_id', $employeeIds);
        if ($reportingTimezone !== null) {
            AttendanceDateFilter::applyInTimezone($rawEvents, $start, $end, $reportingTimezone);
        } else {
            AttendanceDateFilter::apply($rawEvents, $start, $end);
        }

        $rawEvents = $rawEvents
            ->with(['approvedCorrection', 'corrections', 'sessionCorrections', 'sessionAnchor.approvedCorrection'])
            ->orderBy('employee_id')
            ->orderBy('recorded_at')
            ->get();

        $eventsByEmployeeAndDate = collect();
        $clockInAssignedDate = [];

        foreach ($rawEvents as $event) {
            $anchor = $event->sessionAnchor;
            $assignedDate = $reportingTimezone !== null
                ? ($anchor ?? $event)->effectiveRecordedAt()->copy()->setTimezone($reportingTimezone)->toDateString()
                : ($anchor
                    ? $anchor->effectiveAttendanceDate()
                    : $event->effectiveAttendanceDate());

            if ($assignedDate >= $start && $assignedDate <= $end) {
                $key = $event->employee_id.'_'.$assignedDate;
                $eventsByEmployeeAndDate[$key] ??= collect();
                $eventsByEmployeeAndDate[$key]->push($event);

                $anchorId = $event->type === AttendanceType::ClockIn
                    ? (int) $event->id
                    : ($event->session_anchor_id !== null ? (int) $event->session_anchor_id : null);

                if ($anchorId !== null) {
                    $clockInAssignedDate[$anchorId] = $assignedDate;
                }
            }
        }

        // Koreksi dapat mengubah urutan waktu relatif antar-event.
        // Urutkan tampilan rekap memakai waktu efektif, bukan bukti waktu asli.
        $eventsByEmployeeAndDate = $eventsByEmployeeAndDate->map(
            fn (Collection $events) => $events->sort(function (AttendanceRecord $left, AttendanceRecord $right): int {
                $timeOrder = $left->effectiveRecordedAt() <=> $right->effectiveRecordedAt();

                return $timeOrder !== 0 ? $timeOrder : $left->id <=> $right->id;
            })->values(),
        );

        // Query 2: Ambil permohonan izin/cuti/sakit yang sudah disetujui
        $leaveRequestsByEmployee = LeaveRequest::query()
            ->with('leaveType')
            ->whereIn('employee_id', $employeeIds)
            ->where('status', LeaveRequestStatus::Approved)
            ->whereDate('start_date', '<=', $end)
            ->whereDate('end_date', '>=', $start)
            ->get()
            ->groupBy('employee_id');

        // Query 3: Ambil koreksi administratif
        $correctionsByEmployeeAndDate = DailyStatusCorrection::query()
            ->whereIn('employee_id', $employeeIds)
            ->whereDate('attendance_date', '>=', $start)
            ->whereDate('attendance_date', '<=', $end)
            ->get()
            ->keyBy(fn (DailyStatusCorrection $c) => $c->employee_id.'_'.$c->attendance_date->format('Y-m-d'));

        // Query 4: Ambil pengajuan lembur non-batal untuk deteksi anomali
        $clockInRecordIds = array_keys($clockInAssignedDate);
        $overtimeRequests = OvertimeRequest::query()
            ->whereIn('employee_id', $employeeIds)
            ->where('state', '!=', OvertimeState::Cancelled)
            ->where(function (Builder $query) use ($start, $end, $clockInRecordIds): void {
                $query->where(function (Builder $dateQuery) use ($start, $end): void {
                    $dateQuery->whereDate('session_date', '>=', $start)
                        ->whereDate('session_date', '<=', $end);
                });

                if ($clockInRecordIds !== []) {
                    $query->orWhereIn('clock_in_record_id', $clockInRecordIds);
                }
            })
            ->with(['startRecord.approvedCorrection', 'clockOutRecord.approvedCorrection'])
            ->get();

        $overtimeByEmployeeAndDate = collect();
        foreach ($overtimeRequests as $overtime) {
            $assignedDate = null;

            if ($overtime->clock_in_record_id !== null && isset($clockInAssignedDate[$overtime->clock_in_record_id])) {
                $assignedDate = $clockInAssignedDate[$overtime->clock_in_record_id];
            } elseif ($overtime->clock_in_record_id === null) {
                $sessionDate = $overtime->getAttribute('session_date');
                $assignedDate = $sessionDate instanceof \DateTimeInterface
                    ? $sessionDate->format('Y-m-d')
                    : null;
            }

            if ($assignedDate !== null && $assignedDate >= $start && $assignedDate <= $end) {
                $key = $overtime->employee_id.'_'.$assignedDate;
                $overtimeByEmployeeAndDate[$key] ??= collect();
                $overtimeByEmployeeAndDate[$key]->push($overtime);
            }
        }

        $result = [];
        $carbonStart = Carbon::parse($start);
        $carbonEnd = Carbon::parse($end);

        foreach ($employees as $employee) {
            $result[$employee->id] = [];
            $employeeLeaves = $leaveRequestsByEmployee->get($employee->id) ?? collect();

            for ($day = $carbonStart->copy(); $day->lte($carbonEnd); $day->addDay()) {
                $dayStr = $day->toDateString();
                $key = $employee->id.'_'.$dayStr;

                $events = $eventsByEmployeeAndDate->get($key) ?? collect();
                $correction = $correctionsByEmployeeAndDate->get($key);
                $relevantOvertime = ($overtimeByEmployeeAndDate->get($key) ?? collect())->values();

                $relevantLeaves = $employeeLeaves->filter(
                    fn (LeaveRequest $l) => $l->start_date->toDateString() <= $dayStr && $l->end_date->toDateString() >= $dayStr
                )->values();

                $result[$employee->id][$dayStr] = $this->resolveStatus(
                    $events,
                    $relevantLeaves,
                    $correction,
                    $dayStr,
                    null,
                    $relevantOvertime,
                );
            }
        }

        return $result;
    }

    /**
     * Evaluasi aturan bisnis untuk menentukan status akhir satu hari.
     *
     * @param  Collection<int, AttendanceRecord>  $events
     * @param  Collection<int, LeaveRequest>  $leaveRequests
     * @param  Collection<int, OvertimeRequest>|null  $overtimeRequests
     * @return array{status:string,label:string,events:Collection<int, AttendanceRecord>,leaveRequests:Collection<int, LeaveRequest>,overtimeRequests:Collection<int, OvertimeRequest>,correction:?DailyStatusCorrection,needs_review:bool,reason:?string}
     */
    public function resolveStatus(
        Collection $events,
        Collection $leaveRequests,
        ?DailyStatusCorrection $correction,
        ?string $date = null,
        \DateTimeInterface|string|null $asOf = null,
        ?Collection $overtimeRequests = null,
    ): array {
        $passedOvertime = ($overtimeRequests ?? collect())->values();
        $activeNonCancelledOvertime = $passedOvertime->filter(
            fn (OvertimeRequest $overtime): bool => $overtime->state !== OvertimeState::Cancelled,
        )->values();

        // Koreksi dibuat secara eksplisit oleh admin dan berisi alasan; ini adalah
        // keputusan final untuk hari tersebut, bukan event absensi buatan.
        if ($correction) {
            $status = $correction->status instanceof DailyAttendanceStatus
                ? $correction->status
                : (DailyAttendanceStatus::tryFrom((string) $correction->status) ?? DailyAttendanceStatus::Present);

            return [
                'status' => $status->value,
                'label' => $status->label(),
                'events' => $events,
                'leaveRequests' => $leaveRequests,
                'overtimeRequests' => $passedOvertime,
                'correction' => $correction,
                'needs_review' => false,
                'reason' => $correction->reason,
            ];
        }

        $hasUnverifiedGps = $events->contains(
            fn (AttendanceRecord $event): bool => $event->timezone_source !== null
                && ! in_array($event->timezone_source, [TimezoneSource::Legacy, TimezoneSource::Correction], true)
                && $event->location_status !== GeoLocationStatus::Captured,
        );

        if ($hasUnverifiedGps) {
            return $this->reviewResult(
                $events,
                $leaveRequests,
                null,
                'Bukti GPS pada salah satu event sesi tidak tersedia atau tidak terverifikasi. Riwayat perlu ditinjau admin.',
                $passedOvertime,
            );
        }

        $leaveStatuses = $leaveRequests->map(
            fn (LeaveRequest $request) => $this->statusFromLeaveType($request->leaveType),
        )->unique();

        if ($leaveStatuses->count() > 1) {
            return $this->reviewResult(
                $events,
                $leaveRequests,
                null,
                'Terdapat permohonan dengan jenis status berbeda yang disetujui pada tanggal ini.',
                $passedOvertime,
            );
        }

        if ($leaveRequests->isNotEmpty() && $events->isNotEmpty()) {
            return $this->reviewResult(
                $events,
                $leaveRequests,
                null,
                'Terdapat absensi aktual dan permohonan yang disetujui pada tanggal yang sama.',
                $passedOvertime,
            );
        }

        if ($leaveRequests->isNotEmpty()) {
            $request = $leaveRequests->first();
            $status = $this->statusFromLeaveType($request->leaveType);

            return [
                'status' => $status->value,
                'label' => $status->label(),
                'events' => $events,
                'leaveRequests' => $leaveRequests,
                'overtimeRequests' => $passedOvertime,
                'correction' => null,
                'needs_review' => false,
                'reason' => null,
            ];
        }

        if ($events->isEmpty()) {
            $overtimeAnomalyReason = $this->overtimeAnomalyReason($activeNonCancelledOvertime);
            if ($overtimeAnomalyReason !== null) {
                return $this->reviewResult($events, $leaveRequests, null, $overtimeAnomalyReason, $passedOvertime);
            }

            $status = DailyAttendanceStatus::NoRecord;

            return [
                'status' => $status->value,
                'label' => $status->label(),
                'events' => $events,
                'leaveRequests' => $leaveRequests,
                'overtimeRequests' => $passedOvertime,
                'correction' => null,
                'needs_review' => false,
                'reason' => null,
            ];
        }

        $unanchoredEvents = $events->contains(function (AttendanceRecord $event): bool {
            return in_array($event->type->value, ['clock_in', 'clock_out', 'overtime_start'], true)
                && $event->exists
                && $event->session_anchor_id === null;
        });

        if ($unanchoredEvents) {
            return $this->reviewResult(
                $events,
                $leaveRequests,
                null,
                'Terdapat event sesi lama yang belum dapat dipasangkan dengan Clock In secara pasti.',
                $passedOvertime,
            );
        }

        $clockInCount = $events->filter(fn (AttendanceRecord $event) => $event->type->value === 'clock_in')->count();
        $clockOutCount = $events->filter(fn (AttendanceRecord $event) => $event->type->value === 'clock_out')->count();

        if ($clockInCount === 0 && $clockOutCount > 0) {
            return $this->reviewResult(
                $events,
                $leaveRequests,
                null,
                'Ditemukan event tanpa Clock In anchor yang dapat diverifikasi.',
                $passedOvertime,
            );
        }

        if ($clockInCount > 1 || $clockOutCount > 1) {
            return $this->reviewResult(
                $events,
                $leaveRequests,
                null,
                'Ditemukan lebih dari satu event Clock In atau Clock Out pada tanggal sesi ini. Riwayat perlu ditinjau admin.',
                $passedOvertime,
            );
        }

        $hasIn = $clockInCount === 1;
        $hasOut = $clockOutCount === 1;

        if ($hasIn && ! $hasOut) {
            $clockInRecord = $events->first(fn (AttendanceRecord $event) => $event->type->value === 'clock_in');
            $sessionTimezone = $clockInRecord?->effectiveTimezone() ?: (string) config('sanmal.reporting_timezone', AppTimezone::Wita->value);
            $eventDate = null;
            if ($clockInRecord) {
                $attendanceDate = $clockInRecord->getAttribute('attendance_date');
                $recordedAt = $clockInRecord->getAttribute('recorded_at');

                if ($clockInRecord->relationLoaded('approvedCorrection') && $clockInRecord->approvedCorrection?->attendance_date) {
                    $eventDate = $clockInRecord->approvedCorrection->attendance_date->toDateString();
                } elseif ($attendanceDate instanceof \DateTimeInterface) {
                    $eventDate = $attendanceDate->format('Y-m-d');
                } elseif (is_string($attendanceDate) && $attendanceDate !== '') {
                    $eventDate = $attendanceDate;
                } elseif ($recordedAt !== null) {
                    $eventDate = Carbon::parse($recordedAt)->setTimezone($sessionTimezone)->format('Y-m-d');
                }
            }
            $referenceNow = $asOf
                ? Carbon::parse($asOf)->setTimezone($sessionTimezone)
                : now($sessionTimezone);
            $currentDay = $referenceNow->toDateString();
            $isToday = $date !== null ? $date === $currentDay : ($eventDate !== null && $eventDate === $currentDay);

            if (! $isToday) {
                return $this->reviewResult(
                    $events,
                    $leaveRequests,
                    null,
                    'Pegawai melakukan Clock In tetapi belum Clock Out. Riwayat perlu ditinjau admin.',
                    $passedOvertime,
                );
            }

            $openThresholdHours = (int) config('attendance.open_session_threshold_hours', 12);
            $clockInAt = $clockInRecord?->effectiveRecordedAt();
            if ($clockInAt !== null && $clockInAt->diffInMinutes($referenceNow, false) > $openThresholdHours * 60) {
                return $this->reviewResult(
                    $events,
                    $leaveRequests,
                    null,
                    'Sesi absensi terbuka melebihi '.$openThresholdHours.' jam dan belum Clock Out. Riwayat perlu ditinjau admin.',
                    $passedOvertime,
                );
            }
        }

        if ($hasIn && $hasOut) {
            $clockIn = $events->first(fn (AttendanceRecord $event) => $event->type->value === 'clock_in');
            $clockOut = $events->first(fn (AttendanceRecord $event) => $event->type->value === 'clock_out');
            $clockInAt = $clockIn?->effectiveRecordedAt();
            $clockOutAt = $clockOut?->effectiveRecordedAt();

            if (! $clockInAt || ! $clockOutAt || $clockOutAt->lte($clockInAt)) {
                return $this->reviewResult(
                    $events,
                    $leaveRequests,
                    null,
                    'Waktu Clock Out tidak lebih akhir dari Clock In. Riwayat perlu ditinjau admin.',
                    $passedOvertime,
                );
            }

            $durationMinutes = $clockInAt->diffInMinutes($clockOutAt);
            $minSessionMinutes = (int) config('attendance.min_session_duration_minutes', 60);
            if ($durationMinutes < $minSessionMinutes) {
                return $this->reviewResult(
                    $events,
                    $leaveRequests,
                    null,
                    'Durasi kerja kurang dari '.$minSessionMinutes.' menit. Riwayat perlu ditinjau admin.',
                    $passedOvertime,
                );
            }

            $activeOvertimes = $activeNonCancelledOvertime->filter(
                fn (OvertimeRequest $overtime): bool => $overtime->approval_status !== OvertimeApprovalStatus::Rejected,
            );
            $maxRegularHours = (int) config('attendance.max_regular_session_hours', 10);
            $maxOvertimeSessionHours = (int) config('attendance.max_overtime_session_hours', 16);

            if ($activeOvertimes->isEmpty() && $durationMinutes > $maxRegularHours * 60) {
                return $this->reviewResult(
                    $events,
                    $leaveRequests,
                    null,
                    'Durasi kerja melebihi '.$maxRegularHours.' jam tanpa lembur aktif. Riwayat perlu ditinjau admin.',
                    $passedOvertime,
                );
            }

            if ($activeOvertimes->isNotEmpty() && $durationMinutes > $maxOvertimeSessionHours * 60) {
                return $this->reviewResult(
                    $events,
                    $leaveRequests,
                    null,
                    'Durasi total sesi kerja melebihi '.$maxOvertimeSessionHours.' jam. Riwayat perlu ditinjau admin.',
                    $passedOvertime,
                );
            }
        }

        $overtimeAnomalyReason = $this->overtimeAnomalyReason($activeNonCancelledOvertime);
        if ($overtimeAnomalyReason !== null) {
            return $this->reviewResult($events, $leaveRequests, null, $overtimeAnomalyReason, $passedOvertime);
        }

        $status = $hasIn && $hasOut ? DailyAttendanceStatus::Present : DailyAttendanceStatus::Incomplete;

        return [
            'status' => $status->value,
            'label' => $status->label(),
            'events' => $events,
            'leaveRequests' => $leaveRequests,
            'overtimeRequests' => $passedOvertime,
            'correction' => null,
            'needs_review' => false,
            'reason' => null,
        ];
    }

    /**
     * @param  Collection<int, OvertimeRequest>  $overtimes
     */
    private function overtimeAnomalyReason(Collection $overtimes): ?string
    {
        $maxOvertimeHours = (int) config('attendance.max_overtime_duration_hours', 4);
        $maxOvertimeMinutes = $maxOvertimeHours * 60;

        foreach ($overtimes as $overtime) {
            if ($overtime->state === OvertimeState::NeedsReview) {
                return 'Terdapat lembur yang memerlukan peninjauan admin sebelum sesi dapat disetujui.';
            }

            if ($overtime->clock_out_record_id !== null && $overtime->approval_status === OvertimeApprovalStatus::Pending) {
                return 'Terdapat lembur yang telah selesai tetapi masih menunggu persetujuan admin.';
            }

            if ($overtime->clock_out_record_id !== null) {
                $durationMinutes = $this->overtimeDurationMinutes($overtime);

                if (
                    $durationMinutes !== null
                    && $durationMinutes > $maxOvertimeMinutes
                    && ($overtime->state !== OvertimeState::Completed || $overtime->approval_status !== OvertimeApprovalStatus::Approved)
                ) {
                    return 'Durasi lembur melebihi '.$maxOvertimeHours.' jam dan belum dikonfirmasi selesai/disetujui admin.';
                }
            }
        }

        return null;
    }

    private function overtimeDurationMinutes(OvertimeRequest $overtime): ?float
    {
        $start = $overtime->getAttribute('final_start_at');
        $end = $overtime->getAttribute('final_end_at');

        if ((! $start instanceof CarbonInterface || ! $end instanceof CarbonInterface) && $overtime->relationLoaded('startRecord') && $overtime->relationLoaded('clockOutRecord')) {
            $start = $overtime->startRecord?->effectiveRecordedAt();
            $end = $overtime->clockOutRecord?->effectiveRecordedAt();
        }

        if (! $start instanceof CarbonInterface || ! $end instanceof CarbonInterface || $end->lte($start)) {
            return null;
        }

        return $start->diffInMinutes($end);
    }

    /**
     * @param  Collection<int, AttendanceRecord>  $events
     * @param  Collection<int, LeaveRequest>  $leaveRequests
     * @param  Collection<int, OvertimeRequest>|null  $overtimeRequests
     * @return array{status:string,label:string,events:Collection<int, AttendanceRecord>,leaveRequests:Collection<int, LeaveRequest>,overtimeRequests:Collection<int, OvertimeRequest>,correction:?DailyStatusCorrection,needs_review:bool,reason:?string}
     */
    private function reviewResult(
        Collection $events,
        Collection $leaveRequests,
        ?DailyStatusCorrection $correction,
        string $reason,
        ?Collection $overtimeRequests = null,
    ): array {
        return [
            'status' => DailyAttendanceStatus::NeedsReview->value,
            'label' => DailyAttendanceStatus::NeedsReview->label(),
            'events' => $events,
            'leaveRequests' => $leaveRequests,
            'overtimeRequests' => $overtimeRequests ?? collect(),
            'correction' => $correction,
            'needs_review' => true,
            'reason' => $reason,
        ];
    }

    private function statusFromLeaveType(?LeaveType $leaveType): DailyAttendanceStatus
    {
        if ($leaveType?->daily_status instanceof DailyAttendanceStatus) {
            return $leaveType->daily_status;
        }

        $value = mb_strtolower($leaveType?->code ?: $leaveType?->name ?: '');

        return match (true) {
            str_contains($value, 'sakit'), str_contains($value, 'sick') => DailyAttendanceStatus::Sick,
            str_contains($value, 'cuti'), str_contains($value, 'leave') => DailyAttendanceStatus::Leave,
            default => DailyAttendanceStatus::Permission,
        };
    }

    public function label(DailyAttendanceStatus|string $status): string
    {
        if ($status instanceof DailyAttendanceStatus) {
            return $status->label();
        }

        return DailyAttendanceStatus::tryFrom($status)?->label() ?? 'Belum absen';
    }
}
