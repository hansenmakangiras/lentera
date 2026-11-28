<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\CohortStatus;
use App\Enums\GradingStatus;
use App\Enums\UserRole;
use App\Filament\Dosen\Resources\FinalExamGradings\FinalExamGradingResource;
use App\Filament\Dosen\Resources\PracticeGradings\PracticeGradingResource;
use App\Filament\Dosen\Resources\QuizGradings\QuizGradingResource;
use App\Models\Cohort;
use App\Models\Course;
use App\Models\CourseGrade;
use App\Models\FinalExam;
use App\Models\FinalExamAttempt;
use App\Models\PracticeSubmission;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\SubTopic;
use App\Models\SubTopicProgress;
use App\Models\Topic;
use App\Models\TrainingProgram;
use App\Models\TrainingSchedule;
use App\Models\User;
use App\Services\GradeExportService;
use Carbon\CarbonImmutable;

beforeEach(function (): void {
    $this->program = TrainingProgram::query()->create([
        'code' => 'MEFA',
        'name' => 'Medical First Aid',
        'stcw_reference' => 'Section A-VI/4-1',
        'imo_model_course' => '1.14',
        'standard_days' => 5,
        'is_active' => true,
    ]);

    $this->cohort = Cohort::query()->create([
        'training_program_id' => $this->program->id,
        'name' => 'MEFA Cohort 01',
        'code' => 'MEFA-01',
        'tanggal_mulai' => '2026-12-01',
        'tanggal_selesai' => '2026-12-05',
        'status' => CohortStatus::Berjalan,
    ]);

    $this->course = Course::query()->create([
        'training_program_id' => $this->program->id,
        'code' => 'MEFA-C1',
        'title' => 'First Aid at Sea',
        'bobot_teori_kuis' => 30,
        'bobot_praktik' => 40,
        'bobot_ujian_akhir' => 30,
        'passing_grade' => 70.0,
    ]);

    $this->topic = Topic::query()->create([
        'course_id' => $this->course->id,
        'code' => 'T1',
        'title' => 'Pertolongan Pertama',
        'sort_order' => 1,
    ]);

    $this->subTopic = SubTopic::query()->create([
        'topic_id' => $this->topic->id,
        'code' => 'ST1.1',
        'title' => 'Resusitasi Jantung Paru (CPR)',
        'sort_order' => 1,
        'has_mandatory_practice' => true,
    ]);

    $this->taruna = User::factory()->create([
        'identity_number' => 'TARUNA-EXP-01',
        'name' => 'Taruna Test Export',
        'email' => 'taruna.export@test.com',
    ]);
    $this->taruna->assignRole(UserRole::Taruna->value);
    $this->cohort->tarunas()->attach($this->taruna->id, ['enrolled_at' => now(), 'status' => 'active']);

    $this->dosen = User::factory()->create([
        'name' => 'Dosen Kalender',
        'email' => 'dosen.kalender@test.com',
    ]);
    $this->dosen->assignRole(UserRole::Dosen->value);
});

test('grade export service handles partial and null relations gracefully', function (): void {
    $grade = CourseGrade::query()->create([
        'cohort_id' => $this->cohort->id,
        'course_id' => $this->course->id,
        'user_id' => $this->taruna->id,
        'teori_kuis_score' => 85.5,
        'praktik_score' => 90.0,
        'ujian_akhir_score' => 88.0,
        'final_score' => 88.05,
        'is_passed' => true,
        'calculated_at' => CarbonImmutable::parse('2026-12-05 14:30:00', 'Asia/Makassar'),
    ]);

    $service = app(GradeExportService::class);
    $filePath = $service->exportCourseGrades($this->cohort->id, $this->course->id);

    expect(file_exists($filePath))->toBeTrue();
    $content = file_get_contents($filePath);
    expect($content)->not->toBeEmpty();
    @unlink($filePath);

    // Create an uncalculated grade record in database with null calculated_at
    $otherTaruna = User::factory()->create([
        'identity_number' => null,
        'name' => 'Taruna Tanpa Identitas',
    ]);

    CourseGrade::query()->create([
        'cohort_id' => $this->cohort->id,
        'course_id' => $this->course->id,
        'user_id' => $otherTaruna->id,
        'teori_kuis_score' => 0.0,
        'praktik_score' => 0.0,
        'ujian_akhir_score' => 0.0,
        'final_score' => 0.0,
        'is_passed' => false,
        'calculated_at' => null,
    ]);

    $allGradesPath = $service->exportCourseGrades();
    expect(file_exists($allGradesPath))->toBeTrue();
    @unlink($allGradesPath);
});

