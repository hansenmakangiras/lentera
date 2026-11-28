<?php

declare(strict_types=1);

namespace App\Filament\Dosen\Resources\DosenCourses;

use App\Enums\UserRole;
use App\Filament\Dosen\Resources\DosenCourses\Pages\ListDosenCourses;
use App\Filament\Dosen\Resources\DosenCourses\Pages\ViewDosenCourse;
use App\Filament\Dosen\Resources\DosenCourses\Schemas\DosenCourseInfolist;
use App\Filament\Dosen\Resources\DosenCourses\Tables\DosenCoursesTable;
use App\Models\Course;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

final class DosenCourseResource extends Resource
{
    protected static ?string $model = Course::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static string|UnitEnum|null $navigationGroup = 'Pembelajaran & Materi';

    protected static ?string $modelLabel = 'Mata Pelajaran Diampu';

    protected static ?string $pluralModelLabel = 'Mata Pelajaran Diampu';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'title';

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['trainingProgram', 'topics.subTopics.learningMaterial']);
        $user = auth()->user();

        if ($user instanceof User && ! $user->hasRole(UserRole::Superadmin->value)) {
            $query->whereHas('lecturers', fn (Builder $query): Builder => $query->where('users.id', $user->id));
        }

        return $query;
    }

    public static function table(Table $table): Table
    {
        return DosenCoursesTable::configure($table);
    }

    public static function infolist(Schema $schema): Schema
    {
        return DosenCourseInfolist::configure($schema);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDosenCourses::route('/'),
            'view' => ViewDosenCourse::route('/{record}'),
        ];
    }
}
