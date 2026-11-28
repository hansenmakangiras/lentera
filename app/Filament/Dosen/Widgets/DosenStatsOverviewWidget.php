<?php

declare(strict_types=1);

namespace App\Filament\Dosen\Widgets;

use App\Enums\GradingStatus;
use App\Filament\Dosen\Resources\FinalExamGradings\FinalExamGradingResource;
use App\Filament\Dosen\Resources\PracticeGradings\PracticeGradingResource;
use App\Filament\Dosen\Resources\QuizGradings\QuizGradingResource;
use App\Models\TrainingSchedule;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

final class DosenStatsOverviewWidget extends BaseWidget
{
    protected static ?int $sort = 1;

    protected ?string $pollingInterval = '30s';

    protected function getStats(): array
    {
        $user = auth()->user();
        $userId = $user?->id;

        $totalSessionsCount = $userId !== null
            ? TrainingSchedule::query()->where('dosen_id', $userId)->count()
            : 0;

        $pendingPracticeCount = PracticeGradingResource::getEloquentQuery()
            ->whereNull('is_passed')
            ->count();

        $pendingQuizCount = QuizGradingResource::getEloquentQuery()
            ->where('grading_status', GradingStatus::PendingReview)
            ->count();

        $pendingExamCount = FinalExamGradingResource::getEloquentQuery()
            ->where('grading_status', GradingStatus::PendingReview)
            ->count();

        return [
            Stat::make('Sesi Mengajar & Simulator', (string) $totalSessionsCount)
                ->description('Total sesi di Kalender Diklat')
                ->descriptionIcon(Heroicon::OutlinedCalendarDays)
                ->icon(Heroicon::OutlinedCalendarDays)
                ->color('primary'),

            Stat::make('Antrean Penilaian Praktik', (string) $pendingPracticeCount)
                ->description('Laporan praktik menunggu evaluasi')
                ->descriptionIcon(Heroicon::OutlinedClipboardDocumentCheck)
                ->icon(Heroicon::OutlinedClipboardDocumentCheck)
                ->color($pendingPracticeCount > 0 ? 'warning' : 'gray'),

            Stat::make('Koreksi Esai Kuis', (string) $pendingQuizCount)
                ->description('Jawaban kuis menunggu penilaian')
                ->descriptionIcon(Heroicon::OutlinedPencilSquare)
                ->icon(Heroicon::OutlinedPencilSquare)
                ->color($pendingQuizCount > 0 ? 'info' : 'gray'),

            Stat::make('Koreksi Ujian Akhir', (string) $pendingExamCount)
                ->description('Ujian akhir menunggu penilaian')
                ->descriptionIcon(Heroicon::OutlinedAcademicCap)
                ->icon(Heroicon::OutlinedAcademicCap)
                ->color($pendingExamCount > 0 ? 'danger' : 'gray'),
        ];
    }
}
