<?php

use App\Enums\AppTimezone;
use App\Enums\ExportRequestStatus;
use App\Enums\LeaveRequestStatus;
use App\Enums\UserRole;
use App\Livewire\Employee\LeaveRequestsList;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\ExportRequest;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\User;
use App\Support\DisplayDateTime;
use App\Support\IndonesianDate;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Blade;
use Livewire\Livewire;

test('display date time helper converts UTC timestamps to Indonesian reporting timezones and handles null', function () {
    $utc = CarbonImmutable::parse('2026-12-06 16:45:30', 'UTC');

    config(['sanmal.reporting_timezone' => AppTimezone::Wita->value]);

    expect(DisplayDateTime::dateTime($utc))->toBe('07 Des 2026, 00:45 WITA')
        ->and(DisplayDateTime::dateTime($utc, withSeconds: true))->toBe('07 Des 2026, 00:45:30 WITA')
        ->and(DisplayDateTime::numeric($utc))->toBe('07 Des 2026, 00:45 WITA')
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

test('leave requests list converts UTC submission timestamps to reporting timezone', function () {
    $user = User::factory()->create(['name' => 'Pegawai Tanggal']);
    $user->forceFill([
        'role' => UserRole::Employee,
        'is_active' => true,
        'must_change_password' => false,
    ])->save();
    $employee = Employee::create(['user_id' => $user->id]);
    $leaveType = LeaveType::create(['code' => 'izin-dt', 'name' => 'Izin', 'is_active' => true]);

    $leaveRequest = LeaveRequest::query()->create([
        'employee_id' => $employee->id,
        'leave_type_id' => $leaveType->id,
        'start_date' => '2026-12-08',
        'end_date' => '2026-12-08',
        'reason' => 'Keperluan keluarga.',
        'attachment_path' => 'leave-attachments/test.pdf',
        'status' => LeaveRequestStatus::Pending,
    ]);
    $leaveRequest->forceFill([
        'created_at' => CarbonImmutable::parse('2026-12-06 16:15:00', 'UTC'),
    ])->saveQuietly();

    config(['sanmal.reporting_timezone' => AppTimezone::Wita->value]);

    Livewire::actingAs($user->fresh())
        ->test(LeaveRequestsList::class)
        ->assertSee('07 Des 2026')
        ->assertSee('00:15 WITA')
        ->assertDontSee('16:15');
});

test('employee dashboard uses reporting timezone for today heading', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-06 16:30:00', 'UTC'));
    config(['sanmal.reporting_timezone' => AppTimezone::Wita->value]);

    $user = User::factory()->create(['name' => 'Pegawai Dashboard']);
    $user->forceFill([
        'role' => UserRole::Employee,
        'is_active' => true,
        'must_change_password' => false,
    ])->save();
    Employee::create(['user_id' => $user->id]);

    try {
        $this->actingAs($user->fresh())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Senin, 07 Desember 2026')
            ->assertDontSee('Minggu, 06 Desember 2026');
    } finally {
        Carbon::setTestNow();
    }
});

test('IndonesianDate and attendance calendar render Indonesian weekday and month labels even when app locale is english', function () {
    app()->setLocale('en');

    try {
        $selected = Carbon::parse('2026-12-07');
        $monthLabel = IndonesianDate::format($selected, 'F Y');
        $weekdayLabel = IndonesianDate::format($selected, 'D');

        $html = Blade::render(
            '<x-attendance.calendar :week-days="$weekDays" :selected-date="$selectedDate" :selected-month-label="$monthLabel" :calendar-month-label="$monthLabel" :today-date="$selectedDate" />',
            [
                'weekDays' => [[
                    'date' => '2026-12-07',
                    'label' => $weekdayLabel,
                    'day' => '7',
                    'today' => true,
                    'indicator' => null,
                ]],
                'selectedDate' => '2026-12-07',
                'monthLabel' => $monthLabel,
            ],
        );

        expect($html)->toContain('Desember 2026')
            ->and($html)->toContain('Sen')
            ->and($html)->not->toContain('December 2026');
    } finally {
        app()->setLocale(config('app.locale', 'id'));
    }
});
