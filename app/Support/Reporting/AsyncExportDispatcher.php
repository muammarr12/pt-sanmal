<?php

namespace App\Support\Reporting;

use App\Enums\ExportRequestStatus;
use App\Jobs\GenerateExportJob;
use App\Models\ExportRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;

/**
 * Mengantrekan pembuatan file ekspor berat ke background queue dan mengarahkan pengguna
 * ke halaman Riwayat Ekspor atau kembali dengan pesan konfirmasi.
 */
final class AsyncExportDispatcher
{
    public const SYNC_ROW_THRESHOLD = 1000;

    public const SYNC_MAX_ROWS = 10000;

    public static function shouldQueue(bool $explicitAsync, int $estimatedRows, bool $includePhotos = false): bool
    {
        if ($explicitAsync || $includePhotos) {
            return true;
        }

        return $estimatedRows > self::SYNC_ROW_THRESHOLD && $estimatedRows <= self::SYNC_MAX_ROWS;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public static function dispatch(
        User $user,
        string $reportType,
        string $title,
        array $filters,
    ): RedirectResponse {
        $exportRequest = ExportRequest::query()->create([
            'user_id' => $user->id,
            'report_type' => $reportType,
            'title' => $title,
            'filters' => $filters,
            'status' => ExportRequestStatus::Queued,
        ]);

        GenerateExportJob::dispatch($exportRequest->id);

        return to_route('ekspor.index')->with(
            'status',
            'Permintaan export "'.$title.'" sedang diproses di latar belakang. File akan otomatis siap di halaman ini setelah selesai.',
        );
    }
}
