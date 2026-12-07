<?php

use App\Actions\Attendance\ReviewAttendanceFinding;
use App\Enums\AttendanceFindingPriority;
use App\Enums\AttendanceFindingStatus;
use App\Enums\AttendanceType;
use App\Enums\UserRole;
use App\Enums\WorkType;
use App\Models\AttendanceFinding;
use App\Models\AttendanceRecord;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

function adminReviewActor(UserRole $role): User
{
    $user = User::factory()->create();
    $user->forceFill(['role' => $role, 'is_active' => true])->save();

    return $user;
}

function adminReviewFinding(AttendanceFindingStatus $status = AttendanceFindingStatus::Open): array
{
    $employeeUser = User::factory()->create();
    $employee = Employee::query()->create(['user_id' => $employeeUser->id]);
    $session = AttendanceRecord::query()->create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => '2026-11-08 00:00:00',
        'timezone' => 'Asia/Makassar',
        'attendance_date' => '2026-11-08',
    ]);
    $finding = AttendanceFinding::query()->create([
        'employee_id' => $employee->id,
        'session_anchor_id' => $session->id,
        'rule_key' => 'open_session_threshold',
        'rule_version' => 1,
        'context_date' => '2026-11-08',
        'priority' => AttendanceFindingPriority::Normal,
        'status' => $status,
        'first_detected_at' => '2026-11-08 12:01:00',
        'last_detected_at' => '2026-11-08 12:01:00',
        'snapshot' => ['duration_minutes' => 721],
    ]);

    return [$finding, $session];
}

it('allows admin and superadmin to start review and records the actor and status transition', function () {
    foreach ([UserRole::Admin, UserRole::Superadmin] as $role) {
        $actor = adminReviewActor($role);
        [$finding] = adminReviewFinding();

        $reviewed = app(ReviewAttendanceFinding::class)->start($finding, $actor);

        expect($reviewed->status)->toBe(AttendanceFindingStatus::InReview)
            ->and($reviewed->reviewed_by)->toBe($actor->id)
            ->and($reviewed->reviewed_at)->not->toBeNull();

        $audit = AuditLog::query()->where('auditable_type', $finding->getMorphClass())
            ->where('auditable_id', $finding->id)->sole();

        expect($audit->user_id)->toBe($actor->id)
            ->and($audit->action)->toBe('attendance_finding.review_started')
            ->and($audit->old_values['status'])->toBe(AttendanceFindingStatus::Open->value)
            ->and($audit->new_values['status'])->toBe(AttendanceFindingStatus::InReview->value);
    }
});

it('rejects review actions from employees', function () {
    $employee = adminReviewActor(UserRole::Employee);
    [$finding] = adminReviewFinding();

    expect(fn () => app(ReviewAttendanceFinding::class)->start($finding, $employee))
        ->toThrow(AuthorizationException::class);

    expect($finding->fresh()->status)->toBe(AttendanceFindingStatus::Open)
        ->and(AuditLog::query()->count())->toBe(0);
});

it('requires a review to be started before it can be resolved and requires a resolution note', function () {
    $actor = adminReviewActor(UserRole::Admin);
    [$finding] = adminReviewFinding();

    expect(fn () => app(ReviewAttendanceFinding::class)->resolve($finding, $actor, 'Sudah diperiksa.'))
        ->toThrow(ValidationException::class);

    app(ReviewAttendanceFinding::class)->start($finding, $actor);

    expect(fn () => app(ReviewAttendanceFinding::class)->resolve($finding->fresh(), $actor, '   '))
        ->toThrow(ValidationException::class);

    $resolved = app(ReviewAttendanceFinding::class)->resolve($finding->fresh(), $actor, 'Sesi sudah dikonfirmasi dengan pegawai.');

    expect($resolved->status)->toBe(AttendanceFindingStatus::Resolved)
        ->and($resolved->resolved_at)->not->toBeNull();

    $audit = AuditLog::query()->where('action', 'attendance_finding.resolved')->sole();

    expect($audit->user_id)->toBe($actor->id)
        ->and($audit->old_values['status'])->toBe(AttendanceFindingStatus::InReview->value)
        ->and($audit->new_values['status'])->toBe(AttendanceFindingStatus::Resolved->value)
        ->and($audit->new_values['note'])->toBe('Sesi sudah dikonfirmasi dengan pegawai.');
});

it('requires a non-empty dismissal reason and records the reason in immutable audit history', function () {
    $actor = adminReviewActor(UserRole::Superadmin);
    [$finding] = adminReviewFinding();

    expect(fn () => app(ReviewAttendanceFinding::class)->dismiss($finding, $actor, '  '))
        ->toThrow(ValidationException::class);

    $dismissed = app(ReviewAttendanceFinding::class)->dismiss($finding, $actor, 'Clock-out dilakukan di luar aplikasi dan sudah diverifikasi.');

    expect($dismissed->status)->toBe(AttendanceFindingStatus::Dismissed)
        ->and($dismissed->dismissed_at)->not->toBeNull();

    $audit = AuditLog::query()->where('action', 'attendance_finding.dismissed')->sole();

    expect($audit->user_id)->toBe($actor->id)
        ->and($audit->old_values['status'])->toBe(AttendanceFindingStatus::Open->value)
        ->and($audit->new_values['status'])->toBe(AttendanceFindingStatus::Dismissed->value)
        ->and($audit->new_values['reason'])->toBe('Clock-out dilakukan di luar aplikasi dan sudah diverifikasi.');
});

it('accepts a dismissal reason at the 255-character database limit', function () {
    $actor = adminReviewActor(UserRole::Superadmin);
    [$finding] = adminReviewFinding();
    $reason = str_repeat('a', 255);

    $dismissed = app(ReviewAttendanceFinding::class)->dismiss($finding, $actor, $reason);

    expect($dismissed->closure_reason)->toBe($reason)
        ->and($dismissed->status)->toBe(AttendanceFindingStatus::Dismissed)
        ->and(AuditLog::query()->where('action', 'attendance_finding.dismissed')->sole()->new_values['reason'])->toBe($reason);
});

it('rejects a dismissal reason longer than 255 characters without changing the finding', function () {
    $actor = adminReviewActor(UserRole::Superadmin);
    [$finding] = adminReviewFinding();
    $exception = null;

    try {
        app(ReviewAttendanceFinding::class)->dismiss($finding, $actor, str_repeat('a', 256));
    } catch (ValidationException $caught) {
        $exception = $caught;
    }

    expect($exception)->toBeInstanceOf(ValidationException::class)
        ->and($exception->errors())->toHaveKey('reason')
        ->and($finding->fresh()->status)->toBe(AttendanceFindingStatus::Open)
        ->and(AuditLog::query()->where('action', 'attendance_finding.dismissed')->exists())->toBeFalse();
});

it('preserves attendance evidence and rejects invalid repeated transitions', function () {
    $actor = adminReviewActor(UserRole::Admin);
    [$finding, $session] = adminReviewFinding();
    $originalRecordedAt = $session->recorded_at->toISOString();

    $action = app(ReviewAttendanceFinding::class);
    $action->start($finding, $actor);

    expect(fn () => $action->start($finding->fresh(), $actor))
        ->toThrow(ValidationException::class);

    $action->resolve($finding->fresh(), $actor, 'Sudah ditindaklanjuti.');

    expect($session->fresh()->recorded_at->toISOString())->toBe($originalRecordedAt)
        ->and($session->fresh()->type)->toBe(AttendanceType::ClockIn)
        ->and(AuditLog::query()->where('auditable_id', $finding->id)->count())->toBe(2);
});
