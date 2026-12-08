<?php

use App\Data\Attendance\AttendanceFilterData;
use App\Enums\AttendanceType;
use App\Enums\WorkType;
use App\Filters\Attendance\AttendanceRecordFilter;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\User;

it('defaults the admin reporting timezone to WITA', function () {
    expect(config('sanmal.reporting_timezone'))->toBe('Asia/Makassar');
});

it('filters attendance by explicit reporting timezone when provided', function () {
    $filters = new AttendanceFilterData(from: '2026-11-17', to: '2026-11-17');

    $wita = AttendanceRecord::query();
    (new AttendanceRecordFilter($filters))->apply($wita, 'Asia/Makassar');

    $jayapura = AttendanceRecord::query();
    (new AttendanceRecordFilter($filters))->apply($jayapura, 'Asia/Jayapura');

    expect($wita->getBindings())->toContain('2026-11-16 16:00:00')
        ->and($jayapura->getBindings())->toContain('2026-11-16 15:00:00');
});

it('filters attendance by raw attendance_date when reportingTimezone is null', function () {
    $user = User::factory()->create();
    $employee = Employee::query()->create(['user_id' => $user->id]);

    // 2026-12-08 23:30 WIB = 2026-12-08 16:30 UTC = 2026-12-09 00:30 WITA
    $clockIn = AttendanceRecord::query()->create([
        'employee_id' => $employee->id,
        'type' => AttendanceType::ClockIn,
        'work_type' => WorkType::Onsite,
        'recorded_at' => '2026-12-08 16:30:00',
        'timezone' => 'Asia/Jakarta',
        'attendance_date' => '2026-12-08',
    ]);

    $dec8 = AttendanceRecord::query();
    (new AttendanceRecordFilter(new AttendanceFilterData(from: '2026-12-08', to: '2026-12-08')))->apply($dec8);

    $dec9 = AttendanceRecord::query();
    (new AttendanceRecordFilter(new AttendanceFilterData(from: '2026-12-09', to: '2026-12-09')))->apply($dec9);

    expect($dec8->pluck('id')->all())->toBe([$clockIn->id])
        ->and($dec9->pluck('id')->all())->toBe([]);
});
