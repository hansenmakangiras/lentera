<?php

declare(strict_types=1);

namespace App\Filament\Taruna\Widgets;

use App\Enums\CohortStatus;
use App\Models\Cohort;
use App\Models\Course;
use App\Models\CourseGrade;
use App\Models\TrainingSchedule;
use App\Models\User;
use Carbon\CarbonImmutable;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

final class TarunaStatsOverviewWidget extends BaseWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $taruna = auth()->user();

        if (! $taruna instanceof User) {
            return [];
        }

        $activeCohort = $taruna->enrolledCohorts()
            ->with('trainingProgram')
            ->wherePivotIn('status', ['aktif', 'active'])
            ->where('cohorts.status', '!=', CohortStatus::Dibatalkan->value)
            ->orderByDesc('cohort_user.id')
            ->first();

        $cohortName = $activeCohort instanceof Cohort ? $activeCohort->name : 'Belum Terdaftar';
        $programLabel = $activeCohort?->trainingProgram
            ? ($activeCohort->trainingProgram->code.' • '.$activeCohort->trainingProgram->name)
            : 'Menunggu penugasan angkatan diklat';

        $totalCourses = 0;
        $passedCourses = 0;
        $avgScore = null;

        if ($activeCohort instanceof Cohort) {
            $totalCourses = Course::query()
                ->where('training_program_id', $activeCohort->training_program_id)
                ->count();

            $passedCourses = CourseGrade::query()
                ->where('user_id', $taruna->id)
                ->where('cohort_id', $activeCohort->id)
                ->where('is_passed', true)
                ->count();

            $avgScore = CourseGrade::query()
                ->where('user_id', $taruna->id)
                ->where('cohort_id', $activeCohort->id)
                ->avg('final_score');
        }

        $enrolledCohortIds = $taruna->enrolledCohorts()
            ->wherePivotIn('status', ['aktif', 'active'])
            ->where('cohorts.status', '!=', CohortStatus::Dibatalkan->value)
            ->pluck('cohorts.id');

        $nowWita = CarbonImmutable::now('Asia/Makassar');

        $nextSchedule = TrainingSchedule::query()
            ->with(['course', 'facility'])
            ->whereIn('cohort_id', $enrolledCohortIds)
            ->where('waktu_selesai', '>=', $nowWita)
            ->orderBy('waktu_mulai')
            ->first();

        $nextScheduleValue = 'Tidak Ada Sesi';
        $nextScheduleDesc = 'Semua sesi kalender diklat telah terlaksana';

        if ($nextSchedule instanceof TrainingSchedule) {
            $witaStart = CarbonImmutable::parse($nextSchedule->waktu_mulai)->setTimezone('Asia/Makassar');
            $witaEnd = CarbonImmutable::parse($nextSchedule->waktu_selesai)->setTimezone('Asia/Makassar');
            $nextScheduleValue = $witaStart->translatedFormat('d M').', '.$witaStart->format('H:i').' WITA';
            $facilityName = $nextSchedule->facility !== null ? $nextSchedule->facility->name : 'Ruang Kelas';
            $courseTitle = $nextSchedule->course !== null ? $nextSchedule->course->title : 'Sesi Pembelajaran';
            $nextScheduleDesc = "{$courseTitle} ({$facilityName})";
        }

        $allCoursesPassed = $totalCourses > 0 && $passedCourses >= $totalCourses;

        return [
            Stat::make('Angkatan Diklat Aktif', $cohortName)
                ->description($programLabel)
                ->descriptionIcon(Heroicon::OutlinedAcademicCap)
                ->color('primary'),

            Stat::make(
                'Progres Kelulusan Modul',
                "{$passedCourses} / {$totalCourses} Mata Diklat",
            )
                ->description($allCoursesPassed ? 'Seluruh mata diklat telah lulus' : 'Menyelesaikan modul & evaluasi STCW')
                ->descriptionIcon(Heroicon::OutlinedCheckBadge)
                ->color($allCoursesPassed ? 'success' : 'amber'),

            Stat::make('Sesi Diklat Mendatang', $nextScheduleValue)
                ->description($nextScheduleDesc)
                ->descriptionIcon(Heroicon::OutlinedCalendarDays)
                ->color('info'),

            Stat::make(
                'Rata-Rata Nilai Akhir',
                $avgScore !== null ? number_format((float) $avgScore, 2) : 'Belum Tersedia',
            )
                ->description($allCoursesPassed ? 'Memenuhi kualifikasi kelulusan STCW' : 'Standar kelulusan passing grade >= 70.00')
                ->descriptionIcon(Heroicon::OutlinedChartBarSquare)
                ->color($avgScore !== null && (float) $avgScore >= 70.0 ? 'success' : 'gray'),
        ];
    }
}
