<?php

namespace App\Support\Attendance;

use App\Enums\AttendanceCorrectionKind;
use App\Enums\AttendanceCorrectionStatus;
use App\Enums\AttendanceType;
use App\Enums\LeaveRequestStatus;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Queries\Attendance\AttendanceSessionQuery;
use Carbon\CarbonInterface;

/**
 * Aturan bisnis bersama untuk pengajuan "lupa absen" (ForgotFullDay dan
 * ForgotOvertimeStart). Dipakai form saat mengajukan dan handler saat
 * menyetujui (validasi ulang). Setiap aturan punya versi `*BlockReason`
 * (mengembalikan alasan atau null) dan `assert*` (abort 422).
 */
class ForgottenAttendanceRules
{
    public function __construct(
        private readonly AttendanceSessionQuery $sessionQuery,
        private readonly AttendanceSessionTimeline $timeline,
    ) {}

    /**
     * Alasan blokir pengajuan lupa absen satu hari, atau null jika boleh diajukan.
     *
     * Aturan:
     * - jam pulang setelah jam masuk dan paling lama 24 jam;
     * - keduanya tidak di masa depan;
     * - tanggal lokal tidak sebelum joined_at pegawai;
     * - hari itu belum punya Clock In;
     * - tidak bertumpuk dengan sesi lain;
     * - satu pengajuan menunggu per pegawai per tanggal;
     * - cuti/izin Approved pada tanggal itu menolak (Pending tidak memblokir);
     * - koreksi status harian admin tidak memblokir.
     */
    public function fullDayBlockReason(
        Employee $employee,
        CarbonInterface $clockInAt,
        CarbonInterface $clockOutAt,
        string $timezone,
        ?int $excludeCorrectionId = null,
    ): ?string {
        if ($clockOutAt->lte($clockInAt)) {
            return __('Jam pulang harus lebih akhir dari jam masuk.');
        }

        if ($clockOutAt->gt($clockInAt->copy()->addDay())) {
            return __('Jangka waktu paling lama 24 jam.');
        }

        $now = now();
        if ($clockInAt->isFuture() || $clockOutAt->isFuture()) {
            return __('Jam masuk dan jam pulang tidak boleh di masa depan.');
        }

        $attendanceDate = $clockInAt->copy()->setTimezone($timezone)->toDateString();

        $joinedAt = $employee->joined_at;
        if ($joinedAt !== null && $attendanceDate < $joinedAt->toDateString()) {
            return __('Tanggal tidak boleh sebelum tanggal bergabung pegawai.');
        }

        if ($this->sessionQuery->hasClockInOnDate($employee, $attendanceDate)) {
            return __('Hari ini sudah memiliki Clock In.');
        }

        if ($this->timeline->overlapsExistingSession($employee->id, $clockInAt, $clockOutAt)) {
            return __('Waktu yang diminta bertumpuk dengan sesi absensi lain.');
        }

        $pendingSameDay = AttendanceCorrection::query()
            ->where('employee_id', $employee->id)
            ->where('kind', AttendanceCorrectionKind::ForgotFullDay)
            ->where('status', AttendanceCorrectionStatus::Pending)
            ->when($excludeCorrectionId !== null, fn ($query) => $query->where('id', '!=', $excludeCorrectionId))
            ->whereDate('attendance_date', $attendanceDate)
            ->exists();

        if ($pendingSameDay) {
            return __('Sudah ada pengajuan lupa absen satu hari yang menunggu pada tanggal ini.');
        }

        $approvedLeave = LeaveRequest::query()
            ->where('employee_id', $employee->id)
            ->where('status', LeaveRequestStatus::Approved)
            ->whereDate('start_date', '<=', $attendanceDate)
            ->whereDate('end_date', '>=', $attendanceDate)
            ->exists();

        if ($approvedLeave) {
            return __('Tanggal ini sudah memiliki izin/cuti yang disetujui.');
        }

        return null;
    }

    public function assertFullDay(
        Employee $employee,
        CarbonInterface $clockInAt,
        CarbonInterface $clockOutAt,
        string $timezone,
        ?int $excludeCorrectionId = null,
    ): void {
        abort_if(
            ($reason = $this->fullDayBlockReason($employee, $clockInAt, $clockOutAt, $timezone, $excludeCorrectionId)) !== null,
            422,
            $reason,
        );
    }

