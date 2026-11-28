<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Enums\CohortStatus;
use App\Enums\UserRole;
use App\Models\Cohort;
use App\Models\Facility;
use App\Models\User;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

final class AdminStatsOverviewWidget extends BaseWidget
{
    protected static ?int $sort = 1;

    protected ?string $pollingInterval = '30s';

    protected function getStats(): array
    {
        $activeCohortsCount = Cohort::query()
            ->where('status', CohortStatus::Berjalan)
            ->count();

        $totalCohortsCount = Cohort::query()->count();

        $activeTarunaCount = User::query()
            ->role(UserRole::Taruna->value)
            ->whereHas('enrolledCohorts', fn ($q) => $q->where('cohorts.status', CohortStatus::Berjalan))
            ->count();

        $dosenCount = User::query()
            ->role(UserRole::Dosen->value)
            ->count();

        $activeFacilitiesCount = Facility::query()
            ->where('is_active', true)
            ->count();

        $totalFacilitiesCount = Facility::query()->count();

        return [
            Stat::make('Angkatan Diklat Berjalan', (string) $activeCohortsCount)
                ->description("Dari total {$totalCohortsCount} angkatan tercatat")
                ->descriptionIcon(Heroicon::OutlinedArrowTrendingUp)
                ->icon(Heroicon::OutlinedUserGroup)
                ->color('primary'),

            Stat::make('Taruna Aktif Diklat', (string) $activeTarunaCount)
                ->description('Peserta diklat pada angkatan aktif')
                ->descriptionIcon(Heroicon::OutlinedAcademicCap)
                ->icon(Heroicon::OutlinedAcademicCap)
                ->color('success'),

            Stat::make('Dosen & Instruktur', (string) $dosenCount)
                ->description('Pengampu materi & simulator')
                ->descriptionIcon(Heroicon::OutlinedIdentification)
                ->icon(Heroicon::OutlinedIdentification)
                ->color('info'),

            Stat::make('Fasilitas & Simulator Siap', "{$activeFacilitiesCount} / {$totalFacilitiesCount}")
                ->description('Laboratorium & simulator operasional')
                ->descriptionIcon(Heroicon::OutlinedCheckCircle)
                ->icon(Heroicon::OutlinedBuildingOffice2)
                ->color('amber'),
        ];
    }
}
