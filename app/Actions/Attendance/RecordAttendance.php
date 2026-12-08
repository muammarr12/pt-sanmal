<?php

namespace App\Actions\Attendance;

use App\Enums\AppTimezone;
use App\Enums\AttendanceType;
use App\Enums\GeoLocationStatus;
use App\Enums\OvertimeApprovalStatus;
use App\Enums\OvertimeFinalizationSource;
use App\Enums\OvertimeState;
use App\Enums\TimezoneSource;
use App\Enums\WorkType;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\OvertimeRequest;
use App\Queries\Attendance\AttendanceSessionQuery;
use App\Services\Attendance\AttendanceFindingDetector;
use App\Support\Attendance\AttendanceEvidence;
use App\Support\Attendance\AttendanceSelfie;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecordAttendance
{
    public const DEFAULT_TIMEZONE = AppTimezone::Wita->value;

    public function __construct(
        private readonly AttendanceFindingDetector $attendanceFindingDetector,
        private readonly AttendanceSessionQuery $attendanceSessionQuery,
    ) {}

    public function handle(
        Employee $employee,
        AttendanceType $type,
        ?WorkType $workType,
        ?float $latitude,
        ?float $longitude,
        ?float $accuracy,
        UploadedFile $selfie,
        ?string $addressSnapshot = null,
        ?CarbonInterface $capturedAt = null,
        ?AppTimezone $timezone = null,
    ): AttendanceRecord {
        // Validasi ulang agar koordinat yang dikirim tetap lengkap dan memenuhi
        // batas akurasi. Seluruh bukti lokasi boleh kosong jika GPS gagal.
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
                $employee, $type, $workType,
                $latitude, $longitude, $accuracy, $selfie, $addressSnapshot, $capturedAt, $timezone, &$storedPath
            ) {
                Employee::query()->whereKey($employee->id)->lockForUpdate()->firstOrFail();

                $open = $this->attendanceSessionQuery->openSession($employee);
                $overtime = null;
                $now = now();

                if ($type === AttendanceType::ClockIn) {
                    if ($open) {
                        $this->fail('form', 'Anda sudah clock-in dan belum clock-out.');
                    }

                    if ($workType === null) {
                        $this->fail('workType', 'Jenis lokasi kerja wajib dipilih.');
                    }

                    $selectedTimezone = $timezone ?? AppTimezone::Wita;
                    if (! in_array($selectedTimezone, AppTimezone::indonesian(), true)) {
                        $this->fail('timezone', 'Zona waktu harus dipilih dari WIB, WITA, atau WIT.');
                    }

                    $resolvedTimezone = $selectedTimezone->value;
                    $timezoneSource = TimezoneSource::Manual;
                    $attendanceDate = $now->copy()->setTimezone($resolvedTimezone)->toDateString();

                    if ($this->attendanceSessionQuery->hasClockInOnDate($employee, $attendanceDate)) {
                        $this->fail('form', 'Anda sudah menggunakan sesi absensi untuk tanggal ini. Setelah Clock Out, Anda tidak dapat Clock In lagi pada tanggal yang sama.');
                    }
                } elseif ($type === AttendanceType::ClockOut) {
                    if ($open === null) {
                        $this->fail('form', 'Tidak ada clock-in yang perlu ditutup. Lakukan clock-in terlebih dahulu.');
                    }

                    $latestRecord = $open->sessionEvents()
                        ->with('approvedCorrection')
                        ->whereIn('type', [AttendanceType::ClockIn->value, AttendanceType::OvertimeStart->value])
                        ->orderByDesc('recorded_at')
                        ->orderByDesc('id')
                        ->first();
                    $latestEvent = $latestRecord instanceof AttendanceRecord ? $latestRecord : $open;

                    $workType ??= $latestEvent->effectiveWorkType();

                    if ($timezone !== null) {
                        $selectedTimezone = $timezone;
                    } else {
                        $fallbackTimezone = AppTimezone::tryFromString($latestEvent->effectiveTimezone());
                        $selectedTimezone = ($fallbackTimezone !== null && in_array($fallbackTimezone, AppTimezone::indonesian(), true))
                            ? $fallbackTimezone
                            : AppTimezone::Wita;
                    }

                    if (! in_array($selectedTimezone, AppTimezone::indonesian(), true)) {
                        $this->fail('timezone', 'Zona waktu harus dipilih dari WIB, WITA, atau WIT.');
                    }

                    $resolvedTimezone = $selectedTimezone->value;
                    $timezoneSource = TimezoneSource::Manual;
                    $attendanceDate = $open->effectiveAttendanceDate();

                    $overtime = OvertimeRequest::query()
                        ->where('employee_id', $employee->id)
                        ->where('clock_in_record_id', $open->id)
                        ->whereNotIn('state', [OvertimeState::Completed->value, OvertimeState::Cancelled->value])
                        ->orderByDesc('scheduled_start_at')
                        ->lockForUpdate()
                        ->first();

                    if (
                        $overtime
                        && $overtime->start_record_id === null
                        && $overtime->state !== OvertimeState::NeedsReview
                        && $overtime->approval_status !== OvertimeApprovalStatus::Rejected
                    ) {
                        // Pilihan C: clock-out ditolak sejak jadwal masih aktif, termasuk sebelum
                        // waktu mulai. Pegawai harus membatalkan pengajuan secara eksplisit.
                        $this->fail(
                            'form',
                            $overtime->scheduled_start_at->isFuture()
                                ? 'Anda masih memiliki jadwal lembur. Batalkan Lembur terlebih dahulu sebelum absen pulang.'
                                : 'Jadwal lembur sudah tiba. Konfirmasi Lembur atau Batalkan Lembur terlebih dahulu sebelum absen pulang.'
                        );
                    }
                } else {
                    $this->fail('form', 'Jenis event absensi tidak valid untuk proses ini.');
                }

                $storedPath = AttendanceSelfie::store($selfie, $employee->id, $now);

                $record = AttendanceRecord::create([
                    'employee_id' => $employee->id,
                    'session_anchor_id' => $type === AttendanceType::ClockOut ? ($open->session_anchor_id ?? $open->id) : null,
                    'type' => $type,
                    'work_type' => $workType,
                    'recorded_at' => $now,
                    'captured_at' => $capturedAt,
                    'timezone' => $resolvedTimezone,
                    'timezone_source' => $timezoneSource,
                    'attendance_date' => $attendanceDate,
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                    'accuracy_m' => $accuracy,
                    'location_status' => $latitude !== null && $longitude !== null && $accuracy !== null ? GeoLocationStatus::Captured : GeoLocationStatus::Unavailable,
                    'address_snapshot' => $addressSnapshot,
                    'selfie_path' => $storedPath,
                ]);

                if ($type === AttendanceType::ClockIn) {
                    $record->forceFill(['session_anchor_id' => $record->id])->save();

                    // Kaitkan pengajuan yang dibuat sebelum clock-in ke sesi pada tanggal target.
                    // Kaitkan jadwal yang mulai dalam jendela sesi teknis (maks. 24 jam),
                    // termasuk jadwal setelah tengah malam pada sesi yang sama.
                    $sessionDate = $record->effectiveAttendanceDate();
                    $dayStartUtc = $now->copy()->setTimezone($resolvedTimezone)->startOfDay()->utc();
                    $dayEndUtc = $dayStartUtc->copy()->addDay();

                    $scheduledOvertime = OvertimeRequest::query()
                        ->where('employee_id', $employee->id)
                        ->whereNull('clock_in_record_id')
                        ->where(function (Builder $query) use ($sessionDate, $dayStartUtc, $dayEndUtc): void {
                            $query->whereDate('session_date', $sessionDate)
                                ->orWhere(function (Builder $legacy) use ($dayStartUtc, $dayEndUtc): void {
                                    $legacy->whereNull('session_date')
                                        ->where('scheduled_start_at', '>=', $dayStartUtc)
                                        ->where('scheduled_start_at', '<', $dayEndUtc);
                                });
                        })
                        // Kaitkan juga pengajuan yang sudah dibatalkan sebelum clock-in.
                        // Riwayat tersebut tetap menghabiskan jatah satu pengajuan per sesi.
                        ->orderBy('created_at')
                        ->orderBy('id')
                        ->lockForUpdate()
                        ->first();

                    $scheduledOvertime?->update([
                        'clock_in_record_id' => $record->id,
                        'session_date' => $sessionDate,
                        'timezone' => $resolvedTimezone,
                    ]);
                }

                if (
                    $type === AttendanceType::ClockOut
                    && $overtime
                    && ($overtime->start_record_id !== null || $overtime->state === OvertimeState::NeedsReview)
                ) {
                    if ($overtime->start_record_id !== null) {
                        $overtime->loadMissing('startRecord.approvedCorrection');
                        $finalStart = $overtime->startRecord?->effectiveRecordedAt()?->copy();
                        $finalEnd = $record->recorded_at->copy();
                        $hasValidRange = $finalStart !== null && $finalEnd->gt($finalStart);
                        $maxMinutes = (int) config('attendance.max_overtime_duration_hours', 4) * 60;
                        $exceedsMaxDuration = $hasValidRange && (int) $finalStart->diffInMinutes($finalEnd) > $maxMinutes;

                        $overtime->update([
                            'state' => ($overtime->approval_status === OvertimeApprovalStatus::Rejected || $exceedsMaxDuration || ! $hasValidRange)
                                ? OvertimeState::NeedsReview
                                : OvertimeState::Completed,
                            'clock_out_record_id' => $record->id,
                            'completed_at' => $now,
                            'final_start_at' => $hasValidRange ? $finalStart : null,
                            'final_end_at' => $hasValidRange ? $finalEnd : null,
                            'finalization_source' => $hasValidRange ? OvertimeFinalizationSource::Actual : null,
                            'finalized_at' => $hasValidRange ? $now : null,
                            'finalized_by' => null,
                        ]);
                    } else {
                        $overtime->update([
                            'state' => OvertimeState::NeedsReview,
                            'clock_out_record_id' => $record->id,
                        ]);
                    }
                }

                if ($type === AttendanceType::ClockOut) {
                    $this->attendanceFindingDetector->closeForSession($open);
                }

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
