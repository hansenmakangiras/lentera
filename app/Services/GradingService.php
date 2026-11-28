<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\GradingStatus;
use App\Enums\QuestionType;
use App\Models\Cohort;
use App\Models\Course;
use App\Models\CourseGrade;
use App\Models\FinalExamAttempt;
use App\Models\PracticeSubmission;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\SubTopic;
use App\Models\SubTopicProgress;
use App\Models\User;
use Carbon\CarbonImmutable;

final class GradingService
{
    public function gradeQuizAttempt(QuizAttempt $attempt, ?User $grader = null): QuizAttempt
    {
        $attempt->loadMissing(['quiz.course', 'quiz.subTopic', 'quiz.questions', 'answers.question', 'cohort', 'taruna']);
        $quiz = $attempt->quiz;
        $questions = $quiz->questions;

        $mcMaxTotal = 0.0;
        $mcEarnedTotal = 0.0;
        $essayMaxTotal = 0.0;
        $essayEarnedTotal = 0.0;
        $hasEssay = false;
        $allEssaysGraded = true;

        $answersByQuestion = $attempt->answers->keyBy('quiz_question_id');

        foreach ($questions as $question) {
            $maxScore = (float) $question->max_score;
            $answer = $answersByQuestion->get($question->id);

            if ($question->question_type === QuestionType::MultipleChoice) {
                $mcMaxTotal += $maxScore;

                if ($answer !== null) {
                    $isCorrect = $answer->selected_option !== null
                        && mb_strtoupper((string) $answer->selected_option) === mb_strtoupper((string) $question->correct_option);
                    $earned = $isCorrect ? $maxScore : 0.0;

                    if ($answer->is_correct !== $isCorrect || (float) $answer->score !== $earned) {
                        $answer->forceFill([
                            'is_correct' => $isCorrect,
                            'score' => $earned,
                        ])->save();
                    }

                    $mcEarnedTotal += $earned;
                }
            } else {
                $hasEssay = true;
                $essayMaxTotal += $maxScore;

                if ($answer === null || $answer->score === null) {
                    $allEssaysGraded = false;
                } else {
                    $essayEarnedTotal += (float) $answer->score;
                }
            }
        }

        $autoScore = $mcMaxTotal > 0 ? round(($mcEarnedTotal / $mcMaxTotal) * 100, 2) : null;
        $essayScore = ($hasEssay && $allEssaysGraded && $essayMaxTotal > 0)
            ? round(($essayEarnedTotal / $essayMaxTotal) * 100, 2)
            : null;

        $totalMax = $mcMaxTotal + $essayMaxTotal;

        if ($hasEssay && ! $allEssaysGraded) {
            $attempt->forceFill([
                'auto_score' => $autoScore,
                'essay_score' => null,
                'total_score' => null,
                'is_passed' => null,
                'grading_status' => GradingStatus::PendingReview,
            ])->save();
        } else {
            $totalEarned = $mcEarnedTotal + $essayEarnedTotal;
            $totalScore = $totalMax > 0 ? round(($totalEarned / $totalMax) * 100, 2) : 0.0;
            $isPassed = $totalScore >= (float) $quiz->passing_grade;

            $attempt->forceFill([
                'auto_score' => $autoScore,
                'essay_score' => $essayScore,
                'total_score' => $totalScore,
                'is_passed' => $isPassed,
                'grading_status' => GradingStatus::Graded,
                'graded_by' => $grader->id ?? $attempt->graded_by,
                'graded_at' => $hasEssay ? CarbonImmutable::now('Asia/Makassar') : ($attempt->graded_at ?? CarbonImmutable::now('Asia/Makassar')),
            ])->save();

            if ($attempt->cohort !== null && $quiz->course !== null && $attempt->taruna !== null) {
                $this->recalculateCourseGrade($attempt->cohort, $quiz->course, $attempt->taruna);
            }

            if ($isPassed && $quiz->subTopic !== null && $attempt->cohort !== null && $attempt->taruna !== null) {
                $subTopic = $quiz->subTopic;
                $practicePassed = ! $subTopic->has_mandatory_practice || PracticeSubmission::query()
                    ->where('cohort_id', $attempt->cohort_id)
                    ->where('sub_topic_id', $subTopic->id)
                    ->where('user_id', $attempt->taruna->id)
                    ->where('is_passed', true)
                    ->exists();

                if ($practicePassed) {
                    SubTopicProgress::query()->updateOrCreate(
                        [
                            'cohort_id' => $attempt->cohort_id,
                            'sub_topic_id' => $subTopic->id,
                            'user_id' => $attempt->taruna->id,
                        ],
                        [
                            'completed_at' => CarbonImmutable::now('Asia/Makassar'),
                        ]
                    );
                }
            }
        }

        return $attempt->refresh();
    }

