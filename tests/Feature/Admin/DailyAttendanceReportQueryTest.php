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
use App\Services\DailyAttendanceAttentionService;
use App\Services\DailyAttendanceReportQueryService;
use Carbon\Carbon;
use Livewire\Livewire;

afterEach(function (): void {
    Carbon::setTestNow();
});

function dailyReportEmployee(string $name): Employee
{
    Carbon::setTestNow(Carbon::parse('2026-11-01 08:00:00', 'Asia/Makassar'));

    $user = User::factory()->create(['name' => $name]);
    $user->forceFill(['role' => UserRole::Employee, 'is_active' => true])->save();

    return Employee::query()->create(['user_id' => $user->id]);
}

function dailyReportAdmin(): User
{
    $user = User::factory()->create();
    $user->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

    return $user;
}

function dailyReportPendingLeave(Employee $employee, LeaveType $leaveType, string $date): LeaveRequest
{
    return LeaveRequest::query()->create([
        'employee_id' => $employee->id,
        'leave_type_id' => $leaveType->id,
        'start_date' => $date,
        'end_date' => $date,
        'reason' => 'Menunggu persetujuan admin.',
        'status' => LeaveRequestStatus::Pending,
    ]);
}

it('defaults the report date in WITA and restores filters from the query string', function () {
    $admin = dailyReportAdmin();
    dailyReportEmployee('Pegawai URL Filter');

    Carbon::setTestNow(Carbon::parse('2026-11-10 16:30:00 UTC'));

    $this->actingAs($admin);

    Livewire::withQueryParams([
        'q' => 'Pegawai URL Filter',
        'status' => DailyAttendanceStatus::Present->value,
        'activity' => 'needs_attention',
    ])
        ->test('pages::admin.daily-attendance')
        ->assertSet('date', '2026-11-11')
        ->assertSet('search', 'Pegawai URL Filter')
        ->assertSet('status', DailyAttendanceStatus::Present->value)
        ->assertSet('activity', 'needs_attention');
});hp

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
use App\Services\DailyAttendanceAttentionService;
use App\Services\DailyAttendanceReportQueryService;
use Carbon\Carbon;

afterEach(function (): void {
    Carbon::setTestNow();
});

function dailyReportEmployee(string $name): Employee
{
    Carbon::setTestNow(Carbon::parse('2026-11-01 08:00:00', 'Asia/Makassar'));

    $user = User::factory()->create(['name' => $name]);
    $user->forceFill(['role' => UserRole::Employee, 'is_active' => true])->save();

    return Employee::query()->create(['user_id' => $user->id]);
}

function dailyReportAdmin(): User
{
    $user = User::factory()->create();
    $user->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

    return $user;
}

function dailyReportPendingLeave(Employee $employee, LeaveType $leaveType, string $date): LeaveRequest
{
    return LeaveRequest::query()->create([
        'employee_id' => $employee->id,
        'leave_type_id' => $leaveType->id,
        'start_date' => $date,
        'end_date' => $date,
        'reason' => 'Menunggu persetujuan admin.',
        'status' => LeaveRequestStatus::Pending,
    ]);
}

it('defaults the report date in WITA and restores filters from the query string', function () {
    $admin = dailyReportAdmin();
    dailyReportEmployee('Pegawai URL Filter');

    Carbon::setTestNow(Carbon::parse('2026-11-10 16:30:00 UTC'));

    $this->actingAs($admin)
        ->get(route('admin.daily-attendance', [
            'q' => 'Pegawai URL Filter',
            'status' => DailyAttendanceStatus::Present->value,
            'activity' => 'needs_attention',
        ]))
        ->assertOk()
        ->assertViewHas('date', '2026-11-11')
        ->assertViewHas('filters', fn (array $filters): bool => $filters === [
            'q' => 'Pegawai URL Filter',
            'status' => DailyAttendanceStatus::Present->value,
            'activity' => 'needs_attention',
        ])
        ->assertViewHas('metrics', [
            'total' => 0,
            'present' => 0,
            'needs_attention' => 0,
            'no_record' => 0,
        ])
        ->assertViewHas('rows', fn ($rows): bool => str_contains($rows->url(2), 'date=2026-11-11'));
});