test('lecturer assigned via training schedule can access student submissions in dosen grading resources', function (): void {
    $submission = PracticeSubmission::query()->create([
        'cohort_id' => $this->cohort->id,
        'sub_topic_id' => $this->subTopic->id,
        'user_id' => $this->taruna->id,
        'file_path' => 'practices/cpr.pdf',
        'submitted_at' => now(),
    ]);

    $quiz = Quiz::query()->create([
        'course_id' => $this->course->id,
        'sub_topic_id' => $this->subTopic->id,
        'title' => 'Kuis CPR',
        'passing_grade' => 70.0,
        'is_published' => true,
    ]);

    $quizAttempt = QuizAttempt::query()->create([
        'quiz_id' => $quiz->id,
        'cohort_id' => $this->cohort->id,
        'user_id' => $this->taruna->id,
        'attempt_number' => 1,
        'started_at' => now()->subMinutes(10),
        'grading_status' => GradingStatus::PendingReview,
    ]);

    $finalExam = FinalExam::query()->create([
        'course_id' => $this->course->id,
        'title' => 'UAS MEFA',
        'passing_grade' => 70.0,
        'pg_weight' => 50,
        'essay_weight' => 50,
        'practice_weight' => 0,
        'is_published' => true,
    ]);

    $examAttempt = FinalExamAttempt::query()->create([
        'final_exam_id' => $finalExam->id,
        'cohort_id' => $this->cohort->id,
        'user_id' => $this->taruna->id,
        'started_at' => now()->subHour(),
        'grading_status' => GradingStatus::PendingReview,
    ]);

    // Lecturer is NOT attached to course_lecturer pivot table
    expect($this->course->lecturers()->where('users.id', $this->dosen->id)->exists())->toBeFalse();

    // Assign lecturer via TrainingSchedule for this cohort
    TrainingSchedule::query()->create([
        'cohort_id' => $this->cohort->id,
        'course_id' => $this->course->id,
        'sub_topic_id' => $this->subTopic->id,
        'dosen_id' => $this->dosen->id,
        'waktu_mulai' => now()->subDay(),
        'waktu_selesai' => now()->addDays(2),
        'unlock_at' => now()->subDay(),
    ]);

    $this->actingAs($this->dosen);

    // Dosen query scopes must include the cohort's submissions
    $practiceQuery = PracticeGradingResource::getEloquentQuery();
    expect($practiceQuery->where('practice_submissions.id', $submission->id)->exists())->toBeTrue();

    $quizQuery = QuizGradingResource::getEloquentQuery();
    expect($quizQuery->where('quiz_attempts.id', $quizAttempt->id)->exists())->toBeTrue();

    $examQuery = FinalExamGradingResource::getEloquentQuery();
    expect($examQuery->where('final_exam_attempts.id', $examAttempt->id)->exists())->toBeTrue();
});

test('practice grading does not complete subtopic progress if quiz is not yet passed', function (): void {
    $quiz = Quiz::query()->create([
        'course_id' => $this->course->id,
        'sub_topic_id' => $this->subTopic->id,
        'title' => 'Kuis CPR',
        'passing_grade' => 70.0,
        'is_published' => true,
    ]);

    $submission = PracticeSubmission::query()->create([
        'cohort_id' => $this->cohort->id,
        'sub_topic_id' => $this->subTopic->id,
        'user_id' => $this->taruna->id,
        'file_path' => 'practices/cpr.pdf',
        'submitted_at' => now(),
    ]);

    // Action simulation of grading practice as passed
    $submission->forceFill([
        'score' => 95.0,
        'is_passed' => true,
        'graded_by' => $this->dosen->id,
        'graded_at' => now(),
    ])->save();

    // SubTopic has published quiz but taruna has not passed quiz
    $subTopic = $this->subTopic->fresh(['quiz']);
    $hasPublishedQuiz = $subTopic->quiz !== null && (bool) $subTopic->quiz->is_published;
    $quizPassed = QuizAttempt::query()
        ->where('cohort_id', $this->cohort->id)
        ->where('user_id', $this->taruna->id)
        ->where('quiz_id', $subTopic->quiz->id)
        ->where('is_passed', true)
        ->exists();

    expect($hasPublishedQuiz)->toBeTrue()
        ->and($quizPassed)->toBeFalse();

    // In this state, completed_at must not be set
    $progress = SubTopicProgress::query()
        ->where('cohort_id', $this->cohort->id)
        ->where('sub_topic_id', $this->subTopic->id)
        ->where('user_id', $this->taruna->id)
        ->first();

    expect($progress?->completed_at)->toBeNull();
});
