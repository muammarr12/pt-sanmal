<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row represents one attendance event: clock_in, overtime_start, or clock_out.
        Schema::create('attendance_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->foreignId('session_anchor_id')->nullable()
                ->constrained('attendance_records')->restrictOnDelete();
            $table->string('source', 30)->default('attendance');
            // The reverse FK is added below after both tables exist.
            $table->unsignedBigInteger('attendance_correction_id')->nullable();

            $table->string('type', 20);
            $table->string('work_type', 20);
            $table->foreignId('location_id')->nullable()->constrained('locations')->restrictOnDelete();
            $table->foreignId('project_id')->nullable()->constrained('projects')->restrictOnDelete();

            $table->timestamp('recorded_at');
            $table->timestamp('captured_at')->nullable();
            $table->string('timezone', 50);
            $table->string('timezone_source', 30)->default('legacy');
            $table->date('attendance_date');

            // Immutable identity snapshots captured when the event is created.
            $table->string('client_code_snapshot')->nullable();
            $table->string('client_name_snapshot')->nullable();
            $table->string('project_code_snapshot')->nullable();
            $table->string('project_name_snapshot')->nullable();
            $table->string('location_name_snapshot')->nullable();
            $table->string('snapshot_source', 30)->nullable();

            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->decimal('accuracy_m', 8, 2)->nullable();
            $table->string('location_status', 20)->default('captured');
            $table->string('address_snapshot', 500)->nullable();
            $table->string('selfie_path')->nullable();

            $table->string('drive_backup_status', 20)->default('pending');
            $table->string('drive_file_id')->nullable();
            $table->char('drive_md5_checksum', 32)->nullable();
            $table->unsignedBigInteger('drive_size_bytes')->nullable();
            $table->timestamp('drive_backed_up_at')->nullable();
            $table->timestamp('local_deleted_at')->nullable();

            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['employee_id', 'recorded_at']);
            $table->index(['employee_id', 'attendance_date']);
            $table->index(['employee_id', 'type', 'recorded_at']);
            $table->index('attendance_date');
            $table->index('location_status');
            $table->index('drive_backup_status');
            $table->index(['employee_id', 'session_anchor_id', 'type'], 'attendance_session_events_idx');
            $table->index('attendance_correction_id', 'attendance_correction_event_idx');
        });

        // Kedua tabel dibuat dalam satu migration agar relasi opsional dua arah
        // dapat dipasang setelah seluruh tabel tersedia.
        Schema::create('attendance_corrections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            // Nullable untuk kasus lupa clock-out (belum ada record yang dikoreksi).
            $table->foreignId('attendance_record_id')->nullable()->constrained('attendance_records')->restrictOnDelete();
            $table->foreignId('session_anchor_id')->nullable()
                ->constrained('attendance_records')->restrictOnDelete();

            $table->string('kind', 30)->default('time_correction')->index();
            $table->string('requested_type', 20);
            $table->timestamp('requested_recorded_at');
            $table->timestamp('requested_clock_out_at')->nullable();
            $table->string('work_type', 20)->nullable();
            $table->foreignId('location_id')->nullable()->constrained('locations')->restrictOnDelete();
            $table->foreignId('project_id')->nullable()->constrained('projects')->restrictOnDelete();
            $table->string('timezone', 50)->nullable();
            $table->date('attendance_date');
            $table->text('reason');
            $table->string('attachment_path')->nullable();

            $table->string('status', 20)->default('pending')->index();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('decision_seen_at')->nullable();
            $table->text('review_note')->nullable();
            $table->timestamps();

            $table->index(['employee_id', 'session_anchor_id', 'status'], 'attendance_correction_session_idx');
        });

        Schema::table('attendance_records', function (Blueprint $table) {
            $table->foreign('attendance_correction_id', 'attendance_records_correction_fk')
                ->references('id')->on('attendance_corrections')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        // Lepas relasi balik terlebih dahulu untuk memutus siklus foreign key.
        Schema::table('attendance_records', function (Blueprint $table) {
            $table->dropForeign('attendance_records_correction_fk');
        });

        Schema::dropIfExists('attendance_corrections');
        Schema::dropIfExists('attendance_records');
    }
};
