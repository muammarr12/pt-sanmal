<?php

use App\Actions\Attendance\RecordAttendance;
use App\Enums\AttendanceFindingPriority;
use App\Enums\AttendanceFindingStatus;
use App\Enums\AttendanceType;
use App\Enums\SelfieSource;
use App\Enums\UserRole;
use App\Enums\WorkType;
use App\Models\AttendanceFinding;
use App\Models\AttendanceRecord;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\User;
use App\Support\Attendance\AttendanceSelfie;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

function attendanceFindingLifecycleEmployee(): Employee
{
    $user = User::factory()->create();
    $user->forceFill(['role' => UserRole::Employee, 'is_active' => true])->save();

    return Employee::query()->create(['user_id' => $user->id]);
}

function attendanceFindingLifecycleSession(Employee $employee): AttendanceRecord
{
    return AttendanceRecord::query()->create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => now()->subHours(13),
        'timezone' => 'Asia/Makassar',
        'attendance_date' => now('Asia/Makassar')->subHours(13)->toDateString(),
    ]);
}

it('automatically closes the finding and appends an audit entry after clock out is persisted', function () {
    Storage::fake(AttendanceSelfie::DISK);

    $employee = attendanceFindingLifecycleEmployee();
    $session = attendanceFindingLifecycleSession($employee);
    $originalRecordedAt = $session->fresh()->recorded_at->toISOString();

    $finding = AttendanceFinding::query()->create([
        'employee_id' => $employee->id,
        'session_anchor_id' => $session->id,
        'rule_key' => 'open_session_threshold',
        'rule_version' => 1,
        'context_date' => $session->attendance_date->toDateString(),
        'priority' => AttendanceFindingPriority::Normal,
        'status' => AttendanceFindingStatus::InReview,
        'first_detected_at' => now()->subHour(),
        'last_detected_at' => now()->subMinute(),
        'reviewed_at' => now()->subMinute(),
        'snapshot' => ['duration_minutes' => 780, 'timezone' => 'Asia/Makassar'],
    ]);

    $priorAudit = AuditLog::record(
        $finding,
        'attendance_finding.review_started',
        ['status' => AttendanceFindingStatus::Open->value],
        ['status' => AttendanceFindingStatus::InReview->value],
    );

    $clockOut = app(RecordAttendance::class)->handle(
        employee: $employee,
        type: AttendanceType::ClockOut,
        workType: null,
        locationId: null,
        projectId: null,
        latitude: null,
        longitude: null,
        accuracy: null,
        selfie: UploadedFile::fake()->image('clock-out.jpg'),
        selfieSource: SelfieSource::Camera,
    );

    $finding->refresh();

    expect($clockOut->session_anchor_id)->toBe($session->id)
        ->and($finding->status)->toBe(AttendanceFindingStatus::Resolved)
        ->and($finding->auto_closed_at)->not->toBeNull()
        ->and($finding->closure_reason)->toBe('Sesi telah ditutup')
        ->and($session->fresh()->recorded_at->toISOString())->toBe($originalRecordedAt)
        ->and(AuditLog::query()->whereKey($priorAudit->id)->exists())->toBeTrue()
        ->and(AuditLog::query()->where('auditable_type', $finding->getMorphClass())
            ->where('auditable_id', $finding->id)
            ->where('action', 'attendance_finding.auto_closed')
            ->exists())->toBeTrue()
        ->and(AuditLog::query()->where('auditable_type', $finding->getMorphClass())
            ->where('auditable_id', $finding->id)->count())->toBe(2);
});

it('does not change attendance findings when a clock out is rejected before persistence', function () {
    Storage::fake(AttendanceSelfie::DISK);

    $employee = attendanceFindingLifecycleEmployee();
    $session = attendanceFindingLifecycleSession($employee);

    $finding = AttendanceFinding::query()->create([
        'employee_id' => $employee->id,
        'session_anchor_id' => $session->id,
        'rule_key' => 'open_session_threshold',
        'rule_version' => 1,
        'context_date' => $session->attendance_date->toDateString(),
        'priority' => AttendanceFindingPriority::Normal,
        'status' => AttendanceFindingStatus::Open,
        'first_detected_at' => now()->subHour(),
        'last_detected_at' => now()->subMinute(),
    ]);

    expect(fn () => app(RecordAttendance::class)->handle(
        employee: $employee,
        type: AttendanceType::ClockOut,
        workType: null,
        locationId: null,
        projectId: null,
        latitude: null,
        longitude: null,
        accuracy: null,
        selfie: UploadedFile::fake()->create('not-an-image.txt', 1, 'text/plain'),
        selfieSource: SelfieSource::Camera,
    ))->toThrow(ValidationException::class);

    expect($finding->fresh()->status)->toBe(AttendanceFindingStatus::Open)
        ->and(AttendanceRecord::query()->where('type', AttendanceType::ClockOut)->exists())->toBeFalse()
        ->and(AuditLog::query()->where('action', 'attendance_finding.auto_closed')->exists())->toBeFalse();
});
