<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\CohortStatus;
use App\Enums\QuestionType;
use App\Enums\UserRole;
use App\Models\Cohort;
use App\Models\Course;
use App\Models\FinalExam;
use App\Models\FinalExamAttempt;
use App\Models\PracticeSubmission;
use App\Models\Quiz;
use App\Models\QuizAnswer;
use App\Models\QuizAttempt;
use App\Models\QuizQuestion;
use App\Models\SubTopic;
use App\Models\Topic;
use App\Models\TrainingProgram;
use App\Models\User;
use App\Services\GradingService;

beforeEach(function () {
    $this->gradingService = app(GradingService::class);

    $this->program = TrainingProgram::query()->create([
        'code' => 'BST',
        'name' => 'Basic Safety Training',
        'stcw_reference' => 'Section A-VI/1',
        'imo_model_course' => '1.19',
        'standard_days' => 10,
        'is_active' => true,
    ]);

    $this->cohort = Cohort::query()->create([
        'training_program_id' => $this->program->id,
        'name' => 'BST Cohort Grade Test',
        'code' => 'BST-GRD',
        'tanggal_mulai' => '2026-12-01',
        'tanggal_selesai' => '2026-12-10',
        'status' => CohortStatus::Berjalan,
    ]);

    $this->course = Course::query()->create([
        'training_program_id' => $this->program->id,
        'code' => 'BST-01',
        'title' => 'Personal Survival Techniques',
        'bobot_teori_kuis' => 20,
        'bobot_praktik' => 40,
        'bobot_ujian_akhir' => 40,
    ]);

    $this->topic = Topic::query()->create([
        'course_id' => $this->course->id,
        'code' => 'T1',
        'title' => 'Bab I',
        'sort_order' => 1,
    ]);

    $this->subTopic = SubTopic::query()->create([
        'topic_id' => $this->topic->id,
        'code' => 'ST1.1',
        'title' => '1.1 Alat Keselamatan',
        'sort_order' => 1,
        'has_mandatory_practice' => true,
    ]);

    $this->taruna = User::factory()->create();
    $this->taruna->assignRole(UserRole::Taruna->value);
    $this->cohort->tarunas()->attach($this->taruna->id, ['enrolled_at' => now(), 'status' => 'active']);
});

test('auto grades multiple choice questions correctly', function () {
    $quiz = Quiz::query()->create([
        'course_id' => $this->course->id,
        'sub_topic_id' => $this->subTopic->id,
        'title' => 'Kuis 1.1',
        'passing_grade' => 70.0,
        'is_published' => true,
    ]);

    $q1 = QuizQuestion::query()->create([
        'quiz_id' => $quiz->id,
        'question_text' => 'Apa warna standar lifejacket SOLAS?',
        'question_type' => QuestionType::MultipleChoice,
        'options' => ['A' => 'Oranye cerah', 'B' => 'Biru laut', 'C' => 'Hitam', 'D' => 'Hijau'],
        'correct_option' => 'A',
        'max_score' => 50.0,
    ]);

    $q2 = QuizQuestion::query()->create([
        'quiz_id' => $quiz->id,
        'question_text' => 'Berapa lama immersion suit harus mampu melindungi pemakai di air bersuhu 0-2 derajat C?',
        'question_type' => QuestionType::MultipleChoice,
        'options' => ['A' => '1 jam', 'B' => '6 jam', 'C' => '12 jam', 'D' => '24 jam'],
        'correct_option' => 'B',
        'max_score' => 50.0,
    ]);

    $attempt = QuizAttempt::query()->create([
        'quiz_id' => $quiz->id,
        'cohort_id' => $this->cohort->id,
        'user_id' => $this->taruna->id,
        'attempt_number' => 1,
        'started_at' => now()->subMinutes(10),
        'submitted_at' => now(),
    ]);

    // Answer Q1 correctly ('A') and Q2 incorrectly ('C')
    QuizAnswer::query()->create([
        'quiz_attempt_id' => $attempt->id,
        'quiz_question_id' => $q1->id,
        'selected_option' => 'A',
    ]);

    QuizAnswer::query()->create([
        'quiz_attempt_id' => $attempt->id,
        'quiz_question_id' => $q2->id,
        'selected_option' => 'C',
    ]);

    $graded = $this->gradingService->gradeQuizAttempt($attempt);

    expect((float) $graded->total_score)->toBe(50.0)
        ->and($graded->is_passed)->toBeFalse()
        ->and($graded->grading_status)->toBe(\App\Enums\GradingStatus::Graded);
});

