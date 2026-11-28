<?php

declare(strict_types=1);

use App\Enums\CohortStatus;
use App\Enums\FacilityType;
use App\Enums\GradingStatus;
use App\Enums\MaterialType;
use App\Enums\SessionType;
use App\Enums\UserRole;
use App\Filament\Admin\Pages\RekapNilaiPage;
use App\Filament\Dosen\Pages\DosenRekapNilaiPage;
use App\Filament\Dosen\Resources\DosenFinalExams\Pages\CreateDosenFinalExam;
use App\Filament\Dosen\Resources\DosenLearningMaterials\Pages\CreateDosenLearningMaterial;
use App\Filament\Dosen\Resources\DosenQuizzes\Pages\CreateDosenQuiz;
use App\Filament\Dosen\Resources\FinalExamGradings\Pages\ListFinalExamGradings;
use App\Filament\Dosen\Resources\PracticeGradings\Pages\ListPracticeGradings;
use App\Filament\Resources\Cohorts\Pages\CreateCohort;
use App\Filament\Resources\Courses\Pages\CreateCourse;
use App\Filament\Resources\Courses\Pages\EditCourse;
use App\Filament\Resources\Courses\RelationManagers\TopicsRelationManager;
use App\Filament\Resources\FinalExams\Pages\CreateFinalExam;
use App\Filament\Resources\SubTopics\Pages\CreateSubTopic;
use App\Filament\Resources\TrainingSchedules\Pages\CreateTrainingSchedule;
use App\Models\Cohort;
use App\Models\Course;
use App\Models\CourseGrade;
use App\Models\Facility;
use App\Models\FinalExam;
use App\Models\FinalExamAttempt;
use App\Models\Holiday;
use App\Models\LearningMaterial;
use App\Models\PracticeSubmission;
use App\Models\Quiz;
use App\Models\SubTopic;
use App\Models\SubTopicProgress;
use App\Models\Topic;
use App\Models\TrainingProgram;
use App\Models\TrainingSchedule;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;

use function Pest\Livewire\livewire;

beforeEach(function () {
    $this->admin = User::factory()->create();
    $this->admin->assignRole(UserRole::Superadmin->value);

    $this->dosen = User::factory()->create();
    $this->dosen->assignRole(UserRole::Dosen->value);

    $this->otherDosen = User::factory()->create();
    $this->otherDosen->assignRole(UserRole::Dosen->value);

    $this->taruna = User::factory()->create(['identity_number' => '2026.CORE.001']);
    $this->taruna->assignRole(UserRole::Taruna->value);

    $this->program = TrainingProgram::query()->create([
        'code' => 'BST',
        'name' => 'Basic Safety Training',
        'standard_days' => 9,
        'is_active' => true,
    ]);

    $this->course = Course::query()->create([
        'training_program_id' => $this->program->id,
        'code' => 'BST-01',
        'title' => 'Personal Survival Techniques',
        'passing_grade' => 75.00,
    ]);
    $this->course->lecturers()->attach($this->dosen->id);

    $this->unassignedCourse = Course::query()->create([
        'training_program_id' => $this->program->id,
        'code' => 'BST-02',
        'title' => 'Elementary First Aid',
    ]);
    $this->unassignedCourse->lecturers()->attach($this->otherDosen->id);

    $this->topic = Topic::query()->create([
        'course_id' => $this->course->id,
        'code' => 'BAB-1',
        'title' => 'Bab I: Dasar Keselamatan',
        'sort_order' => 1,
    ]);

    $this->unassignedTopic = Topic::query()->create([
        'course_id' => $this->unassignedCourse->id,
        'code' => 'BAB-9',
        'title' => 'Bab IX: P3K',
        'sort_order' => 1,
    ]);

    $this->subTopic = SubTopic::query()->create([
        'topic_id' => $this->topic->id,
        'code' => '1.1',
        'title' => 'SubTopik 1.1',
        'sort_order' => 1,
        'has_mandatory_practice' => true,
    ]);

    $this->unassignedSubTopic = SubTopic::query()->create([
        'topic_id' => $this->unassignedTopic->id,
        'code' => '9.1',
        'title' => 'SubTopik 9.1',
        'sort_order' => 1,
    ]);

    $this->cohort = Cohort::query()->create([
        'training_program_id' => $this->program->id,
        'code' => 'BST-CORE-01',
        'name' => 'BST Angkatan Core Test',
        'tanggal_mulai' => '2026-12-01',
        'tanggal_selesai' => '2026-12-10',
        'status' => CohortStatus::Berjalan,
    ]);
});

