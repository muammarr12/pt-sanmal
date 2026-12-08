<?php

namespace App\Presentation;

use App\Enums\AttendanceCorrectionStatus;
use App\Enums\DailyAttendanceStatus;
use App\Enums\OvertimeApprovalStatus;
use App\Enums\OvertimeState;
use App\Enums\PasswordResetRequestStatus;

/**
 * Maps domain-owned statuses to stable presentation tokens and generic tones.
 *
 * Tokens identify domain meaning; tones alias the shared SanMal semantic
 * palette. This adapter does not own labels or business transitions.
 */
final class DomainStatusPresentation
{
    /** @return array{token: string, tone: string} */
    public static function attendance(DailyAttendanceStatus $status): array
    {
        return match ($status) {
            DailyAttendanceStatus::Present => ['token' => 'attendance-present', 'tone' => 'success'],
            DailyAttendanceStatus::Incomplete => ['token' => 'attendance-incomplete', 'tone' => 'warning'],
            DailyAttendanceStatus::Permission => ['token' => 'attendance-permission', 'tone' => 'info'],
            DailyAttendanceStatus::Sick => ['token' => 'attendance-sick', 'tone' => 'warning'],
            DailyAttendanceStatus::Leave => ['token' => 'attendance-leave', 'tone' => 'info'],
            DailyAttendanceStatus::Absent => ['token' => 'attendance-absent', 'tone' => 'danger'],
            DailyAttendanceStatus::NeedsReview => ['token' => 'attendance-needs-review', 'tone' => 'warning'],
            DailyAttendanceStatus::NoRecord => ['token' => 'attendance-no-record', 'tone' => 'neutral'],
        };
    }

    /** @return array{token: string, tone: string} */
    public static function overtimeOperational(OvertimeState $status): array
    {
        return match ($status) {
            OvertimeState::Scheduled => ['token' => 'overtime-scheduled', 'tone' => 'warning'],
            OvertimeState::AwaitingPhoto => ['token' => 'overtime-awaiting-photo', 'tone' => 'warning'],
            OvertimeState::InProgress => ['token' => 'overtime-in-progress', 'tone' => 'info'],
            OvertimeState::Completed => ['token' => 'overtime-completed', 'tone' => 'success'],
            OvertimeState::Cancelled => ['token' => 'overtime-cancelled', 'tone' => 'neutral'],
            OvertimeState::NeedsReview => ['token' => 'overtime-needs-review', 'tone' => 'warning'],
        };
    }

    /** @return array{token: string, tone: string} */
    public static function overtimeApproval(OvertimeApprovalStatus $status): array
    {
        return match ($status) {
            OvertimeApprovalStatus::Pending => ['token' => 'overtime-approval-pending', 'tone' => 'warning'],
            OvertimeApprovalStatus::Approved => ['token' => 'overtime-approval-approved', 'tone' => 'success'],
            OvertimeApprovalStatus::Rejected => ['token' => 'overtime-approval-rejected', 'tone' => 'danger'],
        };
    }

    /** @return array{token: string, tone: string} */
    public static function passwordResetRequest(PasswordResetRequestStatus $status): array
    {
        return match ($status) {
            PasswordResetRequestStatus::Pending => ['token' => 'password-reset-pending', 'tone' => 'warning'],
            PasswordResetRequestStatus::Approved => ['token' => 'password-reset-approved', 'tone' => 'success'],
            PasswordResetRequestStatus::Rejected => ['token' => 'password-reset-rejected', 'tone' => 'danger'],
            PasswordResetRequestStatus::Used => ['token' => 'password-reset-used', 'tone' => 'neutral'],
            PasswordResetRequestStatus::Expired => ['token' => 'password-reset-expired', 'tone' => 'neutral'],
        };
    }

    /** @return array{token: string, tone: string} */
    public static function attendanceCorrection(AttendanceCorrectionStatus $status): array
    {
        return match ($status) {
            AttendanceCorrectionStatus::Pending => ['token' => 'correction-pending', 'tone' => 'warning'],
            AttendanceCorrectionStatus::Approved => ['token' => 'correction-approved', 'tone' => 'success'],
            AttendanceCorrectionStatus::Rejected => ['token' => 'correction-rejected', 'tone' => 'danger'],
            AttendanceCorrectionStatus::Cancelled => ['token' => 'correction-cancelled', 'tone' => 'neutral'],
        };
    }
}
