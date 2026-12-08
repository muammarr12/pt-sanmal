<?php

use App\Enums\AttendanceFindingPriority;
use App\Enums\AttendanceFindingStatus;
use App\Enums\AttendanceType;
use App\Enums\DailyAttendanceStatus;
use App\Enums\LeaveRequestStatus;
use App\Enums\OvertimeApprovalStatus;
use App\Enums\OvertimeState;
use App\Enums\UserRole;
use App\Enums\WorkType;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceFinding;
use App\Models\AttendanceRecord;
use App\Models\DailyStatusCorrection;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\OvertimeRequest;
use App\Models\User;
use App\Services\Reporting\DailyAttendanceActivityReadModel;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

function dailyActivityEmployee(string $name): Employee
{
    $user = User::factory()->create(['name' => $name]);
    $user->forceFill([
        'role' => UserRole::Employee,
        'is_active' => true,
    ])->save();

    return Employee::query()->create(['user_id' => $user->id]);
}

it('builds a chronological daily activity timeline from batched attendance and request sources', function () {
    $employee = dailyActivityEmployee('Pegawai Timeline');
    $date = '2026-11-10';

    $attendance = AttendanceRecord::query()->create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => Carbon::parse('2026-11-10 01:02:00', 'UTC'),
        'attendance_date' => $date,
        'timezone' => 'Asia/Makassar',
        'timezone_source' => 'manual',
        'location_status' => 'captured',
    ]);

    $leaveType = LeaveType::query()->create([
        'code' => 'sick',
        'name' => 'Sakit',
        'is_active' => true,
    ]);

    $leave = LeaveRequest::query()->create([
        'employee_id' => $employee->id,
        'leave_type_id' => $leaveType->id,
        'start_date' => '2026-11-09',
        'end_date' => $date,
        'reason' => 'Sedang sakit',
        'status' => LeaveRequestStatus::Pending,
    ]);
    $leave->forceFill([
        'created_at' => Carbon::parse('2026-11-09 17:30:00', 'UTC'),
        'updated_at' => Carbon::parse('2026-11-09 17:30:00', 'UTC'),
    ])->saveQuietly();

    $overtime = OvertimeRequest::query()->create([
        'employee_id' => $employee->id,
        'session_date' => $date,
        'reason' => 'Penyelesaian pekerjaan',
        'scheduled_start_at' => Carbon::parse('2026-11-10 10:00:00', 'UTC'),
        'scheduled_end_at' => Carbon::parse('2026-11-10 12:00:00', 'UTC'),
        'timezone' => 'Asia/Makassar',
        'state' => OvertimeState::Scheduled,
        'approval_status' => OvertimeApprovalStatus::Pending,
    ]);
    $overtime->forceFill([
        'created_at' => Carbon::parse('2026-11-10 04:00:00', 'UTC'),
        'updated_at' => Carbon::parse('2026-11-10 04:00:00', 'UTC'),
    ])->saveQuietly();

    $finding = AttendanceFinding::query()->create([
        'employee_id' => $employee->id,
        'session_anchor_id' => $attendance->id,
        'rule_key' => 'open_session_threshold',
        'rule_version' => 1,
        'context_date' => $date,
        'priority' => AttendanceFindingPriority::Normal,
        'status' => AttendanceFindingStatus::Open,
        'first_detected_at' => Carbon::parse('2026-11-10 02:45:00', 'UTC'),
        'last_detected_at' => Carbon::parse('2026-11-10 02:45:00', 'UTC'),
    ]);

    $dailyCorrection = DailyStatusCorrection::query()->create([
        'employee_id' => $employee->id,
        'attendance_date' => $date,
        'status' => DailyAttendanceStatus::Present,
        'reason' => 'Status dikonfirmasi oleh admin',
        'created_by' => User::factory()->create()->id,
    ]);
    $dailyCorrection->forceFill([
        'created_at' => Carbon::parse('2026-11-10 02:30:00', 'UTC'),
        'updated_at' => Carbon::parse('2026-11-10 02:30:00', 'UTC'),
    ])->saveQuietly();

    $correction = AttendanceCorrection::query()->create([
        'employee_id' => $employee->id,
        'requested_type' => AttendanceType::ClockOut->value,
        'requested_recorded_at' => Carbon::parse('2026-11-10 10:00:00', 'UTC'),
        'attendance_date' => $date,
        'reason' => 'Koreksi waktu pulang oleh admin',
        'status' => 'approved',
    ]);
    $correction->forceFill([
        'created_at' => Carbon::parse('2026-11-10 03:00:00', 'UTC'),
        'updated_at' => Carbon::parse('2026-11-10 03:00:00', 'UTC'),
    ])->saveQuietly();

    $pendingCorrection = AttendanceCorrection::query()->create([
        'employee_id' => $employee->id,
        'requested_type' => AttendanceType::ClockOut->value,
        'requested_recorded_at' => Carbon::parse('2026-11-10 10:15:00', 'UTC'),
        'attendance_date' => $date,
        'reason' => 'Pengajuan koreksi menunggu',
        'status' => 'pending',
    ]);
    $pendingCorrection->forceFill([
        'created_at' => Carbon::parse('2026-11-10 03:30:00', 'UTC'),
        'updated_at' => Carbon::parse('2026-11-10 03:30:00', 'UTC'),
    ])->saveQuietly();

    $dailyStatuses = [
        $employee->id => [
            $date => [
                'events' => collect([$attendance]),
                'correction' => $dailyCorrection,
                'status' => DailyAttendanceStatus::Present->value,
            ],
        ],
    ];

    $readModel = app(DailyAttendanceActivityReadModel::class)
        ->forEmployeesDate(collect([$employee]), $date, $dailyStatuses);

    expect($readModel[$employee->id]['activity_count'])->toBe(5)
        ->and(count($readModel[$employee->id]['items']))->toBe(6)
        ->and($readModel[$employee->id]['actionable_count'])->toBe(3)
        ->and($readModel[$employee->id])->not->toHaveKey('needs_attention')
        ->and(collect($readModel[$employee->id]['items'])->pluck('kind')->all())
        ->toBe(['leave_request', 'attendance', 'daily_status_correction', 'attendance_finding', 'attendance_correction', 'overtime'])
        ->and($readModel[$employee->id]['items'][0]['occurred_at']->toDateTimeString())
        ->toBe('2026-11-10 01:30:00')
        ->and($readModel[$employee->id]['items'][0]['action_url'])
        ->toBe(route('admin.permohonan.show', $leave))
        ->and($readModel[$employee->id]['items'][2]['status'])
        ->toBe('Hadir')
        ->and($readModel[$employee->id]['items'][3]['status'])
        ->toBe('Perlu ditinjau')
        ->and($readModel[$employee->id]['items'][3]['description'])->toBe('open_session_threshold')
        ->and($readModel[$employee->id]['items'][3]['action_url'])->toBeNull()
        ->and($readModel[$employee->id]['items'][4]['label'])->toBe('Koreksi waktu absensi')
        ->and($readModel[$employee->id]['items'][4]['action_url'])->toBeNull()
        ->and($readModel[$employee->id]['items'][4]['is_actionable'])->toBeFalse()
        ->and($readModel[$employee->id]['items'][5]['action_url'])
        ->toBe(route('admin.lembur.show', $overtime))
        ->and($dailyStatuses[$employee->id][$date]['status'])->toBe(DailyAttendanceStatus::Present->value);
});

it('keeps the number of activity queries constant as the employee collection grows', function () {
    $oneEmployee = dailyActivityEmployee('Pegawai Satu');
    $twoEmployee = dailyActivityEmployee('Pegawai Dua');
    $date = '2026-11-10';
    $readModel = app(DailyAttendanceActivityReadModel::class);

    DB::flushQueryLog();
    DB::enableQueryLog();

    $readModel->forEmployeesDate(
        collect([$oneEmployee]),
        $date,
        [],
    );
    $singleEmployeeQueryCount = count(DB::getQueryLog());

    DB::flushQueryLog();

    $readModel->forEmployeesDate(
        collect([$oneEmployee, $twoEmployee]),
        $date,
        [],
    );
    $multipleEmployeeQueryCount = count(DB::getQueryLog());

    DB::disableQueryLog();

    expect($multipleEmployeeQueryCount)->toBe($singleEmployeeQueryCount)
        ->and($singleEmployeeQueryCount)->toBe(4);
});
