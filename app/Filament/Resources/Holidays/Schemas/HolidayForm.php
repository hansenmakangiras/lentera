<?php

declare(strict_types=1);

namespace App\Filament\Resources\Holidays\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

final class HolidayForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Master Hari Libur & Cuti Bersama')
                ->inlineLabel()
                ->columnSpanFull()
                ->schema([
                    DatePicker::make('date')
                        ->label('Tanggal Libur')
                        ->required()
                        ->unique(ignoreRecord: true),
                    TextInput::make('name')
                        ->label('Keterangan Hari Libur')
                        ->required()
                        ->maxLength(255),
                    Toggle::make('is_national_holiday')
                        ->label('Hari Libur Nasional / Cuti Bersama')
                        ->default(true),
                ]),
        ]);
    }
}
