<?php

use App\Enums\AttendanceCorrectionStatus;
use App\Enums\AttendanceType;
use App\Enums\DailyAttendanceStatus;
use App\Enums\GeoLocationStatus;
use App\Enums\LeaveRequestStatus;
use App\Enums\OvertimeApprovalStatus;
use App\Enums\OvertimeFinalizationSource;
use App\Enums\OvertimeState;
use App\Enums\TimezoneSource;
use App\Enums\UserRole;
use App\Enums\WorkType;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceRecord;
use App\Models\DailyStatusCorrection;
use App\Models\Employee;
use App\Models\EmploymentPeriod;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\OvertimeRequest;
use App\Models\User;
use App\Services\Reporting\DailyAttendanceReportQueryService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

function createMonthlyQueryEmployee(string $name, string $joinedAt = '2026-10-01', ?string $endedAt = null): Employee
{
    $user = User::factory()->create([
        'name' => $name,
        'created_at' => Carbon::parse($joinedAt.' 00:00:00', 'Asia/Makassar'),
    ]);
    $user->forceFill([
        'role' => UserRole::Employee,
        'is_active' => $endedAt === null,
    ])->save();

    $employee = Employee::query()->create([
        'user_id' => $user->id,
        'joined_at' => $joinedAt,
    ]);

    EmploymentPeriod::query()->create([
        'employee_id' => $employee->id,
        'started_at' => Carbon::parse($joinedAt.' 00:00:00', 'Asia/Makassar'),
        'ended_at' => $endedAt !== null ? Carbon::parse($endedAt.' 23:59:59', 'Asia/Makassar') : null,
        'reason' => 'account_created',
    ]);

    return $employee;
}

afterEach(function (): void {
    Carbon::setTestNow();
    DB::disableQueryLog();
});

