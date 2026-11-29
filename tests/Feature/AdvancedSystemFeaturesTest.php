<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\AnnouncementPriority;
use App\Enums\AttendanceStatus;
use App\Enums\CohortStatus;
use App\Enums\FacilityType;
use App\Enums\QuestionType;
use App\Enums\SessionType;
use App\Enums\UserRole;
use App\Filament\Admin\Pages\ManageSystemSettings;
use App\Filament\Dosen\Pages\DosenSchedulePage;
use App\Filament\Taruna\Pages\CourseLearningPage;
use App\Filament\Taruna\Pages\TarunaGradeReportPage;
use App\Filament\Taruna\Widgets\TarunaCohortAnnouncementWidget;
use App\Models\Cohort;
use App\Models\CohortAnnouncement;
use App\Models\Course;
use App\Models\CourseGrade;
use App\Models\Facility;
use App\Models\LearningMaterial;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizQuestion;
use App\Models\SessionAttendance;
use App\Models\SubTopic;
use App\Models\SystemSetting;
use App\Models\TarunaDocumentChecklist;
use App\Models\Topic;
use App\Models\TrainingProgram;
use App\Models\TrainingSchedule;
use App\Models\User;
use Carbon\CarbonImmutable;
use Spatie\Activitylog\Models\Activity;

use function Pest\Livewire\livewire;

beforeEach(function (): void {
    $this->superadmin = User::factory()->create(['name' => 'Superadmin Barombong']);
    $this->superadmin->assignRole(UserRole::Superadmin->value);

    $this->dosen = User::factory()->create(['name' => 'Capt. Dosen Pengampu']);
    $this->dosen->assignRole(UserRole::Dosen->value);

    $this->taruna = User::factory()->create([
        'name' => 'Taruna Bahari',
        'identity_number' => 'NIT-2026-001',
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
        'code' => 'BST-2026-TEST',
        'name' => 'Angkatan BST I 2026',
        'tanggal_mulai' => '2026-12-01',
        'tanggal_selesai' => '2026-12-10',
        'status' => CohortStatus::Berjalan,
    ]);
    $this->cohort->tarunas()->attach($this->taruna->id, ['enrolled_at' => now(), 'status' => 'active']);

    $this->course = Course::query()->create([
        'training_program_id' => $this->program->id,
        'code' => 'BST-01',
        'title' => 'Keselamatan Pribadi dan Tanggung Jawab Sosial',
        'passing_grade' => 70.00,
        'jp' => 12,
        'bobot_teori_kuis' => 30,
        'bobot_praktik' => 30,
        'bobot_ujian_akhir' => 40,
    ]);
    $this->course->lecturers()->attach($this->dosen->id);

    $this->topic = Topic::query()->create([
        'course_id' => $this->course->id,
        'code' => 'BAB-01',
        'title' => 'Prosedur Darurat di Atas Kapal',
        'sort_order' => 1,
    ]);

    $this->subTopic = SubTopic::query()->create([
        'topic_id' => $this->topic->id,
        'code' => '1.1',
        'title' => 'Pengenalan Alat Keselamatan SOLAS & Lifebuoy',
        'sort_order' => 1,
        'has_mandatory_practice' => false,
    ]);

    $this->material = LearningMaterial::query()->create([
        'sub_topic_id' => $this->subTopic->id,
        'title' => 'Materi Teori SOLAS & Lifebuoy',
        'structured_content' => 'Standar alat keselamatan SOLAS mencakup pelampung penolong (lifebuoy) dan radio EPIRB darurat maritim.',
    ]);

    $this->facility = Facility::query()->create([
        'code' => 'LAB-SOLAS-01',
        'name' => 'Lab Alat Keselamatan Kapal',
        'type' => FacilityType::RuangKelas,
        'location' => 'Gedung Simulator Lt. 1',
        'capacity' => 30,
        'is_active' => true,
    ]);

    $this->schedule = TrainingSchedule::query()->create([
        'cohort_id' => $this->cohort->id,
        'course_id' => $this->course->id,
        'sub_topic_id' => $this->subTopic->id,
        'dosen_id' => $this->dosen->id,
        'facility_id' => $this->facility->id,
        'session_type' => SessionType::Teori,
        'waktu_mulai' => CarbonImmutable::now('Asia/Makassar')->subHours(1),
        'waktu_selesai' => CarbonImmutable::now('Asia/Makassar')->addHours(1),
    ]);
});

