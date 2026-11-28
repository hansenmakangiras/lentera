<?php

declare(strict_types=1);

namespace App\Filament\Resources\Facilities\Tables;

use App\Enums\FacilityType;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

final class FacilitiesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label('Kode')
                    ->sortable()
                    ->searchable()
                    ->badge(),
                TextColumn::make('name')
                    ->label('Nama Fasilitas')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('type')
                    ->label('Kategori')
                    ->badge()
                    ->sortable(),
                TextColumn::make('capacity')
                    ->label('Kapasitas')
                    ->formatStateUsing(fn (mixed $state): string => "{$state} Peserta"),
                TextColumn::make('location')
                    ->label('Lokasi')
                    ->toggleable(),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label('Kategori Fasilitas')
                    ->options(FacilityType::class),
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
