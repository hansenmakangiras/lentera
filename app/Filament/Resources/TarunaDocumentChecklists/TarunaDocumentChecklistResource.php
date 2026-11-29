<?php

declare(strict_types=1);

namespace App\Filament\Resources\TarunaDocumentChecklists;

use App\Filament\Resources\TarunaDocumentChecklists\Pages\CreateTarunaDocumentChecklist;
use App\Filament\Resources\TarunaDocumentChecklists\Pages\EditTarunaDocumentChecklist;
use App\Filament\Resources\TarunaDocumentChecklists\Pages\ListTarunaDocumentChecklists;
use App\Filament\Resources\TarunaDocumentChecklists\Schemas\TarunaDocumentChecklistForm;
use App\Filament\Resources\TarunaDocumentChecklists\Tables\TarunaDocumentChecklistsTable;
use App\Models\TarunaDocumentChecklist;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

final class TarunaDocumentChecklistResource extends Resource
{
    protected static ?string $model = TarunaDocumentChecklist::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Akademik & Kurikulum DKP';

    protected static ?string $modelLabel = 'Verifikasi Dokumen Taruna';

    protected static ?string $pluralModelLabel = 'Verifikasi Dokumen Taruna';

    protected static ?int $navigationSort = 5;

    protected static ?string $recordTitleAttribute = 'document_name';

    public static function form(Schema $schema): Schema
    {
        return TarunaDocumentChecklistForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TarunaDocumentChecklistsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTarunaDocumentChecklists::route('/'),
            'create' => CreateTarunaDocumentChecklist::route('/create'),
            'edit' => EditTarunaDocumentChecklist::route('/{record}/edit'),
        ];
    }
}
