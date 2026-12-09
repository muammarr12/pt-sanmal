<?php

use App\Models\User;
use App\Notifications\AttendanceCorrectedNotification;
use App\Support\SafeNotificationSender;

it('does not rethrow a notification transport failure after the caller saved its change', function () {
    $recipient = Mockery::mock(User::class);
    $recipient->shouldReceive('notify')
        ->once()
        ->andThrow(new RuntimeException('Notification storage is unavailable.'));

    expect(fn () => SafeNotificationSender::send(
        $recipient,
        new AttendanceCorrectedNotification(reason: 'Admin memperbarui absensi.'),
    ))->not->toThrow(Throwable::class);
});