it('validates course weights sum to 100 and cohort date ordering', function () {
    $this->actingAs($this->admin);
    Filament::setCurrentPanel('admin');

    livewire(CreateCourse::class)
        ->fillForm([
            'training_program_id' => $this->program->id,
            'code' => 'BST-99',
            'title' => 'Bobot Tidak Valid',
            'jp' => 10,
            'passing_grade' => 70.00,
            'bobot_teori_kuis' => 30,
            'bobot_praktik' => 30,
            'bobot_ujian_akhir' => 30,
        ])
        ->call('create')
        ->assertHasFormErrors(['bobot_ujian_akhir']);

    livewire(CreateCohort::class)
        ->fillForm([
            'training_program_id' => $this->program->id,
            'code' => 'BST-DATE-ERR',
            'name' => 'Angkatan Tanggal Terbalik',
            'tanggal_mulai' => '2026-12-10',
            'tanggal_selesai' => '2026-12-05',
            'status' => CohortStatus::Terjadwal->value,
        ])
        ->call('create')
        ->assertHasFormErrors(['tanggal_selesai']);
});

it('validates training schedule conflicts, sunday, holiday, inactive facility, and topic ownership', function () {
    $facility = Facility::query()->create([
        'code' => 'RKL-01',
        'name' => 'Ruang Kelas 01',
        'type' => FacilityType::RuangKelas,
        'capacity' => 30,
        'is_active' => true,
    ]);

    $inactiveFacility = Facility::query()->create([
        'code' => 'RKL-OFF',
        'name' => 'Ruang Nonaktif',
        'type' => FacilityType::RuangKelas,
        'capacity' => 20,
        'is_active' => false,
    ]);

    Holiday::query()->create([
        'date' => '2026-12-25',
        'name' => 'Hari Natal',
        'is_national_holiday' => true,
    ]);

    TrainingSchedule::query()->create([
        'cohort_id' => $this->cohort->id,
        'course_id' => $this->course->id,
        'dosen_id' => $this->dosen->id,
        'facility_id' => $facility->id,
        'waktu_mulai' => '2026-12-07 08:00:00',
        'waktu_selesai' => '2026-12-07 10:00:00',
        'unlock_at' => '2026-12-07 08:00:00',
    ]);

    $this->actingAs($this->admin);
    Filament::setCurrentPanel('admin');

    // 1. Mismatched topic_id belonging to another course
    livewire(CreateTrainingSchedule::class)
        ->fillForm([
            'cohort_id' => $this->cohort->id,
            'course_id' => $this->course->id,
            'topic_id' => $this->unassignedTopic->id,
            'session_type' => SessionType::Teori->value,
            'waktu_mulai' => '2026-12-08 08:00:00',
            'waktu_selesai' => '2026-12-08 10:00:00',
        ])
        ->call('create')
        ->assertHasFormErrors(['topic_id']);

    // 2. Overlapping cohort / dosen / facility
    livewire(CreateTrainingSchedule::class)
        ->fillForm([
            'cohort_id' => $this->cohort->id,
            'course_id' => $this->course->id,
            'session_type' => SessionType::Teori->value,
            'facility_id' => $facility->id,
            'dosen_id' => $this->dosen->id,
            'waktu_mulai' => '2026-12-07 09:00:00',
            'waktu_selesai' => '2026-12-07 11:00:00',
        ])
        ->call('create')
        ->assertHasFormErrors(['waktu_mulai']);

    // 3. Sunday schedule (2026-12-06 is Sunday)
    livewire(CreateTrainingSchedule::class)
        ->fillForm([
            'cohort_id' => $this->cohort->id,
            'course_id' => $this->course->id,
            'session_type' => SessionType::Teori->value,
            'facility_id' => $facility->id,
            'waktu_mulai' => '2026-12-06 08:00:00',
            'waktu_selesai' => '2026-12-06 10:00:00',
        ])
        ->call('create')
        ->assertHasFormErrors(['waktu_mulai']);

    // 4. Holiday (2026-12-25 is Friday, Holiday)
    livewire(CreateTrainingSchedule::class)
        ->fillForm([
            'cohort_id' => $this->cohort->id,
            'course_id' => $this->course->id,
            'session_type' => SessionType::Teori->value,
            'facility_id' => $facility->id,
            'waktu_mulai' => '2026-12-25 08:00:00',
            'waktu_selesai' => '2026-12-25 10:00:00',
        ])
        ->call('create')
        ->assertHasFormErrors(['waktu_mulai']);

    // 5. Inactive facility rejected
    livewire(CreateTrainingSchedule::class)
        ->fillForm([
            'cohort_id' => $this->cohort->id,
            'course_id' => $this->course->id,
            'session_type' => SessionType::Teori->value,
            'facility_id' => $inactiveFacility->id,
            'waktu_mulai' => '2026-12-28 08:00:00',
            'waktu_selesai' => '2026-12-28 10:00:00',
        ])
        ->call('create')
        ->assertHasFormErrors(['facility_id']);
});

