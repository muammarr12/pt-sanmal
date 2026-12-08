<?php

use App\Enums\AttendanceType;
use App\Enums\OvertimeApprovalStatus;
use App\Enums\OvertimeFinalizationSource;
use App\Enums\OvertimeState;
use App\Enums\UserRole;
use App\Enums\WorkType;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\OvertimeRequest;
use App\Models\User;
use App\Services\Attendance\DailyAttendanceStatusService;
use App\Services\Employee\EmployeeDashboardAggregationService;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('subtracts overlapping approved overtime windows only once', function () {
    $service = new EmployeeDashboardAggregationService(new DailyAttendanceStatusService);
    $method = new ReflectionMethod($service, 'mergedOverlapSeconds');

    $seconds = $method->invoke(
        $service,
        Carbon::parse('2026-11-03 08:00:00', 'UTC'),
        Carbon::parse('2026-11-03 17:00:00', 'UTC'),
        collect([
            [
                'start' => Carbon::parse('2026-11-03 12:00:00', 'UTC'),
                'end' => Carbon::parse('2026-11-03 14:00:00', 'UTC'),
                'provisional' => false,
            ],
            [
                'start' => Carbon::parse('2026-11-03 13:00:00', 'UTC'),
                'end' => Carbon::parse('2026-11-03 15:00:00', 'UTC'),
                'provisional' => false,
            ],
        ]),
    );

    expect($seconds)->toBe(10_800);
});

it('clips overtime subtraction to the attendance session and merges adjacent windows', function () {
    $service = new EmployeeDashboardAggregationService(new DailyAttendanceStatusService);
    $method = new ReflectionMethod($service, 'mergedOverlapSeconds');

    $seconds = $method->invoke(
        $service,
        Carbon::parse('2026-11-03 09:00:00', 'UTC'),
        Carbon::parse('2026-11-03 17:00:00', 'UTC'),
        collect([
            [
                'start' => Carbon::parse('2026-11-03 08:00:00', 'UTC'),
                'end' => Carbon::parse('2026-11-03 12:00:00', 'UTC'),
                'provisional' => false,
            ],
            [
                'start' => Carbon::parse('2026-11-03 12:00:00', 'UTC'),
                'end' => Carbon::parse('2026-11-03 13:00:00', 'UTC'),
                'provisional' => false,
            ],
            [
                'start' => Carbon::parse('2026-11-03 18:00:00', 'UTC'),
                'end' => Carbon::parse('2026-11-03 19:00:00', 'UTC'),
                'provisional' => false,
            ],
        ]),
    );

    expect($seconds)->toBe(14_400);
});

function dashboardOvertimeEvent(string $time, int $id): AttendanceRecord
{
    $record = new AttendanceRecord;
    $record->forceFill([
        'id' => $id,
        'recorded_at' => Carbon::parse($time, 'UTC'),
    ]);
    $record->setRelation('approvedCorrection', null);

    return $record;
}

function dashboardOvertimeInterval(EmployeeDashboardAggregationService $service, OvertimeRequest $request, CarbonInterface $now): ?array
{
    $method = new ReflectionMethod($service, 'overtimeInterval');

    return $method->invoke($service, $request, $now);
}

