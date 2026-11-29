<?php

declare(strict_types=1);

namespace App\Filament\Taruna\Pages;

use App\Enums\CohortStatus;
use App\Enums\GradingStatus;
use App\Enums\QuestionType;
use App\Enums\SubTopicUnlockStatus;
use App\Models\Cohort;
use App\Models\Course;
use App\Models\FinalExam;
use App\Models\FinalExamAnswer;
use App\Models\FinalExamAttempt;
use App\Models\PracticeSubmission;
use App\Models\Quiz;
use App\Models\QuizAnswer;
use App\Models\QuizAttempt;
use App\Models\SubTopic;
use App\Models\SubTopicProgress;
use App\Models\SystemSetting;
use App\Models\TrainingSchedule;
use App\Models\User;
use App\Services\GradingService;
use App\Services\SubTopicUnlockService;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use UnitEnum;

/**
 * @property-read Collection<int, Cohort> $availableCohorts
 * @property-read Cohort|null $cohort
 * @property-read Course|null $course
 * @property-read Collection<int, Course> $availableCourses
 * @property-read Collection<int, array{
 *     sub_topic: SubTopic,
 *     status: SubTopicUnlockStatus,
 *     label: string,
 *     is_accessible: bool,
 *     is_passed: bool,
 *     unlock_at: ?CarbonImmutable,
 *     schedule: ?TrainingSchedule,
 *     practice_schedule: ?TrainingSchedule,
 *     quiz: ?Quiz,
 *     latest_quiz_attempt: ?QuizAttempt,
 *     latest_practice: ?PracticeSubmission,
 * }> $subTopicStatuses
 * @property-read SubTopic|null $selectedSubTopic
 * @property-read array{is_accessible: bool, reason: ?string, unlock_at: ?CarbonImmutable, schedule: mixed} $finalExamAccessStatus
 */
final class CourseLearningPage extends Page
{
    use WithFileUploads;

    #[Url]
    public ?int $selectedCohortId = null;

    #[Url]
    public ?int $selectedCourseId = null;

    #[Url]
    public ?int $selectedSubTopicId = null;

    #[Url]
    public string $searchQuery = '';

    public bool $isTakingFinalExam = false;

    public ?string $quizStartedAt = null;

    public ?string $examStartedAt = null;

    /**
     * @var TemporaryUploadedFile|null
     */
    public $practiceFile;

    /**
     * @var array<int, string>
     */
    public array $quizMcAnswers = [];

    /**
     * @var array<int, string>
     */
    public array $quizEssayAnswers = [];

    /**
     * @var array<int, string>
     */
    public array $examMcAnswers = [];

    /**
     * @var array<int, string>
     */
    public array $examEssayAnswers = [];

    /**
     * @var TemporaryUploadedFile|null
     */
    public $examPracticeFile;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static string|UnitEnum|null $navigationGroup = 'Pembelajaran LMS';

    protected static ?string $navigationLabel = 'Ruang Belajar Digital';

    protected static ?string $title = 'Ruang Belajar & Modul Interaktif';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.taruna.pages.course-learning-page';

    public static function getNavigationBadge(): ?string
    {
        $taruna = auth()->user();

        if (! $taruna instanceof User) {
            return null;
        }

        $cohort = $taruna->enrolledCohorts()
            ->wherePivotIn('status', ['aktif', 'active'])
            ->where('cohorts.status', '!=', CohortStatus::Dibatalkan->value)
            ->orderByDesc('cohort_user.id')
            ->first();

        if ($cohort === null) {
            return null;
        }

        $count = Course::query()
            ->where('training_program_id', $cohort->training_program_id)
            ->count();

        return $count > 0 ? "{$count} Modul" : null;
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'primary';
    }

    public function mount(SubTopicUnlockService $unlockService): void
    {
        $taruna = auth()->user();

        if (! $taruna instanceof User) {
            return;
        }

        $cohort = $this->cohort;

        if ($cohort !== null) {
            $this->selectedCohortId = $cohort->id;

            $selectedCourse = null;
            if ($this->selectedCourseId !== null) {
                $selectedCourse = Course::query()
                    ->where('training_program_id', $cohort->training_program_id)
                    ->find($this->selectedCourseId);
            }

            if ($selectedCourse !== null) {
                $this->selectedCourseId = $selectedCourse->id;
                $this->selectDefaultSubTopic($cohort, $selectedCourse, $taruna, $unlockService);
            } else {
                $this->initializeFirstCourseAndSubTopic($cohort, $taruna, $unlockService);
            }
        }
    }

