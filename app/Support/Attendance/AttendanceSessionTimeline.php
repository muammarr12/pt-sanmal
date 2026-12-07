<?php

namespace App\Support\Attendance;

use App\Enums\AttendanceType;
use App\Models\AttendanceRecord;
use Carbon\CarbonInterface;

class AttendanceSessionTimeline
{
    /**
     * Ensure the corrected Clock In stays between the previous session's
     * Clock Out and this session's Clock Out / next session's Clock In.
     */
    public function assertClockIn(AttendanceRecord $anchor, CarbonInterface $correctedAt): void
    {
        $sessions = $this->sessionsFor($anchor);
        $nextSession = null;

        foreach ($sessions as $session) {
            if ($session['id'] === $anchor->id) {
                continue;
            }

            if ($session['start']->lt($correctedAt)) {
                abort_if(
                    $session['clock_out'] === null,
                    422,
                    'Sesi sebelumnya belum memiliki Clock Out sehingga urutan waktu tidak dapat diverifikasi.'
                );
                abort_if(
                    $session['clock_out']->gte($correctedAt),
                    422,
                    'Clock In harus terjadi setelah Clock Out sesi sebelumnya.'
                );
            } elseif ($nextSession === null || $session['start']->lt($nextSession['start'])) {
                $nextSession = $session;
            }
        }

        $ownClockOut = $this->firstClockOut($anchor);
        abort_if(
            $ownClockOut && $correctedAt->gte($ownClockOut),
            422,
            'Waktu Clock In harus lebih awal daripada Clock Out pada sesi yang sama.'
        );

        $overtimeStart = $this->firstOvertimeStart($anchor);
        abort_if(
            $overtimeStart && $correctedAt->gte($overtimeStart),
            422,
            'Waktu Clock In harus lebih awal daripada Mulai lembur pada sesi yang sama.'
        );

        abort_if(
            $nextSession && $ownClockOut === null,
            422,
            'Sesi ini belum memiliki Clock Out sehingga tidak boleh mendahului sesi berikutnya.'
        );

        abort_if(
            $nextSession && $ownClockOut && $ownClockOut->gte($nextSession['start']),
            422,
            'Clock Out sesi ini harus terjadi sebelum Clock In sesi berikutnya.'
        );
    }

    /**
     * Ensure a corrected Clock Out follows its Clock In and precedes the next session.
     */
    public function assertClockOut(AttendanceRecord $anchor, CarbonInterface $correctedAt): void
    {
        $anchorStart = $this->effectiveTimestamp($anchor);

        abort_if(
            $correctedAt->lte($anchorStart),
            422,
            'Waktu Clock Out harus lebih akhir daripada Clock In pada sesi yang sama.'
        );

        $overtimeStart = $this->firstOvertimeStart($anchor);
        abort_if(
            $overtimeStart && $correctedAt->lte($overtimeStart),
            422,
            'Waktu Clock Out harus lebih akhir daripada Mulai lembur pada sesi yang sama.'
        );

        $sessions = collect($this->sessionsFor($anchor));
        $previousSession = $sessions
            ->filter(fn (array $session): bool => $session['id'] !== $anchor->id
                && $session['start']->lt($anchorStart))
            ->sortByDesc(fn (array $session): int => $session['start']->getTimestamp())
            ->first();

        abort_if(
            $previousSession && $previousSession['clock_out'] === null,
            422,
            'Sesi sebelumnya belum memiliki Clock Out sehingga urutan waktu tidak dapat diverifikasi.'
        );
        abort_if(
            $previousSession && $previousSession['clock_out']->gte($anchorStart),
            422,
            'Clock In harus terjadi setelah Clock Out sesi sebelumnya.'
        );

        $nextSession = $sessions
            ->filter(fn (array $session): bool => $session['id'] !== $anchor->id
                && $session['start']->gt($anchorStart))
            ->sortBy(fn (array $session): int => $session['start']->getTimestamp())
            ->first();

        abort_if(
            $nextSession && $correctedAt->gte($nextSession['start']),
            422,
            'Clock Out harus terjadi sebelum Clock In sesi berikutnya.'
        );
    }

