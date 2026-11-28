<?php

declare(strict_types=1);

namespace App\Filament\Taruna\Pages;

use App\Models\TrainingSchedule;
use App\Models\User;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;
use UnitEnum;

final class TarunaSchedulePage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|UnitEnum|null $navigationGroup = 'Jadwal & Agenda';

    protected static ?string $navigationLabel = 'Jadwal Diklat (WITA)';

    protected static ?string $title = 'Jadwal Sesi Pembelajaran & Praktik Lapangan';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.taruna.pages.taruna-schedule-page';

    /**
     * @return Collection<int, TrainingSchedule>
     */
    public function getSchedulesProperty(): Collection
    {
        $taruna = auth()->user();

        if (! $taruna instanceof User) {
            return new Collection;
        }

        $cohortIds = $taruna->enrolledCohorts()->pluck('cohorts.id');

        return TrainingSchedule::query()
            ->with(['cohort.trainingProgram', 'course', 'subTopic', 'facility', 'dosen'])
            ->whereIn('cohort_id', $cohortIds)
            ->orderBy('waktu_mulai')
            ->get();
    }
}
