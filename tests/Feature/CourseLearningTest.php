<?php

declare(strict_types=1);

use App\Enums\CohortStatus;
use App\Enums\GradingStatus;
use App\Enums\QuestionType;
use App\Enums\UserRole;
use App\Filament\Taruna\Pages\CourseLearningPage;
use App\Filament\Taruna\Pages\TarunaGradeReportPage;
use App\Models\Cohort;
use App\Models\Course;
use App\Models\CourseGrade;
use App\Models\FinalExam;
use App\Models\FinalExamAttempt;
use App\Models\FinalExamQuestion;
use App\Models\LearningMaterial;
use App\Models\PracticeSubmission;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizQuestion;
use App\Models\SubTopic;
use App\Models\SubTopicProgress;
use App\Models\Topic;
use App\Models\TrainingProgram;
use App\Models\TrainingSchedule;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

use function Pest\Livewire\livewire;

beforeEach(function () {
    $this->program = TrainingProgram::query()->create([
        'code' => 'BST',
        'name' => 'Basic Safety Training',
        'standard_days' => 9,
        'is_active' => true,
    ]);

    $this->otherProgram = TrainingProgram::query()->create([
        'code' => 'AFF',
        'name' => 'Advanced Fire Fighting',
        'standard_days' => 5,
        'is_active' => true,
    ]);

    $this->cohort = Cohort::query()->create([
        'training_program_id' => $this->program->id,
        'code' => 'BST-LRN-01',
        'name' => 'BST Angkatan Learning',
        'tanggal_mulai' => '2026-12-01',
        'tanggal_selesai' => '2026-12-09',
        'status' => CohortStatus::Berjalan,
    ]);

    $this->course = Course::query()->create([
        'training_program_id' => $this->program->id,
        'code' => 'BST-01',
        'title' => 'Personal Survival Techniques',
        'bobot_teori_kuis' => 25,
        'bobot_praktik' => 35,
        'bobot_ujian_akhir' => 40,
        'passing_grade' => 75.00,
    ]);

    $this->otherCourse = Course::query()->create([
        'training_program_id' => $this->otherProgram->id,
        'code' => 'AFF-01',
        'title' => 'Fire Prevention',
    ]);

    $this->topic = Topic::query()->create([
        'course_id' => $this->course->id,
        'code' => 'BAB-1',
        'title' => 'Bab I: Keselamatan',
        'sort_order' => 1,
    ]);

    $this->otherTopic = Topic::query()->create([
        'course_id' => $this->otherCourse->id,
        'code' => 'AFF-BAB-1',
        'title' => 'Bab I: Pemadaman',
        'sort_order' => 1,
    ]);

    $this->subTopic1 = SubTopic::query()->create([
        'topic_id' => $this->topic->id,
        'code' => '1.1',
        'title' => 'Teori Saja',
        'sort_order' => 1,
        'has_mandatory_practice' => false,
    ]);

    $this->subTopic2 = SubTopic::query()->create([
        'topic_id' => $this->topic->id,
        'code' => '1.2',
        'title' => 'Praktik dan Kuis',
        'sort_order' => 2,
        'has_mandatory_practice' => true,
    ]);

    $this->otherSubTopic = SubTopic::query()->create([
        'topic_id' => $this->otherTopic->id,
        'code' => '2.1',
        'title' => 'SubTopik Program Lain',
        'sort_order' => 1,
        'has_mandatory_practice' => false,
    ]);

    LearningMaterial::query()->create([
        'sub_topic_id' => $this->subTopic1->id,
        'title' => 'Materi 1.1',
        'structured_content' => 'Isi materi teori 1.1',
        'is_published' => true,
    ]);

    $this->dosen = User::factory()->create();
    $this->dosen->assignRole(UserRole::Dosen->value);
    $this->course->lecturers()->attach($this->dosen->id);

    $this->otherDosen = User::factory()->create();
    $this->otherDosen->assignRole(UserRole::Dosen->value);

    $this->taruna = User::factory()->create(['identity_number' => '2026.LRN.001']);
    $this->taruna->assignRole(UserRole::Taruna->value);
    $this->cohort->tarunas()->attach($this->taruna->id, ['enrolled_at' => now(), 'status' => 'active']);

    $this->otherTaruna = User::factory()->create(['identity_number' => '2026.LRN.002']);
    $this->otherTaruna->assignRole(UserRole::Taruna->value);
});

