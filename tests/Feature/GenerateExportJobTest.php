<?php

use App\Enums\ExportRequestStatus;
use App\Enums\UserRole;
use App\Jobs\GenerateExportJob;
use App\Models\Employee;
use App\Models\EmploymentPeriod;
use App\Models\ExportRequest;
use App\Models\User;
use App\Notifications\ExportReadyNotification;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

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
        ->and($export->fresh()->error_message)->toBe('Export gagal diproses. Silakan coba lagi atau persempit rentang tanggal.')
        ->and($export->fresh()->error_message)->not->toContain('habis waktu');
    Notification::assertSentToTimes($user, ExportReadyNotification::class, 1);
});

it('leaves a ready export untouched when failed is called', function () {
    Notification::fake();
    $export = exportRequestFor(User::factory()->create(), ExportRequestStatus::Ready);

    (new GenerateExportJob($export->id))->failed(new RuntimeException('notifikasi gagal'));

    expect($export->fresh()->status)->toBe(ExportRequestStatus::Ready);
    Notification::assertNothingSent();
});

it('excludes historically inactive employees in async daily attendance exports', function () {
    Storage::fake('local');
    Notification::fake();

    $admin = User::factory()->create();
    $admin->forceFill(['role' => UserRole::Admin, 'is_active' => true])->save();

    $activeUser = User::factory()->create(['name' => 'Pegawai Aktif Async']);
    $activeUser->forceFill(['role' => UserRole::Employee, 'is_active' => true])->save();
    $activeEmployee = Employee::query()->create([
        'user_id' => $activeUser->id,
        'employee_number' => 'SM-1001',
        'joined_at' => '2026-10-01',
    ]);
    EmploymentPeriod::create([
        'employee_id' => $activeEmployee->id,
        'started_at' => '2026-10-01',
        'ended_at' => null,
        'reason' => 'account_created',
    ]);

    $inactiveUser = User::factory()->create(['name' => 'Pegawai Nonaktif Async']);
    $inactiveUser->forceFill(['role' => UserRole::Employee, 'is_active' => false])->save();
    $inactiveEmployee = Employee::query()->create([
        'user_id' => $inactiveUser->id,
        'employee_number' => 'SM-1002',
        'joined_at' => '2026-09-01',
    ]);
    EmploymentPeriod::create([
        'employee_id' => $inactiveEmployee->id,
        'started_at' => '2026-09-01',
        'ended_at' => '2026-10-15',
        'reason' => 'account_deactivated',
    ]);

    $export = ExportRequest::query()->create([
        'user_id' => $admin->id,
        'report_type' => 'attendance_daily',
        'title' => 'Rekap Harian Async',
        'filters' => [
            'mode' => 'month',
            'from' => '2026-11-01',
            'to' => '2026-11-02',
        ],
        'status' => ExportRequestStatus::Queued,
    ]);

    app()->call([new GenerateExportJob($export->id), 'handle']);

    $export->refresh();
    expect($export->status)->toBe(ExportRequestStatus::Ready)
        ->and($export->row_count)->toBe(2);
});
