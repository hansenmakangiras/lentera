<?php

declare(strict_types=1);

namespace App\Filament\Resources\TrainingPrograms\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

final class TrainingProgramForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informasi Program Diklat Keterampilan Pelaut')
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    Grid::make(2)->columnSpanFull()->schema([
                        TextInput::make('code')
                            ->label('Kode Diklat')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->placeholder('contoh: BST, AFF, SAT'),
                        TextInput::make('name')
                            ->label('Nama Program Diklat')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('category')
                            ->label('Kategori / Klaster')
                            ->default('Diklat Keterampilan Pelaut')
                            ->required(),
                        TextInput::make('standard_days')
                            ->label('Durasi Hari Standar')
                            ->numeric()
                            ->default(5)
                            ->required(),
                        TextInput::make('stcw_reference')
                            ->label('Referensi Regulasi STCW')
                            ->placeholder('contoh: STCW Code Section A-VI/1'),
                        TextInput::make('imo_model_course')
                            ->label('Referensi IMO Model Course')
                            ->placeholder('contoh: IMO Model Course 1.19'),
                    ]),
                    Textarea::make('description')
                        ->label('Deskripsi Program')
                        ->columnSpanFull(),
                    Toggle::make('is_active')
                        ->label('Program Aktif')
                        ->default(true),
                ]),
        ]);
    }
}