    public function gradeFinalExamAttempt(FinalExamAttempt $attempt, ?User $grader = null): FinalExamAttempt
    {
        $attempt->loadMissing(['finalExam.course', 'finalExam.questions', 'answers.question', 'cohort', 'taruna']);
        $exam = $attempt->finalExam;
        $questions = $exam->questions;

        $mcMaxTotal = 0.0;
        $mcEarnedTotal = 0.0;
        $essayMaxTotal = 0.0;
        $essayEarnedTotal = 0.0;
        $hasEssay = false;
        $allEssaysGraded = true;

        $answersByQuestion = $attempt->answers->keyBy('final_exam_question_id');

        foreach ($questions as $question) {
            $maxScore = (float) $question->max_score;
            $answer = $answersByQuestion->get($question->id);

            if ($question->question_type === QuestionType::MultipleChoice) {
                $mcMaxTotal += $maxScore;

                if ($answer !== null) {
                    $isCorrect = $answer->selected_option !== null
                        && mb_strtoupper((string) $answer->selected_option) === mb_strtoupper((string) $question->correct_option);
                    $earned = $isCorrect ? $maxScore : 0.0;

                    if ($answer->is_correct !== $isCorrect || (float) $answer->score !== $earned) {
                        $answer->forceFill([
                            'is_correct' => $isCorrect,
                            'score' => $earned,
                        ])->save();
                    }

                    $mcEarnedTotal += $earned;
                }
            } else {
                $hasEssay = true;
                $essayMaxTotal += $maxScore;

                if ($answer === null || $answer->score === null) {
                    $allEssaysGraded = false;
                } else {
                    $essayEarnedTotal += (float) $answer->score;
                }
            }
        }

        $pgScore = $mcMaxTotal > 0 ? round(($mcEarnedTotal / $mcMaxTotal) * 100, 2) : 0.0;
        $essayScore = ($hasEssay && $allEssaysGraded && $essayMaxTotal > 0)
            ? round(($essayEarnedTotal / $essayMaxTotal) * 100, 2)
            : ($hasEssay ? null : 0.0);

        $practiceReady = ! $exam->has_practice_component || $attempt->practice_score !== null;

        if (($hasEssay && ! $allEssaysGraded) || ! $practiceReady) {
            $attempt->forceFill([
                'pg_score' => $mcMaxTotal > 0 ? $pgScore : null,
                'essay_score' => $essayScore,
                'total_score' => null,
                'is_passed' => null,
                'grading_status' => GradingStatus::PendingReview,
            ])->save();

            return $attempt->refresh();
        }

        $pgWeight = $mcMaxTotal > 0 ? (int) $exam->pg_weight : 0;
        $essayWeight = $hasEssay ? (int) $exam->essay_weight : 0;
        $practiceWeight = $exam->has_practice_component ? (int) $exam->practice_weight : 0;
        $weightSum = $pgWeight + $essayWeight + $practiceWeight;

        if ($weightSum <= 0) {
            $totalScore = 0.0;
        } else {
            $weightedSum = ($pgScore * $pgWeight)
                + (($essayScore ?? 0.0) * $essayWeight)
                + (((float) ($attempt->practice_score ?? 0.0)) * $practiceWeight);
            $totalScore = round($weightedSum / $weightSum, 2);
        }

        $isPassed = $totalScore >= (float) $exam->passing_grade;

        $attempt->forceFill([
            'pg_score' => $mcMaxTotal > 0 ? $pgScore : null,
            'essay_score' => $hasEssay ? $essayScore : null,
            'total_score' => $totalScore,
            'is_passed' => $isPassed,
            'grading_status' => GradingStatus::Graded,
            'graded_by' => $grader->id ?? $attempt->graded_by,
            'graded_at' => CarbonImmutable::now('Asia/Makassar'),
        ])->save();

        if ($attempt->cohort !== null && $exam->course !== null && $attempt->taruna !== null) {
            $this->recalculateCourseGrade($attempt->cohort, $exam->course, $attempt->taruna);
        }

        return $attempt->refresh();
    }

