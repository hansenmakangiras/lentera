<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\CohortStatus;
use App\Enums\SessionType;
use App\Enums\SubTopicUnlockStatus;
use App\Enums\UserRole;
use App\Models\Cohort;
use App\Models\Course;
use App\Models\FinalExam;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\SubTopic;
use App\Models\Topic;
use App\Models\TrainingProgram;
use App\Models\TrainingSchedule;
use App\Models\User;
use App\Services\SubTopicUnlockService;
use Carbon\CarbonImmutable;

beforeEach(function () {
    $this->unlockService = app(SubTopicUnlockService::class);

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
        'name' => 'BST Test Cohort',
        'code' => 'BST-TEST',
        'tanggal_mulai' => '2026-12-01',
        'tanggal_selesai' => '2026-12-10',
        'status' => CohortStatus::Berjalan,
    ]);

    $this->course = Course::query()->create([
        'training_program_id' => $this->program->id,
        'code' => 'BST-01',
        'title' => 'Personal Survival Techniques',
    ]);

    $this->topic = Topic::query()->create([
        'course_id' => $this->course->id,
        'code' => 'T1',
        'title' => 'Bab I: Keselamatan Diri di Laut',
        'sort_order' => 1,
    ]);

    $this->subTopic1 = SubTopic::query()->create([
        'topic_id' => $this->topic->id,
        'code' => 'ST1.1',
        'title' => '1.1 Pengenalan Alat Keselamatan',
        'sort_order' => 1,
        'has_mandatory_practice' => false,
    ]);

    $this->subTopic2 = SubTopic::query()->create([
        'topic_id' => $this->topic->id,
        'code' => 'ST1.2',
        'title' => '1.2 Prosedur Darurat Kapal',
        'sort_order' => 2,
        'has_mandatory_practice' => false,
    ]);

    $this->quiz1 = Quiz::query()->create([
        'course_id' => $this->course->id,
        'sub_topic_id' => $this->subTopic1->id,
        'title' => 'Kuis 1.1',
        'passing_grade' => 70.0,
        'is_published' => true,
    ]);

    $this->taruna = User::factory()->create();
    $this->taruna->assignRole(UserRole::Taruna->value);
    $this->cohort->tarunas()->attach($this->taruna->id, [
        'enrolled_at' => now(),
        'status' => 'active',
    ]);
});

test('sub-topic 1 unlocks when current WITA time is past unlock_at', function () {
    $now = CarbonImmutable::parse('2026-12-01 09:00:00', 'Asia/Makassar');

    TrainingSchedule::query()->create([
        'cohort_id' => $this->cohort->id,
        'course_id' => $this->course->id,
        'sub_topic_id' => $this->subTopic1->id,
        'waktu_mulai' => $now->subHour(),
        'waktu_selesai' => $now->addHours(2),
        'unlock_at' => $now->subHour(),
        'is_override_unlocked' => false,
    ]);

    $statuses = $this->unlockService->getCourseSubTopicStatuses($this->cohort, $this->course, $this->taruna, $now);

    $st1 = $statuses->firstWhere('sub_topic.id', $this->subTopic1->id);

    expect($st1['is_accessible'])->toBeTrue()
        ->and($st1['status'])->toBe(SubTopicUnlockStatus::Terbuka);
});

test('sub-topic 2 remains locked if previous sub-topic quiz has not been passed even if schedule time is met', function () {
    $now = CarbonImmutable::parse('2026-12-02 09:00:00', 'Asia/Makassar');

    TrainingSchedule::query()->create([
        'cohort_id' => $this->cohort->id,
        'course_id' => $this->course->id,
        'sub_topic_id' => $this->subTopic1->id,
        'waktu_mulai' => $now->subDay(),
        'waktu_selesai' => $now->subDay()->addHours(3),
        'unlock_at' => $now->subDay(),
        'is_override_unlocked' => false,
    ]);

    TrainingSchedule::query()->create([
        'cohort_id' => $this->cohort->id,
        'course_id' => $this->course->id,
        'sub_topic_id' => $this->subTopic2->id,
        'waktu_mulai' => $now->subHour(),
        'waktu_selesai' => $now->addHours(2),
        'unlock_at' => $now->subHour(),
        'is_override_unlocked' => false,
    ]);

    $statuses = $this->unlockService->getCourseSubTopicStatuses($this->cohort, $this->course, $this->taruna, $now);

    $st2 = $statuses->firstWhere('sub_topic.id', $this->subTopic2->id);

    expect($st2['is_accessible'])->toBeFalse()
        ->and($st2['status'])->toBe(SubTopicUnlockStatus::TerkunciPrasyarat);
});