    public function updatedSelectedCohortId(mixed $value): void
    {
        $taruna = auth()->user();

        if (! $taruna instanceof User) {
            return;
        }

        $cohort = $this->availableCohorts->firstWhere('id', (int) $value) ?? $this->availableCohorts->first();
        $this->selectedCohortId = $cohort?->id;
        $this->selectedCourseId = null;
        $this->selectedSubTopicId = null;
        $this->resetAssessmentState();

        if ($cohort !== null) {
            $this->initializeFirstCourseAndSubTopic($cohort, $taruna, app(SubTopicUnlockService::class));
        }
    }

    public function updatedSelectedCourseId(mixed $value): void
    {
        $taruna = auth()->user();
        $cohort = $this->cohort;

        if (! $taruna instanceof User || $cohort === null) {
            return;
        }

        $course = Course::query()
            ->where('training_program_id', $cohort->training_program_id)
            ->find((int) $value);

        $course ??= $this->availableCourses->first();

        $this->selectedCourseId = $course?->id;
        $this->selectedSubTopicId = null;
        $this->resetAssessmentState();

        if ($course !== null) {
            $this->selectDefaultSubTopic($cohort, $course, $taruna, app(SubTopicUnlockService::class));
        }
    }

    /**
     * @return Collection<int, Cohort>
     */
    public function getAvailableCohortsProperty(): Collection
    {
        $taruna = auth()->user();

        if (! $taruna instanceof User) {
            return collect();
        }

        return $taruna->enrolledCohorts()
            ->with('trainingProgram')
            ->wherePivotIn('status', ['aktif', 'active'])
            ->where('cohorts.status', '!=', CohortStatus::Dibatalkan->value)
            ->orderByDesc('cohort_user.id')
            ->get();
    }

    public function getCohortProperty(): ?Cohort
    {
        $cohorts = $this->availableCohorts;

        if ($cohorts->isEmpty()) {
            return null;
        }

        if ($this->selectedCohortId !== null) {
            $matched = $cohorts->firstWhere('id', $this->selectedCohortId);

            if ($matched !== null) {
                return $matched;
            }
        }

        return $cohorts->first();
    }

    public function getCourseProperty(): ?Course
    {
        $cohort = $this->cohort;

        if ($cohort === null || $this->selectedCourseId === null) {
            return null;
        }

        return Course::query()
            ->where('training_program_id', $cohort->training_program_id)
            ->with([
                'lecturers',
                'topics.subTopics.learningMaterial.illustrations',
                'finalExam' => fn ($query) => $query->where('is_published', true)->with('questions'),
            ])
            ->find($this->selectedCourseId);
    }

    /**
     * @return Collection<int, Course>
     */
    public function getAvailableCoursesProperty(): Collection
    {
        $cohort = $this->cohort;

        if ($cohort === null) {
            return collect();
        }

        return Course::query()
            ->where('training_program_id', $cohort->training_program_id)
            ->orderBy('code')
            ->get();
    }

    /**
     * @return Collection<int, array{
     *     sub_topic: SubTopic,
     *     status: SubTopicUnlockStatus,
     *     label: string,
     *     is_accessible: bool,
     *     is_passed: bool,
     *     unlock_at: ?CarbonImmutable,
     *     schedule: ?TrainingSchedule,
     *     practice_schedule: ?TrainingSchedule,
     *     quiz: ?Quiz,
     *     latest_quiz_attempt: ?QuizAttempt,
     *     latest_practice: ?PracticeSubmission,
     * }>
     */
    public function getSubTopicStatusesProperty(): Collection
    {
        $cohort = $this->cohort;
        $course = $this->course;
        $taruna = auth()->user();

        if ($cohort === null || $course === null || ! $taruna instanceof User) {
            return collect();
        }

        return app(SubTopicUnlockService::class)->getCourseSubTopicStatuses($cohort, $course, $taruna);
    }

    public function getSelectedSubTopicProperty(): ?SubTopic
    {
        $course = $this->course;

        if ($course === null || $this->selectedSubTopicId === null) {
            return null;
        }

        return SubTopic::query()
            ->whereHas('topic', fn ($query) => $query->where('course_id', $course->id))
            ->with([
                'topic',
                'learningMaterial.illustrations',
                'quiz' => fn ($query) => $query->where('is_published', true)->with('questions'),
            ])
            ->find($this->selectedSubTopicId);
    }

    /**
     * @return array{is_accessible: bool, reason: ?string, unlock_at: ?CarbonImmutable, schedule: mixed}
     */
    public function getFinalExamAccessStatusProperty(): array
    {
        $cohort = $this->cohort;
        $course = $this->course;
        $taruna = auth()->user();

        if ($cohort === null || $course === null || ! $taruna instanceof User) {
            return [
                'is_accessible' => false,
                'reason' => 'Program atau mata pelajaran belum tersedia.',
                'unlock_at' => null,
                'schedule' => null,
            ];
        }

        return app(SubTopicUnlockService::class)->evaluateFinalExamAccess($cohort, $course, $taruna);
    }

