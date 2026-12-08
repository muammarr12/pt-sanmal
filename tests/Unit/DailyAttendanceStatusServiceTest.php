<?php

use App\Enums\AttendanceCorrectionStatus;
use App\Enums\AttendanceType;
use App\Enums\DailyAttendanceStatus;
use App\Enums\GeoLocationStatus;
use App\Enums\OvertimeApprovalStatus;
use App\Enums\OvertimeState;
use App\Enums\TimezoneSource;
use App\Enums\UserRole;
use App\Enums\WorkType;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceRecord;
use App\Models\DailyStatusCorrection;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\OvertimeRequest;
use App\Models\User;
use App\Services\Attendance\DailyAttendanceStatusService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

function dailyStatusEvent(AttendanceType $type): AttendanceRecord
{
    return new AttendanceRecord([
        'type' => $type,
        'timezone_source' => 'legacy',
        'location_status' => 'captured',
        'recorded_at' => Carbon::parse($type === AttendanceType::ClockIn ? '2026-11-03 08:00:00' : '2026-11-03 17:00:00', 'UTC'),
    ]);
}

function dailyStatusLeave(string $code): LeaveRequest
{
    $leave = new LeaveRequest;
    $leave->setRelation('leaveType', new LeaveType(['code' => $code, 'name' => $code]));

    return $leave;
}

it('gives an explicit administrative correction precedence over events and leave requests', function () {
    $correction = new DailyStatusCorrection(['status' => DailyAttendanceStatus::Absent, 'reason' => 'Koreksi admin']);

    $result = (new DailyAttendanceStatusService)->resolveStatus(
        collect([dailyStatusEvent(AttendanceType::ClockIn)]),
        collect([dailyStatusLeave('sakit')]),
        $correction,
    );

    expect($result['status'])->toBe(DailyAttendanceStatus::Absent->value)
        ->and($result['needs_review'])->toBeFalse()
        ->and($result['reason'])->toBe('Koreksi admin');
});

it('marks different approved leave categories on the same day for review', function () {
    $result = (new DailyAttendanceStatusService)->resolveStatus(
        collect(),
        collect([dailyStatusLeave('sakit'), dailyStatusLeave('cuti')]),
        null,
    );

    expect($result['status'])->toBe(DailyAttendanceStatus::NeedsReview->value)
        ->and($result['needs_review'])->toBeTrue();
});

it('marks approved leave combined with an attendance event for review', function () {
    $result = (new DailyAttendanceStatusService)->resolveStatus(
        collect([dailyStatusEvent(AttendanceType::ClockIn)]),
        collect([dailyStatusLeave('izin')]),
        null,
    );

    expect($result['status'])->toBe(DailyAttendanceStatus::NeedsReview->value)
        ->and($result['needs_review'])->toBeTrue();
});

it('maps approved leave categories to daily statuses', function (string $code, DailyAttendanceStatus $expected) {
    $result = (new DailyAttendanceStatusService)->resolveStatus(
        collect(),
        collect([dailyStatusLeave($code)]),
        null,
    );

    expect($result['status'])->toBe($expected->value);
})->with([
    'sick leave' => ['sakit', DailyAttendanceStatus::Sick],
    'annual leave' => ['cuti', DailyAttendanceStatus::Leave],
    'permission' => ['izin', DailyAttendanceStatus::Permission],
]);

it('marks a day present only when both clock-in and clock-out events exist', function () {
    $service = new DailyAttendanceStatusService;

    $complete = $service->resolveStatus(
        collect([
            dailyStatusEvent(AttendanceType::ClockIn),
            dailyStatusEvent(AttendanceType::ClockOut),
        ]),
        collect(),
        null,
    );

    expect($complete['status'])->toBe(DailyAttendanceStatus::Present->value);
});

it('marks clock-in without clock-out as needs review', function () {
    $service = new DailyAttendanceStatusService;

    $result = $service->resolveStatus(
        collect([dailyStatusEvent(AttendanceType::ClockIn)]),
        collect(),
        null,
    );

    expect($result['status'])->toBe(DailyAttendanceStatus::NeedsReview->value)
        ->and($result['needs_review'])->toBeTrue()
        ->and($result['reason'])->toContain('Clock Out');
});