    /**
     * Alasan blokir pengajuan lupa mulai lembur, atau null jika boleh diajukan.
     *
     * Aturan:
     * - sesi sudah punya Clock Out;
     * - belum punya event Mulai lembur;
     * - jam mulai di antara jam masuk dan jam pulang efektif sesi;
     * - tidak di masa depan;
     * - tidak ada pengajuan serupa menunggu.
     */
    public function overtimeStartBlockReason(
        Employee $employee,
        AttendanceRecord $anchor,
        CarbonInterface $requestedStartAt,
        ?int $excludeCorrectionId = null,
    ): ?string {
        $clockOut = $anchor->sessionEvents()
            ->where('type', AttendanceType::ClockOut)
            ->with('approvedCorrection')
            ->get()
            ->sortBy(fn (AttendanceRecord $event): int => $event->effectiveRecordedAt()->getTimestamp())
            ->first();

        if ($clockOut === null) {
            return __('Sesi belum memiliki Clock Out.');
        }

        $existingOvertimeStart = $anchor->sessionEvents()
            ->where('type', AttendanceType::OvertimeStart)
            ->with('approvedCorrection')
            ->get()
            ->sortBy(fn (AttendanceRecord $event): int => $event->effectiveRecordedAt()->getTimestamp())
            ->first();

        if ($existingOvertimeStart !== null) {
            return __('Sesi sudah memiliki event Mulai lembur.');
        }

        $anchorStart = $anchor->effectiveRecordedAt();
        $clockOutEffective = $clockOut->effectiveRecordedAt();

        if ($requestedStartAt->lte($anchorStart)) {
            return __('Jam mulai harus lebih akhir dari Clock In sesi.');
        }

        if ($requestedStartAt->gte($clockOutEffective)) {
            return __('Jam mulai harus lebih awal dari Clock Out sesi.');
        }

        if ($requestedStartAt->isFuture()) {
            return __('Jam mulai tidak boleh di masa depan.');
        }

        $pending = AttendanceCorrection::query()
            ->where('employee_id', $employee->id)
            ->where('session_anchor_id', $anchor->id)
            ->where('kind', AttendanceCorrectionKind::ForgotOvertimeStart)
            ->where('status', AttendanceCorrectionStatus::Pending)
            ->when($excludeCorrectionId !== null, fn ($query) => $query->where('id', '!=', $excludeCorrectionId))
            ->exists();

        if ($pending) {
            return __('Sudah ada pengajuan lupa mulai lembur yang menunggu untuk sesi ini.');
        }

        return null;
    }

    public function assertOvertimeStart(
        Employee $employee,
        AttendanceRecord $anchor,
        CarbonInterface $requestedStartAt,
        ?int $excludeCorrectionId = null,
    ): void {
        abort_if(
            ($reason = $this->overtimeStartBlockReason($employee, $anchor, $requestedStartAt, $excludeCorrectionId)) !== null,
            422,
            $reason,
        );
    }

    /**
     * Pemeriksaan tingkat sesi (tanpa jam) untuk menentukan tombol "Lupa mulai
     * lembur" di Riwayat. Sesi memenuhi syarat bila sudah punya Clock Out,
     * belum punya event Mulai lembur, dan tidak ada pengajuan serupa menunggu.
     */
    public function canRequestOvertimeStart(Employee $employee): bool
    {
        $open = $this->sessionQuery->openSession($employee);
        if ($open === null) {
            return false;
        }

        $clockOut = $open->sessionEvents()
            ->where('type', AttendanceType::ClockOut)
            ->with('approvedCorrection')
            ->get()
            ->sortBy(fn (AttendanceRecord $event): int => $event->effectiveRecordedAt()->getTimestamp())
            ->first();

        if ($clockOut === null) {
            return false;
        }

        $existingOvertimeStart = $open->sessionEvents()
            ->where('type', AttendanceType::OvertimeStart)
            ->with('approvedCorrection')
            ->get()
            ->sortBy(fn (AttendanceRecord $event): int => $event->effectiveRecordedAt()->getTimestamp())
            ->first();

        if ($existingOvertimeStart !== null) {
            return false;
        }

        $pending = AttendanceCorrection::query()
            ->where('employee_id', $employee->id)
            ->where('session_anchor_id', $open->id)
            ->where('kind', AttendanceCorrectionKind::ForgotOvertimeStart)
            ->where('status', AttendanceCorrectionStatus::Pending)
            ->exists();

        return ! $pending;
    }

    /**
     * Cek apakah rentang waktu bertumpuk dengan sesi absensi yang ada.
     * Sesi terbuka (Clock In tanpa Clock Out) dianggap berlangsung sampai sekarang.
     */
    public function overlapsExistingSession(int $employeeId, CarbonInterface $start, CarbonInterface $end): bool
    {
        return $this->timeline->overlapsExistingSession($employeeId, $start, $end);
    }
}
