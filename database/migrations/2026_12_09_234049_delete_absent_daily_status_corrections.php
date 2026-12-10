<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * The "absent" (Tidak hadir) daily status was removed; days without
     * attendance are reported as "Belum absen" (no_record) instead.
     * Drop legacy corrections so historical rows fall back to the neutral state.
     */
    public function up(): void
    {
        DB::table('daily_status_corrections')->where('status', 'absent')->delete();
    }

    /**
     * Deleted corrections cannot be restored.
     */
    public function down(): void
    {
        // Intentionally left blank.
    }
};