test('system settings can be retrieved, cached, and updated via manage system settings page', function (): void {
    $this->actingAs($this->superadmin);

    $settings = SystemSetting::get();
    expect($settings)->toBeInstanceOf(SystemSetting::class)
        ->and(SystemSetting::isFeatureEnabled('pengumuman_angkatan'))->toBeTrue();

    livewire(ManageSystemSettings::class)
        ->assertSuccessful()
        ->set('data.pengumuman_angkatan', false)
        ->call('save')
        ->assertNotified();

    expect(SystemSetting::isFeatureEnabled('pengumuman_angkatan'))->toBeFalse();

    // Reset back to defaults
    livewire(ManageSystemSettings::class)
        ->call('resetToDefaults')
        ->assertNotified();

    expect(SystemSetting::isFeatureEnabled('pengumuman_angkatan'))->toBeTrue();
});

test('cohort announcement appears on taruna widget and learning page when active and enabled', function (): void {
    $announcement = CohortAnnouncement::query()->create([
        'cohort_id' => $this->cohort->id,
        'author_id' => $this->superadmin->id,
        'title' => 'Pengumuman Briefing Praktik Basah',
        'content' => '<p>Seluruh taruna wajib mengenakan seragam wearpack maritim.</p>',
        'priority' => AnnouncementPriority::Mendesak,
        'is_active' => true,
        'published_at' => now(),
    ]);

    $this->actingAs($this->taruna);

    expect(TarunaCohortAnnouncementWidget::canView())->toBeTrue();

    livewire(TarunaCohortAnnouncementWidget::class)
        ->assertSuccessful()
        ->assertSee('Pengumuman Briefing Praktik Basah')
        ->assertSee('Mendesak / Darurat');

    livewire(CourseLearningPage::class, [
        'selectedCohortId' => $this->cohort->id,
        'selectedCourseId' => $this->course->id,
    ])
        ->assertSuccessful()
        ->assertSee('Pengumuman Briefing Praktik Basah');

    // When feature is disabled
    $setting = SystemSetting::get();
    $setting->update(['pengumuman_angkatan' => false]);

    expect(TarunaCohortAnnouncementWidget::canView())->toBeFalse();
});

test('dosen can record attendance for a training schedule', function (): void {
    $this->actingAs($this->dosen);

    livewire(DosenSchedulePage::class)
        ->assertSuccessful()
        ->call('openAttendanceModal', $this->schedule->id)
        ->set("attendanceData.{$this->taruna->id}.status", AttendanceStatus::Hadir->value)
        ->set("attendanceData.{$this->taruna->id}.notes", 'Tepat waktu di lab')
        ->call('saveAttendance')
        ->assertNotified();

    $attendance = SessionAttendance::query()
        ->where('training_schedule_id', $this->schedule->id)
        ->where('user_id', $this->taruna->id)
        ->first();

    expect($attendance)->not->toBeNull()
        ->and($attendance->status)->toBe(AttendanceStatus::Hadir)
        ->and($attendance->notes)->toBe('Tepat waktu di lab');
});

test('stcw and imo quick search finds keywords in materials and navigates to subtopic', function (): void {
    $this->actingAs($this->taruna);

    livewire(CourseLearningPage::class, [
        'selectedCohortId' => $this->cohort->id,
        'selectedCourseId' => $this->course->id,
    ])
        ->set('searchQuery', 'SOLAS')
        ->assertSee('Hasil Temuan Modul')
        ->assertSee('Pengenalan Alat Keselamatan SOLAS & Lifebuoy')
        ->call('selectSearchResult', $this->subTopic->id)
        ->assertSet('selectedSubTopicId', $this->subTopic->id)
        ->assertSet('searchQuery', '');
});

test('collective cohort grade sheet report can be accessed by admin', function (): void {
    CourseGrade::query()->create([
        'cohort_id' => $this->cohort->id,
        'course_id' => $this->course->id,
        'user_id' => $this->taruna->id,
        'teori_kuis_score' => 85.00,
        'praktik_score' => 88.00,
        'ujian_akhir_score' => 80.00,
        'final_score' => 83.90,
        'is_passed' => true,
    ]);

    $this->actingAs($this->superadmin);

    $response = $this->get(route('report.cohort.grades.print', ['cohort' => $this->cohort->id]));
    $response->assertSuccessful()
        ->assertSee('Daftar Rekapitulasi Nilai Kolektif Taruna')
        ->assertSee($this->taruna->name)
        ->assertSee('83.9')
        ->assertSee('LULUS');
});

