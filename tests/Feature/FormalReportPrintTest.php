<?php

declare(strict_types=1);

use App\Enums\CohortStatus;
use App\Enums\QuestionType;
use App\Enums\UserRole;
use App\Filament\Taruna\Pages\CourseLearningPage;
use App\Models\Cohort;
use App\Models\Course;
use App\Models\CourseGrade;
use App\Models\LearningMaterial;
use App\Models\Quiz;
use App\Models\QuizQuestion;
use App\Models\SubTopic;
use App\Models\Topic;
use App\Models\TrainingProgram;
use App\Models\User;

use function Pest\Livewire\livewire;

beforeEach(function (): void {
    $this->program = TrainingProgram::query()->create([
        'code' => 'BST',
        'name' => 'Basic Safety Training',
        'stcw_reference' => 'STCW Reg. VI/1',
        'imo_model_course' => '1.19',
        'standard_days' => 9,
        'is_active' => true,
    ]);

    $this->cohort = Cohort::query()->create([
        'training_program_id' => $this->program->id,
        'code' => 'BST-PRT-01',
        'name' => 'BST Angkatan Cetak A4',
        'tanggal_mulai' => '2026-12-01',
        'tanggal_selesai' => '2026-12-09',
        'status' => CohortStatus::Berjalan,
    ]);

    $this->course = Course::query()->create([
        'training_program_id' => $this->program->id,
        'code' => 'BST-01',
        'title' => 'Personal Survival Techniques',
        'jp' => 24,
        'bobot_teori_kuis' => 25,
        'bobot_praktik' => 35,
        'bobot_ujian_akhir' => 40,
        'passing_grade' => 75.00,
    ]);

    $this->topic = Topic::query()->create([
        'course_id' => $this->course->id,
        'code' => 'BAB-1',
        'title' => 'Bab I: Keselamatan Laut',
        'sort_order' => 1,
    ]);

    $this->subTopic = SubTopic::query()->create([
        'topic_id' => $this->topic->id,
        'code' => '1.1',
        'title' => 'Prosedur Evakuasi Sekoci',
        'sort_order' => 1,
        'has_mandatory_practice' => true,
    ]);

    $this->dosen = User::factory()->create(['identity_number' => '198204122008121002']);
    $this->dosen->assignRole(UserRole::Dosen->value);
    $this->course->lecturers()->attach($this->dosen->id);

    $this->otherDosen = User::factory()->create();
    $this->otherDosen->assignRole(UserRole::Dosen->value);

    $this->taruna = User::factory()->create([
        'name' => 'Ahmad Fikri Taruna',
        'identity_number' => '2026.PRT.001',
        'rank_or_unit' => 'Taruna Nautika',
    ]);
    $this->taruna->assignRole(UserRole::Taruna->value);
    $this->cohort->tarunas()->attach($this->taruna->id, ['enrolled_at' => now(), 'status' => 'active']);

    $this->otherTaruna = User::factory()->create(['identity_number' => '2026.PRT.002']);
    $this->otherTaruna->assignRole(UserRole::Taruna->value);

    $this->admin = User::factory()->create();
    $this->admin->assignRole(UserRole::Superadmin->value);

    $this->courseGrade = CourseGrade::query()->create([
        'cohort_id' => $this->cohort->id,
        'course_id' => $this->course->id,
        'user_id' => $this->taruna->id,
        'teori_kuis_score' => 80.0,
        'praktik_score' => 85.0,
        'ujian_akhir_score' => 90.0,
        'final_score' => 85.75,
        'is_passed' => true,
        'calculated_at' => now('Asia/Makassar'),
    ]);
});

it('redirects guests to login for printable assessment sheet and logbook routes', function (): void {
    auth()->logout();

    $this->get(route('report.assessment.print', $this->courseGrade))
        ->assertRedirect(route('filament.taruna.auth.login'));

    $this->get(route('report.logbook.print', $this->cohort))
        ->assertRedirect(route('filament.taruna.auth.login'));
});