it('keeps a day without events or leave as no record rather than absent', function () {
    $result = (new DailyAttendanceStatusService)->resolveStatus(collect(), collect(), null);

    expect($result['status'])->toBe(DailyAttendanceStatus::NoRecord->value)
        ->and($result['status'])->not->toBe(DailyAttendanceStatus::Absent->value);
});

it('marks duplicate clock-in events on the same attendance date for review', function () {
    $result = (new DailyAttendanceStatusService)->resolveStatus(
        collect([
            dailyStatusEvent(AttendanceType::ClockIn),
            dailyStatusEvent(AttendanceType::ClockIn),
            dailyStatusEvent(AttendanceType::ClockOut),
        ]),
        collect(),
        null,
    );

    expect($result['status'])->toBe(DailyAttendanceStatus::NeedsReview->value)
        ->and($result['needs_review'])->toBeTrue();
});

it('marks correction-generated events without GPS as present rather than needs review', function () {
    $clockIn = new AttendanceRecord([
        'type' => AttendanceType::ClockIn,
        'timezone_source' => TimezoneSource::Correction,
        'location_status' => GeoLocationStatus::Unavailable,
        'recorded_at' => Carbon::parse('2026-11-03 00:00:00', 'UTC'),
    ]);
    $clockOut = new AttendanceRecord([
        'type' => AttendanceType::ClockOut,
        'timezone_source' => TimezoneSource::Correction,
        'location_status' => GeoLocationStatus::Unavailable,
        'recorded_at' => Carbon::parse('2026-11-03 09:00:00', 'UTC'),
    ]);

    $result = (new DailyAttendanceStatusService)->resolveStatus(
        collect([$clockIn, $clockOut]),
        collect(),
        null,
    );

    expect($result['status'])->toBe(DailyAttendanceStatus::Present->value)
        ->and($result['needs_review'])->toBeFalse();
});

it('uses explicit leave type daily_status before falling back to text matching', function () {
    $leave = new LeaveRequest;
    $leave->setRelation('leaveType', new LeaveType([
        'code' => 'melahirkan',
        'name' => 'Melahirkan',
        'daily_status' => DailyAttendanceStatus::Leave,
    ]));

    $result = (new DailyAttendanceStatusService)->resolveStatus(
        collect(),
        collect([$leave]),
        null,
    );

    expect($result['status'])->toBe(DailyAttendanceStatus::Leave->value);
});

it('flags completed sessions exceeding max regular hours without overtime and keeps 9h 59m present', function () {
    $service = new DailyAttendanceStatusService;

    $clockIn = new AttendanceRecord([
        'type' => AttendanceType::ClockIn,
        'timezone_source' => TimezoneSource::Manual,
        'location_status' => GeoLocationStatus::Captured,
        'recorded_at' => Carbon::parse('2026-11-03 00:00:00', 'UTC'),
    ]);

    $underLimitOut = new AttendanceRecord([
        'type' => AttendanceType::ClockOut,
        'timezone_source' => TimezoneSource::SessionAnchor,
        'location_status' => GeoLocationStatus::Captured,
        'recorded_at' => Carbon::parse('2026-11-03 09:59:00', 'UTC'),
    ]);

    $overLimitOut = new AttendanceRecord([
        'type' => AttendanceType::ClockOut,
        'timezone_source' => TimezoneSource::SessionAnchor,
        'location_status' => GeoLocationStatus::Captured,
        'recorded_at' => Carbon::parse('2026-11-03 10:01:00', 'UTC'),
    ]);

    $underLimit = $service->resolveStatus(collect([$clockIn, $underLimitOut]), collect(), null, '2026-11-03');
    $overLimit = $service->resolveStatus(collect([$clockIn, $overLimitOut]), collect(), null, '2026-11-03');

    expect($underLimit['status'])->toBe(DailyAttendanceStatus::Present->value)
        ->and($underLimit['needs_review'])->toBeFalse()
        ->and($overLimit['status'])->toBe(DailyAttendanceStatus::NeedsReview->value)
        ->and($overLimit['needs_review'])->toBeTrue();
});