    public function recalculateCourseGrade(Cohort $cohort, Course $course, User $taruna): CourseGrade
    {
        $quizIds = Quiz::query()
            ->where('course_id', $course->id)
            ->where('is_published', true)
            ->pluck('id');

        $totalPublishedQuizzes = $quizIds->count();
        $teoriKuisScore = 0.0;

        if ($totalPublishedQuizzes > 0) {
            $bestPerQuiz = QuizAttempt::query()
                ->where('cohort_id', $cohort->id)
                ->where('user_id', $taruna->id)
                ->whereIn('quiz_id', $quizIds)
                ->where('grading_status', GradingStatus::Graded)
                ->whereNotNull('total_score')
                ->get()
                ->groupBy('quiz_id')
                ->map(fn ($attempts): float => (float) $attempts->max('total_score'));

            if ($bestPerQuiz->isNotEmpty()) {
                $teoriKuisScore = round((float) ($bestPerQuiz->sum() / $totalPublishedQuizzes), 2);
            }
        }

        $subTopicIds = SubTopic::query()
            ->join('topics', 'topics.id', '=', 'sub_topics.topic_id')
            ->where('topics.course_id', $course->id)
            ->pluck('sub_topics.id');

        $mandatorySubTopicIds = SubTopic::query()
            ->join('topics', 'topics.id', '=', 'sub_topics.topic_id')
            ->where('topics.course_id', $course->id)
            ->where('sub_topics.has_mandatory_practice', true)
            ->pluck('sub_topics.id');

        $mandatoryPracticeCount = $mandatorySubTopicIds->count();
        $mandatoryPracticesPassed = true;

        if ($mandatoryPracticeCount > 0) {
            $passedMandatoryCount = PracticeSubmission::query()
                ->where('cohort_id', $cohort->id)
                ->where('user_id', $taruna->id)
                ->whereIn('sub_topic_id', $mandatorySubTopicIds)
                ->where('is_passed', true)
                ->distinct('sub_topic_id')
                ->count('sub_topic_id');

            $mandatoryPracticesPassed = $passedMandatoryCount >= $mandatoryPracticeCount;
        }

        $praktikScore = 0.0;

        if ($subTopicIds->isNotEmpty()) {
            $bestPracticePerSubTopic = PracticeSubmission::query()
                ->where('cohort_id', $cohort->id)
                ->where('user_id', $taruna->id)
                ->whereIn('sub_topic_id', $subTopicIds)
                ->whereNotNull('score')
                ->get()
                ->groupBy('sub_topic_id')
                ->map(fn ($items): float => (float) $items->max('score'));

            if ($bestPracticePerSubTopic->isNotEmpty()) {
                $practiceDivisor = max($mandatoryPracticeCount, $bestPracticePerSubTopic->count());
                $praktikScore = round((float) ($bestPracticePerSubTopic->sum() / $practiceDivisor), 2);
            }
        }

        $ujianAkhirScore = 0.0;
        $hasExamComponent = (int) $course->bobot_ujian_akhir > 0;
        $examPassed = ! $hasExamComponent;
        $finalExam = $course->finalExam()->where('is_published', true)->first();

        if ($finalExam !== null) {
            $bestExamAttempt = FinalExamAttempt::query()
                ->where('final_exam_id', $finalExam->id)
                ->where('cohort_id', $cohort->id)
                ->where('user_id', $taruna->id)
                ->where('grading_status', GradingStatus::Graded)
                ->orderByDesc('total_score')
                ->first();

            if ($bestExamAttempt !== null) {
                $ujianAkhirScore = (float) ($bestExamAttempt->total_score ?? 0);
                $examPassed = (bool) $bestExamAttempt->is_passed;
            } else {
                $examPassed = false;
            }
        }

        $totalWeight = (int) $course->bobot_teori_kuis + (int) $course->bobot_praktik + (int) $course->bobot_ujian_akhir;
        $weightDivisor = $totalWeight > 0 ? $totalWeight : 100;

        $finalScore = round(
            (($teoriKuisScore * $course->bobot_teori_kuis)
            + ($praktikScore * $course->bobot_praktik)
            + ($ujianAkhirScore * $course->bobot_ujian_akhir)) / $weightDivisor,
            2
        );

        $isPassed = $finalScore >= (float) $course->passing_grade && $examPassed && $mandatoryPracticesPassed;

        return CourseGrade::query()->updateOrCreate(
            [
                'cohort_id' => $cohort->id,
                'course_id' => $course->id,
                'user_id' => $taruna->id,
            ],
            [
                'teori_kuis_score' => $teoriKuisScore,
                'praktik_score' => $praktikScore,
                'ujian_akhir_score' => $ujianAkhirScore,
                'final_score' => $finalScore,
                'is_passed' => $isPassed,
                'calculated_at' => CarbonImmutable::now('Asia/Makassar'),
            ]
        );
    }
}