it('returns unique employee IDs across pending leave, overtime, correction, and finding activities', function () {
    $employee = dailyReportEmployee('Pegawai Dengan Banyak Aktivitas');
    $otherEmployee = dailyReportEmployee('Pegawai Aktivitas Tunggal');
    $leaveType = LeaveType::query()->create([
        'code' => 'cuti',
        'name' => 'Cuti',
        'is_active' => true,
    ]);

    dailyReportPendingLeave($employee, $leaveType, '2026-11-10');
    dailyReportPendingLeave($otherEmployee, $leaveType, '2026-11-10');

    OvertimeRequest::query()->create([
        'employee_id' => $employee->id,
        'session_date' => '2026-11-10',
        'scheduled_start_at' => '2026-11-10 10:00:00',
        'timezone' => 'Asia/Makassar',
        'state' => OvertimeState::Scheduled,
        'approval_status' => OvertimeApprovalStatus::Pending,
    ]);

    AttendanceCorrection::query()->create([
        'employee_id' => $employee->id,
        'requested_type' => 'clock_out',
        'requested_recorded_at' => '2026-11-10 17:00:00',
        'attendance_date' => '2026-11-10',
        'reason' => 'Lupa melakukan clock-out.',
        'status' => 'pending',
    ]);

    $anchor = AttendanceRecord::query()->create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => '2026-11-10 00:00:00',
        'timezone' => 'Asia/Makassar',
        'attendance_date' => '2026-11-10',
    ]);

    AttendanceFinding::query()->create([
        'employee_id' => $employee->id,
        'session_anchor_id' => $anchor->id,
        'rule_key' => 'open_session_threshold',
        'rule_version' => 1,
        'context_date' => '2026-11-10',
        'priority' => AttendanceFindingPriority::Normal,
        'status' => AttendanceFindingStatus::Open,
        'first_detected_at' => '2026-11-10 12:00:00',
        'last_detected_at' => '2026-11-10 12:00:00',
    ]);

    $ids = app(DailyAttendanceAttentionService::class)
        ->employeeIdsForDate(collect([$employee, $otherEmployee]), '2026-11-10');

    expect($ids)->toBe([$employee->id, $otherEmployee->id]);
});

it('keeps attendance status separate from actionable activity and counts each employee once', function () {
    $admin = dailyReportAdmin();
    $employee = dailyReportEmployee('Pegawai Hadir Perlu Perhatian');
    $otherEmployee = dailyReportEmployee('Pegawai Belum Ada Catatan');
    $leaveType = LeaveType::query()->create([
        'code' => 'izin',
        'name' => 'Izin',
        'is_active' => true,
    ]);

    DailyStatusCorrection::query()->create([
        'employee_id' => $employee->id,
        'attendance_date' => '2026-11-10',
        'status' => DailyAttendanceStatus::Present,
        'reason' => 'Status hadir dikonfirmasi admin.',
        'created_by' => $admin->id,
    ]);

    dailyReportPendingLeave($employee, $leaveType, '2026-11-10');

    OvertimeRequest::query()->create([
        'employee_id' => $employee->id,
        'session_date' => '2026-11-10',
        'scheduled_start_at' => '2026-11-10 10:00:00',
        'timezone' => 'Asia/Makassar',
        'state' => OvertimeState::Scheduled,
        'approval_status' => OvertimeApprovalStatus::Pending,
    ]);

    $report = app(DailyAttendanceReportQueryService::class)->build(
        date: '2026-11-10',
        search: null,
        status: null,
        activity: 'all',
    );

    expect($report['metrics'])->toBe([
        'total' => 2,
        'present' => 1,
        'needs_attention' => 1,
        'no_record' => 1,
    ])
        ->and($report['rows']->firstWhere('employee.id', $employee->id)['daily']['status'])
        ->toBe(DailyAttendanceStatus::Present->value)
        ->and($report['rows']->firstWhere('employee.id', $employee->id)['needs_attention'])
        ->toBeTrue();
});

