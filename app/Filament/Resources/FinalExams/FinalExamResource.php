<?php

declare(strict_types=1);

namespace App\Filament\Resources\FinalExams;

use App\Filament\Resources\FinalExams\Pages\CreateFinalExam;
use App\Filament\Resources\FinalExams\Pages\EditFinalExam;
use App\Filament\Resources\FinalExams\Pages\ListFinalExams;
use App\Filament\Resources\FinalExams\Schemas\FinalExamForm;
use App\Filament\Resources\FinalExams\Tables\FinalExamsTable;
use App\Models\FinalExam;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

final class FinalExamResource extends Resource
{
    protected static ?string $model = FinalExam::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Akademik & Kurikulum DKP';

    protected static ?string $modelLabel = 'Ujian Akhir Diklat';

    protected static ?string $pluralModelLabel = 'Ujian Akhir Diklat';

    protected static ?int $navigationSort = 7;

    protected static ?string $recordTitleAttribute = 'title';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['course', 'questions']);
    }

    public static function form(Schema $schema): Schema
    {
        return FinalExamForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return FinalExamsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFinalExams::route('/'),
            'create' => CreateFinalExam::route('/create'),
            'edit' => EditFinalExam::route('/{record}/edit'),
        ];
    }
}