it('builds monthly per-employee rows in descending date order with exact UTC work, payroll overtime, summary counts, and stable filters', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-10 05:00:00 UTC'));

    $admin = User::factory()->create(['role' => UserRole::Admin, 'is_active' => true]);
    $employee = createMonthlyQueryEmployee('Pegawai Bulanan', '2026-11-03');

    // 2026-11-09: WIB ClockIn (08:00 WIB = 01:00 UTC) -> WITA ClockOut (18:00 WITA = 10:00 UTC) = 540 min + 60m approved finalized overtime
    $clockInNov9 = AttendanceRecord::query()->create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => Carbon::parse('2026-11-09 01:00:00', 'UTC'),
        'timezone' => 'Asia/Jakarta',
        'timezone_source' => TimezoneSource::Manual,
        'location_status' => GeoLocationStatus::Captured,
        'attendance_date' => '2026-11-09',
    ]);
    $overtimeStartNov9 = AttendanceRecord::query()->create([
        'employee_id' => $employee->id,
        'session_anchor_id' => $clockInNov9->id,
        'type' => AttendanceType::OvertimeStart,
        'work_type' => WorkType::Onsite,
        'recorded_at' => Carbon::parse('2026-11-09 09:00:00', 'UTC'),
        'timezone' => 'Asia/Makassar',
        'timezone_source' => TimezoneSource::Manual,
        'location_status' => GeoLocationStatus::Captured,
        'attendance_date' => '2026-11-09',
    ]);
    $clockOutNov9 = AttendanceRecord::query()->create([
        'employee_id' => $employee->id,
        'session_anchor_id' => $clockInNov9->id,
        'type' => AttendanceType::ClockOut,
        'work_type' => WorkType::Onsite,
        'recorded_at' => Carbon::parse('2026-11-09 10:00:00', 'UTC'),
        'timezone' => 'Asia/Makassar',
        'timezone_source' => TimezoneSource::Manual,
        'location_status' => GeoLocationStatus::Captured,
        'attendance_date' => '2026-11-09',
    ]);
    OvertimeRequest::query()->create([
        'employee_id' => $employee->id,
        'session_date' => '2026-11-09',
        'clock_in_record_id' => $clockInNov9->id,
        'start_record_id' => $overtimeStartNov9->id,
        'clock_out_record_id' => $clockOutNov9->id,
        'reason' => 'Lembur selesai dan disetujui',
        'scheduled_start_at' => Carbon::parse('2026-11-09 09:00:00', 'UTC'),
        'scheduled_end_at' => Carbon::parse('2026-11-09 10:00:00', 'UTC'),
        'timezone' => 'Asia/Makassar',
        'state' => OvertimeState::Completed,
        'approval_status' => OvertimeApprovalStatus::Approved,
        'finalization_source' => OvertimeFinalizationSource::Actual,
        'final_start_at' => Carbon::parse('2026-11-09 09:00:00', 'UTC'),
        'final_end_at' => Carbon::parse('2026-11-09 10:00:00', 'UTC'),
        'finalized_at' => Carbon::parse('2026-11-09 10:00:00', 'UTC'),
    ]);

    // 2026-11-08: 480 min work + finalized Pending overtime (45m, counted & triggers NeedsReview), plus Rejected (90m) and Cancelled (120m) excluded
    $clockInNov8 = AttendanceRecord::query()->create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => Carbon::parse('2026-11-08 01:00:00', 'UTC'),
        'timezone' => 'Asia/Makassar',
        'timezone_source' => TimezoneSource::Manual,
        'location_status' => GeoLocationStatus::Captured,
        'attendance_date' => '2026-11-08',
    ]);
    $clockOutNov8 = AttendanceRecord::query()->create([
        'employee_id' => $employee->id,
        'session_anchor_id' => $clockInNov8->id,
        'type' => AttendanceType::ClockOut,
        'work_type' => WorkType::Office,
        'recorded_at' => Carbon::parse('2026-11-08 09:00:00', 'UTC'),
        'timezone' => 'Asia/Makassar',
        'timezone_source' => TimezoneSource::Manual,
        'location_status' => GeoLocationStatus::Captured,
        'attendance_date' => '2026-11-08',
    ]);
    OvertimeRequest::query()->create([
        'employee_id' => $employee->id,
        'session_date' => '2026-11-08',
        'clock_in_record_id' => $clockInNov8->id,
        'clock_out_record_id' => $clockOutNov8->id,
        'reason' => 'Lembur pending terfinalisasi',
        'scheduled_start_at' => Carbon::parse('2026-11-08 08:15:00', 'UTC'),
        'scheduled_end_at' => Carbon::parse('2026-11-08 09:00:00', 'UTC'),
        'timezone' => 'Asia/Makassar',
        'state' => OvertimeState::Completed,
        'approval_status' => OvertimeApprovalStatus::Pending,
        'finalization_source' => OvertimeFinalizationSource::Actual,
        'final_start_at' => Carbon::parse('2026-11-08 08:15:00', 'UTC'),
        'final_end_at' => Carbon::parse('2026-11-08 09:00:00', 'UTC'),
        'finalized_at' => Carbon::parse('2026-11-08 09:00:00', 'UTC'),
    ]);
    OvertimeRequest::query()->create([
        'employee_id' => $employee->id,
        'session_date' => '2026-11-08',
        'reason' => 'Lembur ditolak',
        'scheduled_start_at' => Carbon::parse('2026-11-08 10:00:00', 'UTC'),
        'scheduled_end_at' => Carbon::parse('2026-11-08 11:30:00', 'UTC'),
        'timezone' => 'Asia/Makassar',
        'state' => OvertimeState::Completed,
        'approval_status' => OvertimeApprovalStatus::Rejected,
        'finalization_source' => OvertimeFinalizationSource::Actual,
        'final_start_at' => Carbon::parse('2026-11-08 10:00:00', 'UTC'),
        'final_end_at' => Carbon::parse('2026-11-08 11:30:00', 'UTC'),
        'finalized_at' => Carbon::parse('2026-11-08 11:30:00', 'UTC'),
    ]);
    OvertimeRequest::query()->create([
        'employee_id' => $employee->id,
        'session_date' => '2026-11-08',
        'reason' => 'Lembur dibatalkan',
        'scheduled_start_at' => Carbon::parse('2026-11-08 12:00:00', 'UTC'),
        'scheduled_end_at' => Carbon::parse('2026-11-08 14:00:00', 'UTC'),
        'timezone' => 'Asia/Makassar',
        'state' => OvertimeState::Cancelled,
        'approval_status' => OvertimeApprovalStatus::Approved,
        'finalization_source' => OvertimeFinalizationSource::Actual,
        'final_start_at' => Carbon::parse('2026-11-08 12:00:00', 'UTC'),
        'final_end_at' => Carbon::parse('2026-11-08 14:00:00', 'UTC'),
        'finalized_at' => Carbon::parse('2026-11-08 14:00:00', 'UTC'),
    ]);

    // 2026-11-07 (Sick), 2026-11-06 (Permission), 2026-11-05 (Leave), 2026-11-04 (Permission), 2026-11-03 (NoRecord)
    DailyStatusCorrection::query()->create([
        'employee_id' => $employee->id,
        'attendance_date' => '2026-11-07',
        'status' => DailyAttendanceStatus::Sick,
        'reason' => 'Sakit demam',
        'created_by' => $admin->id,
    ]);
    DailyStatusCorrection::query()->create([
        'employee_id' => $employee->id,
        'attendance_date' => '2026-11-06',
        'status' => DailyAttendanceStatus::Permission,
        'reason' => 'Izin keluarga',
        'created_by' => $admin->id,
    ]);
    $leaveType = LeaveType::query()->create([
        'code' => 'cuti',
        'name' => 'Cuti Tahunan',
        'daily_status' => DailyAttendanceStatus::Leave,
        'is_active' => true,
    ]);
    LeaveRequest::query()->create([
        'employee_id' => $employee->id,
        'leave_type_id' => $leaveType->id,
        'start_date' => '2026-11-05',
        'end_date' => '2026-11-05',
        'reason' => 'Cuti disetujui',
        'status' => LeaveRequestStatus::Approved,
    ]);
    DailyStatusCorrection::query()->create([
        'employee_id' => $employee->id,
        'attendance_date' => '2026-11-04',
        'status' => DailyAttendanceStatus::Permission,
        'reason' => 'Tidak ada kabar',
        'created_by' => $admin->id,
    ]);

    // 2026-11-10: Pending leave request (status stays NoRecord, but has activity)
    LeaveRequest::query()->create([
        'employee_id' => $employee->id,
        'leave_type_id' => $leaveType->id,
        'start_date' => '2026-11-10',
        'end_date' => '2026-11-10',
        'reason' => 'Pengajuan masih menunggu',
        'status' => LeaveRequestStatus::Pending,
    ]);

    $service = app(DailyAttendanceReportQueryService::class);
    $allResult = $service->buildMonthlyForEmployee($employee, '2026-11');

    expect($allResult['rows']->pluck('date')->all())->toBe([
        '2026-11-10',
        '2026-11-09',
        '2026-11-08',
        '2026-11-07',
        '2026-11-06',
        '2026-11-05',
        '2026-11-04',
        '2026-11-03',
    ]);

    $nov9Row = $allResult['rows']->firstWhere('date', '2026-11-09');
    $nov8Row = $allResult['rows']->firstWhere('date', '2026-11-08');

    expect($nov9Row['daily']['status'])->toBe(DailyAttendanceStatus::Present->value)
        ->and($nov9Row['daily']['duration_minutes'])->toBe(540)
        ->and($nov9Row['daily']['duration_label'])->toBe('9j')
        ->and($nov9Row['daily']['overtime_minutes'])->toBe(60)
        ->and($nov9Row['daily']['overtime_label'])->toBe('1j')
        ->and($nov8Row['daily']['status'])->toBe(DailyAttendanceStatus::NeedsReview->value)
        ->and($nov8Row['daily']['overtime_minutes'])->toBe(45)
        ->and($nov8Row['daily']['overtime_label'])->toBe('45m');

    $expectedSummary = [
        'present_days' => 1,
        'work_minutes' => 1020,
        'work_label' => '17j',
        'overtime_minutes' => 105,
        'overtime_label' => '1j 45m',
        'needs_review_days' => 1,
        'non_present_days' => 4,
    ];

    expect($allResult['summary'])->toBe($expectedSummary);

    $needsReviewResult = $service->buildMonthlyForEmployee($employee, '2026-11', 'needs_review');
    expect($needsReviewResult['rows']->pluck('date')->all())->toBe(['2026-11-08'])
        ->and($needsReviewResult['summary'])->toBe($expectedSummary);

    $hasActivityResult = $service->buildMonthlyForEmployee($employee, '2026-11', 'has_activity');
    expect($hasActivityResult['rows']->pluck('date')->all())->toBe([
        '2026-11-10',
        '2026-11-09',
        '2026-11-08',
        '2026-11-07',
        '2026-11-06',
        '2026-11-05',
        '2026-11-04',
    ])
        ->and($hasActivityResult['summary'])->toBe($expectedSummary);
});

