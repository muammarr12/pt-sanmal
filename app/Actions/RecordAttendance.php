<?php

namespace App\Actions;

use App\Enums\AttendanceType;
use App\Enums\GeoLocationStatus;
use App\Enums\LocationType;
use App\Enums\OvertimeApprovalStatus;
use App\Enums\OvertimeState;
use App\Enums\SelfieSource;
use App\Enums\SnapshotSource;
use App\Enums\TimezoneSource;
use App\Enums\WorkType;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\Location;
use App\Models\OvertimeRequest;
use App\Models\Project;
use App\Services\AttendanceFindingDetector;
use App\Services\AttendanceTimezoneResolver;
use App\Support\AttendanceEvidence;
use App\Support\AttendanceSelfie;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecordAttendance
{
    public const DEFAULT_TIMEZONE = 'Asia/Makassar';

    public function __construct(
        private readonly AttendanceTimezoneResolver $timezoneResolver,
        private readonly AttendanceFindingDetector $attendanceFindingDetector,
    ) {}

    /** Sesi kerja terakhir yang belum ditutup clock-out. Event mulai lembur tidak menutup sesi. */
    public static function openSession(Employee $employee): ?AttendanceRecord
    {
        return AttendanceRecord::query()
            ->where('employee_id', $employee->id)
            ->where('type', AttendanceType::ClockIn)
            ->whereColumn('session_anchor_id', 'id')
            ->whereDoesntHave('sessionEvents', fn (Builder $query) => $query
                ->where('type', AttendanceType::ClockOut))
            ->with(['location', 'project.client', 'approvedCorrection'])
            ->orderByDesc('recorded_at')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * Whether this employee already started a session on the given local attendance date.
     * Approved timestamp corrections are respected without mutating the original event.
     */
    public static function hasClockInOnDate(Employee $employee, string $date): bool
    {
        return AttendanceRecord::query()
            ->where('employee_id', $employee->id)
            ->where('type', AttendanceType::ClockIn)
            ->where(function (Builder $query) use ($date): void {
                $query->where(function (Builder $original) use ($date): void {
                    $original->whereDate('attendance_date', $date)
                        ->whereDoesntHave('approvedCorrection');
                })->orWhereHas('approvedCorrection', fn (Builder $correction) => $correction
                    ->whereDate('attendance_date', $date));
            })
            ->exists();
    }

    /** @return Builder<Project> */
    public static function availableForAttendance(): Builder
    {
        return Project::query()
            ->active()
            ->whereHas('client')
            ->whereHas('location', fn (Builder $location) => $location
                ->where('type', LocationType::Site)
                ->where('is_active', true))
            ->with(['client', 'location'])
            ->orderBy('name');
    }

    /** @return Builder<Location> */
    public static function officeLocations(): Builder
    {
        return Location::query()->where('type', LocationType::Office)->where('is_active', true)->orderBy('name');
    }

    public function handle(
        Employee $employee,
        AttendanceType $type,
        ?WorkType $workType,
        mixed $locationId,
        mixed $projectId,
        ?float $latitude,
        ?float $longitude,
        ?float $accuracy,
        UploadedFile $selfie,
        SelfieSource $selfieSource,
        ?string $addressSnapshot = null,
        ?CarbonInterface $capturedAt = null,
    ): AttendanceRecord {
        if ($selfieSource !== SelfieSource::Camera) {
            $this->fail('selfieSource', 'Foto absensi harus diambil langsung dari kamera.');
        }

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
                $employee, $type, $workType, $locationId, $projectId,
                $latitude, $longitude, $accuracy, $selfie, $selfieSource, $addressSnapshot, $capturedAt, &$storedPath
            ) {
                Employee::query()->whereKey($employee->id)->lockForUpdate()->firstOrFail();

                $open = self::openSession($employee);
                $overtime = null;
                $now = now();

                if ($type === AttendanceType::ClockIn) {
                    if ($open) {
                        $this->fail('form', 'Anda sudah clock-in dan belum clock-out.');
                    }

                    [$workType, $location, $project] = $this->resolveTarget($workType, $locationId, $projectId);

                    $timezoneResolution = $this->timezoneResolver->resolveClockIn(
                        $workType,
                        $latitude,
                        $longitude,
                        $accuracy,
                    );
                    $timezone = $timezoneResolution['timezone'];
                    $timezoneSource = $timezoneResolution['source'];
                    $attendanceDate = $now->copy()->setTimezone($timezone)->toDateString();

                    if (self::hasClockInOnDate($employee, $attendanceDate)) {
                        $this->fail('form', 'Anda sudah menggunakan sesi absensi untuk tanggal ini. Setelah Clock Out, Anda tidak dapat Clock In lagi pada tanggal yang sama.');
                    }
                } elseif ($type === AttendanceType::ClockOut) {
                    if ($open === null) {
                        $this->fail('form', 'Tidak ada clock-in yang perlu ditutup. Lakukan clock-in terlebih dahulu.');
                    }

                    $workType = $open->work_type;
                    $location = $open->location;
                    $project = $open->project;
                    $timezone = $open->timezone;
                    $timezoneSource = TimezoneSource::SessionAnchor;
                    $attendanceDate = $open->effectiveAttendanceDate();

                    $overtime = OvertimeRequest::query()
                        ->where('employee_id', $employee->id)
                        ->where('clock_in_record_id', $open->id)
                        ->whereNotIn('state', [OvertimeState::Completed->value, OvertimeState::Cancelled->value])
                        ->orderByDesc('scheduled_start_at')
                        ->lockForUpdate()
                        ->first();

                    if ($overtime && $overtime->start_record_id === null && $overtime->state !== OvertimeState::NeedsReview) {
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

                $identitySnapshot = $type === AttendanceType::ClockIn
                    ? [
                        'client_code_snapshot' => $project?->client?->code,
                        'client_name_snapshot' => $project?->client?->name,
                        'project_code_snapshot' => $project?->code,
                        'project_name_snapshot' => $project?->name,
                        'location_name_snapshot' => $location?->name,
                        'snapshot_source' => SnapshotSource::ClockIn,
                    ]
                    : $open->only([
                        'client_code_snapshot', 'client_name_snapshot',
                        'project_code_snapshot', 'project_name_snapshot',
                        'location_name_snapshot', 'snapshot_source',
                    ]);

                $storedPath = AttendanceSelfie::store($selfie, $employee->id, $now);

                $record = AttendanceRecord::create([
                    'employee_id' => $employee->id,
                    'session_anchor_id' => $type === AttendanceType::ClockOut ? ($open->session_anchor_id ?? $open->id) : null,
                    'type' => $type,
                    'work_type' => $workType,
                    'location_id' => $location?->id,
                    'project_id' => $project?->id,
                    ...$identitySnapshot,
                    'recorded_at' => $now,
                    'captured_at' => $capturedAt,
                    'timezone' => $timezone,
                    'timezone_source' => $timezoneSource,
                    'attendance_date' => $attendanceDate,
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                    'accuracy_m' => $accuracy,
                    'location_status' => $latitude !== null && $longitude !== null && $accuracy !== null ? GeoLocationStatus::Captured : GeoLocationStatus::Unavailable,
                    'address_snapshot' => $addressSnapshot,
                    'selfie_path' => $storedPath,
                    'selfie_source' => $selfieSource,
                ]);

                if ($type === AttendanceType::ClockIn) {
                    $record->forceFill(['session_anchor_id' => $record->id])->save();

                    // Kaitkan pengajuan yang dibuat sebelum clock-in ke sesi pada tanggal target.
                    // Kaitkan jadwal yang mulai dalam jendela sesi teknis (maks. 24 jam),
                    // termasuk jadwal setelah tengah malam pada sesi yang sama.
                    $sessionDate = $record->effectiveAttendanceDate();
                    $dayStartUtc = $now->copy()->setTimezone($timezone)->startOfDay()->utc();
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
                    ]);
                }

                if (
                    $type === AttendanceType::ClockOut
                    && $overtime
                    && ($overtime->start_record_id !== null || $overtime->state === OvertimeState::NeedsReview)
                ) {
                    $overtime->update([
                        'state' => $overtime->approval_status === OvertimeApprovalStatus::Rejected
                            ? OvertimeState::NeedsReview
                            : OvertimeState::Completed,
                        'clock_out_record_id' => $record->id,
                        'completed_at' => $now,
                    ]);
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

    /** @return array{0: WorkType, 1: ?Location, 2: ?Project} */
    private function resolveTarget(?WorkType $workType, mixed $locationId, mixed $projectId): array
    {
        if ($workType === WorkType::Office) {
            $location = self::officeLocations()->whereKey($locationId)->first();

            if ($location === null) {
                $this->fail('locationId', 'Lokasi kantor tidak valid.');
            }

            return [WorkType::Office, $location, null];
        }

        if ($workType === WorkType::Onsite) {
            $project = self::availableForAttendance()->whereKey($projectId)->first();

            if ($project === null) {
                $this->fail('projectId', 'Proyek tidak valid atau tidak tersedia untuk absensi.');
            }

            return [WorkType::Onsite, $project->location, $project];
        }

        $this->fail('workType', 'Jenis lokasi kerja wajib dipilih.');
    }

    private function fail(string $key, string $message): never
    {
        throw ValidationException::withMessages([$key => $message]);
    }
}
