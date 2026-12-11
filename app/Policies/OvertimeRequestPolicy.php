<?php

namespace App\Policies;

use App\Enums\OvertimeApprovalStatus;
use App\Enums\OvertimeState;
use App\Models\OvertimeRequest;
use App\Models\User;

class OvertimeRequestPolicy
{
    public function isOwn(User $user, OvertimeRequest $overtimeRequest): bool
    {
        return $overtimeRequest->employee->user_id === $user->id;
    }

    public function approve(User $user, OvertimeRequest $overtimeRequest): bool
    {
        return $this->isPending($overtimeRequest) && ! $this->isPhotoExceptionWithoutTimes($overtimeRequest);
    }

    public function reject(User $user, OvertimeRequest $overtimeRequest): bool
    {
        return $this->isPending($overtimeRequest);
    }

    public function confirmActual(User $user, OvertimeRequest $overtimeRequest): bool
    {
        return $overtimeRequest->approval_status === OvertimeApprovalStatus::Approved
            && $overtimeRequest->state === OvertimeState::NeedsReview
            && $this->hasFinalTimes($overtimeRequest);
    }

    public function manualCorrect(User $user, OvertimeRequest $overtimeRequest): bool
    {
        return $overtimeRequest->clock_out_record_id !== null
            && $overtimeRequest->state !== OvertimeState::Cancelled
            && $overtimeRequest->approval_status !== OvertimeApprovalStatus::Rejected;
    }

    public function allowPhotoException(User $user, OvertimeRequest $overtimeRequest): bool
    {
        return in_array($overtimeRequest->state, [OvertimeState::Scheduled, OvertimeState::AwaitingPhoto], true)
            && $overtimeRequest->start_record_id === null
            && $overtimeRequest->approval_status !== OvertimeApprovalStatus::Rejected;
    }

    public function hasAnyAction(User $user, OvertimeRequest $overtimeRequest): bool
    {
        return ! $this->isOwn($user, $overtimeRequest)
            && ($this->approve($user, $overtimeRequest)
                || $this->reject($user, $overtimeRequest)
                || $this->confirmActual($user, $overtimeRequest)
                || $this->manualCorrect($user, $overtimeRequest)
                || $this->allowPhotoException($user, $overtimeRequest));
    }

    private function isPending(OvertimeRequest $overtimeRequest): bool
    {
        return $overtimeRequest->approval_status === OvertimeApprovalStatus::Pending
            && $overtimeRequest->state !== OvertimeState::Cancelled;
    }

    private function hasFinalTimes(OvertimeRequest $overtimeRequest): bool
    {
        return $overtimeRequest->final_start_at !== null
            && $overtimeRequest->final_end_at !== null
            && $overtimeRequest->final_end_at->gt($overtimeRequest->final_start_at);
    }

    private function isPhotoExceptionWithoutTimes(OvertimeRequest $overtimeRequest): bool
    {
        return $overtimeRequest->clock_out_record_id !== null && ! $this->hasFinalTimes($overtimeRequest);
    }
}
