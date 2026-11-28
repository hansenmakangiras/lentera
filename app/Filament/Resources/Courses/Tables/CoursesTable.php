<?php

declare(strict_types=1);

namespace App\Filament\Resources\Courses\Tables;

use App\Models\Course;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

final class CoursesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label('Kode')
                    ->badge()
                    ->sortable()
                    ->searchable(),
                TextColumn::make('title')
                    ->label('Nama Mata Pelajaran')
                    ->sortable()
                    ->searchable()
                    ->wrap(),
                TextColumn::make('trainingProgram.code')
                    ->label('DKP')
                    ->badge()
                    ->color('info'),
                TextColumn::make('jp')
                    ->label('JP')
                    ->formatStateUsing(fn (mixed $state): string => "{$state} JP"),
                TextColumn::make('passing_grade')
                    ->label('Passing Grade')
                    ->badge()
                    ->color('warning'),
                TextColumn::make('bobot_teori_kuis')
                    ->label('Bobot T/P/U')
                    ->state(fn (Course $record): string => "{$record->bobot_teori_kuis}% / {$record->bobot_praktik}% / {$record->bobot_ujian_akhir}%")
                    ->badge()
                    ->color('gray'),
                TextColumn::make('lecturers.name')
                    ->label('Dosen Pengampu')
                    ->badge()
                    ->color('primary')
                    ->separator(','),
            ])
            ->filters([
                SelectFilter::make('training_program_id')
                    ->label('Program DKP')
                    ->relationship('trainingProgram', 'code'),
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
