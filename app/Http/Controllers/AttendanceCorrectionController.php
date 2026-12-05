<?php

namespace App\Http\Controllers;

use App\Enums\AppTimezone;
use App\Enums\AttendanceCorrectionKind;
use App\Enums\AttendanceCorrectionStatus;
use App\Enums\AttendanceType;
use App\Enums\WorkType;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceRecord;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Queries\Attendance\AttendanceSessionQuery;
use App\Support\Attendance\AttendanceSessionTimeline;
use App\Support\Attendance\ForgottenAttendanceRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AttendanceCorrectionController extends Controller
{
    public function __construct(
        private readonly AttendanceSessionQuery $attendanceSessionQuery,
        private readonly ForgottenAttendanceRules $forgottenAttendanceRules,
    ) {}

    public function create(Request $request): View
    {
        $employee = $request->user()->employee;
        abort_unless($request->user()->is_active && $employee, 403, 'Akun ini belum terhubung dengan data pegawai aktif.');

        $selectedRecord = null;
        $forgotSession = null;

        if ($request->filled('record')) {
            $selectedRecord = $employee->attendanceRecords()
                ->whereKey((int) $request->query('record'))
                ->whereIn('type', [AttendanceType::ClockIn, AttendanceType::OvertimeStart, AttendanceType::ClockOut])
                ->firstOrFail();
        } elseif ($request->filled('session')) {
            $openSession = $this->attendanceSessionQuery->openSession($employee);
            abort_unless($openSession !== null && $openSession->id === (int) $request->query('session'), 404);
            $forgotSession = $openSession;
        }

        return view('pages::employee.koreksi-absensi.create', compact('selectedRecord', 'forgotSession'));
    }

    public function store(Request $request): RedirectResponse
    {
        $employee = $request->user()->employee;
        abort_unless($request->user()->is_active && $employee, 403, 'Akun ini belum terhubung dengan data pegawai aktif.');

        $data = $request->validate([
            'requested_type' => ['required', Rule::in([AttendanceType::ClockIn->value, AttendanceType::OvertimeStart->value, AttendanceType::ClockOut->value])],
            'is_full_day' => ['nullable', 'boolean'],
            'attendance_record_id' => ['nullable', 'integer', 'exists:attendance_records,id'],
            'session_anchor_id' => ['nullable', 'integer', 'exists:attendance_records,id'],
            'requested_recorded_at_local' => ['required', 'date_format:Y-m-d\\TH:i'],
            'requested_clock_out_at_local' => ['nullable', 'date_format:Y-m-d\\TH:i'],
            'timezone' => ['nullable', 'string', Rule::in(AppTimezone::indonesianValues())],
            'work_type' => ['nullable', Rule::enum(WorkType::class)],
            'location_id' => ['nullable', 'integer', 'exists:locations,id'],
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
            'reason' => ['required', 'string', 'min:5', 'max:2000'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:1024'],
        ]);

        $isFullDay = (bool) ($data['is_full_day'] ?? false);
        $resolvedWorkType = null;
        $resolvedLocationId = null;
        $resolvedProjectId = null;

        if ($isFullDay) {
            if ($data['requested_type'] !== AttendanceType::ClockIn->value) {
                throw ValidationException::withMessages([
                    'requested_type' => 'Pengajuan lupa absen satu hari harus dimulai dari tipe Clock In.',
                ]);
            }
            if (empty($data['requested_clock_out_at_local'])) {
                throw ValidationException::withMessages([
                    'requested_clock_out_at_local' => 'Waktu Clock Out wajib diisi untuk pengajuan lupa absen satu hari.',
                ]);
            }
            if (empty($data['timezone'])) {
                throw ValidationException::withMessages([
                    'timezone' => 'Zona waktu wajib dipilih untuk pengajuan lupa absen satu hari.',
                ]);
            }
            if (empty($data['work_type'])) {
                throw ValidationException::withMessages([
                    'work_type' => 'Jenis lokasi kerja wajib dipilih untuk pengajuan lupa absen satu hari.',
                ]);
            }

            $resolvedWorkType = WorkType::from($data['work_type']);

            if ($resolvedWorkType === WorkType::Office) {
                $location = $this->attendanceSessionQuery->officeLocations()->whereKey($data['location_id'] ?? null)->first();
                if ($location === null) {
                    throw ValidationException::withMessages([
                        'location_id' => 'Lokasi kantor tidak valid.',
                    ]);
                }
                $resolvedLocationId = $location->id;
            } else {
                $project = $this->attendanceSessionQuery->availableProjects()->whereKey($data['project_id'] ?? null)->first();
                if ($project === null) {
                    throw ValidationException::withMessages([
                        'project_id' => 'Proyek tidak valid atau tidak tersedia untuk absensi.',
                    ]);
                }
                $resolvedProjectId = $project->id;
                $resolvedLocationId = $project->location_id;
            }
        } elseif (
            empty($data['attendance_record_id'])
            && (! in_array($data['requested_type'], [AttendanceType::ClockOut->value, AttendanceType::OvertimeStart->value], true)
                || empty($data['session_anchor_id']))
        ) {
            throw ValidationException::withMessages([
                'attendance_record_id' => 'Pilih event absensi yang ingin dikoreksi atau sesi Clock In yang lupa Clock Out / Mulai lembur.',
            ]);
        }

        $kind = $isFullDay
            ? AttendanceCorrectionKind::ForgotFullDay
            : (empty($data['attendance_record_id'])
                ? match ($data['requested_type']) {
                    AttendanceType::OvertimeStart->value => AttendanceCorrectionKind::ForgotOvertimeStart,
                    default => AttendanceCorrectionKind::ForgotClockOut,
                }
                : AttendanceCorrectionKind::TimeCorrection);

        if ($kind === AttendanceCorrectionKind::ForgotClockOut
            && ! config('attendance.allow_forgot_clock_out_when_active')
            && $this->attendanceSessionQuery->hasActiveSession(
                $employee,
                Str::before($data['requested_recorded_at_local'], 'T'),
            )) {
            throw ValidationException::withMessages([
                'kind' => __('Sesi absen masih aktif. Silakan absen pulang normal.'),
            ]);
        }

        $attachmentPath = $request->file('attachment')?->store('attendance-corrections', 'local');

        try {
            DB::transaction(function () use ($request, $employee, $data, $attachmentPath, $isFullDay, $kind, $resolvedWorkType, $resolvedLocationId, $resolvedProjectId): void {
                Employee::query()->whereKey($employee->id)->lockForUpdate()->firstOrFail();

                if ($isFullDay) {
                    $requestedAt = Carbon::createFromFormat('!Y-m-d\\TH:i', $data['requested_recorded_at_local'], $data['timezone']);
                    if ($requestedAt->isFuture()) {
                        throw ValidationException::withMessages([
                            'requested_recorded_at_local' => 'Waktu masuk yang diminta tidak boleh berada di masa depan.',
                        ]);
                    }
                    $requestedOut = Carbon::createFromFormat('!Y-m-d\\TH:i', $data['requested_clock_out_at_local'], $data['timezone']);
                    if ($requestedOut->isFuture()) {
                        throw ValidationException::withMessages([
                            'requested_clock_out_at_local' => 'Waktu pulang yang diminta tidak boleh berada di masa depan.',
                        ]);
                    }
                    if ($requestedOut <= $requestedAt) {
                        throw ValidationException::withMessages([
                            'requested_clock_out_at_local' => 'Waktu pulang harus setelah waktu masuk.',
                        ]);
                    }

                    $attendanceDate = $requestedAt->setTimezone($data['timezone'])->toDateString();

                    $this->forgottenAttendanceRules->assertFullDay(
                        $employee,
                        $requestedAt,
                        $requestedOut,
                        $data['timezone'],
                    );

                    $pendingQuery = AttendanceCorrection::query()
                        ->where('employee_id', $employee->id)
                        ->where('kind', AttendanceCorrectionKind::ForgotFullDay)
                        ->where('status', AttendanceCorrectionStatus::Pending)
                        ->whereDate('attendance_date', $attendanceDate);
                    if ($pendingQuery->exists()) {
                        throw ValidationException::withMessages([
                            'requested_recorded_at_local' => 'Masih ada permohonan lupa absen satu hari yang menunggu pada tanggal ini.',
                        ]);
                    }
                } else {
                    $record = null;
                    if (! empty($data['attendance_record_id'])) {
                        $record = AttendanceRecord::query()
                            ->whereKey($data['attendance_record_id'])
                            ->where('employee_id', $employee->id)
                            ->lockForUpdate()
                            ->firstOrFail();

                        if ($record->type->value !== $data['requested_type']) {
                            throw ValidationException::withMessages([
                                'attendance_record_id' => 'Jenis event tidak sesuai dengan permohonan koreksi.',
                            ]);
                        }
                        $anchorId = $record->session_anchor_id ?? ($record->type === AttendanceType::ClockIn ? $record->id : null);
                        if ($anchorId === null) {
                            throw ValidationException::withMessages([
                                'attendance_record_id' => 'Event belum memiliki relasi sesi yang dapat diverifikasi.',
                            ]);
                        }
                    } else {
                        $anchorId = (int) $data['session_anchor_id'];
                    }

                    $anchor = AttendanceRecord::query()
                        ->whereKey($anchorId)
                        ->where('employee_id', $employee->id)
                        ->where('type', AttendanceType::ClockIn)
                        ->whereColumn('session_anchor_id', 'id')
                        ->lockForUpdate()
                        ->firstOrFail();

                    if ($record === null && $kind === AttendanceCorrectionKind::ForgotClockOut) {
                        if ($this->attendanceSessionQuery->openSession($employee)?->id !== $anchor->id) {
                            throw ValidationException::withMessages([
                                'session_anchor_id' => 'Sesi ini tidak lagi menjadi sesi absensi yang terbuka.',
                            ]);
                        }
                    }

                    $requestedAt = Carbon::createFromFormat('!Y-m-d\\TH:i', $data['requested_recorded_at_local'], $anchor->timezone);
                    if ($requestedAt->isFuture()) {
                        throw ValidationException::withMessages([
                            'requested_recorded_at_local' => 'Waktu koreksi tidak boleh berada di masa depan.',
                        ]);
                    }

                    if ($kind === AttendanceCorrectionKind::ForgotOvertimeStart) {
                        $this->forgottenAttendanceRules->assertOvertimeStart($employee, $anchor, $requestedAt);
                    } else {
                        $timeline = new AttendanceSessionTimeline;
                        match ($data['requested_type']) {
                            AttendanceType::ClockIn->value => $timeline->assertClockIn($anchor, $requestedAt),
                            AttendanceType::OvertimeStart->value => $timeline->assertOvertimeStart($anchor, $requestedAt),
                            default => $timeline->assertClockOut($anchor, $requestedAt),
                        };
                    }

                    $pendingQuery = AttendanceCorrection::query()
                        ->where('employee_id', $employee->id)
                        ->where('status', AttendanceCorrectionStatus::Pending);
                    if ($record) {
                        $pendingQuery->where('attendance_record_id', $record->id);
                    } else {
                        $pendingQuery->where('session_anchor_id', $anchor->id)
                            ->whereNull('attendance_record_id')
                            ->where('kind', $kind);
                    }
                    if ($pendingQuery->exists()) {
                        throw ValidationException::withMessages([
                            'requested_recorded_at_local' => 'Masih ada permohonan koreksi yang menunggu untuk event atau sesi ini.',
                        ]);
                    }
                }

                if ($isFullDay) {
                    $correction = AttendanceCorrection::create([
                        'employee_id' => $employee->id,
                        'attendance_record_id' => null,
                        'session_anchor_id' => null,
                        'kind' => AttendanceCorrectionKind::ForgotFullDay,
                        'requested_type' => AttendanceType::ClockIn,
                        'requested_recorded_at' => $requestedAt->copy()->utc(),
                        'requested_clock_out_at' => $requestedOut->copy()->utc(),
                        'timezone' => $data['timezone'],
                        'work_type' => $resolvedWorkType,
                        'location_id' => $resolvedLocationId,
                        'project_id' => $resolvedProjectId,
                        'attendance_date' => $attendanceDate,
                        'reason' => $data['reason'],
                        'attachment_path' => $attachmentPath,
                        'status' => AttendanceCorrectionStatus::Pending,
                    ]);
                } else {
                    $correction = AttendanceCorrection::create([
                        'employee_id' => $employee->id,
                        'attendance_record_id' => $record?->id,
                        'session_anchor_id' => $anchor->id,
                        'kind' => $kind,
                        'requested_type' => AttendanceType::from($data['requested_type']),
                        'requested_recorded_at' => $requestedAt->copy()->utc(),
                        'attendance_date' => $requestedAt->toDateString(),
                        'reason' => $data['reason'],
                        'attachment_path' => $attachmentPath,
                        'status' => AttendanceCorrectionStatus::Pending,
                    ]);
                }

                AuditLog::record(
                    auditable: $correction,
                    action: 'attendance_correction.submitted',
                    oldValues: [],
                    newValues: [
                        'requested_type' => $correction->requested_type,
                        'attendance_record_id' => $correction->attendance_record_id,
                        'session_anchor_id' => $correction->session_anchor_id,
                        'requested_recorded_at' => $correction->requested_recorded_at->toISOString(),
                        'status' => $correction->status,
                    ],
                    userId: $request->user()->id,
                );
            });
        } catch (\Throwable $exception) {
            if ($attachmentPath) {
                Storage::disk('local')->delete($attachmentPath);
            }
            throw $exception;
        }

        return redirect()->route('permohonan.index')
            ->with('status', 'Permohonan koreksi absensi berhasil dikirim dan menunggu admin.');
    }

    public function cancel(Request $request, AttendanceCorrection $attendanceCorrection): RedirectResponse
    {
        $employee = $request->user()->employee;
        abort_unless($employee && $attendanceCorrection->employee_id === $employee->id, 404);

        $this->authorize('cancel', $attendanceCorrection);

        DB::transaction(function () use ($request, $attendanceCorrection): void {
            $locked = AttendanceCorrection::query()->whereKey($attendanceCorrection->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->status === AttendanceCorrectionStatus::Pending, 422, 'Hanya koreksi yang masih menunggu yang dapat dibatalkan.');

            $old = ['status' => $locked->status];
            $locked->update(['status' => AttendanceCorrectionStatus::Cancelled]);

            AuditLog::record(
                auditable: $locked,
                action: 'attendance_correction.cancelled',
                oldValues: $old,
                newValues: ['status' => $locked->status],
                userId: $request->user()->id,
            );
        });

        return redirect()->route('permohonan.index')->with('status', 'Permohonan koreksi absensi dibatalkan.');
    }
}