it('allows sessions up to 16h with approved overtime and flags 16h 01m for review', function () {
    $service = new DailyAttendanceStatusService;

    $clockIn = new AttendanceRecord([
        'type' => AttendanceType::ClockIn,
        'timezone_source' => TimezoneSource::Manual,
        'location_status' => GeoLocationStatus::Captured,
        'recorded_at' => Carbon::parse('2026-11-03 00:00:00', 'UTC'),
    ]);

    $thirteenHoursOut = new AttendanceRecord([
        'type' => AttendanceType::ClockOut,
        'timezone_source' => TimezoneSource::SessionAnchor,
        'location_status' => GeoLocationStatus::Captured,
        'recorded_at' => Carbon::parse('2026-11-03 13:00:00', 'UTC'),
    ]);

    $sixteenPlusOut = new AttendanceRecord([
        'type' => AttendanceType::ClockOut,
        'timezone_source' => TimezoneSource::SessionAnchor,
        'location_status' => GeoLocationStatus::Captured,
        'recorded_at' => Carbon::parse('2026-11-03 16:01:00', 'UTC'),
    ]);

    $overtime = new OvertimeRequest([
        'session_date' => '2026-11-03',
        'state' => OvertimeState::Completed,
        'approval_status' => OvertimeApprovalStatus::Approved,
        'clock_out_record_id' => 999,
        'final_start_at' => Carbon::parse('2026-11-03 10:00:00', 'UTC'),
        'final_end_at' => Carbon::parse('2026-11-03 13:00:00', 'UTC'),
    ]);

    $thirteenResult = $service->resolveStatus(
        collect([$clockIn, $thirteenHoursOut]),
        collect(),
        null,
        '2026-11-03',
        null,
        collect([$overtime]),
    );

    $overMaxResult = $service->resolveStatus(
        collect([$clockIn, $sixteenPlusOut]),
        collect(),
        null,
        '2026-11-03',
        null,
        collect([$overtime]),
    );

    expect($thirteenResult['status'])->toBe(DailyAttendanceStatus::Present->value)
        ->and($overMaxResult['status'])->toBe(DailyAttendanceStatus::NeedsReview->value);
});

it('flags completed sessions shorter than 60 minutes for review', function () {
    $service = new DailyAttendanceStatusService;

    $clockIn = new AttendanceRecord([
        'type' => AttendanceType::ClockIn,
        'timezone_source' => TimezoneSource::Manual,
        'location_status' => GeoLocationStatus::Captured,
        'recorded_at' => Carbon::parse('2026-11-03 00:00:00', 'UTC'),
    ]);
    $clockOut = new AttendanceRecord([
        'type' => AttendanceType::ClockOut,
        'timezone_source' => TimezoneSource::SessionAnchor,
        'location_status' => GeoLocationStatus::Captured,
        'recorded_at' => Carbon::parse('2026-11-03 00:45:00', 'UTC'),
    ]);

    $result = $service->resolveStatus(collect([$clockIn, $clockOut]), collect(), null, '2026-11-03');

    expect($result['status'])->toBe(DailyAttendanceStatus::NeedsReview->value)
        ->and($result['needs_review'])->toBeTrue();
});

