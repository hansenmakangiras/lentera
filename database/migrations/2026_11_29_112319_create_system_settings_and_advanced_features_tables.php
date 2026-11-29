<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('system_settings')) {
            Schema::create('system_settings', function (Blueprint $table): void {
                $table->id();
                $table->boolean('export_rekap_nilai_peserta')->default(true);
                $table->boolean('notifikasi_jadwal_dan_penilaian')->default(true);
                $table->boolean('riwayat_kuis_dan_remedial')->default(true);
                $table->boolean('pencarian_materi_stcw_imo')->default(true);
                $table->boolean('pengumuman_angkatan')->default(true);
                $table->boolean('pemetaan_kompetensi_stcw_imo')->default(true);
                $table->boolean('absensi_sesi_diklat')->default(true);
                $table->boolean('bank_soal_acak_dan_timer')->default(true);
                $table->boolean('reschedule_kalender_otomatis')->default(true);
                $table->boolean('status_kelulusan_dan_kesiapan_dokumen')->default(true);
                $table->string('app_timezone', 50)->default('Asia/Makassar');
                $table->string('institution_name', 150)->default('Politeknik Pelayaran Barombong');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('cohort_announcements')) {
            Schema::create('cohort_announcements', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('cohort_id')->constrained('cohorts')->cascadeOnDelete();
                $table->foreignId('author_id')->constrained('users')->cascadeOnDelete();
                $table->string('title');
                $table->text('content');
                $table->string('priority', 20)->default('info');
                $table->boolean('is_active')->default(true);
                $table->dateTime('published_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('session_attendances')) {
            Schema::create('session_attendances', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('training_schedule_id')->constrained('training_schedules')->cascadeOnDelete();
                $table->foreignId('cohort_id')->constrained('cohorts')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('status', 20)->default('hadir');
                $table->string('notes')->nullable();
                $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->dateTime('recorded_at')->nullable();
                $table->timestamps();

                $table->unique(['training_schedule_id', 'user_id']);
            });
        }

        if (! Schema::hasColumn('quizzes', 'shuffle_questions')) {
            Schema::table('quizzes', function (Blueprint $table): void {
                $table->boolean('shuffle_questions')->default(false)->after('max_attempts');
                $table->boolean('shuffle_options')->default(false)->after('shuffle_questions');
            });
        }

        if (! Schema::hasColumn('final_exams', 'shuffle_questions')) {
            Schema::table('final_exams', function (Blueprint $table): void {
                $table->boolean('shuffle_questions')->default(false)->after('practice_weight');
                $table->boolean('shuffle_options')->default(false)->after('shuffle_questions');
            });
        }

        if (! Schema::hasTable('taruna_document_checklists')) {
            Schema::create('taruna_document_checklists', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('cohort_id')->constrained('cohorts')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('document_name');
                $table->boolean('is_verified')->default(false);
                $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
                $table->dateTime('verified_at')->nullable();
                $table->string('notes')->nullable();
                $table->timestamps();

                $table->unique(['cohort_id', 'user_id', 'document_name'], 'taruna_docs_cohort_user_doc_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('taruna_document_checklists');

        if (Schema::hasColumn('final_exams', 'shuffle_questions')) {
            Schema::table('final_exams', function (Blueprint $table): void {
                $table->dropColumn(['shuffle_questions', 'shuffle_options']);
            });
        }

        if (Schema::hasColumn('quizzes', 'shuffle_questions')) {
            Schema::table('quizzes', function (Blueprint $table): void {
                $table->dropColumn(['shuffle_questions', 'shuffle_options']);
            });
        }

        Schema::dropIfExists('session_attendances');
        Schema::dropIfExists('cohort_announcements');
        Schema::dropIfExists('system_settings');
    }
};
