<?php

declare(strict_types=1);

namespace App\Filament\Resources\Cohorts\Schemas;

use App\Enums\CohortStatus;
use App\Enums\UserRole;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

final class CohortForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informasi Angkatan / Gelombang Diklat')
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    Grid::make(2)->columnSpanFull()->schema([
                        Select::make('training_program_id')
                            ->label('Program Diklat DKP')
                            ->relationship('trainingProgram', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        TextInput::make('code')
                            ->label('Kode Angkatan')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->placeholder('contoh: BST-2026-XI'),
                        TextInput::make('name')
                            ->label('Nama Angkatan / Gelombang')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        DatePicker::make('tanggal_mulai')
                            ->label('Tanggal Mulai')
                            ->required(),
                        DatePicker::make('tanggal_selesai')
                            ->label('Tanggal Selesai')
                            ->afterOrEqual('tanggal_mulai')
                            ->required(),

                        Select::make('tarunas')
                            ->label('Enrollment Taruna / Catar(i)')
                            ->relationship(
                                'tarunas',
                                'name',
                                fn (Builder $query): Builder => $query->whereHas('roles', fn (Builder $roleQuery): Builder => $roleQuery->where('name', UserRole::Taruna->value)),
                            )
                            ->multiple()
                            ->preload()
                            ->searchable(),

                        Select::make('status')
                            ->label('Status Angkatan')
                            ->options(CohortStatus::class)
                            ->default(CohortStatus::Terjadwal)
                            ->required(),
                    ]),
                    Textarea::make('notes')
                        ->label('Catatan Akademik')
                        ->columnSpanFull(),
                ]),
        ]);
    }
}