test('sub-topic 2 unlocks after taruna passes previous sub-topic quiz and schedule time is reached', function () {
    $now = CarbonImmutable::parse('2026-12-02 09:00:00', 'Asia/Makassar');

    TrainingSchedule::query()->create([
        'cohort_id' => $this->cohort->id,
        'course_id' => $this->course->id,
        'sub_topic_id' => $this->subTopic1->id,
        'waktu_mulai' => $now->subDay(),
        'waktu_selesai' => $now->subDay()->addHours(3),
        'unlock_at' => $now->subDay(),
        'is_override_unlocked' => false,
    ]);

    TrainingSchedule::query()->create([
        'cohort_id' => $this->cohort->id,
        'course_id' => $this->course->id,
        'sub_topic_id' => $this->subTopic2->id,
        'waktu_mulai' => $now->subHour(),
        'waktu_selesai' => $now->addHours(2),
        'unlock_at' => $now->subHour(),
        'is_override_unlocked' => false,
    ]);

    // Taruna passes Quiz 1
    QuizAttempt::query()->create([
        'quiz_id' => $this->quiz1->id,
        'cohort_id' => $this->cohort->id,
        'user_id' => $this->taruna->id,
        'attempt_number' => 1,
        'started_at' => now()->subMinutes(15),
        'total_score' => 85.0,
        'is_passed' => true,
        'grading_status' => \App\Enums\GradingStatus::Graded,
    ]);

    $statuses = $this->unlockService->getCourseSubTopicStatuses($this->cohort, $this->course, $this->taruna, $now);

    $st2 = $statuses->firstWhere('sub_topic.id', $this->subTopic2->id);

    expect($st2['is_accessible'])->toBeTrue()
        ->and($st2['status'])->toBe(SubTopicUnlockStatus::Terbuka);
});

test('override unlock grants immediate access regardless of prerequisites or schedule', function () {
    $now = CarbonImmutable::parse('2026-11-20 09:00:00', 'Asia/Makassar');

    TrainingSchedule::query()->create([
        'cohort_id' => $this->cohort->id,
        'course_id' => $this->course->id,
        'sub_topic_id' => $this->subTopic2->id,
        'waktu_mulai' => $now->addDays(10),
        'waktu_selesai' => $now->addDays(10)->addHours(4),
        'unlock_at' => $now->addDays(10),
        'is_override_unlocked' => true,
    ]);

    $statuses = $this->unlockService->getCourseSubTopicStatuses($this->cohort, $this->course, $this->taruna, $now);

    $st2 = $statuses->firstWhere('sub_topic.id', $this->subTopic2->id);

    expect($st2['is_accessible'])->toBeTrue()
        ->and($st2['status'])->toBe(SubTopicUnlockStatus::Terbuka);
});

test('final exam is locked when no exam schedule is present in Kalender Diklat even if all subtopics are passed', function () {
    $now = CarbonImmutable::parse('2026-12-05 10:00:00', 'Asia/Makassar');

    FinalExam::query()->create([
        'course_id' => $this->course->id,
        'title' => 'Ujian Akhir BST-01',
        'passing_grade' => 70.0,
        'is_published' => true,
    ]);

    // SubTopic 1 passed
    QuizAttempt::query()->create([
        'quiz_id' => $this->quiz1->id,
        'cohort_id' => $this->cohort->id,
        'user_id' => $this->taruna->id,
        'attempt_number' => 1,
        'started_at' => now()->subMinutes(15),
        'total_score' => 85.0,
        'is_passed' => true,
        'grading_status' => \App\Enums\GradingStatus::Graded,
    ]);

    // SubTopic 2 manually completed
    \App\Models\SubTopicProgress::query()->create([
        'cohort_id' => $this->cohort->id,
        'sub_topic_id' => $this->subTopic2->id,
        'user_id' => $this->taruna->id,
        'completed_at' => now(),
    ]);

    $examAccess = $this->unlockService->evaluateFinalExamAccess($this->cohort, $this->course, $this->taruna, $now);

    expect($examAccess['is_accessible'])->toBeFalse()
        ->and($examAccess['reason'])->toContain('Belum dijadwalkan di Kalender Diklat');
});

test('final exam unlocks when exam schedule has arrived and all subtopics are passed', function () {
    $now = CarbonImmutable::parse('2026-12-05 10:00:00', 'Asia/Makassar');

    FinalExam::query()->create([
        'course_id' => $this->course->id,
        'title' => 'Ujian Akhir BST-01',
        'passing_grade' => 70.0,
        'is_published' => true,
    ]);

    TrainingSchedule::query()->create([
        'cohort_id' => $this->cohort->id,
        'course_id' => $this->course->id,
        'session_type' => SessionType::UjianAkhir,
        'waktu_mulai' => $now->subHour(),
        'waktu_selesai' => $now->addHours(2),
        'unlock_at' => $now->subHour(),
        'is_override_unlocked' => false,
    ]);

    // Pass subtopic 1
    QuizAttempt::query()->create([
        'quiz_id' => $this->quiz1->id,
        'cohort_id' => $this->cohort->id,
        'user_id' => $this->taruna->id,
        'attempt_number' => 1,
        'started_at' => now()->subMinutes(15),
        'total_score' => 85.0,
        'is_passed' => true,
        'grading_status' => \App\Enums\GradingStatus::Graded,
    ]);

    // Complete subtopic 2
    \App\Models\SubTopicProgress::query()->create([
        'cohort_id' => $this->cohort->id,
        'sub_topic_id' => $this->subTopic2->id,
        'user_id' => $this->taruna->id,
        'completed_at' => now(),
    ]);

    $examAccess = $this->unlockService->evaluateFinalExamAccess($this->cohort, $this->course, $this->taruna, $now);

    expect($examAccess['is_accessible'])->toBeTrue();
});