    public function selectSubTopic(int $subTopicId): void
    {
        $taruna = auth()->user();
        $cohort = $this->cohort;
        $course = $this->course;

        if (! $taruna instanceof User || $cohort === null || $course === null) {
            return;
        }

        $subTopic = SubTopic::query()
            ->whereHas('topic', fn ($query) => $query->where('course_id', $course->id))
            ->find($subTopicId);

        if ($subTopic === null) {
            Notification::make()
                ->title('Akses Ditolak')
                ->body('Sub-topik tidak ditemukan dalam mata pelajaran Anda.')
                ->danger()
                ->send();

            return;
        }

        $this->selectedSubTopicId = $subTopic->id;
        $this->resetAssessmentState();

        $statusInfo = app(SubTopicUnlockService::class)->evaluateSubTopic($cohort, $subTopic, $taruna);

        if ($statusInfo['is_accessible'] ?? false) {
            $this->recordSubTopicOpened($cohort, $subTopic, $taruna);
            $this->quizStartedAt = CarbonImmutable::now('Asia/Makassar')->toIso8601String();
        }
    }

    public function markSubTopicCompleted(SubTopicUnlockService $unlockService): void
    {
        $taruna = auth()->user();
        $cohort = $this->cohort;
        $subTopic = $this->selectedSubTopic;

        if (! $taruna instanceof User || $cohort === null || $subTopic === null) {
            return;
        }

        $statusInfo = $unlockService->evaluateSubTopic($cohort, $subTopic, $taruna);

        if (! ($statusInfo['is_accessible'] ?? false)) {
            Notification::make()
                ->title('Akses Ditolak')
                ->body('Modul ini masih terkunci dan belum dapat ditandai selesai.')
                ->danger()
                ->send();

            return;
        }

        if (($statusInfo['quiz'] ?? null) !== null || $subTopic->has_mandatory_practice) {
            Notification::make()
                ->title('Tidak Dapat Ditandai Manual')
                ->body('Modul ini memiliki evaluasi kuis atau praktik wajib yang harus diselesaikan.')
                ->warning()
                ->send();

            return;
        }

        $now = CarbonImmutable::now('Asia/Makassar');
        $progress = SubTopicProgress::query()->firstOrNew([
            'cohort_id' => $cohort->id,
            'sub_topic_id' => $subTopic->id,
            'user_id' => $taruna->id,
        ]);

        $progress->opened_at ??= $now;

        $progress->completed_at = $now;
        $progress->save();

        Notification::make()
            ->title('Materi Selesai Dipelajari')
            ->body('Modul telah ditandai selesai. Sub-topik berikutnya siap dibuka sesuai jadwal Kalender Diklat.')
            ->success()
            ->send();
    }

    public function openFinalExam(SubTopicUnlockService $unlockService): void
    {
        $taruna = auth()->user();
        $cohort = $this->cohort;
        $course = $this->course;

        if (! $taruna instanceof User || $cohort === null || $course === null) {
            return;
        }

        $access = $unlockService->evaluateFinalExamAccess($cohort, $course, $taruna);

        if (! $access['is_accessible']) {
            $this->isTakingFinalExam = false;

            Notification::make()
                ->title('Ujian Akhir Belum Terbuka')
                ->body($access['reason'] ?? 'Anda belum memenuhi syarat untuk mengakses Ujian Akhir.')
                ->danger()
                ->send();

            return;
        }

        $this->isTakingFinalExam = true;
        $this->examMcAnswers = [];
        $this->examEssayAnswers = [];
        $this->examPracticeFile = null;
        $this->examStartedAt = CarbonImmutable::now('Asia/Makassar')->toIso8601String();
    }

