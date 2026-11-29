<?php

declare(strict_types=1);

namespace App\Filament\Resources\CohortAnnouncements\Tables;

use App\Enums\AnnouncementPriority;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

final class CohortAnnouncementsTable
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
                TextColumn::make('title')
                    ->label('Judul Pengumuman')
                    ->sortable()
                    ->searchable()
                    ->wrap(),
                TextColumn::make('priority')
                    ->label('Prioritas')
                    ->badge()
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean()
                    ->sortable(),
                TextColumn::make('published_at')
                    ->label('Publikasi')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('expires_at')
                    ->label('Berlaku Hingga')
                    ->date('d M Y')
                    ->placeholder('Permanen')
                    ->sortable(),
                TextColumn::make('author.name')
                    ->label('Penulis')
                    ->placeholder('Sistem')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('cohort_id')
                    ->label('Angkatan Diklat')
                    ->relationship('cohort', 'name'),
                SelectFilter::make('priority')
                    ->label('Prioritas')
                    ->options(AnnouncementPriority::class),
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