test('calculates final course grade according to standard formula (20% teori + 40% praktik + 40% ujian akhir)', function () {
    // 1. Teori & Kuis = 80.0
    $quiz = Quiz::query()->create([
        'course_id' => $this->course->id,
        'sub_topic_id' => $this->subTopic->id,
        'title' => 'Kuis 1.1',
        'passing_grade' => 70.0,
        'is_published' => true,
    ]);

    QuizAttempt::query()->create([
        'quiz_id' => $quiz->id,
        'cohort_id' => $this->cohort->id,
        'user_id' => $this->taruna->id,
        'attempt_number' => 1,
        'started_at' => now()->subMinutes(15),
        'total_score' => 80.0,
        'is_passed' => true,
        'grading_status' => \App\Enums\GradingStatus::Graded,
    ]);

    // 2. Praktik Mandiri = 90.0
    PracticeSubmission::query()->create([
        'cohort_id' => $this->cohort->id,
        'sub_topic_id' => $this->subTopic->id,
        'user_id' => $this->taruna->id,
        'file_path' => 'practices/test.pdf',
        'score' => 90.0,
        'is_passed' => true,
        'submitted_at' => now(),
        'graded_at' => now(),
    ]);

    // 3. Ujian Akhir = 85.0
    $exam = FinalExam::query()->create([
        'course_id' => $this->course->id,
        'title' => 'Ujian Akhir BST',
        'passing_grade' => 70.0,
        'pg_weight' => 50,
        'essay_weight' => 50,
        'is_published' => true,
    ]);

    FinalExamAttempt::query()->create([
        'final_exam_id' => $exam->id,
        'cohort_id' => $this->cohort->id,
        'user_id' => $this->taruna->id,
        'total_score' => 85.0,
        'is_passed' => true,
        'grading_status' => \App\Enums\GradingStatus::Graded,
        'started_at' => now()->subHour(),
        'submitted_at' => now(),
    ]);

    // Recalculate
    $courseGrade = $this->gradingService->recalculateCourseGrade($this->cohort, $this->course, $this->taruna);

    // Expected: (80 * 0.20) + (90 * 0.40) + (85 * 0.40) = 16.0 + 36.0 + 34.0 = 86.00
    expect((float) $courseGrade->theory_score)->toBe(80.0)
        ->and((float) $courseGrade->practical_score)->toBe(90.0)
        ->and((float) $courseGrade->final_exam_score)->toBe(85.0)
        ->and((float) $courseGrade->final_score)->toBe(86.0)
        ->and($courseGrade->is_passed)->toBeTrue();
});

