<?php

declare(strict_types=1);

namespace App\Filament\Dosen\Resources\PracticeGradings;

use App\Enums\UserRole;
use App\Filament\Dosen\Resources\PracticeGradings\Pages\ListPracticeGradings;
use App\Filament\Dosen\Resources\PracticeGradings\Tables\PracticeGradingsTable;
use App\Models\PracticeSubmission;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

final class PracticeGradingResource extends Resource
{
    protected static ?string $model = PracticeSubmission::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Penilaian & Evaluasi';

    protected static ?string $modelLabel = 'Penilaian Praktik Mandiri';

    protected static ?string $pluralModelLabel = 'Penilaian Praktik Mandiri';

    protected static ?int $navigationSort = 1;

    public static function getNavigationBadge(): ?string
    {
        $count = self::getEloquentQuery()->whereNull('is_passed')->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'warning';
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['taruna', 'cohort.trainingProgram', 'subTopic.topic.course', 'grader']);
        $user = auth()->user();

        if ($user instanceof User && ! $user->hasRole(UserRole::Superadmin->value)) {
            $query->where(function (Builder $query) use ($user): void {
                $query->whereHas('subTopic.topic.course.lecturers', fn (Builder $q): Builder => $q->where('users.id', $user->id))
                    ->orWhereHas('schedule', fn (Builder $q): Builder => $q->where('dosen_id', $user->id))
                    ->orWhereHas('cohort.schedules', fn (Builder $q): Builder => $q->where('dosen_id', $user->id));
            });
        }

        return $query;
    }

    public static function table(Table $table): Table
    {
        return PracticeGradingsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPracticeGradings::route('/'),
        ];
    }
}
