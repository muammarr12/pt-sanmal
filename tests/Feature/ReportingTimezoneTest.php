<?php

use App\Data\Attendance\AttendanceFilterData;
use App\Filters\Attendance\AttendanceRecordFilter;
use App\Models\AttendanceRecord;

it('defaults the admin reporting timezone to WITA', function () {
    expect(config('sanmal.reporting_timezone'))->toBe('Asia/Makassar');
});

it('filters attendance by the configured reporting timezone', function () {
    $filters = new AttendanceFilterData(from: '2026-11-17', to: '2026-11-17');

    config()->set('sanmal.reporting_timezone', 'Asia/Makassar');
    $wita = AttendanceRecord::query();
    (new AttendanceRecordFilter($filters))->apply($wita);

    config()->set('sanmal.reporting_timezone', 'Asia/Jayapura');
    $jayapura = AttendanceRecord::query();
    (new AttendanceRecordFilter($filters))->apply($jayapura);

    expect($wita->getBindings())->toContain('2026-11-16 16:00:00')
        ->and($jayapura->getBindings())->toContain('2026-11-16 15:00:00');
});
