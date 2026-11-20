<?php

use App\Enums\AttendanceType;
use App\Enums\UserRole;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\User;
use Database\Seeders\DemoDataSeeder;

it('seeds fifteen employee demo accounts and realistic linked attendance events idempotently', function () {
    $this->seed(DemoDataSeeder::class);

    expect(User::query()->where('role', UserRole::Employee)->count())->toBe(15)
        ->and(Employee::query()->count())->toBe(17); // 15 Employee + 2 Admin profiles

    $clockInCount = AttendanceRecord::query()
        ->where('type', AttendanceType::ClockIn)
        ->count();
    $clockOutCount = AttendanceRecord::query()
        ->where('type', AttendanceType::ClockOut)
        ->count();

    $clockOutsWithoutSessionAnchor = AttendanceRecord::query()
        ->where('type', AttendanceType::ClockOut)
        ->whereNull('session_anchor_id')
        ->count();

    expect($clockInCount)->toBeGreaterThan(900)
        ->and($clockOutCount)->toBeGreaterThan(900)
        ->and($clockInCount)->toBeGreaterThanOrEqual($clockOutCount)
        ->and($clockOutsWithoutSessionAnchor)->toBe(0);

    $recordCount = AttendanceRecord::query()->count();

    $this->seed(DemoDataSeeder::class);

    expect(User::query()->where('role', UserRole::Employee)->count())->toBe(15)
        ->and(AttendanceRecord::query()->count())->toBe($recordCount);
});

it('does not create demo employees outside the local environment', function () {
    app()->instance('env', 'production');

    $this->seed(DemoDataSeeder::class);

    expect(User::query()->where('role', UserRole::Employee)->count())->toBe(0);
});
