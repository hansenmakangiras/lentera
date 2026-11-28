<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\GradingStatus;
use App\Enums\SubTopicUnlockStatus;
use App\Models\Cohort;
use App\Models\Course;
use App\Models\PracticeSubmission;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\SubTopic;
use App\Models\SubTopicProgress;
use App\Models\TrainingSchedule;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

final class SubTopicUnlockService
{
    /**
     * Mengevaluasi status pembukaan seluruh Sub Topik pada suatu Mata Pelajaran untuk Taruna & Angkatan tertentu.
     *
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
    public function getCourseSubTopicStatuses(
        Cohort $cohort,
        Course $course,
        User $taruna,
        ?CarbonImmutable $now = null,
    ): Collection {
        $now ??= CarbonImmutable::now('Asia/Makassar');

        $orderedSubTopics = $course->getOrderedSubTopics();

        if ($orderedSubTopics->isEmpty()) {
            return collect();
        }

        $subTopicIds = $orderedSubTopics->pluck('id')->all();

        $schedules = TrainingSchedule::query()
            ->where('cohort_id', $cohort->id)
            ->whereIn('sub_topic_id', $subTopicIds)
            ->with(['facility', 'dosen'])
            ->orderBy('waktu_mulai')
            ->get()
            ->groupBy('sub_topic_id');

        $quizzes = Quiz::query()
            ->whereIn('sub_topic_id', $subTopicIds)
            ->where('is_published', true)
            ->get()
            ->keyBy('sub_topic_id');

        $quizIds = $quizzes->pluck('id')->all();

        $quizAttempts = $quizIds === []
            ? collect()
            : QuizAttempt::query()
                ->where('cohort_id', $cohort->id)
                ->where('user_id', $taruna->id)
                ->whereIn('quiz_id', $quizIds)
                ->orderByDesc('attempt_number')
                ->get()
                ->groupBy('quiz_id');

        $practices = PracticeSubmission::query()
            ->with(['grader', 'schedule.facility'])
            ->where('cohort_id', $cohort->id)
            ->where('user_id', $taruna->id)
            ->whereIn('sub_topic_id', $subTopicIds)
            ->orderByDesc('submitted_at')
            ->get()
            ->groupBy('sub_topic_id');

        $progressRecords = SubTopicProgress::query()
            ->where('cohort_id', $cohort->id)
            ->where('user_id', $taruna->id)
            ->whereIn('sub_topic_id', $subTopicIds)
            ->get()
            ->keyBy('sub_topic_id');

        $results = collect();
        $previousPassed = true;

        foreach ($orderedSubTopics as $index => $subTopic) {
            $subSchedules = $schedules->get($subTopic->id, collect());
            /** @var ?TrainingSchedule $primarySchedule */
            $primarySchedule = $subSchedules->first();
            /** @var ?TrainingSchedule $practiceSchedule */
            $practiceSchedule = $subSchedules->first(fn (TrainingSchedule $s): bool => $s->session_type->value === 'praktik') ?? $primarySchedule;

            $isOverrideUnlocked = $subSchedules->contains(fn (TrainingSchedule $s): bool => $s->is_override_unlocked);

            $unlockAt = $subSchedules
                ->map(fn (TrainingSchedule $s): ?CarbonImmutable => $s->unlock_at?->toImmutable()->timezone('Asia/Makassar'))
                ->filter()
                ->sort()
                ->first();

            /** @var ?Quiz $quiz */
            $quiz = $quizzes->get($subTopic->id);
            $attempts = $quiz !== null ? $quizAttempts->get($quiz->id, collect()) : collect();
            /** @var ?QuizAttempt $latestAttempt */
            $latestAttempt = $attempts->first();

            $subPractices = $practices->get($subTopic->id, collect());
            /** @var ?PracticeSubmission $latestPractice */
            $latestPractice = $subPractices->first();

            /** @var ?SubTopicProgress $progress */
            $progress = $progressRecords->get($subTopic->id);

            $quizPassed = $quiz === null
                ? ($progress?->completed_at !== null)
                : $attempts->contains(fn (QuizAttempt $a): bool => $a->is_passed === true);

            $quizPending = $quiz !== null
                && $attempts->contains(fn (QuizAttempt $a): bool => $a->grading_status === GradingStatus::PendingReview);

            $practicePassed = ! $subTopic->has_mandatory_practice
                || $subPractices->contains(fn (PracticeSubmission $p): bool => $p->is_passed === true);

            $practicePending = $subTopic->has_mandatory_practice
                && $subPractices->contains(fn (PracticeSubmission $p): bool => $p->is_passed === null);

            $isCurrentPassed = $quizPassed && $practicePassed;

            $scheduleGatePassed = $isOverrideUnlocked || ($unlockAt !== null && $now->gte($unlockAt));
            $prerequisitePassed = $index === 0 || $previousPassed;

