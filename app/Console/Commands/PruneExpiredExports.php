<?php

namespace App\Console\Commands;

use App\Enums\ExportRequestStatus;
use App\Models\ExportRequest;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class PruneExpiredExports extends Command
{
    protected $signature = 'exports:prune';

    protected $description = 'Hapus file ekspor privat yang telah melewati masa retensi.';

    public function handle(): int
    {
        $expired = ExportRequest::query()
            ->where('status', ExportRequestStatus::Ready)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->get();

        $count = 0;

        foreach ($expired as $item) {
            if ($item->file_path !== null && Storage::disk('local')->exists($item->file_path)) {
                Storage::disk('local')->delete($item->file_path);
            }

            $item->update([
                'status' => ExportRequestStatus::Expired,
                'file_path' => null,
            ]);
            $count++;
        }

        $this->info("Berhasil membersihkan {$count} file ekspor kedaluwarsa.");

        return self::SUCCESS;
    }
}
