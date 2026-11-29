<?php

declare(strict_types=1);

namespace App\Filament\Taruna\Pages;

use App\Models\CourseGrade;
use App\Models\TarunaDocumentChecklist;
use App\Models\User;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;
use UnitEnum;

final class TarunaGradeReportPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentChartBar;

    protected static string|UnitEnum|null $navigationGroup = 'Evaluasi & Nilai';

    protected static ?string $navigationLabel = 'Transkrip Nilai & Hasil';

    protected static ?string $title = 'Transkrip Nilai & Hasil Evaluasi Diklat';

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.taruna.pages.taruna-grade-report-page';

    public static function getNavigationBadge(): ?string
    {
        $taruna = auth()->user();

        if (! $taruna instanceof User) {
            return null;
        }

        $count = CourseGrade::query()
            ->where('user_id', $taruna->id)
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'gray';
    }

    /**
     * @return Collection<int, CourseGrade>
     */
    public function getGradesProperty(): Collection
    {
        $taruna = auth()->user();

        if (! $taruna instanceof User) {
            return new Collection;
        }

        return CourseGrade::query()
            ->with(['cohort.trainingProgram', 'course'])
            ->where('user_id', $taruna->id)
            ->get();
    }

    /**
     * @return Collection<int, TarunaDocumentChecklist>
     */
    public function getDocumentsProperty(): Collection
    {
        $taruna = auth()->user();

        if (! $taruna instanceof User) {
            return new Collection;
        }

        return TarunaDocumentChecklist::query()
            ->with(['cohort', 'verifier'])
            ->where('user_id', $taruna->id)
            ->get();
    }
}
