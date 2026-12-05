<?php

namespace App\Actions\Overtime;

use App\Enums\OvertimeApprovalStatus;
use App\Enums\OvertimeState;
use App\Models\AuditLog;
use App\Models\OvertimeRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DecideOvertimeRequest
{
    public function handle(
        OvertimeRequest $overtimeRequest,
        User $reviewer,
        OvertimeApprovalStatus $decision,
        ?string $decisionNote = null,
    ): OvertimeRequest {
        abort_unless(
            in_array($decision, [OvertimeApprovalStatus::Approved, OvertimeApprovalStatus::Rejected], true),
            422,
            'Keputusan pengajuan lembur tidak valid.',
        );

        return DB::transaction(function () use ($overtimeRequest, $reviewer, $decision, $decisionNote): OvertimeRequest {
            $locked = OvertimeRequest::query()
                ->with('employee.user')
                ->whereKey($overtimeRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_if($locked->employee->user_id === $reviewer->id, 403, 'Anda tidak dapat memutuskan pengajuan lembur milik sendiri.');

            if ($locked->approval_status !== OvertimeApprovalStatus::Pending) {
                abort(422, 'Pengajuan lembur sudah diputuskan dan tidak dapat diputuskan kembali.');
            }

            $old = [
                'approval_status' => $locked->approval_status->value,
                'decided_by' => $locked->decided_by,
                'decided_at' => $locked->decided_at?->toISOString(),
                'decision_note' => $locked->decision_note,
            ];

            $oldState = $locked->state->value;
            $newState = $decision === OvertimeApprovalStatus::Rejected && $locked->start_record_id !== null
                ? OvertimeState::NeedsReview
                : $locked->state;

            $locked->update([
                'approval_status' => $decision,
                'state' => $newState,
                'decided_by' => $reviewer->id,
                'decided_at' => now(),
                'decision_seen_at' => null,
                'decision_note' => $decisionNote,
            ]);

            AuditLog::record(
                auditable: $locked,
                action: 'overtime.'.$decision->value,
                oldValues: $old,
                newValues: [
                    'approval_status' => $locked->approval_status->value,
                    'previous_state' => $oldState,
                    'state' => $locked->state->value,
                    'decided_by' => $locked->decided_by,
                    'decided_at' => $locked->decided_at?->toISOString(),
                    'decision_note' => $locked->decision_note,
                ],
                userId: $reviewer->id,
            );

            return $locked;
        });
    }
}