    public function submitPractice(SubTopicUnlockService $unlockService, GradingService $gradingService): void
    {
        $taruna = auth()->user();
        $cohort = $this->cohort;
        $course = $this->course;
        $subTopic = $this->selectedSubTopic;

        if (! $taruna instanceof User || $cohort === null || $course === null || $subTopic === null) {
            return;
        }

        if (! $subTopic->has_mandatory_practice) {
            Notification::make()
                ->title('Tidak Memerlukan Unggah Praktik')
                ->body('Sub-topik ini tidak memiliki komponen praktik wajib.')
                ->warning()
                ->send();

            return;
        }

        $statusInfo = $unlockService->evaluateSubTopic($cohort, $subTopic, $taruna);

        if (! ($statusInfo['is_accessible'] ?? false)) {
            Notification::make()
                ->title('Akses Ditolak')
                ->body('Anda tidak dapat mengunggah laporan praktik sebelum modul ini terbuka.')
                ->danger()
                ->send();

            return;
        }

        if (($statusInfo['latest_practice']->is_passed ?? false) === true) {
            Notification::make()
                ->title('Praktik Sudah Lulus')
                ->body('Laporan praktik Anda pada sub-topik ini sudah dinyatakan lulus dan tidak perlu diunggah ulang.')
                ->info()
                ->send();

            return;
        }

        $this->validate([
            'practiceFile' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,docx', 'max:20480'],
        ], [
            'practiceFile.required' => 'Silakan pilih berkas bukti / laporan praktik terlebih dahulu.',
            'practiceFile.mimes' => 'Berkas harus berupa PDF, JPG, PNG, atau DOCX.',
            'practiceFile.max' => 'Ukuran berkas maksimal adalah 20 MB.',
        ]);

        $path = $this->practiceFile->store('practices/taruna_'.$taruna->id, 'local');
        $schedule = $statusInfo['practice_schedule'] ?? $statusInfo['schedule'];
        $scheduleId = $schedule?->id;

        PracticeSubmission::query()->updateOrCreate(
            [
                'cohort_id' => $cohort->id,
                'sub_topic_id' => $subTopic->id,
                'user_id' => $taruna->id,
            ],
            [
                'training_schedule_id' => $scheduleId,
                'file_path' => $path,
                'original_filename' => $this->practiceFile->getClientOriginalName(),
                'submitted_at' => CarbonImmutable::now('Asia/Makassar'),
                'score' => null,
                'is_passed' => null,
                'evaluation_notes' => null,
                'graded_by' => null,
                'graded_at' => null,
            ]
        );

        SubTopicProgress::query()
            ->where('cohort_id', $cohort->id)
            ->where('sub_topic_id', $subTopic->id)
            ->where('user_id', $taruna->id)
            ->update(['completed_at' => null]);

        $gradingService->recalculateCourseGrade($cohort, $course, $taruna);

        $this->practiceFile = null;

        if (SystemSetting::isFeatureEnabled('notifikasi_jadwal_dan_penilaian')) {
            $recipients = collect();
            if ($course->lecturers->isNotEmpty()) {
                $recipients = $recipients->merge($course->lecturers);
            }
            if ($schedule?->dosen !== null && ! $recipients->contains('id', $schedule->dosen->id)) {
                $recipients->push($schedule->dosen);
            }
            if ($recipients->isNotEmpty()) {
                Notification::make()
                    ->title('Laporan Praktik Mandiri Taruna Baru')
                    ->body("Taruna {$taruna->name} (NIT: {$taruna->identity_number}) mengunggah laporan praktik untuk sub-topik: {$subTopic->title} ({$cohort->name}).")
                    ->icon('heroicon-o-document-arrow-up')
                    ->sendToDatabase($recipients);
            }
        }

        Notification::make()
            ->title('Laporan Praktik Berhasil Dikirim')
            ->body('Hasil praktik Anda telah tersimpan dan menunggu evaluasi/penilaian dari Dosen Pengampu.')
            ->success()
            ->send();
    }

