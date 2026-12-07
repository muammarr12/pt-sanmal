<?php

use App\Enums\AppTimezone;
use App\Enums\AttendanceCorrectionKind;
use App\Enums\AttendanceCorrectionStatus;
use App\Enums\AttendanceType;
use App\Enums\ExportRequestStatus;
use App\Enums\UserRole;
use App\Enums\WorkType;
use App\Models\AttendanceCorrection;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\ExportRequest;
use App\Models\User;
use App\Support\DisplayDateTime;
use Carbon\CarbonImmutable;

test('display date time helper converts UTC timestamps to Indonesian reporting timezones and handles null', function () {
    $utc = CarbonImmutable::parse('2026-12-06 16:45:30', 'UTC');

    config(['sanmal.reporting_timezone' => AppTimezone::Wita->value]);

    expect(DisplayDateTime::dateTime($utc))->toBe('07 Des 2026, 00:45 WITA')
        ->and(DisplayDateTime::dateTime($utc, withSeconds: true))->toBe('07 Des 2026, 00:45:30 WITA')
        ->and(DisplayDateTime::numeric($utc))->toBe('07/12/2026 00:45 WITA')
        ->and(DisplayDateTime::timeOnly($utc))->toBe('00:45 WITA')
        ->and(DisplayDateTime::dateTime($utc, AppTimezone::Wib->value))->toBe('06 Des 2026, 23:45 WIB')
        ->and(DisplayDateTime::dateTime($utc, AppTimezone::Wit->value))->toBe('07 Des 2026, 01:45 WIT')
        ->and(DisplayDateTime::dateTime(null))->toBe('—')
        ->and(DisplayDateTime::numeric(null))->toBe('—')
        ->and(DisplayDateTime::timeOnly(null))->toBe('—');
});

test('audit log page displays timestamps converted to reporting timezone instead of raw UTC', function () {
    $admin = User::factory()->create(['name' => 'Admin Audit']);
    $admin->forceFill([
        'role' => UserRole::Admin,
        'is_active' => true,
        'must_change_password' => false,
    ])->save();

    $log = new AuditLog([
        'user_id' => $admin->id,
        'action' => 'employee.updated',
        'auditable_type' => $admin->getMorphClass(),
        'auditable_id' => $admin->id,
        'ip_address' => '127.0.0.1',
    ]);
    $log->created_at = CarbonImmutable::parse('2026-12-06 16:45:30', 'UTC');
    $log->save();

    config(['sanmal.reporting_timezone' => AppTimezone::Wita->value]);

    $this->actingAs($admin->fresh())
        ->get(route('admin.audit-log.index'))
        ->assertOk()
        ->assertSee('07 Des 2026, 00:45:30 WITA')
        ->assertDontSee('06 Dec 2026 16:45:30');
});

test('forgot full day attendance correction detail uses correction timezone instead of UTC fallback', function () {
    $admin = User::factory()->create(['name' => 'Admin Peninjau']);
    $admin->forceFill([
        'role' => UserRole::Admin,
        'is_active' => true,
        'must_change_password' => false,
    ])->save();

    $employeeUser = User::factory()->create(['name' => 'Teknisi Jakarta']);
    $employee = Employee::create([
        'user_id' => $employeeUser->id,
        'employee_number' => 'EMP-JKT-01',
    ]);

    $correction = AttendanceCorrection::query()->create([
        'employee_id' => $employee->id,
        'attendance_record_id' => null,
        'session_anchor_id' => null,
        'requested_type' => AttendanceType::ClockIn,
        'requested_recorded_at' => CarbonImmutable::parse('2026-12-06 01:30:00', 'UTC'),
        'requested_clock_out_at' => CarbonImmutable::parse('2026-12-06 10:00:00', 'UTC'),
        'attendance_date' => '2026-12-06',
        'work_type' => WorkType::Office,
        'timezone' => AppTimezone::Wib->value,
        'reason' => 'Lupa melakukan absensi saat di site Jakarta.',
        'kind' => AttendanceCorrectionKind::ForgotFullDay,
        'status' => AttendanceCorrectionStatus::Pending,
    ]);

    $this->actingAs($admin->fresh())
        ->get(route('admin.pengajuan.show', ['type' => 'koreksi-absensi', 'model' => $correction->id]))
        ->assertOk()
        ->assertSee('06 Des 2026, 08:30 WIB')
        ->assertDontSee('06 Dec 2026 01:30 UTC');
});

test('export center page renders custom delete modal instead of native browser confirm', function () {
    $admin = User::factory()->create(['name' => 'Admin Export']);
    $admin->forceFill([
        'role' => UserRole::Admin,
        'is_active' => true,
        'must_change_password' => false,
    ])->save();

    $export = ExportRequest::query()->create([
        'user_id' => $admin->id,
        'report_type' => 'attendance',
        'title' => 'Laporan Absensi Desember 2026',
        'filters' => [],
        'status' => ExportRequestStatus::Ready,
    ]);
    $export->forceFill([
        'created_at' => CarbonImmutable::parse('2026-12-06 16:15:00', 'UTC'),
    ])->save();

    config(['sanmal.reporting_timezone' => AppTimezone::Wita->value]);

    $this->actingAs($admin->fresh())
        ->get(route('ekspor.index'))
        ->assertOk()
        ->assertSee('id="delete-export-dialog"', false)
        ->assertSee('Hapus riwayat export?')
        ->assertSee('07 Des 2026, 00:15 WITA')
        ->assertDontSee('return confirm(', false);
});

test('auth layout renders official app name and respects dynamic reporting timezone', function () {
    config([
        'app.name' => 'SanMal Calibration Laboratory',
        'sanmal.reporting_timezone' => AppTimezone::Wib->value,
    ]);

    $this->get(route('login'))
        ->assertOk()
        ->assertSee('SanMal Calibration Laboratory')
        ->assertSee('WIB (Asia/Jakarta)')
        ->assertSee('data-timezone="Asia/Jakarta"', false)
        ->assertDontSee('PT SanMal · Calibration Laboratory')
        ->assertDontSee('Asia/Makassar (WITA)');
});
