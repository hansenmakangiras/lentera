<?php

declare(strict_types=1);

namespace App\Filament\Resources\TrainingPrograms\Tables;

use App\Models\TrainingProgram;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

final class TrainingProgramsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label('Kode')
                    ->sortable()
                    ->searchable()
                    ->badge()
                    ->color('primary'),
                TextColumn::make('name')
                    ->label('Nama Program DKP')
                    ->sortable()
                    ->searchable()
                    ->wrap(),
                TextColumn::make('category')
                    ->label('Kategori')
                    ->sortable()
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('standard_days')
                    ->label('Durasi')
                    ->formatStateUsing(fn (mixed $state): string => "{$state} Hari")
                    ->sortable(),
                TextColumn::make('stcw_reference')
                    ->label('Standar STCW')
                    ->toggleable(),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('category')
                    ->label('Kategori')
                    ->options(fn (): array => TrainingProgram::query()->distinct()->pluck('category', 'category')->all()),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