    public function submitQuiz(GradingService $gradingService, SubTopicUnlockService $unlockService): void
    {
        $taruna = auth()->user();
        $cohort = $this->cohort;
        $course = $this->course;
        $subTopic = $this->selectedSubTopic;
        $quiz = $subTopic?->quiz()->where('is_published', true)->with('questions')->first();

        if (! $taruna instanceof User || $cohort === null || $subTopic === null || $quiz === null) {
            return;
        }

        $statusInfo = $unlockService->evaluateSubTopic($cohort, $subTopic, $taruna);

        if (! ($statusInfo['is_accessible'] ?? false)) {
            Notification::make()
                ->title('Akses Ditolak')
                ->body('Anda tidak dapat mengerjakan kuis sebelum sub-topik ini terbuka.')
                ->danger()
                ->send();

            return;
        }

        $existingAttempts = QuizAttempt::query()
            ->where('quiz_id', $quiz->id)
            ->where('cohort_id', $cohort->id)
            ->where('user_id', $taruna->id)
            ->get();

        if ($existingAttempts->contains(fn (QuizAttempt $attempt): bool => $attempt->is_passed === true)) {
            Notification::make()
                ->title('Kuis Sudah Lulus')
                ->body('Anda sudah dinyatakan lulus pada kuis ini.')
                ->info()
                ->send();

            return;
        }

        if ($existingAttempts->contains(fn (QuizAttempt $attempt): bool => $attempt->grading_status === GradingStatus::PendingReview)) {
            Notification::make()
                ->title('Menunggu Koreksi Esai')
                ->body('Jawaban percobaan sebelumnya masih menunggu koreksi Dosen Pengampu.')
                ->warning()
                ->send();

            return;
        }

        if ($quiz->max_attempts > 0 && $existingAttempts->count() >= $quiz->max_attempts) {
            Notification::make()
                ->title('Batas Percobaan Kuis Tercapai')
                ->body("Anda telah menggunakan seluruh {$quiz->max_attempts} kali kesempatan percobaan pada kuis ini.")
                ->danger()
                ->send();

            return;
        }

        $now = CarbonImmutable::now('Asia/Makassar');
        $startedAt = $this->quizStartedAt !== null
            ? CarbonImmutable::parse($this->quizStartedAt, 'Asia/Makassar')
            : $now;

        if (SystemSetting::isFeatureEnabled('bank_soal_acak_dan_timer') && $quiz->duration_minutes > 0 && $this->quizStartedAt !== null && $now->gt($startedAt->addMinutes($quiz->duration_minutes))) {
            $this->quizMcAnswers = [];
            $this->quizEssayAnswers = [];
            $this->quizStartedAt = null;

            Notification::make()
                ->title('Waktu Pengerjaan Kuis Habis')
                ->body("Batas waktu pengerjaan kuis ({$quiz->duration_minutes} menit) telah terlewati. Jawaban Anda direset demi integritas evaluasi.")
                ->danger()
                ->send();

            return;
        }

        $rules = [];
        $messages = [];

        foreach ($quiz->questions as $index => $question) {
            $number = $index + 1;

            if ($question->question_type === QuestionType::MultipleChoice) {
                $optionKeys = array_keys($question->options ?? []);
                $rules["quizMcAnswers.{$question->id}"] = ['required', Rule::in($optionKeys)];
                $messages["quizMcAnswers.{$question->id}.required"] = "Pertanyaan #{$number} wajib dipilih jawabannya.";
                $messages["quizMcAnswers.{$question->id}.in"] = "Pilihan jawaban pertanyaan #{$number} tidak valid.";
            } else {
                $rules["quizEssayAnswers.{$question->id}"] = ['required', 'string', 'min:1'];
                $messages["quizEssayAnswers.{$question->id}.required"] = "Pertanyaan esai #{$number} wajib diisi.";
            }
        }

        if ($rules !== []) {
            $this->validate($rules, $messages);
        }

        $attempt = QuizAttempt::query()->create([
            'quiz_id' => $quiz->id,
            'cohort_id' => $cohort->id,
            'user_id' => $taruna->id,
            'attempt_number' => $existingAttempts->count() + 1,
            'started_at' => $startedAt,
            'submitted_at' => $now,
        ]);

        foreach ($quiz->questions as $question) {
            if ($question->question_type === QuestionType::MultipleChoice) {
                $selected = $this->quizMcAnswers[$question->id] ?? null;
                QuizAnswer::query()->create([
                    'quiz_attempt_id' => $attempt->id,
                    'quiz_question_id' => $question->id,
                    'selected_option' => $selected,
                ]);
            } else {
                $essayText = $this->quizEssayAnswers[$question->id] ?? '';
                QuizAnswer::query()->create([
                    'quiz_attempt_id' => $attempt->id,
                    'quiz_question_id' => $question->id,
                    'essay_answer' => $essayText,
                ]);
            }
        }

        $gradedAttempt = $gradingService->gradeQuizAttempt($attempt);

        $this->quizMcAnswers = [];
        $this->quizEssayAnswers = [];
        $this->quizStartedAt = null;

        if ($gradedAttempt->is_passed) {
            $practicePassed = ! $subTopic->has_mandatory_practice || PracticeSubmission::query()
                ->where('cohort_id', $cohort->id)
                ->where('sub_topic_id', $subTopic->id)
                ->where('user_id', $taruna->id)
                ->where('is_passed', true)
                ->exists();

            if ($practicePassed) {
                SubTopicProgress::query()->updateOrCreate(
                    [
                        'cohort_id' => $cohort->id,
                        'sub_topic_id' => $subTopic->id,
                        'user_id' => $taruna->id,
                    ],
                    [
                        'completed_at' => CarbonImmutable::now('Asia/Makassar'),
                    ]
                );
            }

            Notification::make()
                ->title('Kuis Selesai — Selamat, Anda LULUS!')
                ->body("Nilai Anda: {$gradedAttempt->total_score} (Passing Grade: {$quiz->passing_grade}). Sub-topik berikutnya siap diakses.")
                ->success()
                ->send();
        } elseif ($gradedAttempt->is_passed === false) {
            Notification::make()
                ->title('Kuis Selesai — Belum Memenuhi Passing Grade')
                ->body("Nilai Anda: {$gradedAttempt->total_score} (Passing Grade: {$quiz->passing_grade}). Silakan pelajari kembali materi dan coba kuis lagi.")
                ->warning()
                ->send();
        } else {
            if ($course !== null && SystemSetting::isFeatureEnabled('notifikasi_jadwal_dan_penilaian') && $course->lecturers->isNotEmpty()) {
                Notification::make()
                    ->title('Jawaban Esai Kuis Menunggu Koreksi')
                    ->body("Taruna {$taruna->name} (NIT: {$taruna->identity_number}) telah menyelesaikan kuis {$quiz->title} ({$cohort->name}) dan memerlukan koreksi esai.")
                    ->icon('heroicon-o-pencil-square')
                    ->sendToDatabase($course->lecturers);
            }

            Notification::make()
                ->title('Kuis Berhasil Dikirim')
                ->body("Nilai Pilihan Ganda: {$gradedAttempt->auto_score}. Jawaban esai Anda sedang menunggu penilaian dari Dosen Pengampu.")
                ->info()
                ->send();
        }
    }