it('builds full past month without N+1 queries and keeps events.approvedCorrection loaded', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-10 05:00:00 UTC'));

    $admin = User::factory()->create(['role' => UserRole::Admin, 'is_active' => true]);
    $employee = createMonthlyQueryEmployee('Pegawai Bulan Lalu', '2026-09-15');

    $clockIn = AttendanceRecord::query()->create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => Carbon::parse('2026-10-15 01:00:00', 'UTC'),
        'timezone' => 'Asia/Makassar',
        'timezone_source' => TimezoneSource::Manual,
        'location_status' => GeoLocationStatus::Captured,
        'attendance_date' => '2026-10-15',
    ]);

    AttendanceCorrection::query()->create([
        'employee_id' => $employee->id,
        'attendance_record_id' => $clockIn->id,
        'session_anchor_id' => $clockIn->id,
        'kind' => 'time_correction',
        'requested_type' => AttendanceType::ClockIn->value,
        'requested_recorded_at' => Carbon::parse('2026-10-15 00:45:00', 'UTC'),
        'attendance_date' => '2026-10-15',
        'timezone' => 'Asia/Jakarta',
        'work_type' => WorkType::Onsite,
        'reason' => 'Koreksi jam masuk',
        'status' => AttendanceCorrectionStatus::Approved,
        'reviewed_by' => $admin->id,
        'reviewed_at' => now(),
    ]);

    DB::flushQueryLog();
    DB::enableQueryLog();

    $result = app(DailyAttendanceReportQueryService::class)->buildMonthlyForEmployee($employee, '2026-10');

    $queryCount = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($result['rows'])->toHaveCount(31)
        ->and($result['rows']->first()['date'])->toBe('2026-10-31')
        ->and($result['rows']->last()['date'])->toBe('2026-10-01')
        ->and($queryCount)->toBeLessThanOrEqual(12);

    $oct15 = $result['rows']->firstWhere('date', '2026-10-15');
    expect($oct15['daily']['events']->first()->relationLoaded('approvedCorrection'))->toBeTrue();
});

