<?php

use App\Enums\AttendanceType;
use App\Enums\DailyAttendanceStatus;
use App\Enums\LeaveRequestStatus;
use App\Enums\UserRole;
use App\Enums\WorkType;
use App\Models\AttendanceRecord;
use App\Models\DailyStatusCorrection;
use App\Models\Employee;
use App\Models\EmploymentPeriod;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\User;
use App\Services\Reporting\DailyAttendanceReportQueryService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Livewire\Livewire;

afterEach(function (): void {
    Carbon::setTestNow();
});

function dailyReportEmployee(string $name, ?string $joinedAt = '2026-11-01'): Employee
{
    Carbon::setTestNow(Carbon::parse('2026-11-01 08:00:00', 'Asia/Makassar'));

    $user = User::factory()->create(['name' => $name]);
    $user->forceFill(['role' => UserRole::Employee, 'is_active' => true])->save();

    $employee = Employee::query()->create([
        'user_id' => $user->id,
        'joined_at' => $joinedAt,
    ]);

    if ($joinedAt !== null) {
        EmploymentPeriod::create([
            'employee_id' => $employee->id,
            'started_at' => $joinedAt,
            'ended_at' => null,
            'reason' => 'account_created',
        ]);
    }

    return $employee;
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
    ])
        ->test('pages::admin.rekap-harian')
        ->assertSet('date', '2026-11-11')
        ->assertSet('search', 'Pegawai URL Filter')
        ->assertSet('status', DailyAttendanceStatus::Present->value);
});

it('keeps attendance status separate from daily activity timeline and counts each employee once', function () {
    $admin = dailyReportAdmin();
    $employee = dailyReportEmployee('Pegawai Hadir Dengan Aktivitas');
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

    $report = app(DailyAttendanceReportQueryService::class)->build(
        date: '2026-11-10',
        search: null,
        status: null,
    );

    $employeeRow = $report['rows']->firstWhere('employee.id', $employee->id);

    expect($report['metrics'])->toBe([
        'total' => 2,
        'present' => 1,
        'needs_review' => 0,
        'no_record' => 1,
    ])
        ->and($employeeRow['daily']['status'])->toBe(DailyAttendanceStatus::Present->value)
        ->and($employeeRow['activity']['activity_count'])->toBe(2)
        ->and($employeeRow)->not->toHaveKeys(['needs_attention', 'attention_count']);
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
    );

    expect($report['metrics'])->toBe([
        'total' => 1,
        'present' => 1,
        'needs_review' => 0,
        'no_record' => 0,
    ])
        ->and($report['rows'])->toHaveCount(1)
        ->and($report['rows']->first()['employee']->id)->toBe($target->id);
});

it('counts KPIs across the complete filtered employee set before pagination', function () {
    foreach (range(1, 51) as $number) {
        $employee = dailyReportEmployee('Pegawai KPI '.$number);

        if ($number === 1) {
            $clockIn = AttendanceRecord::query()->create([
                'employee_id' => $employee->id,
                'type' => AttendanceType::ClockIn,
                'work_type' => WorkType::Office,
                'recorded_at' => '2026-11-10 00:00:00',
                'timezone' => 'Asia/Makassar',
                'location_status' => 'captured',
                'attendance_date' => '2026-11-10',
            ]);
            AttendanceRecord::query()->create([
                'employee_id' => $employee->id,
                'session_anchor_id' => $clockIn->id,
                'type' => AttendanceType::ClockOut,
                'work_type' => WorkType::Office,
                'recorded_at' => '2026-11-10 00:30:00',
                'timezone' => 'Asia/Makassar',
                'location_status' => 'captured',
                'attendance_date' => '2026-11-10',
            ]);
        }
    }

    $report = app(DailyAttendanceReportQueryService::class)->build(
        date: '2026-11-10',
        search: null,
        status: null,
    );

    expect($report['rows'])->toHaveCount(51)
        ->and($report['metrics'])->toBe([
            'total' => 51,
            'present' => 0,
            'needs_review' => 1,
            'no_record' => 50,
        ]);
});

it('does not count an explicit non-present correction as no-record attendance', function () {
    $admin = dailyReportAdmin();
    $correctedEmployee = dailyReportEmployee('Pegawai Terkoreksi Izin');
    dailyReportEmployee('Pegawai Tanpa Catatan');

    DailyStatusCorrection::query()->create([
        'employee_id' => $correctedEmployee->id,
        'attendance_date' => '2026-11-10',
        'status' => DailyAttendanceStatus::Permission,
        'reason' => 'Ketidakhadiran dikonfirmasi admin.',
        'created_by' => $admin->id,
    ]);

    $report = app(DailyAttendanceReportQueryService::class)->build(
        date: '2026-11-10',
        search: null,
        status: null,
    );

    expect($report['metrics'])->toBe([
        'total' => 2,
        'present' => 0,
        'needs_review' => 0,
        'no_record' => 1,
    ]);
});

it('returns an empty report when no employees match the search', function () {
    dailyReportEmployee('Pegawai Tersedia');

    $report = app(DailyAttendanceReportQueryService::class)->build(
        date: '2026-11-10',
        search: 'Nama Tidak Ada',
        status: null,
    );

    expect($report['rows'])->toBeEmpty()
        ->and($report['metrics'])->toBe([
            'total' => 0,
            'present' => 0,
            'needs_review' => 0,
            'no_record' => 0,
        ]);
});