it('flags completed pending overtime for review and clears once approved within max duration', function () {
    $service = new DailyAttendanceStatusService;

    $clockIn = new AttendanceRecord([
        'type' => AttendanceType::ClockIn,
        'timezone_source' => TimezoneSource::Manual,
        'location_status' => GeoLocationStatus::Captured,
        'recorded_at' => Carbon::parse('2026-11-03 00:00:00', 'UTC'),
    ]);
    $clockOut = new AttendanceRecord([
        'type' => AttendanceType::ClockOut,
        'timezone_source' => TimezoneSource::SessionAnchor,
        'location_status' => GeoLocationStatus::Captured,
        'recorded_at' => Carbon::parse('2026-11-03 11:00:00', 'UTC'),
    ]);

    $pendingOvertime = new OvertimeRequest([
        'session_date' => '2026-11-03',
        'state' => OvertimeState::Completed,
        'approval_status' => OvertimeApprovalStatus::Pending,
        'clock_out_record_id' => 999,
        'final_start_at' => Carbon::parse('2026-11-03 08:00:00', 'UTC'),
        'final_end_at' => Carbon::parse('2026-11-03 11:00:00', 'UTC'),
    ]);

    $pendingResult = $service->resolveStatus(
        collect([$clockIn, $clockOut]),
        collect(),
        null,
        '2026-11-03',
        null,
        collect([$pendingOvertime]),
    );

    $approvedOvertime = new OvertimeRequest([
        'session_date' => '2026-11-03',
        'state' => OvertimeState::Completed,
        'approval_status' => OvertimeApprovalStatus::Approved,
        'clock_out_record_id' => 999,
        'final_start_at' => Carbon::parse('2026-11-03 08:00:00', 'UTC'),
        'final_end_at' => Carbon::parse('2026-11-03 11:00:00', 'UTC'),
    ]);

    $approvedResult = $service->resolveStatus(
        collect([$clockIn, $clockOut]),
        collect(),
        null,
        '2026-11-03',
        null,
        collect([$approvedOvertime]),
    );

    expect($pendingResult['status'])->toBe(DailyAttendanceStatus::NeedsReview->value)
        ->and($approvedResult['status'])->toBe(DailyAttendanceStatus::Present->value);
});

it('flags pre-approved overtime exceeding 4h in NeedsReview state and clears once confirmed actual', function () {
    $service = new DailyAttendanceStatusService;

    $clockIn = new AttendanceRecord([
        'type' => AttendanceType::ClockIn,
        'timezone_source' => TimezoneSource::Manual,
        'location_status' => GeoLocationStatus::Captured,
        'recorded_at' => Carbon::parse('2026-11-03 00:00:00', 'UTC'),
    ]);
    $clockOut = new AttendanceRecord([
        'type' => AttendanceType::ClockOut,
        'timezone_source' => TimezoneSource::SessionAnchor,
        'location_status' => GeoLocationStatus::Captured,
        'recorded_at' => Carbon::parse('2026-11-03 13:00:00', 'UTC'),
    ]);

    $needsReviewOvertime = new OvertimeRequest([
        'session_date' => '2026-11-03',
        'state' => OvertimeState::NeedsReview,
        'approval_status' => OvertimeApprovalStatus::Approved,
        'clock_out_record_id' => 999,
        'final_start_at' => Carbon::parse('2026-11-03 08:00:00', 'UTC'),
        'final_end_at' => Carbon::parse('2026-11-03 13:00:00', 'UTC'),
    ]);

    $flaggedResult = $service->resolveStatus(
        collect([$clockIn, $clockOut]),
        collect(),
        null,
        '2026-11-03',
        null,
        collect([$needsReviewOvertime]),
    );

    $confirmedOvertime = new OvertimeRequest([
        'session_date' => '2026-11-03',
        'state' => OvertimeState::Completed,
        'approval_status' => OvertimeApprovalStatus::Approved,
        'clock_out_record_id' => 999,
        'final_start_at' => Carbon::parse('2026-11-03 08:00:00', 'UTC'),
        'final_end_at' => Carbon::parse('2026-11-03 13:00:00', 'UTC'),
    ]);

    $confirmedResult = $service->resolveStatus(
        collect([$clockIn, $clockOut]),
        collect(),
        null,
        '2026-11-03',
        null,
        collect([$confirmedOvertime]),
    );

    expect($flaggedResult['status'])->toBe(DailyAttendanceStatus::NeedsReview->value)
        ->and($confirmedResult['status'])->toBe(DailyAttendanceStatus::Present->value);
});

