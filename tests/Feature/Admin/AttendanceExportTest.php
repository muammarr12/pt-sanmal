<?php

use App\Enums\AttendanceType;
use App\Enums\ExportRequestStatus;
use App\Enums\LeaveRequestStatus;
use App\Enums\OvertimeApprovalStatus;
use App\Enums\OvertimeState;
use App\Enums\UserRole;
use App\Enums\WorkType;
use App\Jobs\GenerateExportJob;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\EmploymentPeriod;
use App\Models\ExportRequest;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\OvertimeRequest;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

it('caps admin attendance export at 10,000 rows', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

    $employee = Employee::query()->create([
        'user_id' => User::factory()->create()->id,
        'joined_at' => '2026-10-01',
    ]);
    EmploymentPeriod::create([
        'employee_id' => $employee->id,
        'started_at' => '2026-10-01',
        'ended_at' => null,
        'reason' => 'account_created',
    ]);

    // Seed 10,002 clock-in records on consecutive days to exceed 10k row cap
    $from = Carbon::parse('2026-11-01');
    $to = $from->copy()->addDays(10001);
    $date = $from->copy();
    $records = [];
    for ($i = 0; $i < 10002; $i++) {
        $records[] = [
            'employee_id' => $employee->id,
            'type' => AttendanceType::ClockIn->value,
            'work_type' => WorkType::Office->value,
            'recorded_at' => $date->copy()->addDays($i)->setTime(8, 0, 0)->toDateTimeString(),
            'timezone' => 'Asia/Makassar',
            'attendance_date' => $date->copy()->addDays($i)->toDateString(),
        ];
        if (count($records) === 500) {
            AttendanceRecord::query()->insert($records);
            $records = [];
        }
    }
    if ($records) {
        AttendanceRecord::query()->insert($records);
    }

    $response = $this->actingAs($admin)
        ->get(route('admin.rekap-harian.export', [
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
        ]));

    $response->assertStatus(422);
    $response->assertSee('Export melebihi 10.000 baris');
});

it('returns Excel file download when attendance export is under 10,000 rows', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

    $employee = Employee::query()->create([
        'user_id' => User::factory()->create()->id,
        'joined_at' => '2026-10-01',
    ]);
    EmploymentPeriod::create([
        'employee_id' => $employee->id,
        'started_at' => '2026-10-01',
        'ended_at' => null,
        'reason' => 'account_created',
    ]);

    AttendanceRecord::query()->create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Office,
        'recorded_at' => '2026-11-02 08:00:00',
        'timezone' => 'Asia/Makassar',
        'attendance_date' => '2026-11-02',
    ]);

    $response = $this->actingAs($admin)
        ->get(route('admin.rekap-harian.export', [
            'from' => '2026-11-01',
            'to' => '2026-11-30',
        ]));

    $response->assertStatus(200);
    $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
});