    public function submitFinalExam(GradingService $gradingService, SubTopicUnlockService $unlockService): void
    {
        $taruna = auth()->user();
        $cohort = $this->cohort;
        $course = $this->course;
        $finalExam = $course?->finalExam;

        if (! $taruna instanceof User || $cohort === null || $course === null || $finalExam === null || ! $finalExam->is_published) {
            return;
        }

        $access = $unlockService->evaluateFinalExamAccess($cohort, $course, $taruna);

        if (! $access['is_accessible']) {
            $this->isTakingFinalExam = false;

            Notification::make()
                ->title('Akses Ujian Akhir Ditolak')
                ->body($access['reason'] ?? 'Anda belum memenuhi syarat untuk mengirimkan Ujian Akhir.')
                ->danger()
                ->send();

            return;
        }

        $existingBlockedAttempt = FinalExamAttempt::query()
            ->where('final_exam_id', $finalExam->id)
            ->where('cohort_id', $cohort->id)
            ->where('user_id', $taruna->id)
            ->where(function ($query): void {
                $query->where('is_passed', true)
                    ->orWhere('grading_status', GradingStatus::PendingReview->value);
            })
            ->exists();

        if ($existingBlockedAttempt) {
            Notification::make()
                ->title('Ujian Akhir Sudah Dikirim')
                ->body('Anda sudah memiliki kiriman Ujian Akhir yang sedang dikoreksi atau telah dinyatakan lulus.')
                ->warning()
                ->send();

            return;
        }

        $now = CarbonImmutable::now('Asia/Makassar');
        $startedAt = $this->examStartedAt !== null
            ? CarbonImmutable::parse($this->examStartedAt, 'Asia/Makassar')
            : $now;

        if (SystemSetting::isFeatureEnabled('bank_soal_acak_dan_timer') && $finalExam->duration_minutes > 0 && $this->examStartedAt !== null && $now->gt($startedAt->addMinutes($finalExam->duration_minutes))) {
            $this->resetAssessmentState();

            Notification::make()
                ->title('Waktu Ujian Akhir Habis')
                ->body("Batas waktu pengerjaan Ujian Akhir ({$finalExam->duration_minutes} menit) telah terlewati. Sesi ujian ditutup demi integritas STCW.")
                ->danger()
                ->send();

            return;
        }

        $rules = [];
        $messages = [];

        if ($finalExam->has_practice_component) {
            $rules['examPracticeFile'] = ['required', 'file', 'mimes:pdf,jpg,jpeg,png,docx', 'max:20480'];
            $messages['examPracticeFile.required'] = 'Berkas komponen praktik Ujian Akhir wajib diunggah.';
            $messages['examPracticeFile.mimes'] = 'Berkas praktik ujian harus berupa PDF, JPG, PNG, atau DOCX.';
            $messages['examPracticeFile.max'] = 'Ukuran berkas praktik ujian maksimal adalah 20 MB.';
        }

        foreach ($finalExam->questions as $index => $question) {
            $number = $index + 1;

            if ($question->question_type === QuestionType::MultipleChoice) {
                $optionKeys = array_keys($question->options ?? []);
                $rules["examMcAnswers.{$question->id}"] = ['required', Rule::in($optionKeys)];
                $messages["examMcAnswers.{$question->id}.required"] = "Soal Ujian #{$number} wajib dipilih jawabannya.";
                $messages["examMcAnswers.{$question->id}.in"] = "Pilihan jawaban soal Ujian #{$number} tidak valid.";
            } else {
                $rules["examEssayAnswers.{$question->id}"] = ['required', 'string', 'min:1'];
                $messages["examEssayAnswers.{$question->id}.required"] = "Soal esai Ujian #{$number} wajib diisi.";
            }
        }

        if ($rules !== []) {
            $this->validate($rules, $messages);
        }

        $practicePath = null;
        $practiceOriginalName = null;

        if ($finalExam->has_practice_component && $this->examPracticeFile !== null) {
            $practicePath = $this->examPracticeFile->store('exams/taruna_'.$taruna->id, 'local');
            $practiceOriginalName = $this->examPracticeFile->getClientOriginalName();
        }

        $attempt = FinalExamAttempt::query()->create([
            'final_exam_id' => $finalExam->id,
            'cohort_id' => $cohort->id,
            'user_id' => $taruna->id,
            'practice_file_path' => $practicePath,
            'practice_original_filename' => $practiceOriginalName,
            'started_at' => $startedAt,
            'submitted_at' => $now,
        ]);

        foreach ($finalExam->questions as $question) {
            if ($question->question_type === QuestionType::MultipleChoice) {
                $selected = $this->examMcAnswers[$question->id] ?? null;
                FinalExamAnswer::query()->create([
                    'final_exam_attempt_id' => $attempt->id,
                    'final_exam_question_id' => $question->id,
                    'selected_option' => $selected,
                ]);
            } else {
                $essayText = $this->examEssayAnswers[$question->id] ?? '';
                FinalExamAnswer::query()->create([
                    'final_exam_attempt_id' => $attempt->id,
                    'final_exam_question_id' => $question->id,
                    'essay_answer' => $essayText,
                ]);
            }
        }

        $gradingService->gradeFinalExamAttempt($attempt);

        if (SystemSetting::isFeatureEnabled('notifikasi_jadwal_dan_penilaian') && $course->lecturers->isNotEmpty()) {
            Notification::make()
                ->title('Ujian Akhir Taruna Siap Dievaluasi')
                ->body("Taruna {$taruna->name} (NIT: {$taruna->identity_number}) telah mengumpulkan Ujian Akhir {$course->title} ({$cohort->name}).")
                ->icon('heroicon-o-academic-cap')
                ->sendToDatabase($course->lecturers);
        }

        $this->examMcAnswers = [];
        $this->examEssayAnswers = [];
        $this->examPracticeFile = null;
        $this->examStartedAt = null;

        Notification::make()
            ->title('Ujian Akhir Berhasil Dikirim')
            ->body('Jawaban dan berkas ujian akhir Anda telah tersimpan. Nilai kelulusan akhir akan diumumkan setelah seluruh komponen dievaluasi.')
            ->success()
            ->send();
    }