it('returns only NeedsReview items ordered by date desc in monthlyNeedsReviewQueue', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-10 04:00:00 UTC'));

    $employeeA = createMonthlyQueryEmployee('Pegawai Alpha', '2026-11-01');
    $employeeB = createMonthlyQueryEmployee('Pegawai Beta', '2026-11-01');
    $inactiveEmployee = createMonthlyQueryEmployee('Pegawai Nonaktif', '2026-10-01', '2026-10-31');

    // Employee A: 2026-11-05 NeedsReview (open session), 2026-11-10 Incomplete (today open session)
    AttendanceRecord::query()->create([
        'employee_id' => $employeeA->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => Carbon::parse('2026-11-05 01:00:00', 'UTC'),
        'timezone' => 'Asia/Makassar',
        'timezone_source' => TimezoneSource::Manual,
        'location_status' => GeoLocationStatus::Captured,
        'attendance_date' => '2026-11-05',
    ]);
    AttendanceRecord::query()->create([
        'employee_id' => $employeeA->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => Carbon::parse('2026-11-10 02:00:00', 'UTC'),
        'timezone' => 'Asia/Makassar',
        'timezone_source' => TimezoneSource::Manual,
        'location_status' => GeoLocationStatus::Captured,
        'attendance_date' => '2026-11-10',
    ]);

    // Employee B: 2026-11-08 NeedsReview (open session) and 2026-11-05 NeedsReview (unverified GPS)
    AttendanceRecord::query()->create([
        'employee_id' => $employeeB->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => Carbon::parse('2026-11-08 01:00:00', 'UTC'),
        'timezone' => 'Asia/Makassar',
        'timezone_source' => TimezoneSource::Manual,
        'location_status' => GeoLocationStatus::Captured,
        'attendance_date' => '2026-11-08',
    ]);
    AttendanceRecord::query()->create([
        'employee_id' => $employeeB->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => Carbon::parse('2026-11-05 01:00:00', 'UTC'),
        'timezone' => 'Asia/Makassar',
        'timezone_source' => TimezoneSource::Manual,
        'location_status' => GeoLocationStatus::Unavailable,
        'attendance_date' => '2026-11-05',
    ]);

    // Inactive employee has event in November -> excluded from active roster for November
    AttendanceRecord::query()->create([
        'employee_id' => $inactiveEmployee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => Carbon::parse('2026-11-07 01:00:00', 'UTC'),
        'timezone' => 'Asia/Makassar',
        'timezone_source' => TimezoneSource::Manual,
        'location_status' => GeoLocationStatus::Captured,
        'attendance_date' => '2026-11-07',
    ]);

    $queue = app(DailyAttendanceReportQueryService::class)->monthlyNeedsReviewQueue('2026-11');

    expect($queue)->toHaveCount(3)
        ->and($queue->map(fn (array $item): array => [
            'employee_id' => $item['employee']->id,
            'date' => $item['date'],
            'has_reason' => filled($item['reason']),
        ])->all())->toBe([
            ['employee_id' => $employeeB->id, 'date' => '2026-11-08', 'has_reason' => true],
            ['employee_id' => $employeeA->id, 'date' => '2026-11-05', 'has_reason' => true],
            ['employee_id' => $employeeB->id, 'date' => '2026-11-05', 'has_reason' => true],
        ]);
});