it('evaluates open session today in clock-in timezone and flags open sessions over 12 hours', function () {
    $service = new DailyAttendanceStatusService;

    // 23:30 WIB on 2026-11-03 = 16:30 UTC = 00:30 WITA on 2026-11-04
    $wibClockIn = new AttendanceRecord([
        'type' => AttendanceType::ClockIn,
        'timezone' => 'Asia/Jakarta',
        'timezone_source' => TimezoneSource::Manual,
        'location_status' => GeoLocationStatus::Captured,
        'attendance_date' => '2026-11-03',
        'recorded_at' => Carbon::parse('2026-11-03 16:30:00', 'UTC'),
    ]);

    $sameWibDayAsOf = Carbon::parse('2026-11-03 16:45:00', 'UTC'); // 23:45 WIB (15m open, 00:45 WITA next day)
    $incompleteResult = $service->resolveStatus(collect([$wibClockIn]), collect(), null, '2026-11-03', $sameWibDayAsOf);

    $earlyWibClockIn = new AttendanceRecord([
        'type' => AttendanceType::ClockIn,
        'timezone' => 'Asia/Jakarta',
        'timezone_source' => TimezoneSource::Manual,
        'location_status' => GeoLocationStatus::Captured,
        'attendance_date' => '2026-11-03',
        'recorded_at' => Carbon::parse('2026-11-02 18:00:00', 'UTC'), // 01:00 WIB on 2026-11-03
    ]);
    $sameDayOverThreshold = Carbon::parse('2026-11-03 06:01:00', 'UTC'); // 13:01 WIB on 2026-11-03 (12h 01m open)
    $flaggedOpenResult = $service->resolveStatus(collect([$earlyWibClockIn]), collect(), null, '2026-11-03', $sameDayOverThreshold);

    expect($incompleteResult['status'])->toBe(DailyAttendanceStatus::Incomplete->value)
        ->and($flaggedOpenResult['status'])->toBe(DailyAttendanceStatus::NeedsReview->value);
});

it('batch-loads overtime requests in constant queries inside forEmployeesDateRange', function () {
    $makeEmployee = function (string $name): Employee {
        $user = User::factory()->create(['name' => $name]);
        $user->forceFill(['role' => UserRole::Employee, 'is_active' => true])->save();

        return Employee::query()->create(['user_id' => $user->id]);
    };

    $emp1 = $makeEmployee('Batch OT 1');
    $emp2 = $makeEmployee('Batch OT 2');

    foreach ([$emp1, $emp2] as $emp) {
        $in = AttendanceRecord::query()->create([
            'employee_id' => $emp->id,
            'type' => AttendanceType::ClockIn,
            'work_type' => WorkType::Office,
            'recorded_at' => Carbon::parse('2026-11-03 00:00:00', 'UTC'),
            'timezone' => 'Asia/Makassar',
            'timezone_source' => TimezoneSource::Manual,
            'location_status' => GeoLocationStatus::Captured,
            'attendance_date' => '2026-11-03',
        ]);
        $out = AttendanceRecord::query()->create([
            'employee_id' => $emp->id,
            'session_anchor_id' => $in->id,
            'type' => AttendanceType::ClockOut,
            'work_type' => WorkType::Office,
            'recorded_at' => Carbon::parse('2026-11-03 11:00:00', 'UTC'),
            'timezone' => 'Asia/Makassar',
            'timezone_source' => TimezoneSource::SessionAnchor,
            'location_status' => GeoLocationStatus::Captured,
            'attendance_date' => '2026-11-03',
        ]);
        OvertimeRequest::query()->create([
            'employee_id' => $emp->id,
            'session_date' => '2026-11-03',
            'clock_in_record_id' => $in->id,
            'clock_out_record_id' => $out->id,
            'scheduled_start_at' => Carbon::parse('2026-11-03 08:00:00', 'UTC'),
            'timezone' => 'Asia/Makassar',
            'state' => OvertimeState::Completed,
            'approval_status' => OvertimeApprovalStatus::Pending,
            'final_start_at' => Carbon::parse('2026-11-03 08:00:00', 'UTC'),
            'final_end_at' => Carbon::parse('2026-11-03 11:00:00', 'UTC'),
        ]);
    }

    $service = new DailyAttendanceStatusService;

    DB::flushQueryLog();
    DB::enableQueryLog();
    $oneResult = $service->forEmployeesDateRange(collect([$emp1]), '2026-11-03', '2026-11-03');
    $oneCount = count(DB::getQueryLog());

    DB::flushQueryLog();
    $twoResult = $service->forEmployeesDateRange(collect([$emp1, $emp2]), '2026-11-03', '2026-11-03');
    $twoCount = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($oneCount)->toBe($twoCount)
        ->and($oneResult[$emp1->id]['2026-11-03']['status'])->toBe(DailyAttendanceStatus::NeedsReview->value)
        ->and($twoResult[$emp2->id]['2026-11-03']['status'])->toBe(DailyAttendanceStatus::NeedsReview->value);
});