    /**
     * Pastikan Mulai lembur berada di antara Clock In dan Clock Out sesi yang sama.
     */
    public function assertOvertimeStart(AttendanceRecord $anchor, CarbonInterface $correctedAt): void
    {
        abort_if(
            $correctedAt->lte($this->effectiveTimestamp($anchor)),
            422,
            'Waktu Mulai lembur harus lebih akhir daripada Clock In pada sesi yang sama.'
        );

        $clockOut = $this->firstClockOut($anchor);
        abort_if(
            $clockOut && $correctedAt->gte($clockOut),
            422,
            'Waktu Mulai lembur harus lebih awal daripada Clock Out pada sesi yang sama.'
        );
    }

    /**
     * Cek apakah rentang waktu bertumpuk dengan sesi absensi yang ada.
     * Sesi terbuka (Clock In tanpa Clock Out) dianggap berlangsung sampai sekarang.
     */
    public function overlapsExistingSession(int $employeeId, CarbonInterface $start, CarbonInterface $end): bool
    {
        $now = now();

        foreach ($this->sessionsForEmployee($employeeId) as $session) {
            $sessionStart = $session['start'];
            $sessionEnd = $session['clock_out'] ?? $now;

            if ($start->lt($sessionEnd) && $end->gt($sessionStart)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<int, array{id: int, start: CarbonInterface, clock_out: ?CarbonInterface}>
     */
    private function sessionsFor(AttendanceRecord $anchor): array
    {
        return $this->sessionsForEmployee($anchor->employee_id);
    }

    /**
     * @return array<int, array{id: int, start: CarbonInterface, clock_out: ?CarbonInterface}>
     */
    private function sessionsForEmployee(int $employeeId): array
    {
        return AttendanceRecord::query()
            ->where('employee_id', $employeeId)
            ->where('type', AttendanceType::ClockIn)
            ->whereColumn('session_anchor_id', 'id')
            ->with(['approvedCorrection', 'sessionEvents' => fn ($query) => $query
                ->where('type', AttendanceType::ClockOut)
                ->with('approvedCorrection')])
            ->get()
            ->map(function (AttendanceRecord $session): array {
                $clockOutEvent = $session->sessionEvents
                    ->sortBy(fn (AttendanceRecord $event): int => $this->effectiveTimestamp($event)->getTimestamp())
                    ->first();

                return [
                    'id' => $session->id,
                    'start' => $this->effectiveTimestamp($session),
                    'clock_out' => $clockOutEvent ? $this->effectiveTimestamp($clockOutEvent) : null,
                ];
            })
            ->all();
    }

    private function firstClockOut(AttendanceRecord $anchor): ?CarbonInterface
    {
        $event = $anchor->sessionEvents()
            ->where('type', AttendanceType::ClockOut)
            ->with('approvedCorrection')
            ->get()
            ->sortBy(fn (AttendanceRecord $record): int => $this->effectiveTimestamp($record)->getTimestamp())
            ->first();

        return $event ? $this->effectiveTimestamp($event) : null;
    }

    private function firstOvertimeStart(AttendanceRecord $anchor): ?CarbonInterface
    {
        $event = $anchor->sessionEvents()
            ->where('type', AttendanceType::OvertimeStart)
            ->with('approvedCorrection')
            ->get()
            ->sortBy(fn (AttendanceRecord $record): int => $this->effectiveTimestamp($record)->getTimestamp())
            ->first();

        return $event ? $this->effectiveTimestamp($event) : null;
    }

    private function effectiveTimestamp(AttendanceRecord $record): CarbonInterface
    {
        /** @var CarbonInterface $timestamp */
        $timestamp = $record->effectiveRecordedAt();

        return $timestamp;
    }
}
