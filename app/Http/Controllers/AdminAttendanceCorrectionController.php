<?php

namespace App\Http\Controllers;

use App\Actions\Attendance\ApproveAttendanceCorrection;
use App\Enums\AttendanceCorrectionStatus;
use App\Enums\AttendanceType;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceRecord;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Notifications\AttendanceCorrectedNotification;
use App\Support\Attendance\AttendanceSessionTimeline;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class AdminAttendanceCorrectionController extends Controller
{
    public function index(Request $request): View
    {
        $corrections = AttendanceCorrection::query()
            ->with(['employee.user', 'reviewedBy'])
            ->when($request->filled('status') && AttendanceCorrectionStatus::tryFrom((string) $request->status) !== null, fn ($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate(20)->withQueryString();

        return view('pages::admin.koreksi-absensi.index', compact('corrections'));
    }

    public function show(AttendanceCorrection $attendanceCorrection): View
    {
        $attendanceCorrection->load(['employee.user', 'attendanceRecord.approvedCorrection', 'sessionAnchor', 'generatedAttendanceRecord', 'reviewedBy']);

        return view('livewire.admin.pengajuan.show.koreksi-absensi', ['correction' => $attendanceCorrection]);
    }

    public function correctTimestamp(Request $request, AttendanceRecord $record): RedirectResponse
    {
        $validated = $request->validate([
            'recorded_at_local' => ['required', 'date_format:Y-m-d\\TH:i'],
            'reason' => ['required', 'string', 'min:5', 'max:2000'],
        ]);

        abort_unless(in_array($record->type, [AttendanceType::ClockIn, AttendanceType::ClockOut], true), 422);

        DB::transaction(function () use ($request, $record, $validated): void {
            Employee::query()->whereKey($record->employee_id)->lockForUpdate()->firstOrFail();

            $locked = AttendanceRecord::query()
                ->with(['employee.user', 'approvedCorrection'])
                ->whereKey($record->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_if($locked->employee?->user_id === $request->user()->id, 403, 'Anda tidak dapat mengoreksi timestamp absensi milik sendiri.');

            $correctedAt = Carbon::createFromFormat('!Y-m-d\\TH:i', $validated['recorded_at_local'], $locked->timezone);
            abort_if($correctedAt->isFuture(), 422, 'Timestamp koreksi tidak boleh berada di masa depan.');

            $previousEffectiveAt = $locked->effectiveRecordedAt();
            $anchorId = $locked->session_anchor_id ?? ($locked->type === AttendanceType::ClockIn ? $locked->id : null);
            abort_if($anchorId === null, 422, 'Event belum memiliki relasi sesi yang dapat diverifikasi.');

            $anchor = AttendanceRecord::query()
                ->whereKey($anchorId)
                ->where('employee_id', $locked->employee_id)
                ->where('type', AttendanceType::ClockIn)
                ->whereColumn('session_anchor_id', 'id')
                ->with('approvedCorrection')
                ->lockForUpdate()
                ->firstOrFail();

            $timeline = new AttendanceSessionTimeline;

            if ($locked->type === AttendanceType::ClockIn) {
                $conflict = AttendanceRecord::query()
                    ->where('employee_id', $locked->employee_id)
                    ->where('type', AttendanceType::ClockIn)
                    ->where('id', '!=', $locked->id)
                    ->with('approvedCorrection')
                    ->get()
                    ->contains(fn (AttendanceRecord $other) => $other->effectiveAttendanceDate() === $correctedAt->toDateString());

                abort_if($conflict, 422, 'Koreksi ditolak karena tanggal lokal tersebut sudah memiliki sesi absensi lain.');
                $timeline->assertClockIn($anchor, $correctedAt);
            } else {
                $otherClockOut = $anchor->sessionEvents()
                    ->where('type', AttendanceType::ClockOut)
                    ->where('id', '!=', $locked->id)
                    ->exists();

                abort_if($otherClockOut, 422, 'Sesi sudah memiliki event Clock Out lain.');
                $timeline->assertClockOut($anchor, $correctedAt);
            }

            $pendingQuery = AttendanceCorrection::query()
                ->where('employee_id', $locked->employee_id)
                ->where('status', AttendanceCorrectionStatus::Pending)
                ->where(function ($query) use ($locked, $anchor): void {
                    $query->where('attendance_record_id', $locked->id);

                    if ($locked->type === AttendanceType::ClockOut) {
                        $query->orWhere(function ($forgottenClockOut) use ($anchor): void {
                            $forgottenClockOut->where('session_anchor_id', $anchor->id)
                                ->where('requested_type', AttendanceType::ClockOut);
                        });
                    }
                })
                ->lockForUpdate();

            foreach ($pendingQuery->get() as $pendingCorrection) {
                $oldStatus = $pendingCorrection->status?->value ?? $pendingCorrection->status;
                $reviewNote = 'Dibatalkan otomatis karena administrator melakukan koreksi langsung pada sesi ini.';

                $pendingCorrection->update([
                    'status' => AttendanceCorrectionStatus::Cancelled,
                    'reviewed_by' => $request->user()->id,
                    'reviewed_at' => now(),
                    'review_note' => $reviewNote,
                    'decision_seen_at' => null,
                ]);

                AuditLog::record(
                    auditable: $pendingCorrection,
                    action: 'attendance_correction.cancelled_by_admin_direct_correction',
                    oldValues: ['status' => $oldStatus],
                    newValues: [
                        'status' => $pendingCorrection->status?->value ?? $pendingCorrection->status,
                        'review_note' => $reviewNote,
                        'directly_corrected_record_id' => $locked->id,
                    ],
                    userId: $request->user()->id,
                );
            }

            $correctedAtUtc = $correctedAt->copy()->utc();
            $correction = AttendanceCorrection::create([
                'employee_id' => $locked->employee_id,
                'attendance_record_id' => $locked->id,
                'session_anchor_id' => $anchor->id,
                'requested_type' => $locked->type,
                'requested_recorded_at' => $correctedAtUtc,
                'attendance_date' => $correctedAt->toDateString(),
                'reason' => $validated['reason'],
                'status' => AttendanceCorrectionStatus::Approved,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'review_note' => 'Koreksi timestamp langsung oleh administrator.',
            ]);

            AuditLog::record(
                auditable: $correction,
                action: 'attendance.timestamp_corrected',
                oldValues: [
                    'original_recorded_at' => $locked->recorded_at->toISOString(),
                    'previous_effective_recorded_at' => $previousEffectiveAt->toISOString(),
                    'attendance_date' => $locked->attendance_date->toDateString(),
                ],
                newValues: [
                    'effective_recorded_at' => $correctedAtUtc->toISOString(),
                    'attendance_date' => $correctedAt->toDateString(),
                    'reason' => $validated['reason'],
                    'reviewed_by' => $request->user()->id,
                ],
                userId: $request->user()->id,
            );

            $locked->employee->user?->notify(new AttendanceCorrectedNotification($correction));
        });

        return back()->with('status', 'Timestamp efektif berhasil dikoreksi. Bukti waktu asli tetap tersimpan.');
    }

    public function attachment(AttendanceCorrection $attendanceCorrection)
    {
        abort_unless($attendanceCorrection->attachment_path && Storage::disk('local')->exists($attendanceCorrection->attachment_path), 404);

        return Storage::disk('local')->download($attendanceCorrection->attachment_path);
    }

    public function decide(Request $request, AttendanceCorrection $attendanceCorrection, ApproveAttendanceCorrection $approveCorrection): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'review_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $approveCorrection->handle(
            correction: $attendanceCorrection,
            reviewer: $request->user(),
            decision: $data['decision'],
            reviewNote: $data['review_note'] ?? null,
        );

        return redirect()->route('admin.koreksi-absensi.show', $attendanceCorrection)
            ->with('status', 'Keputusan koreksi absensi berhasil disimpan.');
    }
}
