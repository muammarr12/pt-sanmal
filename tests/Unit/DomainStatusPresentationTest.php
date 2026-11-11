<?php

use App\\Enums\\DailyAttendanceStatus;
use App\\Enums\\OvertimeApprovalStatus;
use App\\Enums\\OvertimeState;
use App\\Presentation\\DomainStatusPresentation;

it('maps every attendance status to its unique token and canonical tone', function (DailyAttendanceStatus $status, string $token, string $tone) {
    expect(DomainStatusPresentation::attendance($status))->toBe(['token' => $token, 'tone' => $tone])
        ->and($status->presentationToken())->toBe($token)
        ->and($status->badgeColor())->toBe($tone);
})->with([
    'present' => [DailyAttendanceStatus::Present, 'attendance-present', 'success'],
    'incomplete' => [DailyAttendanceStatus::Incomplete, 'attendance-incomplete', 'warning'],
    'permission' => [DailyAttendanceStatus::Permission, 'attendance-permission', 'info'],
    'sick' => [DailyAttendanceStatus::Sick, 'attendance-sick', 'warning'],
    'leave' => [DailyAttendanceStatus::Leave, 'attendance-leave', 'info'],
    'absent' => [DailyAttendanceStatus::Absent, 'attendance-absent', 'danger'],
    'needs review' => [DailyAttendanceStatus::NeedsReview, 'attendance-needs-review', 'warning'],
    'no record' => [DailyAttendanceStatus::NoRecord, 'attendance-no-record', 'neutral'],
]);

it('maps every overtime operational state independently', function (OvertimeState $status, string $token, string $tone) {
    expect(DomainStatusPresentation::overtimeOperational($status))->toBe(['token' => $token, 'tone' => $tone])
        ->and($status->presentationToken())->toBe($token)
        ->and($status->badgeColor())->toBe($tone);
})->with([
    'scheduled' => [OvertimeState::Scheduled, 'overtime-scheduled', 'warning'],
    'awaiting photo' => [OvertimeState::AwaitingPhoto, 'overtime-awaiting-photo', 'warning'],
    'in progress' => [OvertimeState::InProgress, 'overtime-in-progress', 'info'],
    'completed' => [OvertimeState::Completed, 'overtime-completed', 'success'],
    'cancelled' => [OvertimeState::Cancelled, 'overtime-cancelled', 'neutral'],
    'needs review' => [OvertimeState::NeedsReview, 'overtime-needs-review', 'warning'],
]);

it('keeps overtime approval tokens separate from operational state tokens', function (OvertimeApprovalStatus $status, string $token, string $tone) {
    expect(DomainStatusPresentation::overtimeApproval($status))->toBe(['token' => $token, 'tone' => $tone])
        ->and($status->presentationToken())->toBe($token)
        ->and($status->badgeColor())->toBe($tone);
})->with([
    'pending' => [OvertimeApprovalStatus::Pending, 'overtime-approval-pending', 'warning'],
    'approved' => [OvertimeApprovalStatus::Approved, 'overtime-approval-approved', 'success'],
    'rejected' => [OvertimeApprovalStatus::Rejected, 'overtime-approval-rejected', 'danger'],
]);
