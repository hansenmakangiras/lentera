<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\CohortStatus;
use App\Enums\UserRole;
use App\Models\Cohort;
use App\Models\Course;
use App\Models\Facility;
use App\Models\FinalExam;
use App\Models\Holiday;
use App\Models\LearningMaterial;
use App\Models\Quiz;
use App\Models\SubTopic;
use App\Models\Topic;
use App\Models\TrainingProgram;
use App\Models\TrainingSchedule;
use App\Models\User;

beforeEach(function () {
    $this->admin = User::factory()->create();
    $this->admin->assignRole(UserRole::Superadmin->value);

    $this->akademik = User::factory()->create();
    $this->akademik->assignRole(UserRole::AdminAkademik->value);

    $this->dosen = User::factory()->create();
    $this->dosen->assignRole(UserRole::Dosen->value);

    $this->taruna = User::factory()->create();
    $this->taruna->assignRole(UserRole::Taruna->value);
});

test('admin and akademik can access admin panel', function () {
    $this->actingAs($this->admin);
    $this->get('/admin')->assertOk();

    $this->actingAs($this->akademik);
    $this->get('/admin')->assertOk();
});

test('all admin, dosen, and taruna pages and resources render without errors', function () {
    $program = TrainingProgram::query()->create([
        'code' => 'BST',
        'name' => 'Basic Safety Training',
        'standard_days' => 9,
        'is_active' => true,
    ]);

    $facility = Facility::query()->create([
        'code' => 'RKL-01',
        'name' => 'Ruang Kelas 101',
        'type' => \App\Enums\FacilityType::RuangKelas,
        'capacity' => 30,
    ]);

    $holiday = Holiday::query()->create([
        'date' => '2026-12-25',
        'name' => 'Hari Natal',
        'is_national_holiday' => true,
    ]);

    $cohort = Cohort::query()->create([
        'training_program_id' => $program->id,
        'code' => 'BST-TEST-01',
        'name' => 'BST Test Cohort',
        'tanggal_mulai' => '2026-12-01',
        'tanggal_selesai' => '2026-12-09',
        'status' => CohortStatus::Terjadwal,
    ]);
    $cohort->tarunas()->attach($this->taruna->id);

    $course = Course::query()->create([
        'training_program_id' => $program->id,
        'code' => 'BST-01',
        'title' => 'Personal Survival Techniques',
    ]);
    $course->lecturers()->attach($this->dosen->id);

    $topic = Topic::query()->create([
        'course_id' => $course->id,
        'code' => 'BAB-1',
        'title' => 'Bab I: Keselamatan Diri',
        'sort_order' => 1,
    ]);

    $subTopic = SubTopic::query()->create([
        'topic_id' => $topic->id,
        'code' => '1.1',
        'title' => '1.1 Prinsip Bertahan Hidup di Laut',
        'sort_order' => 1,
    ]);

    $material = LearningMaterial::query()->create([
        'sub_topic_id' => $subTopic->id,
        'title' => 'Materi 1.1',
        'structured_content' => 'Konten pembelajaran BST.',
        'is_published' => true,
    ]);

    $quiz = Quiz::query()->create([
        'course_id' => $course->id,
        'sub_topic_id' => $subTopic->id,
        'title' => 'Kuis 1.1',
        'passing_grade' => 70.0,
        'is_published' => true,
    ]);

    $finalExam = FinalExam::query()->create([
        'course_id' => $course->id,
        'title' => 'Ujian Akhir BST-01',
        'passing_grade' => 70.0,
        'pg_weight' => 40,
        'essay_weight' => 30,
        'practice_weight' => 30,
        'has_practice_component' => true,
        'is_published' => true,
    ]);

    $schedule = TrainingSchedule::query()->create([
        'cohort_id' => $cohort->id,
        'course_id' => $course->id,
        'topic_id' => $topic->id,
        'sub_topic_id' => $subTopic->id,
        'dosen_id' => $this->dosen->id,
        'facility_id' => $facility->id,
        'waktu_mulai' => '2026-12-01 08:00:00',
        'waktu_selesai' => '2026-12-01 10:00:00',
        'unlock_at' => null,
    ]);

    // Admin routes
    $this->actingAs($this->admin);
    $this->get('/admin/import-kalender-diklat')->assertOk();
    $this->get('/admin/rekap-nilai-page')->assertOk();
    $this->get('/admin/pengaturan-landing-page')->assertOk();
    $this->get('/admin/activity-logs')->assertOk();
    $this->get('/admin/training-programs')->assertOk();
    $this->get("/admin/training-programs/{$program->id}/edit")->assertOk();
    $this->get('/admin/facilities')->assertOk();
    $this->get("/admin/facilities/{$facility->id}/edit")->assertOk();
    $this->get('/admin/holidays')->assertOk();
    $this->get("/admin/holidays/{$holiday->id}/edit")->assertOk();
    $this->get('/admin/courses')->assertOk();
    $this->get("/admin/courses/{$course->id}/edit")->assertOk();
    $this->get('/admin/sub-topics')->assertOk();
    $this->get("/admin/sub-topics/{$subTopic->id}/edit")->assertOk();
    $this->get('/admin/learning-materials')->assertOk();
    $this->get("/admin/learning-materials/{$material->id}/edit")->assertOk();
    $this->get('/admin/quizzes')->assertOk();
    $this->get("/admin/quizzes/{$quiz->id}/edit")->assertOk();
    $this->get('/admin/final-exams')->assertOk();
    $this->get("/admin/final-exams/{$finalExam->id}/edit")->assertOk();
    $this->get('/admin/cohorts')->assertOk();
    $this->get("/admin/cohorts/{$cohort->id}/edit")->assertOk();
    $this->get('/admin/training-schedules')->assertOk();
    $this->get("/admin/training-schedules/{$schedule->id}/edit")->assertOk();
    $this->get('/admin/users')->assertOk();
    $this->get("/admin/users/{$this->taruna->id}/edit")->assertOk();

    // Dosen routes
    $this->actingAs($this->dosen);
    $this->get('/dosen/dosen-courses')->assertOk();
    $this->get("/dosen/dosen-courses/{$course->id}")->assertOk();
    $this->get('/dosen/dosen-learning-materials')->assertOk();
    $this->get("/dosen/dosen-learning-materials/{$material->id}/edit")->assertOk();
    $this->get('/dosen/dosen-quizzes')->assertOk();
    $this->get("/dosen/dosen-quizzes/{$quiz->id}/edit")->assertOk();
    $this->get('/dosen/dosen-final-exams')->assertOk();
    $this->get("/dosen/dosen-final-exams/{$finalExam->id}/edit")->assertOk();
    $this->get('/dosen/dosen-schedule-page')->assertOk();
    $this->get('/dosen/practice-gradings')->assertOk();
    $this->get('/dosen/quiz-gradings')->assertOk();
    $this->get('/dosen/final-exam-gradings')->assertOk();
    $this->get('/dosen/dosen-rekap-nilai-page')->assertOk();

    // Taruna routes
    $this->actingAs($this->taruna);
    $this->get('/taruna/course-learning-page')->assertOk();
    $this->get('/taruna/taruna-schedule-page')->assertOk();
    $this->get('/taruna/taruna-grade-report-page')->assertOk();
});

