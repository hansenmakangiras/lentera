<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('training_schedules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('cohort_id')->constrained('cohorts')->cascadeOnDelete();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->foreignId('topic_id')->nullable()->constrained('topics')->nullOnDelete();
            $table->foreignId('sub_topic_id')->nullable()->constrained('sub_topics')->nullOnDelete();
            $table->foreignId('dosen_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('facility_id')->nullable()->constrained('facilities')->nullOnDelete();
            $table->string('session_type', 30)->default('teori');
            $table->string('title')->nullable();
            $table->dateTime('waktu_mulai');
            $table->dateTime('waktu_selesai');
            $table->dateTime('unlock_at')->nullable();
            $table->boolean('is_override_unlocked')->default(false);
            $table->string('override_reason')->nullable();
            $table->foreignId('override_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('override_at')->nullable();
            $table->timestamps();

            $table->index(['facility_id', 'waktu_mulai', 'waktu_selesai']);
            $table->index(['dosen_id', 'waktu_mulai', 'waktu_selesai']);
            $table->index(['cohort_id', 'sub_topic_id']);
        });

        Schema::create('calendar_import_batches', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('uploaded_by')->constrained('users')->cascadeOnDelete();
            $table->string('original_filename');
            $table->unsignedInteger('total_rows')->default(0);
            $table->unsignedInteger('valid_rows')->default(0);
            $table->unsignedInteger('filtered_revalidasi_rows')->default(0);
            $table->unsignedInteger('conflict_rows')->default(0);
            $table->unsignedInteger('error_rows')->default(0);
            $table->string('status', 30)->default('staging');
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('calendar_import_rows', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('batch_id')->constrained('calendar_import_batches')->cascadeOnDelete();
            $table->unsignedInteger('row_number');
            $table->string('kode_diklat', 60)->nullable();
            $table->string('nama_angkatan')->nullable();
            $table->string('tanggal_mulai', 30)->nullable();
            $table->string('tanggal_selesai', 30)->nullable();
            $table->string('email_dosen')->nullable();
            $table->string('kode_fasilitas', 60)->nullable();
            $table->foreignId('training_program_id')->nullable()->constrained('training_programs')->nullOnDelete();
            $table->foreignId('dosen_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('facility_id')->nullable()->constrained('facilities')->nullOnDelete();
            $table->string('status', 30)->default('valid');
            $table->text('status_message')->nullable();
            $table->json('generated_schedules')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calendar_import_rows');
        Schema::dropIfExists('calendar_import_batches');
        Schema::dropIfExists('training_schedules');
    }
};