it('prevents unauthorized taruna and unassigned dosen from viewing printable reports', function (): void {
    $this->actingAs($this->otherTaruna)
        ->get(route('report.assessment.print', $this->courseGrade))
        ->assertForbidden();

    $this->actingAs($this->otherTaruna)
        ->get(route('report.logbook.print', $this->cohort))
        ->assertForbidden();

    // Enrolled taruna cannot pass another taruna_id via query string
    $this->actingAs($this->taruna)
        ->get(route('report.logbook.print', ['cohort' => $this->cohort, 'taruna_id' => $this->otherTaruna->id]))
        ->assertForbidden();

    $this->actingAs($this->otherDosen)
        ->get(route('report.assessment.print', $this->courseGrade))
        ->assertForbidden();

    $this->actingAs($this->otherDosen)
        ->get(route('report.logbook.print', $this->cohort))
        ->assertForbidden();
});

it('renders assessment sheet A4 view for owner taruna, assigned dosen, and superadmin', function (): void {
    foreach ([$this->taruna, $this->dosen, $this->admin] as $authorizedUser) {
        $this->actingAs($authorizedUser)
            ->get(route('report.assessment.print', $this->courseGrade))
            ->assertOk()
            ->assertSee('Personal Survival Techniques')
            ->assertSee('Ahmad Fikri Taruna')
            ->assertSee('2026.PRT.001')
            ->assertSee('25%')
            ->assertSee('35%')
            ->assertSee('40%')
            ->assertSee('85.75')
            ->assertSee('KOMPETEN (LULUS)');
    }
});

it('renders logbook summary A4 view for enrolled taruna, assigned dosen, and superadmin', function (): void {
    foreach ([$this->taruna, $this->dosen, $this->admin] as $authorizedUser) {
        $this->actingAs($authorizedUser)
            ->get(route('report.logbook.print', ['cohort' => $this->cohort, 'taruna_id' => $this->taruna->id]))
            ->assertOk()
            ->assertSee($this->cohort->name)
            ->assertSee('Ahmad Fikri Taruna')
            ->assertSee('2026.PRT.001')
            ->assertSee('Prosedur Evakuasi Sekoci');
    }
});

it('does not leak locked sub-topic learning material, practice form, or quiz prompt in CourseLearningPage UI', function (): void {
    LearningMaterial::query()->create([
        'sub_topic_id' => $this->subTopic->id,
        'title' => 'Materi Rahasia Terkunci',
        'structured_content' => 'RAHASIA_KONTEN_TIDAK_BOLEH_TAMPIL',
        'is_published' => true,
    ]);

    $quiz = Quiz::query()->create([
        'course_id' => $this->course->id,
        'sub_topic_id' => $this->subTopic->id,
        'title' => 'Kuis Rahasia Terkunci',
        'passing_grade' => 70.0,
        'is_published' => true,
    ]);

    QuizQuestion::query()->create([
        'quiz_id' => $quiz->id,
        'question_text' => 'PERTANYAAN_RAHASIA_TERKUNCI',
        'question_type' => QuestionType::MultipleChoice,
        'options' => ['A' => 'Satu', 'B' => 'Dua'],
        'correct_option' => 'A',
        'max_score' => 100.0,
    ]);

    $this->actingAs($this->taruna);

    livewire(CourseLearningPage::class)
        ->assertOk()
        ->assertSee('Akses Modul Belum Terbuka (Terkunci Sesuai Aturan Sistem)')
        ->assertDontSee('RAHASIA_KONTEN_TIDAK_BOLEH_TAMPIL')
        ->assertDontSee('Kirim Bukti Praktik')
        ->assertDontSee('PERTANYAAN_RAHASIA_TERKUNCI');
});

it('returns 404 when admin accesses logbook print for cohort with no enrolled tarunas', function (): void {
    $emptyCohort = Cohort::query()->create([
        'training_program_id' => $this->program->id,
        'code' => 'BST-EMPTY',
        'name' => 'BST Angkatan Kosong',
        'tanggal_mulai' => '2026-12-01',
        'tanggal_selesai' => '2026-12-09',
        'status' => CohortStatus::Berjalan,
    ]);

    $this->actingAs($this->admin)
        ->get(route('report.logbook.print', ['cohort' => $emptyCohort]))
        ->assertNotFound();
});