it('does not fall back to session_date and flag an empty day as NeedsReview when linked ClockIn is corrected out of range', function () {
    $user = User::factory()->create(['name' => 'Out Of Range OT']);
    $user->forceFill(['role' => UserRole::Employee, 'is_active' => true])->save();
    $employee = Employee::query()->create(['user_id' => $user->id]);

    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

    $clockIn = AttendanceRecord::query()->create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => Carbon::parse('2026-11-03 00:00:00', 'UTC'),
        'timezone' => 'Asia/Makassar',
        'timezone_source' => TimezoneSource::Manual,
        'location_status' => GeoLocationStatus::Captured,
        'attendance_date' => '2026-11-03',
    ]);

    $clockOut = AttendanceRecord::query()->create([
        'employee_id' => $employee->id,
        'session_anchor_id' => $clockIn->id,
        'type' => AttendanceType::ClockOut,
        'work_type' => WorkType::Office,
        'recorded_at' => Carbon::parse('2026-11-03 11:00:00', 'UTC'),
        'timezone' => 'Asia/Makassar',
        'timezone_source' => TimezoneSource::SessionAnchor,
        'location_status' => GeoLocationStatus::Captured,
        'attendance_date' => '2026-11-03',
    ]);

    AttendanceCorrection::query()->create([
        'employee_id' => $employee->id,
        'attendance_record_id' => $clockIn->id,
        'session_anchor_id' => $clockIn->id,
        'requested_type' => AttendanceType::ClockIn,
        'requested_recorded_at' => Carbon::parse('2026-11-10 00:00:00', 'UTC'),
        'attendance_date' => '2026-11-10',
        'reason' => 'Pindah tanggal sesi ke 10 November.',
        'status' => AttendanceCorrectionStatus::Approved,
        'reviewed_by' => $admin->id,
        'reviewed_at' => now(),
    ]);

    OvertimeRequest::query()->create([
        'employee_id' => $employee->id,
        'session_date' => '2026-11-03',
        'clock_in_record_id' => $clockIn->id,
        'clock_out_record_id' => $clockOut->id,
        'scheduled_start_at' => Carbon::parse('2026-11-03 08:00:00', 'UTC'),
        'timezone' => 'Asia/Makassar',
        'state' => OvertimeState::Completed,
        'approval_status' => OvertimeApprovalStatus::Pending,
        'final_start_at' => Carbon::parse('2026-11-03 08:00:00', 'UTC'),
        'final_end_at' => Carbon::parse('2026-11-03 11:00:00', 'UTC'),
    ]);

    $service = new DailyAttendanceStatusService;
    $range = $service->forEmployeesDateRange(collect([$employee]), '2026-11-01', '2026-11-05');

    expect($range[$employee->id]['2026-11-03']['status'])->toBe(DailyAttendanceStatus::NoRecord->value)
        ->and($range[$employee->id]['2026-11-03']['needs_review'])->toBeFalse()
        ->and($range[$employee->id]['2026-11-03']['overtimeRequests'])->toBeEmpty();
});
