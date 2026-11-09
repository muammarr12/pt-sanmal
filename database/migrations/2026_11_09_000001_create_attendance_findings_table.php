<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_findings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->foreignId('session_anchor_id')->constrained('attendance_records')->restrictOnDelete();

            $table->string('rule_key', 100);
            $table->unsignedSmallInteger('rule_version')->default(1);
            $table->date('context_date');
            $table->string('priority', 20)->default('normal');
            $table->string('status', 20)->default('open');
            $table->timestamp('first_detected_at');
            $table->timestamp('last_detected_at');
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('dismissed_at')->nullable();
            $table->timestamp('auto_closed_at')->nullable();
            $table->string('closure_reason', 255)->nullable();
            $table->json('snapshot')->nullable();
            $table->timestamps();

            $table->unique(['rule_key', 'session_anchor_id'], 'attendance_findings_rule_session_unique');
            $table->index(['status', 'priority', 'last_detected_at'], 'attendance_findings_queue_idx');
            $table->index(['employee_id', 'context_date'], 'attendance_findings_employee_date_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_findings');
    }
};
