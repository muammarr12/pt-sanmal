<?php

namespace App\Console\Commands;

use App\Services\Attendance\AttendanceFindingDetector;
use Illuminate\Console\Command;

class DetectAttendanceFindings extends Command
{
    protected $signature = 'attendance:detect-findings';

    protected $description = 'Deteksi sesi absensi terbuka yang melewati ambang peninjauan.';

    public function handle(AttendanceFindingDetector $detector): int
    {
        $detected = $detector->detectOpenSessions();

        $this->info("Pemeriksaan selesai. {$detected} temuan dibuat atau diperbarui.");

        return self::SUCCESS;
    }
}