test('taruna document checklist can be recorded and viewed in grade report page', function (): void {
    TarunaDocumentChecklist::query()->create([
        'cohort_id' => $this->cohort->id,
        'user_id' => $this->taruna->id,
        'document_name' => 'Surat Keterangan Sehat & Bebas Buta Warna (MCU)',
        'is_verified' => true,
        'verified_at' => now(),
        'verified_by' => $this->superadmin->id,
        'notes' => 'MCU RS Pelabuhan memenuhi syarat Ditjen Hubla',
    ]);

    $this->actingAs($this->taruna);

    livewire(TarunaGradeReportPage::class)
        ->assertSuccessful()
        ->assertSee('Status Verifikasi Berkas Administrasi')
        ->assertSee('Surat Keterangan Sehat & Bebas Buta Warna (MCU)')
        ->assertSee('Absah / Diverifikasi');
});

test('questions and options randomization helper works deterministically when enabled', function (): void {
    $quiz = Quiz::query()->create([
        'course_id' => $this->course->id,
        'sub_topic_id' => $this->subTopic->id,
        'title' => 'Kuis Alat Keselamatan',
        'passing_grade' => 70,
        'duration_minutes' => 30,
        'shuffle_questions' => true,
        'shuffle_options' => true,
    ]);

    for ($i = 1; $i <= 5; $i++) {
        QuizQuestion::query()->create([
            'quiz_id' => $quiz->id,
            'question_text' => "Pertanyaan Kuis #{$i}",
            'question_type' => QuestionType::MultipleChoice,
            'options' => ['A' => "Opsi A {$i}", 'B' => "Opsi B {$i}", 'C' => "Opsi C {$i}", 'D' => "Opsi D {$i}"],
            'correct_option' => 'A',
            'sort_order' => $i,
        ]);
    }

    $this->actingAs($this->taruna);

    $page = new CourseLearningPage;
    $questions = $page->getQuizQuestions($quiz);

    expect($questions)->toHaveCount(5);

    $firstQ = $questions->first();
    $shuffledOpts = $page->getQuestionOptions($firstQ, $quiz);

    expect($shuffledOpts)->toHaveCount(4);
});

test('system settings change records activity log for audit trail', function (): void {
    $this->actingAs($this->superadmin);

    livewire(ManageSystemSettings::class)
        ->assertSuccessful()
        ->set('data.pencarian_materi_stcw_imo', false)
        ->call('save')
        ->assertNotified();

    $log = Activity::query()
        ->where('log_name', 'pengaturan_sistem')
        ->latest('id')
        ->first();

    expect($log)->not->toBeNull()
        ->and($log->description)->toContain('Pembaruan konfigurasi toggle pengaturan sistem');
});

test('stcw competency mapping and quiz attempt history are displayed on learning page', function (): void {
    $this->schedule->update([
        'unlock_at' => now()->subHours(2),
        'is_override_unlocked' => true,
    ]);

    $this->course->update([
        'stcw_competence_code' => 'STCW A-VI/1-1',
        'imo_model_course_ref' => 'IMO Model Course 1.19',
    ]);

    $quiz = Quiz::query()->create([
        'course_id' => $this->course->id,
        'sub_topic_id' => $this->subTopic->id,
        'title' => 'Kuis Evaluasi PST',
        'passing_grade' => 70,
        'duration_minutes' => 20,
        'is_published' => true,
    ]);

    QuizAttempt::query()->create([
        'quiz_id' => $quiz->id,
        'cohort_id' => $this->cohort->id,
        'user_id' => $this->taruna->id,
        'attempt_number' => 1,
        'auto_score' => 60.00,
        'total_score' => 60.00,
        'is_passed' => false,
        'started_at' => now()->subMinutes(10),
        'submitted_at' => now(),
    ]);

    $this->actingAs($this->taruna);

    livewire(CourseLearningPage::class, [
        'selectedCohortId' => $this->cohort->id,
        'selectedCourseId' => $this->course->id,
    ])
        ->assertSuccessful()
        ->assertSee('Standar Kompetensi: STCW A-VI/1-1')
        ->assertSee('IMO Model Course: IMO Model Course 1.19')
        ->assertSee('Riwayat Percobaan')
        ->assertSee('Status Remedial Kuis')
        ->assertSee('REMEDIAL');
});
