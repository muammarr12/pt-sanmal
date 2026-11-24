<?php

use App\Enums\AttendanceCorrectionStatus;
use App\Enums\LeaveRequestStatus;
use App\Enums\OvertimeApprovalStatus;
use App\Enums\PasswordResetRequestStatus;
use App\Enums\UserRole;
use App\Exports\AttendanceCorrectionExport;
use App\Exports\OvertimeRequestExport;
use App\Exports\PasswordResetRequestExport;
use App\Models\AttendanceCorrection;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\OvertimeRequest;
use App\Models\PasswordResetRequest;
use App\Models\User;
use Illuminate\Support\Collection;

it('attendance correction export produces expected columns', function () {
    $user = User::factory()->create();
    $employee = Employee::create(['user_id' => $user->id]);

    $correction = AttendanceCorrection::create([
        'employee_id' => $employee->id,
        'status' => AttendanceCorrectionStatus::Pending,
        'type' => 'clock_in',
        'requested_type' => 'clock_in',
        'requested_recorded_at' => '2026-11-01 08:00:00',
        'attendance_date' => '2026-11-01',
        'reason' => 'Test correction',
    ]);

    $rows = new Collection([$correction]);
    $workbook = AttendanceCorrectionExport::workbook($rows);
    $sheets = $workbook->sheets();

    expect($sheets)->toHaveCount(4);
    expect($sheets[0]->title())->toBe('Koreksi Absensi');
    expect($sheets[0]->headings())->toEqual([
        'ID', 'Pegawai', 'Tanggal', 'Tipe', 'Status', 'Alasan', 'Reviewed By', 'Waktu Keputusan',
    ]);
});

it('overtime request export produces expected columns', function () {
    $user = User::factory()->create();
    $employee = Employee::create(['user_id' => $user->id]);

    $request = OvertimeRequest::create([
        'employee_id' => $employee->id,
        'approval_status' => OvertimeApprovalStatus::Pending,
        'start_date' => '2026-11-01',
        'end_date' => '2026-11-01',
        'state' => 'scheduled',
        'start_record_id' => null,
        'scheduled_start_at' => '2026-11-01 08:00:00',
    ]);

    $rows = new Collection([$request]);
    $workbook = OvertimeRequestExport::workbook($rows);
    $sheets = $workbook->sheets();

    expect($sheets)->toHaveCount(4);
    expect($sheets[0]->title())->toBe('Lembur');
    expect($sheets[0]->headings())->toEqual([
        'ID', 'Pegawai', 'Tanggal Mulai', 'Tanggal Selesai', 'Status Persetujuan',
        'Status Operasional', 'Reviewed By', 'Waktu Keputusan',
    ]);
});

it('password reset request export produces expected columns', function () {
    $user = User::factory()->create();

    $request = PasswordResetRequest::create([
        'user_id' => $user->id,
        'status' => PasswordResetRequestStatus::Pending,
    ]);

    $rows = new Collection([$request]);
    $workbook = PasswordResetRequestExport::workbook($rows);
    $sheets = $workbook->sheets();

    expect($sheets)->toHaveCount(4);
    expect($sheets[0]->title())->toBe('Permintaan Reset Password');
    expect($sheets[0]->headings())->toEqual([
        'ID', 'Pegawai', 'Status', 'Reviewed By', 'Waktu Keputusan', 'Catatan',
    ]);
});