test('dosen can access dosen panel but not admin or taruna panel', function () {
    $this->actingAs($this->dosen);

    $this->get('/dosen')->assertOk();
    $this->get('/admin')->assertForbidden();
    $this->get('/taruna')->assertForbidden();
});

test('taruna can access taruna panel but not admin or dosen panel', function () {
    $this->actingAs($this->taruna);

    $this->get('/taruna')->assertOk();
    $this->get('/admin')->assertForbidden();
    $this->get('/dosen')->assertForbidden();
});

test('user getPanelUrl redirects correctly by role', function () {
    expect($this->admin->getPanelUrl())->toBe('/admin')
        ->and($this->akademik->getPanelUrl())->toBe('/admin')
        ->and($this->dosen->getPanelUrl())->toBe('/dosen')
        ->and($this->taruna->getPanelUrl())->toBe('/taruna');
});

test('landing page and all filament panels render light and dark brand logos and favicons', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('images/logo2-light.png')
        ->assertSee('images/logo2-dark.png')
        ->assertSee('images/logo2-light-fav.png')
        ->assertSee('images/logo2-dark-fav.png')
        ->assertSee('images/landing/hero-campus.png')
        ->assertSee('images/landing/hero-cadet.png');

    auth()->logout();

    foreach (['/admin/login', '/dosen/login', '/taruna/login'] as $loginUrl) {
        $this->get($loginUrl)
            ->assertOk()
            ->assertSee('images/logo2-light.png')
            ->assertSee('images/logo2-dark.png')
            ->assertSee('images/logo2-light-fav.png')
            ->assertSee('images/logo2-dark-fav.png');
    }
});
