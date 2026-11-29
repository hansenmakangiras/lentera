<?php

declare(strict_types=1);

namespace App\Filament\Resources\CohortAnnouncements;

use App\Filament\Resources\CohortAnnouncements\Pages\CreateCohortAnnouncement;
use App\Filament\Resources\CohortAnnouncements\Pages\EditCohortAnnouncement;
use App\Filament\Resources\CohortAnnouncements\Pages\ListCohortAnnouncements;
use App\Filament\Resources\CohortAnnouncements\Schemas\CohortAnnouncementForm;
use App\Filament\Resources\CohortAnnouncements\Tables\CohortAnnouncementsTable;
use App\Models\CohortAnnouncement;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

final class CohortAnnouncementResource extends Resource
{
    protected static ?string $model = CohortAnnouncement::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static string|UnitEnum|null $navigationGroup = 'Akademik & Kurikulum DKP';

    protected static ?string $modelLabel = 'Pengumuman Angkatan';

    protected static ?string $pluralModelLabel = 'Pengumuman Angkatan';

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return CohortAnnouncementForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CohortAnnouncementsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCohortAnnouncements::route('/'),
            'create' => CreateCohortAnnouncement::route('/create'),
            'edit' => EditCohortAnnouncement::route('/{record}/edit'),
        ];
    }
}