it('scopes dosen rekap nilai page to taught courses, exports excel, and blocks dosen from admin rekap', function () {
    $taughtGrade = CourseGrade::query()->create([
        'cohort_id' => $this->cohort->id,
        'course_id' => $this->course->id,
        'user_id' => $this->taruna->id,
        'teori_kuis_score' => 88,
        'praktik_score' => 85,
        'ujian_akhir_score' => 90,
        'final_score' => 87.7,
        'is_passed' => true,
        'calculated_at' => now('Asia/Makassar'),
    ]);

    $unassignedGrade = CourseGrade::query()->create([
        'cohort_id' => $this->cohort->id,
        'course_id' => $this->unassignedCourse->id,
        'user_id' => $this->taruna->id,
        'teori_kuis_score' => 70,
        'praktik_score' => 70,
        'ujian_akhir_score' => 70,
        'final_score' => 70.0,
        'is_passed' => true,
        'calculated_at' => now('Asia/Makassar'),
    ]);

    $this->actingAs($this->dosen);

    // Dosen cannot access Admin RekapNilaiPage
    $this->get('/admin/rekap-nilai-page')->assertForbidden();
    expect(RekapNilaiPage::canAccess())->toBeFalse();

    Filament::setCurrentPanel('dosen');

    livewire(DosenRekapNilaiPage::class)
        ->assertOk()
        ->loadTable()
        ->assertCanSeeTableRecords([$taughtGrade])
        ->assertCanNotSeeTableRecords([$unassignedGrade])
        ->callAction('export_excel')
        ->assertNotified('Ekspor Berhasil');
});

it('clears completed_at when dosen grades practice submission as failed and grades final exam without practice file', function () {
    SubTopicProgress::query()->create([
        'cohort_id' => $this->cohort->id,
        'sub_topic_id' => $this->subTopic->id,
        'user_id' => $this->taruna->id,
        'opened_at' => now()->subHours(2),
        'completed_at' => now()->subHour(),
    ]);

    $submission = PracticeSubmission::query()->create([
        'cohort_id' => $this->cohort->id,
        'sub_topic_id' => $this->subTopic->id,
        'user_id' => $this->taruna->id,
        'file_path' => 'practices/sample.pdf',
        'submitted_at' => now(),
    ]);

    $exam = FinalExam::query()->create([
        'course_id' => $this->course->id,
        'title' => 'UAS Praktik Opsional',
        'passing_grade' => 70.0,
        'pg_weight' => 100,
        'essay_weight' => 0,
        'practice_weight' => 0,
        'has_practice_component' => true,
        'is_published' => true,
    ]);

    $examAttempt = FinalExamAttempt::query()->create([
        'final_exam_id' => $exam->id,
        'cohort_id' => $this->cohort->id,
        'user_id' => $this->taruna->id,
        'practice_file_path' => null,
        'grading_status' => GradingStatus::PendingReview,
        'started_at' => now()->subHour(),
        'submitted_at' => now(),
    ]);

    $this->actingAs($this->dosen);
    Filament::setCurrentPanel('dosen');

    livewire(ListPracticeGradings::class)
        ->loadTable()
        ->callAction(TestAction::make('grade')->table($submission), data: [
            'score' => 60,
            'is_passed' => false,
            'evaluation_notes' => 'Perlu perbaikan prosedur.',
        ])
        ->assertHasNoActionErrors();

    $progress = SubTopicProgress::query()
        ->where('cohort_id', $this->cohort->id)
        ->where('sub_topic_id', $this->subTopic->id)
        ->where('user_id', $this->taruna->id)
        ->first();

    expect($progress->completed_at)->toBeNull()
        ->and($submission->fresh()->is_passed)->toBeFalse();

    // Grade FinalExamAttempt without practice file -> should not fail validation on practice_score
    livewire(ListFinalExamGradings::class)
        ->loadTable()
        ->callAction(TestAction::make('grade_exam')->table($examAttempt), data: [])
        ->assertHasNoActionErrors();
});