it('prevents lock bypass on practice, quiz, and final exam submissions', function () {
    $quiz = Quiz::query()->create([
        'course_id' => $this->course->id,
        'sub_topic_id' => $this->subTopic2->id,
        'title' => 'Kuis 1.2',
        'passing_grade' => 70.0,
        'is_published' => true,
    ]);

    $question = QuizQuestion::query()->create([
        'quiz_id' => $quiz->id,
        'question_text' => 'Pilih A?',
        'question_type' => QuestionType::MultipleChoice,
        'options' => ['A' => 'Benar', 'B' => 'Salah'],
        'correct_option' => 'A',
        'max_score' => 100.0,
    ]);

    $exam = FinalExam::query()->create([
        'course_id' => $this->course->id,
        'title' => 'UAS BST',
        'passing_grade' => 70.0,
        'pg_weight' => 100,
        'essay_weight' => 0,
        'practice_weight' => 0,
        'has_practice_component' => false,
        'is_published' => true,
    ]);

    $examQuestion = FinalExamQuestion::query()->create([
        'final_exam_id' => $exam->id,
        'question_text' => 'Soal UAS?',
        'question_type' => QuestionType::MultipleChoice,
        'options' => ['A' => 'Ya', 'B' => 'Tidak'],
        'correct_option' => 'A',
        'max_score' => 100.0,
    ]);

    // SubTopic 2 and FinalExam have NO open schedule (locked)
    Storage::fake('local');
    $this->actingAs($this->taruna);

    livewire(CourseLearningPage::class)
        ->set('selectedSubTopicId', $this->subTopic2->id)
        ->set('practiceFile', UploadedFile::fake()->create('laporan.pdf', 100, 'application/pdf'))
        ->call('submitPractice')
        ->assertNotified('Akses Ditolak')
        ->set("quizMcAnswers.{$question->id}", 'A')
        ->call('submitQuiz')
        ->assertNotified('Akses Ditolak')
        ->call('openFinalExam')
        ->assertSet('isTakingFinalExam', false)
        ->assertNotified('Ujian Akhir Belum Terbuka')
        ->set("examMcAnswers.{$examQuestion->id}", 'A')
        ->call('submitFinalExam')
        ->assertNotified('Akses Ujian Akhir Ditolak');

    expect(PracticeSubmission::query()->count())->toBe(0)
        ->and(QuizAttempt::query()->count())->toBe(0)
        ->and(FinalExamAttempt::query()->count())->toBe(0);
});

it('prevents cross-program IDOR when selecting course or sub-topic', function () {
    $this->actingAs($this->taruna);

    livewire(CourseLearningPage::class)
        ->set('selectedCourseId', $this->otherCourse->id)
        ->assertSet('selectedCourseId', $this->course->id)
        ->call('selectSubTopic', $this->otherSubTopic->id)
        ->assertNotified('Akses Ditolak')
        ->assertSet('selectedSubTopicId', $this->subTopic1->id);
});

it('allows theory-only sub-topic completion and unlocks next scheduled sub-topic', function () {
    $now = CarbonImmutable::now('Asia/Makassar');

    TrainingSchedule::query()->create([
        'cohort_id' => $this->cohort->id,
        'course_id' => $this->course->id,
        'sub_topic_id' => $this->subTopic1->id,
        'waktu_mulai' => $now->subHours(2),
        'waktu_selesai' => $now->addHours(1),
        'unlock_at' => $now->subHours(2),
    ]);

    TrainingSchedule::query()->create([
        'cohort_id' => $this->cohort->id,
        'course_id' => $this->course->id,
        'sub_topic_id' => $this->subTopic2->id,
        'waktu_mulai' => $now->subHour(),
        'waktu_selesai' => $now->addHours(2),
        'unlock_at' => $now->subHour(),
    ]);

    $this->actingAs($this->taruna);

    $component = livewire(CourseLearningPage::class)
        ->call('markSubTopicCompleted')
        ->assertNotified('Materi Selesai Dipelajari');

    $progress = SubTopicProgress::query()
        ->where('cohort_id', $this->cohort->id)
        ->where('sub_topic_id', $this->subTopic1->id)
        ->where('user_id', $this->taruna->id)
        ->first();

    expect($progress)->not->toBeNull()
        ->and($progress->completed_at)->not->toBeNull();

    $statuses = $component->instance()->subTopicStatuses;
    $st2 = $statuses->firstWhere('sub_topic.id', $this->subTopic2->id);
    expect($st2['is_accessible'])->toBeTrue();
});