it('filters monthly export by optional employee_id across all four sheets synchronously and asynchronously', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

    $userA = User::factory()->create(['name' => 'Pegawai Terpilih']);
    $userA->forceFill(['role' => UserRole::Employee, 'is_active' => true])->save();
    $empA = Employee::query()->create([
        'user_id' => $userA->id,
        'employee_number' => 'SM-7001',
        'joined_at' => '2026-11-01',
    ]);
    EmploymentPeriod::create([
        'employee_id' => $empA->id,
        'started_at' => '2026-11-01',
        'ended_at' => null,
        'reason' => 'account_created',
    ]);

    $userB = User::factory()->create(['name' => 'Pegawai Lain']);
    $userB->forceFill(['role' => UserRole::Employee, 'is_active' => true])->save();
    $empB = Employee::query()->create([
        'user_id' => $userB->id,
        'employee_number' => 'SM-7002',
        'joined_at' => '2026-11-01',
    ]);
    EmploymentPeriod::create([
        'employee_id' => $empB->id,
        'started_at' => '2026-11-01',
        'ended_at' => null,
        'reason' => 'account_created',
    ]);

    $leaveType = LeaveType::query()->create(['code' => 'cuti-filter', 'name' => 'Cuti', 'is_active' => true]);

    foreach ([$empA, $empB] as $employee) {
        $in = AttendanceRecord::query()->create([
            'employee_id' => $employee->id,
            'type' => AttendanceType::ClockIn,
            'work_type' => WorkType::Office,
            'recorded_at' => '2026-12-05 01:00:00',
            'timezone' => 'Asia/Makassar',
            'attendance_date' => '2026-12-05',
        ]);
        AttendanceRecord::query()->create([
            'employee_id' => $employee->id,
            'session_anchor_id' => $in->id,
            'type' => AttendanceType::ClockOut,
            'work_type' => WorkType::Office,
            'recorded_at' => '2026-12-05 09:00:00',
            'timezone' => 'Asia/Makassar',
            'attendance_date' => '2026-12-05',
        ]);
        OvertimeRequest::query()->create([
            'employee_id' => $employee->id,
            'session_date' => '2026-12-05',
            'scheduled_start_at' => '2026-12-05 10:00:00',
            'final_start_at' => '2026-12-05 10:00:00',
            'final_end_at' => '2026-12-05 11:00:00',
            'finalized_at' => '2026-12-05 11:00:00',
            'timezone' => 'Asia/Makassar',
            'approval_status' => OvertimeApprovalStatus::Approved,
            'state' => OvertimeState::Completed,
            'reason' => 'Lembur '.$employee->employee_number,
        ]);
        LeaveRequest::query()->create([
            'employee_id' => $employee->id,
            'leave_type_id' => $leaveType->id,
            'start_date' => '2026-12-10',
            'end_date' => '2026-12-10',
            'reason' => 'Izin '.$employee->employee_number,
            'status' => LeaveRequestStatus::Approved,
            'decided_by' => $admin->id,
            'decided_at' => now(),
        ]);
    }

    // 1) Synchronous export filtered by employee_id
    $syncResponse = $this->actingAs($admin)->get(route('admin.rekap-harian.export', [
        'month' => '2026-12',
        'employee_id' => $empA->id,
    ]));
    $syncResponse->assertOk();

    /** @var BinaryFileResponse $baseResponse */
    $baseResponse = $syncResponse->baseResponse;
    $syncXlsx = IOFactory::load($baseResponse->getFile()->getPathname());

    expect($syncXlsx->getSheetNames())->toBe(['Ringkasan', 'Detail', 'Lembur', 'Izin'])
        ->and($syncXlsx->getSheetByName('Ringkasan')->getHighestRow())->toBe(2)
        ->and($syncXlsx->getSheetByName('Ringkasan')->getCell('A2')->getValue())->toBe('SM-7001')
        ->and($syncXlsx->getSheetByName('Detail')->getHighestRow())->toBe(32) // Header + 31 days of Dec for 1 employee
        ->and($syncXlsx->getSheetByName('Lembur')->getHighestRow())->toBe(2)
        ->and($syncXlsx->getSheetByName('Lembur')->getCell('A2')->getValue())->toBe('SM-7001')
        ->and($syncXlsx->getSheetByName('Izin')->getHighestRow())->toBe(2)
        ->and($syncXlsx->getSheetByName('Izin')->getCell('A2')->getValue())->toBe('SM-7001');

    // 2) Asynchronous export with async=1 via GenerateExportJob
    Queue::fake();
    Storage::fake('local');

    $asyncResponse = $this->actingAs($admin)->get(route('admin.rekap-harian.export', [
        'month' => '2026-12',
        'employee_id' => $empA->id,
        'async' => 1,
    ]));
    $asyncResponse->assertRedirect(route('ekspor.index'));

    $exportRequest = ExportRequest::query()->firstOrFail();
    expect((int) ($exportRequest->filters['employee_id'] ?? 0))->toBe($empA->id);

    app()->call([new GenerateExportJob($exportRequest->id), 'handle']);
    $exportRequest->refresh();

    expect($exportRequest->status)->toBe(ExportRequestStatus::Ready)
        ->and($exportRequest->row_count)->toBe(31);

    $asyncXlsx = IOFactory::load(Storage::disk('local')->path($exportRequest->file_path));
    expect($asyncXlsx->getSheetNames())->toBe(['Ringkasan', 'Detail', 'Lembur', 'Izin'])
        ->and($asyncXlsx->getSheetByName('Ringkasan')->getHighestRow())->toBe(2)
        ->and($asyncXlsx->getSheetByName('Ringkasan')->getCell('A2')->getValue())->toBe('SM-7001')
        ->and($asyncXlsx->getSheetByName('Detail')->getHighestRow())->toBe(32)
        ->and($asyncXlsx->getSheetByName('Lembur')->getHighestRow())->toBe(2)
        ->and($asyncXlsx->getSheetByName('Izin')->getHighestRow())->toBe(2);
});