it('supports admin and dosen curriculum CRUD while enforcing lecturer ownership boundaries', function () {
    $this->actingAs($this->admin);
    Filament::setCurrentPanel('admin');

    livewire(TopicsRelationManager::class, [
        'ownerRecord' => $this->course,
        'pageClass' => EditCourse::class,
    ])->assertOk();

    livewire(CreateSubTopic::class)
        ->fillForm([
            'topic_id' => $this->topic->id,
            'code' => '1.2',
            'title' => 'SubTopik Baru Admin',
            'sort_order' => 2,
            'has_mandatory_practice' => false,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(SubTopic::query()->where('code', '1.2')->exists())->toBeTrue();

    // Admin FinalExam validation requires pg_weight + essay_weight + practice_weight = 100
    livewire(CreateFinalExam::class)
        ->fillForm([
            'course_id' => $this->course->id,
            'title' => 'UAS Bobot Salah',
            'passing_grade' => 70,
            'duration_minutes' => 90,
            'has_practice_component' => true,
            'pg_weight' => 50,
            'essay_weight' => 30,
            'practice_weight' => 10,
            'is_published' => true,
        ])
        ->call('create')
        ->assertHasFormErrors(['pg_weight']);

    // Dosen can create material, quiz, and final exam for taught course, but NOT unassigned course
    $this->actingAs($this->dosen);
    Filament::setCurrentPanel('dosen');

    livewire(CreateDosenLearningMaterial::class)
        ->fillForm([
            'sub_topic_id' => $this->unassignedSubTopic->id,
            'title' => 'Materi Ilegal',
            'material_type' => MaterialType::Teori->value,
            'sort_order' => 1,
            'is_published' => true,
            'structured_content' => 'Konten',
        ])
        ->call('create')
        ->assertHasFormErrors(['sub_topic_id']);

    livewire(CreateDosenLearningMaterial::class)
        ->fillForm([
            'sub_topic_id' => $this->subTopic->id,
            'title' => 'Materi Dosen Valid',
            'material_type' => MaterialType::Teori->value,
            'sort_order' => 1,
            'is_published' => true,
            'structured_content' => 'Konten sah mata pelajaran diampu.',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(LearningMaterial::query()->where('title', 'Materi Dosen Valid')->exists())->toBeTrue();

    livewire(CreateDosenQuiz::class)
        ->fillForm([
            'course_id' => $this->unassignedCourse->id,
            'sub_topic_id' => $this->unassignedSubTopic->id,
            'title' => 'Kuis Ilegal',
            'passing_grade' => 70,
            'duration_minutes' => 30,
            'max_attempts' => 2,
            'is_published' => true,
        ])
        ->call('create')
        ->assertHasFormErrors(['course_id']);

    livewire(CreateDosenQuiz::class)
        ->fillForm([
            'course_id' => $this->course->id,
            'topic_id' => $this->topic->id,
            'sub_topic_id' => $this->subTopic->id,
            'title' => 'Kuis Dosen Sah',
            'passing_grade' => 70,
            'duration_minutes' => 30,
            'max_attempts' => 2,
            'is_published' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Quiz::query()->where('title', 'Kuis Dosen Sah')->exists())->toBeTrue();

    livewire(CreateDosenFinalExam::class)
        ->fillForm([
            'course_id' => $this->unassignedCourse->id,
            'title' => 'UAS Ilegal',
            'passing_grade' => 70,
            'duration_minutes' => 90,
            'has_practice_component' => false,
            'pg_weight' => 70,
            'essay_weight' => 30,
            'practice_weight' => 0,
            'is_published' => true,
        ])
        ->call('create')
        ->assertHasFormErrors(['course_id']);

    livewire(CreateDosenFinalExam::class)
        ->fillForm([
            'course_id' => $this->course->id,
            'title' => 'UAS Dosen Sah',
            'passing_grade' => 70,
            'duration_minutes' => 90,
            'has_practice_component' => false,
            'pg_weight' => 70,
            'essay_weight' => 30,
            'practice_weight' => 0,
            'is_published' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(FinalExam::query()->where('title', 'UAS Dosen Sah')->exists())->toBeTrue();
});
