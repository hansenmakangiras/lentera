<?php

declare(strict_types=1);

namespace App\Filament\Dosen\Resources\DosenFinalExams;

use App\Enums\UserRole;
use App\Filament\Dosen\Resources\DosenFinalExams\Pages\CreateDosenFinalExam;
use App\Filament\Dosen\Resources\DosenFinalExams\Pages\EditDosenFinalExam;
use App\Filament\Dosen\Resources\DosenFinalExams\Pages\ListDosenFinalExams;
use App\Filament\Resources\FinalExams\Schemas\FinalExamForm;
use App\Filament\Resources\FinalExams\Tables\FinalExamsTable;
use App\Models\FinalExam;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

final class DosenFinalExamResource extends Resource
{
    protected static ?string $model = FinalExam::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Pembelajaran & Materi';

    protected static ?string $modelLabel = 'Ujian Akhir Diklat';

    protected static ?string $pluralModelLabel = 'Ujian Akhir Diklat';

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'title';

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['course', 'questions']);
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

        return FinalExamForm::configure($schema, $lecturer);
    }

    public static function table(Table $table): Table
    {
        $user = auth()->user();
        $lecturer = ($user instanceof User && ! $user->hasRole(UserRole::Superadmin->value)) ? $user : null;

        return FinalExamsTable::configure($table, $lecturer);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDosenFinalExams::route('/'),
            'create' => CreateDosenFinalExam::route('/create'),
            'edit' => EditDosenFinalExam::route('/{record}/edit'),
        ];
    }
}
