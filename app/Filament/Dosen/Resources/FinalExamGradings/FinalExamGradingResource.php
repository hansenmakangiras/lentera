<?php

declare(strict_types=1);

namespace App\Filament\Dosen\Resources\FinalExamGradings;

use App\Enums\GradingStatus;
use App\Enums\UserRole;
use App\Filament\Dosen\Resources\FinalExamGradings\Pages\ListFinalExamGradings;
use App\Filament\Dosen\Resources\FinalExamGradings\Tables\FinalExamGradingsTable;
use App\Models\FinalExamAttempt;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

final class FinalExamGradingResource extends Resource
{
    protected static ?string $model = FinalExamAttempt::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static string|UnitEnum|null $navigationGroup = 'Penilaian & Evaluasi';

    protected static ?string $modelLabel = 'Penilaian Ujian Akhir';

    protected static ?string $pluralModelLabel = 'Penilaian Ujian Akhir';

    protected static ?int $navigationSort = 3;

    public static function getNavigationBadge(): ?string
    {
        $count = self::getEloquentQuery()
            ->where('grading_status', GradingStatus::PendingReview)
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'danger';
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['taruna', 'cohort', 'finalExam.course', 'answers.question']);
        $user = auth()->user();

        if ($user instanceof User && ! $user->hasRole(UserRole::Superadmin->value)) {
            $query->where(function (Builder $query) use ($user): void {
                $query->whereHas('finalExam.course.lecturers', fn (Builder $q): Builder => $q->where('users.id', $user->id))
                    ->orWhereHas('cohort.schedules', fn (Builder $q): Builder => $q->where('dosen_id', $user->id));
            });
        }

        return $query;
    }

    public static function table(Table $table): Table
    {
        return FinalExamGradingsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFinalExamGradings::route('/'),
        ];
    }
}