it('enforces max_attempts and duration_minutes on quiz submission', function () {
    $now = CarbonImmutable::now('Asia/Makassar');

    TrainingSchedule::query()->create([
        'cohort_id' => $this->cohort->id,
        'course_id' => $this->course->id,
        'sub_topic_id' => $this->subTopic1->id,
        'waktu_mulai' => $now->subHour(),
        'waktu_selesai' => $now->addHours(2),
        'unlock_at' => $now->subHour(),
    ]);

    $quiz = Quiz::query()->create([
        'course_id' => $this->course->id,
        'sub_topic_id' => $this->subTopic1->id,
        'title' => 'Kuis Terbatas',
        'passing_grade' => 70.0,
        'duration_minutes' => 15,
        'max_attempts' => 1,
        'is_published' => true,
    ]);

    $question = QuizQuestion::query()->create([
        'quiz_id' => $quiz->id,
        'question_text' => 'Jawaban benar?',
        'question_type' => QuestionType::MultipleChoice,
        'options' => ['A' => 'Benar', 'B' => 'Salah'],
        'correct_option' => 'A',
        'max_score' => 100.0,
    ]);

    $this->actingAs($this->taruna);

    // 1. Expired duration should reject, wipe answers, and reset timer
    livewire(CourseLearningPage::class)
        ->set('quizStartedAt', $now->subMinutes(20)->toIso8601String())
        ->set("quizMcAnswers.{$question->id}", 'B')
        ->call('submitQuiz')
        ->assertNotified('Waktu Pengerjaan Kuis Habis')
        ->assertSet('quizMcAnswers', [])
        ->assertSet('quizStartedAt', null);

    expect(QuizAttempt::query()->count())->toBe(0);

    // 2. First attempt failing (selecting B) succeeds and records attempt #1
    livewire(CourseLearningPage::class)
        ->set('quizStartedAt', $now->subMinutes(5)->toIso8601String())
        ->set("quizMcAnswers.{$question->id}", 'B')
        ->call('submitQuiz')
        ->assertNotified('Kuis Selesai — Belum Memenuhi Passing Grade');

    expect(QuizAttempt::query()->count())->toBe(1);

    // 3. Second attempt blocked by max_attempts = 1
    livewire(CourseLearningPage::class)
        ->set('quizStartedAt', $now->toIso8601String())
        ->set("quizMcAnswers.{$question->id}", 'A')
        ->call('submitQuiz')
        ->assertNotified('Batas Percobaan Kuis Tercapai');

    expect(QuizAttempt::query()->count())->toBe(1);
});

