<?php

declare(strict_types=1);

namespace App\Filament\Dosen\Pages;

use App\Models\TrainingSchedule;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;
use UnitEnum;

final class DosenSchedulePage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|UnitEnum|null $navigationGroup = 'Jadwal & Agenda';

    protected static ?string $navigationLabel = 'Jadwal Mengajar (WITA)';

    protected static ?string $title = 'Jadwal Mengajar & Simulator Instruktur';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.dosen.pages.dosen-schedule-page';

    /**
     * @return Collection<int, TrainingSchedule>
     */
    public function getSchedulesProperty(): Collection
    {
        $userId = auth()->id();

        return TrainingSchedule::query()
            ->with(['cohort.trainingProgram', 'course', 'subTopic', 'facility'])
            ->where('dosen_id', $userId)
            ->orderBy('waktu_mulai')
            ->get();
    }
}
