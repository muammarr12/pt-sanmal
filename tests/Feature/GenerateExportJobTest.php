<?php

use App\Enums\ExportRequestStatus;
use App\Jobs\GenerateExportJob;
use App\Models\ExportRequest;
use App\Models\User;
use App\Notifications\ExportReadyNotification;
use Illuminate\Support\Facades\Notification;

function exportRequestFor(User $user, ExportRequestStatus $status, string $type = 'audit_log'): ExportRequest
{
    return ExportRequest::query()->create([
        'user_id' => $user->id,
        'report_type' => $type,
        'title' => 'Ekspor Uji',
        'filters' => [],
        'status' => $status,
    ]);
}

it('keeps retry_after above the export job timeout', function () {
    expect(config('queue.connections.database.retry_after'))
        ->toBeGreaterThan((new GenerateExportJob(1))->timeout);
});

it('does not mark the export failed or notify on a single failed attempt', function () {
    Notification::fake();
    $export = exportRequestFor(User::factory()->create(), ExportRequestStatus::Queued, 'tidak_dikenal');

    expect(fn () => app()->call([new GenerateExportJob($export->id), 'handle']))
        ->toThrow(InvalidArgumentException::class);

    expect($export->fresh()->status)->toBe(ExportRequestStatus::Processing);
    Notification::assertNothingSent();
});

it('marks the export failed and notifies once when the job fails for good', function () {
    Notification::fake();
    $user = User::factory()->create();
    $export = exportRequestFor($user, ExportRequestStatus::Processing);

    (new GenerateExportJob($export->id))->failed(new RuntimeException('habis waktu'));

    expect($export->fresh()->status)->toBe(ExportRequestStatus::Failed)
        ->and($export->fresh()->error_message)->toBe('habis waktu');
    Notification::assertSentToTimes($user, ExportReadyNotification::class, 1);
});

it('leaves a ready export untouched when failed is called', function () {
    Notification::fake();
    $export = exportRequestFor(User::factory()->create(), ExportRequestStatus::Ready);

    (new GenerateExportJob($export->id))->failed(new RuntimeException('notifikasi gagal'));

    expect($export->fresh()->status)->toBe(ExportRequestStatus::Ready);
    Notification::assertNothingSent();
});