it('filters the employee set by needs_review status accurately', function () {
    $admin = dailyReportAdmin();
    $reviewEmployee = dailyReportEmployee('Pegawai Perlu Ditinjau');
    $presentEmployee = dailyReportEmployee('Pegawai Hadir');

    DailyStatusCorrection::query()->create([
        'employee_id' => $presentEmployee->id,
        'attendance_date' => '2026-11-10',
        'status' => DailyAttendanceStatus::Present,
        'reason' => 'Status hadir dikonfirmasi admin.',
        'created_by' => $admin->id,
    ]);

    AttendanceRecord::query()->create([
        'employee_id' => $reviewEmployee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => '2026-11-10 08:00:00',
        'timezone' => 'Asia/Makassar',
        'location_status' => 'captured',
        'attendance_date' => '2026-11-10',
    ]);

    Carbon::setTestNow(Carbon::parse('2026-11-11 08:00:00', 'Asia/Makassar'));

    $report = app(DailyAttendanceReportQueryService::class)->build(
        date: '2026-11-10',
        search: null,
        status: DailyAttendanceStatus::NeedsReview->value,
    );

    expect($report['rows'])->toHaveCount(1)
        ->and($report['rows']->first()['employee']->id)->toBe($reviewEmployee->id)
        ->and($report['rows']->first()['daily']['status'])->toBe(DailyAttendanceStatus::NeedsReview->value)
        ->and($report['metrics']['needs_review'])->toBe(1);
});

it('excludes employees with roster data gap from the active list and logs a warning', function () {
    $admin = dailyReportAdmin();
    $gapEmployee = dailyReportEmployee('Pegawai Data Gap', null);
    $validEmployee = dailyReportEmployee('Pegawai Valid');

    Log::shouldReceive('warning')->once()->withArgs(function ($message, $context) use ($gapEmployee): bool {
        return str_contains($message, 'roster data gap')
            && isset($context['employee_ids'])
            && in_array($gapEmployee->id, $context['employee_ids'], true);
    });

    $report = app(DailyAttendanceReportQueryService::class)->build(
        date: '2026-11-10',
        search: null,
        status: null,
    );

    expect($report['rows'])->toHaveCount(1)
        ->and($report['rows']->first()['employee']->id)->toBe($validEmployee->id)
        ->and($report['metrics']['total'])->toBe(1);
});

it('counts needs_review rows in the needs_review metric', function () {
    $employee = dailyReportEmployee('Pegawai Perlu Ditinjau');

    AttendanceRecord::query()->create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => '2026-11-10 08:00:00',
        'timezone' => 'Asia/Makassar',
        'attendance_date' => '2026-11-10',
    ]);

    Carbon::setTestNow(Carbon::parse('2026-11-11 08:00:00', 'Asia/Makassar'));

    $report = app(DailyAttendanceReportQueryService::class)->build(
        date: '2026-11-10',
        search: null,
        status: DailyAttendanceStatus::NeedsReview->value,
    );

    $row = $report['rows']->firstWhere('employee.id', $employee->id);

    expect($row)->not->toBeNull()
        ->and($row['daily']['status'])->toBe(DailyAttendanceStatus::NeedsReview->value)
        ->and($row)->not->toHaveKeys(['needs_attention', 'attention_count'])
        ->and($report['metrics']['needs_review'])->toBe(1);
});

it('renders Perlu ditinjau metric and omits Perlu perhatian and the activity filter on rekap-harian', function () {
    $admin = dailyReportAdmin();
    $employee = dailyReportEmployee('Pegawai Sesi Singkat');

    $clockIn = AttendanceRecord::query()->create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => '2026-11-10 00:00:00',
        'timezone' => 'Asia/Makassar',
        'location_status' => 'captured',
        'attendance_date' => '2026-11-10',
    ]);

    AttendanceRecord::query()->create([
        'employee_id' => $employee->id,
        'session_anchor_id' => $clockIn->id,
        'type' => AttendanceType::ClockOut,
        'work_type' => WorkType::Office,
        'recorded_at' => '2026-11-10 00:45:00',
        'timezone' => 'Asia/Makassar',
        'location_status' => 'captured',
        'attendance_date' => '2026-11-10',
    ]);

    $report = app(DailyAttendanceReportQueryService::class)->build(
        date: '2026-11-10',
        search: null,
        status: DailyAttendanceStatus::NeedsReview->value,
    );

    expect($report['metrics'])->toBe([
        'total' => 1,
        'present' => 0,
        'needs_review' => 1,
        'no_record' => 0,
    ]);

    $html = Livewire::actingAs($admin)
        ->withQueryParams(['date' => '2026-11-10'])
        ->test('pages::admin.rekap-harian')
        ->assertSee('Perlu ditinjau')
        ->assertDontSee('Perlu perhatian')
        ->assertDontSee('perlu perhatian')
        ->assertDontSee('daily-attendance-activity')
        ->html();

    expect($html)->not->toContain('wire:model.live="activity"');
});