it('exposes overtime_minutes and overtime_label on each row returned by build()', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-10 12:00:00 UTC'));

    $withOvertime = createMonthlyQueryEmployee('Pegawai Lembur', '2026-11-01');
    $withoutValidOvertime = createMonthlyQueryEmployee('Pegawai Tanpa Lembur', '2026-11-01');

    $clockIn1 = AttendanceRecord::query()->create([
        'employee_id' => $withOvertime->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => Carbon::parse('2026-11-10 01:00:00', 'UTC'),
        'timezone' => 'Asia/Makassar',
        'timezone_source' => TimezoneSource::Manual,
        'location_status' => GeoLocationStatus::Captured,
        'attendance_date' => '2026-11-10',
    ]);
    $clockOut1 = AttendanceRecord::query()->create([
        'employee_id' => $withOvertime->id,
        'session_anchor_id' => $clockIn1->id,
        'type' => AttendanceType::ClockOut,
        'work_type' => WorkType::Office,
        'recorded_at' => Carbon::parse('2026-11-10 10:15:00', 'UTC'),
        'timezone' => 'Asia/Makassar',
        'timezone_source' => TimezoneSource::Manual,
        'location_status' => GeoLocationStatus::Captured,
        'attendance_date' => '2026-11-10',
    ]);

    OvertimeRequest::query()->create([
        'employee_id' => $withOvertime->id,
        'session_date' => '2026-11-10',
        'clock_in_record_id' => $clockIn1->id,
        'clock_out_record_id' => $clockOut1->id,
        'reason' => 'Lembur valid 75 menit',
        'scheduled_start_at' => Carbon::parse('2026-11-10 09:00:00', 'UTC'),
        'scheduled_end_at' => Carbon::parse('2026-11-10 10:15:00', 'UTC'),
        'timezone' => 'Asia/Makassar',
        'state' => OvertimeState::Completed,
        'approval_status' => OvertimeApprovalStatus::Approved,
        'finalization_source' => OvertimeFinalizationSource::Actual,
        'final_start_at' => Carbon::parse('2026-11-10 09:00:00', 'UTC'),
        'final_end_at' => Carbon::parse('2026-11-10 10:15:00', 'UTC'),
        'finalized_at' => Carbon::parse('2026-11-10 10:15:00', 'UTC'),
    ]);

    // Rejected and unfinalized overtime on second employee must yield 0 / null
    OvertimeRequest::query()->create([
        'employee_id' => $withoutValidOvertime->id,
        'session_date' => '2026-11-10',
        'reason' => 'Ditolak',
        'scheduled_start_at' => Carbon::parse('2026-11-10 09:00:00', 'UTC'),
        'scheduled_end_at' => Carbon::parse('2026-11-10 10:00:00', 'UTC'),
        'timezone' => 'Asia/Makassar',
        'state' => OvertimeState::Completed,
        'approval_status' => OvertimeApprovalStatus::Rejected,
        'finalization_source' => OvertimeFinalizationSource::Actual,
        'final_start_at' => Carbon::parse('2026-11-10 09:00:00', 'UTC'),
        'final_end_at' => Carbon::parse('2026-11-10 10:00:00', 'UTC'),
        'finalized_at' => Carbon::parse('2026-11-10 10:00:00', 'UTC'),
    ]);

    $report = app(DailyAttendanceReportQueryService::class)->build('2026-11-10');

    $row1 = $report['rows']->firstWhere('employee.id', $withOvertime->id);
    $row2 = $report['rows']->firstWhere('employee.id', $withoutValidOvertime->id);

    expect($row1['daily']['overtime_minutes'])->toBe(75)
        ->and($row1['daily']['overtime_label'])->toBe('1j 15m')
        ->and($row2['daily']['overtime_minutes'])->toBe(0)
        ->and($row2['daily']['overtime_label'])->toBeNull();
});