    /**
     * @return Collection<int, array{sub_topic_id: int, sub_topic_title: string, topic_title: string, match_type: string, snippet: string, illustration_count: int}>
     */
    public function getSearchResultsProperty(): Collection
    {
        $query = mb_trim($this->searchQuery);
        if ($query === '' || ! SystemSetting::isFeatureEnabled('pencarian_materi_stcw_imo')) {
            return new Collection;
        }

        $course = $this->course;
        if ($course === null) {
            return new Collection;
        }

        /** @var Collection<int, array{sub_topic_id: int, sub_topic_title: string, topic_title: string, match_type: string, snippet: string, illustration_count: int}> $results */
        $results = new Collection;
        $lowerQuery = mb_strtolower($query);

        foreach ($course->topics as $topic) {
            foreach ($topic->subTopics as $subTopic) {
                $matched = false;
                $matchType = 'Judul Sub-Topik';
                $snippet = '';

                if (str_contains(mb_strtolower($subTopic->title), $lowerQuery)) {
                    $matched = true;
                    $snippet = $subTopic->title;
                } elseif ($subTopic->learningMaterial !== null) {
                    $matContent = $subTopic->learningMaterial->structured_content ?? '';
                    $pos = mb_stripos($matContent, $query);
                    if ($pos !== false) {
                        $matched = true;
                        $matchType = 'Konten Teori STCW';
                        $start = max(0, $pos - 40);
                        $snippet = '...'.mb_substr($matContent, $start, 100).'...';
                    } else {
                        foreach ($subTopic->learningMaterial->illustrations as $illust) {
                            if (str_contains(mb_strtolower($illust->caption ?? ''), $lowerQuery)) {
                                $matched = true;
                                $matchType = 'Ilustrasi / Diagram Teknis';
                                $snippet = (string) $illust->caption;
                                break;
                            }
                        }
                    }
                }

                if ($matched) {
                    $results->push([
                        'sub_topic_id' => $subTopic->id,
                        'sub_topic_title' => $subTopic->title,
                        'topic_title' => $topic->title,
                        'match_type' => $matchType,
                        'snippet' => $snippet,
                        'illustration_count' => $subTopic->learningMaterial?->illustrations?->count() ?? 0,
                    ]);
                }
            }
        }

        return $results;
    }