it('uses effective event timestamps for actual overtime finalization after approved corrections', function () {
    $service = new EmployeeDashboardAggregationService(new DailyAttendanceStatusService);
    $clockIn = dashboardOvertimeEvent('2026-11-03 08:00:00', 41);
    $start = dashboardOvertimeEvent('2026-11-03 17:00:00', 42);
    $end = dashboardOvertimeEvent('2026-11-03 19:00:00', 43);

    $start->setRelation('approvedCorrection', new AttendanceCorrection([
        'requested_recorded_at' => Carbon::parse('2026-11-03 17:30:00', 'UTC'),
    ]));
    $end->setRelation('approvedCorrection', new AttendanceCorrection([
        'requested_recorded_at' => Carbon::parse('2026-11-03 20:00:00', 'UTC'),
    ]));

    $request = new OvertimeRequest([
        'state' => OvertimeState::Completed,
        'finalization_source' => 'actual',
    ]);
    $request->setRelation('clockInRecord', $clockIn);
    $request->setRelation('startRecord', $start);
    $request->setRelation('clockOutRecord', $end);

    $interval = dashboardOvertimeInterval($service, $request, Carbon::parse('2026-11-03 21:00:00', 'UTC'));

    expect($interval['start']->toDateTimeString())->toBe('2026-11-03 17:30:00')
        ->and($interval['end']->toDateTimeString())->toBe('2026-11-03 20:00:00')
        ->and($interval['provisional'])->toBeFalse()
        ->and($interval['sessionAnchorId'])->toBe(41);
});

it('keeps manual overtime finalization timestamps authoritative even without startRecord', function () {
    $service = new EmployeeDashboardAggregationService(new DailyAttendanceStatusService);
    $request = new OvertimeRequest([
        'state' => OvertimeState::Completed,
        'approval_status' => OvertimeApprovalStatus::Approved,
        'finalization_source' => 'manual',
        'final_start_at' => Carbon::parse('2026-11-03 18:00:00', 'UTC'),
        'final_end_at' => Carbon::parse('2026-11-03 20:00:00', 'UTC'),
    ]);
    $request->setRelation('clockInRecord', dashboardOvertimeEvent('2026-11-03 08:00:00', 51));
    $request->setRelation('startRecord', null);
    $request->setRelation('clockOutRecord', dashboardOvertimeEvent('2026-11-03 20:30:00', 53));

    $interval = dashboardOvertimeInterval($service, $request, Carbon::parse('2026-11-03 21:00:00', 'UTC'));

    expect($interval['start']->toDateTimeString())->toBe('2026-11-03 18:00:00')
        ->and($interval['end']->toDateTimeString())->toBe('2026-11-03 20:00:00')
        ->and($interval['provisional'])->toBeFalse();
});

it('uses now for running overtime intervals and excludes cancelled or invalid intervals', function () {
    $service = new EmployeeDashboardAggregationService(new DailyAttendanceStatusService);
    $now = CarbonImmutable::parse('2026-11-03 20:00:00', 'UTC');

    $running = new OvertimeRequest(['state' => OvertimeState::InProgress]);
    $running->setRelation('clockInRecord', dashboardOvertimeEvent('2026-11-03 08:00:00', 61));
    $running->setRelation('startRecord', dashboardOvertimeEvent('2026-11-03 18:00:00', 62));
    $running->setRelation('clockOutRecord', null);

    $cancelled = new OvertimeRequest(['state' => OvertimeState::Cancelled]);
    $cancelled->setRelation('clockInRecord', dashboardOvertimeEvent('2026-11-03 08:00:00', 71));
    $cancelled->setRelation('startRecord', dashboardOvertimeEvent('2026-11-03 18:00:00', 72));

    $invalid = new OvertimeRequest(['state' => OvertimeState::Completed, 'finalization_source' => 'manual']);
    $invalid->setRelation('clockInRecord', dashboardOvertimeEvent('2026-11-03 08:00:00', 81));
    $invalid->setRelation('startRecord', dashboardOvertimeEvent('2026-11-03 18:00:00', 82));
    $invalid->setRelation('clockOutRecord', dashboardOvertimeEvent('2026-11-03 19:00:00', 83));
    $invalid->forceFill([
        'final_start_at' => Carbon::parse('2026-11-03 20:00:00', 'UTC'),
        'final_end_at' => Carbon::parse('2026-11-03 19:00:00', 'UTC'),
    ]);

    $runningInterval = dashboardOvertimeInterval($service, $running, $now);

    expect($runningInterval['start']->toDateTimeString())->toBe('2026-11-03 18:00:00')
        ->and($runningInterval['end']->toDateTimeString())->toBe('2026-11-03 20:00:00')
        ->and($runningInterval['provisional'])->toBeTrue()
        ->and(dashboardOvertimeInterval($service, $cancelled, $now))->toBeNull()
        ->and(dashboardOvertimeInterval($service, $invalid, $now))->toBeNull();
});

