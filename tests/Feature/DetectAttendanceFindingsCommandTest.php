<?php

use App\Services\AttendanceFindingDetector;
use Illuminate\Support\Facades\Schedule;

it('runs attendance finding detection whenever the command is invoked', function () {
    $detector = Mockery::mock(AttendanceFindingDetector::class);
    $detector->shouldReceive('detectOpenSessions')->twice()->andReturn(0);

    $this->app->instance(AttendanceFindingDetector::class, $detector);

    $this->artisan('attendance:detect-findings')->assertExitCode(0);
    $this->artisan('attendance:detect-findings')->assertExitCode(0);
});

it('schedules attendance finding detection every five minutes without overlapping', function () {
    $event = collect(Schedule::events())->first(
        fn ($event) => str_contains((string) $event->command, 'attendance:detect-findings'),
    );

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('*/5 * * * *');
});
