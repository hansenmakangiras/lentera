<?php

declare(strict_types=1);

namespace App\Filament\Resources\SubTopics;

use App\Filament\Resources\SubTopics\Pages\CreateSubTopic;
use App\Filament\Resources\SubTopics\Pages\EditSubTopic;
use App\Filament\Resources\SubTopics\Pages\ListSubTopics;
use App\Filament\Resources\SubTopics\Schemas\SubTopicForm;
use App\Filament\Resources\SubTopics\Tables\SubTopicsTable;
use App\Models\SubTopic;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

final class SubTopicResource extends Resource
{
    protected static ?string $model = SubTopic::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedListBullet;

    protected static string|UnitEnum|null $navigationGroup = 'Akademik & Kurikulum DKP';

    protected static ?string $modelLabel = 'Sub-Topik Modul';

    protected static ?string $pluralModelLabel = 'Sub-Topik Modul';

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'title';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['topic.course']);
    }

    public static function form(Schema $schema): Schema
    {
        return SubTopicForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SubTopicsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSubTopics::route('/'),
            'create' => CreateSubTopic::route('/create'),
            'edit' => EditSubTopic::route('/{record}/edit'),
        ];
    }
}
