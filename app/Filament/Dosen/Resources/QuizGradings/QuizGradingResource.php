<?php

declare(strict_types=1);

namespace App\Filament\Dosen\Resources\QuizGradings;

use App\Enums\GradingStatus;
use App\Enums\UserRole;
use App\Filament\Dosen\Resources\QuizGradings\Pages\ListQuizGradings;
use App\Filament\Dosen\Resources\QuizGradings\Tables\QuizGradingsTable;
use App\Models\QuizAttempt;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

final class QuizGradingResource extends Resource
{
    protected static ?string $model = QuizAttempt::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Penilaian & Evaluasi';

    protected static ?string $modelLabel = 'Penilaian Kuis & Esai';

    protected static ?string $pluralModelLabel = 'Penilaian Kuis & Esai';

    protected static ?int $navigationSort = 2;

    public static function getNavigationBadge(): ?string
    {
        $count = self::getEloquentQuery()
            ->where('grading_status', GradingStatus::PendingReview)
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'warning';
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['taruna', 'cohort', 'quiz.subTopic.topic.course', 'answers.question']);
        $user = auth()->user();

        if ($user instanceof User && ! $user->hasRole(UserRole::Superadmin->value)) {
            $query->where(function (Builder $query) use ($user): void {
                $query->whereHas('quiz.course.lecturers', fn (Builder $q): Builder => $q->where('users.id', $user->id))
                    ->orWhereHas('cohort.schedules', fn (Builder $q): Builder => $q->where('dosen_id', $user->id));
            });
        }

        return $query;
    }

    public static function table(Table $table): Table
    {
        return QuizGradingsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListQuizGradings::route('/'),
        ];
    }
}