            if (! $scheduleGatePassed) {
                $status = SubTopicUnlockStatus::TerkunciJadwal;
                $timeText = $unlockAt !== null
                    ? $unlockAt->format('d M Y H:i').' WITA'
                    : 'Belum dijadwalkan';
                $label = "Terkunci (Menunggu jadwal Kalender Diklat: {$timeText})";
                $isAccessible = false;
            } elseif (! $prerequisitePassed && ! $isOverrideUnlocked) {
                $status = SubTopicUnlockStatus::TerkunciPrasyarat;
                $label = 'Terkunci (Wajib lulus Kuis/Evaluasi Sub Topik sebelumnya)';
                $isAccessible = false;
            } elseif ($isCurrentPassed) {
                $status = SubTopicUnlockStatus::SelesaiLulus;
                $label = 'Selesai / Lulus';
                $isAccessible = true;
            } elseif ($quizPending || $practicePending) {
                $status = SubTopicUnlockStatus::MenungguPenilaian;
                $label = 'Menunggu Penilaian Dosen';
                $isAccessible = true;
            } else {
                $status = SubTopicUnlockStatus::Terbuka;
                $label = 'Terbuka';
                $isAccessible = true;
            }

            $results->push([
                'sub_topic' => $subTopic,
                'status' => $status,
                'label' => $label,
                'is_accessible' => $isAccessible,
                'is_passed' => $isCurrentPassed,
                'unlock_at' => $unlockAt,
                'schedule' => $primarySchedule,
                'practice_schedule' => $practiceSchedule,
                'quiz' => $quiz,
                'latest_quiz_attempt' => $latestAttempt,
                'latest_practice' => $latestPractice,
            ]);

            $previousPassed = $isCurrentPassed;
        }

        return $results;
    }

    /**
     * Mengevaluasi status satu Sub Topik spesifik.
     *
     * @return array{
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
     * }|null
     */
    public function evaluateSubTopic(
        Cohort $cohort,
        SubTopic $subTopic,
        User $taruna,
        ?CarbonImmutable $now = null,
    ): ?array {
        $subTopic->loadMissing('topic.course');
        $course = $subTopic->topic?->course;

        if ($course === null) {
            return null;
        }

        return $this->getCourseSubTopicStatuses($cohort, $course, $taruna, $now)
            ->first(fn (array $item): bool => $item['sub_topic']->id === $subTopic->id);
    }

    /**
     * Mengevaluasi apakah Taruna diperbolehkan mengakses dan mengerjakan Ujian Akhir suatu mata pelajaran.
     *
     * @return array{is_accessible: bool, reason: ?string, unlock_at: ?CarbonImmutable, schedule: ?TrainingSchedule}
     */
    public function evaluateFinalExamAccess(
        Cohort $cohort,
        Course $course,
        User $taruna,
        ?CarbonImmutable $now = null,
    ): array {
        $now ??= CarbonImmutable::now('Asia/Makassar');

        $finalExam = $course->finalExam()
            ->where('is_published', true)
            ->first();

        if ($finalExam === null) {
            return [
                'is_accessible' => false,
                'reason' => 'Ujian Akhir belum tersedia atau belum dipublikasikan.',
                'unlock_at' => null,
                'schedule' => null,
            ];
        }

        $examSchedule = TrainingSchedule::query()
            ->where('cohort_id', $cohort->id)
            ->where('course_id', $course->id)
            ->where('session_type', \App\Enums\SessionType::UjianAkhir)
            ->orderBy('waktu_mulai')
            ->first();

        $isOverrideUnlocked = $examSchedule->is_override_unlocked ?? false;
        $unlockAt = $examSchedule?->unlock_at?->toImmutable()->timezone('Asia/Makassar');

        $scheduleGatePassed = $isOverrideUnlocked || ($examSchedule !== null && $unlockAt !== null && $now->gte($unlockAt));

        if (! $scheduleGatePassed) {
            $timeText = $unlockAt !== null
                ? $unlockAt->format('d M Y H:i').' WITA'
                : 'Belum dijadwalkan di Kalender Diklat';

            return [
                'is_accessible' => false,
                'reason' => "Ujian Akhir terkunci (Menunggu jadwal Kalender Diklat: {$timeText}).",
                'unlock_at' => $unlockAt,
                'schedule' => $examSchedule,
            ];
        }

        $statuses = $this->getCourseSubTopicStatuses($cohort, $course, $taruna, $now);
        $allSubTopicsPassed = $statuses->isEmpty() || $statuses->every(fn (array $status): bool => $status['is_passed'] === true);

        if (! $allSubTopicsPassed && ! $isOverrideUnlocked) {
            return [
                'is_accessible' => false,
                'reason' => 'Anda wajib lulus seluruh modul Sub-Topik (kuis & praktik wajib) sebelum mengikuti Ujian Akhir.',
                'unlock_at' => $unlockAt,
                'schedule' => $examSchedule,
            ];
        }

        return [
            'is_accessible' => true,
            'reason' => null,
            'unlock_at' => $unlockAt,
            'schedule' => $examSchedule,
        ];
    }
}