it('clears completed_at on practice resubmission and supports multi-cohort switching', function () {
    $now = CarbonImmutable::now('Asia/Makassar');

    TrainingSchedule::query()->create([
        'cohort_id' => $this->cohort->id,
        'course_id' => $this->course->id,
        'sub_topic_id' => $this->subTopic2->id,
        'waktu_mulai' => $now->subHour(),
        'waktu_selesai' => $now->addHours(2),
        'unlock_at' => $now->subHour(),
        'is_override_unlocked' => true,
    ]);

    SubTopicProgress::query()->create([
        'cohort_id' => $this->cohort->id,
        'sub_topic_id' => $this->subTopic2->id,
        'user_id' => $this->taruna->id,
        'opened_at' => $now->subHours(2),
        'completed_at' => $now->subHour(),
    ]);

    $secondCohort = Cohort::query()->create([
        'training_program_id' => $this->otherProgram->id,
        'code' => 'AFF-LRN-02',
        'name' => 'AFF Angkatan Kedua',
        'tanggal_mulai' => '2026-12-10',
        'tanggal_selesai' => '2026-12-15',
        'status' => CohortStatus::Berjalan,
    ]);
    $secondCohort->tarunas()->attach($this->taruna->id, ['enrolled_at' => now(), 'status' => 'active']);

    Storage::fake('local');
    $this->actingAs($this->taruna);

    livewire(CourseLearningPage::class)
        ->set('selectedCohortId', $this->cohort->id)
        ->set('selectedSubTopicId', $this->subTopic2->id)
        ->set('practiceFile', UploadedFile::fake()->create('revisi-praktik.pdf', 100, 'application/pdf'))
        ->call('submitPractice')
        ->assertNotified('Laporan Praktik Berhasil Dikirim')
        ->set('selectedCohortId', $secondCohort->id)
        ->assertSet('selectedCourseId', $this->otherCourse->id);

    $progress = SubTopicProgress::query()
        ->where('cohort_id', $this->cohort->id)
        ->where('sub_topic_id', $this->subTopic2->id)
        ->where('user_id', $this->taruna->id)
        ->first();

    $submission = PracticeSubmission::query()
        ->where('cohort_id', $this->cohort->id)
        ->where('sub_topic_id', $this->subTopic2->id)
        ->where('user_id', $this->taruna->id)
        ->first();

    expect($progress->completed_at)->toBeNull()
        ->and($submission)->not->toBeNull()
        ->and($submission->training_schedule_id)->not->toBeNull();
});

it('protects practice and final exam downloads by ownership and role', function () {
    Storage::fake('local');
    Storage::disk('local')->put('practices/taruna/file.pdf', 'pdf-content');
    Storage::disk('local')->put('exams/taruna/exam.pdf', 'exam-content');

    $practice = PracticeSubmission::query()->create([
        'cohort_id' => $this->cohort->id,
        'sub_topic_id' => $this->subTopic2->id,
        'user_id' => $this->taruna->id,
        'file_path' => 'practices/taruna/file.pdf',
        'original_filename' => 'laporan-praktik.pdf',
        'submitted_at' => now(),
    ]);

    $exam = FinalExam::query()->create([
        'course_id' => $this->course->id,
        'title' => 'UAS Protected',
        'passing_grade' => 70.0,
        'pg_weight' => 40,
        'essay_weight' => 30,
        'practice_weight' => 30,
        'has_practice_component' => true,
        'is_published' => true,
    ]);

    $examAttempt = FinalExamAttempt::query()->create([
        'final_exam_id' => $exam->id,
        'cohort_id' => $this->cohort->id,
        'user_id' => $this->taruna->id,
        'practice_file_path' => 'exams/taruna/exam.pdf',
        'practice_original_filename' => 'ujian-praktik.pdf',
        'grading_status' => GradingStatus::PendingReview,
        'started_at' => now()->subHour(),
        'submitted_at' => now(),
    ]);

    $admin = User::factory()->create();
    $admin->assignRole(UserRole::Superadmin->value);

    // Guest redirected to login
    auth()->logout();
    $this->get(route('submission.practice.download', $practice))->assertRedirect(route('filament.taruna.auth.login'));
    $this->get(route('submission.final-exam.download', $examAttempt))->assertRedirect(route('filament.taruna.auth.login'));

    // Unrelated taruna & unassigned dosen get 403
    $this->actingAs($this->otherTaruna)
        ->get(route('submission.practice.download', $practice))->assertForbidden();
    $this->actingAs($this->otherTaruna)
        ->get(route('submission.final-exam.download', $examAttempt))->assertForbidden();

    $this->actingAs($this->otherDosen)
        ->get(route('submission.practice.download', $practice))->assertForbidden();
    $this->actingAs($this->otherDosen)
        ->get(route('submission.final-exam.download', $examAttempt))->assertForbidden();

    // Owner Taruna, assigned Dosen, and Admin get 200 download
    foreach ([$this->taruna, $this->dosen, $admin] as $authorizedUser) {
        $this->actingAs($authorizedUser)
            ->get(route('submission.practice.download', $practice))
            ->assertOk()
            ->assertDownload('laporan-praktik.pdf');

        $this->actingAs($authorizedUser)
            ->get(route('submission.final-exam.download', $examAttempt))
            ->assertOk()
            ->assertDownload('ujian-praktik.pdf');
    }
});

