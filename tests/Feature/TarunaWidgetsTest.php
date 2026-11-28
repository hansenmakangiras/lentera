<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\CohortStatus;
use App\Enums\FacilityType;
use App\Enums\SessionType;
use App\Enums\UserRole;
use App\Filament\Taruna\Pages\CourseLearningPage;
use App\Filament\Taruna\Pages\TarunaGradeReportPage;
use App\Filament\Taruna\Pages\TarunaSchedulePage;
use App\Filament\Taruna\Widgets\TarunaActiveCoursesWidget;
use App\Filament\Taruna\Widgets\TarunaNextScheduleWidget;
use App\Filament\Taruna\Widgets\TarunaStatsOverviewWidget;
use App\Models\Cohort;
use App\Models\Course;
use App\Models\CourseGrade;
use App\Models\Facility;
use App\Models\SubTopic;
use App\Models\Topic;
use App\Models\TrainingProgram;
use App\Models\TrainingSchedule;
use App\Models\User;
use Carbon\CarbonImmutable;

use function Pest\Livewire\livewire;

beforeEach(function (): void {
    $this->dosen = User::factory()->create(['name' => 'Capt. Dosen Pelaut']);
    $this->dosen->assignRole(UserRole::Dosen->value);

    $this->taruna = User::factory()->create([
        'name' => 'Taruna Bahari Jaya',
        'identity_number' => 'NIT-882201',
    ]);
    $this->taruna->assignRole(UserRole::Taruna->value);

    $this->program = TrainingProgram::query()->create([
        'code' => 'BST',
        'name' => 'Basic Safety Training',
        'standard_days' => 8,
        'is_active' => true,
    ]);

    $this->cohort = Cohort::query()->create([
        'training_program_id' => $this->program->id,
        'code' => 'BST-LENTERA-01',
        'name' => 'Angkatan BST I 2026',
        'tanggal_mulai' => '2026-12-01',
        'tanggal_selesai' => '2026-12-10',
        'status' => CohortStatus::Berjalan,
    ]);
    $this->cohort->tarunas()->attach($this->taruna->id, ['enrolled_at' => now(), 'status' => 'active']);

    $this->facility = Facility::query()->create([
        'code' => 'SIM-NAV-01',
        'name' => 'Simulator Navigasi Bridge',
        'type' => FacilityType::FullMissionBridgeSimulator,
        'capacity' => 20,
        'is_active' => true,
    ]);

    $this->course = Course::query()->create([
        'training_program_id' => $this->program->id,
        'code' => 'BST-01',
        'title' => 'Personal Survival Techniques',
        'passing_grade' => 70.00,
        'bobot_teori_kuis' => 30,
        'bobot_praktik' => 30,
        'bobot_ujian_akhir' => 40,
    ]);
    $this->course->lecturers()->attach($this->dosen->id);

    $this->topic = Topic::query()->create([
        'course_id' => $this->course->id,
        'code' => 'T1',
        'title' => 'Keselamatan di Kapal',
        'sort_order' => 1,
    ]);

    $this->subTopic = SubTopic::query()->create([
        'topic_id' => $this->topic->id,
        'code' => 'ST1.1',
        'title' => 'Prosedur Evakuasi Sekoci',
        'sort_order' => 1,
        'has_mandatory_practice' => true,
    ]);
});

test('taruna widgets render overview stats, next schedules, and active courses correctly', function (): void {
    $nowWita = CarbonImmutable::now('Asia/Makassar');

    $schedule = TrainingSchedule::query()->create([
        'cohort_id' => $this->cohort->id,
        'course_id' => $this->course->id,
        'sub_topic_id' => $this->subTopic->id,
        'facility_id' => $this->facility->id,
        'dosen_id' => $this->dosen->id,
        'session_type' => SessionType::Praktik,
        'waktu_mulai' => $nowWita->addDay()->setTime(8, 0),
        'waktu_selesai' => $nowWita->addDay()->setTime(11, 0),
        'unlock_at' => $nowWita->addDay()->setTime(8, 0),
    ]);

    CourseGrade::query()->create([
        'cohort_id' => $this->cohort->id,
        'course_id' => $this->course->id,
        'user_id' => $this->taruna->id,
        'teori_kuis_score' => '85.00',
        'praktik_score' => '90.00',
        'ujian_akhir_score' => '88.00',
        'final_score' => '87.70',
        'is_passed' => true,
    ]);

    $this->actingAs($this->taruna);

    livewire(TarunaStatsOverviewWidget::class)
        ->assertSuccessful();

    livewire(TarunaNextScheduleWidget::class)
        ->assertSuccessful()
        ->call('loadTable')
        ->assertCanSeeTableRecords([$schedule]);

    livewire(TarunaActiveCoursesWidget::class)
        ->assertSuccessful()
        ->call('loadTable')
        ->assertCanSeeTableRecords([$this->course]);
});

test('course learning page mounts with selected course and navigation badges resolve properly', function (): void {
    $nowWita = CarbonImmutable::now('Asia/Makassar');

    TrainingSchedule::query()->create([
        'cohort_id' => $this->cohort->id,
        'course_id' => $this->course->id,
        'sub_topic_id' => $this->subTopic->id,
        'facility_id' => $this->facility->id,
        'dosen_id' => $this->dosen->id,
        'session_type' => SessionType::Teori,
        'waktu_mulai' => $nowWita->addHours(3),
        'waktu_selesai' => $nowWita->addHours(5),
        'unlock_at' => $nowWita,
        'is_override_unlocked' => true,
    ]);

    CourseGrade::query()->create([
        'cohort_id' => $this->cohort->id,
        'course_id' => $this->course->id,
        'user_id' => $this->taruna->id,
        'teori_kuis_score' => '80.00',
        'praktik_score' => '80.00',
        'ujian_akhir_score' => '80.00',
        'final_score' => '80.00',
        'is_passed' => true,
    ]);

    $this->actingAs($this->taruna);

    // Test CourseLearningPage Livewire mount with parameters
    livewire(CourseLearningPage::class, [
        'selectedCohortId' => $this->cohort->id,
        'selectedCourseId' => $this->course->id,
    ])
        ->assertSuccessful()
        ->assertSet('selectedCohortId', $this->cohort->id)
        ->assertSet('selectedCourseId', $this->course->id);

    // Test navigation badges
    expect(TarunaSchedulePage::getNavigationBadge())->toBe('1')
        ->and(TarunaSchedulePage::getNavigationBadgeColor())->toBe('info')
        ->and(CourseLearningPage::getNavigationBadge())->toBe('1 Modul')
        ->and(CourseLearningPage::getNavigationBadgeColor())->toBe('primary')
        ->and(TarunaGradeReportPage::getNavigationBadge())->toBe('1')
        ->and(TarunaGradeReportPage::getNavigationBadgeColor())->toBe('gray');
});
