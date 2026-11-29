<?php

declare(strict_types=1);

namespace App\Filament\Resources\TarunaDocumentChecklists\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

final class TarunaDocumentChecklistsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('cohort.name')
                    ->label('Angkatan Diklat')
                    ->sortable()
                    ->searchable()
                    ->wrap(),
                TextColumn::make('taruna.name')
                    ->label('Nama Taruna')
                    ->sortable()
                    ->searchable()
                    ->wrap(),
                TextColumn::make('taruna.identity_number')
                    ->label('NIT')
                    ->fontFamily('mono')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('document_name')
                    ->label('Dokumen')
                    ->sortable()
                    ->searchable()
                    ->wrap(),
                IconColumn::make('is_verified')
                    ->label('Terverifikasi')
                    ->boolean()
                    ->sortable(),
                TextColumn::make('verified_at')
                    ->label('Waktu Verifikasi (WITA)')
                    ->dateTime('d M Y, H:i')
                    ->placeholder('Belum Diverifikasi')
                    ->sortable(),
                TextColumn::make('verifier.name')
                    ->label('Verifikator')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('cohort_id')
                    ->label('Angkatan Diklat')
                    ->relationship('cohort', 'name'),
                TernaryFilter::make('is_verified')
                    ->label('Status Verifikasi'),
            ])
            ->actions([
                EditAction::make(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
