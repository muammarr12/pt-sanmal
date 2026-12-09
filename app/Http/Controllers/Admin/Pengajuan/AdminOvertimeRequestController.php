<?php

namespace App\Http\Controllers\Admin\Pengajuan;

use App\Actions\Overtime\DecideOvertimeRequest;
use App\Enums\OvertimeApprovalStatus;
use App\Enums\OvertimeFinalizationSource;
use App\Enums\OvertimeState;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\OvertimeRequest;
use App\Notifications\OvertimeScheduleNotification;
use App\Support\SafeNotificationSender;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminOvertimeRequestController extends Controller
{
    public function show(OvertimeRequest $overtimeRequest): View
    {
        $overtimeRequest->load([
            'employee.user',
            'clockInRecord.approvedCorrection',
            'startRecord.approvedCorrection',
            'clockOutRecord.approvedCorrection',
            'decidedBy',
            'finalizedBy',
        ]);

        return view('pages::admin.pengajuan.show.lembur', compact('overtimeRequest'));
    }

    public function decide(Request $request, OvertimeRequest $overtimeRequest, DecideOvertimeRequest $action): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'decision_note' => Rule::when(
                $request->input('decision') === 'rejected',
                ['required', 'string', 'min:5', 'max:2000'],
                ['nullable', 'string', 'max:2000'],
            ),
        ]);

        $action->handle(
            overtimeRequest: $overtimeRequest,
            reviewer: $request->user(),
            decision: OvertimeApprovalStatus::from($validated['decision']),
            decisionNote: $validated['decision_note'] ?? null,
        );

        return redirect()->route('admin.lembur.show', $overtimeRequest)
            ->with('status', 'Keputusan pengajuan lembur berhasil disimpan.');
    }

    /** Admin dapat membuka jalur koreksi jika pegawai lupa foto; alasan wajib dicatat. */
    public function allowClockOutWithoutPhoto(Request $request, OvertimeRequest $overtimeRequest): RedirectResponse
    {
        $validated = $request->validate([
            'photo_exception_reason' => ['required', 'string', 'min:5', 'max:2000'],
        ]);

        $updated = DB::transaction(function () use ($request, $overtimeRequest, $validated): OvertimeRequest {
            $locked = OvertimeRequest::query()->with('employee.user')->whereKey($overtimeRequest->id)->lockForUpdate()->firstOrFail();

            abort_if($locked->employee->user_id === $request->user()->id, 403, 'Anda tidak dapat memberi pengecualian pada lembur milik sendiri.');

            abort_if(
                $locked->start_record_id !== null
                    || $locked->approval_status === OvertimeApprovalStatus::Rejected
                    || ! in_array($locked->state, [OvertimeState::Scheduled, OvertimeState::AwaitingPhoto], true),
                422,
                'Pengecualian hanya dapat diberikan untuk lembur yang belum memiliki foto konfirmasi.'
            );

            $old = [
                'state' => $locked->state->value,
                'photo_exception_reason' => $locked->photo_exception_reason,
            ];

            $locked->update([
                'state' => OvertimeState::NeedsReview,
                'photo_exception_reason' => $validated['photo_exception_reason'],
            ]);

            AuditLog::record(
                auditable: $locked,
                action: 'overtime.photo_exception_allowed',
                oldValues: $old,
                newValues: [
                    'state' => $locked->state->value,
                    'photo_exception_reason' => $locked->photo_exception_reason,
                ],
                userId: $request->user()->id,
            );

            return $locked;
        });

        SafeNotificationSender::send($updated->employee->user, new OvertimeScheduleNotification($updated->fresh(), 'photo_exception_allowed'));

        return redirect()->route('admin.lembur.show', $overtimeRequest)
            ->with('status', 'Pengecualian foto lembur dicatat. Pegawai dapat melanjutkan absensi pulang.');
    }

    /** Admin mengonfirmasi waktu aktual lembur yang melewati ambang durasi agar tercatat selesai. */
    public function confirmActual(Request $request, OvertimeRequest $overtimeRequest): RedirectResponse
    {
        $updated = DB::transaction(function () use ($request, $overtimeRequest): OvertimeRequest {
            $locked = OvertimeRequest::query()
                ->with('employee.user')
                ->whereKey($overtimeRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_if($locked->employee->user_id === $request->user()->id, 403, 'Anda tidak dapat mengonfirmasi lembur milik sendiri.');
            abort_unless($locked->approval_status === OvertimeApprovalStatus::Approved, 422, 'Konfirmasi waktu aktual hanya tersedia untuk lembur yang sudah disetujui.');
            abort_unless($locked->state === OvertimeState::NeedsReview, 422, 'Konfirmasi waktu aktual hanya tersedia untuk lembur yang perlu ditinjau.');
            abort_unless(
                $locked->final_start_at !== null
                    && $locked->final_end_at !== null
                    && $locked->final_end_at->gt($locked->final_start_at),
                422,
                'Rentang waktu aktual lembur belum lengkap atau tidak valid.',
            );

            $old = [
                'state' => $locked->state->value,
                'finalized_by' => $locked->finalized_by,
                'completed_at' => $locked->completed_at?->toISOString(),
            ];

            $locked->update([
                'state' => OvertimeState::Completed,
                'completed_at' => $locked->completed_at ?? now(),
                'finalized_by' => $request->user()->id,
                'finalization_reason' => $locked->finalization_reason ?: 'Dikonfirmasi sesuai waktu aktual oleh admin.',
            ]);

            AuditLog::record(
                auditable: $locked,
                action: 'overtime.actual_confirmed',
                oldValues: $old,
                newValues: [
                    'state' => $locked->state->value,
                    'finalized_by' => $locked->finalized_by,
                    'completed_at' => $locked->completed_at?->toISOString(),
                ],
                userId: $request->user()->id,
            );

            return $locked;
        });

        SafeNotificationSender::send($updated->employee->user, new OvertimeScheduleNotification($updated->fresh(), 'actual_confirmed'));

        return redirect()->route('admin.lembur.show', $overtimeRequest)
            ->with('status', 'Waktu aktual lembur berhasil dikonfirmasi dan ditandai selesai.');
    }

    /** Koreksi jam lembur manual oleh admin tanpa mengubah event absensi asli. */
    public function finalize(Request $request, OvertimeRequest $overtimeRequest): RedirectResponse
    {
        $validated = $request->validate([
            'final_start_local' => ['required', 'date_format:Y-m-d\\TH:i'],
            'final_end_local' => ['required', 'date_format:Y-m-d\\TH:i', 'after:final_start_local'],
            'finalization_reason' => ['required', 'string', 'min:5', 'max:2000'],
        ]);

        $updated = DB::transaction(function () use ($request, $overtimeRequest, $validated): OvertimeRequest {
            $locked = OvertimeRequest::query()
                ->with(['employee.user'])
                ->whereKey($overtimeRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_if($locked->employee->user_id === $request->user()->id, 403, 'Anda tidak dapat mengoreksi jam lembur milik sendiri.');
            abort_if($locked->approval_status === OvertimeApprovalStatus::Rejected, 422, 'Pengajuan lembur yang sudah ditolak tidak dapat dikoreksi.');
            abort_if($locked->state === OvertimeState::Cancelled, 422, 'Pengajuan lembur yang sudah dibatalkan tidak dapat dikoreksi.');
            abort_unless($locked->clock_out_record_id !== null, 422, 'Koreksi jam lembur hanya dapat dilakukan setelah sesi absensi ditutup.');

            $timezone = $locked->timezone ?: (string) config('sanmal.reporting_timezone', 'Asia/Makassar');

            try {
                $finalStart = Carbon::createFromFormat('!Y-m-d\\TH:i', $validated['final_start_local'], $timezone);
                $finalEnd = Carbon::createFromFormat('!Y-m-d\\TH:i', $validated['final_end_local'], $timezone);
            } catch (\Throwable) {
                abort(422, 'Rentang waktu koreksi manual tidak valid.');
            }

            abort_unless($finalStart && $finalEnd && $finalEnd->gt($finalStart), 422, 'Waktu selesai final harus setelah waktu mulai final.');

            $now = now();
            $finalStartUtc = $finalStart->copy()->utc();
            $finalEndUtc = $finalEnd->copy()->utc();

            $locked->loadMissing(['clockInRecord.approvedCorrection', 'clockOutRecord.approvedCorrection']);

            $sessionStart = $locked->clockInRecord?->effectiveRecordedAt();
            $sessionEnd = $locked->clockOutRecord?->effectiveRecordedAt();

            abort_if($sessionStart === null || $sessionEnd === null, 422, 'Sesi absensi belum memiliki Clock In dan Clock Out yang lengkap.');
            abort_if($finalEndUtc->gt($now), 422, 'Waktu selesai final tidak boleh berada di masa depan.');

            $sessionStartUtc = Carbon::parse($sessionStart)->utc();
            $sessionEndUtc = Carbon::parse($sessionEnd)->utc();

            abort_if(
                $finalStartUtc->lt($sessionStartUtc) || $finalEndUtc->gt($sessionEndUtc),
                422,
                'Rentang koreksi jam lembur harus berada di dalam sesi absensi (Clock In–Clock Out).',
            );

            $old = [
                'approval_status' => $locked->approval_status->value,
                'state' => $locked->state->value,
                'finalization_source' => $locked->finalization_source?->value,
                'final_start_at' => $locked->final_start_at?->toISOString(),
                'final_end_at' => $locked->final_end_at?->toISOString(),
                'finalization_reason' => $locked->finalization_reason,
                'finalized_by' => $locked->finalized_by,
                'finalized_at' => $locked->finalized_at?->toISOString(),
            ];

            $locked->update([
                'approval_status' => OvertimeApprovalStatus::Approved,
                'decided_by' => $locked->decided_by ?? $request->user()->id,
                'decided_at' => $locked->decided_at ?? $now,
                'decision_seen_at' => $locked->decided_at === null ? null : $locked->decision_seen_at,
                'state' => OvertimeState::Completed,
                'completed_at' => $locked->completed_at ?? $now,
                'finalization_source' => OvertimeFinalizationSource::Manual,
                'final_start_at' => $finalStartUtc,
                'final_end_at' => $finalEndUtc,
                'finalization_reason' => $validated['finalization_reason'],
                'finalized_by' => $request->user()->id,
                'finalized_at' => $now,
            ]);

            AuditLog::record(
                auditable: $locked,
                action: 'overtime.finalized',
                oldValues: $old,
                newValues: [
                    'approval_status' => $locked->approval_status->value,
                    'state' => $locked->state->value,
                    'finalization_source' => $locked->finalization_source?->value,
                    'final_start_at' => $locked->final_start_at?->toISOString(),
                    'final_end_at' => $locked->final_end_at?->toISOString(),
                    'finalization_reason' => $locked->finalization_reason,
                    'finalized_by' => $locked->finalized_by,
                    'finalized_at' => $locked->finalized_at?->toISOString(),
                ],
                userId: $request->user()->id,
            );

            return $locked;
        });

        SafeNotificationSender::send($updated->employee->user, new OvertimeScheduleNotification($updated->fresh(), 'manual_corrected'));

        return redirect()->route('admin.lembur.show', $overtimeRequest)
            ->with('status', 'Koreksi jam lembur berhasil disimpan dan dicatat dalam audit log.');
    }
}
