<?php

namespace App\Actions\Leave;

use App\Enums\LeaveRequestStatus;
use App\Models\AuditLog;
use App\Models\LeaveRequest;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DecideLeaveRequest
{
    public function handle(
        LeaveRequest $leaveRequest,
        User $reviewer,
        LeaveRequestStatus $decision,
        ?string $decisionNote = null,
    ): LeaveRequest {
        abort_unless(
            in_array($decision, [LeaveRequestStatus::Approved, LeaveRequestStatus::Rejected], true),
            422,
            'Keputusan permohonan tidak valid.',
        );

        return DB::transaction(function () use ($leaveRequest, $reviewer, $decision, $decisionNote): LeaveRequest {
            $locked = LeaveRequest::query()
                ->with('employee.user')
                ->whereKey($leaveRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_if($locked->employee?->user_id === $reviewer->id, 403, 'Anda tidak dapat memproses permohonan milik sendiri.');

            if (! $locked->isPending()) {
                abort(422, 'Permohonan sudah diproses dan tidak dapat diputuskan kembali.');
            }

            $old = [
                'status' => $this->enumValue($locked->status),
                'decided_by' => $locked->decided_by,
                'decided_at' => $locked->decided_at
                    ? Carbon::parse($locked->decided_at)->toISOString()
                    : null,
                'decision_note' => $locked->decision_note,
            ];

            $locked->update([
                'status' => $decision,
                'decided_by' => $reviewer->id,
                'decided_at' => now(),
                'decision_seen_at' => null,
                'decision_note' => $decisionNote,
            ]);

            AuditLog::record(
                auditable: $locked,
                action: 'leave.'.$decision->value,
                oldValues: $old,
                newValues: [
                    'status' => $this->enumValue($locked->status),
                    'decided_by' => $locked->decided_by,
                    'decided_at' => $locked->decided_at
                        ? Carbon::parse($locked->decided_at)->toISOString()
                        : null,
                    'decision_note' => $locked->decision_note,
                ],
                userId: $reviewer->id,
            );

            return $locked;
        });
    }

    private function enumValue(mixed $value): string
    {
        return $value instanceof \BackedEnum
            ? (string) $value->value
            : (string) $value;
    }
}
