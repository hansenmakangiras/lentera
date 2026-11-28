<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\FinalExamAttempt;
use App\Models\PracticeSubmission;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class SubmissionDownloadController
{
    public function practice(PracticeSubmission $practiceSubmission): StreamedResponse
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            abort(403);
        }

        $practiceSubmission->loadMissing(['subTopic.topic.course.lecturers', 'schedule', 'cohort.schedules']);
        $course = $practiceSubmission->subTopic?->topic?->course;

        $isAuthorized = $user->hasAnyRole([UserRole::Superadmin->value, UserRole::AdminAkademik->value])
            || $practiceSubmission->user_id === $user->id
            || ($course !== null && $course->lecturers->contains('id', $user->id))
            || ($practiceSubmission->schedule?->dosen_id === $user->id)
            || ($practiceSubmission->graded_by === $user->id)
            || ($practiceSubmission->cohort?->schedules->contains('dosen_id', $user->id));

        if (! $isAuthorized) {
            abort(403);
        }

        return $this->downloadFromPrivateOrPublic(
            $practiceSubmission->file_path,
            $practiceSubmission->original_filename ?: basename((string) $practiceSubmission->file_path)
        );
    }

    public function finalExam(FinalExamAttempt $finalExamAttempt): StreamedResponse
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            abort(403);
        }

        $finalExamAttempt->loadMissing(['finalExam.course.lecturers', 'cohort.schedules']);
        $course = $finalExamAttempt->finalExam?->course;

        $isAuthorized = $user->hasAnyRole([UserRole::Superadmin->value, UserRole::AdminAkademik->value])
            || $finalExamAttempt->user_id === $user->id
            || ($course !== null && $course->lecturers->contains('id', $user->id))
            || ($finalExamAttempt->graded_by === $user->id)
            || ($finalExamAttempt->cohort?->schedules->contains('dosen_id', $user->id));

        if (! $isAuthorized) {
            abort(403);
        }

        return $this->downloadFromPrivateOrPublic(
            $finalExamAttempt->practice_file_path,
            $finalExamAttempt->practice_original_filename ?: basename((string) $finalExamAttempt->practice_file_path)
        );
    }

    private function downloadFromPrivateOrPublic(?string $path, string $downloadName): StreamedResponse
    {
        if (blank($path)) {
            abort(404);
        }

        if (Storage::disk('local')->exists($path)) {
            return Storage::disk('local')->download($path, $downloadName);
        }

        if (Storage::disk('public')->exists($path)) {
            return Storage::disk('public')->download($path, $downloadName);
        }

        abort(404);
    }
}