test('partial quiz and practice completions average over total published quizzes and mandatory practices', function () {
    $subTopic2 = SubTopic::query()->create([
        'topic_id' => $this->topic->id,
        'code' => 'ST1.2',
        'title' => '1.2 Praktik Lanjutan',
        'sort_order' => 2,
        'has_mandatory_practice' => true,
    ]);

    $quiz1 = Quiz::query()->create([
        'course_id' => $this->course->id,
        'sub_topic_id' => $this->subTopic->id,
        'title' => 'Kuis 1.1',
        'passing_grade' => 70.0,
        'is_published' => true,
    ]);

    Quiz::query()->create([
        'course_id' => $this->course->id,
        'sub_topic_id' => $subTopic2->id,
        'title' => 'Kuis 1.2',
        'passing_grade' => 70.0,
        'is_published' => true,
    ]);

    QuizAttempt::query()->create([
        'quiz_id' => $quiz1->id,
        'cohort_id' => $this->cohort->id,
        'user_id' => $this->taruna->id,
        'attempt_number' => 1,
        'started_at' => now()->subMinutes(10),
        'total_score' => 100.0,
        'is_passed' => true,
        'grading_status' => \App\Enums\GradingStatus::Graded,
    ]);

    PracticeSubmission::query()->create([
        'cohort_id' => $this->cohort->id,
        'sub_topic_id' => $this->subTopic->id,
        'user_id' => $this->taruna->id,
        'file_path' => 'practices/test.pdf',
        'score' => 100.0,
        'is_passed' => true,
        'submitted_at' => now(),
        'graded_at' => now(),
    ]);

    // Unpublished final exam must not block course completion
    FinalExam::query()->create([
        'course_id' => $this->course->id,
        'title' => 'Draft UAS',
        'passing_grade' => 70.0,
        'pg_weight' => 40,
        'essay_weight' => 30,
        'practice_weight' => 30,
        'is_published' => false,
    ]);

    $this->course->update([
        'bobot_teori_kuis' => 50,
        'bobot_praktik' => 50,
        'bobot_ujian_akhir' => 0,
        'passing_grade' => 50.0,
    ]);

    $courseGrade = $this->gradingService->recalculateCourseGrade($this->cohort, $this->course->fresh(), $this->taruna);

    // 1 of 2 quizzes = 50.0, 1 of 2 mandatory practices = 50.0 -> (50*0.5 + 50*0.5) = 50.0
    // But is_passed is false because subTopic2 mandatory practice has not been passed
    expect((float) $courseGrade->teori_kuis_score)->toBe(50.0)
        ->and((float) $courseGrade->praktik_score)->toBe(50.0)
        ->and((float) $courseGrade->ujian_akhir_score)->toBe(0.0)
        ->and((float) $courseGrade->final_score)->toBe(50.0)
        ->and($courseGrade->is_passed)->toBeFalse();

    // Now submit and pass the second mandatory practice
    PracticeSubmission::query()->create([
        'cohort_id' => $this->cohort->id,
        'sub_topic_id' => $subTopic2->id,
        'user_id' => $this->taruna->id,
        'file_path' => 'practices/test2.pdf',
        'score' => 100.0,
        'is_passed' => true,
        'submitted_at' => now(),
        'graded_at' => now(),
    ]);

    $courseGradeUpdated = $this->gradingService->recalculateCourseGrade($this->cohort, $this->course->fresh(), $this->taruna);
    expect((float) $courseGradeUpdated->praktik_score)->toBe(100.0)
        ->and((float) $courseGradeUpdated->final_score)->toBe(75.0)
        ->and($courseGradeUpdated->is_passed)->toBeTrue();
});

test('course with positive exam weight is not passed when final exam has not been completed', function () {
    // SubTopic Quiz has 100 score
    $quiz1 = Quiz::query()->create([
        'course_id' => $this->course->id,
        'sub_topic_id' => $this->subTopic->id,
        'title' => 'Kuis 1.1',
        'passing_grade' => 70.0,
        'is_published' => true,
    ]);

    QuizAttempt::query()->create([
        'quiz_id' => $quiz1->id,
        'cohort_id' => $this->cohort->id,
        'user_id' => $this->taruna->id,
        'attempt_number' => 1,
        'started_at' => now()->subMinutes(10),
        'total_score' => 100.0,
        'is_passed' => true,
        'grading_status' => \App\Enums\GradingStatus::Graded,
    ]);

    // Course has high quiz weight (80%) and 20% exam weight with passing_grade 70
    // Even if quiz alone gives 100 * 0.8 = 80 final_score (>= 70), student cannot pass without taking exam
    $this->course->update([
        'bobot_teori_kuis' => 80,
        'bobot_praktik' => 0,
        'bobot_ujian_akhir' => 20,
        'passing_grade' => 70.0,
    ]);

    $courseGrade = $this->gradingService->recalculateCourseGrade($this->cohort, $this->course->fresh(), $this->taruna);

    expect((float) $courseGrade->final_score)->toBe(80.0)
        ->and($courseGrade->is_passed)->toBeFalse();
});

