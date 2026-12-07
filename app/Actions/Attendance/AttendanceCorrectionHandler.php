<?php

namespace App\Actions\Attendance;

use App\Models\AttendanceCorrection;
use App\Models\User;

interface AttendanceCorrectionHandler
{
    /**
     * Validasi ulang dan terapkan efek persetujuan. Dipanggil di dalam transaksi,
     * saat koreksi sudah dikunci dan statusnya belum diubah.
     */
    public function approve(AttendanceCorrection $correction, User $reviewer): AttendanceCorrectionOutcome;
}
