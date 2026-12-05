<?php

use App\Enums\DailyAttendanceStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('leave_types', function (Blueprint $table): void {
            $table->string('daily_status', 20)->nullable()->after('name');
        });

        DB::table('leave_types')->orderBy('id')->each(function (object $row): void {
            $value = mb_strtolower((string) ($row->code ?: $row->name ?: ''));
            $status = match (true) {
                str_contains($value, 'sakit'), str_contains($value, 'sick') => DailyAttendanceStatus::Sick->value,
                str_contains($value, 'cuti'), str_contains($value, 'leave') => DailyAttendanceStatus::Leave->value,
                default => DailyAttendanceStatus::Permission->value,
            };

            DB::table('leave_types')
                ->where('id', $row->id)
                ->update(['daily_status' => $status]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('leave_types', function (Blueprint $table): void {
            $table->dropColumn('daily_status');
        });
    }
};
