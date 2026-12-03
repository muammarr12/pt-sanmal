<?php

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
        Schema::table('attendance_corrections', function (Blueprint $table): void {
            $table->string('kind', 30)->default('time_correction')->index();
            $table->timestamp('requested_clock_out_at')->nullable();
            $table->string('work_type', 20)->nullable();
            $table->foreignId('location_id')->nullable()->constrained('locations')->restrictOnDelete();
            $table->foreignId('project_id')->nullable()->constrained('projects')->restrictOnDelete();
            $table->string('timezone', 50)->nullable();
        });

        DB::table('attendance_corrections')
            ->whereNull('attendance_record_id')
            ->update(['kind' => 'forgot_clock_out']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('attendance_corrections', function (Blueprint $table): void {
            $table->dropForeign(['location_id']);
            $table->dropForeign(['project_id']);
            $table->dropIndex(['kind']);
            $table->dropColumn(['kind', 'requested_clock_out_at', 'work_type', 'location_id', 'project_id', 'timezone']);
        });
    }
};
