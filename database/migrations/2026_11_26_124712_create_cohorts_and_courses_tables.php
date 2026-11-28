<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cohorts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('training_program_id')->constrained('training_programs')->cascadeOnDelete();
            $table->string('code', 60)->unique();
            $table->string('name');
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->string('status', 30)->default('terjadwal');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['tanggal_mulai', 'tanggal_selesai']);
        });

        Schema::create('cohort_user', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('cohort_id')->constrained('cohorts')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('enrolled_at')->nullable();
            $table->string('status', 30)->default('aktif');
            $table->timestamps();

            $table->unique(['cohort_id', 'user_id']);
        });

        Schema::create('courses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('training_program_id')->constrained('training_programs')->cascadeOnDelete();
            $table->string('code', 60)->unique();
            $table->string('title');
            $table->string('stcw_competence_code')->nullable();
            $table->string('imo_model_course_ref')->nullable();
            $table->unsignedSmallInteger('jp')->default(10);
            $table->decimal('passing_grade', 5, 2)->default(70.00);
            $table->unsignedTinyInteger('bobot_teori_kuis')->default(30);
            $table->unsignedTinyInteger('bobot_praktik')->default(30);
            $table->unsignedTinyInteger('bobot_ujian_akhir')->default(40);
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('course_lecturer', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['course_id', 'user_id']);
        });

        Schema::create('topics', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->string('code', 30);
            $table->string('title');
            $table->unsignedSmallInteger('sort_order')->default(1);
            $table->text('description')->nullable();
            $table->timestamps();

            $table->index(['course_id', 'sort_order']);
        });

        Schema::create('sub_topics', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('topic_id')->constrained('topics')->cascadeOnDelete();
            $table->string('code', 30);
            $table->string('title');
            $table->unsignedSmallInteger('sort_order')->default(1);
            $table->boolean('has_mandatory_practice')->default(false);
            $table->text('summary')->nullable();
            $table->timestamps();

            $table->index(['topic_id', 'sort_order']);
        });

        Schema::create('sub_topic_progress', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('cohort_id')->constrained('cohorts')->cascadeOnDelete();
            $table->foreignId('sub_topic_id')->constrained('sub_topics')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('opened_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['cohort_id', 'sub_topic_id', 'user_id']);
        });

        Schema::create('learning_materials', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sub_topic_id')->constrained('sub_topics')->cascadeOnDelete();
            $table->string('title');
            $table->string('material_type', 20)->default('teori');
            $table->longText('structured_content');
            $table->longText('practice_worksheet_instructions')->nullable();
            $table->string('supporting_file_path')->nullable();
            $table->string('supporting_file_name')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(1);
            $table->boolean('is_published')->default(true);
            $table->timestamps();

            $table->index(['sub_topic_id', 'sort_order']);
        });

        Schema::create('material_illustrations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('learning_material_id')->constrained('learning_materials')->cascadeOnDelete();
            $table->string('image_path');
            $table->string('caption');
            $table->unsignedSmallInteger('sort_order')->default(1);
            $table->timestamps();

            $table->index(['learning_material_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('material_illustrations');
        Schema::dropIfExists('learning_materials');
        Schema::dropIfExists('sub_topic_progress');
        Schema::dropIfExists('sub_topics');
        Schema::dropIfExists('topics');
        Schema::dropIfExists('course_lecturer');
        Schema::dropIfExists('courses');
        Schema::dropIfExists('cohort_user');
        Schema::dropIfExists('cohorts');
    }
};
