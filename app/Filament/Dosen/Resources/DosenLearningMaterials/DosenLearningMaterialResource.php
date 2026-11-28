<?php

declare(strict_types=1);

namespace App\Filament\Dosen\Resources\DosenLearningMaterials;

use App\Enums\UserRole;
use App\Filament\Dosen\Resources\DosenLearningMaterials\Pages\CreateDosenLearningMaterial;
use App\Filament\Dosen\Resources\DosenLearningMaterials\Pages\EditDosenLearningMaterial;
use App\Filament\Dosen\Resources\DosenLearningMaterials\Pages\ListDosenLearningMaterials;
use App\Filament\Resources\LearningMaterials\Schemas\LearningMaterialForm;
use App\Filament\Resources\LearningMaterials\Tables\LearningMaterialsTable;
use App\Models\LearningMaterial;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

final class DosenLearningMaterialResource extends Resource
{
    protected static ?string $model = LearningMaterial::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|UnitEnum|null $navigationGroup = 'Pembelajaran & Materi';

    protected static ?string $modelLabel = 'Materi Pembelajaran';

    protected static ?string $pluralModelLabel = 'Materi Pembelajaran';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'title';

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['subTopic.topic.course', 'illustrations']);
        $user = auth()->user();

        if ($user instanceof User && ! $user->hasRole(UserRole::Superadmin->value)) {
            $query->whereHas('subTopic.topic.course.lecturers', fn (Builder $q): Builder => $q->where('users.id', $user->id));
        }

        return $query;
    }

    public static function form(Schema $schema): Schema
    {
        $user = auth()->user();
        $lecturer = ($user instanceof User && ! $user->hasRole(UserRole::Superadmin->value)) ? $user : null;

        return LearningMaterialForm::configure($schema, $lecturer);
    }

    public static function table(Table $table): Table
    {
        $user = auth()->user();
        $lecturer = ($user instanceof User && ! $user->hasRole(UserRole::Superadmin->value)) ? $user : null;

        return LearningMaterialsTable::configure($table, $lecturer);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDosenLearningMaterials::route('/'),
            'create' => CreateDosenLearningMaterial::route('/create'),
            'edit' => EditDosenLearningMaterial::route('/{record}/edit'),
        ];
    }
}