    public function selectSearchResult(int $subTopicId): void
    {
        $this->selectSubTopic($subTopicId);
        $this->searchQuery = '';
    }

    /**
     * @return Collection<int, mixed>
     */
    public function getQuizQuestions(Quiz $quiz): Collection
    {
        $questions = $quiz->questions;
        $tarunaId = auth()->id() ?? 0;

        if (SystemSetting::isFeatureEnabled('bank_soal_acak_dan_timer') && $quiz->shuffle_questions) {
            $questions = $questions->sortBy(fn ($q): int => crc32($tarunaId.'_quiz_'.$quiz->id.'_'.$q->id))->values();
        }

        return $questions;
    }

    /**
     * @return Collection<int, mixed>
     */
    public function getFinalExamQuestions(FinalExam $exam): Collection
    {
        $questions = $exam->questions;
        $tarunaId = auth()->id() ?? 0;

        if (SystemSetting::isFeatureEnabled('bank_soal_acak_dan_timer') && $exam->shuffle_questions) {
            $questions = $questions->sortBy(fn ($q): int => crc32($tarunaId.'_exam_'.$exam->id.'_'.$q->id))->values();
        }

        return $questions;
    }

    /**
     * @return array<string, string>
     */
    public function getQuestionOptions(mixed $question, Quiz|FinalExam $assessment): array
    {
        /** @var array<string, string> $options */
        $options = $question->options ?? [];
        $tarunaId = auth()->id() ?? 0;

        if (SystemSetting::isFeatureEnabled('bank_soal_acak_dan_timer') && $assessment->shuffle_options && count($options) > 1) {
            $keys = array_keys($options);
            usort($keys, fn (string $a, string $b): int => crc32($tarunaId.'_opt_'.$question->id.'_'.$a) <=> crc32($tarunaId.'_opt_'.$question->id.'_'.$b));
            $shuffled = [];
            foreach ($keys as $k) {
                $shuffled[$k] = $options[$k];
            }

            return $shuffled;
        }

        return $options;
    }

    private function initializeFirstCourseAndSubTopic(Cohort $cohort, User $taruna, SubTopicUnlockService $unlockService): void
    {
        $firstCourse = Course::query()
            ->where('training_program_id', $cohort->training_program_id)
            ->orderBy('code')
            ->first();

        if ($firstCourse !== null) {
            $this->selectedCourseId = $firstCourse->id;
            $this->selectDefaultSubTopic($cohort, $firstCourse, $taruna, $unlockService);
        }
    }

    private function selectDefaultSubTopic(Cohort $cohort, Course $course, User $taruna, SubTopicUnlockService $unlockService): void
    {
        $statuses = $unlockService->getCourseSubTopicStatuses($cohort, $course, $taruna);

        if ($this->selectedSubTopicId !== null) {
            $requested = $statuses->first(fn (array $item): bool => $item['sub_topic']->id === $this->selectedSubTopicId && $item['is_accessible']);
            if ($requested !== null) {
                /** @var SubTopic $subTopic */
                $subTopic = $requested['sub_topic'];
                $this->selectedSubTopicId = $subTopic->id;
                $this->recordSubTopicOpened($cohort, $subTopic, $taruna);
                $this->quizStartedAt = CarbonImmutable::now('Asia/Makassar')->toIso8601String();

                return;
            }
        }

        $firstAccessible = $statuses->firstWhere('is_accessible', true);

        if ($firstAccessible !== null) {
            /** @var SubTopic $subTopic */
            $subTopic = $firstAccessible['sub_topic'];
            $this->selectedSubTopicId = $subTopic->id;
            $this->recordSubTopicOpened($cohort, $subTopic, $taruna);
            $this->quizStartedAt = CarbonImmutable::now('Asia/Makassar')->toIso8601String();
        } elseif ($statuses->isNotEmpty()) {
            $this->selectedSubTopicId = $statuses->first()['sub_topic']->id;
        }
    }

    private function recordSubTopicOpened(Cohort $cohort, SubTopic $subTopic, User $taruna): void
    {
        $progress = SubTopicProgress::query()->firstOrNew([
            'cohort_id' => $cohort->id,
            'sub_topic_id' => $subTopic->id,
            'user_id' => $taruna->id,
        ]);

        if ($progress->opened_at === null) {
            $progress->opened_at = CarbonImmutable::now('Asia/Makassar');
            $progress->save();
        }
    }

    private function resetAssessmentState(): void
    {
        $this->isTakingFinalExam = false;
        $this->quizMcAnswers = [];
        $this->quizEssayAnswers = [];
        $this->practiceFile = null;
        $this->examMcAnswers = [];
        $this->examEssayAnswers = [];
        $this->examPracticeFile = null;
        $this->quizStartedAt = null;
        $this->examStartedAt = null;
    }
}
