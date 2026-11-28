<?php

declare(strict_types=1);

namespace App\Filament\Dosen\Resources\DosenQuizzes;

use App\Enums\UserRole;
use App\Filament\Dosen\Resources\DosenQuizzes\Pages\CreateDosenQuiz;
use App\Filament\Dosen\Resources\DosenQuizzes\Pages\EditDosenQuiz;
use App\Filament\Dosen\Resources\DosenQuizzes\Pages\ListDosenQuizzes;
use App\Filament\Resources\Quizzes\Schemas\QuizForm;
use App\Filament\Resources\Quizzes\Tables\QuizzesTable;
use App\Models\Quiz;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

final class DosenQuizResource extends Resource
{
    protected static ?string $model = Quiz::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQuestionMarkCircle;

    protected static string|UnitEnum|null $navigationGroup = 'Pembelajaran & Materi';

    protected static ?string $modelLabel = 'Kuis Evaluasi';

    protected static ?string $pluralModelLabel = 'Kuis Evaluasi';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'title';

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['course', 'subTopic', 'questions']);
        $user = auth()->user();

        if ($user instanceof User && ! $user->hasRole(UserRole::Superadmin->value)) {
            $query->whereHas('course.lecturers', fn (Builder $q): Builder => $q->where('users.id', $user->id));
        }

        return $query;
    }

    public static function form(Schema $schema): Schema
    {
        $user = auth()->user();
        $lecturer = ($user instanceof User && ! $user->hasRole(UserRole::Superadmin->value)) ? $user : null;

        return QuizForm::configure($schema, $lecturer);
    }

    public static function table(Table $table): Table
    {
        $user = auth()->user();
        $lecturer = ($user instanceof User && ! $user->hasRole(UserRole::Superadmin->value)) ? $user : null;

        return QuizzesTable::configure($table, $lecturer);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDosenQuizzes::route('/'),
            'create' => CreateDosenQuiz::route('/create'),
            'edit' => EditDosenQuiz::route('/{record}/edit'),
        ];
    }
}