it('displays dynamic course weights and passing grade on taruna grade report page', function () {
    CourseGrade::query()->create([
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

    $this->actingAs($this->taruna);

    livewire(TarunaGradeReportPage::class)
        ->assertOk()
        ->assertSee('25%')
        ->assertSee('35%')
        ->assertSee('40%')
        ->assertSee('75.00');
});

it('allows lecturer assigned to training schedule or grader to download practice submission', function () {
    Storage::fake('local');
    Storage::disk('local')->put('practices/taruna/schedule_dosen_test.pdf', 'dummy practice content');

    $scheduleDosen = User::factory()->create();
    $scheduleDosen->assignRole(UserRole::Dosen->value);

    $schedule = TrainingSchedule::query()->create([
        'cohort_id' => $this->cohort->id,
        'course_id' => $this->course->id,
        'sub_topic_id' => $this->subTopic2->id,
        'dosen_id' => $scheduleDosen->id,
        'waktu_mulai' => now()->subHours(2),
        'waktu_selesai' => now()->addHours(2),
        'unlock_at' => now()->subHours(2),
        'is_override_unlocked' => false,
    ]);

    $practice = PracticeSubmission::query()->create([
        'cohort_id' => $this->cohort->id,
        'sub_topic_id' => $this->subTopic2->id,
        'user_id' => $this->taruna->id,
        'training_schedule_id' => $schedule->id,
        'file_path' => 'practices/taruna/schedule_dosen_test.pdf',
        'original_filename' => 'laporan-jadwal.pdf',
        'submitted_at' => now(),
    ]);

    $this->actingAs($scheduleDosen)
        ->get(route('submission.practice.download', $practice))
        ->assertOk()
        ->assertDownload('laporan-jadwal.pdf');
});

it('resets final exam state when final exam duration has elapsed', function () {
    $now = CarbonImmutable::now('Asia/Makassar');

    $finalExam = FinalExam::query()->create([
        'course_id' => $this->course->id,
        'title' => 'UAS Durasi 60 Menit',
        'passing_grade' => 70.0,
        'duration_minutes' => 60,
        'pg_weight' => 100,
        'essay_weight' => 0,
        'practice_weight' => 0,
        'has_practice_component' => false,
        'is_published' => true,
    ]);

    FinalExamQuestion::query()->create([
        'final_exam_id' => $finalExam->id,
        'question_text' => 'Soal Final 1',
        'question_type' => QuestionType::MultipleChoice,
        'options' => ['A' => 'A', 'B' => 'B'],
        'correct_option' => 'A',
        'max_score' => 100.0,
    ]);

    // Schedule Ujian Akhir
    TrainingSchedule::query()->create([
        'cohort_id' => $this->cohort->id,
        'course_id' => $this->course->id,
        'session_type' => App\Enums\SessionType::UjianAkhir,
        'waktu_mulai' => $now->subHours(2),
        'waktu_selesai' => $now->addHours(2),
        'unlock_at' => $now->subHours(2),
        'is_override_unlocked' => true,
    ]);

    $this->actingAs($this->taruna);

    // Taruna started exam 75 minutes ago (exceeded 60 min duration)
    $expiredStart = $now->subMinutes(75)->toIso8601String();

    livewire(CourseLearningPage::class)
        ->set('isTakingFinalExam', true)
        ->set('examStartedAt', $expiredStart)
        ->call('submitFinalExam')
        ->assertNotified('Waktu Ujian Akhir Habis')
        ->assertSet('isTakingFinalExam', false)
        ->assertSet('examStartedAt', null);

    // No attempt should have been saved
    expect(FinalExamAttempt::where('final_exam_id', $finalExam->id)->where('user_id', $this->taruna->id)->count())->toBe(0);
});
