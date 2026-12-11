<?php

use App\Enums\OvertimeApprovalStatus;
use App\Enums\OvertimeState;
use App\Models\Employee;
use App\Models\OvertimeRequest;
use App\Models\User;
use App\Policies\OvertimeRequestPolicy;
use App\Presentation\OvertimeRequestPresentation;
use Tests\TestCase;

uses(TestCase::class);

function detailOvertime(array $attributes = []): OvertimeRequest
{
    return new OvertimeRequest(array_merge([
        'state' => OvertimeState::Scheduled,
        'approval_status' => OvertimeApprovalStatus::Pending,
        'timezone' => 'Asia/Makassar',
    ], $attributes));
}

it('derives display values without reading request or session', function () {
    $request = detailOvertime([
        'final_start_at' => '2026-12-10 10:00:00',
        'final_end_at' => '2026-12-10 11:30:00',
    ]);

    $presentation = OvertimeRequestPresentation::for($request);

    expect($presentation->timezone)->toBe('Asia/Makassar')
        ->and($presentation->hasFinalTimes)->toBeTrue()
        ->and($presentation->finalMinutes)->toBe(90)
        ->and($presentation->beforeDurationText)->toBe('1j 30m')
        ->and($presentation->finalRangeLabel)->toContain('WITA');
});

it('falls back to neutral labels when final times are absent', function () {
    $presentation = OvertimeRequestPresentation::for(detailOvertime());

    expect($presentation->hasFinalTimes)->toBeFalse()
        ->and($presentation->finalRangeLabel)->toBeNull()
        ->and($presentation->beforeRangeText)->toBe('Belum tercatat')
        ->and($presentation->beforeDurationText)->toBe('—');
});

it('marks a request as own only for its employee user', function () {
    $user = new User;
    $user->forceFill(['id' => 5]);
    $employee = new Employee(['user_id' => 5]);
    $request = detailOvertime();
    $request->setRelation('employee', $employee);

    $otherUser = new User;
    $otherUser->forceFill(['id' => 9]);
    $policy = new OvertimeRequestPolicy;

    expect($policy->isOwn($user, $request))->toBeTrue()
        ->and($policy->hasAnyAction($user, $request))->toBeFalse()
        ->and($policy->isOwn($otherUser, $request))->toBeFalse();
});

it('allows approve and reject only while pending and not a photo-exception without times', function () {
    $user = new User;
    $user->forceFill(['id' => 9]);
    $policy = new OvertimeRequestPolicy;
    $pending = detailOvertime();

    expect($policy->approve($user, $pending))->toBeTrue()
        ->and($policy->reject($user, $pending))->toBeTrue()
        ->and($policy->allowPhotoException($user, $pending))->toBeTrue();

    $exceptionWithoutTimes = detailOvertime(['clock_out_record_id' => 12]);

    expect($policy->approve($user, $exceptionWithoutTimes))->toBeFalse()
        ->and($policy->reject($user, $exceptionWithoutTimes))->toBeTrue();
});

it('confirms actual only for an approved needs-review request with final times', function () {
    $user = new User;
    $user->forceFill(['id' => 9]);
    $policy = new OvertimeRequestPolicy;
    $ready = detailOvertime([
        'state' => OvertimeState::NeedsReview,
        'approval_status' => OvertimeApprovalStatus::Approved,
        'clock_out_record_id' => 12,
        'final_start_at' => '2026-12-10 10:00:00',
        'final_end_at' => '2026-12-10 11:00:00',
    ]);

    expect($policy->confirmActual($user, $ready))->toBeTrue()
        ->and($policy->confirmActual($user, detailOvertime()))->toBeFalse();
});

it('withholds manual correction and photo exception from rejected or cancelled requests', function () {
    $user = new User;
    $user->forceFill(['id' => 9]);
    $policy = new OvertimeRequestPolicy;

    $rejected = detailOvertime([
        'state' => OvertimeState::AwaitingPhoto,
        'approval_status' => OvertimeApprovalStatus::Rejected,
        'clock_out_record_id' => 12,
    ]);

    expect($policy->manualCorrect($user, $rejected))->toBeFalse()
        ->and($policy->allowPhotoException($user, $rejected))->toBeFalse();

    $cancelled = detailOvertime([
        'state' => OvertimeState::Cancelled,
        'clock_out_record_id' => 12,
    ]);

    expect($policy->manualCorrect($user, $cancelled))->toBeFalse()
        ->and($policy->reject($user, $cancelled))->toBeFalse();
});