it('applies employee name and attendance status filters before calculating KPIs', function () {
    $admin = dailyReportAdmin();
    $target = dailyReportEmployee('Pegawai Target Filter');
    dailyReportEmployee('Pegawai Lain');

    DailyStatusCorrection::query()->create([
        'employee_id' => $target->id,
        'attendance_date' => '2026-11-10',
        'status' => DailyAttendanceStatus::Present,
        'reason' => 'Status hadir dikonfirmasi admin.',
        'created_by' => $admin->id,
    ]);

    $report = app(DailyAttendanceReportQueryService::class)->build(
        date: '2026-11-10',
        search: 'Target Filter',
        status: DailyAttendanceStatus::Present->value,
        activity: 'all',
    );

    expect($report['metrics'])->toBe([
        'total' => 1,
        'present' => 1,
        'needs_attention' => 0,
        'no_record' => 0,
    ])
        ->and($report['rows'])->toHaveCount(1)
        ->and($report['rows']->first()['employee']->id)->toBe($target->id);
});

it('counts KPIs across the complete filtered employee set before pagination', function () {
    $leaveType = LeaveType::query()->create([
        'code' => 'sakit',
        'name' => 'Sakit',
        'is_active' => true,
    ]);

    $employees = collect();

    foreach (range(1, 51) as $number) {
        $employee = dailyReportEmployee('Pegawai KPI '.$number);
        $employees->push($employee);

        if ($number === 1) {
            dailyReportPendingLeave($employee, $leaveType, '2026-11-10');
        }
    }

    $report = app(DailyAttendanceReportQueryService::class)->build(
        date: '2026-11-10',
        search: null,
        status: null,
        activity: 'all',
    );

    expect($report['rows'])->toHaveCount(51)
        ->and($report['metrics'])->toBe([
            'total' => 51,
            'present' => 0,
            'needs_attention' => 1,
            'no_record' => 51,
        ]);
});

it('does not count an explicit absent correction as no-record attendance', function () {
    $admin = dailyReportAdmin();
    $absentEmployee = dailyReportEmployee('Pegawai Absen Terkoreksi');
    dailyReportEmployee('Pegawai Tanpa Catatan');

    DailyStatusCorrection::query()->create([
        'employee_id' => $absentEmployee->id,
        'attendance_date' => '2026-11-10',
        'status' => DailyAttendanceStatus::Absent,
        'reason' => 'Ketidakhadiran dikonfirmasi admin.',
        'created_by' => $admin->id,
    ]);

    $report = app(DailyAttendanceReportQueryService::class)->build(
        date: '2026-11-10',
        search: null,
        status: null,
        activity: 'all',
    );

    expect($report['metrics'])->toBe([
        'total' => 2,
        'present' => 0,
        'needs_attention' => 0,
        'no_record' => 1,
    ]);
});

it('returns an empty report when no employees match the search', function () {
    dailyReportEmployee('Pegawai Tersedia');

    $report = app(DailyAttendanceReportQueryService::class)->build(
        date: '2026-11-10',
        search: 'Nama Tidak Ada',
        status: null,
        activity: 'all',
    );

    expect($report['rows'])->toBeEmpty()
        ->and($report['metrics'])->toBe([
            'total' => 0,
            'present' => 0,
            'needs_attention' => 0,
            'no_record' => 0,
        ]);
});

it('filters the employee set to actionable activity without changing the attendance status dimension', function () {
    $admin = dailyReportAdmin();
    $employee = dailyReportEmployee('Pegawai Dengan Perhatian');
    $otherEmployee = dailyReportEmployee('Pegawai Tanpa Perhatian');
    $leaveType = LeaveType::query()->create([
        'code' => 'izin-khusus',
        'name' => 'Izin Khusus',
        'is_active' => true,
    ]);

    DailyStatusCorrection::query()->create([
        'employee_id' => $employee->id,
        'attendance_date' => '2026-11-10',
        'status' => DailyAttendanceStatus::Present,
        'reason' => 'Status hadir dikonfirmasi admin.',
        'created_by' => $admin->id,
    ]);

    dailyReportPendingLeave($employee, $leaveType, '2026-11-10');

    $report = app(DailyAttendanceReportQueryService::class)->build(
        date: '2026-11-10',
        search: null,
        status: null,
        activity: 'needs_attention',
    );

    expect($report['rows'])->toHaveCount(1)
        ->and($report['rows']->first()['employee']->id)->toBe($employee->id)
        ->and($report['rows']->first()['daily']['status'])->toBe(DailyAttendanceStatus::Present->value)
        ->and($report['metrics']['needs_attention'])->toBe(1);
});