test('course is not passed when mandatory practice has not been passed despite reaching passing grade via theory and exam', function () {
    // SubTopic has mandatory practice
    $quiz = Quiz::query()->create([
        'course_id' => $this->course->id,
        'sub_topic_id' => $this->subTopic->id,
        'title' => 'Kuis 1.1',
        'passing_grade' => 70.0,
        'is_published' => true,
    ]);

    QuizAttempt::query()->create([
        'quiz_id' => $quiz->id,
        'cohort_id' => $this->cohort->id,
        'user_id' => $this->taruna->id,
        'attempt_number' => 1,
        'started_at' => now()->subMinutes(10),
        'total_score' => 100.0,
        'is_passed' => true,
        'grading_status' => \App\Enums\GradingStatus::Graded,
    ]);

    $exam = FinalExam::query()->create([
        'course_id' => $this->course->id,
        'title' => 'UAS Terpadu',
        'passing_grade' => 70.0,
        'pg_weight' => 50,
        'essay_weight' => 50,
        'practice_weight' => 0,
        'is_published' => true,
    ]);

    FinalExamAttempt::query()->create([
        'final_exam_id' => $exam->id,
        'cohort_id' => $this->cohort->id,
        'user_id' => $this->taruna->id,
        'total_score' => 100.0,
        'is_passed' => true,
        'grading_status' => \App\Enums\GradingStatus::Graded,
        'started_at' => now()->subHour(),
        'submitted_at' => now(),
    ]);

    // 50% Theory + 20% Practice + 30% Exam with passing grade 70
    // Student scores 100 on quiz (50 pts) + 100 on exam (30 pts) = 80 final score (>= 70)
    // But mandatory practice has NOT been submitted or passed!
    $this->course->update([
        'bobot_teori_kuis' => 50,
        'bobot_praktik' => 20,
        'bobot_ujian_akhir' => 30,
        'passing_grade' => 70.0,
    ]);

    $courseGrade = $this->gradingService->recalculateCourseGrade($this->cohort, $this->course->fresh(), $this->taruna);

    expect((float) $courseGrade->final_score)->toBe(80.0)
        ->and($courseGrade->is_passed)->toBeFalse();

    // Now submit mandatory practice with score 50 (failed, is_passed = false)
    PracticeSubmission::query()->create([
        'cohort_id' => $this->cohort->id,
        'sub_topic_id' => $this->subTopic->id,
        'user_id' => $this->taruna->id,
        'file_path' => 'practices/test.pdf',
        'score' => 50.0,
        'is_passed' => false,
        'submitted_at' => now(),
        'graded_at' => now(),
    ]);

    $courseGradeFailedPractice = $this->gradingService->recalculateCourseGrade($this->cohort, $this->course->fresh(), $this->taruna);
    expect((float) $courseGradeFailedPractice->final_score)->toBe(90.0) // 50 + 10 + 30 = 90
        ->and($courseGradeFailedPractice->is_passed)->toBeFalse();

    // Finally pass the mandatory practice
    PracticeSubmission::query()->where('user_id', $this->taruna->id)->update([
        'score' => 85.0,
        'is_passed' => true,
    ]);

    $courseGradePassed = $this->gradingService->recalculateCourseGrade($this->cohort, $this->course->fresh(), $this->taruna);
    expect((float) $courseGradePassed->final_score)->toBe(97.0) // 50 + 17 + 30 = 97
        ->and($courseGradePassed->is_passed)->toBeTrue();
});