it('evaluates the current month independently in each Clock In session timezone', function () {
    $service = new EmployeeDashboardAggregationService(new DailyAttendanceStatusService);
    $method = new ReflectionMethod($service, 'isInCurrentMonthForSession');
    $now = CarbonImmutable::parse('2026-10-31 16:30:00', 'UTC');

    $jakartaClockIn = new AttendanceRecord;
    $jakartaClockIn->forceFill([
        'type' => AttendanceType::ClockIn,
        'timezone' => 'Asia/Jakarta',
        'attendance_date' => '2026-10-31',
    ]);
    $jakartaClockIn->setRelation('approvedCorrection', null);

    $makassarClockIn = new AttendanceRecord;
    $makassarClockIn->forceFill([
        'type' => AttendanceType::ClockIn,
        'timezone' => 'Asia/Makassar',
        'attendance_date' => '2026-11-01',
    ]);
    $makassarClockIn->setRelation('approvedCorrection', null);

    expect($method->invoke($service, $jakartaClockIn, $now, 'Asia/Makassar'))->toBeTrue()
        ->and($method->invoke($service, $makassarClockIn, $now, 'Asia/Makassar'))->toBeTrue();
});

it('does not reinterpret a session month using the employee latest timezone', function () {
    $service = new EmployeeDashboardAggregationService(new DailyAttendanceStatusService);
    $method = new ReflectionMethod($service, 'isInCurrentMonthForSession');
    $now = Carbon::parse('2026-10-31 16:30:00', 'UTC');

    $previousMonthInMakassar = new AttendanceRecord;
    $previousMonthInMakassar->forceFill([
        'type' => AttendanceType::ClockIn,
        'timezone' => 'Asia/Makassar',
        'attendance_date' => '2026-10-31',
    ]);
    $previousMonthInMakassar->setRelation('approvedCorrection', null);

    $futureLocalDateInJakarta = new AttendanceRecord;
    $futureLocalDateInJakarta->forceFill([
        'type' => AttendanceType::ClockIn,
        'timezone' => 'Asia/Jakarta',
        'attendance_date' => '2026-11-01',
    ]);
    $futureLocalDateInJakarta->setRelation('approvedCorrection', null);

    expect($method->invoke($service, $previousMonthInMakassar, $now, 'Asia/Makassar'))->toBeFalse()
        ->and($method->invoke($service, $futureLocalDateInJakarta, $now, 'Asia/Makassar'))->toBeFalse();
});

it('uses the Clock In anchor timezone and date for a later session event', function () {
    $service = new EmployeeDashboardAggregationService(new DailyAttendanceStatusService);
    $method = new ReflectionMethod($service, 'isInCurrentMonthForSession');
    $now = Carbon::parse('2026-10-31 16:30:00', 'UTC');

    $clockIn = new AttendanceRecord;
    $clockIn->forceFill([
        'id' => 101,
        'type' => AttendanceType::ClockIn,
        'timezone' => 'Asia/Jakarta',
        'attendance_date' => '2026-10-31',
    ]);
    $clockIn->setRelation('approvedCorrection', null);

    $clockOut = new AttendanceRecord;
    $clockOut->forceFill([
        'type' => AttendanceType::ClockOut,
        'timezone' => 'Asia/Makassar',
        'attendance_date' => '2026-11-01',
    ]);
    $clockOut->setRelation('approvedCorrection', null);
    $clockOut->setRelation('sessionAnchor', $clockIn);

    expect($method->invoke($service, $clockOut, $now, 'Asia/Makassar'))->toBeTrue();
});

