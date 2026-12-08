<?php

namespace App\Actions\Overtime;

use App\Enums\AppTimezone;
use App\Enums\AttendanceType;
use App\Enums\GeoLocationStatus;
use App\Enums\OvertimeApprovalStatus;
use App\Enums\OvertimeState;
use App\Enums\TimezoneSource;
use App\Enums\WorkType;
use App\Models\AttendanceRecord;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\OvertimeRequest;
use App\Queries\Attendance\AttendanceSessionQuery;
use App\Support\Attendance\AttendanceEvidence;
use App\Support\Attendance\AttendanceSelfie;
use Carbon\CarbonInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ConfirmOvertimeStart
{
    public function __construct(
        private readonly AttendanceSessionQuery $attendanceSessionQuery,
    ) {}

    public function handle(
        Employee $employee,
        OvertimeRequest $overtime,
        ?float $latitude,
        ?float $longitude,
        ?float $accuracy,
        ?string $addressSnapshot,
        UploadedFile $selfie,
        ?CarbonInterface $capturedAt = null,
        ?WorkType $workType = null,
        ?AppTimezone $timezone = null,
    ): AttendanceRecord {
        AttendanceEvidence::validate([
            'latitude' => $latitude,
            'longitude' => $longitude,
            'accuracy' => $accuracy,
            'address_snapshot' => $addressSnapshot,
            'selfie' => $selfie,
        ]);

        $storedPath = null;

        try {
            return DB::transaction(function () use (
                $employee, $overtime, $latitude, $longitude, $accuracy,
                $addressSnapshot, $selfie, $capturedAt, $workType, $timezone, &$storedPath
            ) {
                Employee::query()->whereKey($employee->id)->lockForUpdate()->firstOrFail();

                $locked = OvertimeRequest::query()
                    ->whereKey($overtime->id)
                    ->where('employee_id', $employee->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($locked->approval_status === OvertimeApprovalStatus::Rejected) {
                    $this->fail('form', 'Pengajuan lembur ditolak admin dan tidak dapat dimulai. Hubungi admin jika ada event yang perlu ditinjau.');
                }

                if (in_array($locked->state, [OvertimeState::Scheduled, OvertimeState::AwaitingPhoto], true) === false
                    || $locked->start_record_id !== null) {
                    $this->fail('form', 'Pengajuan ini tidak lagi menunggu konfirmasi foto lembur.');
                }

                if ($locked->scheduled_start_at->isFuture()) {
                    $this->fail('form', 'Waktu lembur belum tiba. Foto konfirmasi belum dapat dikirim.');
                }

                if ($locked->clock_in_record_id === null) {
                    $this->fail('form', 'Anda belum melakukan clock-in untuk sesi lembur ini. Lakukan clock-in terlebih dahulu.');
                }

                $clockIn = $locked->clockInRecord()->with('approvedCorrection')->first();
                if (! $clockIn instanceof AttendanceRecord) {
                    $this->fail('form', 'Sesi clock-in untuk pengajuan lembur ini tidak ditemukan. Hubungi admin untuk peninjauan.');
                }

                $open = $this->attendanceSessionQuery->openSession($employee);
                if ($open === null || $open->id !== $clockIn->id) {
                    $this->fail('form', 'Sesi kerja sudah tidak aktif. Hubungi admin untuk peninjauan.');
                }

                $resolvedWorkType = $workType ?? $clockIn->effectiveWorkType();
                if ($timezone !== null) {
                    $selectedTimezone = $timezone;
                } else {
                    $fallbackTimezone = AppTimezone::tryFromString($clockIn->effectiveTimezone());
                    $selectedTimezone = ($fallbackTimezone !== null && in_array($fallbackTimezone, AppTimezone::indonesian(), true))
                        ? $fallbackTimezone
                        : AppTimezone::Wita;
                }

                if (! in_array($selectedTimezone, AppTimezone::indonesian(), true)) {
                    $this->fail('timezone', 'Zona waktu harus dipilih dari WIB, WITA, atau WIT.');
                }

                $now = now();
                $storedPath = AttendanceSelfie::store($selfie, $employee->id, $now);

                $record = AttendanceRecord::create([
                    'employee_id' => $employee->id,
                    'session_anchor_id' => $clockIn->session_anchor_id ?? $clockIn->id,
                    'type' => AttendanceType::OvertimeStart,
                    'work_type' => $resolvedWorkType,
                    'recorded_at' => $now,
                    'captured_at' => $capturedAt,
                    'timezone' => $selectedTimezone->value,
                    'timezone_source' => TimezoneSource::Manual,
                    'attendance_date' => $clockIn->effectiveAttendanceDate(),
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                    'accuracy_m' => $accuracy,
                    'location_status' => $latitude !== null && $longitude !== null && $accuracy !== null ? GeoLocationStatus::Captured : GeoLocationStatus::Unavailable,
                    'address_snapshot' => $addressSnapshot,
                    'selfie_path' => $storedPath,
                ]);

                $old = [
                    'state' => $locked->state->value,
                    'photo_confirmed_at' => null,
                    'start_record_id' => null,
                    'timezone' => $locked->timezone,
                ];

                $locked->update([
                    'state' => OvertimeState::InProgress,
                    'photo_confirmed_at' => $now,
                    'start_record_id' => $record->id,
                    'timezone' => $selectedTimezone->value,
                ]);

                AuditLog::record(
                    auditable: $locked,
                    action: 'overtime.photo_confirmed',
                    oldValues: $old,
                    newValues: [
                        'state' => $locked->state->value,
                        'photo_confirmed_at' => $locked->photo_confirmed_at->toISOString(),
                        'start_record_id' => $record->id,
                        'timezone' => $selectedTimezone->value,
                    ],
                );

                return $record;
            });
        } catch (\Throwable $exception) {
            try {
                AttendanceSelfie::delete($storedPath);
            } catch (\Throwable $cleanupException) {
                report($cleanupException);
            }

            throw $exception;
        }
    }

    private function fail(string $key, string $message): never
    {
        throw ValidationException::withMessages([$key => $message]);
    }
}
