<?php

declare(strict_types=1);

namespace App\Filament\Resources\Facilities\Schemas;

use App\Enums\FacilityType;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

final class FacilityForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Data Fasilitas / Simulator / Laboratorium')
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    Grid::make(2)->columnSpanFull()->schema([
                        TextInput::make('code')
                            ->label('Kode Fasilitas')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->placeholder('contoh: RKL-01, KLM-01, FMBS-01'),
                        TextInput::make('name')
                            ->label('Nama Fasilitas')
                            ->required()
                            ->maxLength(255),
                        Select::make('type')
                            ->label('Kategori Fasilitas')
                            ->options(FacilityType::class)
                            ->required(),
                        TextInput::make('capacity')
                            ->label('Kapasitas Orang')
                            ->numeric()
                            ->default(30)
                            ->required(),
                        TextInput::make('location')
                            ->label('Lokasi Gedung / Area')
                            ->columnSpanFull(),
                        Toggle::make('is_active')
                            ->label('Fasilitas Aktif & Siap Digunakan')
                            ->default(true),
                    ]),
                ]),
        ]);
    }
}
