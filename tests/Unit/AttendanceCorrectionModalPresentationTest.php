<?php

use App\Enums\AttendanceType;
use App\Enums\DailyAttendanceStatus;
use App\Enums\OvertimeApprovalStatus;
use App\Enums\OvertimeState;
use App\Enums\WorkType;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\OvertimeRequest;
use App\Models\User;
use App\Presentation\AttendanceCorrectionModalPresentation;
use Tests\TestCase;

uses(TestCase::class);

function correctionEmployee(): Employee
{
    $employee = new Employee;
    $employee->forceFill(['id' => 7]);
    $employee->setRelation('user', new User(['name' => 'Budi Santoso']));

    return $employee;
}

function correctionEvent(AttendanceType $type, string $recordedAtUtc, int $id): AttendanceRecord
{
    $event = (new AttendanceRecord)->forceFill([
        'id' => $id,
        'type' => $type,
        'work_type' => WorkType::Office,
        'timezone' => 'Asia/Makassar',
        'recorded_at' => $recordedAtUtc,
    ]);
    $event->setRelation('approvedCorrection', null);

    return $event;
}

function correctionOvertime(array $attributes = []): OvertimeRequest
{
    return (new OvertimeRequest)->forceFill(array_merge([
        'state' => OvertimeState::NeedsReview,
        'approval_status' => OvertimeApprovalStatus::Pending,
        'timezone' => 'Asia/Makassar',
    ], $attributes));
}

/**
 * @param  array<int, AttendanceRecord>  $events
 * @return array<string, mixed>
 */
function correctionDaily(array $events, ?OvertimeRequest $overtime = null, string $status = 'no_record'): array
{
    return [
        'status' => $status,
        'label' => 'Label harian',
        'events' => collect($events),
        'overtimeRequests' => collect($overtime === null ? [] : [$overtime]),
    ];
}

it('offers only forgot-full-day and change-status when the day has no events', function () {
    $presentation = AttendanceCorrectionModalPresentation::for(
        correctionEmployee(),
        correctionDaily([]),
        '2026-12-10',
        'desktop',
    );

    expect($presentation->tabs)->toBe([
        'forgot_full_day' => __('Input Lupa Absen (1 Hari)'),
        'change_status' => __('Ubah Status Non-Kehadiran'),
    ])
        ->and($presentation->alpineConfig['activeTab'])->toBe('forgot_full_day')
        ->and($presentation->initialFormAction)->toBe(route('admin.rekap-harian.forgot-full-day'))
        ->and($presentation->modalName)->toBe('daily-correction-desktop-7')
        ->and($presentation->employeeName)->toBe('Budi Santoso')
        ->and($presentation->editableEvents)->toBe([])
        ->and($presentation->beforeSummary)->toBe([
            'status' => DailyAttendanceStatus::NoRecord->label(),
            'clockIn' => '—',
            'clockOut' => '—',
        ])
        ->and($presentation->alpineConfig['newStatus'])->toBe(DailyAttendanceStatus::Permission->value)
        ->and($presentation->reopenModal)->toBeFalse()
        ->and($presentation->blockingOvertime)->toBeNull();
});

it('offers complete-clock-out first when only a clock-in exists', function () {
    $presentation = AttendanceCorrectionModalPresentation::for(
        correctionEmployee(),
        correctionDaily([
            // 01:00 UTC = 09:00 WITA.
            correctionEvent(AttendanceType::ClockIn, '2026-12-10 01:00:00', 501),
        ], status: 'incomplete'),
        '2026-12-10',
        'desktop',
    );

    expect(array_keys($presentation->tabs))->toBe(['complete_clock_out', 'edit_event', 'change_status'])
        ->and($presentation->alpineConfig['activeTab'])->toBe('complete_clock_out')
        ->and($presentation->initialFormAction)->toBe(route('admin.rekap-harian.complete-clock-out'))
        // Catatan: PHP mengonversi kunci array numerik '501' menjadi int 501.
        ->and($presentation->editableEvents)->toHaveKey('501')
        ->and($presentation->editableEvents['501']['actionUrl'])->toContain('501')
        ->and($presentation->alpineConfig['completeOut']['clockOutTz'])->toBe('Asia/Makassar')
        ->and($presentation->alpineConfig['completeOut']['clockOutLocal'])->toBe('2026-12-10T17:00')
        ->and($presentation->beforeSummary['clockIn'])->toBe('09:00 WITA (Kantor)')
        ->and($presentation->beforeSummary['clockOut'])->toBe('—')
        ->and($presentation->clockIn)->toBeInstanceOf(AttendanceRecord::class);
});

it('offers confirm-present when a valid pair exists on a non-present day with a blocking overtime', function () {
    $overtime = correctionOvertime();
    $presentation = AttendanceCorrectionModalPresentation::for(
        correctionEmployee(),
        correctionDaily([
            correctionEvent(AttendanceType::ClockIn, '2026-12-10 01:00:00', 601), // 09:00 WITA.
            correctionEvent(AttendanceType::ClockOut, '2026-12-10 04:00:00', 602), // 12:00 WITA.
        ], $overtime, 'needs_review'),
        '2026-12-10',
        'desktop',
    );

    expect(array_keys($presentation->tabs))->toBe(['edit_event', 'confirm_present', 'change_status'])
        ->and($presentation->blockingOvertime)->toBe($overtime)
        ->and($presentation->alpineConfig['activeTab'])->toBe('edit_event')
        ->and($presentation->initialFormAction)->toBe($presentation->tabActionUrls['edit_event'])
        ->and($presentation->initialFormAction)->toContain('601')
        ->and($presentation->alpineConfig['newStatus'])->toBe(DailyAttendanceStatus::Permission->value)
        ->and($presentation->beforeSummary['clockIn'])->toBe('09:00 WITA (Kantor)')
        ->and($presentation->beforeSummary['clockOut'])->toBe('12:00 WITA (Kantor)');
});

it('defaults to edit-event and change-status with a permission fallback on a present day', function () {
    $presentation = AttendanceCorrectionModalPresentation::for(
        correctionEmployee(),
        correctionDaily([
            correctionEvent(AttendanceType::ClockIn, '2026-12-10 01:00:00', 701),
            correctionEvent(AttendanceType::ClockOut, '2026-12-10 04:00:00', 702),
        ], correctionOvertime(['state' => OvertimeState::Cancelled]), 'present'),
        '2026-12-10',
        'desktop',
    );

    expect(array_keys($presentation->tabs))->toBe(['edit_event', 'change_status'])
        ->and($presentation->alpineConfig['activeTab'])->toBe('edit_event')
        ->and($presentation->alpineConfig['newStatus'])->toBe(DailyAttendanceStatus::Permission->value)
        ->and($presentation->blockingOvertime)->toBeNull();
});
