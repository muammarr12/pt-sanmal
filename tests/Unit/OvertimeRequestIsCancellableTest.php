<?php

use App\Enums\OvertimeState;
use App\Models\OvertimeRequest;
use Tests\TestCase;

uses(TestCase::class);

it('is cancellable when scheduled or awaiting photo without a start record', function (OvertimeState $state): void {
    $overtimeRequest = new OvertimeRequest(['state' => $state, 'start_record_id' => null]);

    expect($overtimeRequest->is_cancellable)->toBeTrue();
})->with([
    'scheduled' => [OvertimeState::Scheduled],
    'awaiting photo' => [OvertimeState::AwaitingPhoto],
]);

it('is not cancellable once a start record exists', function (): void {
    $overtimeRequest = new OvertimeRequest(['state' => OvertimeState::Scheduled, 'start_record_id' => 12]);

    expect($overtimeRequest->is_cancellable)->toBeFalse();
});

it('is not cancellable in other states', function (OvertimeState $state): void {
    $overtimeRequest = new OvertimeRequest(['state' => $state, 'start_record_id' => null]);

    expect($overtimeRequest->is_cancellable)->toBeFalse();
})->with([
    'in progress' => [OvertimeState::InProgress],
    'needs review' => [OvertimeState::NeedsReview],
    'cancelled' => [OvertimeState::Cancelled],
]);
