<?php

use App\Models\LeaveRequest;
use Tests\TestCase;

uses(TestCase::class);

it('computes inclusive duration in days', function (string $start, string $end, int $expected): void {
    $leaveRequest = new LeaveRequest(['start_date' => $start, 'end_date' => $end]);

    expect($leaveRequest->duration_days)->toBe($expected);
})->with([
    'single day' => ['2026-01-01', '2026-01-01', 1],
    'three days' => ['2026-01-01', '2026-01-03', 3],
    'crosses month' => ['2026-01-30', '2026-02-02', 4],
]);
