<?php

namespace App\Console\Commands;

use App\Enums\AttendanceCorrectionStatus;
use App\Enums\AttendanceType;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceRecord;
use App\Services\Attendance\AttendanceCorrectionSideEffects;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('attendance:repair-corrected-sessions {--dry-run : Jalankan lalu batalkan semua perubahan, hanya tampilkan hitungan}')]
#[Description('Tautkan lembur dan tutup temuan sesi untuk koreksi lupa pulang yang sudah disetujui sebelum perbaikan efek samping.')]
class RepairCorrectedAttendanceSessions extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(AttendanceCorrectionSideEffects $sideEffects): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $linked = 0;
        $closed = 0;

        DB::beginTransaction();

        try {
            AttendanceCorrection::query()
                ->where('status', AttendanceCorrectionStatus::Approved)
                ->where('requested_type', AttendanceType::ClockOut)
                ->whereNull('attendance_record_id')
                ->whereNotNull('session_anchor_id')
                ->orderBy('id')
                ->each(function (AttendanceCorrection $correction) use ($sideEffects, &$linked, &$closed): void {
                    $clockOut = AttendanceRecord::query()
                        ->where('attendance_correction_id', $correction->id)
                        ->where('type', AttendanceType::ClockOut)
                        ->first();
                    $anchor = $correction->sessionAnchor;

                    if ($clockOut === null || $anchor === null) {
                        return;
                    }

                    $summary = $sideEffects->afterClockOutCreated($anchor, $clockOut, $correction, null);
                    $linked += (int) $summary['overtime_linked'];
                    $closed += (int) $summary['finding_closed'];
                });
        } catch (\Throwable $exception) {
            DB::rollBack();

            throw $exception;
        }

        if ($dryRun) {
            DB::rollBack();
        } else {
            DB::commit();
        }

        $this->info(($dryRun ? '[DRY RUN] ' : '').'Lembur ditautkan: '.$linked.'; temuan ditutup: '.$closed.'.');

        return self::SUCCESS;
    }
}