it('includes auto-finalized pending overtime in monthly overtimeMinutes and excludes rejected or cancelled overtime', function () {
    $user = User::factory()->create();
    $user->forceFill(['role' => UserRole::Employee, 'is_active' => true])->save();
    $employee = Employee::create(['user_id' => $user->id]);

    $createClosedDay = function (string $date, OvertimeApprovalStatus $approval, OvertimeState $state, ?OvertimeFinalizationSource $source = OvertimeFinalizationSource::Actual) use ($employee): OvertimeRequest {
        $clockIn = AttendanceRecord::create([
            'employee_id' => $employee->id,
            'type' => AttendanceType::ClockIn,
            'work_type' => WorkType::Office,
            'recorded_at' => Carbon::parse($date.' 00:00:00', 'UTC'),
            'timezone' => 'Asia/Makassar',
            'attendance_date' => $date,
        ]);
        $clockIn->forceFill(['session_anchor_id' => $clockIn->id])->save();

        $startRecord = AttendanceRecord::create([
            'employee_id' => $employee->id,
            'session_anchor_id' => $clockIn->id,
            'type' => AttendanceType::OvertimeStart,
            'work_type' => WorkType::Office,
            'recorded_at' => Carbon::parse($date.' 08:00:00', 'UTC'),
            'timezone' => 'Asia/Makassar',
            'attendance_date' => $date,
        ]);

        $clockOut = AttendanceRecord::create([
            'employee_id' => $employee->id,
            'session_anchor_id' => $clockIn->id,
            'type' => AttendanceType::ClockOut,
            'work_type' => WorkType::Office,
            'recorded_at' => Carbon::parse($date.' 10:00:00', 'UTC'),
            'timezone' => 'Asia/Makassar',
            'attendance_date' => $date,
        ]);

        return OvertimeRequest::create([
            'employee_id' => $employee->id,
            'session_date' => $date,
            'clock_in_record_id' => $clockIn->id,
            'start_record_id' => $startRecord->id,
            'clock_out_record_id' => $clockOut->id,
            'scheduled_start_at' => Carbon::parse($date.' 08:00:00', 'UTC'),
            'timezone' => 'Asia/Makassar',
            'state' => $state,
            'approval_status' => $approval,
            'finalization_source' => $source,
            'final_start_at' => Carbon::parse($date.' 08:00:00', 'UTC'),
            'final_end_at' => Carbon::parse($date.' 10:00:00', 'UTC'),
            'finalized_at' => Carbon::parse($date.' 10:00:00', 'UTC'),
        ]);
    };

    // Pending + Completed (auto-finalized): overtime counted (+120m), day stays NeedsReview (workMinutes 0 until approved)
    $pendingDay = $createClosedDay('2026-11-03', OvertimeApprovalStatus::Pending, OvertimeState::Completed);
    // Rejected + NeedsReview: excluded from overtime & day stays NeedsReview (workMinutes 0)
    $createClosedDay('2026-11-04', OvertimeApprovalStatus::Rejected, OvertimeState::NeedsReview);
    // Pending + Cancelled: excluded from overtime, day is Present (+600m workMinutes)
    $createClosedDay('2026-11-05', OvertimeApprovalStatus::Pending, OvertimeState::Cancelled);

    $dashboard = app(EmployeeDashboardAggregationService::class)->forEmployee(
        $employee,
        Carbon::parse('2026-11-10 10:00:00', 'UTC'),
    );

    expect($dashboard['monthly']['overtimeMinutes'])->toBe(120)
        ->and($dashboard['monthly']['workMinutes'])->toBe(600);

    $pendingDay->update(['approval_status' => OvertimeApprovalStatus::Approved]);

    $approvedDashboard = app(EmployeeDashboardAggregationService::class)->forEmployee(
        $employee,
        Carbon::parse('2026-11-10 10:00:00', 'UTC'),
    );

    expect($approvedDashboard['monthly']['overtimeMinutes'])->toBe(120)
        ->and($approvedDashboard['monthly']['workMinutes'])->toBe(1080);
});
