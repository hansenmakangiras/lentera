<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\GradingStatus;
use App\Enums\UserRole;
use App\Models\Cohort;
use App\Models\CourseGrade;
use App\Models\FinalExamAttempt;
use App\Models\PracticeSubmission;
use App\Models\User;
use App\Services\SubTopicUnlockService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

final class FormalReportPrintController
{
    public function assessmentSheet(CourseGrade $courseGrade): View
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            abort(403);
        }

        $courseGrade->loadMissing([
            'cohort.trainingProgram',
            'cohort.schedules',
            'course.lecturers',
            'course.topics.subTopics',
            'taruna',
        ]);

        $course = $courseGrade->course;

        $isAuthorized = $user->hasAnyRole([UserRole::Superadmin->value, UserRole::AdminAkademik->value])
            || $courseGrade->user_id === $user->id
            || ($course !== null && $course->lecturers->contains('id', $user->id))
            || ($courseGrade->cohort?->schedules->contains('dosen_id', $user->id));

        if (! $isAuthorized) {
            abort(403);
        }

        $subTopicIds = $course?->topics
            ->flatMap(fn ($topic) => $topic->subTopics->pluck('id'))
            ->all() ?? [];

        $practiceSubmissions = $subTopicIds === []
            ? collect()
            : PracticeSubmission::query()
                ->with(['subTopic', 'schedule.facility', 'grader'])
                ->where('cohort_id', $courseGrade->cohort_id)
                ->where('user_id', $courseGrade->user_id)
                ->whereIn('sub_topic_id', $subTopicIds)
                ->orderBy('id')
                ->get();

        $latestExamAttempt = $course?->finalExam !== null
            ? (FinalExamAttempt::query()
                ->with('grader')
                ->where('final_exam_id', $course->finalExam->id)
                ->where('cohort_id', $courseGrade->cohort_id)
                ->where('user_id', $courseGrade->user_id)
                ->where('grading_status', GradingStatus::Graded)
                ->orderByDesc('total_score')
                ->first()
                ?? FinalExamAttempt::query()
                    ->with('grader')
                    ->where('final_exam_id', $course->finalExam->id)
                    ->where('cohort_id', $courseGrade->cohort_id)
                    ->where('user_id', $courseGrade->user_id)
                    ->latest('id')
                    ->first())
            : null;

        return view('reports.assessment-sheet', [
            'courseGrade' => $courseGrade,
            'practiceSubmissions' => $practiceSubmissions,
            'latestExamAttempt' => $latestExamAttempt,
        ]);
    }

    public function logbookSummary(Request $request, Cohort $cohort, SubTopicUnlockService $unlockService): View
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            abort(403);
        }

        $cohort->loadMissing([
            'trainingProgram.courses' => fn ($query) => $query->orderBy('code'),
            'trainingProgram.courses.lecturers',
            'trainingProgram.courses.topics.subTopics',
        ]);

        $isAdmin = $user->hasAnyRole([UserRole::Superadmin->value, UserRole::AdminAkademik->value]);
        $isAssignedDosen = $cohort->trainingProgram?->courses->contains(
            fn ($course): bool => $course->lecturers->contains('id', $user->id)
        ) ?? false;

        if (! $isAssignedDosen) {
            $isAssignedDosen = $cohort->schedules()->where('dosen_id', $user->id)->exists();
        }

        $isEnrolledTaruna = $cohort->tarunas()->where('users.id', $user->id)->exists();

        if (! $isAdmin && ! $isAssignedDosen && ! $isEnrolledTaruna) {
            abort(403);
        }

        $requestedTarunaId = $request->integer('taruna_id');

        if ($requestedTarunaId > 0) {
            if (! $isAdmin && ! $isAssignedDosen && $requestedTarunaId !== $user->id) {
                abort(403);
            }

            $matchedTaruna = $cohort->tarunas()->where('users.id', $requestedTarunaId)->first();

            if (! $matchedTaruna instanceof User) {
                abort(404, 'Taruna yang dipilih tidak terdaftar dalam angkatan ini.');
            }

            $targetTaruna = $matchedTaruna;
        } elseif ($isEnrolledTaruna) {
            $targetTaruna = $user;
        } else {
            $firstTaruna = $cohort->tarunas()->first();

            if (! $firstTaruna instanceof User) {
                abort(404, 'Belum ada taruna yang terdaftar dalam angkatan ini.');
            }

            $targetTaruna = $firstTaruna;
        }

        $courses = $cohort->trainingProgram->courses ?? collect();

        $courseGrades = CourseGrade::query()
            ->where('cohort_id', $cohort->id)
            ->where('user_id', $targetTaruna->id)
            ->get()
            ->keyBy('course_id');

        $moduleRows = collect();

        foreach ($courses as $course) {
            $statuses = $unlockService->getCourseSubTopicStatuses($cohort, $course, $targetTaruna);

            foreach ($statuses as $item) {
                $moduleRows->push([
                    'course' => $course,
                    'sub_topic' => $item['sub_topic'],
                    'status' => $item['status'],
                    'label' => $item['label'],
                    'is_passed' => $item['is_passed'],
                    'schedule' => $item['practice_schedule'] ?? $item['schedule'],
                    'latest_quiz_attempt' => $item['latest_quiz_attempt'],
                    'latest_practice' => $item['latest_practice'],
                ]);
            }
        }

        return view('reports.logbook-summary', [
            'cohort' => $cohort,
            'taruna' => $targetTaruna,
            'courses' => $courses,
            'courseGrades' => $courseGrades,
            'moduleRows' => $moduleRows,
        ]);
    }

    public function cohortGradeSheet(Request $request, Cohort $cohort): View
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            abort(403);
        }

        $isAuthorized = $user->hasAnyRole([UserRole::Superadmin->value, UserRole::AdminAkademik->value]);

        if (! $isAuthorized) {
            abort(403);
        }

        $cohort->loadMissing([
            'trainingProgram.courses' => fn ($query) => $query->orderBy('code'),
            'tarunas' => fn ($query) => $query->orderBy('identity_number')->orderBy('name'),
        ]);

        $courses = $cohort->trainingProgram->courses ?? collect();
        $tarunas = $cohort->tarunas;

        $grades = CourseGrade::query()
            ->where('cohort_id', $cohort->id)
            ->get()
            ->groupBy('user_id');

        return view('reports.cohort-grade-sheet', [
            'cohort' => $cohort,
            'program' => $cohort->trainingProgram,
            'courses' => $courses,
            'tarunas' => $tarunas,
            'grades' => $grades,
            'printedBy' => $user,
            'printedAtWita' => now('Asia/Makassar'),
        ]);
    }
}
