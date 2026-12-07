<?php

use App\Enums\AttendanceCorrectionKind;
use App\Enums\AttendanceCorrectionStatus;
use App\Enums\OvertimeApprovalStatus;
use App\Enums\PasswordResetRequestStatus;
use App\Exports\AttendanceCorrectionExport;
use App\Exports\OvertimeRequestExport;
use App\Exports\PasswordResetRequestExport;
use App\Models\AttendanceCorrection;
use App\Models\Employee;
use App\Models\OvertimeRequest;
use App\Models\PasswordResetRequest;
use App\Models\User;
use Illuminate\Support\Collection;

it('attendance correction export produces one focused sheet with complete columns', function () {
    $user = User::factory()->create();
    $employee = Employee::create(['user_id' => $user->id]);

    $correction = AttendanceCorrection::create([
        'employee_id' => $employee->id,
        'kind' => AttendanceCorrectionKind::ForgotClockOut,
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

    expect($sheets)->toHaveCount(1)
        ->and($sheets[0]->title())->toBe('KoreksiAbsensi')
        ->and($sheets[0]->headings())->toEqual([
            'ID', 'Nomor Pegawai', 'Nama Pegawai', 'Tanggal Absensi', 'Tipe Koreksi',
            'Waktu Diminta (WITA)', 'Status', 'Alasan', 'Pemroses', 'Waktu Keputusan (WITA)', 'Catatan Peninjau',
            'Jenis Pengajuan', 'Waktu Asli Event (WITA)', 'Ada Lampiran',
        ]);
});

it('overtime request export produces one focused sheet with complete columns', function () {
    $user = User::factory()->create();
    $employee = Employee::create(['user_id' => $user->id]);

    $request = OvertimeRequest::create([
        'employee_id' => $employee->id,
        'approval_status' => OvertimeApprovalStatus::Pending,
        'session_date' => '2026-11-01',
        'state' => 'scheduled',
        'start_record_id' => null,
        'scheduled_start_at' => '2026-11-01 08:00:00',
    ]);

    $rows = new Collection([$request]);
    $workbook = OvertimeRequestExport::workbook($rows);
    $sheets = $workbook->sheets();

    expect($sheets)->toHaveCount(1)
        ->and($sheets[0]->title())->toBe('Lembur')
        ->and($sheets[0]->headings())->toEqual([
            'ID', 'Nomor Pegawai', 'Nama Pegawai', 'Tanggal Sesi', 'Jadwal Mulai (WITA)',
            'Jadwal Selesai (WITA)', 'Final Mulai (WITA)', 'Final Selesai (WITA)',
            'Durasi Final', 'Jam Final (Desimal)', 'Status Persetujuan', 'Status Operasional',
            'Alasan', 'Pemroses', 'Waktu Keputusan (WITA)', 'Catatan Keputusan',
            'Sumber Finalisasi', 'Mulai Aktual (WITA)', 'Selesai Aktual (WITA)', 'Dikoreksi (Ya/Tidak)',
        ]);
});

it('password reset request export produces one focused sheet with complete columns', function () {
    $user = User::factory()->create();

    $request = PasswordResetRequest::create([
        'user_id' => $user->id,
        'status' => PasswordResetRequestStatus::Pending,
    ]);

    $rows = new Collection([$request]);
    $workbook = PasswordResetRequestExport::workbook($rows);
    $sheets = $workbook->sheets();

    expect($sheets)->toHaveCount(1)
        ->and($sheets[0]->title())->toBe('ResetPassword')
        ->and($sheets[0]->headings())->toEqual([
            'ID', 'Nama Pegawai', 'Email', 'Status', 'Waktu Pengajuan (WITA)',
            'Pemroses', 'Waktu Keputusan (WITA)', 'Catatan Peninjau',
        ]);
});
