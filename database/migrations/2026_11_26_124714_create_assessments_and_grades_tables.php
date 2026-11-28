<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('practice_submissions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('cohort_id')->constrained('cohorts')->cascadeOnDelete();
            $table->foreignId('sub_topic_id')->constrained('sub_topics')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('training_schedule_id')->nullable()->constrained('training_schedules')->nullOnDelete();
            $table->string('file_path');
            $table->string('original_filename');
            $table->text('notes')->nullable();
            $table->decimal('score', 5, 2)->nullable();
            $table->text('evaluation_notes')->nullable();
            $table->boolean('is_passed')->nullable();
            $table->foreignId('graded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('graded_at')->nullable();
            $table->dateTime('submitted_at');
            $table->timestamps();

            $table->index(['cohort_id', 'sub_topic_id', 'user_id']);
        });

        Schema::create('quizzes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->foreignId('topic_id')->nullable()->constrained('topics')->nullOnDelete();
            $table->foreignId('sub_topic_id')->nullable()->constrained('sub_topics')->nullOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->decimal('passing_grade', 5, 2)->default(70.00);
            $table->unsignedSmallInteger('duration_minutes')->default(30);
            $table->unsignedTinyInteger('max_attempts')->default(3);
            $table->boolean('is_published')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('quiz_questions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('quiz_id')->constrained('quizzes')->cascadeOnDelete();
            $table->string('question_type', 30)->default('multiple_choice');
            $table->text('question_text');
            $table->json('options')->nullable();
            $table->string('correct_option', 10)->nullable();
            $table->decimal('max_score', 5, 2)->default(10.00);
            $table->unsignedSmallInteger('sort_order')->default(1);
            $table->timestamps();
        });

        Schema::create('quiz_attempts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('quiz_id')->constrained('quizzes')->cascadeOnDelete();
            $table->foreignId('cohort_id')->constrained('cohorts')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('attempt_number')->default(1);
            $table->dateTime('started_at');
            $table->dateTime('submitted_at')->nullable();
            $table->decimal('auto_score', 5, 2)->nullable();
            $table->decimal('essay_score', 5, 2)->nullable();
            $table->decimal('total_score', 5, 2)->nullable();
            $table->boolean('is_passed')->nullable();
            $table->string('grading_status', 30)->default('in_progress');
            $table->foreignId('graded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('graded_at')->nullable();
            $table->timestamps();

            $table->index(['quiz_id', 'cohort_id', 'user_id']);
        });

        Schema::create('quiz_answers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('quiz_attempt_id')->constrained('quiz_attempts')->cascadeOnDelete();
            $table->foreignId('quiz_question_id')->constrained('quiz_questions')->cascadeOnDelete();
            $table->string('selected_option', 10)->nullable();
            $table->text('essay_answer')->nullable();
            $table->boolean('is_correct')->nullable();
            $table->decimal('score', 5, 2)->nullable();
            $table->text('feedback')->nullable();
            $table->timestamps();

            $table->unique(['quiz_attempt_id', 'quiz_question_id']);
        });

        Schema::create('final_exams', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->decimal('passing_grade', 5, 2)->default(70.00);
            $table->unsignedSmallInteger('duration_minutes')->default(90);
            $table->boolean('has_practice_component')->default(true);
            $table->text('practice_instructions')->nullable();
            $table->unsignedTinyInteger('pg_weight')->default(40);
            $table->unsignedTinyInteger('essay_weight')->default(30);
            $table->unsignedTinyInteger('practice_weight')->default(30);
            $table->boolean('is_published')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('final_exam_questions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('final_exam_id')->constrained('final_exams')->cascadeOnDelete();
            $table->string('question_type', 30)->default('multiple_choice');
            $table->text('question_text');
            $table->json('options')->nullable();
            $table->string('correct_option', 10)->nullable();
            $table->decimal('max_score', 5, 2)->default(10.00);
            $table->unsignedSmallInteger('sort_order')->default(1);
            $table->timestamps();
        });

        Schema::create('final_exam_attempts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('final_exam_id')->constrained('final_exams')->cascadeOnDelete();
            $table->foreignId('cohort_id')->constrained('cohorts')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->dateTime('started_at');
            $table->dateTime('submitted_at')->nullable();
            $table->decimal('pg_score', 5, 2)->nullable();
            $table->decimal('essay_score', 5, 2)->nullable();
            $table->string('practice_file_path')->nullable();
            $table->string('practice_original_filename')->nullable();
            $table->text('practice_notes')->nullable();
            $table->decimal('practice_score', 5, 2)->nullable();
            $table->text('practice_feedback')->nullable();
            $table->decimal('total_score', 5, 2)->nullable();
            $table->boolean('is_passed')->nullable();
            $table->string('grading_status', 30)->default('in_progress');
            $table->foreignId('graded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('graded_at')->nullable();
            $table->timestamps();

            $table->index(['final_exam_id', 'cohort_id', 'user_id']);
        });

        Schema::create('final_exam_answers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('final_exam_attempt_id')->constrained('final_exam_attempts')->cascadeOnDelete();
            $table->foreignId('final_exam_question_id')->constrained('final_exam_questions')->cascadeOnDelete();
            $table->string('selected_option', 10)->nullable();
            $table->text('essay_answer')->nullable();
            $table->boolean('is_correct')->nullable();
            $table->decimal('score', 5, 2)->nullable();
            $table->text('feedback')->nullable();
            $table->timestamps();

            $table->unique(['final_exam_attempt_id', 'final_exam_question_id'], 'final_exam_answers_attempt_question_unique');
        });

        Schema::create('course_grades', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('cohort_id')->constrained('cohorts')->cascadeOnDelete();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->decimal('teori_kuis_score', 5, 2)->default(0);
            $table->decimal('praktik_score', 5, 2)->default(0);
            $table->decimal('ujian_akhir_score', 5, 2)->default(0);
            $table->decimal('final_score', 5, 2)->default(0);
            $table->boolean('is_passed')->default(false);
            $table->dateTime('calculated_at')->nullable();
            $table->timestamps();

            $table->unique(['cohort_id', 'course_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('course_grades');
        Schema::dropIfExists('final_exam_answers');
        Schema::dropIfExists('final_exam_attempts');
        Schema::dropIfExists('final_exam_questions');
        Schema::dropIfExists('final_exams');
        Schema::dropIfExists('quiz_answers');
        Schema::dropIfExists('quiz_attempts');
        Schema::dropIfExists('quiz_questions');
        Schema::dropIfExists('quizzes');
        Schema::dropIfExists('practice_submissions');
    }
};
